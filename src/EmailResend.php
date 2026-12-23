<?php

declare(strict_types=1);

namespace GnozioCMS;

/**
 * Sending an email of the log again (Logs > Email > Send again). The copy that is shown has no keys in its private links
 * (EmailCopy), so an email that had some, or that had files, also keeps its original encrypted (SecretBox; the key is a file that is
 * in no backup), opened only to send it, to the addresses it went to. An email that would arrive broken is not sent: the reason is
 * said instead.
 */
final class EmailResend
{
    /** The same email is not sent again twice within this many seconds (a double click, a page sent again). */
    public const PAUSE_SECONDS = 30;

    /** @param \Closure(int): bool $downloadWorks whether a shop's download link can still be used */
    public function __construct(private SecretBox $box, private string $basePath, private \Closure $downloadWorks)
    {
    }

    /**
     * What to keep, encrypted, so the email can be sent again; null when the copy alone is enough, or the site cannot encrypt.
     *
     * @param array{body_text: string, body_html: ?string, attachments: list<array<string, mixed>>} $copy EmailCopy::of()
     * @param array<int, array{path: string, name: string, mime?: string}> $attachments
     */
    public function seal(string $text, ?string $html, array $copy, array $attachments): ?string
    {
        $html = $html !== null && trim($html) !== '' ? $html : null;
        if (($text === $copy['body_text'] && $html === $copy['body_html'] && $attachments === []) || strlen($text) > EmailCopy::MAX_BYTES || strlen((string)$html) > EmailCopy::MAX_BYTES) {
            return null;
        }
        $files = [];
        $base = rtrim($this->basePath, '/') . '/';
        foreach ($attachments as $file) {
            $path = (string)$file['path'];
            if (is_file($path)) {
                // From the site's own folder, so it is still found when the site moves.
                $files[] = ['path' => str_starts_with($path, $base) ? substr($path, strlen($base)) : $path, 'name' => (string)$file['name'], 'mime' => (string)($file['mime'] ?? '')];
            }
        }
        $json = json_encode(['text' => $text, 'html' => $html, 'files' => $files], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        $sealed = $json !== false ? $this->box->seal($json) : '';
        return SecretBox::isSealed($sealed) ? $sealed : null;
    }

    /**
     * The email as it was sent, or why it cannot be sent again.
     *
     * @param array<string, mixed> $email a row of the log
     * @return array{error: string, text: string, html: ?string, files: list<array{path: string, name: string, mime: string}>}
     */
    public function original(array $email): array
    {
        $no = static fn(string $why): array => ['error' => $why, 'text' => '', 'html' => null, 'files' => []];
        if (($email['body_text'] ?? null) === null) {
            return $no('the log has no copy of what it said.');
        }
        $text = (string)$email['body_text'];
        $html = isset($email['body_html']) ? (string)$email['body_html'] : null;
        $info = json_decode((string)($email['context_json'] ?? ''), true);
        $shown = $text . "\n" . $html;
        $hidden = preg_quote(EmailCopy::HIDDEN, '#');
        if (preg_match('#/account/(?:reset|verify)\?token=' . $hidden . '#', $shown)) {
            return $no('its link works once and for a short time. The customer can ask for a new one on the sign-in page.');
        }
        if ((!empty($info['html']) && $html === null) || strlen($text) > EmailCopy::MAX_BYTES - 4) {
            return $no('it was too large for the log to keep whole.');
        }
        preg_match_all('#/_shop/download/(\d+)-' . $hidden . '#', $shown, $downloads);
        foreach (array_unique($downloads[1]) as $id) {
            if (!($this->downloadWorks)((int)$id)) {
                return $no('a download it links to has expired or was used up. Renew it on the order, and send the email from there.');
            }
        }
        $sealed = (string)($email['sealed'] ?? '');
        if ($sealed === '') {
            $lost = $downloads[1] !== [] || preg_match('#=' . $hidden . '(?![\w-])#', $shown) || !empty($email['attachments_json']) || (int)($info['attachments'] ?? 0) > 0;
            return $lost ? $no('the log did not keep its private links or its attachments.') : ['error' => '', 'text' => $text, 'html' => $html, 'files' => []];
        }
        $original = json_decode($this->box->open($sealed), true);
        if (!is_array($original) || !SecretBox::isSealed($sealed)) {
            return $no('its private links and attachments were kept with a key this server does not have.');
        }
        $files = [];
        foreach ((array)($original['files'] ?? []) as $file) {
            $path = (string)$file['path'];
            $path = str_starts_with($path, '/') || preg_match('#^[A-Za-z]:#', $path) ? $path : rtrim($this->basePath, '/') . '/' . $path;
            if (!is_file($path)) {
                return $no('its attachment ' . $file['name'] . ' is no longer on the site.');
            }
            $files[] = ['path' => $path, 'name' => (string)$file['name'], 'mime' => (string)$file['mime']];
        }
        return ['error' => '', 'text' => (string)$original['text'], 'html' => isset($original['html']) ? (string)$original['html'] : null, 'files' => $files];
    }

    /**
     * The headers it goes with: the same people, from the address the site sends from now (the old one may be why it failed).
     *
     * @param array<string, mixed> $info the row's context
     * @return array<string, string>
     */
    public static function headers(array $info, string $siteFrom): array
    {
        $from = (string)($info['from'] ?? '');
        $siteFrom = trim($siteFrom);
        if ($siteFrom !== '') {
            $name = str_contains($from, '<') ? trim((string)strstr($from, '<', true)) : '';
            $from = $name !== '' ? $name . ' <' . $siteFrom . '>' : $siteFrom;
        }
        return array_filter(['From' => $from, 'Reply-To' => (string)($info['reply_to'] ?? ''), 'Cc' => (string)($info['cc'] ?? ''), 'Bcc' => (string)($info['bcc'] ?? '')], static fn(string $v): bool => $v !== '');
    }
}
