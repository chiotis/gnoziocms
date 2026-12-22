<?php

declare(strict_types=1);

namespace GnozioCMS;

/**
 * The copy of an email that the email log keeps and shows (docs/security.md, *What the logs keep*). The log is read by more people
 * than the email was sent to, so the links that open something without signing in (a password reset, a guest's order, a paid
 * download) lose their key before the copy is stored. The HTML is shown in a frame of its own that runs no scripts.
 */
final class EmailCopy
{
    /** What stands in a stored link where its key was. */
    public const HIDDEN = 'hidden';
    /** The most of each version (text, HTML) that is kept, in bytes. */
    public const MAX_BYTES = 524288;
    /** The headers of the frame: nothing runs and nothing is sent; pictures and inline styles show, and a link opens a new tab. */
    public const HEADERS = [
        'Content-Security-Policy' => "default-src 'none'; img-src 'self' https: data:; style-src 'unsafe-inline' https:; font-src https: data:; form-action 'none'; frame-ancestors 'self'; sandbox allow-same-origin allow-popups allow-popups-to-escape-sandbox",
        'X-Frame-Options' => 'SAMEORIGIN',
        'Referrer-Policy' => 'no-referrer',
        'X-Robots-Tag' => 'noindex',
    ];

    /** The text or HTML with the keys of its private links hidden. */
    public static function withoutKeys(string $body): string
    {
        // ?token=…, &key=… (in HTML the & is &amp;), up to where the value ends.
        $body = preg_replace('/((?:[?&]|&amp;|&#0?38;)(?:[a-z0-9]+[_-])?(?:token|key|sig|signature|secret|code|password|auth|hash)=)[^&\s"\'<>#)\]]+/i', '$1' . self::HIDDEN, $body) ?? '';
        // A paid download: /_shop/download/{id}-{signature}.
        return preg_replace('#(/_shop/download/\d+-)[A-Za-z0-9_-]+#', '$1' . self::HIDDEN, $body) ?? '';
    }

    /**
     * What is stored of an email. HTML longer than the limit is not kept at all (half of it would not show); a long text is cut.
     *
     * @param array<int, array{path: string, name: string, mime?: string}> $attachments
     * @return array{body_text: string, body_html: ?string, attachments: list<array{name: string, mime: string, size: int}>}
     */
    public static function of(string $text, ?string $html, array $attachments = []): array
    {
        $html = $html !== null && trim($html) !== '' && strlen($html) <= self::MAX_BYTES ? self::withoutKeys($html) : null;
        $files = [];
        foreach ($attachments as $file) {
            $path = (string)($file['path'] ?? '');
            if ($path !== '' && is_file($path)) { // A file that is gone was not sent either (Mailer).
                $files[] = ['name' => basename((string)($file['name'] ?? $path)), 'mime' => (string)($file['mime'] ?? ''), 'size' => (int)filesize($path)];
            }
        }
        return ['body_text' => self::withoutKeys(mb_strcut($text, 0, self::MAX_BYTES, 'UTF-8')), 'body_html' => $html !== '' ? $html : null, 'attachments' => $files];
    }

    /** The stored HTML as the frame gets it: its links open in a new tab, not inside the frame. */
    public static function page(string $html): string
    {
        $base = '<base target="_blank">';
        $page = preg_replace('/<head\b[^>]*>/i', '$0' . $base, $html, 1, $found) ?? $html;
        if ($found) {
            return $page;
        }
        $page = preg_replace('/<html\b[^>]*>/i', '$0<head>' . $base . '</head>', $html, 1, $found) ?? $html;
        return $found ? $page : '<!doctype html><html><head><meta charset="utf-8">' . $base . '</head><body>' . $html . '</body></html>';
    }
}
