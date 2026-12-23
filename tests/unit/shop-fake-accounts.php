<?php
/*
 * Telling customers from fake accounts: the list's filters and what may be deleted together (never an account with orders, here
 * or in the shop it came from), new sign-ups nobody confirmed removed after a week and no others, imported accounts confirmed only
 * when they were customers, and what an update does to a shop that is already running (confirming stays off, older accounts are
 * never removed).
 *   php tests/unit/shop-fake-accounts.php
 */
require dirname(__DIR__, 2) . '/vendor/autoload.php';
use GnozioCMS\Shop\{ShopCustomers, ShopSettings};
use GnozioCMS\{SystemDatabase, SystemMetaRepository};

$fail = 0;
function check(string $label, $actual, $expected): void { global $fail; $ok = $actual === $expected; if (!$ok) $fail++; echo ($ok ? 'ok   ' : 'FAIL ') . $label . ($ok ? '' : ' => ' . json_encode($actual) . ' expected ' . json_encode($expected)) . "\n"; }

$dir = sys_get_temp_dir() . '/fakeacc' . getmypid();
mkdir("$dir/storage", 0775, true);
register_shutdown_function(function () use ($dir) { @exec('rm -rf ' . escapeshellarg($dir)); });
$open = function (string $name) use ($dir): SystemDatabase { @mkdir("$dir/$name", 0775, true); $db = new SystemDatabase("$dir/$name"); $db->initialize(); return $db; };
$db = $open('storage');
$pdo = $db->connection();
$customers = new ShopCustomers($db);
$emails = fn(array $filters, string $q = ''): array => array_reverse(array_column($customers->search($q, 1, 50, $filters)['rows'], 'email'));
$order = function (?int $customer, string $email) use ($pdo): void {
    static $n = 0;
    $n++;
    $pdo->prepare("INSERT INTO shop_orders (number, view_key, status, customer_id, email, created_at, updated_at) VALUES (:n, 'k', 'completed', :c, :e, 1, 1)")->execute(['n' => 'T-' . $n, 'c' => $customer, 'e' => $email]);
};

// ---- who is who
$bot = $customers->create('bot@x.test', 'a long password', 'xRtYq', 'en');
$buyer = $customers->create('buyer@x.test', 'a long password', 'Buyer', 'el');
$guest = $customers->create('guest@x.test', 'a long password', 'Guest', 'el');
$order($buyer, 'other@x.test');
$order(null, 'GUEST@x.test');
$customers->signedIn($buyer);
$customers->import('was@x.test', '', 'Was', '', [], 'el', true, 3, 1_600_000_000);
$customers->import('never@x.test', '', 'Never', '', [], 'el', false, 0, 1_600_000_000);
$customers->import('unknown@x.test', '', 'Unknown', '', ['address' => 'Ermou 1', 'city' => 'Athens'], 'el');
$customers->import('nothing@x.test', '', 'Nothing', 'NULL', ['address' => 'NULL', 'city' => 'NULL'], 'el');
check('no filter lists everyone', count($emails([])), 7);
check('never ordered: not by the account, not as a guest with the address, not in the old shop, nor where an old address says they did', $emails(['no_orders']), ['bot@x.test', 'never@x.test', 'nothing@x.test']);
check('never signed in, and not confirmed', [$emails(['never_signed_in']), $emails(['not_confirmed'])], [['bot@x.test', 'guest@x.test', 'was@x.test', 'never@x.test', 'unknown@x.test', 'nothing@x.test'], ['bot@x.test', 'buyer@x.test', 'guest@x.test', 'never@x.test']]);
check('filters narrow each other, and a search', [$emails(['no_orders', 'not_confirmed']), $emails(['no_orders'], 'bot'), $emails(['nonsense'], 'was')], [['bot@x.test', 'never@x.test'], ['bot@x.test'], ['was@x.test']]);
check('a percent sign is only a percent sign', $emails([], '%'), []);
$never = $customers->byEmail('never@x.test');
$was = $customers->byEmail('was@x.test');
check('an imported account: since its own date, confirmed only when it was a customer', [$never['created_at'], $never['verified'], $never['past_orders'], $was['verified'], $was['past_orders'], $customers->byEmail('unknown@x.test')['past_orders']], [1_600_000_000, false, 0, true, 3, null]);

// ---- deleting together
check('what "all that match" may take, up to the newest seen', [$customers->removable('', ['not_confirmed'], $customers->newestId(), 100), $customers->removable('', ['not_confirmed'], $bot, 100), $customers->removable('', ['not_confirmed'], PHP_INT_MAX, 1)], [[$bot, $never['id']], [$bot], [$bot]]);
check('those with orders stay, whoever is asked for', $customers->deleteWithoutOrders([$bot, $buyer, $guest, $was['id'], $customers->byEmail('unknown@x.test')['id'], 9999, $bot]), ['bot@x.test']);
check('and are still there', count($emails([])), 6);

// ---- a week without a confirmation
$week = time() + ShopCustomers::UNCONFIRMED_SECONDS + 60;
$new = $customers->create('new@x.test', 'a long password', '', 'el');
$sure = $customers->create('sure@x.test', 'a long password', '', 'el');
$customers->markVerified($sure);
check('nobody before the week is over', $customers->expiredSignups(), []);
check('after it, only the sign-up nobody confirmed and that ordered nothing', $customers->expiredSignups($week), [$new]);
$pdo->prepare('UPDATE shop_customers SET verify_expires = :t WHERE id = :id')->execute(['t' => $week + 3600, 'id' => $new]);
check('not while a link to confirm still works', $customers->expiredSignups($week), []);

// ---- the default, and an update of a shop that runs
$verify = fn(SystemDatabase $db): bool => (new ShopSettings(new SystemMetaRepository($db)))->all()['accounts']['verify'];
check('a new shop asks for the address to be confirmed', $verify($db), true);
$again = function (string $name, callable $before) use ($open, $dir): SystemDatabase {
    $db = $open($name);
    $pdo = $db->connection();
    foreach (['imported_at', 'past_orders', 'expires_at'] as $column) {
        $pdo->exec("ALTER TABLE shop_customers DROP COLUMN $column");
    }
    $pdo->exec("DELETE FROM schema_migrations WHERE version = '202612230002_shop_customer_origin'");
    $before($pdo);
    unset($pdo, $db);
    return $open($name);
};
$insert = "INSERT INTO shop_customers (email, verified_at, created_at, google_sub) VALUES ('%s', %s, 1000, '%s')";
$old = $again('running', function (PDO $pdo) use ($insert): void {
    $pdo->exec(sprintf($insert, 'plain@x.test', 'NULL', ''));
    $pdo->exec(sprintf($insert, 'brought@x.test', '1000', ''));
    $pdo->exec(sprintf($insert, 'google@x.test', '1000', 'g-1'));
});
$oldCustomers = new ShopCustomers($old);
check('a running shop keeps confirming off', $verify($old), false);
check('an account from before is never removed by itself; one brought by an import is known by its confirmation', [$oldCustomers->expiredSignups($week), array_map(fn(string $e): ?int => $oldCustomers->byEmail($e)['imported_at'], ['plain@x.test', 'brought@x.test', 'google@x.test'])], [[], [null, 1000, null]]);
$meta = fn(string $json): callable => function (PDO $pdo) use ($json): void { $pdo->prepare("INSERT INTO system_meta (key, value, updated_at) VALUES ('shop_settings', :v, '')")->execute(['v' => $json]); };
check('one that saved its settings without it too, its other settings kept', [$verify($s = $again('saved', $meta('{"store_name":"Aleon"}'))), (new ShopSettings(new SystemMetaRepository($s)))->all()['store_name'], (new ShopSettings(new SystemMetaRepository($s)))->all()['accounts']['signup']], [false, 'Aleon', true]);
check('one that chose it keeps its choice', $verify($again('chose', $meta('{"accounts":{"signup":true,"verify":true}}'))), true);
check('a site with no shop yet gets the new default', $verify($again('none', fn(PDO $pdo) => null)), true);

echo $fail === 0 ? "\nALL PASSED\n" : "\n$fail FAILED\n";
exit($fail === 0 ? 0 : 1);
