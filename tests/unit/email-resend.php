<?php
/*
 * Sending an email of the log again: its original kept encrypted when the shown copy is not enough, sent to the same people from
 * the site's address of now, and refused with a reason when it would arrive broken.
 *   php tests/unit/email-resend.php
 */
require dirname(__DIR__, 2) . '/vendor/autoload.php';
use GnozioCMS\{ActivityLogRepository, EmailCopy, EmailLogRepository, EmailResend, LogAdmin, LogRetention, SecretBox, SystemDatabase, SystemMetaRepository};

$fail = 0;
function check(string $label, $actual, $expected): void { global $fail; $ok = $actual === $expected; if (!$ok) $fail++; echo ($ok ? 'ok   ' : 'FAIL ') . $label . ($ok ? '' : ' => ' . json_encode($actual, JSON_UNESCAPED_UNICODE) . ' expected ' . json_encode($expected, JSON_UNESCAPED_UNICODE)) . "\n"; }

$dir = sys_get_temp_dir() . '/emailresend' . getmypid();
mkdir("$dir/storage/db", 0775, true);
register_shutdown_function(static function () use ($dir): void { @exec('rm -rf ' . escapeshellarg($dir)); });
$db = new SystemDatabase("$dir/storage");
$db->initialize();
$emails = new EmailLogRepository($db);
$works = true;
$resend = new EmailResend(new SecretBox("$dir/storage/key"), $dir, static function (int $id) use (&$works): bool { return $works; });
$log = [];
$admin = new LogAdmin(new ActivityLogRepository($db), $emails, static function (string $action, string $level) use (&$log): void { $log[] = [$action, $level]; }, $resend);
$keep = static function (string $text, ?string $html = null, array $files = [], array $row = []) use ($emails, $resend): int {
    $copy = EmailCopy::of($text, $html, $files);
    return $emails->record($row + $copy + ['sealed' => $resend->seal($text, $html, $copy, $files), 'recipient' => 'ada@x.test', 'subject' => 'Hi', 'status' => 'sent', 'provider' => 'smtp',
        'context' => ['from' => 'Shop <old@x.test>', 'reply_to' => 'r@x.test', 'cc' => '', 'bcc' => 'b@x.test', 'html' => $html !== null, 'attachments' => count($files)]]);
};
$error = static fn(int $id): string => $resend->original($emails->find($id))['error'];

// ---- what is kept
$plain = $keep('Hello');
check('a plain email needs nothing more than its copy', [$emails->find($plain)['sealed'], $resend->original($emails->find($plain))], [null, ['error' => '', 'text' => 'Hello', 'html' => null, 'files' => []]]);
$text = 'See https://s.test/checkout/order/A-1?key=s3cret';
$html = '<a href="https://s.test/checkout/order/A-1?key=s3cret">See</a>';
$order = $keep($text, $html);
$row = $emails->find($order);
check('private links are hidden in the copy, and nowhere readable in the row', [str_contains((string)json_encode($row), 's3cret'), SecretBox::isSealed($row['sealed'])], [false, true]);
$o = $resend->original($row);
check('and come back when it is sent again', [$o['error'], $o['text'], $o['html']], ['', $text, $html]);
file_put_contents("$dir/storage/cv.pdf", 'cv');
$file = $keep('A CV', null, [['path' => "$dir/storage/cv.pdf", 'name' => 'cv.pdf', 'mime' => 'application/pdf']]);
check('its files go along', $resend->original($emails->find($file))['files'], [['path' => "$dir/storage/cv.pdf", 'name' => 'cv.pdf', 'mime' => 'application/pdf']]);

// ---- what is refused
unlink("$dir/storage/cv.pdf");
check('not without a file that is gone', $error($file), 'its attachment cv.pdf is no longer on the site.');
check('not a one-use link', str_starts_with($error($keep('Go https://s.test/en/account/reset?token=abc')), 'its link works once'), true);
$download = $keep('Get https://s.test/_shop/download/7-abc');
check('a download that still works', $error($download), '');
$works = false;
check('not one that has run out', str_starts_with($error($download), 'a download it links to has expired'), true);
$works = true;
check('not what was too large', [str_starts_with($error($keep('x', str_repeat('x', EmailCopy::MAX_BYTES + 1))), 'it was too large'), str_starts_with($error($keep(str_repeat('x', EmailCopy::MAX_BYTES + 1))), 'it was too large')], [true, true]);
check('not one kept without its links or files (0.1.360)', [$error($keep($text, null, [], ['sealed' => null])), $error($emails->record(['body_text' => 'x', 'context' => ['attachments' => 1]]))], array_fill(0, 2, 'the log did not keep its private links or its attachments.'));
check('not one with no copy', $error($emails->record(['recipient' => 'a@x.test'])), 'the log has no copy of what it said.');
$other = new EmailResend(new SecretBox("$dir/storage/other-key"), $dir, static fn(int $id): bool => true);
check('not with another server\'s key', str_contains($other->original($row)['error'], 'a key this server does not have'), true);

// ---- who it goes to
check('the same people, from the address of now', EmailResend::headers(['from' => 'Shop <old@x.test>', 'reply_to' => 'r@x.test', 'cc' => '', 'bcc' => 'b@x.test'], 'new@x.test'), ['From' => 'Shop <new@x.test>', 'Reply-To' => 'r@x.test', 'Bcc' => 'b@x.test']);
check('or the one it had', EmailResend::headers(['from' => 'old@x.test'], ''), ['From' => 'old@x.test']);

// ---- sending
$sent = [];
$send = static function (string $to, string $subject, string $body, array $headers, array $files, ?string $page, int $of) use (&$sent, $emails): array {
    $sent[] = [$to, $subject, $body, $page, $of];
    return ['ok' => true, 'id' => $emails->record(['recipient' => $to, 'subject' => $subject, 'status' => 'sent', 'resend_of' => $of])];
};
$to = $admin->sendAgain($order, 'new@x.test', $send);
$new = (int)$emails->resends($order)[0]['id'];
check('it goes out whole, as a new row that knows where it came from', [$sent, $to, $log], [[['ada@x.test', 'Hi', $text, $html, $order]], "/admin/email-logs?id=$new&again=ok", [['email_logs.send_again', 'info']]]);
check('not twice in a moment', [$admin->sendAgain($order, '', $send), count($sent)], ["/admin/email-logs?id=$new&again=just", 1]);
check('a refused one is not sent', [$admin->sendAgain($file, '', $send), $admin->sendAgain(9999, '', $send), count($sent)], ["/admin/email-logs?id=$file&again=no", '/admin/email-logs', 1]);
$page = $admin->emailEntry(['id' => (string)$order], 30);
check('its page lists the times it was sent again', [$page['resend_error'], count($page['resends'])], ['', 1]);

// ---- forgetting
$emails->forgetContent('ada@x.test');
check('an address forgotten takes the original too', [$emails->find($order)['sealed'], $error($order)], [null, 'the log has no copy of what it said.']);
$again = $keep($text);
(new LogRetention($db, new SystemMetaRepository($db)))->run([], true, time() + 31 * 86400);
check('and so does time', $emails->find($again)['sealed'], null);

echo $fail === 0 ? "ALL PASSED\n" : "$fail FAILED\n";
exit($fail === 0 ? 0 : 1);
