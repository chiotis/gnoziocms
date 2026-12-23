<?php

declare(strict_types=1);

namespace GnozioCMS;

/**
 * What the Activity logs and Email logs screens show: the page of entries asked for with its search and filters,
 * the options to filter by, and clearing the email log. The class never reads the request: the caller passes the
 * address's query.
 */
final class LogAdmin
{
    public const PER_PAGE_OPTIONS = [25, 50, 100];

    /**
     * @param \Closure(string, string, ?string, ?string, string, array<string, mixed>): void $log records an activity: action, level, subject type, subject id, message, context
     */
    public function __construct(private ActivityLogRepository $activity, private EmailLogRepository $email, private \Closure $log, private ?EmailResend $resend = null)
    {
    }

    /**
     * @param array<string, mixed> $get
     * @return array<string, mixed>
     */
    public function activity(array $get): array
    {
        $filters = self::filters($get, ['level', 'action', 'actor', 'subject_type', 'date_from', 'date_to', 'q']);
        $paging = self::paging($get, $this->activity->count($filters));
        return [
            'title' => 'Activity logs',
            'logs' => $this->activity->all($filters, $paging['per_page'], $paging['offset']),
            'filters' => $filters,
            'actions' => $this->activity->actions(),
            'subject_types' => $this->activity->subjectTypes(),
            'cleared' => isset($get['cleared']) ? (int)$get['cleared'] : null,
            'admin_section' => 'activity',
        ] + $paging['view'];
    }

    /**
     * @param array<string, mixed> $get
     * @return array<string, mixed>
     */
    public function email(array $get): array
    {
        $filters = self::filters($get, ['status', 'provider', 'recipient', 'date_from', 'date_to', 'q']);
        $paging = self::paging($get, $this->email->count($filters));
        return [
            'title' => 'Email logs',
            'logs' => $this->email->all($filters, $paging['per_page'], $paging['offset']),
            'filters' => $filters,
            'providers' => $this->email->providers(),
            'cleared' => isset($get['cleared']) ? (int)$get['cleared'] : null,
            'admin_section' => 'email_logs',
        ] + $paging['view'];
    }

    /**
     * One email of the log: who it was from and to, how the provider took it, and the copy of what it said.
     *
     * @param array<string, mixed> $get its id, and the list's filters and page to go back to
     * @param int $keptDays how long the site keeps what emails say
     * @return array<string, mixed>|null null when there is no such email
     */
    public function emailEntry(array $get, int $keptDays): ?array
    {
        $email = $this->email->find((int)($get['id'] ?? 0));
        if ($email === null) {
            return null;
        }
        $context = json_decode((string)($email['context_json'] ?? ''), true);
        $files = json_decode((string)($email['attachments_json'] ?? ''), true);
        $back = array_filter(self::filters($get, ['status', 'provider', 'recipient', 'date_from', 'date_to', 'q', 'page', 'per_page']), static fn(string $v): bool => $v !== '');
        return [
            'title' => (string)$email['subject'] !== '' ? (string)$email['subject'] : 'Email',
            'email' => $email,
            'info' => is_array($context) ? $context : [],
            'attachments' => is_array($files) ? $files : [],
            'kept' => $email['body_text'] !== null,
            // Why it cannot be sent again; '' when it can.
            'resend_error' => $this->resend !== null ? $this->resend->original($email)['error'] : 'this site cannot send it.',
            'resends' => $this->email->resends((int)$email['id']),
            'again' => (string)($get['again'] ?? ''),
            'kept_days' => $keptDays,
            'back' => $back,
            'admin_section' => 'email_logs',
            'current_type' => 'pages',
        ];
    }

    /**
     * Sends an email of the log again, to the same people. It is a new email, with a row of its own.
     *
     * @param \Closure(string, string, string, array<string, string>, array<int, array<string, mixed>>, ?string, int): array{ok: bool, id: int} $send
     *        to, subject, text, headers, files, HTML, the row it is sent again from
     * @return string the screen to go to: the new email's page, or the old one's when nothing was sent
     */
    public function sendAgain(int $id, string $siteFrom, \Closure $send): string
    {
        $email = $this->email->find($id);
        if ($email === null || $this->resend === null) {
            return '/admin/email-logs';
        }
        $original = $this->resend->original($email);
        if ($original['error'] !== '') {
            return '/admin/email-logs?id=' . $id . '&again=no';
        }
        $last = $this->email->resends($id)[0] ?? null;
        if ($last !== null && (int)strtotime((string)$last['created_at']) > time() - EmailResend::PAUSE_SECONDS) {
            return '/admin/email-logs?id=' . $last['id'] . '&again=just';
        }
        $info = json_decode((string)($email['context_json'] ?? ''), true);
        $sent = $send((string)$email['recipient'], (string)$email['subject'], $original['text'], EmailResend::headers(is_array($info) ? $info : [], $siteFrom), $original['files'], $original['html'], $id);
        ($this->log)('email_logs.send_again', $sent['ok'] ? 'info' : 'warning', 'email_logs', (string)$id, $sent['ok'] ? 'An email was sent again.' : 'An email could not be sent again.', ['sent_as' => $sent['id']]);
        return '/admin/email-logs?id=' . ($sent['id'] ?: $id) . '&again=' . ($sent['ok'] ? 'ok' : 'fail');
    }

    /** Empties the activity log, then records who cleared it, so the trail starts with that; how many entries went is returned. */
    public function clearActivity(): int
    {
        $cleared = $this->activity->clear();
        ($this->log)('activity_logs.clear', 'warning', 'activity_logs', 'all', 'Activity logs cleared.', ['cleared' => $cleared]);
        return $cleared;
    }

    /** Empties the email log; how many entries went is returned. */
    public function clearEmail(): int
    {
        $cleared = $this->email->clear();
        ($this->log)('email_logs.clear', 'warning', 'email_logs', 'all', 'Email logs cleared.', ['cleared' => $cleared]);
        return $cleared;
    }

    /**
     * @param array<string, mixed> $get
     * @param string[] $names
     * @return array<string, string>
     */
    private static function filters(array $get, array $names): array
    {
        $filters = [];
        foreach ($names as $name) {
            $filters[$name] = trim((string)($get[$name] ?? ''));
        }
        return $filters;
    }

    /**
     * @param array<string, mixed> $get
     * @return array{per_page: int, offset: int, view: array<string, mixed>}
     */
    private static function paging(array $get, int $total): array
    {
        $perPage = (int)($get['per_page'] ?? 50);
        if (!in_array($perPage, self::PER_PAGE_OPTIONS, true)) {
            $perPage = 50;
        }
        $pages = max(1, (int)ceil($total / $perPage));
        $page = min(max(1, (int)($get['page'] ?? 1)), $pages);
        return [
            'per_page' => $perPage,
            'offset' => ($page - 1) * $perPage,
            'view' => [
                'total_logs' => $total,
                'page' => $page,
                'total_pages' => $pages,
                'per_page' => $perPage,
                'per_page_options' => self::PER_PAGE_OPTIONS,
                'current_type' => 'pages',
            ],
        ];
    }
}
