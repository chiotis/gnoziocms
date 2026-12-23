<?php

declare(strict_types=1);

namespace GnozioCMS;

use GnozioCMS\Shop\Shop;
use GnozioCMS\Shop\ShopAdmin;
use GnozioCMS\Shop\ShopCatalogue;
use GnozioCMS\Shop\ShopController;
use GnozioCMS\Shop\ShopSettings;
use GnozioCMS\Shop\ShopStock;
use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\Attributes\AttributesExtension;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\Strikethrough\StrikethroughExtension;
use League\CommonMark\Extension\Table\TableExtension;
use League\CommonMark\MarkdownConverter;
use Symfony\Component\Yaml\Yaml;
use Twig\Environment as TwigEnvironment;

final class App
{
    /** How long a cache in front of the site may keep a public page (see sendPublicCacheHeaders). */
    private const PUBLIC_CACHE_SECONDS = 60;
    /** How long the work after a page may spend writing the picture sizes it named (Images::generatePending()). */
    private const JOBS_AFTER_RESPONSE_SECONDS = 120;
    private const PICTURES_AFTER_RESPONSE_SECONDS = 20;
    /** The addresses of the MCP server and its OAuth (docs/mcp.md); answered only while MCP is on. */
    private const MCP_PATHS = ['mcp', '_mcp/token', '_mcp/register', '.well-known/oauth-protected-resource', '.well-known/oauth-protected-resource/mcp', '.well-known/oauth-authorization-server'];
    /** When the scheduled entries were last looked at (a Unix time in the system meta). */
    private const SCHEDULE_CHECKED_KEY = 'schedule_checked_at';
    private const AI_TICK_KEY = 'ai_schedules_checked_at';
    private bool $updateCheck = false;

    private string $basePath;
    private string $contentDir;
    private array $settings;
    private TwigEnvironment $twig;
    private ContentRepository $content;
    private Auth $auth;
    private SystemDatabase $systemDatabase;
    private SystemMetaRepository $systemMeta;
    private UserRepository $users;
    private PermissionService $permissions;
    private RedirectRepository $redirects;
    private RevisionRepository $revisions;
    private ?HtmlGuard $htmlGuard = null;
    private ?ContentEditor $contentEditor = null;
    private ActivityLogRepository $activityLogs;
    private EmailLogRepository $emailLogs;
    private ?EmailResend $emailResendService = null;
    /** The email log's row of the last email sent in this request. */
    private int $lastEmailLogId = 0;
    private NotificationRepository $notifications;
    private BackupRunRepository $backupRuns;
    private LoginThrottle $loginThrottle;
    private ?SecretBox $secretBoxService = null;
    private ?SecondFactor $secondFactorService = null;
    private ?LoginController $loginControllerService = null;
    private BackupService $backups;
    private FormSubmissionRepository $formSubmissions;
    private ContentIndex $contentIndex;
    private MediaLibrary $media;
    private MediaUsage $mediaUsage;
    private Theme $theme;
    private Images $images;
    private MarkdownConverter $markdown;
    private ?BlockRuntime $blockRuntime = null;
    private ?PresetLibrary $presetLibrary = null;
    private ?ContentTypes $contentTypes = null;
    private ?Relations $relationsService = null;
    private string $currentLang;
    private array $translations = [];
    private array $formStates = [];
    private ?Menus $menuStore = null;
    private ?Sitemap $sitemapService = null;
    private ?Feed $feedService = null;
    private ?SeoAdmin $seoAdminService = null;
    private ?AnalyticsStore $analyticsStoreService = null;
    private ?AnalyticsCollector $analyticsCollectorService = null;
    private ?AnalyticsAdmin $analyticsAdminService = null;
    private ?TaxonomyPage $taxonomyPageService = null;
    private ?PublicForms $publicFormsService = null;
    private ?FrontCache $frontCacheService = null;
    private ?PageCache $pageCacheService = null;
    private ?ArchiveQuery $archiveQueryService = null;
    private ?SettingsAdmin $settingsAdminService = null;
    private ?AdminChrome $adminChromeService = null;
    private ?UpdateInstaller $updateInstallerService = null;
    private ?MenuAdmin $menuAdminService = null;
    /** @var array<string, array<string, string>> the theme's text by language, for the labels the menu editor leaves to the theme */
    private array $menuStrings = [];
    private ?LogAdmin $logAdminService = null;
    private ?AdminNotices $adminNoticesService = null;
    private ?UpdateAdmin $updateAdminService = null;
    private ?RevisionAdmin $revisionAdminService = null;
    private ?ContentAdmin $contentAdminService = null;
    private ?EntryForm $entryFormService = null;
    private ?ContentTransfer $contentTransferService = null;
    private ?StructuredData $structuredDataService = null;
    private ?ContentCsv $contentCsvService = null;
    private ?SiteSettings $siteSettingsService = null;
    private ?BackupManager $backupManagerService = null;
    private ?TaxonomyEditor $taxonomyEditorService = null;
    private ?RedirectAdmin $redirectAdminService = null;
    private ?LanguageAlternates $languageAlternatesService = null;
    private ?EntryTranslations $entryTranslationsService = null;
    private ?ThemeStrings $themeStringsService = null;
    private ?MediaAdmin $mediaAdminService = null;
    private ?SiteLimits $siteLimitsService = null;
    private ?SystemStatus $systemStatusService = null;
    private ?OmniClient $omniClientService = null;
    private ?ScheduledPublishing $scheduledPublishingService = null;
    private ?McpStore $mcpStoreService = null;
    private ?LogRetention $logRetentionService = null;
    private ?McpOAuth $mcpOAuthService = null;
    private ?McpAdmin $mcpAdminService = null;
    private ?JobRunner $jobRunnerService = null;
    private ?AiSettings $aiSettingsService = null;
    private ?ShopStock $shopStockService = null;
    /** @var array<int, ShopCatalogue> without drafts (0) and with them (1) */
    private array $shopCatalogueServices = [];
    private ?ShopSettings $shopSettingsService = null;
    private ?ShopController $shopController = null;
    private ?AiUsage $aiUsageService = null;
    private ?AiPictures $aiPicturesService = null;
    private ?AiPublishingAdmin $aiPublishingAdminService = null;
    private ?AiSchedules $aiSchedulesService = null;
    private ?AiWriter $aiWriterService = null;
    private ?DashboardData $dashboardDataService = null;
    private ?FormsAdmin $formsAdminService = null;
    private ?FormTranslationMigration $formTranslationMigrationService = null;
    private ?FormProcessor $formProcessorService = null;
    private ?RoleAdmin $roleAdminService = null;
    private ?UserAdmin $userAdminService = null;
    private ?ContentTypeAdmin $contentTypeAdminService = null;
    private ?SingleLayouts $singleLayoutsService = null;
    private ?TemplateResolver $templateResolver = null;
    private ?SiteTwig $siteTwigService = null;
    /** True while the live preview of the editor draws a page: its blocks then carry their place in the list (data-bk-block). */
    private bool $entryPreview = false;
    private ?LayoutsAdmin $layoutsAdminService = null;
    private ?BlockSets $blockSetsService = null;
    private ?ThemeTransfer $themeTransferService = null;
    private ?SingleTemplateAdmin $singleTemplateAdminService = null;
    private ?ArchivePages $archivePagesService = null;
    private ?ArchiveTemplateAdmin $archiveTemplateAdminService = null;
    private ?ArchiveBuilder $archiveBuilderService = null;
    private ?BackupAdmin $backupAdminService = null;
    private ?PublicPaths $publicPathsService = null;
    private ?Taxonomies $taxonomyStore = null;
    /** @var array<string, mixed>|null */
    private array $themeSettings = [];

    public function __construct(string $basePath)
    {
        $this->basePath = rtrim($basePath, '/');
        $this->contentDir = $this->basePath . '/content';

        $this->systemDatabase = new SystemDatabase($this->basePath . '/storage');
        $this->systemDatabase->initialize();
        $this->systemMeta = new SystemMetaRepository($this->systemDatabase);
        $this->settings = $this->siteSettings()->load();
        // Every time shown, in the admin and on the site, is in the site's time zone (Settings > Localization),
        // not the server's. Stored times carry their offset or are UTC (gmdate), so they keep their meaning.
        SiteSettings::serverTimeZoneName();
        date_default_timezone_set(SiteSettings::timeZone($this->settings)->getName());
        $this->theme = new Theme($this->basePath, (string)($this->settings['theme'] ?? Theme::DEFAULT_NAME));
        $this->themeSettings = $this->loadThemeSettings();
        $this->menus()->ensureDefaults();
        $this->taxonomies()->ensureDefaults();

        $markdown = $this->markdownConverter();
        $this->markdown = $markdown;

        $this->users = new UserRepository($this->systemDatabase, $this->contentDir . '/users/users.yaml');
        $this->users->importYamlUsersIfEmpty();
        $this->users->ensureSuperadminExists();
        ContentItem::nameAccountsWith(fn(string $username): string => $this->accountName($username));
        $this->permissions = new PermissionService($this->systemMeta->getJson('role_permissions'), $this->systemMeta->getJson('custom_roles'));
        $this->users->allowRoles(array_keys($this->permissions->customRoles()));
        $this->redirects = new RedirectRepository($this->systemDatabase);
        $this->revisions = new RevisionRepository($this->systemDatabase);
        $this->activityLogs = new ActivityLogRepository($this->systemDatabase);
        $this->emailLogs = new EmailLogRepository($this->systemDatabase);
        $this->notifications = new NotificationRepository($this->systemDatabase);
        $this->backupRuns = new BackupRunRepository($this->systemDatabase);
        $this->loginThrottle = new LoginThrottle($this->systemDatabase);
        $this->backups = new BackupService($this->basePath, $this->systemDatabase);
        $this->backups->setPassphrase((string)($this->settings['backup']['passphrase'] ?? ''));
        $this->formSubmissions = new FormSubmissionRepository($this->contentDir, $this->basePath . '/storage/form-uploads');
        $this->formSubmissions->uploads()->configure(
            fn(): int => $this->siteLimits()->maxUploadBytes(),
            fn(int $bytes): bool => $this->siteLimits()->allows($bytes),
            fn(int $bytes) => $this->siteLimits()->formFilesChanged($bytes)
        );
        $this->contentIndex = new ContentIndex($this->systemDatabase, $this->contentDir, $this->systemMeta);
        $this->contentIndex->keepReferences(fn(string $type): array => $this->contentTypes()->definition($type, 'en', $this->defaultLanguage())['fields']);
        $this->contentIndex->keepTerms(fn(): array => $this->taxonomies()->names());
        $this->media = new MediaLibrary($this->contentDir, $this->basePath . '/public/uploads');
        $this->media->restrictTo(is_array($this->settings['limits']['upload_types'] ?? null) ? $this->settings['limits']['upload_types'] : []);
        $this->mediaUsage = new MediaUsage($this->contentDir, fn(): array => $this->mediaUsageSettingsSources(), (string)($this->settings['languages']['default'] ?? 'en'), $this->systemMeta);
        $this->images = new Images($this->basePath . '/public', $this->contentDir . '/media', (string)($this->settings['media']['quality'] ?? 'standard'));
        $this->content = new ContentRepository($this->contentDir, $markdown, $this->settings, fn(): array => $this->contentTypes()->catalogue());
        $this->content->storeParsedIn($this->basePath . '/storage/cache/content', trim((string)@file_get_contents($this->basePath . '/VERSION')));
        $this->content->onUnreadable(fn(string $type, string $path, string $message) => $this->reportUnreadableContent($type, $path, $message));
        $this->auth = new Auth($this->contentDir . '/users/users.yaml', $this->users);
        $this->auth->setIdleMinutes(Auth::idleMinutes($this->settings['admin_idle_minutes'] ?? Auth::IDLE_MINUTES));

        $this->twig = $this->initTwig();
        $this->currentLang = $this->settings['languages']['default'] ?? 'en';
        $this->translations = $this->loadTranslations($this->currentLang);
    }

    public function handle(): void
    {
        // Always use HTTPS (Settings > General): a visit over plain HTTP is sent to the same address over HTTPS, so search engines
        // (which ignore HSTS) index the HTTPS address and a browser that has not seen HSTS yet moves over at once.
        if (!empty($this->settings['hsts']) && $this->redirectToHttps()) {
            return;
        }

        $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/';
        $path = trim($path, '/');

        // The shop's pages (cart, checkout, account) have a session of their own (ShopFront), apart from the admin's.
        $shopRoute = $this->shop()->route($path);

        // A visitor of the public site gets no session (and no cookie), so the page can be kept by a cache in front of the site;
        // the admin, a form that is sent and anyone who already has a session (an editor who sees drafts) get one.
        if (session_status() !== PHP_SESSION_ACTIVE && $shopRoute === null && $this->needsSession($path)) {
            $this->configureSession();
            session_start();
            // Whatever asks later whether someone is signed in (drafts on the public site, the admin bar) sees the account as it is
            // now: one that was deactivated, or lost its sign-in, is signed out here and not only on its next visit to the admin.
            if ($this->auth->check()) {
                $this->auth->refresh();
            }
        }

        // Only the current install's token can ask for an uncached proof of the version that actually booted.
        $maintenance = new MaintenanceMode($this->basePath);
        $presented = MaintenanceMode::presented($_SERVER, $_GET);
        $updateToken = $presented['token'];
        $state = $updateToken !== '' ? $maintenance->state() : null;
        $this->updateCheck = $state !== null && hash_equals($state['token'], $updateToken);
        if ($this->updateCheck) {
            FrontCache::doNotKeep();
            header('Cache-Control: private, no-store');
            $nonce = $presented['nonce'];
            if (preg_match('/^[a-f0-9]{32}$/', $nonce)) {
                $version = trim((string)file_get_contents($this->basePath . '/VERSION'));
                header($presented['proof'] . ': ' . hash_hmac('sha256', $version . '|' . $nonce, $updateToken));
            }
        }

        // While an update replaces the code the public site says so; the admin stays open.
        if (!str_starts_with($path, 'admin') && $maintenance->blocks($updateToken)) {
            FrontCache::doNotKeep();
            http_response_code(503);
            header('Retry-After: 60');
            header('Cache-Control: no-store');
            header('Content-Type: text/html; charset=utf-8');
            echo MaintenanceMode::page();
            return;
        }

        if (str_starts_with($path, 'admin')) {
            // Forms that older versions kept as one copy for each language are folded into one form, once, the first time the
            // admin is opened after an update (not on every public visit, P3).
            try {
                $this->formTranslationMigration()->runOnce();
            } catch (\Throwable $e) {
                // The copies stay as they are and the site works as before; the next admin page tries again.
            }
            $this->sendSecurityHeaders(true);
            $this->handleAdmin($path);
            return;
        }

        // A picture of a video of a playlist, kept on this site.
        if (preg_match('#^_yt/[A-Za-z0-9_-]{11}\.jpg$#', $path) === 1) {
            $this->handleYoutubeThumb($path);
            return;
        }

        // The script of the platform's analytics reports a visit here: no page, no answer.
        if ($path === '_a/collect') {
            $this->handleCollect();
            return;
        }

        // A command from the Omni this site is connected to, signed with the site's secret (docs/omni-protocol.md).
        if ($path === '_omni/command') {
            $this->handleOmniCommand();
            return;
        }

        // The MCP server and its OAuth, for AI assistants (docs/mcp.md). Off: the addresses are ordinary ones, a page may use them.
        if (in_array($path, self::MCP_PATHS, true) && $this->mcpAdmin()->isEnabled()) {
            $this->handleMcp($path);
            return;
        }

        if ($shopRoute !== null) {
            $this->shop()->front($shopRoute['rest'], $shopRoute['lang']);
            return;
        }

        // The site's own copy of a public page, when it keeps them (Settings > Cache) and has one that is current.
        $pageKey = $this->pageCacheKey($path);
        $served = $pageKey !== null && $this->pageCache()->serve($pageKey);
        if (!$served) {
            $this->sendSecurityHeaders(false);
            $this->sendPublicCacheHeaders();
            if ($pageKey !== null) {
                $this->pageCache()->capture($pageKey, ($this->isHttpsRequest() ? 'https' : 'http') . '://' . strtolower((string)($_SERVER['HTTP_HOST'] ?? '')) . '/' . ltrim($path, '/'));
            }
        }

        // A scheduled backup that is due starts after the page has been sent, so it does not depend on someone opening the admin.
        // A copy sent while nothing was due a moment ago asks nothing (PageCache::QUIET_SECONDS).
        if (!$this->updateCheck && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' && !($served && $this->pageCache()->isQuiet())) {
            register_shutdown_function(fn() => $this->runScheduledAfterResponse());
        }

        if (!$served) {
            $this->handleFront($path);
        }
    }

    /**
     * After a visit to the public site: the picture sizes the page named before they existed (Images), and the scheduled backup, when it is due. Only where the response can be finished before the work
     * starts (PHP-FPM, LiteSpeed), so no visitor ever waits for a backup; elsewhere the admin and the cron script (src/cron-backup.php) do it.
     */
    private function runScheduledAfterResponse(): void
    {
        try {
            $backupDue = $this->backupManager()->isRunDue();
            $releaseDue = $this->scheduleCheckIsDue();
            $picturesDue = $this->images->pendingCount() > 0;
            $this->aiTick();
            $jobsDue = $this->jobRunner()->pending(null, true) > 0;
            $retentionDue = $this->logRetention()->isDue();
            if (!$backupDue && !$releaseDue && !$picturesDue && !$jobsDue && !$this->omniClient()->isDue()) {
                // The logs' clean-up, once a day, is a few deletes: done here when nothing else is due, on every server.
                if ($retentionDue) {
                    $this->pruneLogs();
                }
                // Copies of pages may be sent for a while without asking again, before the application boots too.
                $this->pageCache()->markQuiet();
                return;
            }
            $finish = CronStatus::finishFunction();
            if ($finish === null) {
                return;
            }
            // The visitor's session is let go first (its lock would hold their next page), then the response, then the work.
            @session_write_close();
            $finish();
            if (function_exists('ignore_user_abort')) {
                @ignore_user_abort(true);
            }
            if (function_exists('set_time_limit')) {
                @set_time_limit(0);
            }
            // The picture sizes this page named before they were written, so the next visitor gets files the web server sends itself.
            if ($picturesDue) {
                $this->images->generatePending(microtime(true) + self::PICTURES_AFTER_RESPONSE_SECONDS);
            }
            // Background jobs (AI pictures): a few minutes' worth, one at a time; the next visit or the cron job goes on.
            if ($jobsDue) {
                $this->jobRunner()->work(microtime(true) + self::JOBS_AFTER_RESPONSE_SECONDS);
            }
            // Before the backup, so what it keeps is the site as it is now.
            if ($releaseDue) {
                $this->releaseScheduled(false);
            }
            if ($backupDue) {
                $this->backupManager()->runIfDue();
            }
            // After the backup, so a report that is due tells Omni how it went.
            $this->omniClient()->sendIfDue();
            if ($retentionDue) {
                $this->pruneLogs();
            }
        } catch (\Throwable) {
            // A backup that could not run is told by its own run (Backups, notifications); a visit is never broken by it.
        }
    }

    /**
     * After an admin page, once the response is finished: the scheduled entries, the AI schedules, the backup and the
     * report to Omni, whichever is due. Nothing is finished early when nothing is due.
     */
    private function runAdminDueAfterResponse(): void
    {
        try {
            $releaseDue = $this->scheduleCheckIsDue();
            $aiDue = (int)$this->systemMeta->get(self::AI_TICK_KEY) < time() - 60;
            $backupDue = $this->backupManager()->isRunDue();
            $omniDue = $this->omniClient()->isDue();
            $finish = CronStatus::finishFunction();
            if ((!$releaseDue && !$aiDue && !$backupDue && !$omniDue) || $finish === null) {
                return;
            }
            @session_write_close();
            $finish();
            if (function_exists('ignore_user_abort')) {
                @ignore_user_abort(true);
            }
            if (function_exists('set_time_limit')) {
                @set_time_limit(0);
            }
            if ($releaseDue) {
                $this->releaseScheduled(false);
            }
            if ($aiDue) {
                $this->aiTick();
            }
            if ($backupDue) {
                $this->backupManager()->runIfDue();
            }
            $this->omniClient()->sendIfDue();
        } catch (\Throwable) {
            // Each piece of work tells its own failures (Backups, Activity, Admin > Omni); a screen is never broken by it.
        }
    }

    /**
     * After an admin page: the report to Omni, when it is due. Where the response can be finished first nobody waits for it;
     * elsewhere it is sent before the page ends (at most once in RETRY_AFTER_FAILURE when Omni does not answer).
     */
    private function sendOmniReportAfterResponse(): void
    {
        try {
            if (!$this->omniClient()->isDue()) {
                return;
            }
            $finish = CronStatus::finishFunction();
            if ($finish !== null) {
                @session_write_close();
                $finish();
                if (function_exists('ignore_user_abort')) {
                    @ignore_user_abort(true);
                }
            }
            $this->omniClient()->sendIfDue();
        } catch (\Throwable) {
            // What went wrong is kept with the connection and shown on Admin > Omni.
        }
    }

    /**
     * Publishes the scheduled entries whose time has come (src/ScheduledPublishing.php) and says how many. With `$throttle`
     * at most once a minute, for the places that call it often (the admin, visits).
     */
    /** For the command line (src/cron-backup.php): writes missing picture sizes for `$seconds` at most (Images::fill()). How many. */
    public function fillImageVariants(int $seconds): int
    {
        if (function_exists('set_time_limit')) {
            @set_time_limit($seconds + 30);
        }
        return $this->images->fill(microtime(true) + $seconds);
    }

    /** For the command line (src/cron-backup.php): works background jobs for `$seconds` at most. How many. */
    public function runJobs(int $seconds): int
    {
        if (function_exists('set_time_limit')) {
            @set_time_limit($seconds + 300);
        }
        $this->aiTick(false);
        $this->pruneLogs();
        $renewed = $this->shop()->tick(false);
        return $renewed + $this->jobRunner()->work(microtime(true) + $seconds);
    }

    /** Queues the AI schedules' posts that are due (AiWriter::tick); with `$throttle` at most once a minute, for visits and the admin. */
    private function aiTick(bool $throttle = true): int
    {
        try {
            if ($throttle && (int)$this->systemMeta->get(self::AI_TICK_KEY) >= time() - 60) {
                return 0;
            }
            $this->systemMeta->set(self::AI_TICK_KEY, (string)time());
            return $this->aiWriter()->tick();
        } catch (\Throwable) {
            return 0;
        }
    }

    public function releaseScheduled(bool $throttle = true): int
    {
        if ($throttle && !$this->scheduleCheckIsDue()) {
            return 0;
        }
        $this->systemMeta->set(self::SCHEDULE_CHECKED_KEY, (string)time());
        try {
            return count($this->scheduledPublishing()->release());
        } catch (\Throwable) {
            // The next check tries again; an entry that cannot be written stays scheduled and visible as such in the admin.
            return 0;
        }
    }

    private function scheduleCheckIsDue(): bool
    {
        return (int)$this->systemMeta->get(self::SCHEDULE_CHECKED_KEY) < time() - 60;
    }

    private function scheduledPublishing(): ScheduledPublishing
    {
        return $this->scheduledPublishingService ??= new ScheduledPublishing(
            $this->content,
            $this->contentIndex,
            $this->revisions,
            SiteSettings::timeZone($this->settings),
            function (array $released): void {
                // What visitors see changed: the same as a save in the admin.
                $this->content->forget();
                $this->frontCache()->purgeAll();
                $this->contentIndex->bump();
                foreach ($released as $entry) {
                    $this->logActivity('content.scheduled_publish', 'info', $entry['type'], $entry['slug'] . '.' . $entry['lang'], 'Published on schedule: ' . $entry['title'] . '.', $entry);
                }
                $this->notifications->create([
                    'type' => 'content',
                    'title' => count($released) === 1 ? 'Published on schedule: ' . $released[0]['title'] : count($released) . ' entries published on schedule',
                    'body' => implode(', ', array_map(static fn(array $entry): string => $entry['title'], $released)),
                    'target_url' => '/admin/edit?' . http_build_query(['type' => $released[0]['type'], 'slug' => $released[0]['slug'], 'lang' => $released[0]['lang']]),
                ]);
            }
        );
    }

    /** For the command line (src/cron-backup.php): the scheduled backup when it is due, and what became of it. */
    public function runScheduledBackup(): string
    {
        $result = $this->backupManager()->runIfDue();
        // The System screen says when the cron job was last seen.
        $this->systemMeta->set(CronStatus::META_KEY, date('c'));
        try {
            $this->omniClient()->sendIfDue();
        } catch (\Throwable) {
            // Shown on Admin > Omni; the cron job's own answer is about the backup.
        }
        return $result;
    }

    private function contentEditor(): ContentEditor
    {
        return $this->contentEditor ??= new ContentEditor(
            $this->contentDir,
            $this->settings,
            $this->content,
            $this->contentIndex,
            $this->contentTypes(),
            $this->theme,
            $this->redirects,
            $this->htmlGuard(),
            fn(): BlockRegistry => $this->blockRuntime()->registry(),
            fn(?string $type = null): array => $this->taxonomies()->names($type),
            $this->revisions,
            $this->relations()
        );
    }

    /** References between entries (the relation field) and the questions asked about them. */
    private function relations(): Relations
    {
        return $this->relationsService ??= new Relations($this->contentIndex, $this->content, $this->contentTypes(), $this->settings, $this->contentDir, $this->revisions);
    }

    private function revisionAdmin(): RevisionAdmin
    {
        return $this->revisionAdminService ??= new RevisionAdmin(
            $this->revisions,
            $this->contentEditor(),
            $this->content,
            $this->contentDir,
            fn(): array => $this->settings,
            fn(string $action, string $level, ?string $type, ?string $id, string $message, array $context) => $this->logActivity($action, $level, $type, $id, $message, $context)
        );
    }

    private function contentAdmin(): ContentAdmin
    {
        return $this->contentAdminService ??= new ContentAdmin(
            $this->contentDir,
            $this->content,
            $this->contentIndex,
            $this->contentTypes(),
            $this->contentEditor(),
            $this->entryTranslations(),
            $this->revisions,
            $this->redirects,
            fn(): array => $this->settings,
            fn(): Taxonomies => $this->taxonomies(),
            fn(): PublicPaths => $this->publicPaths(),
            fn(): LinkScanner => $this->linkScanner(),
            fn(string $action, string $level, ?string $type, ?string $id, string $message, array $context) => $this->logActivity($action, $level, $type, $id, $message, $context),
            $this->relations(),
            Shop::enabled($this->content->getTypes()) && $this->systemDatabase->isAvailable() ? function (array $items): array {
                $stored = $this->shopStock()->all();
                $states = [];
                foreach ($items as $item) {
                    $id = (string)($item->meta['translation_id'] ?? '');
                    $custom = is_array($item->meta['custom_fields'] ?? null) ? $item->meta['custom_fields'] : [];
                    $states[$id] = ShopStock::states($stored[$id] ?? [], $custom);
                }
                return $states;
            } : null
        );
    }

    private function entryForm(): EntryForm
    {
        return $this->entryFormService ??= new EntryForm(
            $this->contentDir,
            $this->content,
            $this->contentTypes(),
            $this->contentEditor(),
            $this->entryTranslations(),
            $this->formsAdmin(),
            $this->redirects,
            $this->revisions,
            $this->revisionAdmin(),
            $this->theme,
            fn(): array => $this->settings,
            fn(): array => $this->themeSettings,
            fn(): Taxonomies => $this->taxonomies(),
            fn(): LinkScanner => $this->linkScanner(),
            fn(): BlockRegistry => $this->blockRuntime()->registry(),
            fn(): PresetLibrary => $this->presetLibrary(),
            fn(string $path): string => $this->buildAbsoluteUrl($path),
            $this->relations()
        );
    }

    private function contentTransfer(): ContentTransfer
    {
        return $this->contentTransferService ??= new ContentTransfer(
            $this->contentCsv(),
            $this->content,
            fn(): array => $this->rebuildContentIndex(),
            fn(string $action, string $level, ?string $type, ?string $id, string $message, array $context) => $this->logActivity($action, $level, $type, $id, $message, $context),
            $this->importRuns()
        );
    }

    /** The history of the imports (Admin > Imports), where one row can be undone. */
    private function importRuns(): ImportRuns
    {
        return new ImportRuns($this->basePath . '/storage/import/runs', $this->contentDir);
    }

    private function menuAdmin(): MenuAdmin
    {
        return $this->menuAdminService ??= new MenuAdmin(
            $this->menus(),
            fn(): array => $this->settings,
            fn(string $action, string $level, ?string $type, ?string $id, string $message, array $context) => $this->logActivity($action, $level, $type, $id, $message, $context),
            new MenuSources($this->content, fn(): Taxonomies => $this->taxonomies(), fn(): array => $this->settings),
            function (string $key, string $lang): string {
                $this->menuStrings[$lang] ??= $this->loadTranslations($lang);
                return (string)($this->menuStrings[$lang][$key] ?? '');
            },
            $this->permissions->can($this->auth->user(), 'settings.manage')
                ? fn(string $location, string $menu): bool => $this->siteSettings()->setMenuLocation($location, $menu)
                : null,
            fn(): array => $this->theme->iconNames(),
            fn(): array => array_map(static fn(array $role): string => $role['label'], $this->permissions->allRoles())
        );
    }

    private function logAdmin(): LogAdmin
    {
        return $this->logAdminService ??= new LogAdmin(
            $this->activityLogs,
            $this->emailLogs,
            fn(string $action, string $level, ?string $type, ?string $id, string $message, array $context) => $this->logActivity($action, $level, $type, $id, $message, $context),
            $this->emailResend()
        );
    }

    private function adminNotices(): AdminNotices
    {
        return $this->adminNoticesService ??= new AdminNotices(
            $this->notifications,
            fn(): UpdateService => $this->updates(),
            fn(): array => $this->systemStatus()->checks($this->siteLimits()->summary())
        );
    }

    private function updateInstaller(): UpdateInstaller
    {
        if ($this->updateInstallerService !== null) {
            return $this->updateInstallerService;
        }
        // Resolve a real public entry before the code swap; the health request must render it with the new code.
        $contentPath = null;
        foreach ($this->publicPaths()->map() as $path => $title) {
            if ($path !== '' && !in_array($path, $this->settings['languages']['available'] ?? [], true)) {
                $contentPath = '/' . $path;
                break;
            }
        }
        $sitemapEnabled = $this->sitemap()->enabled();
        return $this->updateInstallerService ??= new UpdateInstaller(
            $this->basePath,
            $this->systemDatabase,
            new MaintenanceMode($this->basePath),
            fn(string $url, string $destination, int $maxBytes): ?string => UpdateNetwork::download($url, $destination, $maxBytes),
            fn(string $token, string $version): array => UpdateNetwork::checkSite($this->getBaseUrl(), $token, $version, $contentPath, $sitemapEnabled),
            fn(string $level, string $message, array $context) => $this->logActivity('updates.install_step', $level, 'updates', 'install', $message, $context)
        );
    }

    private function updateAdmin(): UpdateAdmin
    {
        return $this->updateAdminService ??= new UpdateAdmin(
            fn(): UpdateService => $this->updates(),
            $this->adminNotices(),
            fn(): BackupAdmin => $this->backupAdmin(),
            fn(): UpdateInstaller => $this->updateInstaller(),
            $this->systemMeta,
            $this->backups,
            $this->contentDir,
            $this->basePath,
            fn(string $action, string $level, ?string $type, ?string $id, string $message, array $context) => $this->logActivity($action, $level, $type, $id, $message, $context)
        );
    }

    private function sitemap(): Sitemap
    {
        return $this->sitemapService ??= new Sitemap(
            $this->content,
            fn(): array => $this->settings,
            fn(string $path): string => $this->buildAbsoluteUrl($path),
            fn(string $lang): array => $this->sitemapTerms($lang)
        );
    }

    private function feed(): Feed
    {
        return $this->feedService ??= new Feed(
            $this->content,
            fn(): array => $this->settings,
            fn(string $path): string => $this->buildAbsoluteUrl($path),
            fn(): Taxonomies => $this->taxonomies(),
            fn(string $taxonomy, string $termId, string $prefix): string => $this->buildTaxonomyPath($taxonomy, $termId, $prefix)
        );
    }

    /**
     * The pages of the terms (categories, tags, a site's own taxonomies) that have entries in a language, with the date of
     * the newest entry: what the sitemap lists of the taxonomies.
     *
     * @return array<int, array{path: string, lastmod: int}>
     */
    private function sitemapTerms(string $lang): array
    {
        $newest = [];
        foreach ($this->content->getTypes() as $type) {
            if (in_array($type, ['pages', 'forms'], true)) {
                continue;
            }
            foreach ($this->content->getItems($type, $lang, false, false) as $item) {
                foreach ($this->taxonomies()->names() as $name) {
                    foreach (Format::list($item->meta[$name] ?? null) as $termId) {
                        $key = $name . "\0" . $termId;
                        $newest[$key] = max($newest[$key] ?? 0, $item->mtime);
                        // The page of a parent lists its sub-terms' entries too, so it has them as well.
                        if ($this->taxonomies()->includesChildren($name)) {
                            foreach ($this->taxonomies()->ancestors($name, (string)$termId) as $above) {
                                $up = $name . "\0" . $above['id'];
                                $newest[$up] = max($newest[$up] ?? 0, $item->mtime);
                            }
                        }
                    }
                }
            }
        }
        $terms = [];
        foreach ($newest as $key => $mtime) {
            [$name, $termId] = explode("\0", $key, 2);
            $path = $this->buildTaxonomyPath($name, $termId, $this->langPrefix($lang));
            if ($path !== '') {
                $terms[] = ['path' => $path, 'lastmod' => $mtime];
            }
        }
        return $terms;
    }

    private function taxonomyPage(): TaxonomyPage
    {
        return $this->taxonomyPageService ??= new TaxonomyPage(
            $this->content,
            $this->theme,
            fn(): Taxonomies => $this->taxonomies(),
            fn(): ArchiveBuilder => $this->archiveBuilder(),
            fn(): LanguageAlternates => $this->languageAlternates(),
            fn(): array => $this->settings,
            fn(string $key, ?string $fallback = null): string => $this->translate($key, $fallback),
            fn(string $key, string $lang, array $settings): array => $this->archivePages()->settings($key, $lang, $settings)
        );
    }

    private function publicForms(): PublicForms
    {
        return $this->publicFormsService ??= new PublicForms(
            $this->formProcessor(),
            $this->formSubmissions,
            fn(): array => $this->settings,
            fn(string $key, ?string $fallback = null): string => $this->translate($key, $fallback),
            fn(string $path): string => $this->buildAbsoluteUrl($path),
            fn(string $to, string $subject, string $body, array $headers, array $attachments = []) => $this->sendEmailMessage($to, $subject, $body, $headers, $attachments),
            // By the visitor's address, since a robot that drops its cookies has a new session every time; and by the session, for
            // when the address cannot be told.
            fn(string $slug, int $seconds): bool => (time() - (int)($_SESSION['form_rate'][$slug] ?? 0)) < $seconds
                || (new ActionLimit($this->systemDatabase))->reached('form.sent', $this->formVisitor($slug), 1, $seconds),
            function (string $slug, string $text): void {
                $_SESSION['form_rate'][$slug] = time();
                (new ActionLimit($this->systemDatabase))->record('form.sent', $this->formVisitor($slug), $text !== '' ? 'text:' . $slug . ':' . $text : '');
            },
            function (string $slug, string $text): array {
                $limits = new ActionLimit($this->systemDatabase);
                return ['hour' => $limits->count('form.sent', $this->formVisitor($slug), 3600), 'repeats' => $text !== '' ? $limits->count('form.sent', 'text:' . $slug . ':' . $text, 86400) : 0];
            }
        );
    }

    /** The visitor as the limits of a form count them, '' when their address cannot be told. */
    private function formVisitor(string $slug): string
    {
        $address = $this->visitorAddress();
        return $address !== '' ? 'ip:' . $slug . ':' . $address : '';
    }

    private function settingsAdmin(): SettingsAdmin
    {
        return $this->settingsAdminService ??= new SettingsAdmin(
            $this->siteSettings(),
            $this->media,
            fn(): SiteLimits => $this->siteLimits(),
            fn(): BackupManager => $this->backupManager(),
            fn(): array => $this->settings,
            function (array $settings): void {
                $this->settings = $settings;
            },
            function (?array $input): array {
                $result = $input !== null ? $this->saveThemeSettings($input) : ['ok' => true];
                $this->themeSettings = $this->loadThemeSettings();
                return $result;
            },
            fn(string $to, string $subject, string $body, array $headers): bool => $this->sendEmailMessage($to, $subject, $body, $headers),
            fn(string $isoDate) => $this->updateBackupLastRun($isoDate),
            fn(string $action, string $level, ?string $type, ?string $id, string $message, array $context) => $this->logActivity($action, $level, $type, $id, $message, $context),
            function (): array {
                $this->blockRuntime()->resetYoutube();
                return $this->blockRuntime()->youtubePlaylist()->test();
            }
        );
    }

    private function adminChrome(): AdminChrome
    {
        return $this->adminChromeService ??= new AdminChrome(
            $this->notifications,
            $this->users,
            fn(): UpdateService => $this->updates(),
            fn(): SiteLimits => $this->siteLimits(),
            fn(): AdminNotices => $this->adminNotices(),
            fn(): array => $this->settings
        );
    }

    private function htmlGuard(): HtmlGuard
    {
        return $this->htmlGuard ??= new HtmlGuard(fn(): Environment => $this->markdownEnvironment(), fn(): BlockRegistry => $this->blockRuntime()->registry());
    }

    private function markdownConverter(): MarkdownConverter
    {
        return new MarkdownConverter($this->markdownEnvironment());
    }

    private function markdownEnvironment(): Environment
    {
        $environment = new Environment([
            'renderer' => ['soft_break' => "<br />\n"],
            // [text](javascript:…) and similar links lose their address instead of running script when clicked.
            'allow_unsafe_links' => false,
            // [text](address){target=_blank} opens a link in a new tab (with rel noopener); no other attribute is accepted.
            'attributes' => ['allow' => ['target', 'align']],
            // A wide table scrolls inside its own box; tabindex lets keyboard users scroll it.
            'table' => ['wrap' => ['enabled' => true, 'tag' => 'div', 'attributes' => ['class' => 'table-wrap', 'tabindex' => '0']]],
        ]);
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new TableExtension());
        // ~~struck~~ text, which the editor's Strike button writes.
        $environment->addExtension(new StrikethroughExtension());
        $environment->addExtension(new AttributesExtension());
        return $environment;
    }

    private function needsSession(string $path): bool
    {
        if (str_starts_with($path, 'admin') || isset($_COOKIE[session_name()])) {
            return true;
        }
        // The analytics script reports each visit with a POST; it must not hand every visitor a cookie.
        return !in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['GET', 'HEAD'], true) && !in_array($path, ['_a/collect', '_omni/command', ...self::MCP_PATHS], true);
    }

    /**
     * A public page seen without a session is the same for everyone, so a cache in front of the site (Varnish, a CDN) may keep it
     * for a minute; the browser asks again each time. With a session (an editor, who may see drafts) nothing keeps it. A response
     * that must never be kept says so itself later (no-store), which replaces this.
     */
    private function sendPublicCacheHeaders(): void
    {
        if (headers_sent()) {
            return;
        }
        if ($this->updateCheck || session_status() === PHP_SESSION_ACTIVE) {
            FrontCache::doNotKeep();
        }
        header($this->updateCheck || session_status() === PHP_SESSION_ACTIVE ? 'Cache-Control: private, no-store' : 'Cache-Control: public, max-age=0, s-maxage=' . self::PUBLIC_CACHE_SECONDS);
    }

    private function configureSession(): void
    {
        if (headers_sent()) {
            return;
        }
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        // PHP's own clean-up must not end a session before the admin's time without use does (Auth): PHP's default is 24 minutes.
        $idle = Auth::idleMinutes($this->settings['admin_idle_minutes'] ?? Auth::IDLE_MINUTES) * 60 + 300;
        if ((int)ini_get('session.gc_maxlifetime') < $idle) {
            ini_set('session.gc_maxlifetime', (string)$idle);
        }
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'secure' => $this->isHttpsRequest(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    /**
     * Sends a plain-HTTP request to HTTPS (RequestOrigin::httpsRedirect): 301 for GET and HEAD, 308 for the rest so a form keeps
     * its method and body. Not kept by any cache: a cache that does not tell HTTP from HTTPS would otherwise send HTTPS visitors
     * round in a loop. Whether it sent one.
     */
    private function redirectToHttps(): bool
    {
        if (PHP_SAPI === 'cli' || headers_sent()) {
            return false;
        }
        $target = $this->requestOrigin()->httpsRedirect((string)($_SERVER['REQUEST_URI'] ?? '/'));
        if ($target === null) {
            return false;
        }
        FrontCache::doNotKeep();
        $method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        http_response_code(in_array($method, ['GET', 'HEAD'], true) ? 301 : 308);
        header('Location: ' . $target);
        header('Cache-Control: no-store');
        return true;
    }

    private function isHttpsRequest(): bool
    {
        return $this->requestOrigin()->isHttps();
    }

    /** Where the request came from, believing the forwarded headers only from Settings > Trusted proxies (RequestOrigin). */
    private function requestOrigin(): RequestOrigin
    {
        return new RequestOrigin($_SERVER, RequestOrigin::parseList($this->settings['trusted_proxies'] ?? ''));
    }

    /** $shop: the shop's pages, which get the shop's Content-Security-Policy (SecurityHeaders) besides the public headers. */
    private function sendSecurityHeaders(bool $admin, bool $shop = false): void
    {
        if (headers_sent()) {
            return;
        }
        header('X-Content-Type-Options: nosniff');
        foreach (SecurityHeaders::for($admin ? 'admin' : ($shop ? 'shop' : 'page'), $this->isHttpsRequest(), !empty($this->settings['hsts'])) as $name => $value) {
            header($name . ': ' . $value);
        }
        if ($admin) {
            header('X-Frame-Options: DENY');
            header('Referrer-Policy: same-origin');
            header('Cache-Control: no-store, private');
            return;
        }
        header('X-Frame-Options: SAMEORIGIN');
        header('Referrer-Policy: strict-origin-when-cross-origin');
    }

    private function csrfToken(): string
    {
        $token = $_SESSION['_csrf_token'] ?? '';
        if (!is_string($token) || strlen($token) !== 64) {
            $token = bin2hex(random_bytes(32));
            $_SESSION['_csrf_token'] = $token;
        }
        return $token;
    }

    private function isValidCsrfRequest(): bool
    {
        $expected = $_SESSION['_csrf_token'] ?? '';
        $provided = $_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        return is_string($expected) && $expected !== '' && is_string($provided) && hash_equals($expected, $provided);
    }

    private function handleFront(string $path): void
    {
        // The product feed of Shop settings › Marketing, for Meta Commerce Manager and Google Merchant Center.
        if ($path === 'feeds/products.xml' && Shop::enabled($this->content->getTypes()) && $this->shopSettings()->all()['marketing']['feed']) {
            $this->shop()->productFeed();
            return;
        }
        $route = FrontRoute::resolve($path, $this->settings, $this->content->getTypes(), array_values(array_filter($this->taxonomies()->names(), [Taxonomies::class, 'isCustom'])));
        if ($route['kind'] === 'sitemap') {
            $this->renderSitemap();
            return;
        }
        if ($route['kind'] === 'robots') {
            $this->renderRobots();
            return;
        }
        if ($route['kind'] === 'feed') {
            if (!$this->feedIsShadowed($route)) {
                $this->renderFeed($route);
                return;
            }
            // An entry or page with that very name wins: it is read as the address it always was.
            $route = FrontRoute::resolve($path, $this->settings, $this->content->getTypes(), array_values(array_filter($this->taxonomies()->names(), [Taxonomies::class, 'isCustom'])), false);
        }

        $lang = $route['lang'];
        $segments = $route['segments'];
        $homeSlug = $route['home_slug'];
        $this->setLanguage($lang);
        $includeHidden = $this->auth->check();
        // A scheduled entry is not on the site before its time, not even for someone signed in (only the editor's preview).
        $this->content->viewAsSite(true);
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['form_slug']) && ($segments[0] ?? '') !== 'forms') {
            $formSlug = Slug::plain((string)($_POST['form_slug'] ?? ''));
            if ($formSlug !== '') {
                $formItem = FormTranslations::find($this->content, $formSlug, $lang, $includeHidden)['form'];
                if ($formItem) {
                    // A page kept by a cache may still send the old address of a form: it is the same form.
                    $_POST['form_slug'] = $formItem->slug;
                    $this->formStates[$formItem->slug] = $this->handleFormRequest($formItem, $lang, $path);
                }
            }
        }
        $currentUrl = $this->buildAbsoluteUrl($path);
        $viewDefaults = [
            'lang' => $lang,
            'lang_prefix' => $route['lang_prefix'],
            'current_lang' => $lang,
            'path_no_lang' => $route['path_no_lang'],
            'canonical_url' => $currentUrl,
            'theme_menus' => $this->menus()->forTheme($lang, $route['path_no_lang'], $this->visitorRole()),
        ];

        if ($route['kind'] === 'not_found') {
            $this->render404();
            return;
        }

        if ($route['kind'] === 'legacy_page') {
            header('Location: ' . $route['location'], true, 301);
            exit;
        }

        if ($route['kind'] === 'taxonomy') {
            $this->handleTaxonomy($segments, $lang, $viewDefaults);
            return;
        }

        // Lists (search, archives, and the blocks of a page) are what visitors see, also for someone signed in; a draft is seen
        // on its own page only, which is where $includeHidden is used.
        if ($route['kind'] === 'search') {
            $this->handleSearch($route, $viewDefaults, false);
            return;
        }

        if ($route['kind'] === 'archive' || $route['kind'] === 'entry') {
            $type = $route['type'];
            $slug = $route['slug'];
            if ($route['kind'] === 'archive') {
                $alternates = $this->languageAlternates()->forArchive($type);
                $archive = $this->archivePages()->forType($type, $lang, false, $_GET);
                if ($archive['page'] > 1 && !$archive['filtered']) {
                    // Each page of a listing is its own page for search engines.
                    $viewDefaults['canonical_url'] = $currentUrl . '?page=' . $archive['page'];
                }
                $view = [
                    'items' => $archive['items'],
                    'archive' => $archive,
                    'type' => $type,
                    'alternate_urls' => $alternates['urls'],
                    'alternate_default' => $alternates['default'],
                    'block_styles' => [$this->theme->blockStylesheetUrl(rtrim((string)($this->settings['base_url'] ?? ''), '/'), ($archive['settings']['layout'] ?? '') === 'map' ? ['latest', 'map'] : ['latest'])],
                    'block_scripts' => ($archive['settings']['layout'] ?? '') === 'map' ? array_values(array_filter([$this->theme->blockScriptUrl(rtrim((string)($this->settings['base_url'] ?? ''), '/'), ['map'])])) : [],
                    'noindex_page' => $archive['filtered'],
                ] + $viewDefaults;
                $view = $this->archivePages()->drawn($type, $lang, $path, $this->twig, $view);
                $this->render($this->templates()->forArchive($type, $lang), $view);
                return;
            }

            if ($type === 'forms') {
                // A form is one thing in every language: its address works in each, and an old address of one translated copy leads to it.
                $found = FormTranslations::find($this->content, $slug, $lang, $includeHidden);
                $item = $found['form'];
                if ($item !== null && $found['alias_lang'] !== '') {
                    header('Location: /' . ContentPaths::build('forms', $item->slug, $found['alias_lang'], $homeSlug, (string)($this->settings['languages']['default'] ?? 'en')), true, 301);
                    exit;
                }
            } else {
                $item = $this->content->find($type, $slug, $lang, $includeHidden, false);
            }
            if (!$item) {
                $this->render404();
                return;
            }
            if (ContentPaths::isRoot($type) && $this->content->find('pages', $slug, $lang, $includeHidden, false) === null) {
                // The old address of a post (/posts/my-post): its address now is at the root of the site. (A post whose address a page
                // of the same name took stays where it is, so it can still be read.)
                header('Location: /' . ContentPaths::build($type, $item->slug, $lang, $homeSlug, (string)($this->settings['languages']['default'] ?? 'en')), true, 301);
                exit;
            }
            $this->renderEntry($type, $item, $lang, $path, $viewDefaults, $currentUrl);
            return;
        }

        $slug = $route['slug'];
        $page = $this->content->find('pages', $slug, $lang, $includeHidden, false);
        if (!$page) {
            // Posts have their address at the root too, after the pages.
            foreach (ContentPaths::ROOT_TYPES as $type) {
                if ($type === 'pages' || !in_array($type, $this->content->getTypes(), true)) {
                    continue;
                }
                $post = $this->content->find($type, $slug, $lang, $includeHidden, false);
                if ($post) {
                    $this->renderEntry($type, $post, $lang, $path, $viewDefaults, $currentUrl);
                    return;
                }
            }
            $this->render404();
            return;
        }
        $page->html = $this->applyShortcodes($page->html, $lang, $path);

        $viewDefaults['canonical_url'] = $this->resolveCanonicalUrl(
            $page->meta['seo']['canonical'] ?? null,
            $currentUrl
        );
        $alternates = $this->languageAlternates()->forItem('pages', $page->slug);
        $languageLinks = $this->languageAlternates()->languageLinks('pages', $page);
        $template = $slug === $homeSlug ? 'templates/home.twig' : $this->templates()->forItem($page);
        $this->render($template, [
            'item' => $page,
            'alternate_urls' => $alternates['urls'],
            'alternate_default' => $alternates['default'],
            'language_links' => $languageLinks,
        ] + $this->frontItemData($page, $lang, $path, $viewDefaults, $template === 'templates/home.twig') + $viewDefaults);
    }

    /**
     * One entry of a content type (a post, a project, a form) drawn with its template.
     *
     * @param array<string, mixed> $viewDefaults
     */
    private function renderEntry(string $type, ContentItem $item, string $lang, string $path, array $viewDefaults, string $currentUrl): void
    {
        $item->html = $this->applyShortcodes($item->html, $lang, $path);

        $viewDefaults['canonical_url'] = $this->resolveCanonicalUrl(
            $item->meta['seo']['canonical'] ?? null,
            $currentUrl
        );
        $alternates = $this->languageAlternates()->forItem($type, $item->slug);
        $languageLinks = $this->languageAlternates()->languageLinks($type, $item);
        if ($type === 'forms') {
            $formState = $this->handleFormRequest($item, $lang, $path);
            $item = $this->publicForms()->localized($item, $lang, fn(string $markdown): string => $this->applyShortcodes((string)$this->markdown->convert($markdown), $lang, $path));
            $this->render($this->templates()->forItem($item), [
                'item' => $item,
                'form_fields' => $formState['fields'],
                'form_values' => $formState['values'],
                'form_errors' => $formState['errors'],
                'form_success' => $formState['success'],
                'form_message' => $formState['message'],
                'form_action' => $formState['action'],
                'form_honeypot' => $formState['honeypot'],
                'form_shown' => $formState['shown'],
                'form_redirect' => $formState['redirect'],
            ] + $viewDefaults + [
                'alternate_urls' => $alternates['urls'],
                'alternate_default' => $alternates['default'],
                'language_links' => $languageLinks,
            ]);
            return;
        }
        $this->render($this->templates()->forItem($item), [
            'item' => $item,
            'alternate_urls' => $alternates['urls'],
            'alternate_default' => $alternates['default'],
            'language_links' => $languageLinks,
        ] + $this->frontItemData($item, $lang, $path, $viewDefaults, false) + $viewDefaults);
    }

    /**
     * Rendered blocks, their stylesheets, and structured data for a page or single item.
     *
     * @param array<string, mixed> $viewDefaults
     * @return array<string, mixed>
     */
    private function frontItemData(ContentItem $item, string $lang, string $path, array $viewDefaults, bool $isHome): array
    {
        $pageBlocks = null;
        $raw = $item->meta['blocks'] ?? null;
        // The page of a type built with blocks: the blocks of its template, drawn for this entry (its fields, its text, its own blocks).
        $built = $isHome ? null : $this->templates()->builtBlocks($item);
        if ($built !== null) {
            $pageBlocks = $this->blockRuntime()->renderTemplate($built, $item, $lang, $path, $this->twig, $viewDefaults + ['block_preview' => $this->entryPreview]);
        } elseif (is_array($raw) && $raw !== []) {
            // The sidebar template places the text itself, so blocks must not repeat it.
            $bodyInTemplate = !$isHome && $this->templates()->forItem($item) === 'templates/sidebar.twig';
            $pageBlocks = $this->blockRuntime()->renderer($lang, $path, $this->twig)->render(array_values($raw), $viewDefaults + [
                'item' => $item,
                'body_html' => $bodyInTemplate ? '' : $item->html,
                'block_preview' => $this->entryPreview,
            ]);
        }
        // The strip of the gallery (a page drawn from a template built with blocks places its own) and the map of a type with a place.
        $strip = $built !== null || $isHome ? 'off' : (string)($this->singleLayouts()->forType($item->type, $this->themeSettings)['options'][ContentTypes::STRIP_OPTION] ?? 'off');
        $page = $this->blockRuntime()->singlePage($item, $pageBlocks, $strip, $lang, $path, $this->twig, $viewDefaults);
        return [
            'page_blocks' => $pageBlocks,
            'block_styles' => $page['styles'],
            'block_scripts' => $page['scripts'],
            'gallery_strip' => $page['gallery_strip'],
            'structured_data' => array_merge(
                $this->structuredData()->forItem($item, $lang, (string)($viewDefaults['canonical_url'] ?? ''), $isHome, (string)($pageBlocks['image'] ?? '')),
                $pageBlocks['structured_data'] ?? []
            ),
            'og_type' => $item->type === 'posts' ? 'article' : 'website',
        ];
    }

    /** A picture of a playlist's video, kept on this site (see YouTubeThumbs). */
    private function handleYoutubeThumb(string $path): void
    {
        $file = $this->blockRuntime()->youtubeThumbFile($path, (string)($_GET['s'] ?? ''));
        if ($file === null) {
            http_response_code(404);
            header('Content-Type: text/plain; charset=utf-8');
            echo 'Not found';
            return;
        }
        header('Content-Type: image/jpeg');
        header('Content-Length: ' . (string)filesize($file));
        header('Cache-Control: public, max-age=86400');
        header('X-Content-Type-Options: nosniff');
        readfile($file);
    }

    private function handleSearch(array $route, array $viewDefaults, bool $includeHidden): void
    {
        $lang = $route['lang'];
        $documents = new SearchDocument(
            $this->blockRuntime()->registry(),
            $this->contentTypes(),
            fn(string $text): string => (string)$this->markdown->convert($text),
            $this->defaultLanguage()
        );
        $documents->cacheIn($this->basePath . '/storage/cache/search', trim((string)file_get_contents($this->basePath . '/VERSION')));
        $search = (new ContentSearch($this->content, $documents, $this->relations(), $this->blockRuntime()->placeTypes(), $this->taxonomies()))->search(
            $_GET['q'] ?? '', $lang, $includeHidden, $_GET['type'] ?? '', $_GET['page'] ?? 1, $_GET['area'] ?? '', $_GET['category'] ?? ''
        );
        $base = $this->buildAbsoluteUrl($route['lang_prefix'] . 'search');
        // Every link keeps the query and the filters it does not change, and starts at page 1 unless it is a page link.
        $link = static function (array $change = [], int $page = 1) use ($base, $search): string {
            $params = ['q' => $search['query'], 'type' => $search['type'], 'area' => $search['area'], 'category' => $search['category']];
            $params = array_filter(array_replace($params, $change), static fn(string $value): bool => $value !== '');
            if ($page > 1) {
                $params['page'] = $page;
            }
            return $base . '?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
        };
        $search['types'] = [];
        if ($search['counts'] !== [] || $search['type'] !== '') {
            $search['types'][] = ['value' => '', 'label' => $this->translate('search.all_types', 'All types'),
                'count' => array_sum($search['counts']), 'url' => $link(['type' => '']), 'active' => $search['type'] === ''];
            $counts = $search['counts'];
            if ($search['type'] !== '') {
                $counts[$search['type']] ??= 0;
            }
            ksort($counts);
            foreach ($counts as $type => $count) {
                $search['types'][] = ['value' => $type, 'label' => $this->searchTypeLabel($type, $lang), 'count' => $count,
                    'url' => $link(['type' => $type]), 'active' => $type === $search['type']];
            }
        }
        // The filters for places: by area and by category, each with a link that clears it.
        foreach (['areas' => 'area', 'categories' => 'category'] as $list => $param) {
            foreach ($search[$list] as &$option) {
                $option['url'] = $link([$param => $option['active'] ? '' : $option['value']]);
            }
            unset($option);
        }
        $search['clear_area'] = $link(['area' => '']);
        $search['clear_category'] = $link(['category' => '']);
        foreach ($search['hits'] as &$hit) {
            $hit['type_label'] = $this->searchTypeLabel($hit['item']->type, $lang);
        }
        unset($hit);
        // The same page numbers as an archive's: all up to eight, then gaps (Pagination).
        $links = array_map(static fn(array $n): array => ['page' => $n['number'], 'url' => $link([], $n['number']), 'current' => $n['current'], 'gap_before' => $n['gap_before']], Pagination::numbers((int)$search['page'], (int)$search['pages']));
        $search['pagination'] = [
            'page' => $search['page'], 'pages' => $search['pages'],
            'previous' => $search['page'] > 1 ? $link([], $search['page'] - 1) : '',
            'next' => $search['page'] < $search['pages'] ? $link([], $search['page'] + 1) : '',
            'links' => $links,
        ];
        $this->render('templates/search.twig', [
            'query' => $search['query'], 'results' => $search['results'], 'search' => $search,
            // Robots follow the SEO setting for search pages (noindex by default).
            'seo_kind' => 'search',
        ] + $viewDefaults);
    }

    private function searchTypeLabel(string $type, string $lang): string
    {
        $definition = $this->contentTypes()->definition($type, $lang, $this->defaultLanguage());
        return $definition['origin'] === '' ? $this->translate('type.' . $type, $definition['label']) : $definition['label'];
    }

    private function blockRuntime(): BlockRuntime
    {
        return $this->blockRuntime ??= new BlockRuntime(
            $this->basePath,
            $this->theme,
            $this->images,
            $this->systemMeta,
            $this->content,
            fn(): array => $this->settings,
            fn(): bool => $this->auth->check(),
            fn(): ContentTypes => $this->contentTypes(),
            fn(): string => $this->currentLang,
            fn(): string => $this->defaultLanguage(),
            fn(string $taxonomy, string $termId, string $lang): string => $this->taxonomyTermLabel($taxonomy, $termId, $lang),
            fn(string $path): string => $this->buildAbsoluteUrl($path),
            fn(string $markdown, string $lang, string $path): string => $this->applyShortcodes((string)$this->markdown->convert($markdown), $lang, $path),
            fn(string $slug, string $lang, string $path): string => $this->renderFormEmbedBySlug($slug, $lang, $path),
            fn(): Relations => $this->relations(),
            fn(): Taxonomies => $this->taxonomies(),
            fn(): ArchiveQuery => $this->archiveQuery(),
            fn(bool $includeHidden): ShopCatalogue => $this->shopCatalogue($includeHidden)
        );
    }

    /** The products as the shop blocks and the product page show them; with drafts for someone signed in. */
    private function shopCatalogue(bool $includeHidden = false): ShopCatalogue
    {
        return $this->shopCatalogueServices[$includeHidden ? 1 : 0] ??= new ShopCatalogue(
            $this->content,
            fn(): Taxonomies => $this->taxonomies(),
            fn(): ContentTypes => $this->contentTypes(),
            $this->shopStock(),
            fn(): string => $this->defaultLanguage(),
            $includeHidden,
            fn(string $lang): array => $this->shopSettings()->detailsFor($lang, $this->defaultLanguage()),
            $this->contentIndex
        );
    }

    /** Admin addresses served by one handler each, by the first part of the address after /admin. */
    private const ADMIN_ROUTES = [
        'theme' => 'handleTheme',
        'settings' => 'handleSettings',
        'index' => 'handleDashboard',
        'dashboard' => 'handleDashboard',
        'content' => 'handleAdminList',
        'content-bulk' => 'handleContentBulk',
        'search' => 'handleAdminSearch',
        'relations' => 'handleAdminRelations',
        'broken-references' => 'handleBrokenReferences',
        'system' => 'handleSystem',
        'activity-logs' => 'handleActivityLogs',
        'email-logs' => 'handleEmailLogs',
        'backups' => 'handleBackups',
        'updates' => 'handleUpdates',
        'omni' => 'handleOmni',
        'mcp' => 'handleMcpAdmin',
        'ai-publishing' => 'handleAiPublishing',
        'publishing-calendar' => 'handlePublishingCalendar',
        'ai-picture' => 'handleAiPicture',
        'mcp-authorize' => 'handleMcpAuthorize',
        'notification-read' => 'handleNotificationRead',
        'notifications-read-all' => 'handleNotificationsReadAll',
        'menus' => 'handleMenusList',
        'menus-new' => 'handleMenusNew',
        'menus-edit' => 'handleMenus',
        'media' => 'handleMedia',
        'forms' => 'handleFormsList',
        'forms-new' => 'handleFormsNew',
        'form-submissions' => 'handleFormSubmissions',
        'forms-export' => 'handleFormsExport',
        'form-file' => 'handleFormFile',
        'form-files-zip' => 'handleFormFilesZip',
        'import' => 'handleContentImport',
        'imports' => 'handleImports',
        'export' => 'handleContentExport',
        'translations' => 'handleTranslations',
        'content-types' => 'handleContentTypes',
        'taxonomies' => 'handleTaxonomies',
        'roles' => 'handleRoles',
        'redirects' => 'handleRedirects',
        'seo' => 'handleSeo',
        'analytics' => 'handleAnalytics',
        'revisions' => 'handleRevisions',
        'links' => 'handleLinks',
        'users' => 'handleUsersList',
        'users-edit' => 'handleUserEdit',
        'users-delete' => 'handleUserDelete',
        'second-factor' => 'handleSecondFactor',
        'edit' => 'handleEdit',
        'save' => 'handleSave',
        'block-presets' => 'handleBlockPresets',
        'markdown-visual' => 'handleMarkdownVisual',
        'media-picker' => 'handleMediaPicker',
        'delete' => 'handleDelete',
        'new' => 'handleNew',
    ];

    /** Admin addresses whose POST only reads, previews or exports, so the cache in front of the site stays as it is. */
    private const ADMIN_POSTS_THAT_CHANGE_NOTHING = ['search', 'markdown-visual', 'media-picker', 'block-presets', 'notification-read', 'notifications-read-all', 'forms-export', 'form-file', 'form-files-zip', 'export', 'omni', 'mcp', 'mcp-authorize', 'activity-logs', 'email-logs', 'ai-publishing', 'ai-picture', 'second-factor', 'shop-orders', 'shop-customers', 'shop-coupons', 'shop-subscriptions'];

    /**
     * Whether this POST saves an entry that visitors cannot see before or after it: a draft or a scheduled entry that stays
     * one, at the same address (a new one too). Its save leaves the kept pages alone. Anything else, or anything unsure,
     * empties them.
     */
    private function savesAHiddenEntry(string $action): bool
    {
        if ($action !== 'save' || !in_array((string)($_POST['status'] ?? ''), ['draft', ScheduledPublishing::STATUS], true)) {
            return false;
        }
        $type = $this->sanitizeType((string)($_POST['type'] ?? 'pages'));
        $original = (string)($_POST['original_slug'] ?? '');
        $originalLang = (string)($_POST['original_lang'] ?? '');
        if ($original === '') {
            return true; // a new entry, saved hidden
        }
        if ($original !== (string)($_POST['slug'] ?? $original) || ($originalLang !== '' && $originalLang !== (string)($_POST['lang'] ?? $originalLang))) {
            return false; // a move can carry its translations and menu links with it
        }
        try {
            $item = $this->content->find($type, $original, $originalLang !== '' ? $originalLang : null, true, false);
        } catch (\Throwable) {
            return false;
        }
        return $item !== null && in_array((string)$item->get('status', 'published'), ['draft', ScheduledPublishing::STATUS], true);
    }

    private function frontCache(): FrontCache
    {
        $host = (string)(parse_url((string)($this->settings['base_url'] ?? ''), PHP_URL_HOST) ?: ($_SERVER['HTTP_HOST'] ?? 'localhost'));
        if ($this->frontCacheService === null) {
            $this->frontCacheService = new FrontCache($this->systemMeta, $host);
            $this->frontCacheService->keepPages($this->pageCache());
        }
        return $this->frontCacheService;
    }

    /** The site's own copy of its public pages (docs/varnish.md). */
    private function pageCache(): PageCache
    {
        return $this->pageCacheService ??= new PageCache($this->systemMeta, $this->basePath . '/storage/cache/pages', trim((string)@file_get_contents($this->basePath . '/VERSION')));
    }

    /**
     * The key of the copy this request may be answered with, when it is one: a GET of the public site without a session or a query,
     * on the host the site's address says. Null otherwise, and then the page is made and not kept.
     */
    private function pageCacheKey(string $path): ?string
    {
        if ($this->updateCheck || session_status() === PHP_SESSION_ACTIVE) {
            return null;
        }
        $siteUrl = (string)($this->settings['base_url'] ?? '');
        $siteHost = (string)(parse_url($siteUrl, PHP_URL_HOST) ?: '');
        $port = parse_url($siteUrl, PHP_URL_PORT);
        if ($siteHost !== '' && $port !== null && $port !== false) {
            $siteHost .= ':' . $port;
        }
        // What a copy is served by before the application boots (public/index.php): the same host and proxies.
        $this->pageCache()->setFrontDoor($siteHost, RequestOrigin::parseList($this->settings['trusted_proxies'] ?? ''));
        // The query of the address the visitor asked for (a rewrite may have added parameters of its own).
        $query = (string)(parse_url((string)($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_QUERY) ?? '') . ($_GET === [] ? '' : '&');
        return $this->pageCache()->keyFor((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'), (string)($_SERVER['HTTP_HOST'] ?? ''), $this->isHttpsRequest(), $path, $query, $siteHost);
    }

    private function handleAdmin(string $path): void
    {
        $segments = explode('/', $path);
        $action = $segments[1] ?? 'index';
        if ($action === 'index' && (isset($_GET['type']) || isset($_GET['lang']))) {
            $action = 'content';
        }

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && !$this->isValidCsrfRequest()) {
            $this->rejectInvalidCsrf($action);
            return;
        }

        if ($this->loginController()->handle($action, (string)($_SERVER['REQUEST_METHOD'] ?? 'GET'), $_POST, $_GET, $this->clientIpAddress())) {
            return;
        }

        if (!$this->auth->check() || !$this->auth->refresh()) {
            // Back to the page after signing in: the screen a session ended on, or the MCP consent an AI assistant sent the person
            // to. Only for a page a browser opened (not a script's poll), and LoginController checks it is an admin address.
            $accept = (string)($_SERVER['HTTP_ACCEPT'] ?? '');
            if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' && ($action === 'mcp-authorize' || str_contains($accept, 'text/html'))) {
                $_SESSION[LoginController::AFTER_SIGN_IN] = (string)($_SERVER['REQUEST_URI'] ?? '');
            }
            $this->redirect('/admin/login');
            return;
        }

        // A role that requires a second factor, signed in with a password and without one: set it up before anything else.
        if ($action !== 'second-factor' && $this->secondFactor()->mustSetUp($this->auth->user(), $this->auth->method())) {
            $this->redirect('/admin/second-factor');
            return;
        }

        if (!$this->permissions->canAccessAction($this->auth->user(), $action)) {
            $this->logActivity('auth.forbidden', 'warning', 'admin_route', $action, 'Blocked unauthorized admin route.', [
                'action' => $action,
            ]);
            $this->renderForbidden();
            return;
        }
        // Bulk changes, import and export name their type in the request: the shop's products and looks need shop.manage.
        if (in_array($action, ['content-bulk', 'import', 'export'], true)) {
            $askedType = Slug::plain((string)($_POST['type'] ?? $_GET['type'] ?? ''));
            if ($askedType !== '' && $askedType !== 'forms' && !$this->canAccessContentType($askedType)) {
                $this->denyContentType($askedType);
                return;
            }
        }

        // The work that falls due runs after the screen is sent, where the response can be finished first (PHP-FPM,
        // LiteSpeed); elsewhere before it, as the only place it would run without the cron job.
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
            if (CronStatus::finishFunction() !== null) {
                register_shutdown_function(fn() => $this->runAdminDueAfterResponse());
            } else {
                $this->releaseScheduled();
                $this->aiTick();
                $this->backupManager()->runIfDue();
                register_shutdown_function(fn() => $this->sendOmniReportAfterResponse());
            }
        }

        // Whatever is sent from the admin may change what visitors see: the cache in front of the site is emptied (once, before
        // the handler, which may end the request with a redirect). Screens that only read, preview or export do not count.
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && !in_array($action, self::ADMIN_POSTS_THAT_CHANGE_NOTHING, true) && !isset($_GET['preview'])) {
            if (!$this->savesAHiddenEntry($action)) {
                // Saving an entry drops only the kept pages made from it, when Settings > Cache says so (PageCache, CacheTags).
                $this->frontCache()->purgeAll($action === 'save' && $this->sanitizeType((string)($_POST['type'] ?? 'pages')) !== 'forms');
            }
            $this->contentIndex->bump(); // what is derived from the whole site (the maps' data) is made again
        }

        if (isset(self::ADMIN_ROUTES[$action])) {
            $this->{self::ADMIN_ROUTES[$action]}();
            return;
        }
        if (isset(ShopController::ADMIN_SCREENS[$action])) {
            $this->shop()->{ShopController::ADMIN_SCREENS[$action]}();
            return;
        }

        if ($action === 'files') {
            $this->redirect('/admin/media?type=document&view=list');
            return;
        }

        $this->handleAdminList();
    }

    private function rejectInvalidCsrf(string $action): void
    {
        $this->logActivity('security.csrf_rejected', 'warning', 'admin_route', $action, 'Rejected a form submission without a valid CSRF token.', [
            'action' => $action,
        ]);
        http_response_code(419);
        $message = 'This form could not be verified. It may have expired, or the upload was larger than the server allows. Reload the page and try again.';
        if ($action === 'login' || !$this->auth->check()) {
            $this->loginController()->renderLogin($message);
            return;
        }
        $this->renderForbidden($message, 'Form expired');
    }

    private function loginController(): LoginController
    {
        return $this->loginControllerService ??= new LoginController(
            $this->auth,
            $this->loginThrottle,
            $this->users,
            $this->notifications,
            fn(): array => $this->settings,
            fn(string $path): string => $this->buildAbsoluteUrl($path),
            fn(string $action, string $level, ?string $type, ?string $id, ?string $message, array $context, ?array $actor) => $this->logActivity($action, $level, $type, $id, $message, $context, $actor),
            fn(string $template, array $data) => $this->render($template, $data),
            fn(string $path) => $this->redirect($path),
            static function (int $status, array $headers): void {
                http_response_code($status);
                foreach ($headers as $header) {
                    header($header);
                }
            },
            null,
            $this->secondFactor(),
            $this->basePath . '/storage/setup-code.json'
        );
    }

    private function secondFactor(): SecondFactor
    {
        return $this->secondFactorService ??= new SecondFactor($this->systemDatabase, $this->secretBox(), $this->systemMeta);
    }

    /** /admin/second-factor: a person's own second factor, and the super admin clearing someone else's. */
    private function handleSecondFactor(): void
    {
        $user = $this->auth->user() ?? [];
        $admin = new SecondFactorAdmin(
            $this->secondFactor(),
            $this->users,
            fn(string $action, string $level, ?string $type, ?string $id, string $message, array $context) => $this->logActivity($action, $level, $type, $id, $message, $context),
            SecondFactorAdmin::issuerFor((string)($this->settings['base_url'] ?? ''), (string)($_SERVER['HTTP_HOST'] ?? ''))
        );
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $this->redirect($admin->apply($user, $_POST));
            return;
        }
        $this->render('@admin/second-factor.twig', $admin->screen($user, $_GET, $this->secondFactor()->mustSetUp($user, $this->auth->method())) + [
            'title' => 'Second factor',
            'types' => $this->content->getTypes(),
            'user' => $this->auth->user(),
            'admin_section' => 'users',
            'current_type' => 'pages',
        ]);
    }

    private function handleDashboard(): void
    {
        $dashboard = $this->dashboardData()->build(
            fn(string $capability): bool => $this->permissions->can($this->auth->user(), $capability),
            fn(string $type): bool => $this->canAccessContentType($type)
        );
        $analytics = null;
        $can = fn(string $capability): bool => $this->permissions->can($this->auth->user(), $capability);
        if ($can('analytics.manage') && AnalyticsSettings::platform(AnalyticsSettings::from($this->settings)) && $this->analyticsStore()->isAvailable()) {
            $analytics = $this->analyticsAdmin()->reportsScreen(['range' => '90d']);
        }
        $this->render('@admin/dashboard.twig', [
            'title' => 'Dashboard',
            'dashboard' => $dashboard,
            'analytics' => $analytics,
            'types' => $this->content->getTypes(),
            'user' => $this->auth->user(),
            'admin_section' => 'dashboard',
            'current_type' => 'pages',
            'admin_storage_summary' => $dashboard['storage'],
        ]);
    }

    /** The storage limit typed on the settings form in megabytes, or null when this person may not change it or left it empty. */
    private function submittedStorageLimit(): ?int
    {
        return $this->permissions->can($this->auth->user(), 'limits.manage') ? SiteLimits::storageLimitFromForm($_POST) : null;
    }

    /** The active super admin people can write to when the storage is nearly full. @return array{name: string, email: string}|null */
    private function handleRoles(): void
    {
        if (!$this->permissions->can($this->auth->user(), 'roles.manage')) {
            $this->renderForbidden();
            return;
        }

        $roles = $this->roleAdmin();
        $superadmin = ($this->auth->user()['role'] ?? '') === 'superadmin';
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && (string)($_POST['action'] ?? '') === 'second_factor_roles') {
            if (!$superadmin) {
                $this->renderForbidden();
                return;
            }
            $known = array_keys($this->permissions->allRoles());
            $chosen = array_values(array_intersect($known, array_map('strval', (array)($_POST['second_factor_roles'] ?? []))));
            $this->secondFactor()->setRequiredRoles($chosen);
            $this->logActivity('roles.second_factor', 'warning', 'role', implode(',', $chosen), 'Roles that require a second factor changed.', ['roles' => $chosen]);
            $this->redirect('/admin/roles?saved=1');
            return;
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->redirect($roles->apply($this->permissions, $_POST));
            return;
        }

        $screen = $roles->screen($this->permissions);
        // The roles that may require a second factor, and the ones that hold the most (shop, settings, users), suggested.
        $suggested = [];
        foreach ($this->permissions->allRoles() as $key => $role) {
            $caps = $this->permissions->capabilitiesForRole((string)$key);
            $suggested[$key] = $key === 'superadmin' || array_intersect(['shop.manage', 'settings.manage', 'users.manage'], $caps) !== [];
        }
        $screen += [
            'second_factor_roles' => $this->secondFactor()->requiredRoles(),
            'second_factor_suggested' => $suggested,
            'all_roles' => $this->permissions->allRoles(),
            'can_require_second_factor' => $superadmin,
        ];

        $this->render('@admin/roles.twig', $screen + [
            'locked' => ['admin.access', 'users.self'],
            'saved' => isset($_GET['saved']),
            'created' => (string)($_GET['created'] ?? ''),
            'deleted' => isset($_GET['deleted']),
            'error' => (string)($_GET['error'] ?? ''),
            'error_role' => (string)($_GET['role'] ?? ''),
            'types' => $this->content->getTypes(),
            'user' => $this->auth->user(),
            'admin_section' => 'roles',
            'current_type' => 'pages',
        ]);
    }

    private function roleAdmin(): RoleAdmin
    {
        return $this->roleAdminService ??= new RoleAdmin(
            $this->systemMeta,
            $this->users,
            fn(string $action, string $level, ?string $type, ?string $id, string $message, array $context) => $this->logActivity($action, $level, $type, $id, $message, $context)
        );
    }

    /** The platform's analytics: the script of a page reports a view or an event, and nothing comes back. */
    private function handleCollect(): void
    {
        FrontCache::doNotKeep();
        header('Cache-Control: no-store');
        header('X-Content-Type-Options: nosniff');
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            http_response_code(405);
            header('Allow: POST');
            return;
        }
        $raw = (string)file_get_contents('php://input', false, null, 0, 4096);
        $payload = json_decode($raw, true);
        if (!is_array($payload)) {
            $payload = $_POST;
        }
        try {
            $this->analyticsCollector()->collect($payload, $_SERVER, $this->auth->check());
        } catch (\Throwable) {
            // Counting visits must never break a page, or tell anyone what went wrong.
        }
        http_response_code(204);
    }

    /** Counts a goal that happened on the server (a form that was sent) for the visit that caused it. */
    private function analyticsGoal(string $type, string $value, string $path): void
    {
        try {
            $this->analyticsCollector()->collect(['p' => '/' . ltrim($path, '/'), 'e' => $type, 'v' => $value], $_SERVER, $this->auth->check());
        } catch (\Throwable) {
            // A goal that cannot be counted is not worth an error.
        }
    }

    private function analyticsStore(): AnalyticsStore
    {
        return $this->analyticsStoreService ??= new AnalyticsStore($this->systemDatabase, $this->systemMeta, AnalyticsSettings::from($this->settings)['keep_months']);
    }

    private function analyticsCollector(): AnalyticsCollector
    {
        return $this->analyticsCollectorService ??= new AnalyticsCollector(fn(): AnalyticsStore => $this->analyticsStore(), fn(): array => $this->settings, new ActionLimit($this->systemDatabase));
    }

    private function analyticsAdmin(): AnalyticsAdmin
    {
        return $this->analyticsAdminService ??= new AnalyticsAdmin(
            $this->siteSettings(),
            $this->analyticsStore(),
            fn(): array => $this->settings,
            function (): void {
                $this->settings = $this->siteSettings()->load();
            },
            fn(string $action, string $level, ?string $type, ?string $id, string $message, array $context) => $this->logActivity($action, $level, $type, $id, $message, $context)
        );
    }

    /** Admin > Analytics: the settings, and the reports when the platform's analytics are on. */
    private function handleAnalytics(): void
    {
        $admin = $this->analyticsAdmin();
        $mayWriteCode = $this->permissions->can($this->auth->user(), 'content.raw_html');
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->redirect($admin->save($_POST, $mayWriteCode));
            return;
        }
        if ((string)($_GET['realtime'] ?? '') === '1') {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode($admin->now());
            return;
        }
        $export = (string)($_GET['export'] ?? '');
        if ($export !== '') {
            $file = $admin->export($export, $_GET);
            if ($file === null) {
                $this->render404();
                return;
            }
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="' . $file['name'] . '"');
            echo $file['body'];
            return;
        }
        $tab = $admin->tab((string)($_GET['tab'] ?? ''));
        $this->render('@admin/analytics.twig', [
            'tab' => $tab,
            'saved' => (string)($_GET['saved'] ?? '') === '1',
            'cleared' => (string)($_GET['cleared'] ?? '') === '1',
            'error' => (string)($_GET['error'] ?? ''),
            'user' => $this->auth->user(),
            'types' => $this->content->getTypes(),
            'admin_section' => 'analytics',
            'current_type' => 'pages',
        ] + ($tab === 'reports' ? $admin->reportsScreen($_GET) : []) + $admin->settingsScreen($mayWriteCode));
    }

    /** Admin > SEO: a tab for each part of how the site meets search engines and social networks. */
    private function handleSeo(): void
    {
        $admin = $this->seoAdmin();
        $tab = SeoAdmin::tab((string)($_GET['tab'] ?? ''));
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->redirect($admin->save($tab, $_POST));
            return;
        }
        $this->render('@admin/seo.twig', $admin->screen($tab) + [
            'saved' => (string)($_GET['saved'] ?? '') === '1',
            'error' => (string)($_GET['error'] ?? ''),
            'user' => $this->auth->user(),
            'types' => $this->content->getTypes(),
            'admin_section' => 'seo',
            'current_type' => 'pages',
        ]);
    }

    private function seoAdmin(): SeoAdmin
    {
        return $this->seoAdminService ??= new SeoAdmin(
            $this->siteSettings(),
            new SeoAudit($this->content, fn(): array => $this->settings),
            fn(): array => $this->settings,
            function (): void {
                $this->settings = $this->siteSettings()->load();
            },
            fn(): array => $this->themeSettings,
            fn(): array => $this->content->getTypes(),
            fn(): int => $this->redirects->isAvailable() ? $this->redirects->notFoundCount() : 0,
            fn(string $action, string $level, ?string $type, ?string $id, string $message, array $context) => $this->logActivity($action, $level, $type, $id, $message, $context)
        );
    }

    /**
     * Admin > Imports: the history of the imports (WordPress, WooCommerce, CSV), and one row of one undone (ImportRuns). A row of
     * the shop's products needs the shop's permission too.
     */
    private function handleImports(): void
    {
        $runs = $this->importRuns();
        $id = (string)($_GET['run'] ?? ($_POST['run'] ?? ''));
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $key = (string)($_POST['key'] ?? '');
            $row = $runs->open($id)?->row($key);
            $result = ['ok' => false, 'message' => 'That import or row is not there any more.'];
            if ($row !== null && str_starts_with((string)$row['path'], 'products/') && !$this->permissions->can($this->auth->user(), 'shop.manage')) {
                $result['message'] = 'Undoing a product needs the shop\'s permission.';
            } elseif ($row !== null) {
                $result = $runs->undo($id, $key, !empty($_POST['force']));
            }
            if ($result['ok']) {
                $this->rebuildContentIndex();
                $this->logActivity('import.undo', 'info', 'content', (string)($result['path'] ?? ''), $result['message'], ['run' => $id, 'row' => $key]);
            }
            $this->redirect('/admin/imports?' . http_build_query(['run' => $id, ($result['ok'] ? 'ok' : 'fail') => $result['message']]));
            return;
        }
        $run = $id !== '' ? $runs->get($id) : null;
        $this->render('@admin/imports.twig', [
            'runs' => $run === null ? $runs->all() : [],
            'run' => $run,
            'importers' => ImportRuns::IMPORTERS,
            'message_ok' => (string)($_GET['ok'] ?? ''),
            'message_fail' => (string)($_GET['fail'] ?? ''),
            'user' => $this->auth->user(),
            'admin_section' => 'content',
        ]);
    }

    private function handleRedirects(): void
    {
        $admin = $this->redirectAdmin();
        $repo = $this->redirects;
        $tab = (string)($_GET['tab'] ?? '') === 'missing' ? 'missing' : 'redirects';
        $showIgnored = $tab === 'missing' && (string)($_GET['show'] ?? '') === 'ignored';
        $form = $admin->blankForm();
        $error = '';
        $importReport = null;

        if ($_SERVER['REQUEST_METHOD'] === 'GET' && $tab === 'missing' && (string)($_GET['export'] ?? '') === 'missing') {
            $paths = $repo->notFoundPaths(trim((string)($_GET['q'] ?? '')), $showIgnored);
            $filename = 'not-found-' . ($showIgnored ? 'ignored-' : '') . gmdate('Y-m-d') . '.txt';
            header('Content-Type: text/plain; charset=utf-8');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            echo $paths === [] ? '' : implode("\n", array_map(static fn(string $path): string => '/' . $path, $paths)) . "\n";
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $result = $admin->apply($_POST, $this->currentUsername());
            if ($result['location'] !== null) {
                $this->redirect($result['location']);
                return;
            }
            $form = $result['form'];
            $error = $result['error'];
            $importReport = $result['report'];
            $tab = $result['tab'] ?? $tab;
        }

        $known = $this->publicPaths()->map();
        $filters = [
            'q' => trim((string)($_GET['q'] ?? '')),
            'origin' => (string)($_GET['origin'] ?? ''),
            'state' => (string)($_GET['state'] ?? ''),
        ];
        $perPage = 100;
        $page = max(1, (int)($_GET['page'] ?? 1));
        $total = $repo->count($filters);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $form = $admin->formFor((int)($_GET['edit'] ?? 0), isset($_GET['source']) ? (string)$_GET['source'] : null, (string)($_GET['target'] ?? ''));
        }

        $rows = $admin->rows($filters, $perPage, $page);
        // Links inside content that still use an old address (only for permanent redirects that are on).
        $linkCounts = null;
        if ($this->permissions->can($this->auth->user(), 'content.manage')) {
            $usable = array_column(array_filter($rows, static fn(array $r): bool => (bool)$r['enabled'] && (int)$r['status_code'] === 301), 'source');
            $linkCounts = $usable !== [] ? $this->linkScanner()->countBySource($usable) : [];
        }
        foreach ($rows as $i => $row) {
            $rows[$i]['links'] = $linkCounts === null ? null : ($linkCounts[$row['source']] ?? 0);
        }

        $this->render('@admin/redirects.twig', [
            'tab' => $tab,
            'rows' => $rows,
            'missing' => $tab === 'missing' ? $admin->missing(trim((string)($_GET['q'] ?? '')), 200, $showIgnored) : [],
            'show_ignored' => $showIgnored,
            'missing_ignored_total' => $repo->notFoundIgnoredCount(),
            'stats' => $repo->stats(),
            'missing_total' => $repo->notFoundCount(),
            'filters' => $filters,
            'page' => $page,
            'pages' => max(1, (int)ceil($total / $perPage)),
            'total' => $total,
            'form' => $form,
            'error' => $error !== '' ? $error : (string)($_GET['error'] ?? ''),
            'done' => (string)($_GET['done'] ?? ''),
            'done_count' => (int)($_GET['n'] ?? 0),
            'import_report' => $importReport,
            'known_paths' => array_slice($known, 0, 500, true),
            'store_ok' => $repo->isAvailable(),
            'types' => $this->content->getTypes(),
            'user' => $this->auth->user(),
            'admin_section' => 'redirects',
            'current_type' => 'pages',
        ]);
    }

    private function redirectAdmin(): RedirectAdmin
    {
        return $this->redirectAdminService ??= new RedirectAdmin(
            $this->redirects,
            $this->publicPaths(),
            fn(string $action, string $level, ?string $type, ?string $id, string $message, array $context) => $this->logActivity($action, $level, $type, $id, $message, $context)
        );
    }

    private function publicPaths(): PublicPaths
    {
        return $this->publicPathsService ??= new PublicPaths(
            $this->content,
            fn(): Taxonomies => $this->taxonomies(),
            fn(): array => $this->settings,
            fn(): string => $this->getBaseUrl()
        );
    }

    private function linkScanner(): LinkScanner
    {
        $hosts = [
            (string)(parse_url($this->getBaseUrl(), PHP_URL_HOST) ?? ''),
            explode(':', (string)($_SERVER['HTTP_HOST'] ?? ''))[0],
        ];
        return new LinkScanner(
            $this->contentDir,
            array_map('strval', $this->settings['languages']['available'] ?? [$this->defaultLanguage()]),
            $this->defaultLanguage(),
            $hosts
        );
    }

    /**
     * Links inside content that still use an old address. Lists where they are and, on request, points them at the
     * redirect's target, so visitors no longer take the detour. Only the address in the text changes.
     */
    private function handleLinks(): void
    {
        $raw = (string)($_POST['ids'] ?? $_GET['ids'] ?? '');
        $ids = array_values(array_unique(array_filter(array_map('intval', explode(',', $raw)), static fn(int $id): bool => $id > 0)));
        $map = $this->redirectAdmin()->linkFixes(array_slice($ids, 0, 50));
        $scanner = $this->linkScanner();
        $may = fn(string $type): bool => $this->canAccessContentType($type);

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && $map !== []) {
            $result = $this->contentEditor()->updateLinks($scanner, $map, $this->currentUsername(), $may);
            $this->logActivity('content.links_updated', 'info', 'links', implode(',', array_keys($map)), 'Links to changed addresses updated.', [
                'entries' => $result['files'],
                'links' => $result['links'],
                'addresses' => array_keys($map),
            ]);
            $this->redirect('/admin/links?ids=' . implode(',', $ids) . '&done=' . $result['files'] . '-' . $result['links'] . '-' . $result['failed']);
            return;
        }

        $entries = [];
        $total = 0;
        foreach ($scanner->find(array_keys($map)) as $found) {
            if (!$may($found['type'])) {
                continue;
            }
            $item = $this->content->find($found['type'], $found['slug'], $found['lang'], true, false);
            $found['title'] = $item !== null ? (string)($item->meta['title'] ?? $found['slug']) : $found['slug'];
            $found['edit_url'] = '/admin/edit?type=' . urlencode($found['type']) . '&slug=' . urlencode($found['slug']) . '&lang=' . urlencode($found['lang']);
            $entries[] = $found;
            $total += $found['count'];
        }
        $done = array_map('intval', explode('-', (string)($_GET['done'] ?? '')) + [0, 0, 0]);
        $this->render('@admin/links.twig', [
            'fixes' => array_map(fn(string $source, string $target): array => ['source' => $source, 'target' => $target], array_keys($map), array_values($map)),
            'skipped' => count($ids) - count($map),
            'ids' => implode(',', $ids),
            'entries' => $entries,
            'total' => $total,
            'done' => isset($_GET['done']) ? ['entries' => $done[0], 'links' => $done[1], 'failed' => $done[2]] : null,
            'types' => $this->content->getTypes(),
            'user' => $this->auth->user(),
            'admin_section' => 'redirects',
            'current_type' => 'pages',
        ]);
    }

    private function handleRevisions(): void
    {
        $seesForms = $this->permissions->can($this->auth->user(), 'forms.manage');

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $result = $this->revisionAdmin()->restore($_POST, $this->permissions->can($this->auth->user(), 'content.raw_html'), $seesForms, $this->currentUsername());
            if ($result['denied'] !== '') {
                $this->denyContentType($result['denied']);
                return;
            }
            $this->redirect($result['location']);
            return;
        }

        $screen = $this->revisionAdmin()->screen($_GET, $seesForms);
        if ($screen['denied'] !== '') {
            $this->denyContentType($screen['denied']);
            return;
        }
        if ($screen['location'] !== '') {
            $this->redirect($screen['location']);
            return;
        }
        $this->render($screen['template'], $screen['data'] + ['user' => $this->auth->user()]);
    }

    private function handleUsersList(): void
    {
        if (!$this->permissions->can($this->auth->user(), 'users.manage')) {
            $this->renderForbidden();
            return;
        }

        $filters = [
            'q' => trim((string)($_GET['q'] ?? '')),
            'role' => trim((string)($_GET['role'] ?? '')),
            'status' => trim((string)($_GET['status'] ?? '')),
        ];
        $this->render('@admin/users.twig', [
            'roles' => $this->permissions->allRoles(),
            'users' => $this->users->all($filters),
            'filters' => $filters,
            'types' => $this->content->getTypes(),
            'user' => $this->auth->user(),
            'admin_section' => 'users',
            'current_type' => 'pages',
            'saved' => isset($_GET['saved']),
            'deleted' => isset($_GET['deleted']),
        ]);
    }

    private function handleActivityLogs(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && trim((string)($_POST['activity_log_action'] ?? '')) === 'clear') {
            $this->redirect('/admin/activity-logs?cleared=' . $this->logAdmin()->clearActivity());
            return;
        }
        $this->render('@admin/activity-logs.twig', $this->logAdmin()->activity($_GET) + ['types' => $this->content->getTypes(), 'user' => $this->auth->user()]);
    }

    private function handleEmailLogs(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && trim((string)($_POST['email_log_action'] ?? '')) === 'clear') {
            $this->redirect('/admin/email-logs?cleared=' . $this->logAdmin()->clearEmail());
            return;
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && trim((string)($_POST['email_log_action'] ?? '')) === 'send_again') {
            $this->redirect($this->logAdmin()->sendAgain((int)($_POST['id'] ?? 0), (string)($this->settings['forms']['notifications']['from'] ?? ''), function (string $to, string $subject, string $text, array $headers, array $files, ?string $html, int $of): array {
                $ok = $this->sendEmailMessage($to, $subject, $text, $headers, $files, $html, $of);
                return ['ok' => $ok, 'id' => $this->lastEmailLogId];
            }));
            return;
        }
        if (isset($_GET['id'])) {
            $email = $this->logAdmin()->emailEntry($_GET, LogRetention::days($this->settings)['email_content_days']);
            if ($email === null) {
                $this->redirect('/admin/email-logs');
                return;
            }
            if (($_GET['part'] ?? '') === 'html') {
                // The email on its own, as it arrived, for the frame of its page.
                header_remove('Content-Security-Policy-Report-Only');
                foreach (EmailCopy::HEADERS as $name => $value) {
                    header($name . ': ' . $value);
                }
                header('Content-Type: text/html; charset=utf-8');
                echo EmailCopy::page((string)$email['email']['body_html']);
                return;
            }
            $this->render('@admin/email-log.twig', $email + ['types' => $this->content->getTypes(), 'user' => $this->auth->user()]);
            return;
        }
        $this->render('@admin/email-logs.twig', $this->logAdmin()->email($_GET) + ['types' => $this->content->getTypes(), 'user' => $this->auth->user()]);
    }

    private function handleNotificationRead(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            $this->redirect('/admin');
            return;
        }

        $id = (int)($_POST['id'] ?? 0);
        $target = $this->sanitizeAdminReturnUrl((string)($_POST['target_url'] ?? '/admin'));
        if ($id > 0 && $this->notifications->markRead($id)) {
            $this->logActivity('notification.read', 'info', 'notification', (string)$id, 'Notification marked as read.');
        }
        $this->redirect($target);
    }

    private function handleNotificationsReadAll(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            $this->redirect('/admin');
            return;
        }

        $count = $this->notifications->markAllRead();
        if ($count > 0) {
            $this->logActivity('notifications.read_all', 'info', 'notification', 'all', 'Notifications marked as read.', [
                'count' => $count,
            ]);
        }
        $this->redirect($this->sanitizeAdminReturnUrl((string)($_POST['return_to'] ?? '/admin')));
    }

    private function handleBackups(): void
    {
        $downloadBackup = trim((string)($_GET['download'] ?? ''));
        if ($downloadBackup !== '') {
            $this->downloadBackupSnapshot($downloadBackup, '/admin/backups');
            return;
        }

        $restoreTarget = trim((string)($_GET['restore'] ?? ''));
        if ($restoreTarget !== '' && ($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            $this->renderBackupRestore($restoreTarget);
            return;
        }

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && (string)($_POST['settings_section'] ?? '') === 'backup') {
            $this->redirect($this->settingsAdmin()->saveSection($_POST, 'backup'));
            return;
        }
        if ((string)($_GET['view'] ?? '') === 'settings') {
            $this->render('@admin/backup-settings.twig', $this->settingsAdmin()->sectionScreen($_GET) + [
                'title' => 'Backup settings',
                'types' => $this->content->getTypes(),
                'user' => $this->auth->user(),
                'admin_section' => 'backups',
                'current_type' => 'pages',
            ]);
            return;
        }

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $action = trim((string)($_POST['backup_action'] ?? ''));
            if ($action === 'restore') {
                $this->handleBackupRestore();
                return;
            }
            if ($action === 'fetch_remote' && !$this->permissions->can($this->auth->user(), 'backups.restore')) {
                $this->renderForbidden('Fetching backups from remote storage is limited to superadmins, as restoring is.');
                return;
            }
            $location = $this->backupAdmin()->apply($action, $_POST);
            if ($location !== null) {
                $this->redirect($location);
                return;
            }
        }

        // The bucket is only read when asked for (a link on the screen), and only for those who can restore from what it holds.
        $remote = null;
        if ((string)($_GET['remote'] ?? '') === '1' && $this->permissions->can($this->auth->user(), 'backups.restore')) {
            $remote = $this->backupAdmin()->remoteBackups();
        }

        $this->render('@admin/backups.twig', $this->backupAdmin()->overview() + [
            'remote_listing' => $remote,
            'title' => 'Backups',
            'types' => $this->content->getTypes(),
            'user' => $this->auth->user(),
            'admin_section' => 'backups',
            'current_type' => 'pages',
            'backup_status' => (string)($_GET['backup'] ?? ''),
            'delete_status' => (string)($_GET['deleted'] ?? ''),
            'backup_message' => trim((string)($_GET['backup_msg'] ?? '')),
        ]);
    }

    private function backupAdmin(): BackupAdmin
    {
        return $this->backupAdminService ??= new BackupAdmin(
            $this->backups,
            $this->backupManager(),
            $this->backupRuns,
            $this->notifications,
            $this->systemMeta,
            fn(): array => $this->settings,
            fn(string $isoDate) => $this->updateBackupLastRun($isoDate),
            function (bool $ok): void {
                $this->settings = $this->siteSettings()->load();
                $this->themeSettings = $this->loadThemeSettings();
                $this->menus()->forget();
                $this->taxonomies()->forget();
                if ($ok) {
                    $this->rebuildContentIndex();
                }
            },
            fn(string $action, string $level, ?string $type, ?string $id, string $message, array $context, ?array $actor) => $this->logActivity($action, $level, $type, $id, $message, $context, $actor)
        );
    }

    private function renderBackupRestore(string $filename, string $error = '', array $selected = []): void
    {
        if (!$this->permissions->can($this->auth->user(), 'backups.restore')) {
            $this->renderForbidden('Restoring backups is limited to superadmins.');
            return;
        }
        $screen = $this->backupAdmin()->restoreScreen($filename, $selected);
        if ($screen === null) {
            $this->redirect('/admin/backups?' . http_build_query(['backup' => 'fail', 'backup_msg' => 'Backup file not found.']));
            return;
        }

        $this->render('@admin/backup-restore.twig', $screen + [
            'title' => 'Restore backup',
            'types' => $this->content->getTypes(),
            'user' => $this->auth->user(),
            'admin_section' => 'backups',
            'current_type' => 'pages',
            'error' => $error,
            'current_version' => $this->updates()->currentVersion(),
        ]);
    }

    private function handleBackupRestore(): void
    {
        if (!$this->permissions->can($this->auth->user(), 'backups.restore')) {
            $this->renderForbidden('Restoring backups is limited to superadmins.');
            return;
        }
        $outcome = $this->backupAdmin()->restore($_POST, $this->auth->user());
        if ($outcome['location'] !== null) {
            $this->redirect($outcome['location']);
            return;
        }
        $this->renderBackupRestore($outcome['filename'], $outcome['error'], $outcome['selected']);
    }

    private function handleUpdates(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && (string)($_POST['settings_section'] ?? '') === 'updates') {
            $this->redirect($this->settingsAdmin()->saveSection($_POST, 'updates'));
            return;
        }
        if ((string)($_GET['view'] ?? '') === 'settings') {
            $this->render('@admin/update-settings.twig', $this->settingsAdmin()->sectionScreen($_GET) + [
                'title' => 'Update source',
                'types' => $this->content->getTypes(),
                'user' => $this->auth->user(),
                'admin_section' => 'updates',
                'current_type' => 'pages',
            ]);
            return;
        }
        $admin = $this->updateAdmin();
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $action = trim((string)($_POST['updates_action'] ?? ''));
            if ($action === 'pre_update_backup') {
                if (!$this->permissions->can($this->auth->user(), 'backups.manage')) {
                    $this->renderForbidden();
                    return;
                }
                $this->redirect($admin->backupFirst());
                return;
            }
            if ($action === 'check') {
                $this->redirect($admin->check());
                return;
            }
            if ($action === 'install') {
                $this->redirect($admin->install());
                return;
            }
            if ($action === 'rollback') {
                $this->redirect($admin->rollback());
                return;
            }
        }
        $this->render('@admin/updates.twig', $admin->screen($_GET) + ['types' => $this->content->getTypes(), 'user' => $this->auth->user()]);
    }

    private function handleUserEdit(): void
    {
        $id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
        $currentUser = $this->auth->user();
        $currentId = (int)($currentUser['id'] ?? 0);
        $canManageUsers = $this->permissions->can($currentUser, 'users.manage');
        if ($id === 0 && !$this->permissions->canCreateUsers($currentUser)) {
            $this->renderForbidden();
            return;
        }
        if ($id > 0 && !$this->permissions->canEditUser($currentUser, $id)) {
            $this->renderForbidden();
            return;
        }

        $saved = isset($_GET['saved']);
        $error = '';
        $user = $id > 0 ? $this->users->find($id) : null;
        if ($id > 0 && !$user) {
            $this->redirect('/admin/users');
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $result = $this->userAdmin()->save($id, $user, $currentUser, $_POST);
            if ($result['ok']) {
                if ($result['password_changed'] && $result['id'] === $currentId) {
                    unset($_SESSION['security_default_password']);
                }
                $this->redirect('/admin/users-edit?id=' . $result['id'] . '&saved=1');
                return;
            }
            $error = $result['error'];
            $user = array_merge($user ?: [], $result['payload'], ['id' => $id]);
        }

        $edited = $user ?: UserAdmin::blank($canManageUsers && (string)($_GET['kind'] ?? $_POST['kind'] ?? '') === UserRepository::AUTOMATION);
        $automation = UserRepository::isAutomation($edited);
        $this->render('@admin/user-edit.twig', [
            'title' => $canManageUsers ? ($id === 0 ? ($automation ? 'Add automation account' : 'Add user') : ($automation ? 'Edit automation account' : 'Edit user')) : 'Your profile',
            'edited_user' => $edited,
            'is_automation' => $automation,
            'roles' => $this->permissions->allRoles(),
            'is_new' => $id === 0,
            'error' => $error,
            'saved' => $saved,
            'can_manage_users' => $canManageUsers,
            'can_change_access' => $this->permissions->canChangeAccessForUser($currentUser, $id),
            'is_self' => $id > 0 && $id === $currentId,
            'second_factor' => $id > 0 && !$automation ? $this->secondFactor()->status($id) : null,
            'second_factor_required' => $this->secondFactor()->requiredFor($edited),
            'can_clear_second_factor' => ($currentUser['role'] ?? '') === 'superadmin' && $id !== $currentId,
            'second_factor_cleared' => isset($_GET['second_factor_cleared']),
            'types' => $this->content->getTypes(),
            'user' => $this->auth->user(),
            'admin_section' => 'users',
            'current_type' => 'pages',
        ]);
    }

    private function userAdmin(): UserAdmin
    {
        return $this->userAdminService ??= new UserAdmin(
            $this->users,
            $this->auth,
            $this->permissions,
            fn(string $action, string $level, ?string $type, ?string $id, string $message, array $context) => $this->logActivity($action, $level, $type, $id, $message, $context)
        );
    }

    private function handleUserDelete(): void
    {
        if (!$this->permissions->can($this->auth->user(), 'users.manage')) {
            $this->renderForbidden();
            return;
        }
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/admin/users');
            return;
        }
        $id = (int)($_POST['id'] ?? 0);
        $currentId = (int)($this->auth->user()['id'] ?? 0);
        if ($id <= 0 || $id === $currentId) {
            $this->renderForbidden();
            return;
        }
        $this->users->deactivate($id);
        $this->logActivity('users.deactivate', 'warning', 'user', (string)$id, 'User deactivated.');
        $this->redirect('/admin/users?deleted=1');
    }

    private function handleAdminList(): void
    {
        $askedType = Slug::plain((string)($_GET['type'] ?? 'pages')) ?: 'pages';
        if ($askedType !== 'forms' && !$this->canAccessContentType($askedType)) {
            $this->denyContentType($askedType);
            return;
        }
        $result = $this->contentAdmin()->listing($_GET, $this->permissions->can($this->auth->user(), 'redirects.manage'));
        if ($result['location'] !== '') {
            $this->redirect($result['location']);
            return;
        }
        $aiBulk = null;
        $listType = (string)($result['data']['current_type'] ?? '');
        if ($listType !== '' && $listType !== 'forms' && $this->canMakeAiPictures()) {
            $listLang = (string)($result['data']['lang'] ?? '');
            $slugs = array_map(static fn($item): string => $item instanceof ContentItem ? $item->slug : (string)($item['slug'] ?? ''), (array)($result['data']['items'] ?? []));
            $aiBulk = [
                'states' => $this->aiPictures()->bulkStates($listType, $listLang, $slugs),
                'progress' => $this->aiPictures()->bulkProgress($listType, $listLang),
                'picture_cost' => $this->aiUsage()->averagePictureCost(),
                'blocked' => $this->aiPictures()->blocked(),
            ];
        }
        $this->render('@admin/list.twig', $result['data'] + ['user' => $this->auth->user(), 'ai_bulk' => $aiBulk]);
    }

    private function handleContentBulk(): void
    {
        if (($_POST['bulk_action'] ?? '') === 'generate_images' && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $this->bulkGenerateImages();
            return;
        }
        $this->redirect($this->contentAdmin()->bulk(
            $_POST,
            ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST',
            $this->permissions->can($this->auth->user(), 'redirects.manage'),
            $this->currentUsername()
        ));
    }

    /** Content list > Bulk action > Generate main images: one picture per chosen entry, queued (docs/plans/ai-publishing-plan.md, phase 2). */
    private function bulkGenerateImages(): void
    {
        $chosen = $this->contentAdmin()->bulkSelection($_POST);
        $back = $chosen['back'];
        $say = fn(bool $ok, string $message) => $this->redirect($back . (str_contains($back, '?') ? '&' : '?') . http_build_query(['bulk' => $ok ? 'ok' : 'fail', 'bulk_msg' => $message]));
        if (!$this->canMakeAiPictures()) {
            $say(false, 'Pictures need the media library and an OpenAI key (Manage > AI publishing > Settings).');
            return;
        }
        if (!$chosen['valid'] || $chosen['slugs'] === []) {
            $say(false, 'Choose a bulk action and select at least one item.');
            return;
        }
        $entries = [];
        foreach ($chosen['slugs'] as $slug) {
            $item = $this->content->find($chosen['type'], $slug, $chosen['lang'], true, false);
            if ($item !== null) {
                $entries[] = ['type' => $chosen['type'], 'slug' => $slug, 'lang' => $chosen['lang'], 'has_image' => trim((string)($item->meta['main_image'] ?? '')) !== ''];
            }
        }
        $replace = ($_POST['ai_replace'] ?? '') === '1';
        $result = $this->aiPictures()->requestBulk($entries, $replace, $this->currentUsername());
        if ($result['ok']) {
            $this->logActivity('ai.bulk_pictures', 'info', $chosen['type'], $chosen['lang'], 'AI pictures queued in bulk.', ['queued' => $result['queued'], 'skipped' => $result['skipped'], 'replace' => $replace]);
        }
        $say($result['ok'], $result['ok']
            ? $result['queued'] . ' picture' . ($result['queued'] === 1 ? '' : 's') . ' queued.' . ($result['skipped'] > 0 ? ' ' . $result['skipped'] . ' already had a main image and were left as they are.' : '') . ' They are made one at a time; this list shows how far it is.'
            : $result['error']);
    }

    private function handleEdit(): void
    {
        if (($_GET['preview'] ?? '') === 'entry' && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $this->previewEntry();
            return;
        }
        $type = $this->sanitizeType((string)($_GET['type'] ?? 'pages'));
        if (!$this->canAccessContentType($type)) {
            $this->denyContentType($type);
            return;
        }
        $slug = Slug::plain((string)($_GET['slug'] ?? ''));
        $lang = Slug::plain((string)($_GET['lang'] ?? $this->defaultLanguage()));
        if ($type === 'forms' && $slug === '') {
            $lang = $this->defaultLanguage(); // a new form is built in the first language
        } elseif ($type === 'forms' && $lang !== $this->defaultLanguage()) {
            // A form is built once, in the first language; its other languages are translations edited in the same builder.
            $query = ['type' => 'forms', 'slug' => $slug, 'lang' => $this->defaultLanguage(), 'translate' => $lang] + array_diff_key($_GET, ['type' => 1, 'slug' => 1, 'lang' => 1]);
            $this->redirect('/admin/edit?' . http_build_query($query));
            return;
        }
        $user = $this->auth->user();
        // Generate (AI) next to the main image, for people who may edit content and keep pictures, once a key is set.
        $aiPicture = null;
        if ($type !== 'forms' && $this->permissions->can($user, 'content.manage') && $this->permissions->can($user, 'media.manage') && $this->aiSettings()->hasKey()) {
            $aiPicture = ['variants' => (int)$this->aiSettings()->all()['variants'], 'blocked' => $this->aiPictures()->blocked(), 'entry' => $type . '/' . $slug . '/' . $lang,
                'cost' => $slug !== '' ? $this->aiUsage()->forEntry($type . '/' . $slug . '/' . $lang) : null];
        }
        $form = $this->entryForm()->form($type, $slug, $lang, $_GET, $this->permissions->can($user, 'redirects.manage'));
        // A product's Stock box: what is on hand of it, or of each of its variants (docs/plans/shop-plan.md).
        $shopStock = null;
        if ($type === Shop::TYPE && Shop::enabled($this->content->getTypes())) {
            $values = is_array($form['type_values'] ?? null) ? $form['type_values'] : [];
            $shopStock = ['tracked' => !empty($values['track_stock']), 'rows' => $this->shopStock()->rowsFor((string)($form['meta_form']['translation_id'] ?? ''), $values)];
        }
        // A product's private files, in its Downloads card, for those who may manage them.
        $shopFiles = null;
        if ($shopStock !== null && $this->permissions->can($user, 'shop.manage')) {
            $productId = (string)($form['meta_form']['translation_id'] ?? '');
            $shopFiles = ['product' => $productId, 'files' => $this->shop()->admin()->productFiles($productId), 'max_mb' => ShopAdmin::maxFileMb()];
        }
        $this->render($type === 'forms' ? '@admin/form-edit.twig' : '@admin/edit.twig', $form + ['user' => $user, 'ai_picture' => $aiPicture, 'shop_stock' => $shopStock, 'shop_files' => $shopFiles]);
    }

    /**
     * JSON for the live preview of the content editor: the page the submitted, unsaved form would make, drawn by the theme through
     * the same way a visitor's page is. The form is read exactly as Save reads it (ContentEditor, including who may add raw HTML),
     * but nothing is written: no file, no history, no redirect. Whoever may edit the type may preview it.
     */
    private function previewEntry(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        $type = $this->sanitizeType((string)($_POST['type'] ?? 'pages'));
        if (!$this->canAccessContentType($type) || $type === 'forms') {
            http_response_code(403);
            echo json_encode(['error' => 'This cannot be previewed.']);
            return;
        }
        try {
            $result = $this->contentEditor()->save($type, $_POST, null, $this->permissions->can($this->auth->user(), 'content.raw_html'), $this->currentUsername(), true);
        } catch (\Throwable $e) {
            echo json_encode(['error' => 'The front matter cannot be read: ' . $e->getMessage()], JSON_UNESCAPED_UNICODE);
            return;
        }
        $slug = $result['slug'];
        $lang = $result['lang'];
        $item = $this->content->parseText($type, $slug, $lang, (string)$result['payload']);
        $homeSlug = (string)(($this->settings['home_page'] ?? '') !== '' ? $this->settings['home_page'] : 'index');
        $path = ContentPaths::build($type, $slug, $lang, $homeSlug, $this->defaultLanguage());

        $kept = [$_POST, $_GET, $_SERVER['REQUEST_METHOD'] ?? 'GET'];
        $_POST = [];
        $_GET = [];
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $this->content->showInstead($item);
        $this->entryPreview = true;
        ob_start();
        try {
            $this->handleFront($path);
        } finally {
            $html = (string)ob_get_clean();
            $this->entryPreview = false;
            $this->content->showInstead(null);
            $this->content->viewAsSite(false);
            [$_POST, $_GET, $_SERVER['REQUEST_METHOD']] = $kept;
        }
        http_response_code(200);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['html' => $html, 'path' => '/' . $path], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    }

    private function contentTypes(): ContentTypes
    {
        if ($this->contentTypes === null) {
            $this->contentTypes = new ContentTypes($this->theme);
            $this->contentTypes->showRelationsWith(fn(array $ids, array $types, string $lang): array => $this->relations()->resolve($ids, $types, $lang));
            $this->contentTypes->showReferencesWith(fn(string $id, string $type, string $path, string $lang): array => $this->relations()->referencedById($id, $type, $path, $lang));
        }
        return $this->contentTypes;
    }

    /**
     * Content of some types needs more than content.manage: forms hold visitors' personal data and decide
     * where notifications are sent, so only those who manage forms may open, change, or delete them.
     */
    /** Forms need forms.manage (their submissions hold visitors' data); the shop's products and looks need shop.manage. */
    private function canAccessContentType(string $type): bool
    {
        if ($type === 'forms') {
            return $this->permissions->can($this->auth->user(), 'forms.manage');
        }
        return $this->permissions->canManageType($this->auth->user(), $type);
    }

    private function denyContentType(string $type): void
    {
        $this->logActivity('auth.forbidden', 'warning', 'content_type', $type, 'Blocked access to a content type that needs more permission.', [
            'type' => $type,
            'uri' => (string)($_SERVER['REQUEST_URI'] ?? ''),
        ]);
        $this->renderForbidden();
    }

    private function defaultLanguage(): string
    {
        return (string)($this->settings['languages']['default'] ?? 'en');
    }

    private function presetLibrary(): PresetLibrary
    {
        return $this->presetLibrary ??= new PresetLibrary(
            $this->theme,
            $this->blockRuntime()->registry(),
            fn(string $value): string => Slug::plain($value)
        );
    }

    private function handleMediaPicker(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        $this->media->ensureDirectories();
        $this->media->migrateLegacyItems();
        $user = $this->auth->user();
        // Who may choose may upload too, when they may change content or the media library (as the main image's upload button lets them).
        $mayUpload = $this->permissions->can($user, 'content.manage') || $this->permissions->can($user, 'media.manage');
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            if (!$mayUpload) {
                http_response_code(403);
                echo json_encode(['ok' => false, 'message' => 'You may not upload to the media library.']);
                return;
            }
            $result = $this->mediaAdmin()->pickerUpload($_FILES['upload_file'] ?? null, (string)($_POST['kind'] ?? 'image'), $this->currentUsername());
            echo json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
            return;
        }
        echo json_encode($this->mediaAdmin()->picker($_GET) + ['can_upload' => $mayUpload, 'max_bytes' => $this->siteLimits()->maxUploadBytes()], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    }

    /** The Markdown of the content editor as the visual editor draws it, block by block (JSON out); nothing is stored. */
    private function handleMarkdownVisual(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            http_response_code(405);
            echo json_encode(['ok' => false, 'message' => 'POST only.']);
            return;
        }
        $body = (string)($_POST['body'] ?? '');
        if (strlen($body) > 2_000_000) {
            http_response_code(413);
            echo json_encode(['ok' => false, 'message' => 'The text is too long for the visual editor.']);
            return;
        }
        echo json_encode(['ok' => true] + (new VisualMarkdown(fn(): Environment => $this->markdownEnvironment()))->render($body), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    }

    /** Saves or deletes a site section from the block editor (JSON in, JSON out). */
    private function handleBlockPresets(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            http_response_code(405);
            echo json_encode(['ok' => false, 'message' => 'POST only.']);
            return;
        }
        $action = (string)($_POST['preset_action'] ?? '');
        $lang = Slug::plain((string)($_POST['lang'] ?? ''));
        $defaultLang = (string)($this->settings['languages']['default'] ?? 'en');
        $library = $this->presetLibrary();

        if ($action === 'save') {
            $blocks = json_decode((string)($_POST['blocks_json'] ?? ''), true);
            $result = $library->saveCustom(
                (string)($_POST['name'] ?? ''),
                (string)($_POST['description'] ?? ''),
                $lang,
                is_array($blocks) ? array_values($blocks) : []
            );
            if ($result['ok']) {
                $this->logActivity('presets.save', 'info', 'preset', (string)$result['id'], 'Block section saved.');
                foreach ($library->forEditor($lang, $defaultLang) as $preset) {
                    if ($preset['id'] === $result['id']) {
                        $result['preset'] = $preset;
                    }
                }
            } else {
                http_response_code(422);
            }
            echo json_encode($result, JSON_UNESCAPED_UNICODE);
            return;
        }

        if ($action === 'delete') {
            $id = (string)($_POST['id'] ?? '');
            $ok = $library->deleteCustom($id);
            if ($ok) {
                $this->logActivity('presets.delete', 'warning', 'preset', $id, 'Block section deleted.');
            } else {
                http_response_code(404);
            }
            echo json_encode(['ok' => $ok]);
            return;
        }

        http_response_code(400);
        echo json_encode(['ok' => false, 'message' => 'Unknown action.']);
    }

    private function handleSave(): void
    {
        // Only a form that was sent saves: the CSRF check above covers POST, so an address opened from another site writes nothing.
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            http_response_code(405);
            header('Allow: POST');
            return;
        }
        $type = $this->sanitizeType((string)($_POST['type'] ?? 'pages'));
        if (!$this->canAccessContentType($type)) {
            $this->denyContentType($type);
            return;
        }

        // A main image uploaded with the form replaces the address typed in the field.
        $main = $this->mediaAdmin()->uploadMainImage($_FILES['main_image_upload'] ?? null, $this->currentUsername());
        $uploadedImage = $main['url'];
        $storageBlocked = $main['blocked'];

        $postedFrontMatter = trim((string)($_POST['frontmatter'] ?? ''));
        if ($postedFrontMatter !== '') {
            try {
                Yaml::parse($postedFrontMatter);
            } catch (\Throwable $e) {
                // Nothing is written: the raw front matter must be readable first.
                $this->redirect('/admin/edit?type=' . urlencode($type) . '&slug=' . urlencode((string)($_POST['original_slug'] ?? $_POST['slug'] ?? '')) . '&lang=' . urlencode((string)($_POST['original_lang'] ?? $_POST['lang'] ?? '')) . '&frontmatter_error=' . urlencode($e->getMessage()));
                return;
            }
        }
        $result = $this->contentEditor()->save(
            $type,
            $_POST,
            $uploadedImage,
            $this->permissions->can($this->auth->user(), 'content.raw_html'),
            $this->currentUsername()
        );
        $slug = $result['slug'];
        $lang = $result['lang'];

        if ($result['moved'] && $result['moved_together']) {
            // Menu links follow a page whose address changed in every language.
            $old = $result['original_slug'];
            $defaultLang = $this->defaultLanguage();
            $homeSlug = (string)(($this->settings['home_page'] ?? '') !== '' ? $this->settings['home_page'] : 'index');
            $this->menus()->relink(ContentPaths::build($type, $old, $defaultLang, $homeSlug, $defaultLang), ContentPaths::build($type, $slug, $defaultLang, $homeSlug, $defaultLang));
        }

        $this->logActivity($result['was_existing'] ? 'content.update' : 'content.create', 'info', $type, $slug . ':' . $lang, ($result['was_existing'] ? 'Content updated.' : 'Content created.'), [
            'type' => $type,
            'slug' => $slug,
            'lang' => $lang,
            'title' => $result['title'],
            'status' => $result['status'],
            'renamed_from' => $result['moved'] ? $result['original_slug'] . ':' . $result['original_lang'] : '',
            'translations_renamed' => $result['translations_renamed'],
        ]);
        if ($type !== 'forms') {
            $this->aiAutoPicture($type, $slug, $lang, $this->currentUsername());
        }
        if ($type === Shop::TYPE && is_array($_POST['shop_stock'] ?? null)) {
            $this->saveShopStock($slug, $lang, $_POST['shop_stock']);
        }
        $this->redirect('/admin/edit?type=' . urlencode($type) . '&slug=' . urlencode($slug) . '&lang=' . urlencode($lang) . '&saved=1'
            . ($type === 'forms' && Slug::plain((string)($_POST['translate_lang'] ?? '')) !== '' ? '&translate=' . urlencode(Slug::plain((string)$_POST['translate_lang'])) : '')
            . ($result['html_neutralized'] ? '&notice=html' : ($storageBlocked ? '&notice=storage' : ''))
            . ($result['moved'] ? '&address=changed' : '')
            . ($result['slug_taken'] !== '' ? '&address_taken=' . urlencode($result['slug_taken']) : ''));
    }

    private function handleDelete(): void
    {
        $post = $_SERVER['REQUEST_METHOD'] === 'POST';
        $source = $post ? $_POST : $_GET;
        $type = $this->sanitizeType((string)($source['type'] ?? 'pages'));
        if (!$this->canAccessContentType($type)) {
            $this->denyContentType($type);
            return;
        }
        $result = $this->contentAdmin()->delete(
            $type,
            $source,
            $post,
            $this->permissions->can($this->auth->user(), 'redirects.manage'),
            $this->permissions->can($this->auth->user(), 'content.manage'),
            $this->currentUsername()
        );
        if ($result['location'] !== '') {
            $this->redirect($result['location']);
            return;
        }
        $this->render('@admin/delete.twig', $result['view'] + ['user' => $this->auth->user()]);
    }

    private function handleNew(): void
    {
        $type = $this->sanitizeType((string)($_GET['type'] ?? 'pages'));
        if (!$this->canAccessContentType($type)) {
            $this->denyContentType($type);
            return;
        }
        $slug = Slug::plain((string)($_GET['slug'] ?? ''));
        $lang = Slug::plain((string)($_GET['lang'] ?? ($this->settings['languages']['default'] ?? 'en')));
        $template = Slug::plain((string)($_GET['template'] ?? ''));
        if ($type === 'forms' && $slug === '' && $template === '') {
            // A new form starts from a ready-made one, or from nothing.
            $this->redirect('/admin/forms-new?lang=' . urlencode($lang));
            return;
        }

        $this->redirect('/admin/edit?type=' . urlencode($type) . '&slug=' . urlencode($slug) . '&lang=' . urlencode($lang) . ($template !== '' ? '&template=' . urlencode($template) : ''));
    }

    private function handleFormsNew(): void
    {
        $languages = array_map('strval', $this->settings['languages']['available'] ?? [$this->defaultLanguage()]);
        // A new form is built in the first language; the others are translations of it.
        $lang = $this->defaultLanguage();
        $this->render('@admin/forms-new.twig', [
            'templates' => FormTemplates::all($lang),
            'lang' => $lang,
            'languages' => $languages,
            'admin_section' => 'forms',
            'current_type' => 'forms',
            'types' => $this->content->getTypes(),
            'user' => $this->auth->user(),
        ]);
    }

    private function handleSettings(): void
    {
        $admin = $this->settingsAdmin();
        $post = $_SERVER['REQUEST_METHOD'] === 'POST';
        if (strtolower((string)($_GET['tab'] ?? '')) === 'theme' && !$post) {
            // The theme has its own page now.
            $this->redirect('/admin/theme');
            return;
        }
        // Backups' and Updates' settings are on those screens now, under their own permissions.
        $moved = SettingsAdmin::SECTIONS[strtolower((string)($_GET['tab'] ?? ''))] ?? null;
        if ($moved !== null && !$post) {
            $this->redirect($moved);
            return;
        }
        $downloadBackup = trim((string)($_GET['download_backup'] ?? ''));
        if ($downloadBackup !== '') {
            $this->downloadBackupSnapshot($downloadBackup);
            return;
        }
        $canLimits = $this->permissions->can($this->auth->user(), 'limits.manage');
        if ($post && (string)($_POST['storage_action'] ?? '') === 'recalculate') {
            $this->redirect($admin->recalculateStorage($canLimits));
            return;
        }
        // Settings > Cache > Build cache now asks for the addresses to open, then opens them from the browser.
        if (!$post && isset($_GET['cache_addresses'])) {
            header('Content-Type: application/json; charset=utf-8');
            header('Cache-Control: private, no-store');
            echo json_encode($this->cacheAddresses(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            return;
        }
        if ($post && (string)($_POST['cache_action'] ?? '') === 'clear') {
            $this->redirect($this->clearCacheNow());
            return;
        }
        if ($post) {
            $upload = $this->submittedUploadSettings();
            $next = $admin->save($_POST, [
                'storage_limit_mb' => $this->submittedStorageLimit(),
                'upload_limit_mb' => $upload['mb'],
                'upload_types' => $upload['types'],
            ], SettingsAdmin::tab((string)($_GET['tab'] ?? 'basics')));
            // The Cache section's switches live in the system database, next to the settings (PageCache, FrontCache).
            $cacheError = isset($_POST['cache_shown']) ? $this->saveCacheSettings($_POST) : '';
            $this->redirect($cacheError === '' ? $next : '/admin/settings?' . http_build_query(['tab' => 'cache', 'settings_error' => $cacheError]));
            return;
        }
        $this->render('@admin/settings.twig', $admin->screen($_GET, $canLimits, $this->listBackupSnapshots()) + [
            'user' => $this->auth->user(),
            'types' => $this->content->getTypes(),
            'cache' => $this->cacheScreen(),
        ]);
    }

    /**
     * Settings > Cache: the built-in copy of public pages (PageCache) and the Varnish in front of the site (FrontCache), what
     * each is doing now and what the last "Clear cache now" did. docs/varnish.md.
     *
     * @return array<string, mixed>
     */
    private function cacheScreen(): array
    {
        $front = $this->frontCache();
        $stats = $this->pageCache()->stats();
        return [
            'mode' => $front->mode(),
            'tag' => $front->cloudPanelTag(),
            'address' => $front->address(),
            'base_url' => trim((string)($this->settings['base_url'] ?? '')),
            'pages' => [
                'enabled' => $this->pageCache()->isEnabled(),
                'ttl' => $this->pageCache()->ttl(),
                'ttl_label' => PageCache::TTL_CHOICES[$this->pageCache()->ttl()],
                'ttl_choices' => PageCache::TTL_CHOICES,
                'targeted' => $this->pageCache()->refreshesChangedOnly(),
                'rebuild' => $this->pageCache()->rebuildsAfterChange(),
                'rebuild_max' => PageCache::REBUILD_MAX,
                'after_response' => CronStatus::finishFunction() !== null,
                'ttl_minutes' => intdiv(PageCache::TTL, 60),
                'max_entries' => PageCache::MAX_ENTRIES,
                'max_mb' => intdiv(PageCache::MAX_BYTES, 1000000),
                'entries' => $stats['entries'],
                'size' => Format::bytes($stats['bytes']),
            ],
            'notice' => (string)($_GET['cache'] ?? ''),
            'status' => (int)($_GET['cache_status'] ?? 0),
        ];
    }

    /**
     * Saves the switches of Settings > Cache that changed; '' when all went well, else what to tell the person.
     *
     * @param array<string, mixed> $post
     */
    private function saveCacheSettings(array $post): string
    {
        $pages = $this->pageCache();
        $on = Format::isTruthy($post['page_cache'] ?? '');
        if ($on !== $pages->isEnabled()) {
            if (!$pages->setEnabled($on)) {
                return 'The built-in cache could not be switched ' . ($on ? 'on' : 'off') . ' because the SQLite system database is unavailable.';
            }
            $this->logActivity('system.page_cache', 'info', 'system', 'page_cache', $on ? 'The built-in page cache was turned on.' : 'The built-in page cache was turned off.', ['enabled' => $on]);
        }
        // The built-in cache's own choices: how long a page is kept, what a saved entry drops, and making pages again.
        if (array_key_exists('page_cache_ttl', $post)) {
            $ttl = (int)$post['page_cache_ttl'];
            if ($ttl !== $pages->ttl()) {
                if (!$pages->setTtl($ttl)) {
                    return 'That is not one of the lifetimes offered for a kept page.';
                }
                $this->logActivity('system.page_cache', 'info', 'system', 'page_cache', 'Kept pages now last ' . PageCache::TTL_CHOICES[$ttl] . '.', ['ttl' => $ttl]);
            }
            $targeted = Format::isTruthy($post['page_cache_targeted'] ?? '');
            if ($targeted !== $pages->refreshesChangedOnly()) {
                $pages->setRefreshChangedOnly($targeted);
                $this->logActivity('system.page_cache', 'info', 'system', 'page_cache', $targeted ? 'Saving an entry now refreshes only the pages it appears on.' : 'Saving an entry now clears every kept page.', ['targeted' => $targeted]);
            }
            $rebuild = Format::isTruthy($post['page_cache_rebuild'] ?? '');
            if ($rebuild !== $pages->rebuildsAfterChange()) {
                $pages->setRebuildAfterChange($rebuild);
                $this->logActivity('system.page_cache', 'info', 'system', 'page_cache', $rebuild ? 'Cleared pages are now built again at once.' : 'Cleared pages are now built again on their next visit.', ['rebuild' => $rebuild]);
            }
        }
        $front = $this->frontCache();
        if ($front->mode() !== 'cloudpanel' && array_key_exists('cache_address', $post)) {
            $address = trim((string)$post['cache_address']);
            if ($address !== $front->address()) {
                if (!$front->setAddress($address)) {
                    return 'That is not the address of a Varnish: write it as host:port, for example 127.0.0.1:6081.';
                }
                $this->logActivity('system.cache_address', 'info', 'system', 'front_cache', $address === '' ? 'Varnish address removed.' : 'Varnish address saved.', ['address' => $address]);
            }
        }
        return '';
    }

    /**
     * Settings > Cache > Build cache now: the public addresses of the site, for the browser to open one by one without its cookie
     * (so each is made as a visitor sees it and kept). The home pages, the lists of each type, every listed entry and the pages of
     * the terms, at most PageCache::MAX_ENTRIES. `origin` is the site's address: the pages are kept only when asked for there.
     *
     * @return array{origin: string, paths: list<string>}
     */
    private function cacheAddresses(): array
    {
        $base = rtrim(trim((string)($this->settings['base_url'] ?? '')), '/');
        $origin = '';
        if (preg_match('#^(https?://[^/]+)#i', $base, $m) === 1) {
            $origin = strtolower($m[1]);
        }
        $paths = new ContentPaths($this->settings);
        $default = $paths->defaultLang();
        $languages = array_values(array_unique(array_merge([$default], array_map('strval', (array)($this->settings['languages']['available'] ?? [])))));
        $basePath = (string)(parse_url($base, PHP_URL_PATH) ?? '');
        $found = [];
        $add = static function (string $path) use (&$found, $basePath): void {
            $found[rtrim($basePath, '/') . '/' . ltrim($path, '/')] = true;
        };
        $types = array_values(array_filter($this->content->getTypes(), static fn(string $type): bool => $type !== 'forms'));
        foreach ($languages as $lang) {
            $add($paths->publicPath('pages', $paths->homeSlug(), $lang));
        }
        foreach ($languages as $lang) {
            foreach ($types as $type) {
                if ($type !== 'pages') {
                    $add(ContentPaths::archive($type, $lang, $default));
                }
            }
        }
        foreach ($types as $type) {
            foreach ($languages as $lang) {
                foreach ($this->content->getItems($type, $lang, false, false) as $item) {
                    $add($paths->publicPath($type, $item->slug, $lang));
                }
            }
        }
        foreach ($languages as $lang) {
            foreach ($this->sitemapTerms($lang) as $term) {
                $add((string)$term['path']);
            }
        }
        if ($this->sitemap()->enabled()) {
            $add('sitemap.xml');
        }
        $add('robots.txt');
        return ['origin' => $origin, 'paths' => array_slice(array_keys($found), 0, PageCache::MAX_ENTRIES)];
    }

    /**
     * Settings > Cache > Clear cache now. The purge itself was asked for by handleAdmin (every POST of the admin empties the
     * built-in copies and the cache in front); here a Varnish is asked once more, now, so the screen can say what it answered.
     * The compiled templates are made again on the next page too. Where to go next is returned.
     */
    private function clearCacheNow(): string
    {
        $front = $this->frontCache();
        $mode = $front->mode();
        $status = $mode === 'varnish' ? $front->sendPurge($front->address()) : 0;
        SiteTwig::clearCache($this->basePath);
        $ok = $mode !== 'varnish' || ($status >= 200 && $status < 300);
        $this->logActivity($ok ? 'system.cache_purge' : 'system.cache_purge_failure', $ok ? 'info' : 'warning', 'system', 'front_cache', $ok ? 'Cache cleared.' : 'The Varnish did not confirm the purge.', ['mode' => $mode, 'status' => $status, 'built_in' => $this->pageCache()->isEnabled()]);
        return '/admin/settings?' . http_build_query(['tab' => 'cache', 'cache' => $ok ? 'purged' : 'purge_failed'] + ($mode === 'varnish' ? ['cache_status' => $status] : []));
    }

    /**
     * Theme settings: one screen, a tab for each section the theme declares, and two tabs that gather how pages look: Single
     * Layouts (a card for each content type) and Archive Layouts (a card for each list of entries).
     */
    private function handleTheme(): void
    {
        $schema = $this->theme->settingsSchema();
        $single = $this->singleLayouts();
        $tabs = [];
        // A theme that declares the design section has the Branding screen: appearance, brand and design in one tab.
        $branding = isset($schema['design']);
        // Export, import and reset (one page for the whole theme and its parts; Branding's own export was folded into it).
        if (isset($_GET['transfer'])) {
            $this->handleThemeTransfer((string)$_GET['transfer']);
            return;
        }
        // The template built with blocks for the page of one content type (Single Layouts > Edit template).
        if (isset($_GET['template'])) {
            $this->handleSingleTemplate((string)$_GET['template']);
            return;
        }
        if (isset($_GET['archive_template'])) {
            $this->handleArchiveTemplate((string)$_GET['archive_template']);
            return;
        }
        if ($branding && $_SERVER['REQUEST_METHOD'] === 'GET' && ($_GET['preview'] ?? '') === 'styles') {
            // An admin-only specimen, using the site's actual styles. It is never content and stores nothing.
            header('Cache-Control: no-store');
            header('X-Robots-Tag: noindex, nofollow');
            echo $this->twig->render('@admin/theme-style-samples.twig', [
                'attributes' => Branding::attributes($this->themeSettings),
            ]);
            return;
        }
        // The palette studio of Branding asks for a palette made from two colours, and for the Duo colour pairings (JSON, nothing stored).
        if ($branding && in_array($_GET['palette'] ?? '', ['generate', 'duo', 'copy', 'fix'], true)) {
            $this->paletteRequest((string)$_GET['palette']);
            return;
        }
        if ($branding && $_SERVER['REQUEST_METHOD'] === 'GET' && ($_GET['preview'] ?? '') === 'specimen') {
            // The three button styles in their states and a paragraph with a link, in light and dark, drawn with the site's own styles.
            header('Cache-Control: no-store');
            header('X-Robots-Tag: noindex, nofollow');
            echo $this->twig->render('@admin/theme-button-specimen.twig', [
                'attributes' => Branding::attributes($this->themeSettings),
            ]);
            return;
        }
        foreach ($schema as $key => $section) {
            // The sidebar card is part of Single Layouts when the theme has them.
            if ($key === 'sidebar' && $single->declared()) {
                continue;
            }
            if ($branding && in_array($key, ['appearance', 'brand', 'design'], true)) {
                if (!in_array('branding', $tabs, true)) {
                    $tabs[] = 'branding';
                }
                continue;
            }
            if (array_filter($section['fields'], static fn(array $field): bool => !$field['hidden']) !== []) {
                $tabs[] = $key;
            }
        }
        // Fonts and text sizes have a tab of their own, right after Branding (the values stay in the design section).
        $brandingAt = array_search('branding', $tabs, true);
        if ($brandingAt !== false) {
            array_splice($tabs, $brandingAt + 1, 0, ['typography']);
        }
        // The blocks above the footer have a tab of their own, right after the footer's.
        $footerAt = array_search('footer', $tabs, true);
        array_splice($tabs, $footerAt === false ? count($tabs) : $footerAt + 1, 0, ['footer_blocks']);
        // The two tabs that gather how pages look come after the header's.
        $at = array_search('header', $tabs, true);
        array_splice($tabs, $at === false ? min(1, count($tabs)) : $at + 1, 0, $single->declared() ? ['single_layouts', 'archive_layouts'] : ['archive_layouts']);
        // The site's own stylesheet, then the export and import of the whole theme.
        $tabs[] = 'custom_css';
        $tabs[] = 'transfer';
        $activeTab = (string)($_GET['tab'] ?? '');
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // The fonts of the Branding screen: a file uploaded, or the old single font file read as a family (nothing is saved yet).
            if ($branding && ($_GET['preview'] ?? '') === 'fonts') {
                $this->brandingFontsRequest();
                return;
            }
            // The live preview of Branding asks what the unsaved choices make of the pages (nothing is stored).
            if ($branding && ($_GET['preview'] ?? '') === 'branding') {
                $this->previewBranding(is_array($_POST['theme_settings'] ?? null) ? $_POST['theme_settings'] : []);
                return;
            }
            // Header and Footer ask for a whole page drawn with the unsaved choices.
            if (($_GET['preview'] ?? '') === 'page') {
                $this->previewPage(is_array($_POST['theme_settings'] ?? null) ? $_POST['theme_settings'] : [], (string)($_POST['preview_path'] ?? ''));
                return;
            }
            $activeTab = (string)($_POST['active_tab'] ?? $activeTab);
            $save = $this->saveThemeSettings(
                is_array($_POST['theme_settings'] ?? null) ? $_POST['theme_settings'] : [],
                is_array($_POST['single_layouts'] ?? null) ? $_POST['single_layouts'] : null,
                ($_POST['blocks_editor'] ?? '') === '1' ? json_decode((string)($_POST['blocks_json'] ?? ''), true) : null,
                is_array($_POST['archive_search'] ?? null) ? $_POST['archive_search'] : null,
                ['single' => $_POST['single_template'] ?? null, 'archive' => $_POST['archive_template'] ?? null]
            );
            $this->themeSettings = $this->loadThemeSettings();
            if (($save['ok'] ?? false) === true && is_string($_POST['custom_css'] ?? null)) {
                $save = (new CustomCss($this->theme->customPath()))->save($_POST['custom_css']);
            }
            if (($save['ok'] ?? false) === true && (is_array($_POST['archive_types'] ?? null) || is_array($_POST['archive_taxonomies'] ?? null))) {
                $failed = $this->layoutsAdmin()->saveArchives(
                    is_array($_POST['archive_types'] ?? null) ? $_POST['archive_types'] : [],
                    is_array($_POST['archive_taxonomies'] ?? null) ? $_POST['archive_taxonomies'] : [],
                    $this->defaultLanguage()
                );
                if ($failed !== []) {
                    $save = ['ok' => false, 'message' => 'Could not write the archive layout of ' . implode(', ', $failed) . '. Check that the custom/ folder is writable.'];
                }
            }
            if (($save['ok'] ?? false) !== true) {
                $this->redirect('/admin/theme?theme=fail&tab=' . urlencode($activeTab) . '&theme_msg=' . urlencode((string)($save['message'] ?? 'Theme settings could not be saved.')));
                return;
            }
            $this->logActivity('theme.update', 'info', 'settings', $this->theme->name(), 'Theme settings updated.', ['tab' => $activeTab]);
            $this->redirect('/admin/theme?saved=1&tab=' . urlencode($activeTab));
            return;
        }
        if (!in_array($activeTab, $tabs, true)) {
            $activeTab = $tabs[0] ?? '';
        }
        $default = $this->defaultLanguage();
        $this->render('@admin/theme.twig', [
            'user' => $this->auth->user(),
            'types' => $this->content->getTypes(),
            'admin_section' => 'theme',
            'saved' => isset($_GET['saved']),
            'theme_status' => (string)($_GET['theme'] ?? ''),
            'theme_message' => trim((string)($_GET['theme_msg'] ?? '')),
            'theme_schema' => $schema,
            'theme_tabs' => $tabs,
            'tab_labels' => ['branding' => 'Branding', 'typography' => 'Typography', 'single_layouts' => 'Single Layouts', 'archive_layouts' => 'Archive Layouts', 'footer_blocks' => 'Footer Blocks', 'custom_css' => 'Custom CSS', 'transfer' => 'Export, import and reset'],
            'custom_css' => (new CustomCss($this->theme->customPath()))->read(),
            'footer_blocks_json' => $this->footerBlocksEditorJson($default),
            'branding' => $branding ? $this->brandingScreen() : null,
            'transfer' => ['parts' => $this->themeTransfer()->parts(), 'backup' => $this->themeTransfer()->backup(), 'resets' => $this->themeTransfer()->resets()],
            'preview_url' => rtrim((string)($this->settings['base_url'] ?? ''), '/') . '/',
            'theme_values' => $this->themeSettings,
            'theme_info' => [
                'name' => $this->theme->name(),
                'label' => $this->theme->label(),
                'version' => $this->theme->version(),
                'custom_dir' => is_dir($this->theme->customPath()),
            ],
            'active_tab' => $activeTab,
            'single_declared' => $single->declared(),
            'single_fields' => $single->fields(),
            'single_templates' => $single->templates(),
            'single_cards' => $single->declared() ? $this->layoutsAdmin()->singleCards($this->themeSettings, $default) : [],
            'archive_cards' => $this->layoutsAdmin()->archiveCards($default, $this->themeSettings),
            'archive_layouts' => ContentTypes::LAYOUTS,
            'archive_title_layouts' => ContentTypes::TITLE_LAYOUTS,
            'search_page' => SearchPage::values($this->themeSettings),
            'archive_columns' => ['2', '3', '4'],
            'sidebar_section' => $schema['sidebar'] ?? null,
        ]);
    }

    /** Export, import (preview and apply), reset and undo of the theme (/admin/theme?transfer=…; the route already needs the right to change the theme). */
    private function handleThemeTransfer(string $action): void
    {
        $transfer = $this->themeTransfer();
        if ($action === 'export' && $_SERVER['REQUEST_METHOD'] === 'GET') {
            $path = tempnam(sys_get_temp_dir(), 'theme');
            if ($path === false) {
                $this->redirect('/admin/theme?theme=fail&tab=transfer&theme_msg=' . urlencode('The export could not be made.'));
                return;
            }
            $parts = is_array($_GET['parts'] ?? null) ? array_map('strval', $_GET['parts']) : null;
            $transfer->export($path, $parts);
            $this->logActivity('theme.export', 'info', 'settings', $this->theme->name(), 'Theme exported.', $parts === null ? [] : ['parts' => $parts]);
            $name = $parts === ['branding'] ? 'branding' : 'theme';
            header('Content-Type: application/zip');
            header('Content-Disposition: attachment; filename="' . $name . '-' . gmdate('Y-m-d') . '.zip"');
            header('Content-Length: ' . (string)(filesize($path) ?: 0));
            header('Cache-Control: no-store');
            readfile($path);
            @unlink($path);
            exit;
        }
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        $answer = static function (array $data, int $status = 200): void {
            http_response_code($status);
            echo json_encode($data + ['ok' => $status < 400], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG);
        };
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $answer(['error' => 'Use the buttons of Theme > Export, import and reset.'], 405);
            return;
        }
        if ($action === 'preview' || $action === 'import') {
            $upload = $_FILES['theme_file'] ?? null;
            $tmp = is_array($upload) && ($upload['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK && is_uploaded_file((string)$upload['tmp_name']) && (int)$upload['size'] <= 40 * 1048576 ? (string)$upload['tmp_name'] : '';
            $read = $tmp !== '' ? $transfer->read((string)file_get_contents($tmp)) : ['ok' => false, 'error' => 'Choose a theme file (the zip from Export theme).'];
            if (($read['ok'] ?? false) !== true) {
                $answer(['error' => (string)($read['error'] ?? 'The file could not be read.')], 422);
                return;
            }
            if ($action === 'preview') {
                $answer($transfer->preview($read));
                return;
            }
            $parts = array_map('strval', is_array($_POST['parts'] ?? null) ? $_POST['parts'] : []);
            $result = $transfer->apply($read, $parts);
            $this->themeSettings = $this->loadThemeSettings();
            if (($result['ok'] ?? false) === true) {
                $this->logActivity('theme.import', 'info', 'settings', $this->theme->name(), 'Theme imported.', ['parts' => $parts, 'changed' => $result['changed']]);
            }
            $answer($result, ($result['ok'] ?? false) ? 200 : 422);
            return;
        }
        if ($action === 'undo') {
            $done = $transfer->undo();
            if ($done) {
                $this->logActivity('theme.import_undo', 'info', 'settings', $this->theme->name(), 'Theme put back as before the last import or reset.');
            }
            $answer(['restored' => $done], $done ? 200 : 404);
            return;
        }
        if ($action === 'reset') {
            $section = (string)($_POST['section'] ?? '');
            if (!isset($transfer->resets()[$section])) {
                $answer(['error' => 'There is no such section.'], 422);
                return;
            }
            $changed = $transfer->reset($section);
            if ($changed > 0) {
                $this->themeSettings = $this->loadThemeSettings();
                $this->logActivity('theme.reset', 'info', 'settings', $this->theme->name(), 'A theme section was reset to its defaults.', ['section' => $section]);
            }
            $answer($changed < 0 ? ['error' => 'The reset could not be saved. Check that the custom/ folder is writable.'] : ['changed' => $changed], $changed < 0 ? 500 : 200);
            return;
        }
        $answer(['error' => 'Unknown action.'], 404);
    }

    private function themeTransfer(): ThemeTransfer
    {
        return $this->themeTransferService ??= new ThemeTransfer(
            theme: $this->theme,
            load: fn(): array => $this->loadThemeSettings(),
            save: function (array $settings): void {
                $this->setSystemMeta('theme_settings', Yaml::dump($settings, 6, 2));
            },
            meta: $this->systemMeta,
            single: $this->singleLayouts(),
            types: $this->contentTypes(),
            taxonomies: $this->taxonomies(),
            typeNames: fn(): array => $this->content->getTypes(),
            cleanBlocks: fn(array $posted, mixed $stored): array => $this->blockSets()->clean($posted, $stored),
            css: new CustomCss($this->theme->customPath()),
            publicDir: $this->basePath . '/public',
            version: trim((string)@file_get_contents($this->basePath . '/VERSION')),
        );
    }

    /** JSON for the palette studio: `generate` (POST) a palette from two colours, `duo` (GET) the colour pairings of Duo. */
    private function paletteRequest(string $what): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        if ($what === 'generate' || $what === 'copy' || $what === 'fix') {
            $answer = $_SERVER['REQUEST_METHOD'] !== 'POST' ? ['ok' => false, 'message' => 'Use POST.']
                : ($what === 'generate' ? PaletteAdmin::generate($_POST) : ($what === 'copy' ? PaletteAdmin::copy($_POST) : PaletteAdmin::fix($_POST)));
        } else {
            $answer = PaletteAdmin::duo($this->themeSettings, new DuoPairings($this->basePath . '/storage/cache'));
        }
        echo json_encode($answer, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG);
    }

    /** What the Branding tab needs besides the settings: the font stacks, the address of the preview, the state of the font file. */
    private function brandingScreen(): array
    {
        $file = trim((string)($this->themeSettings['design']['font_file'] ?? ''));
        $found = null;
        if ($file !== '' && !preg_match('#^(https?://|/)#i', $file) && !str_contains($file, '..')) {
            $found = is_file($this->theme->customPath() . '/assets/' . ltrim($file, '/'));
        }
        $languages = array_map('strval', $this->settings['languages']['available'] ?? []);
        $greek = in_array('el', $languages, true) || $this->defaultLanguage() === 'el';
        return [
            'stacks' => Branding::FONT_STACKS,
            'preview_url' => rtrim((string)($this->settings['base_url'] ?? ''), '/') . '/',
            'palettes' => BuiltinPalettes::all(),
            'font_found' => $found,
            'fonts' => BrandingFonts::screen(
                is_array($this->themeSettings['design'] ?? null) ? $this->themeSettings['design'] : [],
                $this->theme->customPath(),
                (string)($this->settings['base_url'] ?? ''),
                $greek
            ),
        ];
    }

    /** JSON for the fonts of the Branding screen: takes an uploaded font file in, or reads the single font file of earlier versions. */
    private function brandingFontsRequest(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        if (($_POST['action'] ?? '') === 'convert') {
            $result = BrandingFonts::describeExisting($this->theme->customPath(), (string)($_POST['path'] ?? ''), (string)($_POST['family'] ?? ''));
        } else {
            $upload = is_array($_FILES['font'] ?? null) ? $_FILES['font'] : [];
            $result = is_string($upload['tmp_name'] ?? null) && is_uploaded_file($upload['tmp_name'])
                ? BrandingFonts::receive($upload, $this->theme->customPath(), (string)($_POST['family'] ?? ''))
                : ['ok' => false, 'error' => 'No file was uploaded. It may be larger than the server accepts.'];
            if ($result['ok']) {
                $this->logActivity('theme.font_upload', 'info', 'settings', $this->theme->name(), 'A font file was uploaded for Branding.', ['file' => $result['entry']['file'] ?? '']);
            }
        }
        echo json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG);
    }

    /** JSON for the live preview of the Branding tab: the CSS and attributes the submitted choices would give a page. */
    private function previewBranding(array $input): void
    {
        $data = SitePalettes::followSource(SitePalettes::fold($this->theme->resolveSettings($this->theme->settingsFromInput($input, $this->loadThemeSettings()))));
        $base = (string)($this->settings['base_url'] ?? '');
        $brand = is_array($data['brand'] ?? null) ? $data['brand'] : [];
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode([
            'css' => Branding::css($data, $base),
            'attributes' => Branding::attributes($data),
            'logo' => (string)($brand['logo'] ?? ''),
            'logo_dark' => (string)($brand['logo_dark'] ?? ''),
            'show_name' => ($brand['show_name'] ?? false) === true,
            'name' => (string)($this->settings['title'] ?? ''),
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG);
    }

    /**
     * JSON for the live preview of Header and Footer: the page at `path` (the home page when it is not one a visitor can open)
     * drawn as the site would draw it with the submitted, unsaved theme settings. Nothing is stored and no form is processed:
     * the page is asked for as a visitor's GET.
     */
    private function previewPage(array $input, string $path): void
    {
        $data = $this->theme->resolveSettings($this->theme->settingsFromInput($input, $this->loadThemeSettings()));
        $parts = parse_url('/' . ltrim($path, '/')) ?: [];
        $clean = trim((string)($parts['path'] ?? ''), '/');
        $query = [];
        parse_str((string)($parts['query'] ?? ''), $query);
        $route = FrontRoute::resolve($clean, $this->settings, $this->content->getTypes(), array_values(array_filter($this->taxonomies()->names(), [Taxonomies::class, 'isCustom'])));
        if (str_starts_with($clean, 'admin') || !in_array($route['kind'], ['page', 'archive', 'entry', 'taxonomy', 'search'], true)) {
            $clean = '';
            $query = [];
        }

        $html = $this->drawFront($data, $clean, $query, false);
        http_response_code(200);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode(['html' => $html, 'path' => '/' . $clean . ($query !== [] ? '?' . http_build_query($query) : '')], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    }

    private function starterContent(): StarterContent
    {
        return new StarterContent($this->basePath, $this->contentDir, $this->basePath . '/public/uploads');
    }

    private function templates(): TemplateResolver
    {
        return $this->templateResolver ??= new TemplateResolver($this->theme, $this->singleLayouts(), fn(): array => $this->themeSettings, fn(): string => $this->defaultLanguage());
    }

    private function singleLayouts(): SingleLayouts
    {
        return $this->singleLayoutsService ??= new SingleLayouts($this->theme, $this->contentTypes());
    }

    private function layoutsAdmin(): LayoutsAdmin
    {
        return $this->layoutsAdminService ??= new LayoutsAdmin(
            $this->theme,
            $this->singleLayouts(),
            $this->contentTypes(),
            $this->contentTypeAdmin(),
            $this->taxonomies(),
            $this->taxonomyEditor(),
            fn(): array => $this->content->getTypes(),
            fn(string $type): int => count($this->content->getItems($type, null, true)),
            fn(string $type): string => TemplateResolver::singular($type)
        );
    }

    private function blockSets(): BlockSets
    {
        return $this->blockSetsService ??= new BlockSets(
            fn(): BlockRegistry => $this->blockRuntime()->registry(),
            fn(): HtmlGuard => $this->htmlGuard(),
            fn(): bool => $this->permissions->can($this->auth->user(), 'content.raw_html'),
            fn(string $lang): array => $this->presetLibrary()->forEditor($lang, $lang),
            fn(): array => $this->settings
        );
    }

    private function archivePages(): ArchivePages
    {
        return $this->archivePagesService ??= new ArchivePages($this->templates(), fn(): BlockRuntime => $this->blockRuntime(), $this->contentTypes(), fn(): string => $this->defaultLanguage(), fn(): ArchiveBuilder => $this->archiveBuilder(), $this->content);
    }

    private function archiveTemplateAdmin(): ArchiveTemplateAdmin
    {
        return $this->archiveTemplateAdminService ??= new ArchiveTemplateAdmin(
            $this->theme,
            $this->contentTypes(),
            $this->blockRuntime()->registry(),
            $this->blockSets(),
            new StartingArchives($this->theme, $this->blockRuntime()->registry(), $this->contentTypes(), $this->taxonomies(), fn(): string => $this->defaultLanguage()),
            $this->archivePages(),
            $this->taxonomies(),
            fn(): array => $this->content->getTypes(),
            fn(): string => $this->defaultLanguage()
        );
    }

    private function singleTemplateAdmin(): SingleTemplateAdmin
    {
        return $this->singleTemplateAdminService ??= new SingleTemplateAdmin(
            $this->theme,
            $this->contentTypes(),
            $this->blockRuntime()->registry(),
            $this->blockSets(),
            new StartingTemplates($this->theme, $this->contentTypes(), $this->blockRuntime()->registry(), fn(): string => $this->defaultLanguage()),
            fn(): array => $this->content->getTypes(),
            fn(string $type): array => $this->content->getItems($type, null, true),
            fn(string $type, string $slug, string $lang): ?ContentItem => $this->content->find($type, $slug, $lang, true, false),
            fn(): string => $this->defaultLanguage()
        );
    }

    private function handleMenusList(): void
    {
        $this->render('@admin/menus-list.twig', $this->menuAdmin()->overview($_GET) + ['types' => $this->content->getTypes(), 'user' => $this->auth->user()]);
    }

    private function handleMenusNew(): void
    {
        $result = $this->menuAdmin()->create($_GET, $_POST, $_SERVER['REQUEST_METHOD'] === 'POST');
        if ($result['location'] !== '') {
            $this->redirect($result['location']);
            return;
        }
        $this->render('@admin/menus-new.twig', $result['view'] + ['types' => $this->content->getTypes(), 'user' => $this->auth->user()]);
    }

    private function handleMenus(): void
    {
        $result = $this->menuAdmin()->edit($_GET, $_POST, $_SERVER['REQUEST_METHOD'] === 'POST');
        if ($result['location'] !== '') {
            $this->redirect($result['location']);
            return;
        }
        $this->render('@admin/menus.twig', $result['view'] + ['types' => $this->content->getTypes(), 'user' => $this->auth->user()]);
    }

    private function handleTaxonomies(): void
    {
        $default = $this->defaultLanguage();
        $languages = array_map('strval', $this->settings['languages']['available'] ?? [$default]);
        $editor = $this->taxonomyEditor();
        $taxonomy = $editor->selected((string)($_GET['taxonomy'] ?? $_POST['taxonomy'] ?? ''));

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (isset($_POST['delete_taxonomy'])) {
                $gone = $editor->delete($taxonomy, $this->currentUsername());
                $this->redirect($gone['ok'] ? '/admin/taxonomies?deleted=' . urlencode($gone['title']) : '/admin/taxonomies?taxonomy=' . urlencode($taxonomy));
                return;
            }
            if (isset($_POST['clean_stale_terms'])) {
                $this->redirect($editor->cleanUp($taxonomy, $this->currentUsername()));
                return;
            }
            if (isset($_POST['new_taxonomy'])) {
                $made = $editor->create(
                    (string)($_POST['new_title'] ?? ''),
                    (string)($_POST['new_name'] ?? ''),
                    is_array($_POST['new_types'] ?? null) ? $_POST['new_types'] : [],
                    $languages,
                    (string)($this->settings['home_page'] ?? 'index'),
                    $this->currentUsername(),
                    isset($_POST['new_hierarchical'])
                );
                $this->redirect($made['error'] === ''
                    ? '/admin/taxonomies?taxonomy=' . urlencode($made['name']) . '&created=1'
                    : '/admin/taxonomies?taxonomy=' . urlencode($taxonomy) . '&new_error=' . urlencode($made['error']) . '&new=1');
                return;
            }
            $this->redirect($editor->save($taxonomy, $_POST, $languages, $default, $this->currentUsername()));
            return;
        }

        $this->render('@admin/taxonomies.twig', $editor->screen(
            $taxonomy,
            $_GET,
            $languages,
            $default,
            $this->permissions->can($this->auth->user(), 'redirects.manage'),
            fn(string $type): string => $this->contentTypes()->definition($type, 'en', $default)['label'],
            $this->singleLayouts()->titleChoices()
        ) + ['user' => $this->auth->user()]);
    }

    private function taxonomyEditor(): TaxonomyEditor
    {
        return $this->taxonomyEditorService ??= new TaxonomyEditor(
            $this->taxonomies(),
            $this->redirects,
            $this->content,
            fn(): Menus => $this->menus(),
            fn(string $action, string $level, ?string $type, ?string $id, string $message, array $context) => $this->logActivity($action, $level, $type, $id, $message, $context),
            function (): void {
                $this->rebuildContentIndex();
            }
        );
    }

    /** The settings texts that can point at uploads (logo, social image, and the like), for the usage scan. @return list<array{label: string, url: string, kind: string, text: string}> */
    private function mediaUsageSettingsSources(): array
    {
        $sources = [];
        foreach ([['site_settings', 'Site settings', '/admin/settings', 'settings'], ['theme_settings', 'Theme settings', '/admin/theme', 'theme']] as [$key, $label, $url, $kind]) {
            $text = (string)$this->systemMeta->get($key);
            if ($text !== '') {
                $sources[] = ['label' => $label, 'url' => $url, 'kind' => $kind, 'text' => $text];
            }
        }
        return $sources;
    }

    private function handleMedia(): void
    {
        $this->media->ensureDirectories();
        $this->media->migrateLegacyItems();

        $admin = $this->mediaAdmin();
        $state = $admin->state($_GET, (string)($_SESSION['admin_media_view'] ?? 'thumbs'));
        if ($state['view_asked']) {
            $_SESSION['admin_media_view'] = $state['view'];
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $outcome = $admin->apply($_POST, $_FILES, $this->currentUsername());
            if ($outcome !== null) {
                $this->redirect('/admin/media?' . http_build_query($admin->returnQuery($admin->postState($_POST, $state), $outcome)));
                return;
            }
        }

        $listing = $admin->listing($state);
        $maxUpload = $this->siteLimits()->maxUploadBytes();
        $this->render('@admin/media.twig', $listing + [
            'usage' => $state['usage'],
            'per_page' => $state['per_page'],
            'per_page_options' => MediaAdmin::PER_PAGE_OPTIONS,
            'type' => $state['type'],
            'types_available' => $this->media->typeOptions(),
            'tag' => $state['tag'],
            'q' => $state['q'],
            'view_mode' => $state['view'],
            'available_tags' => $this->media->availableTags(),
            'max_upload_mb' => $maxUpload > 0 ? max(1, (int)floor($maxUpload / 1048576)) : 0,
            'upload_accept' => implode(',', array_map(static fn(string $ext): string => '.' . $ext, $this->media->allowedExtensions())),
            'upload_kinds' => implode(', ', array_map(static fn(string $group): string => strtolower(MediaLibrary::UPLOAD_GROUPS[$group]['label']), $this->media->allowedGroups())),
            'success' => trim((string)($_GET['success'] ?? '')),
            'error' => trim((string)($_GET['error'] ?? '')),
            'user' => $this->auth->user(),
            'types' => $this->content->getTypes(),
            'admin_section' => 'media',
        ]);
    }

    private function mediaAdmin(): MediaAdmin
    {
        return $this->mediaAdminService ??= new MediaAdmin(
            $this->media,
            $this->mediaUsage,
            fn(int $bytes): bool => $this->siteLimits()->allows($bytes),
            fn(): string => $this->siteLimits()->fullMessage(),
            fn(int $bytes) => $this->siteLimits()->uploadsChanged($bytes),
            fn(): int => $this->siteLimits()->maxUploadBytes(),
            fn(string $action, string $level, ?string $type, ?string $id, string $message, array $context) => $this->logActivity($action, $level, $type, $id, $message, $context)
        );
    }

    private function handleFormsExport(): void
    {
        $slug = Slug::plain((string)($_GET['slug'] ?? ''));
        $lang = Slug::plain((string)($_GET['lang'] ?? ($this->settings['languages']['default'] ?? 'en')));
        if ($slug === '') {
            $this->redirect('/admin/content?type=forms');
            return;
        }

        $form = FormTranslations::find($this->content, $slug, $this->defaultLanguage(), true)['form'];
        if (!$form) {
            $this->redirect('/admin/forms');
            return;
        }

        $export = $this->formsAdmin()->export($form, (string)($this->settings['title'] ?? ''), FormsAdmin::box($_GET));
        $this->logActivity('forms.export', 'info', 'forms', $slug . ':' . $lang, 'Form submissions exported.', [
            'slug' => $slug,
            'lang' => $lang,
            'submissions' => $export['count'],
            'filename' => $export['filename'],
        ]);
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $export['filename'] . '"');
        $output = fopen('php://output', 'w');
        if ($output === false) {
            return;
        }
        fputcsv($output, $export['headers'], ',', '"', '');
        foreach ($export['rows'] as $row) {
            fputcsv($output, $row, ',', '"', '');
        }
        fclose($output);
        exit;
    }

    /** @return array{ok: bool, indexed: int, removed: int, took_ms: int} */
    private function rebuildContentIndex(): array
    {
        try {
            // A fresh repository avoids this request's cached listings.
            $repository = new ContentRepository($this->contentDir, $this->markdownConverter(), $this->settings, fn(): array => $this->contentTypes()->catalogue());
            return $this->contentIndex->rebuild($repository, $repository->getTypes());
        } catch (\Throwable) {
            return ['ok' => false, 'indexed' => 0, 'removed' => 0, 'took_ms' => 0];
        }
    }

    /** Rebuilds automatically when files changed outside the admin (git pull, FTP) on reasonably small sites. */
    private function ensureContentIndexFresh(): array
    {
        $status = $this->contentIndex->status($this->content->getTypes());
        if ($status['available'] && $status['stale'] && $status['files'] <= 3000) {
            $this->rebuildContentIndex();
            $status = $this->contentIndex->status($this->content->getTypes());
            $status['auto_rebuilt'] = true;
        }
        return $status;
    }

    private function handleAdminSearch(): void
    {
        $query = trim((string)($_GET['q'] ?? ''));
        $results = [];
        if ($query !== '') {
            $this->ensureContentIndexFresh();
            foreach ($this->contentIndex->search($query, 100) as $row) {
                if (!$this->canAccessContentType((string)$row['type'])) {
                    continue;
                }
                $row['edit_url'] = '/admin/edit?' . http_build_query(['type' => $row['type'], 'slug' => $row['slug'], 'lang' => $row['lang']]);
                $results[] = $row;
            }
        }
        $this->render('@admin/admin-search.twig', [
            'title' => 'Search',
            'query' => $query,
            'results' => $results,
            'types' => $this->content->getTypes(),
            'user' => $this->auth->user(),
            'admin_section' => 'search',
            'current_type' => 'pages',
        ]);
    }

    /** The entries a relation field's search box offers (JSON): `q` is the text typed, `types` the content types the field allows. */
    private function handleAdminRelations(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        $types = array_values(array_filter(array_map(static fn(string $t): string => Slug::plain($t), explode(',', (string)($_GET['types'] ?? '')))));
        $allowed = array_values(array_filter($this->content->getTypes(), fn(string $type): bool => $this->canAccessContentType($type) && $type !== 'forms'));
        echo json_encode($this->relations()->search((string)($_GET['q'] ?? ''), $types, $allowed, 20, (string)($_GET['published'] ?? '') === '1'), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    }

    /** The references that lead to an entry that is gone, so they can be fixed or cleared. */
    private function handleBrokenReferences(): void
    {
        $this->render('@admin/broken-references.twig', [
            'title' => 'Broken references',
            'broken' => array_values(array_filter($this->relations()->broken(), fn(array $row): bool => $this->canAccessContentType($row['type']))),
            'types' => $this->content->getTypes(),
            'user' => $this->auth->user(),
            'admin_section' => 'content',
            'current_type' => 'pages',
        ]);
    }

    private function handleSystem(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && (string)($_POST['system_action'] ?? '') === 'rebuild_index') {
            $result = $this->rebuildContentIndex();
            $this->logActivity($result['ok'] ? 'system.index_rebuild' : 'system.index_rebuild_failure', $result['ok'] ? 'info' : 'error', 'system', 'content_index', $result['ok'] ? 'Content index rebuilt.' : 'Content index rebuild failed.', $result);
            $this->redirect('/admin/system?' . http_build_query([
                'rebuilt' => $result['ok'] ? 'ok' : 'fail',
                'msg' => $result['ok'] ? 'Indexed ' . $result['indexed'] . ' entries in ' . $result['took_ms'] . ' ms' . ($result['removed'] > 0 ? ', removed ' . $result['removed'] . ' stale' : '') . '.' : 'The content index could not be rebuilt.',
            ]));
            return;
        }

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && (string)($_POST['system_action'] ?? '') === 'add_demo') {
            $result = $this->starterContent()->add(is_array($_POST['demo'] ?? null) ? array_map('strval', $_POST['demo']) : []);
            if ($result['added'] > 0) {
                $this->taxonomies()->forget();
                $this->rebuildContentIndex();
                $this->logActivity('system.demo_content', 'info', 'system', 'demo_content', 'Demo content added.', $result);
            }
            $this->redirect('/admin/system?' . http_build_query(['demo' => $result['failed'] > 0 ? 'fail' : 'ok', 'demo_added' => $result['added'], 'demo_failed' => $result['failed']]));
            return;
        }

        $storage = $this->siteLimits()->summary();
        $checks = $this->systemStatus()->checks($storage);
        $auto = is_array($this->settings['backup']['auto'] ?? null) ? $this->settings['backup']['auto'] : [];
        $update = $this->updates()->cachedStatus();

        $this->render('@admin/system.twig', [
            'title' => 'System',
            'checks' => $checks,
            'system_status' => SystemStatus::summarize($checks),
            'index' => $this->contentIndex->status($this->content->getTypes()),
            'extensions' => SystemStatus::extensions(),
            'environment' => $this->systemStatus()->environment($this->updates()->currentVersion(), $this->updates()->currentGitCommit(), $this->isHttpsRequest()),
            'cron' => $this->cronStatus(),
            'tasks' => [
                ['name' => 'Automatic backups', 'schedule' => Format::isTruthy($auto['enabled'] ?? false) ? (string)($auto['schedule'] ?? 'daily') : 'off', 'last' => (string)($auto['last_run'] ?? ''), 'how' => 'Taken by the cron job when it is set up; otherwise after a visit to the site (where the server allows it) or at the first admin page view after it is due.'],
                ['name' => 'Update check', 'schedule' => 'every 12 hours', 'last' => (string)($update['checked_at'] ?? ''), 'how' => 'Runs on an admin page view for users who manage updates.'],
                ['name' => 'Content index', 'schedule' => 'on change', 'last' => (string)($this->contentIndex->status($this->content->getTypes())['last_indexed_at'] ?? ''), 'how' => 'Updated on save, delete, bulk actions, imports, and restores; rebuilt automatically when files change outside the admin.'],
                ['name' => 'Sign-in attempt cleanup', 'schedule' => 'continuous', 'last' => '', 'how' => 'Entries older than a day are removed while new attempts are recorded.'],
            ],
            'storage' => $storage,
            'front_cache' => ['mode' => $this->frontCache()->mode(), 'pages' => $this->pageCache()->isEnabled()],
            'rebuilt' => (string)($_GET['rebuilt'] ?? ''),
            'rebuilt_message' => trim((string)($_GET['msg'] ?? '')),
            'demo_groups' => $this->starterContent()->available() ? $this->starterContent()->groups() : [],
            'demo' => (string)($_GET['demo'] ?? ''),
            'demo_added' => (int)($_GET['demo_added'] ?? 0),
            'demo_failed' => (int)($_GET['demo_failed'] ?? 0),
            'types' => $this->content->getTypes(),
            'user' => $this->auth->user(),
            'admin_section' => 'system',
            'current_type' => 'pages',
        ]);
    }

    /**
     * POST /_omni/command: Omni asks the site to install the latest release. The command is checked (signature, time, nonce,
     * the site's own switch), answered at once, and run after the answer has gone: the verified backup, then the install with
     * its own checks and undo, then a report with how it ended.
     */
    private function handleOmniCommand(): void
    {
        FrontCache::doNotKeep();
        header('Cache-Control: no-store');
        header('X-Content-Type-Options: nosniff');
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            http_response_code(405);
            header('Allow: POST');
            return;
        }
        $body = (string)file_get_contents('php://input', false, null, 0, 65537);
        $headers = [];
        foreach (['site', 'timestamp', 'nonce', 'signature'] as $name) {
            $headers['x-omni-' . $name] = (string)($_SERVER['HTTP_X_OMNI_' . strtoupper($name)] ?? '');
        }
        $path = (string)(parse_url((string)($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH) ?? '');
        $answer = strlen($body) > 65536
            ? ['status' => 413, 'body' => ['ok' => false, 'error' => 'too_large'], 'run' => null]
            : $this->omniClient()->receiveCommand($path, $headers, $body);

        $json = (string)json_encode($answer['body'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        http_response_code($answer['status']);
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Length: ' . strlen($json));
        header('Connection: close');
        echo $json;
        if ($answer['run'] === null) {
            return;
        }
        $this->logActivity('omni.command_update', 'info', 'omni', (string)$answer['run']['id'], 'Omni asked to install the latest release.', []);
        // The answer goes first (Omni waits only for that), then the work.
        @session_write_close();
        $finish = CronStatus::finishFunction();
        if ($finish !== null) {
            $finish();
        } else {
            while (ob_get_level() > 0) {
                @ob_end_flush();
            }
            flush();
        }
        if (function_exists('ignore_user_abort')) {
            @ignore_user_abort(true);
        }
        if (function_exists('set_time_limit')) {
            @set_time_limit(0);
        }
        $this->omniClient()->runCommand($answer['run'], fn(): array => $this->installForOmni());
    }

    /**
     * What the Updates screen does, in one go: look for the latest release, make the verified backup, install.
     *
     * @return array{status: string, message: string, from: string, to: string}
     */
    private function installForOmni(): array
    {
        $updates = $this->updates();
        $current = $updates->currentVersion();
        // The Updates screen and its notice learn of the release too.
        $this->adminNotices()->syncUpdate($updates->status(true));
        // What decides is the package that would be installed, as on the Updates screen.
        $manifest = $updates->releaseManifest(true);
        if ($manifest === null) {
            return ['status' => 'failed', 'message' => $updates->releaseRefusal()['message'] ?? 'The package of the latest release could not be found.', 'from' => $current, 'to' => ''];
        }
        if (!version_compare($manifest['version'], $current, '>')) {
            return ['status' => 'up_to_date', 'message' => 'GnozioCMS ' . $current . ' is already the latest version.', 'from' => $current, 'to' => $current];
        }
        $status = ['latest_version' => $manifest['version']];
        // The report sent at the end needs these classes; they are loaded now, from the code that is running.
        $this->omniReport()->json();
        $made = $this->backupAdmin()->preUpdateBackup($current);
        if (!$made['ok']) {
            return ['status' => 'failed', 'message' => 'The backup before updating failed, so nothing was installed: ' . $made['message'], 'from' => $current, 'to' => (string)$status['latest_version']];
        }
        $this->updateAdmin()->install();
        $result = $this->systemMeta->getJson('last_install') ?? [];
        return [
            'status' => (string)($result['status'] ?? 'failed'),
            'message' => (string)($result['message'] ?? 'The install did not say how it ended.'),
            'from' => $current,
            'to' => (string)($result['to'] ?? $status['latest_version']),
        ];
    }

    /** Admin > Omni: the connection to an Omni and what the site reports to it (docs/omni-protocol.md). Super admin only. */
    private function handleOmni(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $client = $this->omniClient();
            $action = (string)($_POST['omni_action'] ?? '');
            $before = $client->state();
            $result = match ($action) {
                'connect' => $client->connect((string)($_POST['omni_url'] ?? ''), (string)($_POST['omni_code'] ?? '')),
                'send' => $client->send(),
                'disconnect' => $client->disconnect(),
                'updates' => (function () use ($client): array {
                    $allow = isset($_POST['allow_updates']);
                    $client->setAllowUpdates($allow);
                    return ['ok' => true, 'message' => $allow ? 'Omni may install updates on this site.' : 'Omni may no longer install updates on this site.'];
                })(),
                default => ['ok' => false, 'message' => 'Nothing to do.'],
            };
            if (in_array($action, ['connect', 'disconnect', 'updates'], true) && $result['ok']) {
                $this->logActivity('omni.' . $action, 'info', 'omni', (string)($action === 'connect' ? ($client->state()['site_id'] ?? '') : ($before['site_id'] ?? '')), $result['message'], ['url' => (string)($client->state()['url'] ?? ($before['url'] ?? ''))]);
            }
            $this->redirect('/admin/omni?' . http_build_query([
                'done' => $result['ok'] ? 'ok' : 'fail',
                'msg' => $result['message'],
                // A refused code keeps the address that was typed.
                'url' => $action === 'connect' && !$result['ok'] ? (string)($_POST['omni_url'] ?? '') : null,
            ]));
            return;
        }

        $report = $this->omniReport();
        $connection = $this->omniClient()->state();
        unset($connection['secret']);
        $this->render('@admin/omni.twig', [
            'title' => 'Omni',
            'connection' => $connection,
            'connected' => $this->omniClient()->isConnected(),
            'allow_updates' => $this->omniClient()->allowsUpdates(),
            'omni_url' => trim((string)($_GET['url'] ?? '')) ?: (string)($connection['url'] ?? '') ?: OmniClient::DEFAULT_URL,
            'done' => (string)($_GET['done'] ?? ''),
            'message' => trim((string)($_GET['msg'] ?? '')),
            'report' => $report->build(),
            'report_json' => $report->json(true),
            'storage_label' => (string)$this->siteLimits()->summary()['label'],
            'types' => $this->content->getTypes(),
            'user' => $this->auth->user(),
            'admin_section' => 'omni',
            'current_type' => 'pages',
        ]);
    }

    // ---- MCP (docs/mcp.md)

    private function logRetention(): LogRetention
    {
        return $this->logRetentionService ??= new LogRetention($this->systemDatabase, $this->systemMeta, $this->mcpStore());
    }

    /** Once a day: what the logs may no longer keep is cleared (LogRetention), and Activity says how much. */
    private function pruneLogs(): void
    {
        try {
            $removed = $this->logRetention()->run($this->settings);
        } catch (\Throwable) {
            return;
        }
        if ($removed !== null && array_sum($removed) > 0) {
            $this->logActivity('logs.retention', 'info', 'system', null, 'Old log rows cleared: ' . $removed['activity'] . ' activity, ' . $removed['email'] . ' email, ' . $removed['email_content'] . ' email contents, ' . $removed['gateway'] . ' payment provider events, ' . $removed['mcp_clients'] . ' unused MCP clients.', $removed);
        }
    }

    private function mcpStore(): McpStore
    {
        return $this->mcpStoreService ??= new McpStore($this->systemDatabase);
    }

    private function mcpOAuth(): McpOAuth
    {
        return $this->mcpOAuthService ??= new McpOAuth($this->mcpStore(), rtrim($this->getBaseUrl(), '/'), fn(string $action, string $level, ?string $type, ?string $id, string $message, array $context) => $this->logActivity($action, $level, $type, $id, $message, $context));
    }

    /** Background jobs, with the handlers of every kind registered (docs/plans/ai-publishing-plan.md, phase 0). */
    private function jobRunner(): JobRunner
    {
        if ($this->jobRunnerService === null) {
            $this->jobRunnerService = new JobRunner($this->systemDatabase);
            $this->aiPictures()->register();
            $this->aiWriter()->register();
            $this->shop()->wooImport()->register();
        }
        return $this->jobRunnerService;
    }

    /** The shop: its services, pages, feed, scheduled work and admin screens (src/Shop/ShopController.php). */
    private function shop(): ShopController
    {
        return $this->shopController ??= new ShopController(
            $this->basePath,
            $this->contentDir,
            $this->content,
            $this->auth,
            $this->systemDatabase,
            $this->systemMeta,
            $this->loginThrottle,
            $this->media,
            $this->redirects,
            settings: fn(): array => $this->settings,
            shopText: fn(string $key, string $lang, array $values = []): string => $this->shopText($key, $lang, $values),
            shopStock: fn(): ShopStock => $this->shopStock(),
            shopSettings: fn(): ShopSettings => $this->shopSettings(),
            shopCatalogue: fn(bool $includeHidden = false): ShopCatalogue => $this->shopCatalogue($includeHidden),
            sendEmailMessage: fn(string $to, string $subject, string $body, array $headers, ?string $html = null): bool => $this->sendEmailMessage($to, $subject, $body, $headers, [], $html),
            secretBox: fn(): SecretBox => $this->secretBox(),
            logActivity: fn(string $action, string $level, ?string $type, ?string $id, ?string $message, array $context) => $this->logActivity($action, $level, $type, $id, $message, $context),
            render: fn(string $template, array $data) => $this->render($template, $data),
            render404: fn() => $this->render404(),
            redirect: fn(string $path) => $this->redirect($path),
            siteLink: fn(string $path): string => $this->siteLink($path),
            buildAbsoluteUrl: fn(string $path): string => $this->buildAbsoluteUrl($path),
            getBaseUrl: fn(): string => $this->getBaseUrl(),
            setLanguage: fn(string $lang) => $this->setLanguage($lang),
            configureSession: fn() => $this->configureSession(),
            sendSecurityHeaders: fn(bool $admin, bool $shop) => $this->sendSecurityHeaders($admin, $shop),
            isValidCsrfRequest: fn(): bool => $this->isValidCsrfRequest(),
            isHttpsRequest: fn(): bool => $this->isHttpsRequest(),
            themeMenus: fn(string $lang, string $path): array => $this->menus()->forTheme($lang, $path, $this->visitorRole()),
            currentUsername: fn(): string => $this->currentUsername(),
            relations: fn(): Relations => $this->relations(),
            taxonomies: fn(): Taxonomies => $this->taxonomies(),
            jobRunner: fn(): JobRunner => $this->jobRunner(),
            contentChanged: function (): void {
                $this->rebuildContentIndex();
                $this->frontCache()->purgeAll();
            },
            visitorAddress: fn(): string => $this->visitorAddress(),
        );
    }

    private function shopStock(): ShopStock
    {
        return $this->shopStockService ??= new ShopStock($this->systemDatabase);
    }

    private function shopSettings(): ShopSettings
    {
        return $this->shopSettingsService ??= new ShopSettings($this->systemMeta);
    }

    /**
     * The quantities of a product's Stock box, for the product as it was just saved (its variants decide which rows count).
     *
     * @param array<string, mixed> $quantities variant key => quantity
     */
    private function saveShopStock(string $slug, string $lang, array $quantities): void
    {
        // Read from its file: the list of entries this request already read does not have a product saved for the first time.
        $path = $this->contentDir . '/' . Shop::TYPE . '/' . (new ContentPaths($this->settings))->filename($slug, $lang);
        $product = is_file($path) ? $this->content->parseFile(Shop::TYPE, $path) : null;
        $id = $product !== null ? (string)($product->meta['translation_id'] ?? '') : '';
        if ($id === '') {
            return;
        }
        $custom = is_array($product->meta['custom_fields'] ?? null) ? $product->meta['custom_fields'] : [];
        try {
            $this->shopStock()->setOnHand($id, $quantities, array_map('strval', array_keys(ShopStock::variantLabels($custom))));
        } catch (\Throwable $e) {
            $this->logActivity('shop.stock', 'error', Shop::TYPE, $slug . ':' . $lang, 'The stock could not be saved.', ['error' => $e->getMessage()]);
        }
    }

    private function aiSettings(): AiSettings
    {
        return $this->aiSettingsService ??= new AiSettings($this->systemMeta, $this->secretBox());
    }

    private function aiUsage(): AiUsage
    {
        return $this->aiUsageService ??= new AiUsage($this->systemDatabase);
    }

    private function aiPictures(): AiPictures
    {
        return $this->aiPicturesService ??= new AiPictures(
            $this->jobRunner(),
            $this->aiSettings(),
            $this->aiUsage(),
            $this->media,
            $this->systemDatabase,
            $this->basePath . '/storage',
            $this->basePath . '/public',
            static fn(string $key): OpenAiProvider => new OpenAiProvider($key),
            entries: function (string $type, string $slug, string $lang): ?array {
                $this->content->forget();
                $item = in_array($type, $this->content->getTypes(), true) ? $this->content->find($type, $slug, $lang, true, false) : null;
                return $item === null ? null : [
                    'title' => (string)($item->meta['title'] ?? ''), 'excerpt' => (string)($item->meta['excerpt'] ?? ''),
                    'body' => $item->markdown, 'main_image' => (string)($item->meta['main_image'] ?? ''), 'image_brief' => (string)($item->meta['image_brief'] ?? ''),
                ];
            },
            setMainImage: function (string $type, string $slug, string $lang, string $path, string $actor, bool $replace): string {
                $outcome = $this->contentAdmin()->setMainImage($type, $slug, $lang, $path, $actor, $replace);
                if ($outcome === 'set') {
                    // What visitors see changed: the same as a save in the admin.
                    $this->content->forget();
                    $this->frontCache()->purgeAll(true);
                    $this->contentIndex->bump();
                }
                return $outcome;
            },
            finalize: fn(string $type, string $slug, string $lang, string $status, ?string $publishAt, string $actor): string => $this->aiSetStatus($type, $slug, $lang, $status, $publishAt, $actor)
        );
    }

    /** An entry's status set by AI publishing, with the caches emptied when visitors' pages change. */
    private function aiSetStatus(string $type, string $slug, string $lang, string $status, ?string $publishAt, string $actor): string
    {
        $outcome = $this->contentAdmin()->setStatus($type, $slug, $lang, $status, $publishAt, $actor);
        if ($outcome === 'set') {
            $this->content->forget();
            $this->frontCache()->purgeAll(true);
            $this->contentIndex->bump();
        }
        return $outcome;
    }

    private function aiSchedules(): AiSchedules
    {
        return $this->aiSchedulesService ??= new AiSchedules($this->systemDatabase);
    }

    private function aiWriter(): AiWriter
    {
        return $this->aiWriterService ??= new AiWriter(
            $this->jobRunner(),
            $this->aiSettings(),
            $this->aiUsage(),
            $this->aiSchedules(),
            $this->aiPictures(),
            static fn(string $key): OpenAiProvider => new OpenAiProvider($key),
            function (string $type, array $post, string $actor): array {
                $saved = $this->contentEditor()->save($type, $post, null, false, $actor);
                $this->content->forget();
                return $saved;
            },
            fn(string $type, string $lang): array => $this->aiTermsFor($type, $lang),
            fn(string $type, string $slug, string $lang, string $status, ?string $publishAt, string $actor): string => $this->aiSetStatus($type, $slug, $lang, $status, $publishAt, $actor),
            static fn(string $code): string => MenuAdmin::languageName($code),
            SiteSettings::timeZone($this->settings),
            reader: new FeedReader(new SafeHttp(), $this->basePath . '/storage/ai/tmp'),
            recentPosts: fn(string $type, string $lang, int $days, int $limit): array => $this->aiRecentPosts($type, $lang, $days, $limit)
        );
    }

    /**
     * The site's published and scheduled entries of a type and language from the last days, newest first: what a schedule must not
     * repeat, whoever wrote them.
     * @return array<int, array{title: string, entry: string, sources: string[]}>
     */
    private function aiRecentPosts(string $type, string $lang, int $days, int $limit): array
    {
        if (!in_array($type, $this->content->getTypes(), true)) {
            return [];
        }
        $since = time() - $days * 86400;
        $items = array_filter($this->content->getItems($type, $lang, true, false), static function (ContentItem $item) use ($since): bool {
            return in_array((string)($item->meta['status'] ?? 'published'), ['published', ScheduledPublishing::STATUS], true) && max($item->createdTime(), $item->mtime) >= $since;
        });
        usort($items, static fn(ContentItem $a, ContentItem $b): int => $b->createdTime() <=> $a->createdTime());
        return array_map(static fn(ContentItem $item): array => [
            'title' => (string)($item->meta['ai_title'] ?? $item->meta['title'] ?? $item->slug),
            'entry' => $item->type . '/' . $item->slug . '/' . $item->lang,
            'sources' => array_values(array_filter(array_map('strval', (array)($item->meta['ai_sources'] ?? [])))),
        ], array_slice(array_values($items), 0, max(1, $limit)));
    }

    /**
     * A picture for an entry saved without one, when Instructions > Pictures asks for it for its content type: published or scheduled,
     * no main image, a key, nothing that blocks pictures. Never fails the save.
     */
    private function aiAutoPicture(string $type, string $slug, string $lang, string $by): void
    {
        try {
            if (!$this->aiSettings()->hasKey() || !in_array($type, $this->aiSettings()->all()['auto_types'], true)) {
                return;
            }
            $this->content->forget();
            $item = $this->content->find($type, $slug, $lang, true, false);
            if ($item === null || trim((string)($item->meta['main_image'] ?? '')) !== ''
                || !in_array((string)($item->meta['status'] ?? 'published'), ['published', ScheduledPublishing::STATUS], true)
                || ($item->meta['ai_schedule'] ?? null) !== null) {
                return;
            }
            $this->aiPictures()->requestBulk([['type' => $type, 'slug' => $slug, 'lang' => $lang, 'has_image' => false]], false, $by, 'automatic');
        } catch (\Throwable) {
            // A picture that could not be queued never stands in the way of a save.
        }
    }

    /** @return array<string, array<int, array{id: string, label: string}>> the taxonomies of a type with their terms, labelled in a language */
    private function aiTermsFor(string $type, string $lang): array
    {
        if ($type === 'pages') {
            return [];
        }
        $out = [];
        foreach ($this->taxonomies()->names($type) as $name) {
            $terms = [];
            foreach ((array)($this->taxonomies()->load($name)['terms'] ?? []) as $term) {
                $id = (string)($term['id'] ?? '');
                if ($id !== '') {
                    $terms[] = ['id' => $id, 'label' => (string)($term['labels'][$lang] ?? (reset($term['labels']) ?: $id))];
                }
            }
            $out[$name] = $terms;
        }
        return $out;
    }

    /** Whether the signed-in person may make AI pictures for entries (content and media) and a key is set. */
    private function canMakeAiPictures(): bool
    {
        $user = $this->auth->user();
        return $this->permissions->can($user, 'content.manage') && $this->permissions->can($user, 'media.manage') && $this->aiSettings()->hasKey();
    }

    private function aiPublishingAdmin(): AiPublishingAdmin
    {
        return $this->aiPublishingAdminService ??= new AiPublishingAdmin(
            $this->aiSettings(),
            $this->aiUsage(),
            $this->aiPictures(),
            $this->jobRunner(),
            static fn(string $key): OpenAiProvider => new OpenAiProvider($key),
            fn(string $action, string $level, ?string $type, ?string $id, string $message, array $context) => $this->logActivity($action, $level, $type, $id, $message, $context),
            $this->aiSchedules(),
            $this->aiWriter(),
            SiteSettings::timeZone($this->settings),
            fn(): array => [
                'types' => array_values(array_diff($this->content->getTypes(), ['forms'])),
                'languages' => array_map(static fn(string $code): array => ['code' => $code, 'name' => MenuAdmin::languageName($code)], array_values(array_map('strval', (array)($this->settings['languages']['available'] ?? [])))),
                'terms' => fn(string $type, string $lang): array => $this->aiTermsFor($type, $lang),
                'entry_status' => function (string $entry): ?string {
                    [$type, $slug, $lang] = array_pad(explode('/', $entry, 3), 3, '');
                    $item = in_array($type, $this->content->getTypes(), true) ? $this->content->find($type, $slug, $lang, true, false) : null;
                    return $item === null ? null : (string)($item->meta['status'] ?? 'published');
                },
            ]
        );
    }

    /** A string of the theme's in a language, with its {placeholders} filled: the shop's pages and emails. */
    private function shopText(string $key, string $lang, array $values = []): string
    {
        $this->menuStrings[$lang] ??= $this->loadTranslations($lang);
        $text = (string)($this->menuStrings[$lang][$key] ?? $key);
        foreach ($values as $name => $value) {
            $text = str_replace('{' . $name . '}', (string)$value, $text);
        }
        return $text;
    }

    /**
     * Overview > Publishing calendar: what every active content type published or will publish, by people, AI publishing and
     * MCP, with the AI schedules' runs for those who manage AI publishing. Month or week; the view is remembered in a cookie.
     */
    private function handlePublishingCalendar(): void
    {
        $user = $this->auth->user();
        $get = $_GET;
        if (in_array($get['view'] ?? '', PublishingCalendar::VIEWS, true)) {
            setcookie('gnozio_calendar_view', (string)$get['view'], ['expires' => time() + 365 * 86400, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax', 'secure' => $this->isHttpsRequest()]);
        } elseif (in_array($_COOKIE['gnozio_calendar_view'] ?? '', PublishingCalendar::VIEWS, true)) {
            $get['view'] = (string)$_COOKIE['gnozio_calendar_view'];
        }
        $types = array_values(array_filter($this->content->getTypes(), fn(string $type): bool => $type !== 'forms' && $this->canAccessContentType($type)));
        $languages = array_values(array_unique(array_map('strval', [$this->defaultLanguage(), ...(array)($this->settings['languages']['available'] ?? [])])));
        $canAi = $this->permissions->can($user, 'ai.manage');
        $names = [];
        if ($canAi) {
            foreach ($this->aiSchedules()->all() as $schedule) {
                $names[(int)$schedule['id']] = (string)$schedule['name'];
            }
        }
        $calendar = new PublishingCalendar(
            $this->contentIndex->connection(),
            $this->content->directory(),
            $types,
            $languages,
            SiteSettings::timeZone($this->settings),
            $canAi ? fn(\DateTimeImmutable $from, int $count): array => $this->aiPublishingAdmin()->calendarDays($from, $count) : null,
            $names,
        );
        $this->render('@admin/publishing-calendar.twig', $calendar->screen($get) + [
            'title' => 'Publishing calendar',
            'can_ai' => $canAi,
            'types' => $this->content->getTypes(),
            'user' => $user,
            'admin_section' => 'publishing-calendar',
            'current_type' => 'pages',
        ]);
    }

    /** Manage > AI publishing (docs/plans/ai-publishing-plan.md). */
    private function handleAiPublishing(): void
    {
        $user = $this->auth->user();
        $canSettings = $this->permissions->can($user, 'settings.manage');
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $result = $this->aiPublishingAdmin()->act($_POST, $user, $canSettings);
            $this->redirect('/admin/ai-publishing?' . http_build_query(array_filter(['tab' => $result['tab'], 'job' => $result['job'] ?: null, 'edit' => $result['edit'] ?? null,
                'done' => $result['ok'] ? 'ok' : 'fail', 'msg' => $result['message']], static fn($v): bool => $v !== null)));
            return;
        }
        // The week of the schedules moved to Overview > Publishing calendar.
        if (($_GET['view'] ?? '') === 'week') {
            $this->redirect('/admin/publishing-calendar?' . http_build_query(['view' => 'week', 'source' => 'ai', 'date' => (string)($_GET['week'] ?? '')]));
            return;
        }
        $get = $_GET;
        if (($_GET['export'] ?? '') === 'csv') {
            $month = preg_match('/^\d{4}-\d{2}$/', (string)($_GET['month'] ?? '')) === 1 ? (string)$_GET['month'] : date('Y-m');
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="ai-usage-' . $month . '.csv"');
            echo $this->aiPublishingAdmin()->usageCsv($month);
            return;
        }
        $this->render('@admin/ai-publishing.twig', $this->aiPublishingAdmin()->screen($get, $canSettings) + [
            'title' => 'AI publishing',
            'types' => $this->content->getTypes(),
            'user' => $user,
            'admin_section' => 'ai-publishing',
            'current_type' => 'pages',
        ]);
    }

    /**
     * The pictures' own addresses, for the editor's Generate panel and the test picture: POST start (subject, avoid, variants,
     * entry) and pick (job, index) answer JSON; GET job=… answers its state, working it first when it is due (a site whose cron
     * runs every few minutes still gives the person their pictures at once); GET job=…&file=N sends a variant.
     */
    private function handleAiPicture(): void
    {
        $user = $this->auth->user();
        $pictures = $this->aiPictures();
        $json = static function (array $data, int $status = 200): void {
            http_response_code($status);
            header('Content-Type: application/json; charset=utf-8');
            header('Cache-Control: no-store');
            echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        };
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $action = (string)($_POST['action'] ?? '');
            if ($action === 'start') {
                $variants = (int)($_POST['variants'] ?? 0) ?: (int)$this->aiSettings()->all()['variants'];
                $entry = preg_match('#^[a-z0-9_-]+/[a-z0-9_-]+/[a-z]{2,8}(-[a-z0-9]+)?$#i', (string)($_POST['entry'] ?? '')) === 1 ? (string)$_POST['entry'] : '';
                $result = $pictures->request((string)($_POST['subject'] ?? ''), AiSettings::lines((string)($_POST['avoid'] ?? ''), 20), $variants, 'editor', (string)($user['username'] ?? ''), $entry);
                $json($result, $result['ok'] ? 200 : 422);
                return;
            }
            if ($action === 'pick') {
                $result = $pictures->pick((int)($_POST['job'] ?? 0), (int)($_POST['index'] ?? 0), (string)($user['username'] ?? ''));
                if ($result['ok']) {
                    $this->logActivity('ai.picture_kept', 'info', 'media', $result['id'], 'AI picture kept in the media library.', ['path' => $result['path']]);
                }
                $json($result, $result['ok'] ? 200 : 422);
                return;
            }
            $json(['ok' => false, 'error' => 'Unknown action.'], 400);
            return;
        }
        // The Runs tab, while posts or pictures wait: works the next one that is due and says how many are left.
        if (isset($_GET['work'])) {
            $kinds = [AiWriter::KIND, AiPictures::KIND];
            if ($this->jobRunner()->pending(AiWriter::KIND, true) + $this->jobRunner()->pending(AiPictures::KIND, true) > 0) {
                @session_write_close();
                if (function_exists('set_time_limit')) {
                    @set_time_limit(400);
                }
                $this->jobRunner()->work(microtime(true) + 1, $kinds, 1);
            }
            $json(['live' => $this->jobRunner()->pending(AiWriter::KIND) + $this->jobRunner()->pending(AiPictures::KIND)]);
            return;
        }
        // The content list's progress line: how far the bulk pictures of a type and language are, working the next one when due.
        if (isset($_GET['bulk'])) {
            $type = Slug::plain((string)$_GET['bulk']);
            $lang = Slug::plain((string)($_GET['lang'] ?? ''));
            if ($this->jobRunner()->pending(AiPictures::KIND, true) > 0) {
                @session_write_close();
                if (function_exists('set_time_limit')) {
                    @set_time_limit(400);
                }
                $this->jobRunner()->work(microtime(true) + 1, [AiPictures::KIND], 1);
            }
            $json($pictures->bulkProgress($type, $lang));
            return;
        }
        $jobId = (int)($_GET['job'] ?? 0);
        if (isset($_GET['file'])) {
            $file = $pictures->variantPath($jobId, (int)$_GET['file']);
            if ($file === null) {
                http_response_code(404);
                return;
            }
            header('Content-Type: ' . (match (strtolower(pathinfo($file, PATHINFO_EXTENSION))) { 'jpg' => 'image/jpeg', 'png' => 'image/png', default => 'image/webp' }));
            header('Cache-Control: private, max-age=3600');
            header('Content-Length: ' . (string)filesize($file));
            readfile($file);
            return;
        }
        $status = $pictures->status($jobId);
        if ($status !== null && $status['status'] === JobRunner::QUEUED && $status['wait'] === 0) {
            // The person is waiting: the session is let go (other tabs go on) and this request works the queue's next job.
            @session_write_close();
            if (function_exists('set_time_limit')) {
                @set_time_limit(400);
            }
            $this->jobRunner()->work(microtime(true) + 1, [AiPictures::KIND], 1);
            $status = $pictures->status($jobId);
        }
        $json($status ?? ['status' => 'missing', 'error' => 'This request is no longer kept.', 'variants' => 0, 'wait' => 0], $status === null ? 404 : 200);
    }

    private function mcpAdmin(): McpAdmin
    {
        return $this->mcpAdminService ??= new McpAdmin($this->mcpStore(), $this->mcpOAuth(), $this->systemMeta, $this->users, fn(string $action, string $level, ?string $type, ?string $id, string $message, array $context) => $this->logActivity($action, $level, $type, $id, $message, $context), $this->basePath . '/public');
    }

    private ?McpContent $mcpContentService = null;

    /** The content tools of MCP, as the server and the shop's tools use them. */
    private function mcpContent(): McpContent
    {
        return $this->mcpContentService ??= new McpContent(
            $this->content,
            $this->contentEditor(),
            $this->contentIndex,
            $this->contentTypes(),
            $this->taxonomies(),
            $this->mcpStore(),
            $this->settings,
            $this->basePath . '/public',
            fn(string $path): string => $this->buildAbsoluteUrl($path),
            function (array $entry, array $connection, bool $published): void {
                // What visitors see may have changed: the same as a save in the admin (only the pages made from the entry).
                $this->frontCache()->purgeAll(true);
                $this->contentIndex->bump();
                $this->aiAutoPicture((string)$entry['type'], (string)$entry['slug'], (string)$entry['lang'], (string)$connection['username'] . ' (MCP: ' . $connection['name'] . ')');
                if ($published) {
                    $this->notifications->create([
                        'type' => 'content',
                        'title' => ($entry['status'] === ScheduledPublishing::STATUS ? 'Scheduled by ' : 'Published by ') . $connection['name'] . ': ' . $entry['title'],
                        'body' => $entry['status'] === ScheduledPublishing::STATUS ? 'Goes public at ' . $entry['publish_at'] . '.' : (string)($entry['address'] ?? ''),
                        'target_url' => '/admin/edit?' . http_build_query(['type' => $entry['type'], 'slug' => $entry['slug'], 'lang' => $entry['lang']]),
                    ]);
                }
            },
            $this->media,
            new SafeHttp(),
            fn(int $bytes): bool => $this->siteLimits()->allows($bytes),
            fn(int $bytes) => $this->siteLimits()->uploadsChanged($bytes),
            requestPicture: $this->aiSettings()->hasKey()
                ? fn(string $entry, string $brief, bool $replace, string $by): array => $this->aiPictures()->requestForEntry($entry, $brief, [], $by, null, 'mcp', $replace)
                : null,
            pictureState: fn(string $entry): ?array => $this->aiPictures()->entryState($entry),
            relations: $this->relations(),
            admin: $this->contentAdmin(),
            blocks: fn(): BlockRegistry => $this->blockRuntime()->registry()
        );
    }

    private function mcpServer(): McpServer
    {
        return new McpServer(
            $this->mcpStore(),
            $this->mcpOAuth(),
            trim((string)@file_get_contents($this->basePath . '/VERSION')) ?: 'dev',
            fn(array $account, string $permission): bool => $this->permissions->can(['role' => (string)$account['role'], 'status' => (string)$account['user_status']], $permission),
            fn(array $connection): array => $this->mcpSiteInfo($connection),
            fn(string $action, string $level, ?string $type, ?string $id, string $message, array $context) => $this->logActivity($action, $level, $type, $id, $message, $context),
            fn(): McpContent => $this->mcpContent(),
            fn(): ?McpShop => Shop::enabled($this->content->getTypes()) ? new McpShop(
                $this->content,
                $this->mcpContent(),
                $this->contentTypes(),
                $this->taxonomies(),
                $this->shopStock(),
                $this->shopSettings(),
                $this->mcpStore(),
                $this->defaultLanguage(),
                fn(string $slug, string $lang, string $after, string $target, array $connection): array => $this->contentAdmin()->delete(
                    Shop::TYPE,
                    ['slug' => $slug, 'lang' => $lang, 'after' => $after, 'after_target' => $target],
                    true,
                    $this->permissions->can(['role' => (string)$connection['role'], 'status' => (string)$connection['user_status']], 'redirects.manage'),
                    true,
                    (string)$connection['username'] . ' (MCP: ' . $connection['name'] . ')'
                ),
                function (): void {
                    $this->frontCache()->purgeAll();
                    $this->contentIndex->bump();
                },
                new McpShopOrders(
                    $this->shop()->services(),
                    $this->shop()->admin(),
                    $this->content,
                    $this->taxonomies(),
                    $this->mcpStore(),
                    $this->defaultLanguage(),
                    function (): void {
                        $this->frontCache()->purgeAll();
                    }
                )
            ) : null,
            fn(): McpTerms => new McpTerms(
                $this->taxonomies(),
                $this->taxonomyEditor(),
                $this->mcpContent(),
                $this->mcpStore(),
                $this->defaultLanguage(),
                array_values(array_map('strval', (array)($this->settings['languages']['available'] ?? [$this->defaultLanguage()]))),
                fn(): bool => Shop::enabled($this->content->getTypes()),
                function (): void {
                    $this->frontCache()->purgeAll();
                    $this->contentIndex->bump();
                }
            ),
            fn(): McpSite => new McpSite(
                $this->content,
                $this->contentEditor(),
                $this->menus(),
                $this->theme,
                $this->siteSettings(),
                $this->redirectAdmin(),
                $this->redirects,
                $this->mcpContent(),
                fn(): array => $this->siteSettings()->load(),
                fn(): array => $this->loadThemeSettings(),
                fn(array $input): array => $this->saveThemeSettings($input),
                fn(array $account, string $permission): bool => $this->permissions->can(['role' => (string)$account['role'], 'status' => (string)$account['user_status']], $permission),
                fn(string $action, string $level, ?string $type, ?string $id, string $message, array $context) => $this->logActivity($action, $level, $type, $id, $message, $context),
                function (): void {
                    $this->settings = $this->siteSettings()->load();
                    $this->themeSettings = $this->loadThemeSettings();
                    $this->menus()->forget();
                    $this->frontCache()->purgeAll();
                },
                $this->defaultLanguage(),
                array_values(array_map('strval', (array)($this->settings['languages']['available'] ?? [$this->defaultLanguage()])))
            )
        );
    }

    /** The addresses of MCP_PATHS, while MCP is on: discovery, client registration, tokens, and the endpoint itself. */
    private function handleMcp(string $path): void
    {
        FrontCache::doNotKeep();
        $method = (string)($_SERVER['REQUEST_METHOD'] ?? 'GET');
        $ip = $this->clientIpAddress();
        $oauth = $this->mcpOAuth();
        try {
            if (str_starts_with($path, '.well-known/')) {
                $this->sendMcp(['status' => 200, 'headers' => [], 'json' => str_contains($path, 'authorization-server') ? $oauth->authorizationServer() : $oauth->protectedResource()]);
                return;
            }
            if ($path === 'mcp') {
                $headers = [];
                foreach ($_SERVER as $key => $value) {
                    if (str_starts_with($key, 'HTTP_')) {
                        $headers[strtolower(str_replace('_', '-', substr($key, 5)))] = (string)$value;
                    }
                }
                $headers['content-type'] = (string)($_SERVER['CONTENT_TYPE'] ?? '');
                $headers['authorization'] ??= (string)($_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '');
                $this->sendMcp($this->mcpServer()->handle($method, $headers, (string)file_get_contents('php://input', false, null, 0, McpServer::MAX_BODY_BYTES + 1), $ip));
                return;
            }
            if ($method !== 'POST') {
                $this->sendMcp(McpOAuth::error('invalid_request', 'Use POST.', 405));
                return;
            }
            $register = $path === '_mcp/register';
            $hit = $this->mcpStore()->hit($register ? 'oauth-register' : 'oauth-token', $ip, $register ? 20 : 60, $register ? 3600 : 600);
            if (!$hit['allowed']) {
                $this->sendMcp(['status' => 429, 'headers' => ['Retry-After' => (string)$hit['retry_after']], 'json' => ['error' => 'rate_limited', 'error_description' => 'Too many requests. Try again later.']]);
                return;
            }
            if ($register) {
                $this->sendMcp($oauth->register(json_decode((string)file_get_contents('php://input', false, null, 0, 65536), true)));
                return;
            }
            $this->sendMcp($oauth->token($_POST, function (int $id): bool {
                $account = $this->users->find($id);
                return $account !== null && $this->users->isActive($account);
            }));
        } catch (\Throwable $e) {
            error_log('GnozioCMS MCP: ' . $e->getMessage());
            $this->sendMcp(McpOAuth::error('server_error', 'The request could not be completed.', 500));
        }
    }

    /** @param array{status: int, headers: array<string, string>, json?: array<string, mixed>, body?: ?string} $answer */
    private function sendMcp(array $answer): void
    {
        http_response_code($answer['status']);
        header('Cache-Control: no-store');
        header('X-Content-Type-Options: nosniff');
        foreach ($answer['headers'] as $name => $value) {
            header($name . ': ' . $value);
        }
        if (array_key_exists('json', $answer)) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode($answer['json'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } elseif (($answer['body'] ?? null) !== null) {
            echo $answer['body'];
        }
    }

    /** What `site_info` tells a connection. @param array<string, mixed> $connection @return array<string, mixed> */
    private function mcpSiteInfo(array $connection): array
    {
        $languages = $this->settings['languages'] ?? [];
        $default = (string)($languages['default'] ?? 'en');
        $types = [];
        foreach ($this->content->getTypes() as $type) {
            if ($type === 'forms') {
                continue;
            }
            $definition = $this->contentTypes()->definition($type, 'en', $default);
            $fields = [];
            foreach ($this->contentTypes()->editableFields($type, 'en', $default) as $name => $field) {
                $fields[$name] = McpContent::describeField($field);
            }
            $types[] = [
                'type' => $type,
                'label' => (string)($definition['label'] ?? Slug::title($type)),
                'taxonomies' => $this->taxonomies()->names($type),
                'fields' => $fields,
            ];
        }
        $taxonomies = [];
        foreach ($this->taxonomies()->names() as $name) {
            $taxonomy = $this->taxonomies()->load($name);
            $taxonomies[] = ['name' => $name, 'title' => $taxonomy['title'], 'hierarchical' => $taxonomy['hierarchical'], 'terms' => count($taxonomy['terms'])];
        }
        return [
            'site' => [
                'title' => (string)($this->settings['title'] ?? ''),
                'address' => $this->buildAbsoluteUrl('/'),
                'languages' => array_values(array_map('strval', (array)($languages['available'] ?? [$default]))),
                'default_language' => $default,
                'time_zone' => SiteSettings::timeZone($this->settings)->getName(),
                'now' => (new \DateTimeImmutable('now', SiteSettings::timeZone($this->settings)))->format(DATE_ATOM),
            ],
            'content_types' => $types,
            'taxonomies' => $taxonomies,
            'connection' => [
                'name' => (string)$connection['name'],
                'account' => (string)(($connection['display_name'] ?? '') ?: $connection['username']),
                'automation_account' => ($connection['source'] ?? '') === UserRepository::AUTOMATION,
                'scopes' => preg_split('/\s+/', (string)$connection['scope'], -1, PREG_SPLIT_NO_EMPTY) ?: [],
                'paused' => $connection['paused_at'] !== null,
                'may_write_types' => ($policy = McpStore::policy($connection))['types'] ?: 'all',
                'may_write_languages' => $policy['languages'] ?: 'all',
                'byline' => $policy['byline'],
                'publications_per_24h' => $policy['daily_limit'] ?: 'no limit',
                'publications_left' => $policy['daily_limit'] > 0 ? max(0, $policy['daily_limit'] - $this->mcpStore()->publishedToday((int)$connection['id'])) : null,
                'shop' => !Shop::enabled($this->content->getTypes()) ? 'off'
                    : (McpOAuth::allows((string)$connection['scope'], [McpOAuth::SCOPE_SHOP_READ, McpOAuth::SCOPE_SHOP_WRITE]) ? 'on: call shop_info for products, prices and stock' : 'on, but this connection has no shop scopes'),
            ],
        ];
    }

    /** Admin > MCP. */
    private function handleMcpAdmin(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $result = $this->mcpAdmin()->act($_POST, $this->auth->user());
            if ($result['token'] !== '') {
                // Shown once, on the next page, and never kept anywhere else.
                $_SESSION['mcp_new_token'] = $result['token'];
            }
            $this->redirect('/admin/mcp?' . http_build_query(['done' => $result['ok'] ? 'ok' : 'fail', 'msg' => $result['message']]));
            return;
        }
        $token = (string)($_SESSION['mcp_new_token'] ?? '');
        unset($_SESSION['mcp_new_token']);
        $this->render('@admin/mcp.twig', $this->mcpAdmin()->screen($_GET, $this->auth->user(), $token) + [
            'title' => 'MCP',
            'content_types' => array_values(array_diff($this->content->getTypes(), ['forms'])),
            'languages' => array_values(array_map('strval', (array)($this->settings['languages']['available'] ?? []))),
            'types' => $this->content->getTypes(),
            'user' => $this->auth->user(),
            'admin_section' => 'mcp',
            'current_type' => 'pages',
        ]);
    }

    /** The consent an AI assistant sends the person to (OAuth authorization endpoint). */
    private function handleMcpAuthorize(): void
    {
        $oauth = $this->mcpOAuth();
        $screen = fn(string $problem, array $request = []): null => $this->render('@admin/mcp-authorize.twig', [
            'title' => 'Connect an AI assistant',
            'problem' => $problem,
            'request' => $request,
            'scopes' => McpOAuth::scopes(),
            'scopes_off' => McpOAuth::OFF_BY_DEFAULT,
            'accounts' => $this->mcpAdmin()->accounts($this->auth->user()),
            'types' => $this->content->getTypes(),
            'user' => $this->auth->user(),
            'admin_section' => 'mcp',
            'current_type' => 'pages',
        ]);
        if (!$this->mcpAdmin()->isEnabled()) {
            $screen('MCP is off on this site. Turn it on in Admin > MCP first, then connect again.');
            return;
        }
        $isPost = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
        $input = $isPost ? ($_SESSION['mcp_consent'] ?? null) : $_GET;
        if (!is_array($input)) {
            $screen('This request has expired. Start the connection again from the AI assistant.');
            return;
        }
        $checked = $oauth->authorizationRequest($input);
        if (!$checked['ok']) {
            unset($_SESSION['mcp_consent']);
            if ($checked['redirect']) {
                $this->redirect($oauth->errorRedirect($checked['request'], $checked['problem']));
                return;
            }
            $screen($checked['problem']);
            return;
        }
        if (!$isPost) {
            $_SESSION['mcp_consent'] = array_intersect_key($input, array_flip(['client_id', 'redirect_uri', 'response_type', 'scope', 'state', 'code_challenge', 'code_challenge_method', 'resource']));
            $screen('', $checked['request']);
            return;
        }
        unset($_SESSION['mcp_consent']);
        $actor = $this->auth->user();
        $actsAs = (int)($_POST['account'] ?? 0);
        $approve = (string)($_POST['decision'] ?? '') === 'approve';
        if ($approve && !in_array($actsAs, array_column($this->mcpAdmin()->accounts($actor), 'id'), true)) {
            $screen('Choose an account the connection acts as.');
            return;
        }
        $this->redirect($oauth->decide($checked['request'], $approve, $actsAs, (int)($actor['id'] ?? 0), is_array($_POST['scopes'] ?? null) ? array_map('strval', $_POST['scopes']) : []));
    }

    private function omniClient(): OmniClient
    {
        return $this->omniClientService ??= new OmniClient(
            $this->systemMeta,
            [OmniClient::class, 'request'],
            fn(): string => $this->omniReport()->json(),
            fn(): array => [
                'name' => (string)($this->settings['title'] ?? ''),
                'url' => $this->buildAbsoluteUrl('/'),
                'admin_url' => $this->buildAbsoluteUrl('/admin'),
                'version' => $this->updates()->currentVersion(),
            ],
            function (): string {
                // A new backup run or another version sends a report at once.
                $last = $this->backupRuns->recent(1)[0] ?? [];
                return (string)($last['created_at'] ?? '') . '|' . (string)($last['status'] ?? '') . '|' . $this->updates()->currentVersion();
            }
        );
    }

    private function omniReport(): OmniReport
    {
        return new OmniReport(
            fn(): array => $this->settings,
            fn(): array => [
                'name' => (string)($this->settings['title'] ?? ''),
                'url' => $this->buildAbsoluteUrl('/'),
                'admin_url' => $this->buildAbsoluteUrl('/admin'),
            ],
            fn(): array => ['version' => $this->updates()->currentVersion(), 'commit' => $this->updates()->currentGitCommit()],
            fn(): array => ['summary' => $this->siteLimits()->summary(), 'measurement' => $this->siteLimits()->measurement()],
            fn(int $limit): array => $this->backupRuns->recent($limit),
            fn(): array => $this->cronStatus(),
            fn(): ?array => $this->updates()->cachedStatus(),
            fn(): array => [
                'checks' => $this->systemStatus()->checks($this->siteLimits()->summary()),
                'extensions' => SystemStatus::extensions(),
                'environment' => $this->systemStatus()->environment($this->updates()->currentVersion(), $this->updates()->currentGitCommit(), $this->isHttpsRequest()),
            ]
        );
    }

    private function handleFormsList(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['dismiss_migration_report'])) {
            $this->formTranslationMigration()->dismissReport();
            $this->redirect('/admin/forms');
            return;
        }
        $defaultLang = (string)($this->settings['languages']['default'] ?? 'en');
        $languages = array_values(array_map('strval', $this->settings['languages']['available'] ?? [$defaultLang]));
        $filters = [
            'q' => trim((string)($_GET['q'] ?? '')),
            'status' => trim((string)($_GET['status'] ?? '')),
        ];
        $overview = $this->formsAdmin()->overview($filters, (string)($_GET['sort'] ?? 'updated'), $languages, $defaultLang, Format::isTruthy($this->settings['forms']['store_submissions'] ?? true));

        $this->render('@admin/forms-list.twig', [
            'title' => 'Forms',
            'rows' => $overview['rows'],
            'totals' => $overview['totals'],
            'filters' => $filters,
            'sort' => $overview['sort'],
            'filters_active' => $filters['q'] !== '' || $filters['status'] !== '' || $overview['sort'] !== 'updated',
            'languages' => $languages,
            'default_lang' => $defaultLang,
            'deleted' => isset($_GET['deleted']),
            'migration_report' => $this->formsAdmin()->migrationNote($this->formTranslationMigration()->report()),
            'types' => $this->content->getTypes(),
            'user' => $this->auth->user(),
            'admin_section' => 'forms',
            'current_type' => 'forms',
        ]);
    }

    private function handleFormSubmissions(): void
    {
        $slug = Slug::plain((string)($_GET['slug'] ?? ($_POST['slug'] ?? '')));
        $defaultLang = (string)($this->settings['languages']['default'] ?? 'en');
        $versions = $this->formsAdmin()->versions($slug);
        if ($slug === '' || $versions === []) {
            $this->redirect('/admin/forms');
            return;
        }
        $form = $versions[$defaultLang] ?? reset($versions);

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $result = $this->formsAdmin()->changeSubmissions($slug, $_POST);
            $count = $result['count'];
            if ($count > 0) {
                $messages = [
                    'delete' => ['forms.submission_delete', 'warning', $count === 1 ? 'Form submission deleted.' : 'Form submissions deleted.'],
                    'archive' => ['forms.submission_archive', 'info', $count === 1 ? 'Form submission archived.' : 'Form submissions archived.'],
                    'spam' => ['forms.submission_spam', 'info', $count === 1 ? 'Form submission moved to Spam.' : 'Form submissions moved to Spam.'],
                    'unspam' => ['forms.submission_unspam', 'info', $count === 1 ? 'Form submission moved from Spam to the inbox.' : 'Form submissions moved from Spam to the inbox.'],
                    'restore' => ['forms.submission_restore', 'info', $count === 1 ? 'Form submission restored.' : 'Form submissions restored.'],
                ][$result['action']];
                $this->logActivity($messages[0], $messages[1], 'forms', $slug, $messages[2], [
                    'slug' => $slug,
                    'count' => $count,
                    'files' => $result['files'],
                    'ids' => array_slice($result['ids'], 0, 50),
                ]);
            }
            $return = $this->sanitizeAdminReturnUrl((string)($_POST['return_to'] ?? ''));
            parse_str((string)parse_url($return, PHP_URL_QUERY), $query);
            if (!str_starts_with($return, '/admin/form-submissions')) {
                $query = [];
            }
            unset($query['deleted'], $query['archived'], $query['restored'], $query['spammed'], $query['unspammed'], $query['error'], $query['files']);
            $done = ['delete' => 'deleted', 'archive' => 'archived', 'restore' => 'restored', 'spam' => 'spammed', 'unspam' => 'unspammed'][$result['action']] ?? '';
            $query = ['slug' => $slug] + $query + ($count > 0 && $done !== ''
                ? [$done => $count] + ($result['files'] > 0 ? ['files' => $result['files']] : [])
                : ['error' => $result['action'] === 'delete' || $result['action'] === '' ? 'Nothing was deleted.' : 'Nothing was ' . (['archive' => 'archived.', 'restore' => 'restored.'][$result['action']] ?? 'moved.')]);
            $this->redirect('/admin/form-submissions?' . http_build_query($query));
            return;
        }

        $page = $this->formsAdmin()->page($form, $_GET);
        $this->render('@admin/form-submissions.twig', [
            'title' => 'Submissions',
            'form' => [
                'slug' => $slug,
                'title' => (string)($form->meta['title'] ?? $slug),
                'lang' => $form->lang,
            ],
            'rows' => $page['rows'],
            'filters' => $page['filters'],
            'filters_active' => array_filter($page['filters']) !== [],
            'total_all' => $page['total_all'],
            'total' => $page['total'],
            'recent' => $page['recent'],
            'page' => $page['page'],
            'total_pages' => $page['total_pages'],
            'per_page' => $page['per_page'],
            'per_page_options' => FormsAdmin::PER_PAGE_OPTIONS,
            'deleted_count' => (int)($_GET['deleted'] ?? 0),
            'deleted_files' => (int)($_GET['files'] ?? 0),
            'archived_count' => (int)($_GET['archived'] ?? 0),
            'restored_count' => (int)($_GET['restored'] ?? 0),
            'spammed_count' => (int)($_GET['spammed'] ?? 0),
            'unspammed_count' => (int)($_GET['unspammed'] ?? 0),
            'spam_days' => FormSubmissionRepository::SPAM_DAYS,
            'view' => $page['view'],
            'inbox_total' => $page['inbox_total'],
            'archived_total' => $page['archived_total'],
            'spam_total' => $page['spam_total'],
            'has_file_field' => $page['has_file_field'],
            'error' => trim((string)($_GET['error'] ?? '')),
            'current_url' => $this->currentRequestPath(),
            'languages' => array_values(array_map('strval', $this->settings['languages']['available'] ?? [])),
            'types' => $this->content->getTypes(),
            'user' => $this->auth->user(),
            'admin_section' => 'forms',
            'current_type' => 'forms',
        ]);
    }

    /** One file a visitor attached to a form, given to someone signed in who may see submissions, as a download and never as a page. */
    private function handleFormFile(): void
    {
        $slug = Slug::plain((string)($_GET['slug'] ?? ''));
        $id = (string)($_GET['id'] ?? '');
        $path = $this->formSubmissions->uploads()->path($slug, $id, (string)($_GET['f'] ?? ''));
        if ($path === null) {
            $this->render404();
            return;
        }
        $name = basename($path);
        $this->logActivity('forms.file_download', 'info', 'forms', $slug, 'Form file downloaded.', ['slug' => $slug, 'submission' => $id, 'file' => $name]);
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . $name . '"');
        header('Content-Length: ' . (int)filesize($path));
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        readfile($path);
    }

    /** All the files of one submission as a ZIP. */
    private function handleFormFilesZip(): void
    {
        $slug = Slug::plain((string)($_GET['slug'] ?? ''));
        $id = (string)($_GET['id'] ?? '');
        $zip = $this->formSubmissions->uploads()->zip($slug, $id);
        if ($zip === null) {
            $this->render404();
            return;
        }
        $this->logActivity('forms.file_download', 'info', 'forms', $slug, 'Form files downloaded as a ZIP.', ['slug' => $slug, 'submission' => $id]);
        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="' . $slug . '-' . $id . '.zip"');
        header('Content-Length: ' . (int)filesize($zip));
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        readfile($zip);
        @unlink($zip);
    }

    private function formTranslationMigration(): FormTranslationMigration
    {
        return $this->formTranslationMigrationService ??= new FormTranslationMigration($this->content, $this->contentDir, $this->basePath . '/storage/form-translation', $this->settings);
    }

    private function formsAdmin(): FormsAdmin
    {
        return $this->formsAdminService ??= new FormsAdmin($this->content, $this->formSubmissions);
    }

    private function formProcessor(): FormProcessor
    {
        return $this->formProcessorService ??= new FormProcessor(fn(string $key, string $fallback): string => $this->translate($key, $fallback));
    }

    private function handleContentExport(): void
    {
        $type = $this->sanitizeType((string)($_GET['type'] ?? 'pages'));
        if (!in_array($type, $this->content->getTypes(), true) || $type === 'forms') {
            $this->redirect('/admin/content?type=' . urlencode($type));
            return;
        }

        $file = $this->contentTransfer()->export($type, (string)($this->settings['title'] ?? 'site'));
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $file['filename'] . '"');
        $output = fopen('php://output', 'w');
        if ($output === false) {
            return;
        }

        fputcsv($output, $file['headers'], ',', '"', '');
        foreach ($file['rows'] as $row) {
            fputcsv($output, $row, ',', '"', '');
        }

        fclose($output);
        exit;
    }

    private function handleContentImport(): void
    {
        $type = $this->sanitizeType((string)($_GET['type'] ?? ($_POST['type'] ?? 'pages')));
        $types = $this->content->getTypes();
        if (!in_array($type, $types, true)) {
            $type = $types[0] ?? 'pages';
        }
        if ($type === 'forms') {
            $this->redirect('/admin/content?type=forms');
            return;
        }

        if (!isset($_SESSION['content_import_preview']) || !is_array($_SESSION['content_import_preview'])) {
            $_SESSION['content_import_preview'] = [];
        }
        $result = $this->contentTransfer()->import($type, $_SERVER['REQUEST_METHOD'] === 'POST', $_POST, is_array($_FILES['csv_file'] ?? null) ? $_FILES['csv_file'] : null, $_SESSION['content_import_preview']);
        if ($result['location'] !== '') {
            $this->redirect($result['location']);
            return;
        }
        $this->render('@admin/import.twig', $result['view'] + [
            'type' => $type,
            'types' => $types,
            'user' => $this->auth->user(),
            'admin_section' => 'content',
            'current_type' => $type,
            'saved' => isset($_GET['saved']),
        ]);
    }

    /**
     * Admin > Content types: what each type is called, how its archive looks, and the fields its
     * editor form has. Site choices are written to custom/content-types/<type>.yaml as differences
     * from the theme's definition, so theme updates keep flowing through; texts and fields the
     * theme translates are left alone unless they are changed here.
     */
    private function handleContentTypes(): void
    {
        $default = $this->defaultLanguage();
        $manageable = array_values(array_filter($this->content->getTypes(), static fn(string $t): bool => $t !== 'forms'));
        $types = $this->contentTypes();
        $admin = $this->contentTypeAdmin();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $action = (string)($_POST['action'] ?? 'save');
            $this->redirect($action === 'toggle' ? $admin->toggle($_POST) : ($action === 'create' ? $admin->create($_POST, $manageable) : $admin->update($_POST, $manageable, $default)));
            return;
        }

        $selected = Slug::plain((string)($_GET['type'] ?? ''));
        $common = [
            'saved' => isset($_GET['saved']),
            'error' => (string)($_GET['error'] ?? ''),
            'custom_file' => 'custom/content-types/',
            'admin_section' => 'content-types',
            // The admin menu lists the types under Content on every screen.
            'types' => $this->content->getTypes(),
            'user' => $this->auth->user(),
        ];

        if ($selected !== '' && in_array($selected, $manageable, true)) {
            $definition = $types->definition($selected, $default, $default);
            $themeDefinition = $types->themeDefinition($selected, $default, $default);
            $this->render('@admin/content-type-edit.twig', [
                'type' => $selected,
                'definition' => $definition,
                'theme_definition' => $themeDefinition,
                'rows' => $admin->fieldRows($definition, $themeDefinition),
                'field_types' => ContentTypes::FORM_FIELD_TYPES,
                // Parts of the type's files the CMS leaves out (a repeater nested too deep), so whoever wrote them can see why.
                'definition_problems' => FieldSchema::problems(is_array($types->raw($selected)['fields'] ?? null) ? $types->raw($selected)['fields'] : []),
                'layouts' => ContentTypes::LAYOUTS,
                'orders' => ContentTypes::orderOptions($definition['fields']),
                'taxonomy_names' => $this->taxonomies()->names(),
                'item_count' => count($this->content->getItems($selected, null, true)),
            ] + $common);
            return;
        }

        $this->render('@admin/content-types.twig', [
            'types_list' => $admin->typeRows($manageable, $default),
            'toggled' => (string)($_GET['toggled'] ?? ''),
            'toggled_type' => Slug::plain((string)($_GET['type_name'] ?? '')),
        ] + $common);
    }

    private function contentTypeAdmin(): ContentTypeAdmin
    {
        return $this->contentTypeAdminService ??= new ContentTypeAdmin(
            $this->contentTypes(),
            $this->contentDir,
            fn(): array => $this->taxonomies()->names(),
            fn(string $key): bool => $this->isReservedFrontmatterKey($key),
            fn(string $action, string $level, ?string $type, ?string $id, string $message, array $context) => $this->logActivity($action, $level, $type, $id, $message, $context),
            fn(string $type, bool $on): bool => $this->switchContentType($type, $on)
        );
    }

    /**
     * Switches a type of the catalogue on or off. Products is the shop (docs/plans/shop-plan.md): its Looks go with it, and switching
     * it on writes the shop's taxonomies when they are missing.
     */
    private function switchContentType(string $type, bool $on): bool
    {
        if (!$this->siteSettings()->setContentType($type, $on)) {
            return false;
        }
        if ($type === Shop::TYPE) {
            $this->siteSettings()->setContentType(Shop::LOOKS, $on);
            if ($on) {
                Shop::ensureTaxonomies($this->taxonomies());
                // The pages of products and looks are drawn from their starting templates (gallery, price, Add to cart; the look with its
                // pieces), unless the site has already chosen for them (Admin > Theme > Single Layouts).
                $current = $this->loadThemeSettings();
                $choices = [];
                foreach ([Shop::TYPE, Shop::LOOKS] as $shopType) {
                    $entry = SingleTemplates::entry($current, $shopType);
                    if (!$entry['use'] && $entry['blocks'] === []) {
                        $choices[$shopType] = 'built';
                    }
                }
                if ($choices !== []) {
                    // The blocks of this request still see the shop off (it was switched on a moment ago): these see it on.
                    $starting = new StartingTemplates($this->theme, $this->contentTypes(), new BlockRegistry($this->theme, [], fn(): array => ['shop' => true]), fn(): string => $this->defaultLanguage());
                    $data = SingleTemplates::withChoices($current, $choices, array_keys($choices), fn(string $shopType): array => $starting->sets($shopType));
                    $this->setSystemMeta('theme_settings', Yaml::dump($data, 6, 2));
                    $this->themeSettings = $this->loadThemeSettings();
                }
            }
        }
        return true;
    }

    private function handleTranslations(): void
    {
        $available = $this->settings['languages']['available'] ?? [];
        $defaultLang = $this->settings['languages']['default'] ?? 'en';
        if (empty($available)) {
            $available = [$defaultLang];
        }

        $lang = Slug::plain((string)($_GET['lang'] ?? $_POST['lang'] ?? $defaultLang));
        if (!in_array($lang, $available, true)) {
            $lang = $defaultLang;
        }

        $strings = $this->themeStrings();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $result = $strings->save($lang, $defaultLang, $_POST);
            if (!$result['ok']) {
                $this->redirect('/admin/translations?lang=' . urlencode($lang) . '&error=write');
                return;
            }
            $this->logActivity('translations.update', 'info', 'translation', $lang, 'Translations updated.', [
                'lang' => $lang,
                'overrides' => $result['overrides'],
            ]);
            $this->redirect('/admin/translations?lang=' . urlencode($lang) . '&saved=1');
            return;
        }

        $screen = $strings->overview($lang, $defaultLang, $available);
        $names = [];
        foreach ($available as $code) {
            $name = class_exists(\Locale::class) ? \Locale::getDisplayLanguage((string)$code, 'en') : '';
            $names[$code] = $name !== '' && $name !== $code ? ucfirst($name) : strtoupper((string)$code);
        }

        $this->render('@admin/translations.twig', [
            'lang' => $lang,
            'languages' => $available,
            'language_names' => $names,
            'default_lang' => $defaultLang,
            'rows' => $screen['rows'],
            'groups' => $screen['groups'],
            'stats' => $screen['stats'],
            'progress' => $screen['progress'],
            'custom_file' => $screen['custom_file'],
            'saved' => isset($_GET['saved']),
            'write_error' => ($_GET['error'] ?? '') === 'write',
            'user' => $this->auth->user(),
            'types' => $this->content->getTypes(),
            'admin_section' => 'translations',
        ]);
    }


    private function initTwig(): TwigEnvironment
    {
        $twig = $this->siteTwig()->create();
        // The name to show for whoever did something (the history, the logs).
        $twig->addFunction(new \Twig\TwigFunction('user_name', fn(mixed $username): string => $this->accountName((string)$username)));
        return $twig;
    }

    /** @var array<string, string>|null the display name of every account by username, looked up once a request when first asked */
    private ?array $accountNames = null;

    /**
     * The name to show for an account: its display name, else what was recorded (a username, "system", an account that is
     * gone, or a byline that is no account at all).
     */
    private function accountName(string $username): string
    {
        if ($username === '') {
            return '';
        }
        if ($this->accountNames === null) {
            try {
                $this->accountNames = $this->users->displayNames();
            } catch (\Throwable) {
                $this->accountNames = [];
            }
        }
        return $this->accountNames[$username] ?? $username;
    }

    private function siteTwig(): SiteTwig
    {
        return $this->siteTwigService ??= new SiteTwig(
            $this->basePath,
            $this->theme,
            $this->images,
            fn(): array => $this->settings,
            fn(): array => $this->themeSettings,
            fn(): string => $this->currentLang,
            fn(): string => $this->defaultLanguage(),
            fn(): bool => $this->auth->check(),
            fn(string $capability): bool => $this->permissions->can($this->auth->user(), $capability),
            fn(): string => $this->csrfToken(),
            fn(string $key, ?string $fallback): string => $this->translate($key, $fallback),
            fn(string $path): string => $this->buildAbsoluteUrl($path),
            fn(): StructuredData => $this->structuredData(),
            fn(): ContentTypes => $this->contentTypes(),
            fn(): SingleLayouts => $this->singleLayouts(),
            fn(): Taxonomies => $this->taxonomies(),
            fn(string $taxonomy, string $termId, ?string $lang): string => $this->taxonomyTermLabel($taxonomy, $termId, $lang),
            fn(string $taxonomy, string $termId, string $prefix): string => $this->buildTaxonomyPath($taxonomy, $termId, $prefix),
            fn(): BlockRuntime => $this->blockRuntime(),
            fn(): bool => $this->feed()->hasSiteFeed(),
            fn(): array => $this->siteLanguageCodes(),
            fn(): Relations => $this->relations(),
            fn(): bool => Shop::enabled($this->content->getTypes()),
            function (): ?array {
                if (!Shop::enabled($this->content->getTypes())) {
                    return null;
                }
                $m = $this->shopSettings()->all()['marketing'];
                return $m['pixel_id'] === '' ? null : [
                    'id' => $m['pixel_id'],
                    'consent' => $m['consent'],
                    'privacy_page' => $m['privacy_page'],
                ];
            }
        );
    }

    private function render(string $template, array $data = []): void
    {
        $defaults = [
            'is_admin' => $this->auth->check(),
        ];
        if (str_starts_with($template, '@admin/') && $this->auth->check()) {
            $defaults += $this->adminChrome()->defaults(
                $data,
                $this->permissions->can($this->auth->user(), 'notifications.manage'),
                $this->permissions->can($this->auth->user(), 'updates.manage'),
                ($_SESSION['security_default_password'] ?? false) === true,
                $this->currentRequestPath()
            );
        }

        if (!str_starts_with($template, '@admin/') && !array_key_exists('structured_data', $data)) {
            $defaults['structured_data'] = $this->structuredData()->site();
        }

        $data = array_merge($defaults, $data);
        $html = $this->twig->render($template, $data);
        // Someone signed in who may edit the entry shown gets a button to its editor (not in the editor's own preview).
        $item = $data['item'] ?? null;
        if (!str_starts_with($template, '@admin/') && !$this->entryPreview && $item instanceof ContentItem && $item->slug !== '' && $this->auth->check()
            && $this->permissions->can($this->auth->user(), 'content.manage') && $this->canAccessContentType($item->type)) {
            $html = FrontEditButton::inject($html, FrontEditButton::html(FrontEditButton::url($item->type, $item->slug, $item->lang), (string)($item->meta['title'] ?? $item->slug)));
        }
        if (!str_starts_with($template, '@admin/') && !headers_sent()) {
            // How long the page took to make (Server-Timing; a copy from the page cache says "hit" instead), and what the browser,
            // or a CDN's 103 Early Hints, can start fetching before the page arrives: its stylesheet and its opening picture.
            header('Server-Timing: app;desc="page made";dur=' . round((microtime(true) - (float)($_SERVER['REQUEST_TIME_FLOAT'] ?? microtime(true))) * 1000, 1));
            if (http_response_code() === 200) {
                foreach (EarlyHints::links($html, $this->theme->assetUrl(rtrim((string)($this->settings['base_url'] ?? ''), '/'), 'css/site.css')) as $link) {
                    header('Link: ' . $link, false);
                }
            }
        }
        echo $html;
    }

    private function renderForbidden(string $message = '', string $title = 'Access denied'): void
    {
        if (http_response_code() < 400) {
            http_response_code(403);
        }
        $this->render('@admin/forbidden.twig', [
            'title' => $title,
            'message' => $message,
            'types' => $this->content->getTypes(),
            'user' => $this->auth->user(),
            'admin_section' => 'forbidden',
            'current_type' => 'pages',
        ]);
    }

    private function logActivity(
        string $action,
        string $level = 'info',
        ?string $subjectType = null,
        ?string $subjectId = null,
        ?string $message = null,
        array $context = [],
        ?array $actor = null
    ): void
    {
        try {
            $actor ??= $this->auth->user();
            $this->activityLogs->record([
                'level' => $level,
                'action' => $action,
                'actor_username' => (string)($actor['username'] ?? ''),
                'actor_role' => (string)($actor['role'] ?? ''),
                'ip_address' => $this->clientIpAddress(),
                'user_agent' => (string)($_SERVER['HTTP_USER_AGENT'] ?? ''),
                'subject_type' => $subjectType,
                'subject_id' => $subjectId,
                'message' => $message,
                'context' => $context,
            ]);
        } catch (\Throwable) {
            // Activity logging must never block the admin workflow.
        }
    }

    /** @param array<string, mixed> $copy what the log keeps of the email itself (EmailCopy::of()), or nothing */
    private function logEmailAttempt(string $to, string $subject, string $provider, bool $ok, string $error = '', array $context = [], array $copy = []): void
    {
        try {
            $this->lastEmailLogId = 0;
            $this->lastEmailLogId = $this->emailLogs->record($copy + [
                'recipient' => $to,
                'subject' => $subject,
                'status' => $ok ? 'sent' : 'failed',
                'provider' => $provider,
                'error_message' => $ok ? '' : $error,
                'context' => $context,
            ]);
            if (!$ok) {
                $this->notifyEmailFailure($to, $subject, $provider, $error);
            }
        } catch (\Throwable) {
            // Email logging must never block sending or form handling.
        }
    }

    /** Tells the admins that a content file has front matter nobody can read, once for each file until it is fixed. */
    private function reportUnreadableContent(string $type, string $path, string $message): void
    {
        try {
            $filename = basename($path, '.md');
            $lang = (string)($this->settings['languages']['default'] ?? 'en');
            $slug = $filename;
            if (preg_match('/^(.*)\.([a-z]{2})$/', $filename, $m)) {
                $slug = $m[1];
                $lang = $m[2];
            }
            $this->notifications->createIfMissing([
                'type' => 'content.unreadable',
                'title' => 'A content file cannot be read',
                'body' => $type . '/' . basename($path) . ': ' . $message,
                'severity' => 'error',
                'target_url' => '/admin/edit?type=' . urlencode($type) . '&slug=' . urlencode($slug) . '&lang=' . urlencode($lang),
                'context' => ['type' => $type, 'file' => basename($path), 'error' => $message],
            ]);
        } catch (\Throwable) {
            // Reporting must never be what breaks a page.
        }
    }

    private function notifyEmailFailure(string $to, string $subject, string $provider, string $error): void
    {
        try {
            $body = trim($error) !== '' ? $error : 'Email delivery failed.';
            $this->notifications->createIfMissing([
                'type' => 'email.failed',
                'title' => 'Email delivery failed',
                'body' => $to . ' - ' . $body,
                'severity' => 'error',
                'target_url' => '/admin/email-logs?status=failed',
                'context' => [
                    'recipient' => $to,
                    'subject' => $subject,
                    'provider' => $provider,
                    'error' => $error,
                ],
            ]);
        } catch (\Throwable) {
            // Notifications must never block the primary workflow.
        }
    }

    private function currentRequestPath(): string
    {
        $uri = (string)($_SERVER['REQUEST_URI'] ?? '/admin');
        $path = parse_url($uri, PHP_URL_PATH) ?: '/admin';
        $query = parse_url($uri, PHP_URL_QUERY);
        return $query ? $path . '?' . $query : $path;
    }

    private function sanitizeAdminReturnUrl(string $url): string
    {
        $url = trim($url);
        if ($url === '' || str_starts_with($url, '//') || preg_match('/^[a-z][a-z0-9+.-]*:/i', $url)) {
            return '/admin';
        }

        $path = parse_url($url, PHP_URL_PATH) ?: '/admin';
        if (!str_starts_with($path, '/admin')) {
            return '/admin';
        }
        $query = parse_url($url, PHP_URL_QUERY);
        return $query ? $path . '?' . $query : $path;
    }

    /** The visitor's address, by the one rule of RequestOrigin: MCP's limits, the sign-in throttle and the activity log use it. */
    private function clientIpAddress(): string
    {
        return $this->requestOrigin()->clientIp();
    }

    /** The visitor's address for limits, '' when a proxy that is not listed stands in front, since every visitor would look like it. */
    private function visitorAddress(): string
    {
        $origin = $this->requestOrigin();
        return $origin->viaTrustedProxy() || !isset($_SERVER['HTTP_X_FORWARDED_FOR']) ? $origin->clientIp() : '';
    }

    /**
     * A request that matched nothing: send it where a redirect says, or remember it so an administrator can fix it.
     * Real pages never get here, so redirects cost nothing on normal requests.
     */
    private function redirectOrRemember404(): void
    {
        if (!in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['GET', 'HEAD'], true) || !$this->redirects->isAvailable()) {
            return;
        }
        $path = (string)(parse_url((string)($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?? '/');
        $hit = $this->redirects->resolve($path);
        if ($hit !== null) {
            $this->redirects->recordHit($hit['id']);
            $target = $hit['target'];
            if (!RedirectRepository::isExternal($target)) {
                $suffix = '';
                if (preg_match('/^([^?#]*)([?#].*)$/', $target, $m)) {
                    $target = $m[1];
                    $suffix = $m[2];
                }
                $target = '/' . implode('/', array_map('rawurlencode', explode('/', ltrim($target, '/')))) . $suffix;
                $query = (string)($_SERVER['QUERY_STRING'] ?? '');
                if ($query !== '' && !str_contains($suffix, '?')) {
                    $target = preg_replace('/#.*$/', '', $target) . '?' . $query . (str_contains($suffix, '#') ? substr($suffix, (int)strpos($suffix, '#')) : '');
                }
            }
            header('Location: ' . $target, true, $hit['code']);
            exit;
        }
        // Files and probes are not broken links, so they stay out of the list.
        if (preg_match('#\.(css|js|map|png|jpe?g|gif|svg|webp|avif|ico|woff2?|ttf|eot|php|env|git)$#i', $path) || preg_match('#^/(assets|uploads|\.well-known)/#', $path)) {
            return;
        }
        $referrer = '';
        $ref = parse_url((string)($_SERVER['HTTP_REFERER'] ?? ''));
        if (is_array($ref) && isset($ref['host'])) {
            $referrer = $ref['host'] . ($ref['path'] ?? '');
        }
        $this->redirects->recordNotFound($path, $referrer);
    }

    private function render404(): void
    {
        $this->redirectOrRemember404();
        http_response_code(404);
        $lang = $this->currentLang ?: ($this->settings['languages']['default'] ?? 'en');
        // The site's own menus, as on every other page; without them the header falls back to the theme's sample links.
        $menus = $this->menus()->forTheme($lang, '', $this->visitorRole());
        if ($this->theme->hasTemplate('templates/404.twig')) {
            $this->render('templates/404.twig', [
                'lang' => $lang,
                'lang_prefix' => $this->langPrefix($lang),
                'current_lang' => $lang,
                'theme_menus' => $menus,
            ]);
            return;
        }

        $item = new ContentItem('pages', '404', $lang, [
            'title' => 'Not Found',
            'slug' => '404',
            'type' => 'pages',
        ], '', '<p>Sorry, this page does not exist.</p>', '', time());
        $this->render($this->templates()->forItem($item), [
            'item' => $item,
            'lang' => $lang,
            'lang_prefix' => $this->langPrefix($lang),
            'current_lang' => $lang,
            'theme_menus' => $menus,
        ]);
    }

    private function loadThemeSettings(): array
    {
        $raw = $this->siteSettings()->raw('theme_settings', $this->theme->defaultSettings());
        $data = [];
        if (trim($raw) !== '') {
            try {
                $parsed = Yaml::parse($raw);
                $data = is_array($parsed) ? $parsed : [];
            } catch (\Throwable) {
                $data = [];
            }
        }
        // The theme manifest decides what is valid: new fields get defaults, retired values fall back.
        $settings = $this->theme->resolveSettings($data);
        // The per-role colour overrides of earlier versions live in a site palette now. The pages are the same either way, so
        // the settings are folded here every time and stored once; a failed write only means the next load folds them again.
        $folded = SitePalettes::fold($settings);
        if ($folded !== $settings) {
            $settings = $folded;
            try {
                if ($this->systemDatabase->isAvailable() && trim($raw) !== '') {
                    $this->setSystemMeta('theme_settings', Yaml::dump($settings, 6, 2));
                }
            } catch (\Throwable) {
                // Kept for the next load.
            }
        }
        return $settings;
    }

    private function setSystemMeta(string $key, string $value): void
    {
        $this->systemMeta->set($key, $value);
    }

    private function updates(): UpdateService
    {
        $settings = $this->settings['updates'] ?? [];
        return new UpdateService($this->basePath, is_array($settings) ? $settings : [], $this->systemMeta);
    }

    /**
     * @param array<string, mixed> $input submitted `theme_settings[section][field]` values
     * @param array<string, mixed>|null $singleInput submitted `single_layouts[<type>][...]` values, when the form had the Single Layouts cards
     * @param array<string, mixed> $builtInput submitted `single_template[<type>]` and `archive_template[<key>]` (`theme` or `built`), by `single` and `archive`, when the form had those cards
     * @return array{ok: bool, message?: string}
     */
    private function saveThemeSettings(array $input, ?array $singleInput = null, mixed $footerBlocks = null, ?array $searchInput = null, array $builtInput = []): array
    {
        if (!$this->systemDatabase->isAvailable()) {
            return ['ok' => false, 'message' => 'Theme settings could not be saved because the SQLite system database is unavailable.'];
        }

        // Keys the theme does not declare (hand-added options) are kept, not dropped.
        $current = $this->loadThemeSettings();
        $data = SitePalettes::followSource(SitePalettes::fold($this->theme->settingsFromInput($input, $current)));
        if ($singleInput !== null && $this->singleLayouts()->declared()) {
            $data['single_layouts'] = $this->singleLayouts()->fromInput($singleInput, $this->content->getTypes(), $current);
        }
        if ($searchInput !== null) {
            // The look of the search page (its card in Archive Layouts): only what differs from the defaults is kept.
            $keep = SearchPage::fromInput($searchInput, $current);
            if ($keep === []) {
                unset($data['search_page']);
            } else {
                $data['search_page'] = $keep;
            }
        }
        if (is_array($footerBlocks)) {
            // A set of blocks for each language (or one list), each checked like the blocks of an entry.
            $kept = FooterBlocks::toStore($this->blockSets()->clean($footerBlocks, $current['footer_blocks'] ?? null));
            if ($kept === []) {
                unset($data['footer_blocks']);
            } else {
                $data['footer_blocks'] = $kept;
            }
        }
        if (is_array($builtInput['single'] ?? null)) {
            // Which content types draw their pages from the template built with blocks (Single Layouts); the blocks stay stored when it is off.
            $data = SingleTemplates::withChoices($data, $builtInput['single'], $this->content->getTypes(), fn(string $type): array => $this->singleTemplateAdmin()->startingSets($type));
        }
        if (is_array($builtInput['archive'] ?? null)) {
            // Which lists draw their pages from the template built with blocks (Archive Layouts); the blocks stay stored when it is off.
            $data = ArchiveTemplates::withChoices($data, $builtInput['archive'], $this->archiveTemplateAdmin()->keys(), fn(string $key): array => $this->archiveTemplateAdmin()->startingSets($key));
        }
        $this->setSystemMeta('theme_settings', Yaml::dump($data, 6, 2));
        return ['ok' => true];
    }

    /** The languages of the site, its own first. @return string[] */
    private function siteLanguageCodes(): array
    {
        $own = (string)($this->settings['languages']['default'] ?? 'en');
        return array_values(array_unique(array_merge([$own], array_map('strval', (array)($this->settings['languages']['available'] ?? [])))));
    }

    /** What the block editor of Theme > Footer Blocks starts from: the block types, the blocks now above the footer, the ready-made sections. */
    private function footerBlocksEditorJson(string $lang): string
    {
        return $this->blockSets()->editorJson($lang, $this->themeSettings['footer_blocks'] ?? [], 'footer', $this->blockRuntime()->registry()->editorDefinitions());
    }

    /** Single Layouts > Edit template (`SingleTemplateAdmin`): the screen, saving, and the live preview of a real entry. */
    private function handleSingleTemplate(string $type): void
    {
        $type = $this->sanitizeType($type);
        $admin = $this->singleTemplateAdmin();
        if (!$admin->available($type)) {
            $this->redirect('/admin/theme?tab=single_layouts');
            return;
        }
        $current = $this->loadThemeSettings();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->render('@admin/theme-template.twig', $admin->view($type, $current, $_GET) + ['user' => $this->auth->user(), 'types' => $this->content->getTypes(), 'admin_section' => 'theme']);
            return;
        }
        if (($_GET['preview'] ?? '') === '1') {
            $this->previewTemplate($admin->preview($type, $current, $_POST));
            return;
        }
        if (!$this->systemDatabase->isAvailable()) {
            $this->redirect('/admin/theme?template=' . urlencode($type) . '&fail=1');
            return;
        }
        $again = ($_POST['start_again'] ?? '') === '1';
        $this->setSystemMeta('theme_settings', Yaml::dump($again ? $admin->startedAgain($type, $current) : $admin->saved($type, $current, $_POST), 6, 2));
        $this->themeSettings = $this->loadThemeSettings();
        $this->logActivity('theme.update', 'info', 'settings', $this->theme->name(), 'Template of ' . $type . ($again ? ' started again from the default.' : ' updated.'), ['tab' => 'single_layouts', 'type' => $type]);
        $this->redirect('/admin/theme?template=' . urlencode($type) . '&saved=1' . (isset($_POST['preview_entry']) ? '&entry=' . urlencode((string)$_POST['preview_entry']) : ''));
    }

    /** Archive Layouts > Edit template: `ArchiveTemplateAdmin` says what the request comes to; this carries it out. */
    private function handleArchiveTemplate(string $key): void
    {
        $out = $this->archiveTemplateAdmin()->respond($key, $_SERVER['REQUEST_METHOD'] === 'POST', $_GET, $_POST, $this->loadThemeSettings(), $this->systemDatabase->isAvailable());
        if (array_key_exists('preview', $out)) {
            header('Content-Type: application/json; charset=utf-8');
            header('Cache-Control: no-store');
            echo $this->archiveTemplateAdmin()->previewJson($out['preview'], fn(array $settings, string $path, string $part, string $cardType): string => $this->archivePages()->previewing($part, $cardType, fn(): string => $this->drawFront($settings, $path, [], true)));
            return;
        }
        if (isset($out['save'])) {
            $this->setSystemMeta('theme_settings', Yaml::dump($out['save'], 6, 2));
            $this->themeSettings = $this->loadThemeSettings();
            $this->logActivity('theme.update', 'info', 'settings', $this->theme->name(), $out['log'], ['tab' => 'archive_layouts', 'list' => strtolower(trim($key))]);
        }
        isset($out['render']) ? $this->render('@admin/theme-archive-template.twig', $out['render'] + ['user' => $this->auth->user(), 'types' => $this->content->getTypes(), 'admin_section' => 'theme']) : $this->redirect($out['redirect']);
    }

    /** The public page at `path` as a visitor's GET with these theme settings, as markup, nothing stored (`$marked`: blocks carry their place, for the template preview). @param array<string, mixed> $themeSettings @param array<string, mixed> $query */
    private function drawFront(array $themeSettings, string $path, array $query, bool $marked): string
    {
        $this->themeSettings = $themeSettings;
        $this->twig = $this->initTwig();
        $kept = [$_POST, $_GET, $_SERVER['REQUEST_METHOD'] ?? 'GET'];
        [$_POST, $_GET, $_SERVER['REQUEST_METHOD']] = [[], $query, 'GET'];
        $this->entryPreview = $marked;
        ob_start();
        try {
            $this->handleFront($path);
        } finally {
            $html = (string)ob_get_clean();
            $this->entryPreview = false;
            [$_POST, $_GET, $_SERVER['REQUEST_METHOD']] = $kept;
        }
        return $html;
    }

    /** JSON for the live preview of a template: the page of the entry drawn with the unsaved settings (nothing is stored). @param array{item: ContentItem, settings: array<string, mixed>}|null $preview */
    private function previewTemplate(?array $preview): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        if ($preview === null) {
            echo json_encode(['html' => SingleTemplateAdmin::NO_ENTRY], JSON_UNESCAPED_UNICODE);
            return;
        }
        $item = $preview['item'];
        $path = ContentPaths::build($item->type, $item->slug, $item->lang, (string)(($this->settings['home_page'] ?? '') !== '' ? $this->settings['home_page'] : 'index'), $this->defaultLanguage());
        $html = $this->drawFront($preview['settings'], $path, [], true);
        echo json_encode(['html' => $html, 'path' => '/' . $path], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    }

    private function taxonomyTermLabel(string $taxonomy, string $termId, ?string $lang = null): string
    {
        return $this->taxonomies()->label($taxonomy, $termId, $lang !== null && $lang !== '' ? $lang : $this->currentLang);
    }

    private function siteSettings(): SiteSettings
    {
        return $this->siteSettingsService ??= new SiteSettings($this->systemMeta, $this->contentDir, $this->secretBox());
    }

    /** The key that keeps the site's secrets encrypted in the database (SecretBox): storage/key, never in a backup. */
    private function secretBox(): SecretBox
    {
        return $this->secretBoxService ??= new SecretBox($this->basePath . '/storage/key');
    }

    private function backupManager(): BackupManager
    {
        return $this->backupManagerService ??= new BackupManager(
            $this->backups,
            $this->systemDatabase,
            $this->backupRuns,
            $this->notifications,
            fn(): array => $this->settings,
            fn(): UpdateService => $this->updates(),
            fn(string $isoDate) => $this->updateBackupLastRun($isoDate),
            fn(array $config) => new S3BackupStorage($config)
        );
    }

    private function languageAlternates(): LanguageAlternates
    {
        return $this->languageAlternatesService ??= new LanguageAlternates(
            $this->content,
            fn(): Taxonomies => $this->taxonomies(),
            fn(): array => $this->settings,
            fn(string $path): string => $this->buildAbsoluteUrl($path)
        );
    }

    private function entryTranslations(): EntryTranslations
    {
        return $this->entryTranslationsService ??= new EntryTranslations($this->content, fn(): array => $this->settings);
    }

    private function themeStrings(): ThemeStrings
    {
        return $this->themeStringsService ??= new ThemeStrings($this->theme);
    }

    private function siteLimits(): SiteLimits
    {
        return $this->siteLimitsService ??= new SiteLimits($this->systemMeta, $this->basePath, $this->contentDir, fn(): array => $this->settings);
    }

    /** What the System screen says about the cron job (see CronStatus). @return array<string, mixed> */
    private function cronStatus(): array
    {
        $auto = is_array($this->settings['backup']['auto'] ?? null) ? $this->settings['backup']['auto'] : [];
        return CronStatus::info($this->basePath, (string)($this->systemMeta->get(CronStatus::META_KEY) ?? ''), Format::isTruthy($auto['enabled'] ?? false));
    }

    private function systemStatus(): SystemStatus
    {
        return $this->systemStatusService ??= new SystemStatus(
            $this->basePath,
            $this->contentDir,
            $this->systemDatabase,
            fn(): string => $this->mailer()->provider(),
            fn(): array => $this->ensureContentIndexFresh(),
            fn(): array => $this->backupManager()->scheduleStatus(),
            fn(): array => $this->cronStatus()['check'],
            fn(): array => PHP_SAPI === 'cli-server'
                ? ['label' => 'SVG uploads header', 'value' => 'not checked on the built-in server', 'status' => 'ok']
                : SystemStatus::svgHeaderCheck($this->basePath . '/public', $this->siteAddress(), $this->basePath . '/storage/cache/svg-header.json', static fn(string $url): ?array => SystemStatus::headersOf($url))
        );
    }

    private function dashboardData(): DashboardData
    {
        return $this->dashboardDataService ??= new DashboardData(
            $this->content,
            $this->users,
            $this->activityLogs,
            $this->emailLogs,
            fn(): array => $this->backupManager()->knownArchives(),
            $this->siteLimits(),
            $this->systemStatus(),
            fn(callable $can): array => $this->dashboardWatch($can)
        );
    }

    /**
     * What only the running site knows and the dashboard shows as something to watch, worked out for what the person may see.
     *
     * @param callable(string): bool $can
     * @return array<string, mixed>
     */
    private function dashboardWatch(callable $can): array
    {
        $facts = ['languages' => array_map('strval', $this->settings['languages']['available'] ?? [$this->defaultLanguage()])];
        if ($can('backups.manage')) {
            $facts['backup_schedule'] = $this->backupManager()->scheduleStatus();
        }
        if ($can('forms.manage')) {
            $facts['submissions'] = $this->formSubmissions->recentCount(7);
        }
        if ($can('updates.manage')) {
            $cached = $this->updates()->cachedStatus();
            if ($cached !== null && $cached['has_update']) {
                $facts['update'] = ['latest' => (string)($cached['latest_version'] ?? ''), 'current' => (string)($cached['current_version'] ?? '')];
            }
        }
        if ($can('seo.manage')) {
            $audit = (new SeoAudit($this->content, fn(): array => $this->settings))->run(0)['checks'];
            $facts['seo'] = [
                'discourage' => SeoSettings::from($this->settings)['discourage'],
                'no_description' => $audit['no_description']['count'] ?? 0,
                'duplicate_titles' => $audit['duplicate_title']['count'] ?? 0,
            ];
        }
        if ($can('redirects.manage')) {
            $facts['not_found'] = $this->redirects->isAvailable() ? $this->redirects->notFoundCount() : 0;
            if ($can('content.manage')) {
                $sources = $this->redirects->permanentSources();
                $found = $sources !== [] ? $this->linkScanner()->countBySource($sources) : [];
                $facts['links'] = array_sum($found ?? []);
            }
        }
        if ($can('content.manage')) {
            $facts['broken_references'] = count($this->relations()->broken(200));
        }
        if ($can('analytics.manage')) {
            $a = AnalyticsSettings::from($this->settings);
            $facts['analytics'] = ['mode' => $a['mode'], 'empty' => $a['tag_id'] === '' && trim($a['head_code']) === '' && trim($a['body_code']) === ''];
        }
        if ($can('settings.manage')) {
            $facts['no_site_address'] = trim((string)($this->settings['base_url'] ?? '')) === '';
        }
        return $facts;
    }

    /** The content index as lists ask it (archives, terms, the Latest content block). */
    private function archiveQuery(): ArchiveQuery
    {
        return $this->archiveQueryService ??= new ArchiveQuery($this->contentIndex, $this->content);
    }

    private function archiveBuilder(): ArchiveBuilder
    {
        return $this->archiveBuilderService ??= new ArchiveBuilder(
            fn(): array => $this->taxonomies()->names(),
            fn(string $taxonomy, string $termId, string $lang): string => $this->taxonomyTermLabel($taxonomy, $termId, $lang),
            $this->archiveQuery(),
            fn(array $ids, string $lang): array => array_column($this->relations()->resolve($ids, [], $lang), 'title', 'id'),
            fn(array $types, ?array $chosen): array => $this->blockRuntime()->mapFilters()?->names($types, $chosen) ?? []
        );
    }

    private function contentCsv(): ContentCsv
    {
        return $this->contentCsvService ??= new ContentCsv(
            $this->content,
            $this->contentDir,
            fn(): array => $this->settings,
            $this->revisions,
            fn(): HtmlGuard => $this->htmlGuard(),
            fn(string $date): string => $this->normalizeDateForStorage($date),
            fn(): string => $this->currentUsername(),
            fn(): bool => $this->permissions->can($this->auth->user(), 'content.raw_html'),
            $this->relations()
        );
    }

    private function structuredData(): StructuredData
    {
        return $this->structuredDataService ??= new StructuredData(
            fn(): array => $this->settings,
            fn(): array => $this->themeSettings,
            fn(string $key, ?string $fallback = null): string => $this->translate($key, $fallback),
            fn(string $path): string => $this->buildAbsoluteUrl($path),
            fn(string $lang): string => $this->langPrefix($lang),
            fn(ContentItem $product): bool => Shop::enabled($this->content->getTypes()) && $this->shopCatalogue()->available($product)
        );
    }

    private function menus(): Menus
    {
        return $this->menuStore ??= new Menus(
            $this->contentDir,
            fn(): array => $this->settings,
            fn(string $key, ?string $fallback = null): string => $this->translate($key, $fallback),
            fn(): array => $this->theme->menuLocations()
        );
    }

    private function taxonomies(): Taxonomies
    {
        return $this->taxonomyStore ??= (new Taxonomies($this->contentDir, array_map('strval', $this->settings['languages']['available'] ?? [(string)($this->settings['languages']['default'] ?? 'el')])))->withPlaceTypes(fn(): array => $this->blockRuntime()->placeTypes());
    }

    private function renderSitemap(): void
    {
        // A sitemap switched off (or a site that asked to stay out of search) is not there to be found.
        if (!$this->sitemap()->enabled()) {
            $this->render404();
            return;
        }
        header('Content-Type: application/xml; charset=utf-8');
        echo $this->sitemap()->xml();
    }

    /** Whether a page or an entry is called "feed" where a feed would be, so the address is its and not the feed's. */
    private function feedIsShadowed(array $route): bool
    {
        $base = $route['segments'];
        $lang = $route['lang'];
        $hidden = $this->auth->check();
        if ($base === []) {
            foreach (ContentPaths::ROOT_TYPES as $type) {
                if (in_array($type, $this->content->getTypes(), true) && $this->content->find($type, 'feed', $lang, $hidden, false) !== null) {
                    return true;
                }
            }
            return false;
        }
        return count($base) === 1 && $this->content->find($base[0], 'feed', $lang, $hidden, false) !== null;
    }

    private function renderFeed(array $route): void
    {
        $lang = $route['lang'];
        $scope = $this->feed()->enabled() ? $this->feed()->scope($route['segments'], $lang) : null;
        if ($scope === null) {
            $this->render404();
            return;
        }
        header('Content-Type: application/rss+xml; charset=utf-8');
        echo $this->feed()->xml($scope, $lang, $route['lang_prefix'] . implode('/', array_merge($route['segments'], ['feed'])));
    }

    private function renderRobots(): void
    {
        $seo = SeoSettings::from($this->settings);
        header('Content-Type: text/plain; charset=utf-8');
        echo RobotsTxt::render(
            $this->sitemap()->enabled() ? $this->buildAbsoluteUrl('sitemap.xml') : '',
            $seo['robots_disallow'],
            $seo['discourage'],
            $seo['block_ai'] ? SeoSettings::AI_CRAWLERS : []
        );
    }

    private function handleTaxonomy(array $segments, string $lang, array $viewDefaults): void
    {
        $page = $this->taxonomyPage()->build($segments, $lang, $viewDefaults, $_GET);
        if ($page === null) {
            $this->render404();
            return;
        }
        if (($page['data']['archive']['settings']['layout'] ?? '') === 'map') {
            // A category or tag that lists its entries on a map needs the map's style sheet and script.
            $base = rtrim((string)($this->settings['base_url'] ?? ''), '/');
            $page['data']['block_styles'] = array_values(array_filter(array_merge((array)($page['data']['block_styles'] ?? []), [$this->theme->blockStylesheetUrl($base, ['latest', 'map'])])));
            $page['data']['block_scripts'] = array_values(array_filter(array_merge((array)($page['data']['block_scripts'] ?? []), [$this->theme->blockScriptUrl($base, ['map'])])));
        }
        $page['data'] = $this->archivePages()->drawn(ArchiveTemplates::forTaxonomy((string)($page['data']['taxonomy'] ?? '')), $lang, (string)($viewDefaults['path_no_lang'] ?? ''), $this->twig, $page['data']);
        $this->render($this->templates()->forTaxonomy($page['kind'], $page['slug'], (string)($page['data']['taxonomy'] ?? ''), $lang), $page['data']);
    }

    private function buildTaxonomyPath(string $taxonomy, string $termId, string $prefix = ''): string
    {
        $kind = Taxonomies::kind($taxonomy);
        $slug = $this->taxonomies()->slug($taxonomy, $termId);
        if ($slug === '') {
            return '';
        }
        $prefix = trim($prefix, '/');
        if ($prefix === '') {
            return $kind . '/' . $slug;
        }
        return $prefix . '/' . $kind . '/' . $slug;
    }

    private function isReservedFrontmatterKey(string $key): bool
    {
        return $this->contentEditor()->isReservedKey($key);
    }

    private function normalizeDateForStorage(string $value): string
    {
        return $this->contentEditor()->normalizeDate($value);
    }

    private function resolveCanonicalUrl(?string $override, string $fallback): string
    {
        if ($override === null || trim($override) === '') {
            return $fallback;
        }
        $override = trim($override);
        if (preg_match('#^https?://#i', $override)) {
            return $override;
        }
        return $this->buildAbsoluteUrl($override);
    }

    private function buildAbsoluteUrl(string $path): string
    {
        $base = $this->getBaseUrl();
        $base = rtrim($base, '/');
        if ($path === '' || $path === '/') {
            return $base . '/';
        }
        return $base . '/' . ltrim($path, '/');
    }

    private function getBaseUrl(): string
    {
        $base = trim((string)($this->settings['base_url'] ?? ''));
        if ($base !== '') {
            return $base;
        }

        $origin = $this->requestOrigin();
        return ($origin->isHttps() ? 'https' : 'http') . '://' . $origin->host();
    }

    /**
     * The address of a path for what leaves the request: links in emails, the gateways' return addresses, downloads. Built only
     * from Settings > Site address, never from the request's Host, which whoever sends it writes. With no address set, the path
     * alone, so a link in an email can never point to another site.
     */
    private function siteLink(string $path): string
    {
        $base = rtrim($this->siteAddress(), '/');
        return ($base !== '' ? $base : '') . '/' . ltrim($path, '/');
    }

    /** Settings > Site address, or '' when it is not set. */
    private function siteAddress(): string
    {
        return trim((string)($this->settings['base_url'] ?? ''));
    }

    private function setLanguage(string $lang): void
    {
        if ($lang === $this->currentLang && !empty($this->translations)) {
            return;
        }
        $this->currentLang = $lang;
        $this->translations = $this->loadTranslations($lang);
    }

    private function translate(string $key, ?string $fallback = null): string
    {
        if (isset($this->translations[$key])) {
            return (string)$this->translations[$key];
        }
        return $fallback ?? $key;
    }

    private function loadTranslations(string $lang): array
    {
        return $this->theme->translations($lang, (string)($this->settings['languages']['default'] ?? 'en'));
    }

    private function langPrefix(string $lang): string
    {
        return FrontRoute::langPrefix($lang, $this->defaultLanguage());
    }

    private function sanitizeType(string $value): string
    {
        $value = Slug::plain($value);
        return $value === '' ? 'pages' : $value;
    }

    /** @return array<int, array<string, mixed>> */
    private function listBackupSnapshots(): array
    {
        return $this->backups->list();
    }

    private function currentUsername(): string
    {
        return (string)($this->auth->user()['username'] ?? '');
    }

    /** The role of the signed-in visitor for the public pages, '' when nobody is signed in or the account is not active. */
    private function visitorRole(): string
    {
        $user = $this->auth->user();
        return $user !== null && (string)($user['status'] ?? 'active') === 'active' ? (string)($user['role'] ?? '') : '';
    }

    /** The upload size and file kinds typed on the settings form, or nothing for what this person may not change. @return array{mb: ?int, types: ?string} */
    private function submittedUploadSettings(): array
    {
        return $this->permissions->can($this->auth->user(), 'limits.manage') ? SiteLimits::uploadSettingsFromForm($_POST) : ['mb' => null, 'types' => null];
    }

    private function downloadBackupSnapshot(string $filename, string $failureBase = '/admin/settings?tab=backup'): void
    {
        $path = $this->backups->pathFor($filename);
        if ($path === null) {
            $this->redirect($failureBase . (str_contains($failureBase, '?') ? '&' : '?') . 'backup=fail&backup_msg=' . urlencode('Backup file not found.'));
            return;
        }
        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="' . basename($path) . '"');
        header('Content-Length: ' . (string)(filesize($path) ?: 0));
        readfile($path);
        exit;
    }

    private function updateBackupLastRun(string $isoDate): void
    {
        $raw = $this->siteSettings()->raw('site_settings', $this->siteSettings()->defaults());
        $data = $this->siteSettings()->parse($raw);
        $data['backup']['auto']['last_run'] = $isoDate;
        $yaml = Yaml::dump($data, 4, 2);
        if ($this->systemDatabase->isAvailable()) {
            $this->setSystemMeta('site_settings', $yaml);
        }
        $this->settings = $this->siteSettings()->load();
    }

    private function handleFormRequest(ContentItem $form, string $lang, string $currentPath): array
    {
        $result = $this->publicForms()->handle($form, $lang, $currentPath, [
            'method' => (string)($_SERVER['REQUEST_METHOD'] ?? 'GET'),
            'get' => $_GET,
            'post' => $_POST,
            'ip' => $this->clientIpAddress(),
            'agent' => (string)($_SERVER['HTTP_USER_AGENT'] ?? ''),
            'files' => $_FILES,
            'overflow' => $this->requestOverflowed(),
        ]);
        // A form that was sent now (not the page that thanks for it, shown again, not a robot's catch in the honeypot, and not what looks like spam) is a goal.
        $honeypot = (string)($result['state']['honeypot'] ?? '');
        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && !empty($result['state']['success']) && empty($result['state']['spam']) && ($honeypot === '' || trim((string)($_POST[$honeypot] ?? '')) === '')) {
            $this->analyticsGoal('form', $form->slug, $currentPath);
        }
        if ($result['location'] !== '') {
            $this->redirect($result['location']);
        }
        return $result['state'];
    }

    /** Whether a form was sent with more than the server takes in one request: PHP then throws the whole request away, and nothing of the form arrives. */
    private function requestOverflowed(): bool
    {
        $length = (int)($_SERVER['CONTENT_LENGTH'] ?? 0);
        $cap = SiteLimits::serverPostCap();
        return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && $length > 0 && $cap > 0 && $length > $cap && $_POST === [] && $_FILES === [];
    }

    private function mailer(): Mailer
    {
        $config = $this->settings['forms']['notifications'] ?? [];
        return new Mailer(is_array($config) ? $config : []);
    }

    /** @param array<int, array{path: string, name: string, mime: string}> $attachments */
    private function sendEmailMessage(string $to, string $subject, string $body, array $headers, array $attachments = [], ?string $html = null, int $resendOf = 0): bool
    {
        $started = microtime(true);
        $result = $this->mailer()->send($to, $subject, $body, $headers, $attachments, $html);
        $took = (int)round((microtime(true) - $started) * 1000);
        $copy = [];
        if (LogRetention::days($this->settings)['email_content_days'] > 0) {
            $copy = EmailCopy::of($body, $html, $attachments);
            $copy['sealed'] = $this->emailResend()->seal($body, $html, $copy, $attachments);
        }
        $this->logEmailAttempt($to, $subject, $result['provider'], $result['ok'], $result['error'], [
            'driver_setting' => (string)($this->settings['forms']['notifications']['driver'] ?? ''),
            'from' => (string)($headers['From'] ?? ''),
            'reply_to' => (string)($headers['Reply-To'] ?? ''),
            'cc' => (string)($headers['Cc'] ?? ''),
            'bcc' => (string)($headers['Bcc'] ?? ''),
            'attachments' => count($attachments),
            'html' => $html !== null,
            'message_id' => $result['message_id'],
            'response' => $result['response'],
            'took_ms' => $took,
        ], $copy + ['resend_of' => $resendOf]);
        return $result['ok'];
    }

    private function emailResend(): EmailResend
    {
        return $this->emailResendService ??= new EmailResend($this->secretBox(), $this->basePath, fn(int $id): bool => $this->shopController()->services()->downloads()->works($id));
    }

    private function applyShortcodes(string $html, string $lang, string $currentPath): string
    {
        return PublicForms::replaceShortcodes($html, fn(string $slug): string => $this->renderFormEmbedBySlug($slug, $lang, $currentPath));
    }

    private function renderFormEmbedBySlug(string $slug, string $lang, string $currentPath): string
    {
        $form = FormTranslations::find($this->content, $slug, $lang, $this->auth->check())['form'];
        if (!$form) {
            return '';
        }
        return $this->twig->render('components/form.twig', $this->publicForms()->embed($form, $currentPath, $this->formStates[$form->slug] ?? null, $_GET, $lang, $this->requestOverflowed()));
    }

    private function redirect(string $path): void
    {
        header('Location: ' . $path);
        exit;
    }
}
