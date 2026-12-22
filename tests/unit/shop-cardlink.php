<?php
/*
 * Cardlink (docs/plans/shop-plan.md, phase 5) against a fake of its XML API: the settings and the shared secret kept apart, the order
 * sent to this site's signed "go" page, the installments its amount allows, the form's fields in the spec's order and its digest,
 * the answer believed only with the right digest and merchant and paying the order once for its amount, a cancel, an order whose
 * answer never came asked about before it is let go (paid after all, never paid, the bank not reachable), refunds and the void on
 * the day, the XML message's digest, Check connection and the hosts.
 *   php tests/unit/shop-cardlink.php
 */
$repo = dirname(__DIR__, 2);
require $repo . '/vendor/autoload.php';
use GnozioCMS\{ContentItem, ContentRepository, ContentTypes, SystemDatabase, SystemMetaRepository, Taxonomies, Theme};
use GnozioCMS\Shop\{ShopCatalogue, ShopCheckout, ShopCoupons, ShopOrders, ShopPayments, ShopPricing, ShopSecrets, ShopSettings, ShopStock};
use GnozioCMS\Shop\Payments\{BankTransfer, Cardlink};
use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\MarkdownConverter;

$fail = 0;
function check(string $label, $actual, $expected): void { global $fail; $ok = $actual === $expected; if (!$ok) $fail++; echo ($ok ? 'ok   ' : 'FAIL ') . $label . ($ok ? '' : ' => ' . json_encode($actual, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . ' expected ' . json_encode($expected, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) . "\n"; }

$root = sys_get_temp_dir() . '/shopcardlink' . getmypid();
mkdir("$root/storage", 0775, true);
mkdir("$root/custom", 0775, true);
mkdir("$root/content/products", 0775, true);
symlink($repo . '/themes', "$root/themes");
register_shutdown_function(function () use ($root) { @exec('rm -rf ' . escapeshellarg($root)); });
file_put_contents("$root/content/products/ring.md", "---\ntitle: Ring\nstatus: published\ntranslation_id: ring0000000000001\ncustom_fields:\n  price: '124'\n  track_stock: true\n---\n");

$theme = new Theme($root, 'default');
$types = new ContentTypes($theme);
$settings = ['languages' => ['default' => 'el', 'available' => ['el', 'en']], 'content_types' => ['pages', 'products']];
$content = new ContentRepository("$root/content", new MarkdownConverter((new Environment([]))->addExtension(new CommonMarkCoreExtension())), $settings, fn(): array => $types->catalogue());
$db = new SystemDatabase("$root/storage");
$db->initialize();
$meta = new SystemMetaRepository($db);
$stock = new ShopStock($db);
$stock->setOnHand('ring0000000000001', ['' => 10], ['']);
$shop = new ShopSettings($meta);
$taxonomies = new Taxonomies("$root/content", ['el', 'en']);
$catalogue = new ShopCatalogue($content, fn() => $taxonomies, fn() => $types, $stock, fn() => 'el');
$pricing = new ShopPricing($catalogue, $stock, $shop, fn(ContentItem $p): string => '/products/' . $p->slug);
$secrets = new ShopSecrets($meta);
$payments = new ShopPayments($db);
$orders = new ShopOrders($db);
$pdo = $db->connection();

// ---- the fake XML API: answers by what the test sets in $fake['next']
$calls = [];
$fake = ['next' => null];
$transport = function (string $method, string $url, array $headers, ?string $body, int $timeout) use (&$calls, &$fake): array {
    $calls[] = [$method, $url, $headers, (string)$body];
    if ($fake['next'] instanceof Closure) {
        return ($fake['next'])((string)$body);
    }
    return ['status' => 0, 'body' => '', 'error' => 'Could not resolve host'];
};
// Signed as the bank signs: the Message element with the VPOS element's namespaces, then the shared secret. $digest '' sends
// none, any other string sends that one.
$xmlAnswer = static function (string $inner, ?string $digest = null): array {
    $ns = 'xmlns="http://www.modirum.com/schemas/vposxmlapi41" xmlns:ns2="http://www.w3.org/2000/09/xmldsig#"';
    $message = '<Message messageId="M1" timeStamp="x" version="2.1">' . $inner . '</Message>';
    $digest ??= Cardlink::digest('<Message ' . $ns . ' messageId="M1" timeStamp="x" version="2.1">' . $inner . '</Message>', 'Cardlink1');
    return ['status' => 200, 'body' => '<?xml version="1.0" encoding="UTF-8"?><VPOS ' . $ns . '>' . $message . ($digest !== '' ? '<Digest>' . $digest . '</Digest>' : '') . '</VPOS>', 'error' => ''];
};
$cardlink = new Cardlink($secrets, $payments, $orders, 'https://shop.example', $transport);
$checkout = new ShopCheckout($pricing, new ShopCoupons($db), $orders, $stock, $shop, ['cardlink' => $cardlink, 'bank_transfer' => new BankTransfer()], fn(string $k, string $l): string => $k, 'el', $payments);

// ---- settings and the shared secret
$shop->savePayments(['cardlink' => ['enabled' => '1', 'test' => '1', 'acquirer' => 'worldline', 'merchant_id' => '0022000230', 'installments' => "100 = 3\n500 = 12"], 'bank_transfer' => ['enabled' => '1']]);
$cs = $shop->all()['payments']['cardlink'];
check('the settings: test, the acquirer, the Merchant ID, installments', [$cs['test'], $cs['acquirer'], $cs['merchant_id'], $cs['installments']], [true, 'worldline', '0022000230', [[10000, 3], [50000, 12]]]);
$shop->savePayments(['cardlink' => ['acquirer' => 'evil', 'merchant_id' => 'abc']]);
check('an unknown acquirer is Cardlink; a Merchant ID is digits', [$shop->all()['payments']['cardlink']['acquirer'], $shop->all()['payments']['cardlink']['merchant_id']], ['cardlink', '']);
$shop->savePayments(['cardlink' => ['enabled' => '1', 'test' => '1', 'acquirer' => 'worldline', 'merchant_id' => '0022000230', 'installments' => "100 = 3\n500 = 12"], 'bank_transfer' => ['enabled' => '1']]);
$cs = $shop->all()['payments']['cardlink'];
check('not offered without the shared secret', $cardlink->offered($cs, ''), false);
$secrets->save('cardlink', ['shared_secret' => 'Cardlink1', 'base' => 'http://evil.example']);
check('the secret is kept apart; a screen sees its end; nothing else can be set', [$secrets->view('cardlink'), array_keys($secrets->of('cardlink'))], [['shared_secret' => ['set' => true, 'last4' => 'ink1', 'lost' => false]], ['shared_secret']]);
check('the secret is not in the Shop settings', str_contains(json_encode($shop->all()), 'Cardlink1'), false);
check('now it is offered', $cardlink->offered($cs, ''), true);

// ---- placing an order: off to this site's signed go page
$shop->saveShipping(['zones' => [['name' => 'Greece', 'countries' => 'GR', 'methods' => [['kind' => 'flat', 'label' => ['el' => 'Courier'], 'cost' => '0']]]]], ['el']);
$cart = ['lines' => [['product_id' => 'ring0000000000001', 'variant_key' => '', 'quantity' => 1]], 'coupon' => ''];
$form = ['email' => 'maria@example.com', 'billing' => ['first_name' => 'Maria', 'last_name' => 'Patera', 'address' => 'Ermou 1', 'city' => 'Athens', 'postcode' => '10563', 'country' => 'GR', 'phone' => '+30 210 000'], 'payment' => 'cardlink'];
$placed = $checkout->place($form, $cart, null, 'el');
$order = $placed['order'];
parse_str((string)parse_url($placed['redirect'], PHP_URL_QUERY), $go);
check('the order waits; the customer goes to the go page', [$placed['ok'], $order['status'], (string)parse_url($placed['redirect'], PHP_URL_PATH)], [true, 'pending_payment', '/_shop/pay/cardlink/go']);
$payment = $payments->byReference('cardlink', (string)$go['ref']);
check('a payment is started under its own order id at Cardlink', [$payment['status'], $payment['amount_cents'], preg_match('/^[A-Za-z0-9]{4,50}$/', $payment['reference']), str_starts_with($payment['reference'], preg_replace('/[^A-Za-z0-9]/', '', $order['number']))], ['started', 12400, 1, true]);
check('the go page\'s address is signed for that payment only', [$cardlink->signed($go['ref'], $go['k']), $cardlink->signed($go['ref'], str_repeat('0', 32)), $cardlink->signed($go['ref'] . 'X', $go['k'])], [true, false, false]);
check('another attempt has another order id', Cardlink::reference($order['number']) !== $payment['reference'], true);
$pending = $cardlink->pending($go['ref'], $cs);
check('the go page: the order and the most installments for €124', [$pending['order']['id'], $pending['max_installments']], [$order['id'], 3]);

// ---- the form
$bank = $cardlink->form($pending['order'], $pending['payment'], $cs, 3);
check('posted to the acquirer\'s test host', $bank['action'], 'https://eurocommerce-test.cardlink.gr/vpos/shophandlermpi');
check('the fields in the spec\'s order, the digest last', array_keys($bank['fields']), ['version', 'mid', 'lang', 'orderid', 'orderDesc', 'orderAmount', 'currency', 'payerEmail', 'payerPhone', 'billCountry', 'billZip', 'billCity', 'billAddress', 'shipCountry', 'shipZip', 'shipCity', 'shipAddress', 'trType', 'extInstallmentoffset', 'extInstallmentperiod', 'confirmUrl', 'cancelUrl', 'digest']);
check('what they say', [$bank['fields']['version'], $bank['fields']['mid'], $bank['fields']['lang'], $bank['fields']['orderAmount'], $bank['fields']['currency'], $bank['fields']['payerPhone'], $bank['fields']['trType'], $bank['fields']['extInstallmentperiod'], $bank['fields']['confirmUrl'], $bank['fields']['cancelUrl']], ['2', '0022000230', 'el', '124.00', 'EUR', '+30210000', '1', '3', 'https://shop.example/_shop/pay/cardlink/confirm', 'https://shop.example/_shop/pay/cardlink/cancel']);
$values = $bank['fields'];
unset($values['digest']);
check('the digest: base64 of sha256 over the values, then the secret', $bank['fields']['digest'], base64_encode(hash('sha256', implode('', $values) . 'Cardlink1', true)));
check('no installments: no installment fields', array_key_exists('extInstallmentperiod', $cardlink->form($pending['order'], $pending['payment'], $cs, 0)['fields']), false);
$shop->savePayments(['cardlink' => ['enabled' => '1', 'test' => '', 'acquirer' => 'nexi', 'merchant_id' => '0022000230']]);
check('live: the acquirer\'s own host', $cardlink->form($pending['order'], $pending['payment'], $shop->all()['payments']['cardlink'])['action'], 'https://www.alphaecommerce.gr/vpos/shophandlermpi');
$shop->savePayments(['cardlink' => ['enabled' => '1', 'test' => '1', 'acquirer' => 'worldline', 'merchant_id' => '0022000230', 'installments' => "100 = 3\n500 = 12"], 'bank_transfer' => ['enabled' => '1']]);
$cs = $shop->all()['payments']['cardlink'];

// ---- the answer
$sign = static function (array $fields, string $secret = 'Cardlink1'): array {
    $fields['digest'] = base64_encode(hash('sha256', implode('', $fields) . $secret, true));
    return $fields;
};
$answer = static fn(string $ref, string $status, string $amount = '124.00', string $mid = '0022000230'): array => ['version' => '2', 'mid' => $mid, 'orderid' => $ref, 'status' => $status, 'orderAmount' => $amount, 'currency' => 'EUR', 'paymentTotal' => $amount, 'message' => 'OK', 'riskScore' => '0', 'payMethod' => 'visa', 'txId' => '91000123', 'paymentRef' => '123456'];
$tx = $cardlink->answer($sign($answer($go['ref'], 'CAPTURED')), $cs);
check('a signed answer is believed', [$tx['ok'], $tx['paid'], $tx['amount_cents'], $tx['transaction_id'], $tx['reference']], [true, true, 12400, '91000123', $go['ref']]);
check('a wrong digest is not', $cardlink->answer($sign($answer($go['ref'], 'CAPTURED'), 'guess'), $cs)['ok'], false);
$moved = $sign($answer($go['ref'], 'CAPTURED'));
$moved = ['status' => $moved['status']] + $moved;
check('nor the same fields in another order', $cardlink->answer($moved, $cs)['ok'], false);
check('nor one for another merchant', $cardlink->answer($sign($answer($go['ref'], 'CAPTURED', '124.00', '999')), $cs)['ok'], false);
$bonus = $sign($answer($go['ref'], 'CAPTURED')) + ['xlsbonusadjamt' => '1.00', 'xlsbonustxid' => '7', 'xlsbonusstatus' => 'OK', 'xlsbonusdetails' => '', 'xlsbonusdigest' => 'nope'];
check('a loyalty bonus with a wrong digest of its own is not', $cardlink->answer($bonus, $cs)['ok'], false);
$bonus['xlsbonusdigest'] = base64_encode(hash('sha256', '1.007OK' . 'Cardlink1', true));
check('one with the right one is', $cardlink->answer($bonus, $cs)['ok'], true);

// ---- only the bank's answer is an answer (audit of 2026-12): names and order count, not only the digest
$forms = $cardlink->form($pending['order'], $pending['payment'], $cs, 0)['fields'];
check('the form sent to the bank, posted back, is not an answer', $cardlink->answer($forms, $cs)['ok'], false);
$crafty = $checkout->place(['billing' => ['address' => 'CAPTURED'] + $form['billing']] + $form, $cart, null, 'el');
parse_str((string)parse_url($crafty['redirect'], PHP_URL_QUERY), $goC);
$craftyPending = $cardlink->pending($goC['ref'], $cs);
$renamed = [];
foreach ($cardlink->form($craftyPending['order'], $craftyPending['payment'], $cs, 0)['fields'] as $k => $v) {
    $renamed[$k === 'billAddress' ? 'status' : $k] = $v;
}
$forged = $cardlink->answer($renamed, $cs);
check('nor that form with its fields renamed so that a value the customer wrote is the status (the digest is still right)', [$forged['ok'], $checkout->confirm('cardlink', $forged, 'cardlink')['outcome'], $orders->get($crafty['order']['id'])['status']], [false, 'error', 'pending_payment']);
$checkout->changeStatus((int)$crafty['order']['id'], 'cancelled', 'system', 'Test over.');
$good = $answer($go['ref'], 'CAPTURED');
$without = static function (array $fields, string ...$names): array { foreach ($names as $n) { unset($fields[$n]); } return $fields; };
check('a field the bank does not send is refused, signed or not', $cardlink->answer($sign(['version' => '2', 'mid' => '0022000230', 'lang' => 'el'] + $good), $cs)['ok'], false);
check('as is one with no currency', $cardlink->answer($sign($without($good, 'currency')), $cs)['ok'], false);
check('or another currency', $cardlink->answer($sign(array_replace($good, ['currency' => 'USD'])), $cs)['error'], 'The answer is not in euros.');
check('or a status the bank does not send', $cardlink->answer($sign(array_replace($good, ['status' => 'PAID'])), $cs)['ok'], false);
check('or a payment without paymentTotal', $cardlink->answer($sign($without($good, 'paymentTotal')), $cs)['ok'], false);
check('or a cancel is fine without it', $cardlink->answer($sign($without($answer($go['ref'], 'CANCELED'), 'paymentTotal')), $cs)['ok'], true);
check('or with a version other than 2', $cardlink->answer($sign(array_replace($good, ['version' => '1'])), $cs)['ok'], false);
check('or a field that is not text', $cardlink->answer(array_replace($sign($good), ['mid' => ['0022000230']]), $cs)['ok'], false);
check('or one too long', $cardlink->answer($sign(array_replace($good, ['message' => str_repeat('x', 600)])), $cs)['ok'], false);
check('extData and the bank\'s own fields in their places are fine', $cardlink->answer($sign(array_slice($good, 0, 11) + ['sequence' => '1', 'paymentRef' => '123456', 'extData' => 'a=1&b=2']), $cs)['ok'], true);
check('the payment method is kept (IRIS)', $cardlink->answer($sign(array_replace($good, ['payMethod' => 'IRIS'])), $cs)['pay_method'], 'IRIS');

$wrongAmount = $cardlink->answer($sign($answer($go['ref'], 'CAPTURED', '1.00')), $cs);
check('a signed answer for another amount does not pay the order', [$checkout->confirm('cardlink', $wrongAmount, 'cardlink')['outcome'], $orders->get($order['id'])['status']], ['mismatch', 'pending_payment']);
$result = $checkout->confirm('cardlink', $tx, 'cardlink');
check('the right one pays it; its stock is taken', [$result['outcome'], $result['order']['status'], $result['order']['stock_held']], ['paid', 'paid', ShopCheckout::TAKEN]);
check('the same answer again changes nothing', $checkout->confirm('cardlink', $tx, 'cardlink')['outcome'], 'already');
check('the go page no longer offers to pay', $cardlink->pending($go['ref'], $cs), null);

// ---- a cancel
$second = $checkout->place($form, $cart, null, 'el');
parse_str((string)parse_url($second['redirect'], PHP_URL_QUERY), $go2);
$cancel = $cardlink->answer($sign($answer($go2['ref'], 'CANCELED')), $cs);
check('a cancel: the payment failed, the order still waits to be paid', [$checkout->confirm('cardlink', $cancel, 'cardlink')['outcome'], $payments->byReference('cardlink', $go2['ref'])['status'], $orders->get($second['order']['id'])['status']], ['failed', 'failed', 'pending_payment']);
$again = $checkout->payAgain($orders->get($second['order']['id']));
parse_str((string)parse_url($again['redirect'], PHP_URL_QUERY), $go3);
check('Pay again starts another attempt', [$again['ok'], $go3['ref'] !== $go2['ref'], $payments->byReference('cardlink', $go3['ref'])['status']], [true, true, 'started']);

// ---- the answer never came: asked about before the order is let go
$late = static function (int $id) use ($pdo): void { $pdo->exec('UPDATE shop_orders SET reserve_until = ' . (time() - 60) . ' WHERE id = ' . $id); };
$late($second['order']['id']);
$asked = '';
$fake['next'] = function (string $body) use (&$asked, $xmlAnswer, $go3): array {
    $asked = $body;
    return $xmlAnswer('<StatusResponse><TransactionDetails><OrderId>' . $go3['ref'] . '</OrderId><OrderAmount>124.00</OrderAmount><Currency>EUR</Currency><Status>CAPTURED</Status><TxId>91000999</TxId><PaymentRef>654321</PaymentRef></TransactionDetails></StatusResponse>');
};
$checkout->expire();
check('paid after all: the order is paid, not cancelled', [$orders->get($second['order']['id'])['status'], $payments->byReference('cardlink', $go3['ref'])['transaction_id']], ['paid', '91000999']);
check('it was asked with a StatusRequest for that order id', [str_contains($asked, '<StatusRequest><Authentication><Mid>0022000230</Mid></Authentication><TransactionInfo><OrderId>' . $go3['ref'] . '</OrderId>'), (string)parse_url($calls[array_key_last($calls)][1], PHP_URL_PATH)], [true, '/vpos/xmlpayvpos']);

$third = $checkout->place($form, $cart, null, 'el');
$late($third['order']['id']);
$fake['next'] = fn(string $body): array => $xmlAnswer('<ErrorMessage><ErrorCode>1</ErrorCode><Description>Order not found</Description></ErrorMessage>');
$checkout->expire();
check('never paid: the order is let go and its stock comes back', [$orders->get($third['order']['id'])['status'], $stock->forProduct('ring0000000000001')['']['reserved']], ['cancelled', 0]);

$fourth = $checkout->place($form, $cart, null, 'el');
$late($fourth['order']['id']);
$fake['next'] = null;
$checkout->expire();
check('the bank not reachable: the order waits to be asked again', $orders->get($fourth['order']['id'])['status'], 'pending_payment');
$calls = [];
$checkout->expire();
check('and is not asked again within ten minutes', $calls, []);
$pdo->exec('UPDATE shop_orders SET reserve_until = ' . (time() - 7 * 3600) . ' WHERE id = ' . (int)$fourth['order']['id']);
$pdo->exec("DELETE FROM shop_gateway_events WHERE kind = 'lookup'");
$checkout->expire();
check('six hours on, it is let go with a note to check the bank', [$orders->get($fourth['order']['id'])['status'], str_contains(json_encode($orders->events($fourth['order']['id'])), 'back office')], ['cancelled', true]);

// ---- what the bank says is believed only as far as it can be (audit S3)
$captured = static fn(string $ref, string $extra = ''): string => '<StatusResponse><TransactionDetails><OrderId>' . $ref . '</OrderId>' . $extra . '<OrderAmount>124.00</OrderAmount><Currency>EUR</Currency><Status>CAPTURED</Status><TxId>91000777</TxId></TransactionDetails></StatusResponse>';
$fifth = $checkout->place($form, $cart, null, 'el');
parse_str((string)parse_url($fifth['redirect'], PHP_URL_QUERY), $go5);
$late($fifth['order']['id']);
$fake['next'] = fn(string $body): array => $xmlAnswer('<ErrorMessage><ErrorCode>9</ErrorCode><Description>System is under maintenance</Description></ErrorMessage>');
$checkout->expire();
check('an error answer for an order that may be paid: the order is not cancelled, it waits to be asked again', [$orders->get($fifth['order']['id'])['status'], $payments->byReference('cardlink', $go5['ref'])['status']], ['pending_payment', 'started']);
$checkout->changeStatus((int)$fifth['order']['id'], 'cancelled', 'system', 'Test over.');
$lookup = fn(string $ref) => $cardlink->lookup(['reference' => $ref], $cs);
$fake['next'] = fn(string $body): array => $xmlAnswer('<ErrorMessage><ErrorCode>9</ErrorCode><Description>System is under maintenance</Description></ErrorMessage>');
$r = $lookup('R1');
check('an error without a status is "could not ask", saying what the bank said', [$r['ok'], $r['failed'], str_contains($r['error'], 'maintenance')], [false, false, true]);
$fake['next'] = fn(string $body): array => $xmlAnswer('<StatusResponse></StatusResponse>');
check('an answer with nothing in it too', $lookup('R1')['ok'], false);
$fake['next'] = fn(string $body): array => $xmlAnswer('<ErrorMessage><ErrorCode>1</ErrorCode><Description>Order not found</Description></ErrorMessage>');
$r = $lookup('R1');
check('the bank\'s "no such order" lets the order go', [$r['ok'], $r['failed'], $r['status']], [true, true, 'NONE']);
$fake['next'] = fn(string $body): array => $xmlAnswer('<ErrorMessage><ErrorCode>1</ErrorCode><Description>Order not found</Description></ErrorMessage>', '');
check('also when it is not signed (an error message may come without a digest)', $lookup('R1')['failed'], true);
$fake['next'] = fn(string $body): array => $xmlAnswer('<ErrorMessage><ErrorCode>1</ErrorCode><Description>Order not found</Description></ErrorMessage>', 'bad');
check('but not with a wrong digest', [$lookup('R1')['ok'], $lookup('R1')['failed']], [false, false]);
$fake['next'] = fn(string $body): array => $xmlAnswer($captured('R1'));
$r = $lookup('R1');
check('a signed CAPTURED is paid', [$r['ok'], $r['paid'], $r['transaction_id']], [true, true, '91000777']);
$fake['next'] = fn(string $body): array => $xmlAnswer($captured('R1'), Cardlink::digest('something else', 'Cardlink1'));
$r = $lookup('R1');
check('a CAPTURED with a wrong digest is refused', [$r['ok'], $r['paid'], str_contains($r['error'], 'not signed')], [false, false, true]);
$fake['next'] = fn(string $body): array => $xmlAnswer($captured('R1'), '');
check('and one with no digest', [$lookup('R1')['ok'], $lookup('R1')['paid']], [false, false]);
$fake['next'] = fn(string $body): array => $xmlAnswer($captured('R1', '<Mid>0099999999</Mid>'));
$r = $lookup('R1');
check('an answer for another merchant is refused', [$r['ok'], str_contains($r['error'], 'another merchant')], [false, true]);
$fake['next'] = fn(string $body): array => $xmlAnswer($captured('R1', '<Mid>0022000230</Mid>'));
check('the right merchant is fine', $lookup('R1')['paid'], true);

// ---- the lookup reads every transaction of the order id, and only of it (audit of 2026-12)
$tx2 = static fn(string $ref, string $type, string $status, string $txid, string $amount = '124.00', string $currency = '<Currency>EUR</Currency>'): string => '<TransactionDetails><OrderId>' . $ref . '</OrderId><OrderAmount>' . $amount . '</OrderAmount>' . $currency . '<Status>' . $status . '</Status><TxId>' . $txid . '</TxId><TxType>' . $type . '</TxType></TransactionDetails>';
$fake['next'] = fn(string $body): array => $xmlAnswer($captured('OTHER1'));
$r = $lookup('R1');
check('a signed CAPTURED for another order id pays nothing', [$r['ok'], $r['paid'], str_contains($r['error'], 'another order')], [false, false, true]);
$fake['next'] = fn(string $body): array => $xmlAnswer('<StatusResponse>' . $tx2('R1', 'PAYMENT', 'CAPTURED', '1') . $tx2('OTHER1', 'PAYMENT', 'CAPTURED', '2') . '</StatusResponse>');
check('nor when another order is among the transactions', $lookup('R1')['ok'], false);
$fake['next'] = fn(string $body): array => $xmlAnswer('<StatusResponse>' . $tx2('R1', 'PAYMENT', 'CAPTURED', '1', '124.00', '') . '</StatusResponse>');
check('a CAPTURED without its currency is not believed', [$lookup('R1')['ok'], $lookup('R1')['paid']], [false, false]);
$fake['next'] = fn(string $body): array => $xmlAnswer('<StatusResponse>' . $tx2('R1', 'PAYMENT', 'CAPTURED', '1') . $tx2('R1', 'REFUND', 'CAPTURED', '2', '124.00') . '</StatusResponse>');
$r = $lookup('R1');
check('paid, then given back: not believed paid, the shop is told to look', [$r['ok'], $r['paid'], str_contains($r['error'], 'given back')], [false, false, true]);
$fake['next'] = fn(string $body): array => $xmlAnswer('<StatusResponse>' . $tx2('R1', 'PAYMENT', 'AUTHORIZED', '1') . $tx2('R1', 'CAPTURE', 'CAPTURED', '2') . '</StatusResponse>');
$r = $lookup('R1');
check('authorised, then captured: paid, by the capture', [$r['ok'], $r['paid'], $r['transaction_id'], $r['note']], [true, true, '2', '']);
$fake['next'] = fn(string $body): array => $xmlAnswer('<StatusResponse>' . $tx2('R1', 'PAYMENT', 'CAPTURED', '1') . $tx2('R1', 'PAYMENT', 'CAPTURED', '2') . '</StatusResponse>');
$r = $lookup('R1');
check('two payments for one order id: paid, with a note to look', [$r['ok'], $r['paid'], str_contains($r['note'], '2 payments')], [true, true, true]);
$fake['next'] = fn(string $body): array => $xmlAnswer('<StatusResponse>' . $tx2('R1', 'PAYMENT', 'REFUSED', '1') . $tx2('R1', 'PAYMENT', 'ERROR', '2') . '</StatusResponse>');
$r = $lookup('R1');
check('every attempt refused: failed', [$r['ok'], $r['paid'], $r['failed']], [true, false, true]);
$raw = '<VPOS xmlns="http://www.modirum.com/schemas/vposxmlapi41"><Message messageId="M2"><StatusResponse/></Message><Digest>' . Cardlink::digest('<Message messageId="M2"><StatusResponse/></Message>', 'k') . '</Digest></VPOS>';
check('a digest over the Message as it came is accepted too', Cardlink::signedAnswer($raw, 'k'), true);
$doc = new DOMDocument(); $doc->loadXML('<VPOS xmlns="http://www.modirum.com/schemas/vposxmlapi41"><Message messageId="M3"><StatusResponse/></Message></VPOS>');
$c14n = $doc->getElementsByTagName('Message')->item(0)->C14N();
check('and over its canonical form', Cardlink::signedAnswer('<VPOS xmlns="http://www.modirum.com/schemas/vposxmlapi41"><Message messageId="M3"><StatusResponse/></Message><Digest>' . Cardlink::digest($c14n, 'k') . '</Digest></VPOS>', 'k'), true);
check('no digest is null, another secret false', [Cardlink::signedAnswer('<VPOS><Message/></VPOS>', 'k'), Cardlink::signedAnswer($raw, 'other')], [null, false]);
check('"no such order" in the words acquirers use', [Cardlink::notFound('Order not found'), Cardlink::notFound('No such order'), Cardlink::notFound('Η παραγγελία δεν βρέθηκε'), Cardlink::notFound('Invalid digest'), Cardlink::notFound('System error')], [true, true, true, false, false]);

// ---- refunds
$paid = $payments->paidFor($order['id']);
$sent = '';
$fake['next'] = function (string $body) use (&$sent, $xmlAnswer): array {
    $sent = $body;
    return $xmlAnswer('<RefundResponse><OrderId>' . (preg_match('#<OrderId>([^<]+)#', $body, $o) ? $o[1] : '') . '</OrderId><OrderAmount>20.00</OrderAmount><Status>CAPTURED</Status><TxId>91000124</TxId></RefundResponse>');
};
$refund = $cardlink->refund($cs, $paid, 2000);
check('a part refunded with a RefundRequest', [$refund, str_contains($sent, '<RefundRequest><Authentication><Mid>0022000230</Mid></Authentication><OrderInfo><OrderId>' . $paid['reference'] . '</OrderId><OrderAmount>20.00</OrderAmount><Currency>EUR</Currency></OrderInfo></RefundRequest>')], [['ok' => true, 'error' => '', 'transaction_id' => '91000124', 'unknown' => false], true]);
preg_match('#<Message ([^>]*)>(.*)</Message><Digest>([^<]+)</Digest>#s', $sent, $m);
check('the message\'s digest: over the Message element with its namespaces, then the secret', $m[3], base64_encode(hash('sha256', '<Message xmlns="http://www.modirum.com/schemas/vposxmlapi41" xmlns:ns2="http://www.w3.org/2000/09/xmldsig#" ' . $m[1] . '>' . $m[2] . '</Message>' . 'Cardlink1', true)));
$kinds = [];
$fake['next'] = function (string $body) use (&$kinds, $xmlAnswer): array {
    preg_match('#<(\w+Request)>#', $body, $k);
    $kinds[] = $k[1];
    return $k[1] === 'RefundRequest'
        ? $xmlAnswer('<RefundResponse><Status>ERROR</Status><Description>Transaction not settled</Description></RefundResponse>')
        : $xmlAnswer('<CancelResponse><Status>CANCELED</Status><TxId>91000125</TxId></CancelResponse>');
};
check('on the day of the payment, all of it: a void when a refund is not yet possible', [$cardlink->refund($cs, $paid, 12400)['ok'], $kinds], [true, ['RefundRequest', 'CancelRequest']]);
// A void that went through is answered AUTHORIZED (Cardlink's CancelResponse sample).
$refusedThen = static fn(string $status): Closure => fn(string $body): array => str_contains($body, '<RefundRequest>')
    ? $xmlAnswer('<RefundResponse><Status>ERROR</Status><Description>Transaction not settled</Description></RefundResponse>')
    : $xmlAnswer('<CancelResponse><OrderId>' . $paid['reference'] . '</OrderId><OrderAmount>124.0</OrderAmount><Currency>EUR</Currency><PaymentTotal>124.0</PaymentTotal><Status>' . $status . '</Status><TxId>92639550455331</TxId><PaymentRef>102963</PaymentRef><Description>' . $status . ' response code</Description></CancelResponse>');
$usual = $fake['next'];
$fake['next'] = $refusedThen('AUTHORIZED');
$void = $cardlink->refund($cs, $paid, 12400);
check('a void answered AUTHORIZED went through', [$void['ok'], $void['transaction_id'], $void['unknown']], [true, '92639550455331', false]);
$fake['next'] = $refusedThen('REFUSED');
check('a void answered REFUSED did not', $cardlink->refund($cs, $paid, 12400)['ok'], false);
$fake['next'] = $usual;
$kinds = [];
$part = $cardlink->refund($cs, $paid, 1000);
check('a part on that day is not voided: the refusal is said', [$part['ok'], $kinds, str_contains($part['error'], 'not settled')], [false, ['RefundRequest'], true]);

// ---- a refund is believed only from a signed answer for this order id; a lost one is not followed by a void (audit of 2026-12)
$kinds = [];
$fake['next'] = function (string $body) use (&$kinds, $xmlAnswer, $paid): array {
    preg_match('#<(\w+Request)>#', $body, $k);
    $kinds[] = $k[1];
    return $xmlAnswer('<RefundResponse><OrderId>' . $paid['reference'] . '</OrderId><Status>CAPTURED</Status><TxId>91000126</TxId></RefundResponse>', Cardlink::digest('forged', 'guess'));
};
$r = $cardlink->refund($cs, $paid, 1000);
check('a refund answer with a wrong digest is not a refund: its outcome is unknown', [$r['ok'], $r['unknown'], $kinds], [false, true, ['RefundRequest']]);
$fake['next'] = fn(string $body): array => $xmlAnswer('<RefundResponse><OrderId>' . $paid['reference'] . '</OrderId><Status>CAPTURED</Status></RefundResponse>', '');
check('nor one with no digest', [$cardlink->refund($cs, $paid, 1000)['ok'], $cardlink->refund($cs, $paid, 1000)['unknown']], [false, true]);
$fake['next'] = fn(string $body): array => $xmlAnswer('<RefundResponse><OrderId>SOMEOTHER</OrderId><Status>CAPTURED</Status></RefundResponse>');
check('nor a signed one about another order', [$cardlink->refund($cs, $paid, 1000)['ok'], $cardlink->refund($cs, $paid, 1000)['unknown']], [false, true]);
$kinds = [];
$fake['next'] = function (string $body) use (&$kinds): array {
    preg_match('#<(\w+Request)>#', $body, $k);
    $kinds[] = $k[1];
    return ['status' => 0, 'body' => '', 'error' => 'Operation timed out'];
};
$r = $cardlink->refund($cs, $paid, 12400);
check('all of it on the day, and the refund times out: no void after it, the outcome is unknown', [$r['ok'], $r['unknown'], $kinds, str_contains($r['error'], 'back office')], [false, true, ['RefundRequest'], true]);

// ---- two attempts of one order both paid: said on the order (audit of 2026-12)
$twice = $checkout->place($form, $cart, null, 'el');
parse_str((string)parse_url($twice['redirect'], PHP_URL_QUERY), $goA);
$again2 = $checkout->payAgain($orders->get($twice['order']['id']));
parse_str((string)parse_url($again2['redirect'], PHP_URL_QUERY), $goB);
$payA = $cardlink->answer($sign(array_replace($answer($goA['ref'], 'CAPTURED'), ['txId' => '7001'])), $cs);
$payB = $cardlink->answer($sign(array_replace($answer($goB['ref'], 'CAPTURED'), ['txId' => '7002'])), $cs);
$first = $checkout->confirm('cardlink', $payA, 'cardlink');
$second2 = $checkout->confirm('cardlink', $payB, 'cardlink');
$said = json_encode($orders->events($twice['order']['id']), JSON_UNESCAPED_UNICODE);
check('the second paid attempt: the order stays paid once, and is marked paid twice', [$first['outcome'], $second2['outcome'], $orders->get($twice['order']['id'])['status'], str_contains($said, 'paid 2 times'), str_contains($said, '7001')], ['paid', 'already', 'paid', true, true]);
$payA2 = $cardlink->answer($sign(array_replace($answer($goA['ref'], 'CAPTURED'), ['txId' => '7003'])), $cs);
$checkout->confirm('cardlink', $payA2, 'cardlink');
check('another transaction for an attempt already paid is said too', str_contains(json_encode($orders->events($twice['order']['id'])), 'another successful transaction (7003)'), true);

// ---- Phase 2 of the review (audit of 2026-12): field limits, AUTHORIZED on hold, how it was paid, Check connection
$long = ['billing' => ['address' => str_repeat('Ερμού ', 9) . '1', 'city' => str_repeat('Α', 51)] + $form['billing'], 'email' => str_repeat('m', 60) . '@example.com'] + $form;
$refused = $checkout->place($long, $cart, null, 'el');
check('paying with Cardlink: an address, city or email longer than the bank takes is asked to be shorter', [$refused['ok'], $refused['errors']], [false, ['email_long', 'billing_address_long', 'billing_city_long']]);
$elsewhere = ['ship_elsewhere' => '1', 'shipping' => ['address' => str_repeat('x', 51)] + $form['billing']] + $form;
check('the shipping address too, when it goes elsewhere', $checkout->place($elsewhere, $cart, null, 'el')['errors'], ['shipping_address_long']);
$other = $checkout->place(['payment' => 'bank_transfer'] + $long, $cart, null, 'el');
check('another way to pay takes them as they are', array_values(array_filter($other['errors'], fn($e) => str_ends_with($e, '_long'))), []);
check('50 letters (Greek ones too) are fine', ShopCheckout::tooLong(Cardlink::LIMITS, 'a@b.gr', ['address' => str_repeat('Ω', 50), 'city' => str_repeat('Ω', 50)], null), []);

$held = $checkout->place($form, $cart, null, 'el');
parse_str((string)parse_url($held['redirect'], PHP_URL_QUERY), $goH);
$heldPending = $cardlink->pending($goH['ref'], $cs);
$heldForm = $cardlink->form($heldPending['order'], $heldPending['payment'], $cs, 3);
check('the installments chosen are kept with the attempt', $payments->byReference('cardlink', $goH['ref'])['installments'], 3);
$auth = $cardlink->answer($sign(array_replace($answer($goH['ref'], 'AUTHORIZED'), ['payMethod' => 'mastercard', 'txId' => '8001'])), $cs);
$r = $checkout->confirm('cardlink', $auth, 'cardlink');
$heldOrder = $orders->get($held['order']['id']);
check('AUTHORIZED: the order is on hold, its stock taken, the payment authorised', [$r['outcome'], $heldOrder['status'], $heldOrder['stock_held'], $payments->byReference('cardlink', $goH['ref'])['status']], ['authorized', 'on_hold', ShopCheckout::TAKEN, 'authorized']);
check('with a note to capture it', str_contains(json_encode($orders->events($held['order']['id'])), 'capture it in the bank'), true);
$late($held['order']['id']);
$checkout->expire();
check('an order on hold is not let go when its time runs out', $orders->get($held['order']['id'])['status'], 'on_hold');
$checkout->changeStatus((int)$held['order']['id'], 'paid', 'admin');
check('marked paid once captured: the payment is paid too, and can be refunded', [$orders->get($held['order']['id'])['status'], $payments->byReference('cardlink', $goH['ref'])['status'], $payments->paidFor($held['order']['id'])['transaction_id']], ['paid', 'paid', '8001']);
check('the order keeps how it was paid and in how many installments', [$orders->get($held['order']['id'])['pay_method'], $orders->get($held['order']['id'])['installments']], ['Mastercard', 3]);

$iris = $checkout->place($form, $cart, null, 'el');
parse_str((string)parse_url($iris['redirect'], PHP_URL_QUERY), $goI);
$cardlink->form($cardlink->pending($goI['ref'], $cs)['order'], $cardlink->pending($goI['ref'], $cs)['payment'], $cs, 0);
$checkout->confirm('cardlink', $cardlink->answer($sign(array_replace($answer($goI['ref'], 'CAPTURED'), ['payMethod' => 'IRIS'])), $cs), 'cardlink');
check('paid with IRIS: the order says so, without installments', [$orders->get($iris['order']['id'])['status'], $orders->get($iris['order']['id'])['pay_method'], $orders->get($iris['order']['id'])['installments']], ['paid', 'IRIS', 0]);
check('the bank\'s names for how it was paid', [ShopCheckout::payMethod('visa'), ShopCheckout::payMethod('IRIS'), ShopCheckout::payMethod('amex'), ShopCheckout::payMethod(''), ShopCheckout::payMethod('<b>x</b>')], ['Visa', 'IRIS', 'American Express', '', 'Bxb']);

$lateAuth = $checkout->place($form, $cart, null, 'el');
parse_str((string)parse_url($lateAuth['redirect'], PHP_URL_QUERY), $goL);
$late($lateAuth['order']['id']);
$fake['next'] = fn(string $body): array => $xmlAnswer('<StatusResponse>' . $tx2($goL['ref'], 'PAYMENT', 'AUTHORIZED', '8101') . '</StatusResponse>');
$checkout->expire();
check('no answer came, and the bank says authorised: on hold, not let go', [$orders->get($lateAuth['order']['id'])['status'], $payments->byReference('cardlink', $goL['ref'])['status']], ['on_hold', 'authorized']);
$checkout->changeStatus((int)$lateAuth['order']['id'], 'cancelled', 'system', 'Test over.');

// ---- the time to pay runs out while the bank is still at it (IRIS: up to 30 minutes in the customer's bank app)
$askAgain = static function () use ($pdo): void { $pdo->exec("DELETE FROM shop_gateway_events WHERE kind = 'lookup'"); };
$bankSays = static fn(string $ref, string $status): Closure => fn(string $body): array => $xmlAnswer('<StatusResponse>' . $tx2($ref, 'PAYMENT', $status, '8201') . '</StatusResponse>');
foreach (['INPAYMENT', 'PREPROCESS', 'PROCESSING'] as $status) {
    $slow = $checkout->place($form, $cart, null, 'el');
    parse_str((string)parse_url($slow['redirect'], PHP_URL_QUERY), $goS);
    $late($slow['order']['id']);
    $fake['next'] = $bankSays($goS['ref'], $status);
    $checkout->expire();
    check($status . ': the order is not let go', [$orders->get($slow['order']['id'])['status'], $payments->byReference('cardlink', $goS['ref'])['status']], ['pending_payment', 'started']);
    if ($status !== 'PROCESSING') {
        $checkout->changeStatus((int)$slow['order']['id'], 'cancelled', 'system', 'Test over.');
    }
}
$r = $checkout->confirm('cardlink', $cardlink->answer($sign(array_replace($answer($goS['ref'], 'CAPTURED'), ['payMethod' => 'IRIS'])), $cs), 'cardlink');
check('then paid with IRIS: the order is paid', [$r['outcome'], $orders->get($slow['order']['id'])['status']], ['paid', 'paid']);
check('an IRIS payment is known as one Cardlink cannot refund, a card is not', [ShopPayments::cardlinkIris($payments->byReference('cardlink', $goS['ref'])), ShopPayments::cardlinkIris($paid)], [true, false]);

$slow = $checkout->place($form, $cart, null, 'el');
parse_str((string)parse_url($slow['redirect'], PHP_URL_QUERY), $goS);
$late($slow['order']['id']);
$fake['next'] = $bankSays($goS['ref'], 'TIMEDOUT');
$checkout->expire();
check('its time ran out at the bank: let go', [$orders->get($slow['order']['id'])['status'], $payments->byReference('cardlink', $goS['ref'])['status']], ['cancelled', 'failed']);

$slow = $checkout->place($form, $cart, null, 'el');
parse_str((string)parse_url($slow['redirect'], PHP_URL_QUERY), $goS);
$late($slow['order']['id']);
$pdo->exec('UPDATE shop_payments SET created_at = ' . (time() - 3700) . ' WHERE order_id = ' . (int)$slow['order']['id']);
$askAgain();
$fake['next'] = $bankSays($goS['ref'], 'INPAYMENT');
$checkout->expire();
check('no final word an hour after it began: let go, with a note to check the bank', [$orders->get($slow['order']['id'])['status'], str_contains(json_encode($orders->events($slow['order']['id'])), 'no final word')], ['cancelled', true]);

$fake['next'] = fn(string $body): array => $xmlAnswer('<ErrorMessage><ErrorCode>9</ErrorCode><Description>System is under maintenance</Description></ErrorMessage>');
$maint = $cardlink->check($cs);
check('Check connection: maintenance is not a pass, and says what the bank said', [$maint['ok'], str_contains($maint['message'], 'maintenance')], [false, true]);
$fake['next'] = fn(string $body): array => $xmlAnswer('<StatusResponse></StatusResponse>');
check('nor an answer with nothing in it', $cardlink->check($cs)['ok'], false);
$fake['next'] = fn(string $body): array => $xmlAnswer('<ErrorMessage><ErrorCode>1</ErrorCode><Description>Order not found</Description></ErrorMessage>', Cardlink::digest('x', 'other'));
check('nor "no such order" signed with another secret', $cardlink->check($cs)['ok'], false);

// ---- reading answers, Check connection
check('an answer read: the response\'s fields, TransactionDetails on its own', Cardlink::parse('<VPOS xmlns="http://www.modirum.com/schemas/vposxmlapi41"><Message><StatusResponse><TransactionDetails><Status>CAPTURED</Status></TransactionDetails><TransactionDetails><Status>REFUNDED</Status></TransactionDetails></StatusResponse></Message></VPOS>'), ['Transactions' => [['Status' => 'CAPTURED'], ['Status' => 'REFUNDED']], 'TransactionDetails' => ['Status' => 'CAPTURED']]);
check('not XML', Cardlink::parse('<html>'), null);
$fake['next'] = fn(string $body): array => $xmlAnswer('<ErrorMessage><ErrorCode>1</ErrorCode><Description>Order not found</Description></ErrorMessage>');
check('Check connection: the right keys get "no such order"', $cardlink->check($cs)['ok'], true);
$fake['next'] = fn(string $body): array => $xmlAnswer('<ErrorMessage><ErrorCode>3</ErrorCode><Description>Invalid digest</Description></ErrorMessage>');
$wrong = $cardlink->check($cs);
check('a wrong secret is said so, without the secret', [$wrong['ok'], str_contains($wrong['message'], 'did not accept'), str_contains($wrong['message'], 'Cardlink1')], [false, true, false]);
$fake['next'] = null;
check('the bank not reachable', $cardlink->check($cs)['ok'], false);

echo $fail === 0 ? "ALL PASSED\n" : "$fail FAILED\n";
exit($fail === 0 ? 0 : 1);
