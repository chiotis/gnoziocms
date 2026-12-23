<?php
/*
 * Spam in forms: the signs (FormSpam) and what is not one, what happens to a message that has one (kept in Spam with the
 * reason, emailed to nobody; marked in the email when the form keeps nothing; never answered by itself), the switch, and the
 * Spam folder: apart from the inbox and the archive, moved back, exported, emptied after 30 days.
 *   php tests/unit/form-spam.php
 */
require dirname(__DIR__, 2) . '/vendor/autoload.php';
use GnozioCMS\{ContentItem, FormProcessor, FormSpam, FormSubmissionRepository, PublicForms};

$fail = 0;
function check(string $label, $actual, $expected): void { global $fail; $ok = $actual === $expected; if (!$ok) $fail++; echo ($ok ? 'ok   ' : 'FAIL ') . $label . ($ok ? '' : ' => ' . json_encode($actual, JSON_UNESCAPED_UNICODE) . ' expected ' . json_encode($expected, JSON_UNESCAPED_UNICODE)) . "\n"; }

$dir = sys_get_temp_dir() . '/formspam' . getmypid();
mkdir("$dir/content", 0775, true);
register_shutdown_function(function () use ($dir) { @exec('rm -rf ' . escapeshellarg($dir)); });

// ---- the signs
$fields = [['type' => 'text', 'name' => 'name'], ['type' => 'text', 'name' => 'subject'], ['type' => 'url', 'name' => 'site'], ['type' => 'textarea', 'name' => 'message']];
$why = fn(array $values, int $shown = 0, int $hour = 0, int $repeats = 0): string => FormSpam::reason($fields, $values, $shown, 1000, $hour, $repeats);
check('an ordinary message, with a link or two, is not spam', $why(['name' => 'Ελένη', 'site' => 'https://eleni.test', 'message' => "Καλημέρα, δείτε https://a.test και www.b.test\nΕυχαριστώ"], 990), '');
check('sent at once is; a page kept in a cache, or a form that does not say, is not', [$why([], 999) !== '', $why([], 998), $why([], 1), $why([], 0), $why([], 5000)], [true, '', '', '', '']);
check('many from one address, or the same text again and again', [$why([], 0, 9), $why([], 0, 10) !== '', $why([], 0, 0, 2), $why([], 0, 0, 3) !== ''], ['', true, '', true]);
check('links as code, a web address for a name, many web addresses', [$why(['message' => 'Buy <a href="http://x.test">here</a>']), $why(['message' => '[url=http://x.test]x[/url]']), $why(['name' => 'Win https://x.test']), $why(['message' => 'http://a.test http://b.test http://c.test https://d.test'])], ['Has links written as code', 'Has links written as code', 'A web address in the place of a name', '4 web addresses in the message']);
check('a web address in the subject is fine', $why(['subject' => 'About https://x.test']), '');
check('the same text whatever its spaces and case; a short one tells nothing', [FormSpam::fingerprint($fields, ['message' => "Hello there, buy our cheap  things\nnow"]) === FormSpam::fingerprint($fields, ['message' => 'hello THERE, buy our cheap things now']), FormSpam::fingerprint($fields, ['message' => 'Thanks!'])], [true, '']);

// ---- a message sent
$subs = new FormSubmissionRepository("$dir/content", "$dir/uploads");
$sent = [];
$marked = [];
$before = ['hour' => 0, 'repeats' => 0];
$translate = fn(string $key, ?string $fallback = null): string => (string)$fallback;
$forms = new PublicForms(new FormProcessor($translate), $subs, fn() => ['languages' => ['default' => 'en', 'available' => ['en']]], $translate, fn(string $p): string => 'https://s.test' . $p,
    function (string $to, string $subject) use (&$sent): void { $sent[] = [$to, $subject]; }, fn(string $slug, int $seconds): bool => false,
    function (string $slug, string $text) use (&$marked): void { $marked[] = $text; }, function () use (&$before): array { return $before; });
$meta = ['title' => 'Contact', 'fields' => [['type' => 'text', 'name' => 'name', 'label' => 'Name'], ['type' => 'email', 'name' => 'email', 'label' => 'Email'], ['type' => 'textarea', 'name' => 'message', 'label' => 'Message', 'required' => true]],
    'notifications' => ['enabled' => true, 'to' => 'boss@s.test', 'reply_to_field' => 'email', 'auto_reply' => true]];
$form = fn(array $more = []): ContentItem => new ContentItem('forms', 'contact', 'en', $more + $meta, '', '', '', 0);
$send = fn(ContentItem $f, array $post): array => $forms->handle($f, 'en', 'contact', ['method' => 'POST', 'get' => [], 'post' => $post + ['form_slug' => 'contact', 'name' => 'Ada', 'email' => 'ada@x.test'], 'ip' => '203.0.113.9', 'agent' => 'A'])['state'];
$spam = ['message' => 'Cheap <a href="http://x.test">pills</a> for everybody, today only'];
$s = $send($form(), $spam);
check('the sender is told it worked', [$s['success'], $s['errors'], $s['spam']], [true, [], true]);
check('it is in Spam with the reason, not in the inbox, and nobody is emailed', [$subs->all('contact'), $subs->spamCount('contact'), $subs->all('contact', FormSubmissionRepository::SPAM)[0]['spam_reason'], $sent, $subs->stats('contact')['total']], [[], 1, 'Has links written as code', [], 0]);
check('its text is noted, to know it again', count(array_filter($marked)), 1);
$s = $send($form(), ['message' => 'A question']);
check('an ordinary one goes to the inbox, with both emails', [$s['spam'], count($subs->all('contact')), array_column($sent, 0)], [false, 1, ['boss@s.test', 'ada@x.test']]);
$sent = [];
$s = $send($form(['store_submissions' => false]), $spam);
check('a form that keeps nothing emails it marked, and does not answer it', [$sent, $subs->spamCount('contact')], [[['boss@s.test', '[Spam?] New submission: Contact']], 1]);
$sent = [];
$s = $send($form(['antispam' => ['filter' => false]]), $spam);
check('with the switch off everything goes to the inbox', [$s['spam'], count($subs->all('contact')), count($sent)], [false, 2, 2]);
$before = ['hour' => 10, 'repeats' => 0];
check('the eleventh in an hour goes to Spam', $send($form(), ['message' => 'Again'])['spam'], true);
$before = ['hour' => 0, 'repeats' => 0];
check('sent as soon as the form was drawn, too', $send($form(), ['message' => 'Quick', 'form_shown' => (string)time()])['spam'], true);
$s = $send($form(), ['message' => '', 'form_shown' => '1234']);
check('after a mistake the form keeps when it was first shown', [array_keys($s['errors']), $s['shown']], [['message'], 1234]);

// ---- the folder
$id = $subs->all('contact', FormSubmissionRepository::SPAM)[0]['id'];
check('found by its id', $subs->find('contact', $id)['box'] ?? null, 'spam');
check('moved to the inbox, once', [$subs->move('contact', $id, FormSubmissionRepository::SPAM, FormSubmissionRepository::INBOX), $subs->move('contact', $id, FormSubmissionRepository::SPAM, FormSubmissionRepository::INBOX), $subs->find('contact', $id)['box']], [true, false, '']);
$oldId = date('Ymd-His', time() - 31 * 86400) . '-0000aaaa';
$freshId = date('Ymd-His', time() - 29 * 86400) . '-0000bbbb';
foreach ([$oldId, $freshId] as $x) { $subs->store('contact', ['submitted_at' => date('c')], $x, FormSubmissionRepository::SPAM); }
$subs->store('contact', ['submitted_at' => date('c')], $oldId . 'x');
check('after 30 days it is deleted from Spam, and only from there', [$subs->pruneSpam('contact'), $subs->find('contact', $oldId), $subs->find('contact', $freshId)['box'] ?? null, $subs->find('contact', $oldId . 'x')['box'] ?? null], [1, null, 'spam', '']);
check('deleted from Spam by hand', [$subs->delete('contact', $freshId), $subs->find('contact', $freshId)], [true, null]);

echo $fail === 0 ? "\nALL PASSED\n" : "\n$fail FAILED\n";
exit($fail === 0 ? 0 : 1);
