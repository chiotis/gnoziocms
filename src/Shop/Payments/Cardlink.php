<?php

declare(strict_types=1);

namespace GnozioCMS\Shop\Payments;

use GnozioCMS\Shop\ShopHttp;
use GnozioCMS\Shop\ShopMoney;
use GnozioCMS\Shop\ShopOrders;
use GnozioCMS\Shop\ShopPayments;
use GnozioCMS\Shop\ShopSecrets;

/**
 * Cardlink's redirect checkout (docs/plans/shop-plan.md, section 5), for the three acquirers that use it: Cardlink itself, Nexi (Alpha
 * Bank) and Worldline (formerly Eurobank's acquiring). Behaves as Cardlink's own WooCommerce plugin does, so a merchant's account
 * moves over as it is: the same Merchant ID and shared secret.
 *
 * Paying: placing the order sends the customer to /_shop/pay/cardlink/go, a page of this site that (after asking for the
 * installments, where the amount allows them) posts a signed form to the acquirer's /vpos/shophandlermpi. The fields go in the
 * spec's fixed order, and the digest is base64(sha256(the values one after another, then the shared secret)). The acquirer posts
 * the result back to /_shop/pay/cardlink/confirm or /cancel, signed the same way over the fields in the order they came; nothing
 * is believed before that digest is checked, and the amount must be the order's.
 *
 * Where the acquirer has turned on "background confirmation" for the merchant, its server posts a copy of the answer to the same
 * address within two minutes; it is read like the first one, and a second copy changes nothing. A payment whose answer never came
 * is asked about with the XML API's StatusRequest (/vpos/xmlpayvpos) before the order is let go (ChecksPayments). Refunds use the same API: RefundRequest, or on the day of the
 * payment a CancelRequest (a void) when a refund is not yet possible. An XML answer is believed as far as it can be: a status
 * only with its Digest checked and, when it names one, the site's Merchant ID; the bank's own "no such order" lets an order go;
 * anything else (an error, an empty answer, a wrong digest) is "could not ask", and the order waits to be asked again.
 *
 * Test mode uses the acquirer's -test host. A test may point all of it at a fake on this machine (the `base` secret, which no
 * screen can set).
 */
final class Cardlink implements PaymentProvider, ChecksPayments
{
    public const ID = 'cardlink';
    public const ACQUIRERS = [
        'cardlink' => ['label' => 'Cardlink', 'live' => 'ecommerce.cardlink.gr', 'test' => 'ecommerce-test.cardlink.gr'],
        'nexi' => ['label' => 'Nexi (Alpha Bank)', 'live' => 'www.alphaecommerce.gr', 'test' => 'alphaecommerce-test.cardlink.gr'],
        'worldline' => ['label' => 'Worldline (Eurobank)', 'live' => 'vpos.eurocommerce.gr', 'test' => 'eurocommerce-test.cardlink.gr'],
    ];
    public const PAID = ['CAPTURED'];
    public const FAILED = ['CANCELED', 'REFUSED', 'REFUSEDRISK', 'ERROR'];
    /**
     * How long after it began a payment the bank says is still going on keeps its order: IRIS gives the customer 30 minutes in
     * their bank's app, and the bank then asks once more by itself.
     */
    public const IN_PROGRESS_FOR = 3600;
    /** Fields of an answer that its digest does not cover (the loyalty "bonus" ones have their own). */
    private const NOT_SIGNED = ['_charset_', 'digest', 'submitButton', 'xlsbonusadjamt', 'xlsbonustxid', 'xlsbonusstatus', 'xlsbonusdetails', 'xlsbonusdigest'];
    /**
     * The longest address, city and email the acquirers take (Cardlink's spec: billAddress, billCity, shipAddress, shipCity 50,
     * payerEmail 64). The checkout asks for shorter ones when the customer pays with Cardlink, so nothing is cut off.
     */
    public const LIMITS = ['address' => 50, 'city' => 50, 'email' => 64];
    /** Every status an answer can have (REFUSEDRISK: refused for its risk score). */
    public const STATUSES = ['AUTHORIZED', 'CAPTURED', 'CANCELED', 'REFUSED', 'REFUSEDRISK', 'ERROR'];
    /** The fields of an answer, in the order of Cardlink's spec (Redirect integration, transaction response). */
    private const ANSWER_FIELDS = ['version', 'mid', 'orderid', 'status', 'orderAmount', 'currency', 'paymentTotal', 'message', 'riskScore', 'payMethod', 'txId', 'sequence', 'seqTxId', 'paymentRef', 'extData'];
    /** Their longest values (the spec's, rounded up where it gives none). */
    private const ANSWER_LIMITS = ['version' => 2, 'mid' => 30, 'orderid' => 50, 'status' => 16, 'orderAmount' => 15, 'currency' => 3, 'paymentTotal' => 15, 'message' => 512, 'riskScore' => 16, 'payMethod' => 20, 'txId' => 32, 'sequence' => 16, 'seqTxId' => 32, 'paymentRef' => 64, 'extData' => 1024];
    private const XMLNS = 'http://www.modirum.com/schemas/vposxmlapi41';
    private const XMLNS_SIG = 'http://www.w3.org/2000/09/xmldsig#';

    /** @param (\Closure(string, string, string[], ?string, int): array{status: int, body: string, error: string})|null $transport */
    public function __construct(
        private ShopSecrets $secrets,
        private ShopPayments $payments,
        private ShopOrders $orders,
        private string $siteUrl,
        private ?\Closure $transport = null
    ) {
    }

    public function id(): string
    {
        return self::ID;
    }

    public function offered(array $settings, string $zoneId): bool
    {
        return !empty($settings['enabled']) && $this->configured($settings);
    }

    public function fee(array $settings): int
    {
        return 0;
    }

    public function instructions(array $settings): array
    {
        return [];
    }

    public function configured(array $settings): bool
    {
        return (string)($settings['merchant_id'] ?? '') !== '' && $this->secret() !== '';
    }

    /**
     * A new payment for the order (each attempt has its own order id at Cardlink, which refuses one it has seen), and the
     * customer is sent to this site's page that posts the form.
     */
    public function start(array $order, array $settings): array
    {
        if (!$this->configured($settings)) {
            return ['status' => 'pending_payment', 'redirect' => '', 'error' => 'Cardlink is not set up (Merchant ID and shared secret).'];
        }
        $reference = self::reference((string)$order['number']);
        $this->payments->start((int)$order['id'], self::ID, $reference, (int)$order['total_cents']);
        return ['status' => 'pending_payment', 'redirect' => '/_shop/pay/cardlink/go?' . http_build_query(['ref' => $reference, 'k' => $this->sign($reference)]), 'error' => ''];
    }

    /** Cardlink's order id for one attempt: the order number's letters and digits, then a mark of the moment. */
    public static function reference(string $number): string
    {
        $base = substr((string)preg_replace('/[^A-Za-z0-9]/', '', $number), 0, 30);
        return $base . 'T' . strtoupper(base_convert((string)time(), 10, 36)) . strtoupper(bin2hex(random_bytes(2)));
    }

    /** Whether the go page's address was made by this site for that payment. */
    public function signed(string $reference, string $key): bool
    {
        return $this->secret() !== '' && hash_equals($this->sign($reference), $key);
    }

    /**
     * What the go page needs for a payment still waiting: the order, the most installments its amount allows. Null when the
     * payment is not one this site started, or no longer waits.
     *
     * @return array{payment: array<string, mixed>, order: array<string, mixed>, max_installments: int}|null
     */
    public function pending(string $reference, array $settings): ?array
    {
        $payment = $this->payments->byReference(self::ID, $reference);
        $order = $payment !== null ? $this->orders->get((int)$payment['order_id']) : null;
        if ($payment === null || $order === null || $payment['status'] !== ShopPayments::STARTED || $order['status'] !== 'pending_payment') {
            return null;
        }
        $table = is_array($settings['installments'] ?? null) ? $settings['installments'] : [];
        return ['payment' => $payment, 'order' => $order, 'max_installments' => VivaWallet::maxInstallments($table, (int)$payment['amount_cents'])];
    }

    /**
     * The form posted to the acquirer, its fields in the spec's order with the digest last.
     *
     * @param array<string, mixed> $order
     * @param array<string, mixed> $payment
     * @return array{action: string, fields: array<string, string>}
     */
    public function form(array $order, array $payment, array $settings, int $installments = 0): array
    {
        $billing = is_array($order['billing'] ?? null) ? $order['billing'] : [];
        $shipping = is_array($order['shipping'] ?? null) && ($order['shipping']['address'] ?? '') !== '' ? $order['shipping'] : $billing;
        $text = static fn(mixed $value, int $max): string => mb_substr(trim(preg_replace('/\s+/u', ' ', is_scalar($value) ? (string)$value : '') ?? ''), 0, $max);
        $fields = [
            'version' => '2',
            'mid' => (string)$settings['merchant_id'],
            'lang' => (string)$order['lang'] === 'el' ? 'el' : 'en',
            'orderid' => (string)$payment['reference'],
            'orderDesc' => $text('Order ' . $order['number'], 128),
            'orderAmount' => ShopMoney::plain((int)$payment['amount_cents']),
            'currency' => 'EUR',
            'payerEmail' => $text($order['email'] ?? '', self::LIMITS['email']),
            'payerPhone' => (string)preg_replace('/[^0-9+]/', '', (string)($billing['phone'] ?? '')),
            'billCountry' => $text($billing['country'] ?? '', 2),
            'billZip' => $text($billing['postcode'] ?? '', 16),
            'billCity' => $text($billing['city'] ?? '', self::LIMITS['city']),
            'billAddress' => $text($billing['address'] ?? '', self::LIMITS['address']),
            'shipCountry' => $text($shipping['country'] ?? '', 2),
            'shipZip' => $text($shipping['postcode'] ?? '', 16),
            'shipCity' => $text($shipping['city'] ?? '', self::LIMITS['city']),
            'shipAddress' => $text($shipping['address'] ?? '', self::LIMITS['address']),
            'trType' => '1',
        ];
        $this->payments->setInstallments((int)$payment['id'], $installments > 1 ? $installments : 0);
        if ($installments > 1) {
            $fields['extInstallmentoffset'] = '0';
            $fields['extInstallmentperiod'] = (string)$installments;
        }
        $fields['confirmUrl'] = rtrim($this->siteUrl, '/') . '/_shop/pay/cardlink/confirm';
        $fields['cancelUrl'] = rtrim($this->siteUrl, '/') . '/_shop/pay/cardlink/cancel';
        $fields = array_filter($fields, static fn(string $v): bool => $v !== '');
        $fields['digest'] = self::digest(implode('', $fields), $this->secret());
        return ['action' => $this->host($settings) . '/vpos/shophandlermpi', 'fields' => $fields];
    }

    public static function digest(string $values, string $secret): string
    {
        return base64_encode(hash('sha256', $values . $secret, true));
    }

    /**
     * The result the acquirer posted back, once its form and its digest are checked: in the shape ShopCheckout::confirm() takes.
     *
     * The digest covers only values, not names, so names and order are checked too (audit of 2026-12): only the response fields of
     * Cardlink's spec, each at most once and in the spec's order, with version 2, the merchant, the order id, a status the spec
     * knows, the amount and EUR present (and paymentTotal for a payment that went through). Anything else is refused before the
     * digest is looked at, so no other signed text of this site (the form sent to the bank above all, whose values the customer
     * partly writes) can be passed off as an answer.
     *
     * @param array<string, mixed> $post the fields in the order they came
     * @return array<string, mixed>
     */
    public function answer(array $post, array $settings): array
    {
        $field = static fn(string $name): string => is_string($post[$name] ?? null) ? $post[$name] : '';
        $reference = $field('orderid');
        $status = strtoupper($field('status'));
        $tx = [
            'ok' => false,
            'error' => '',
            'transaction_id' => $field('txId'),
            'reference' => $reference,
            'paid' => in_array($status, self::PAID, true),
            'failed' => in_array($status, self::FAILED, true),
            'amount_cents' => ShopMoney::cents($field('orderAmount')) ?? -1,
            'currency' => $field('currency'),
            'merchant_trns' => null,
            'status' => $status,
            'installments' => 0,
            'payment_ref' => $field('paymentRef'),
            'pay_method' => mb_substr($field('payMethod'), 0, 20),
            'message' => mb_substr($field('message'), 0, 200),
        ];
        $problem = self::answerProblem($post);
        if ($problem !== '') {
            return ['error' => $problem] + $tx;
        }
        $values = '';
        foreach ($post as $key => $value) {
            if (!in_array((string)$key, self::NOT_SIGNED, true)) {
                $values .= (string)$value;
            }
        }
        $secret = $this->secret();
        if ($secret === '' || !hash_equals(self::digest($values, $secret), $field('digest'))) {
            return ['error' => 'The answer\'s digest is not right.'] + $tx;
        }
        if ($field('mid') !== (string)($settings['merchant_id'] ?? '')) {
            return ['error' => 'The answer is for another merchant.'] + $tx;
        }
        if ($field('xlsbonusdigest') !== '') {
            $bonus = $field('xlsbonusadjamt') . $field('xlsbonustxid') . $field('xlsbonusstatus') . $field('xlsbonusdetails');
            if (!hash_equals(self::digest($bonus, $secret), $field('xlsbonusdigest'))) {
                return ['error' => 'The answer\'s bonus digest is not right.'] + $tx;
            }
        }
        if ($tx['transaction_id'] === '') {
            $tx['transaction_id'] = $tx['payment_ref'];
        }
        return ['ok' => true] + $tx;
    }

    /** What is wrong with the form of an answer posted back ('' when nothing): see answer(). @param array<string, mixed> $post */
    public static function answerProblem(array $post): string
    {
        $last = -1;
        foreach ($post as $key => $value) {
            $key = (string)$key;
            if (!is_string($value)) {
                return 'The answer\'s field "' . mb_substr($key, 0, 40) . '" is not text.';
            }
            if (in_array($key, self::NOT_SIGNED, true)) {
                continue;
            }
            $at = array_search($key, self::ANSWER_FIELDS, true);
            if ($at === false) {
                return 'The answer has a field the bank does not send ("' . mb_substr($key, 0, 40) . '").';
            }
            if ($at <= $last) {
                return 'The answer\'s fields are not in the bank\'s order ("' . $key . '").';
            }
            $last = $at;
            if (strlen($value) > (self::ANSWER_LIMITS[$key] ?? 1024)) {
                return 'The answer\'s field "' . $key . '" is too long.';
            }
        }
        foreach (['version', 'mid', 'orderid', 'status', 'orderAmount', 'currency', 'digest'] as $required) {
            if (!is_string($post[$required] ?? null) || $post[$required] === '') {
                return 'The answer has no ' . $required . '.';
            }
        }
        $status = strtoupper($post['status']);
        if ($post['version'] !== '2') {
            return 'The answer is not of version 2.';
        }
        if (preg_match('/^[A-Za-z0-9]{1,50}$/', $post['orderid']) !== 1) {
            return 'The answer\'s order id is not one this site makes.';
        }
        if (!in_array($status, self::STATUSES, true)) {
            return 'The answer\'s status is not one the bank sends.';
        }
        if (!in_array(strtoupper($post['currency']), ['EUR', '978'], true)) {
            return 'The answer is not in euros.';
        }
        if (in_array($status, ['CAPTURED', 'AUTHORIZED'], true) && (!is_string($post['paymentTotal'] ?? null) || $post['paymentTotal'] === '')) {
            return 'The answer of a payment has no paymentTotal.';
        }
        return '';
    }

    /**
     * Asks the acquirer about a payment no answer came for (XML StatusRequest).
     *
     * Asked by order id, the bank lists every transaction of it (the payment, then any capture, refund or void). Only the ones for
     * this order id are read (audit of 2026-12: a signed answer about another order pays nothing); a payment is believed paid
     * when one of them is a CAPTURED payment or capture in euros, with the amount checked by ShopCheckout::confirm(). Money given
     * back since, or two payments in it, are said, not believed. in_progress: the bank has no final word yet (the customer is on
     * its page, in 3-D Secure or in their bank's app for IRIS), so the order is not to be let go.
     *
     * @return array<string, mixed>
     */
    public function lookup(array $payment, array $settings): array
    {
        $reference = (string)$payment['reference'];
        $none = ['ok' => false, 'error' => '', 'transaction_id' => '', 'reference' => $reference, 'paid' => false, 'failed' => false, 'amount_cents' => -1, 'currency' => '', 'merchant_trns' => null, 'status' => '', 'installments' => 0, 'pay_method' => '', 'note' => ''];
        $answer = $this->xml($settings, 'StatusRequest', '<TransactionInfo><OrderId>' . self::esc($reference) . '</OrderId></TransactionInfo>');
        if ($answer['error'] !== '') {
            return ['error' => $answer['error']] + $none;
        }
        // Whatever is not believed is "could not ask" (ok false): the checkout keeps the order and asks again, and after six hours
        // lets it go with a note to look in the bank's back office. Only the bank's own "no such order" lets an order go at once.
        if ($answer['signed'] === false) {
            return ['error' => 'Cardlink\'s answer is not signed with this site\'s shared secret.'] + $none;
        }
        $mid = (string)($answer['data']['Mid'] ?? '');
        $all = is_array($answer['data']['Transactions'] ?? null) ? $answer['data']['Transactions'] : [];
        if ($all === [] && (isset($answer['data']['Status']) || isset($answer['data']['TxStatus']))) {
            $all = [$answer['data']];
        }
        foreach ($all as $details) {
            $mid = $mid !== '' ? $mid : (string)($details['Mid'] ?? $details['MerchantId'] ?? '');
            $other = (string)($details['Mid'] ?? $details['MerchantId'] ?? '');
            if ($other !== '' && $other !== (string)($settings['merchant_id'] ?? '')) {
                return ['error' => 'Cardlink\'s answer is for another merchant.'] + $none;
            }
        }
        if ($mid !== '' && $mid !== (string)($settings['merchant_id'] ?? '')) {
            return ['error' => 'Cardlink\'s answer is for another merchant.'] + $none;
        }
        $mine = array_values(array_filter($all, static fn(array $d): bool => isset($d['Status']) || isset($d['TxStatus'])));
        if ($mine === []) {
            $said = (string)($answer['data']['ErrorMessage'] ?? $answer['data']['Description'] ?? '');
            if (self::notFound($said)) {
                // No such order at the acquirer: the customer never got as far as paying.
                return ['ok' => true, 'failed' => true, 'status' => 'NONE', 'error' => $said] + $none;
            }
            return ['error' => 'Cardlink answered without a status' . ($said !== '' ? ': ' . mb_substr($said, 0, 160) : '') . '.'] + $none;
        }
        if ($answer['signed'] !== true) {
            // A status (paid or not) is believed only with the answer's digest checked.
            return ['error' => 'Cardlink\'s answer has no digest.'] + $none;
        }
        foreach ($mine as $details) {
            if ((string)($details['OrderId'] ?? '') !== $reference) {
                return ['error' => 'Cardlink\'s answer is about another order (' . mb_substr((string)($details['OrderId'] ?? 'none'), 0, 50) . ').'] + $none;
            }
        }
        $payments = [];
        $held = [];
        $givenBack = [];
        $statuses = [];
        foreach ($mine as $details) {
            $status = strtoupper((string)($details['Status'] ?? $details['TxStatus'] ?? ''));
            $statuses[] = $status;
            $kind = strtoupper((string)($details['TxType'] ?? ''));
            if (preg_match('/REFUND|CANCEL|VOID|REVERS|CREDIT/', $kind) === 1) {
                if (!in_array($status, ['REFUSED', 'REFUSEDRISK', 'ERROR'], true)) {
                    $givenBack[] = $details;
                }
                continue;
            }
            if (in_array($status, self::PAID, true)) {
                $payments[] = $details;
            } elseif ($status === 'AUTHORIZED') {
                $held[] = $details;
            }
        }
        if ($givenBack !== []) {
            // Not believed either way: paid, and some or all of it given back (or voided) since.
            return ['error' => 'Cardlink lists money given back for this payment; check it in the bank\'s back office.'] + $none;
        }
        if ($payments === [] && $held !== []) {
            // Authorised, not captured: the checkout puts the order on hold (ShopCheckout::confirm()).
            $first = $held[0];
            $currency = strtoupper((string)($first['Currency'] ?? ''));
            if (!in_array($currency, ['EUR', '978'], true)) {
                return ['error' => 'Cardlink\'s answer about the payment is not in euros (' . ($currency !== '' ? mb_substr($currency, 0, 8) : 'no currency') . ').'] + $none;
            }
            return [
                'ok' => true,
                'transaction_id' => (string)($first['TxId'] ?? $first['PaymentRef'] ?? ''),
                'amount_cents' => ShopMoney::cents($first['OrderAmount'] ?? null) ?? -1,
                'currency' => 'EUR',
                'status' => 'AUTHORIZED',
                'pay_method' => mb_substr((string)($first['PaymentMethod'] ?? ''), 0, 20),
            ] + $none;
        }
        if ($payments !== []) {
            $first = $payments[0];
            $currency = strtoupper((string)($first['Currency'] ?? ''));
            if (!in_array($currency, ['EUR', '978'], true)) {
                return ['error' => 'Cardlink\'s answer about the payment is not in euros (' . ($currency !== '' ? mb_substr($currency, 0, 8) : 'no currency') . ').'] + $none;
            }
            $ids = array_unique(array_filter(array_map(static fn(array $d): string => (string)($d['TxId'] ?? ''), $payments)));
            $notes = [];
            if (count($payments) > 1 && count($ids) > 1 && preg_match('/CAPTURE/', strtoupper(implode(' ', array_map(static fn(array $d): string => (string)($d['TxType'] ?? ''), $payments)))) !== 1) {
                $notes[] = 'the bank lists ' . count($payments) . ' payments for it (' . implode(', ', $ids) . ')';
            }
            return [
                'ok' => true,
                'transaction_id' => (string)($first['TxId'] ?? $first['PaymentRef'] ?? ''),
                'paid' => true,
                'amount_cents' => ShopMoney::cents($first['OrderAmount'] ?? null) ?? -1,
                'currency' => 'EUR',
                'status' => strtoupper((string)($first['Status'] ?? $first['TxStatus'] ?? '')),
                'pay_method' => mb_substr((string)($first['PaymentMethod'] ?? ''), 0, 20),
                'note' => $notes !== [] ? 'Check it in the bank\'s back office: ' . implode('; ', $notes) . '.' : '',
            ] + $none;
        }
        $open = array_values(array_filter($statuses, static fn(string $s): bool => !self::ended($s)));
        return [
            'ok' => true,
            'paid' => false,
            'failed' => $open === [],
            'in_progress' => $open !== [],
            'status' => $open[0] ?? $statuses[0],
        ] + $none;
    }

    /** Whether a status the XML API gives is the end of a payment that did not go through: failed, or its time ran out. */
    private static function ended(string $status): bool
    {
        return in_array($status, self::FAILED, true) || $status === 'CANCELLED' || str_ends_with($status, 'TIMEDOUT') || str_ends_with($status, '-EXPIRED');
    }

    /**
     * Gives money back: a RefundRequest; when the acquirer refuses it on the day of the payment (not settled yet) and all of it is
     * given back, a CancelRequest (a void) instead.
     *
     * Only an answer signed with the shared secret, for this order id, says the money went back (audit of 2026-12). An answer that
     * never came, or cannot be believed, is "unknown": the bank may have made the refund, so nothing else is tried (no void after
     * a timeout) and the shop is told to look in the bank's back office before trying again.
     *
     * @param array<string, mixed> $payment
     * @return array{ok: bool, error: string, transaction_id: string, unknown: bool}
     */
    public function refund(array $settings, array $payment, int $cents): array
    {
        $info = '<OrderInfo><OrderId>' . self::esc((string)$payment['reference']) . '</OrderId><OrderAmount>' . ShopMoney::plain($cents) . '</OrderAmount><Currency>EUR</Currency></OrderInfo>';
        $refund = $this->secondary($settings, 'RefundRequest', $info, (string)$payment['reference']);
        if ($refund['ok'] || $refund['unknown']) {
            return $refund;
        }
        $sameDay = date('Y-m-d', (int)$payment['updated_at']) === date('Y-m-d');
        if ($sameDay && $cents === (int)$payment['amount_cents'] && (int)$payment['refunded_cents'] === 0) {
            $void = $this->secondary($settings, 'CancelRequest', $info, (string)$payment['reference']);
            if ($void['ok'] || $void['unknown']) {
                return $void;
            }
        }
        return $refund;
    }

    /**
     * One refund or void, and what its answer is worth.
     *
     * @return array{ok: bool, error: string, transaction_id: string, unknown: bool}
     */
    private function secondary(array $settings, string $request, string $info, string $reference): array
    {
        $unknown = static fn(string $why): array => ['ok' => false, 'error' => $why . ' It is not known whether the bank made it: look in the bank\'s back office before trying again.', 'transaction_id' => '', 'unknown' => true];
        $answer = $this->xml($settings, $request, $info);
        if ($answer['error'] !== '') {
            return $unknown('No answer from Cardlink (' . $answer['error'] . ').');
        }
        $details = is_array($answer['data']['TransactionDetails'] ?? null) ? $answer['data']['TransactionDetails'] + $answer['data'] : $answer['data'];
        $refused = self::refusal($details);
        if ($refused !== '') {
            // A refusal is believed as it is (it gives nothing away), signed or not, unless its digest is wrong.
            return $answer['signed'] === false
                ? $unknown('Cardlink\'s answer is not signed with this site\'s shared secret.')
                : ['ok' => false, 'error' => $refused, 'transaction_id' => '', 'unknown' => false];
        }
        if ($answer['signed'] !== true) {
            return $unknown('Cardlink\'s answer ' . ($answer['signed'] === null ? 'has no digest.' : 'is not signed with this site\'s shared secret.'));
        }
        $order = (string)($details['OrderId'] ?? '');
        if ($order !== '' && $order !== $reference) {
            return $unknown('Cardlink\'s answer is about another order.');
        }
        $mid = (string)($details['Mid'] ?? $details['MerchantId'] ?? '');
        if ($mid !== '' && $mid !== (string)($settings['merchant_id'] ?? '')) {
            return $unknown('Cardlink\'s answer is for another merchant.');
        }
        return ['ok' => true, 'error' => '', 'transaction_id' => (string)($details['TxId'] ?? ''), 'unknown' => false];
    }

    /**
     * Check connection: a StatusRequest for an order that does not exist. Only the bank's own "no such order" counts as the keys
     * working (the bank checks the Merchant ID and the digest before it looks for the order); a refusal of the keys says so, and
     * anything else (maintenance, an error, a status for an order that cannot exist, an answer with a wrong digest) says the
     * connection could not be confirmed, with what the bank said (audit of 2026-12).
     *
     * @return array{ok: bool, message: string}
     */
    public function check(array $settings): array
    {
        if (!$this->configured($settings)) {
            return ['ok' => false, 'message' => 'Fill in the Merchant ID and the shared secret first.'];
        }
        // Named in every answer, so a wrong bank or test mode shows at once (a live Merchant ID is "not found" on the test host).
        $where = self::ACQUIRERS[self::acquirer($settings)]['label'] . (!empty($settings['test']) ? ', test' : ', live') . ', ' . (string)parse_url($this->host($settings), PHP_URL_HOST);
        $answer = $this->xml($settings, 'StatusRequest', '<TransactionInfo><OrderId>GZCHECK' . time() . '</OrderId></TransactionInfo>');
        if ($answer['error'] !== '') {
            return ['ok' => false, 'message' => 'Cardlink could not be asked (' . $where . '): ' . $answer['error']];
        }
        $said = (string)($answer['data']['ErrorMessage'] ?? $answer['data']['Description'] ?? '');
        $quote = $said !== '' ? ': "' . mb_substr($said, 0, 160) . '"' : '';
        if (preg_match('/digest|auth|merchant|\bmid\b|signature|permission|denied/i', $said) === 1 && !self::notFound($said)) {
            return ['ok' => false, 'message' => 'Cardlink did not accept the Merchant ID and shared secret (' . $where . ')' . $quote . '.' . (!empty($settings['test']) ? ' Test mode is on: the test host knows only test Merchant IDs.' : '')];
        }
        if ($answer['signed'] === false) {
            return ['ok' => false, 'message' => 'Cardlink answered (' . $where . '), but its answer is not signed with this shared secret: check the secret.'];
        }
        if (self::notFound($said)) {
            return ['ok' => true, 'message' => 'Cardlink accepted the Merchant ID and shared secret (' . $where . ')' . $quote . '. A test payment proves the rest.'];
        }
        return ['ok' => false, 'message' => 'Cardlink answered (' . $where . '), but not as expected, so the keys could not be confirmed' . ($quote !== '' ? $quote : ' (an answer with no message)') . '. If the bank is under maintenance, try again later.'];
    }

    /** Whether what the acquirer said is its "no such order" answer (the order id was never used for a payment). */
    public static function notFound(string $said): bool
    {
        return preg_match('/\b(not\s+found|no\s+such|does\s+not\s+exist|unknown\s+order|order\s+id\s+not)\b|δεν\s+βρέθηκε/iu', $said) === 1;
    }

    /**
     * Whether an XML answer is signed with the shared secret: its Digest is base64(sha256(the Message element, then the secret)),
     * as for the requests. The Message element is tried as it came, with the namespaces of the VPOS element written into it (as
     * this site signs its own requests), and canonicalized; any of them matching is enough. Null when the answer has no Digest.
     */
    public static function signedAnswer(string $xml, string $secret): ?bool
    {
        if (preg_match('#<(?:\w+:)?Digest>\s*([^<]*?)\s*</(?:\w+:)?Digest>#', $xml, $d) !== 1) {
            return null;
        }
        if ($secret === '' || preg_match('#<((?:\w+:)?)Message\b[^>]*>.*</\1Message>#s', $xml, $m) !== 1) {
            return false;
        }
        $candidates = [$m[0]];
        if (preg_match('#<(?:\w+:)?VPOS\b([^>]*)>#', $xml, $root) === 1 && preg_match_all('#\sxmlns(?::\w+)?="[^"]*"#', $root[1], $ns) > 0) {
            $declared = implode('', array_filter($ns[0], static fn(string $n): bool => !str_contains(substr($m[0], 0, (int)strpos($m[0], '>')), trim(explode('=', $n)[0]) . '=')));
            $candidates[] = (string)preg_replace('#^<((?:\w+:)?)Message\b#', '<$1Message' . $declared, $m[0], 1);
        }
        $dom = new \DOMDocument();
        $previous = libxml_use_internal_errors(true);
        if ($dom->loadXML($xml, LIBXML_NONET)) {
            foreach ($dom->getElementsByTagName('*') as $node) {
                if ($node->localName === 'Message') {
                    foreach ([$node->C14N(), $node->C14N(true)] as $c14n) {
                        if (is_string($c14n) && $c14n !== '') {
                            $candidates[] = $c14n;
                        }
                    }
                    break;
                }
            }
        }
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        foreach (array_unique($candidates) as $candidate) {
            if (hash_equals(self::digest($candidate, $secret), $d[1])) {
                return true;
            }
        }
        return false;
    }

    public static function acquirer(array $settings): string
    {
        return isset(self::ACQUIRERS[(string)($settings['acquirer'] ?? '')]) ? (string)$settings['acquirer'] : 'cardlink';
    }

    /**
     * Sends one message of the XML API, signed: the digest is base64(sha256(the Message element as sent, with the namespaces,
     * then the shared secret)).
     *
     * @return array{data: array<string, mixed>, error: string, signed: ?bool} signed: whether the answer's Digest is right (null: none)
     */
    private function xml(array $settings, string $request, string $info): array
    {
        $id = 'M' . (int)(microtime(true) * 1000);
        $stamp = (new \DateTimeImmutable('now', new \DateTimeZone('Europe/Athens')))->format('Y-m-d\TH:i:s.vP');
        $content = '<' . $request . '><Authentication><Mid>' . self::esc((string)($settings['merchant_id'] ?? '')) . '</Mid></Authentication>' . $info . '</' . $request . '>';
        $attributes = 'messageId="' . $id . '" timeStamp="' . $stamp . '" version="2.1"';
        $signed = '<Message xmlns="' . self::XMLNS . '" xmlns:ns2="' . self::XMLNS_SIG . '" ' . $attributes . '>' . $content . '</Message>';
        $body = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n" . '<VPOS xmlns="' . self::XMLNS . '" xmlns:ns2="' . self::XMLNS_SIG . '"><Message ' . $attributes . '>' . $content . '</Message><Digest>' . self::digest($signed, $this->secret()) . '</Digest></VPOS>';
        $answer = $this->http()->raw('POST', $this->host($settings) . '/vpos/xmlpayvpos', $body, 'application/xml; charset=UTF-8');
        if (!$answer['ok']) {
            return ['data' => [], 'error' => $answer['error'], 'signed' => null];
        }
        $data = self::parse($answer['body']);
        return $data === null
            ? ['data' => [], 'error' => 'Cardlink\'s answer was not XML.', 'signed' => null]
            : ['data' => $data, 'error' => '', 'signed' => self::signedAnswer($answer['body'], $this->secret())];
    }

    /**
     * The interesting part of an XML answer: the children of its …Response element (the first TransactionDetails kept as its own
     * array, and all of them, in order, under Transactions), or of its ErrorMessage.
     *
     * @return array<string, mixed>|null
     */
    public static function parse(string $xml): ?array
    {
        if (trim($xml) === '') {
            return null;
        }
        $dom = new \DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $loaded = $dom->loadXML($xml, LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        if (!$loaded || $dom->documentElement === null) {
            return null;
        }
        $data = [];
        foreach ($dom->getElementsByTagName('*') as $node) {
            $name = $node->localName;
            if ($name === 'ErrorMessage') {
                $children = self::children($node);
                $data['ErrorMessage'] = $children !== [] ? (string)($children['Description'] ?? implode(' ', $children)) : trim($node->textContent);
                $data += $children;
            } elseif (str_ends_with((string)$name, 'Response') && $node->parentNode?->localName === 'Message') {
                $data += self::children($node);
            } elseif ($name === 'TransactionDetails') {
                $data['Transactions'][] = self::children($node);
                $data['TransactionDetails'] ??= self::children($node);
            }
        }
        return $data;
    }

    /** @return array<string, string> an element's leaf children, by name */
    private static function children(\DOMElement $node): array
    {
        $out = [];
        foreach ($node->childNodes as $child) {
            if ($child instanceof \DOMElement) {
                $leaf = true;
                foreach ($child->childNodes as $grand) {
                    if ($grand instanceof \DOMElement) {
                        $leaf = false;
                        break;
                    }
                }
                if ($leaf) {
                    $out[$child->localName] = trim($child->textContent);
                }
            }
        }
        return $out;
    }

    /** '' when a secondary request went through; what was said otherwise. @param array<string, mixed> $data */
    private static function refusal(array $data): string
    {
        $status = strtoupper((string)($data['Status'] ?? ''));
        if (isset($data['ErrorMessage']) || isset($data['ErrorCode'])) {
            return 'Cardlink refused it: ' . mb_substr((string)($data['ErrorMessage'] ?? $data['Description'] ?? $data['ErrorCode']), 0, 160);
        }
        // AUTHORIZED is how the bank answers a void it made ("OK, AUTHORIZED response code 00" in Cardlink's CancelResponse sample).
        if (in_array($status, ['CAPTURED', 'AUTHORIZED', 'REFUNDED', 'REFUNDEDPARTIALLY', 'CANCELED', 'REVERSED', 'VOID', 'APPROVED', 'SUCCESS'], true)) {
            return '';
        }
        return 'Cardlink answered ' . ($status !== '' ? $status : 'without a status') . (isset($data['Description']) ? ': ' . mb_substr((string)$data['Description'], 0, 160) : '') . '.';
    }

    private static function esc(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private function sign(string $reference): string
    {
        return substr(hash_hmac('sha256', 'go:' . $reference, $this->secret()), 0, 32);
    }

    private function secret(): string
    {
        return $this->secrets->of(self::ID)['shared_secret'] ?? '';
    }

    /** The acquirer's host, live or test (or a fake on this machine for tests). */
    private function host(array $settings): string
    {
        $base = $this->secrets->of(self::ID)['base'] ?? '';
        if ($base !== '' && ShopHttp::isLocal((string)parse_url($base, PHP_URL_HOST))) {
            return rtrim($base, '/');
        }
        return 'https://' . self::ACQUIRERS[self::acquirer($settings)][!empty($settings['test']) ? 'test' : 'live'];
    }

    private function http(): ShopHttp
    {
        $hosts = [];
        foreach (self::ACQUIRERS as $acquirer) {
            $hosts[] = $acquirer['live'];
            $hosts[] = $acquirer['test'];
        }
        $base = $this->secrets->of(self::ID)['base'] ?? '';
        if ($base !== '' && ShopHttp::isLocal((string)parse_url($base, PHP_URL_HOST))) {
            $hosts[] = (string)parse_url($base, PHP_URL_HOST);
        }
        return new ShopHttp($hosts, array_values(array_filter([$this->secret()])), $this->transport);
    }
}
