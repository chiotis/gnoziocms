<?php
/*
 * The email log's copy of an email: the keys of private links hidden, the limits, the page its frame gets; and what the log's
 * screen and an address that asks to be forgotten do with it.
 *   php tests/unit/email-copy.php
 */
require dirname(__DIR__, 2) . '/vendor/autoload.php';
use GnozioCMS\{ActivityLogRepository, EmailCopy, EmailLogRepository, LogAdmin, SystemDatabase};

$fail = 0;
function check(string $label, $actual, $expected): void { global $fail; $ok = $actual === $expected; if (!$ok) $fail++; echo ($ok ? 'ok   ' : 'FAIL ') . $label . ($ok ? '' : ' => ' . json_encode($actual, JSON_UNESCAPED_UNICODE) . ' expected ' . json_encode($expected, JSON_UNESCAPED_UNICODE)) . "\n"; }

$dir = sys_get_temp_dir() . '/emailcopy' . getmypid();
mkdir("$dir/storage/db", 0775, true);
register_shutdown_function(static function () use ($dir): void { @exec('rm -rf ' . escapeshellarg($dir)); });

// ---- private links
check('a reset link loses its token', EmailCopy::withoutKeys("Go to https://s.test/account/reset?token=abc123DEF\nBye"), "Go to https://s.test/account/reset?token=hidden\nBye");
check('an order\'s key, in HTML too', EmailCopy::withoutKeys('<a href="https://s.test/checkout/order/A-1?lang=el&amp;key=s3cret">See</a>'), '<a href="https://s.test/checkout/order/A-1?lang=el&amp;key=hidden">See</a>');
check('a download\'s signature', EmailCopy::withoutKeys('https://s.test/_shop/download/12-aB_9-x (once)'), 'https://s.test/_shop/download/12-hidden (once)');
check('names with a prefix', EmailCopy::withoutKeys('?access_token=x&page=2&view_key=y'), '?access_token=hidden&page=2&view_key=hidden');
$plain = 'Order A-1: https://s.test/shop?color=red&page=2, monkey=1, the key=word';
check('everything else stays', EmailCopy::withoutKeys($plain), $plain);

// ---- the copy
file_put_contents("$dir/a.pdf", str_repeat('x', 2048));
$copy = EmailCopy::of('Hi', '<p>Hi</p>', [['path' => "$dir/a.pdf", 'name' => 'Offer.pdf', 'mime' => 'application/pdf'], ['path' => "$dir/gone.pdf", 'name' => 'gone.pdf']]);
check('text, HTML and the files that went along', $copy, ['body_text' => 'Hi', 'body_html' => '<p>Hi</p>', 'attachments' => [['name' => 'Offer.pdf', 'mime' => 'application/pdf', 'size' => 2048]]]);
$long = EmailCopy::of(str_repeat('é', EmailCopy::MAX_BYTES), str_repeat('x', EmailCopy::MAX_BYTES + 1));
check('a long text is cut between letters, HTML too long is left out', [strlen($long['body_text']) <= EmailCopy::MAX_BYTES, mb_check_encoding($long['body_text'], 'UTF-8'), $long['body_html']], [true, true, null]);

// ---- the frame's page
check('its links open in a new tab', [EmailCopy::page('<html><head><title>x</title></head></html>'), EmailCopy::page('<html lang="el"><body>x</body></html>')], ['<html><head><base target="_blank"><title>x</title></head></html>', '<html lang="el"><head><base target="_blank"></head><body>x</body></html>']);
check('a fragment gets a page', str_contains(EmailCopy::page('<p>x</p>'), '<body><p>x</p></body>'), true);
check('no scripts, no forms', [str_contains(EmailCopy::HEADERS['Content-Security-Policy'], "default-src 'none'"), str_contains(EmailCopy::HEADERS['Content-Security-Policy'], 'allow-scripts'), str_contains(EmailCopy::HEADERS['Content-Security-Policy'], 'script-src')], [true, false, false]);

// ---- the log
$db = new SystemDatabase("$dir/storage");
$db->initialize();
$emails = new EmailLogRepository($db);
$id = $emails->record($copy + ['recipient' => 'Ada@x.test', 'subject' => 'Offer', 'status' => 'sent', 'provider' => 'smtp', 'context' => ['from' => 'Shop <s@x.test>', 'message_id' => 'm1@x.test']]);
$old = $emails->record(['recipient' => 'b@x.test', 'subject' => 'Old', 'status' => 'sent', 'provider' => 'smtp']);
$admin = new LogAdmin(new ActivityLogRepository($db), $emails, static function (): void {});
check('a list never loads what the emails say', array_key_exists('body_html', $emails->all()[0]), false);
$e = $admin->emailEntry(['id' => (string)$id, 'status' => 'sent', 'page' => '2', 'q' => ''], 30);
check('one email: its content, details, files and the list to go back to', [$e['email']['body_html'], $e['info']['message_id'], $e['attachments'][0]['name'], $e['kept'], $e['back']], ['<p>Hi</p>', 'm1@x.test', 'Offer.pdf', true, ['status' => 'sent', 'page' => '2']]);
check('one from before has no copy; an unknown one is nothing', [$admin->emailEntry(['id' => (string)$old], 30)['kept'], $admin->emailEntry(['id' => '999'], 30), $admin->emailEntry([], 30)], [false, null, null]);
check('the search reads the text', [$emails->count(['q' => 'Hi']), $emails->count(['q' => 'm1@x'])], [1, 1]);
check('an address can be forgotten: the content goes, the row stays', [$emails->forgetContent('ada@x.test'), $admin->emailEntry(['id' => (string)$id], 30)['kept'], $emails->count(), $emails->forgetContent('')], [1, false, 2, 0]);

echo $fail === 0 ? "ALL PASSED\n" : "$fail FAILED\n";
exit($fail === 0 ? 0 : 1);
