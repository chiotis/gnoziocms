<?php

declare(strict_types=1);

namespace GnozioCMS;

/**
 * Whether what was sent with a form looks like spam. Each sign is one a person rarely gives; a message with one is put in the
 * form's Spam folder instead of the inbox (PublicForms), so nothing is lost when the guess is wrong.
 */
final class FormSpam
{
    /** Sent sooner than this after the form was drawn: not typed by a person. */
    public const MIN_SECONDS = 2;
    /** More than this many from one address within an hour, of one form. */
    public const PER_HOUR = 10;
    /** The same text sent this many times before within a day, by anyone. */
    public const REPEATS = 3;
    /** This many web addresses in the answers. */
    public const LINKS = 4;

    /**
     * @param array<int, array<string, mixed>> $fields the form's fields
     * @param array<string, mixed> $values what was answered, by field name
     * @param int $shownAt when the form was drawn, as it says; 0 when it does not (a form of a site's own template)
     * @param int $lastHour how many this visitor sent in the last hour
     * @param int $repeats how many times the same text came within a day
     * @return string why it looks like spam, in words for the owner; '' when it does not
     */
    public static function reason(array $fields, array $values, int $shownAt, int $now, int $lastHour, int $repeats): string
    {
        if ($shownAt > 0 && $now >= $shownAt && $now - $shownAt < self::MIN_SECONDS) {
            return 'Sent within ' . self::MIN_SECONDS . ' seconds of opening the form';
        }
        if ($lastHour >= self::PER_HOUR) {
            return 'More than ' . self::PER_HOUR . ' in an hour from the same IP address';
        }
        if ($repeats >= self::REPEATS) {
            return 'The same text was sent many times';
        }
        $links = 0;
        foreach (self::texts($fields, $values) as [$field, $text]) {
            if (preg_match('/<a\s[^>]*href|\[url[=\]]|\[link[=\]]/i', $text) === 1) {
                return 'Has links written as code';
            }
            $found = (int)preg_match_all('#(?:https?://|\bwww\.)\S#i', $text);
            if ($found > 0 && ($field['type'] ?? '') === 'text' && preg_match('/(^|[_-])(name|first|last|surname|onoma|eponymo)([_-]|$)|name$/i', (string)($field['name'] ?? '')) === 1) {
                return 'A web address in the place of a name';
            }
            $links += $found;
        }
        return $links >= self::LINKS ? $links . ' web addresses in the message' : '';
    }

    /** What makes two messages the same: their longest written answer, without spaces and case; '' when it is too short to tell. @param array<int, array<string, mixed>> $fields @param array<string, mixed> $values */
    public static function fingerprint(array $fields, array $values): string
    {
        $longest = '';
        foreach (self::texts($fields, $values) as [$field, $text]) {
            $text = (string)preg_replace('/\s+/u', '', mb_strtolower($text));
            if (($field['type'] ?? '') === 'textarea' && mb_strlen($text) > mb_strlen($longest)) {
                $longest = $text;
            }
        }
        return mb_strlen($longest) >= 30 ? $longest : '';
    }

    /**
     * The answers a visitor wrote freely; a field that asks for a web address may have one.
     *
     * @param array<int, array<string, mixed>> $fields
     * @param array<string, mixed> $values
     * @return list<array{0: array<string, mixed>, 1: string}>
     */
    private static function texts(array $fields, array $values): array
    {
        $texts = [];
        foreach ($fields as $field) {
            $value = $values[(string)($field['name'] ?? '')] ?? null;
            if (is_string($value) && $value !== '' && in_array($field['type'] ?? 'text', ['text', 'textarea'], true)) {
                $texts[] = [$field, $value];
            }
        }
        return $texts;
    }
}
