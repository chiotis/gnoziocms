"""
The shop's cart, checkout, orders and accounts over HTTP (docs/plans/shop-plan.md, phase 3). Shop settings' Shipping, Payments and
Accounts tabs; a product page that stays without a session, with its Add to cart form; adding to the cart only from the site's own
pages, as JSON for the script; the cart, a coupon, the checkout working out shipping from the address, and the order placed
(stock taken, coupon counted, emails written); the order's page with its key and with nothing else; the Shop group of the admin:
orders with their screen, status changes, shipping with tracking, the timeline and the CSV; customers' accounts (sign up, sign
in, a wrong password, details, the account's orders, signing out); coupons; Shop the look; and an editor kept out.
"""
import json, os, re, sqlite3, sys, time, urllib.parse
sys.path.insert(0, '.')
from client import Client, has_field, BASE

fails = []
def check(label, ok, detail=''):
    print(('ok   ' if ok else 'FAIL ') + label + ('' if ok else '  ' + ' '.join(str(detail).split())[:300]))
    if not ok: fails.append(label)

def write(path, text):
    os.makedirs(os.path.dirname(path), exist_ok=True)
    open(path, 'w', encoding='utf-8').write(text)

def db(query, args=()):
    c = sqlite3.connect('app/storage/db/app.sqlite')
    rows = c.execute(query, args).fetchall()
    c.commit()
    c.close()
    return rows

def toggle(client, type_name, on):
    pick = lambda f: ['type', type_name] in [list(x) for x in f['fields']] and ['action', 'toggle'] in [list(x) for x in f['fields']]
    return client.submit('/admin/content-types', pick, {'enabled': '1' if on else '0'})

def cookie(client, name):
    return next((c.value for c in client.jar if c.name == name), None)

def local(location):
    return re.sub(r'^https?://[^/]+', '', location or '')

ORIGIN = {'Origin': BASE, 'Accept': 'application/json'}

root = Client(); root.login()
st, hdr, _ = toggle(root, 'products', True)
check('the shop is switched on', st in (302, 303) and 'toggled=on' in (hdr.get('Location') or ''), (st, hdr.get('Location')))

write('app/content/products/ring.md', """---
title: Δαχτυλίδι Μπάλος
status: published
date: '2026-03-01'
translation_id: ring00000000000a
collections: [balos]
custom_fields:
  price: 125
  kind: physical
  track_stock: true
  gift_wrap: true
  weight_g: 30
  options:
    - { name: Finish, values: "Gold\\nSilver" }
  variants:
    - { values: Gold, price: 150, sku: R-G }
    - { values: Silver, sku: R-S }
---
Ring.
""")
write('app/content/products/ring.en.md', """---
title: Balos ring
status: published
date: '2026-03-01'
translation_id: ring00000000000a
collections: [balos]
custom_fields:
  price: 125
---
Ring.
""")
write('app/content/products/scarf.md', """---
title: Μαντήλι
status: published
date: '2026-03-02'
translation_id: scarf0000000000a
custom_fields:
  price: 40
  tax_class: reduced
---
Scarf.
""")
write('app/content/looks/evening.md', """---
title: Evening
status: published
date: '2026-03-03'
translation_id: look00000000000a
main_image: /uploads/look.jpg
custom_fields:
  pieces:
    - { product: ring00000000000a, x: 40, 'y': 30 }
    - { product: scarf0000000000a, x: 60, 'y': 70 }
---
""")
write('app/content/pages/the-look.md', """---
title: The look
status: published
blocks:
  - { type: shop-the-look, heading: 'Shop the look', look: look00000000000a }
  - { type: looks }
---
""")
db("insert or replace into shop_stock (product_id, variant_key, on_hand, reserved, updated_at) values ('ring00000000000a', 'gold', 3, 0, 0), ('ring00000000000a', 'silver', 1, 0, 0)")

# ---- Shop settings
st, hdr, _ = root.submit('/admin/shop-settings?tab=general', has_field('order_prefix'), {'store_name': 'Aleon', 'order_prefix': 'al', 'store_email': 'orders@example.test', 'guest_checkout': '1', 'terms_page': 'about'})
check('General is saved', 'done=ok' in (hdr.get('Location') or ''), hdr.get('Location'))
st, _, html = root.get('/admin/shop-settings?tab=shipping')
check('the Shipping tab opens with a template for new zones', st == 200 and 'data-zone-template' in html and 'name="zones[__Z__][name]"' in html, st)
st, hdr, _ = root.submit('/admin/shop-settings?tab=shipping', has_field('tab'), {
    'zones[0][name]': 'Islands', 'zones[0][countries]': 'GR', 'zones[0][postcodes]': '84, 85',
    'zones[0][methods][0][kind]': 'flat', 'zones[0][methods][0][label][el]': 'Courier νησιά', 'zones[0][methods][0][cost]': '8',
    'zones[1][name]': 'Greece', 'zones[1][countries]': 'gr, cy',
    'zones[1][methods][0][kind]': 'flat', 'zones[1][methods][0][label][el]': 'Courier', 'zones[1][methods][0][label][en]': 'Courier', 'zones[1][methods][0][cost]': '4.50', 'zones[1][methods][0][free_over]': '300',
    'zones[1][methods][1][kind]': 'pickup', 'zones[1][methods][1][label][el]': 'Παραλαβή', 'zones[1][methods][1][stores]': 'Athens\nGlyfada',
})
check('Shipping is saved', 'done=ok' in (hdr.get('Location') or ''), hdr.get('Location'))
st, _, html = root.get('/admin/shop-settings?tab=shipping')
check('and drawn again: two zones, the islands first, euros back from cents', 'data-z="1"' in html and 'data-z="2"' not in html and 'value="Islands"' in html and 'value="4.50"' in html and 'value="300.00"' in html and 'Athens\nGlyfada' in html, re.findall(r'data-z="[^"]+"', html))
stored = json.loads(db("select value from system_meta where key = 'shop_settings'")[0][0])
zone_greece = stored['shipping'][1]['id']
check('kept in cents, with the stores as a list', stored['shipping'][1]['methods'][0]['cost'] == 450 and stored['shipping'][1]['methods'][1]['stores'] == ['Athens', 'Glyfada'], stored['shipping'][1]['methods'])
st, hdr, _ = root.submit('/admin/shop-settings?tab=payments', has_field('tab'), {'bank_transfer[enabled]': '1', 'bank_transfer[accounts]': 'Eurobank GR16 0260 0000 0000 0000 0000 001', 'cod[enabled]': '1', 'cod[fee]': '2', 'cod[zones][]': [zone_greece]})
check('Payments is saved', 'done=ok' in (hdr.get('Location') or ''), hdr.get('Location'))
st, _, html = root.get('/admin/shop-settings?tab=payments')
check('with the accounts, the fee and the zone ticked', 'Eurobank GR16' in html and 'value="2.00"' in html and re.search(r'value="' + zone_greece + r'"[^>]*checked', html) is not None)
st, _, html = root.get('/admin/shop-settings?tab=accounts')
check('the Accounts tab of a new shop: sign-up on, confirming on', re.search(r'name="signup" value="1"[^>]*checked', html) is not None and re.search(r'name="verify" value="1"[^>]*checked', html) is not None)
root.submit('/admin/shop-settings?tab=accounts', has_field('tab'), {'verify': None})
st, _, html = root.get('/admin/shop-settings?tab=accounts')
check('confirming switched off stays off', re.search(r'name="verify" value="1"[^>]*checked', html) is None)

# ---- coupons
st, hdr, _ = root.submit('/admin/shop-coupons?new=1', has_field('code'), {'code': 'spring', 'kind': 'percent', 'amount': '10', 'active': '1', 'usage_limit': '5'})
check('a coupon is made', 'done=ok' in (hdr.get('Location') or ''), hdr.get('Location'))
st, _, html = root.get('/admin/shop-coupons')
check('and listed in capitals', '>SPRING<' in html and '10%' in html)

# ---- the product page and adding to the cart
pub = Client()
st, hdr, page = pub.get('/products/ring')
check('the product page has Add to cart with the product', st == 200 and 'action="/_shop/cart"' in page and 'name="product" value="ring00000000000a"' in page and 'name="options[0]"' in page, st)
check('it starts no session, so a cache may keep it', 'Set-Cookie' not in str(hdr) and 'public' in (hdr.get('Cache-Control') or ''), (hdr.get('Set-Cookie'), hdr.get('Cache-Control')))
check('the header has the account and the cart, the count for the script', 'data-shop-cart-link' in page and 'data-shop-count' in page and '/shop.js' in page and '/shop.css' in page)
st, _, body = pub.request('/_shop/cart', data={'product': 'ring00000000000a', 'options[0]': 'Gold', 'quantity': '1'}, headers={'Accept': 'application/json'})
check('adding from another site (no Origin) is refused', st == 403, st)
st, _, body = pub.request('/_shop/cart', data={'product': 'ring00000000000a', 'options[0]': 'Gold', 'quantity': '5'}, headers=ORIGIN)
data = json.loads(body) if body.startswith('{') else {}
check('adding more than there are: what there is, said so', st == 200 and data.get('count') == 3 and 'δεν υπάρχουν τόσα' in data.get('message', '').lower(), (st, body[:200]))
check('the cart\'s cookies: its token kept from scripts, the count for them', cookie(pub, 'gz_cart') is not None and cookie(pub, 'gz_cart_n') == '3')
st, _, body = pub.request('/_shop/cart', data={'product': 'nope', 'quantity': '1'}, headers=ORIGIN)
check('a product that is not there is not added', st == 422, st)
pub.request('/_shop/cart', data={'product': 'scarf0000000000a', 'quantity': '1'}, headers=ORIGIN)
st, _, body = pub.get('/_shop/cart.json')
data = json.loads(body)
check('the cart as JSON: lines, the variant, the subtotal', [l['title'] for l in data['lines']] == ['Δαχτυλίδι Μπάλος', 'Μαντήλι'] and data['lines'][0]['variant'] == 'Gold' and data['subtotal'] == '€490', data)

# ---- the cart page
st, hdr, html = pub.get('/cart')
check('the cart page: its own session, never kept', st == 200 and cookie(pub, 'gz_shop') is not None and 'no-store' in (hdr.get('Cache-Control') or '') and 'noindex' in (hdr.get('X-Robots-Tag') or ''), (hdr.get('Cache-Control'), [c.name for c in pub.jar]))
check('its lines with their totals and the sum', '€450' in html and '€40' in html and '€490' in html and 'name="qty[' in html)
key = re.search(r'name="qty\[([a-f0-9]{16})\]" value="3"', html).group(1)
st, hdr, _ = pub.submit('/cart', lambda f: any(x[0].startswith('qty[') for x in f['fields']), {'qty[' + key + ']': '2'}, button=('update', '1'))
st, _, html = pub.get('/cart')
check('a quantity is changed', re.search(r'name="qty\[' + key + r'\]" value="2"', html) is not None and '€340' in html)
st, hdr, _ = pub.submit('/cart', lambda f: any(x[0] == 'coupon' for x in f['fields']), {'coupon': 'nope'})
st, _, html = pub.get('/cart')
check('an unknown coupon is refused', 'Δεν υπάρχει τέτοιο κουπόνι' in html)
pub.submit('/cart', lambda f: any(x[0] == 'coupon' for x in f['fields']), {'coupon': 'spring'})
st, _, html = pub.get('/cart')
check('a coupon is applied: 10% off', 'SPRING' in html and '−€34' in html and '€306' in html, re.findall(r'€[\d.,]+', html)[:8])
st, _, en = pub.get('/en/cart')
check('the cart in English', st == 200 and '<h1>Cart</h1>' in en and 'Balos ring' in en)

# ---- the checkout
st, _, html = pub.get('/checkout')
check('the checkout opens with Greece chosen and its shipping, free over €300', st == 200 and 'name="email"' in html and re.search(r'<option value="GR" selected', html) is not None and 'Courier' in html and 'Δωρεάν' in html, st)

# ---- security headers (SecurityHeaders): a reported policy on the checkout and the admin, none on an ordinary page
st, ch, _ = pub.get('/checkout')
csp = ch.get('Content-Security-Policy-Report-Only') or ''
check('the checkout has a report-only Content-Security-Policy that lets it post to the banks', "form-action 'self'" in csp and 'https://vpos.eurocommerce.gr' in csp and "object-src 'none'" in csp and not ch.get('Content-Security-Policy'), csp[:200])
check('and a Permissions-Policy; no HSTS over plain HTTP', ch.get('Permissions-Policy') == 'camera=(), microphone=(), usb=(), payment=(self)' and not ch.get('Strict-Transport-Security'), dict(ch))
st, ah, _ = root.get('/admin')
check('the admin has its own policy: never framed', "frame-ancestors 'none'" in (ah.get('Content-Security-Policy-Report-Only') or '') and ah.get('Permissions-Policy'), ah.get('Content-Security-Policy-Report-Only'))
st, ph, _ = pub.get('/about')
check('an ordinary page: a Permissions-Policy, no Content-Security-Policy', ph.get('Permissions-Policy') and not ph.get('Content-Security-Policy-Report-Only'), dict(ph))
check('both ways to pay, the fee of cash on delivery', 'Τραπεζική κατάθεση' in html and 'Αντικαταβολή' in html and '+ €2' in html)
check('the terms, since the shop has them', 'name="terms"' in html and 'href="/about"' in html)
method = re.search(r'name="method" value="([a-z0-9]+)" checked', html).group(1)
form = {'email': 'maria@example.test', 'billing[first_name]': 'Maria', 'billing[last_name]': 'Patera', 'billing[address]': 'Ermou 1', 'billing[city]': 'Syros', 'billing[postcode]': '84100', 'billing[country]': 'GR', 'billing[phone]': '2281000000', 'payment': 'bank_transfer', 'method': method}
st, _, html = pub.submit('/checkout', has_field('email'), form, button=('refresh', '1'))
check('an island\'s postcode: the islands\' courier', st == 200 and 'Courier νησιά' in html and '€8' in html, st)
island = re.search(r'name="method" value="([a-z0-9]+)"', html).group(1)
st, _, html = pub.submit('/checkout', has_field('email'), dict(form, method=island), button=('place', '1'))
check('without the terms the order is not placed', st == 200 and 'Αποδεχτείτε τους όρους' in html, st)
st, hdr, _ = pub.submit('/checkout', has_field('email'), dict(form, method=island, terms='1', gift_note='Χρόνια πολλά'), button=('place', '1'))
loc = local(hdr.get('Location'))
check('the order is placed and its page is next', st == 303 and re.match(r'^/checkout/order/AL-\d{4}-00001\?key=[a-f0-9]{32}$', loc) is not None, (st, loc))
st, _, page = pub.get(loc)
check('its page: thank you, the bank account and the reference', st == 200 and 'Λάβαμε την παραγγελία σας' in page and 'Eurobank GR16' in page and 'AL-' in page and 'Αναμένεται η κατάθεση' in page, st)
check('the totals: €306 with €8 shipping', '€314' in page and '€8' in page)
check('the cart is emptied', cookie(pub, 'gz_cart_n') in (None, '', '0') and 'Το καλάθι σας είναι άδειο' in pub.get('/cart')[2])
order = db("select id, number, status, total_cents, discount_cents, shipping_cents, tax_cents, coupon, stock_held, gift_note from shop_orders order by id desc limit 1")[0]
check('the order in the database', order[1].startswith('AL-') and order[2:9] == ('on_hold', 31400, 3400, 800, order[6], 'SPRING', 2) and order[9] == 'Χρόνια πολλά', order)
check('the stock is taken', db("select on_hand, reserved from shop_stock where product_id = 'ring00000000000a' and variant_key = 'gold'")[0] == (1, 0))
check('the coupon\'s use is counted', db("select used from shop_coupons where code = 'SPRING'")[0][0] == 1)
mails = db("select recipient, subject from email_logs order by id")
check('the customer\'s email and the shop\'s notice are written (sent or logged)', any(r == 'maria@example.test' and order[1] in s for r, s in mails) and any(r == 'orders@example.test' and 'New order' in s for r, s in mails), mails[-3:])
other = Client()
st, _, _ = other.get('/checkout/order/' + order[1])
check('without its key nobody else sees the order', st == 404, st)
st, _, _ = other.get('/checkout/order/' + order[1] + '?key=' + '0' * 32)
check('nor with a wrong key', st == 404, st)

# ---- the admin's orders
st, _, html = root.get('/admin')
check('the Shop group: Orders, Customers, Coupons', 'admin/shop-orders' in html and 'admin/shop-customers' in html and 'admin/shop-coupons' in html)
st, _, html = root.get('/admin/shop-orders')
check('the order is listed, On hold', order[1] in html and 'On hold' in html)
st, _, html = root.get('/admin/shop-orders?status=on_hold&q=Patera')
check('found by status and name', order[1] in html)
st, _, html = root.get('/admin/shop-orders?id=%d' % order[0])
check('its screen: items, VAT, addresses, timeline, the next statuses', st == 200 and 'R-G' in html and 'VAT 24%' in html and 'VAT 13%' in html and '84100 Syros' in html and 'Order placed as a guest' in html and '<option value="paid">' in html, st)
st, hdr, _ = root.submit('/admin/shop-orders?id=%d' % order[0], lambda f: ['action', 'status'] in [list(x) for x in f['fields']], {'to': 'paid', 'notify': '1'})
check('marked paid', 'done=ok' in (hdr.get('Location') or ''), hdr.get('Location'))
st, hdr, _ = root.submit('/admin/shop-orders?id=%d' % order[0], lambda f: ['action', 'ship'] in [list(x) for x in f['fields']], {'carrier': 'ACS', 'tracking': '7012345678', 'notify': '1'})
check('shipped with its tracking', 'done=ok' in (hdr.get('Location') or ''), hdr.get('Location'))
st, _, html = root.get('/admin/shop-orders?id=%d' % order[0])
check('the timeline has it all', 'On hold → Paid' in html and 'Paid → Shipped' in html and '7012345678' in html, re.findall(r'<span class="grow text-slate-700">([^<]+)', html))
check('a shipped order cannot go back to waiting', '<option value="on_hold">' not in html and '<option value="completed">' in html)
st, _, page = pub.get(loc)
check('the customer\'s page shows it shipped, with the tracking', 'Στάλθηκε' in page and '7012345678' in page)
st, hdr, csv = root.get('/admin/shop-orders?export=csv')
check('the CSV for the accountant: a row per line with VAT', 'text/csv' in (hdr.get('Content-Type') or '') and order[1] in csv and 'VAT rate' in csv and '306.00' not in csv.split('\n')[0] and csv.count(order[1]) == 2, csv[:300])
st, _, slip = root.get('/admin/shop-orders?id=%d&print=1' % order[0])
check('the packing slip', st == 200 and 'Packing slip' in slip and 'R-G' in slip and 'Χρόνια πολλά' in slip)

# ---- accounts
shopper = Client()
st, _, html = shopper.get('/account')
check('the account page: sign in and create an account', st == 200 and 'action="/account/signin"' in html and 'action="/account/signup"' in html)
st, hdr, _ = shopper.submit('/account', lambda f: (f['attrs'].get('action') or '').endswith('/signup'), {'name': 'Eleni', 'email': 'eleni@example.test', 'password': 'short'})
st, _, html = shopper.get(local(hdr.get('Location')))
check('a short password is refused', 'τουλάχιστον 8' in html.lower())
st, hdr, _ = shopper.submit('/account', lambda f: (f['attrs'].get('action') or '').endswith('/signup'), {'name': 'Eleni', 'email': 'eleni@example.test', 'password': 'a long password'})
st, _, html = shopper.get(local(hdr.get('Location')))
check('signed up and in: the account with no orders yet', 'Τα στοιχεία σας' in html and 'Δεν υπάρχουν παραγγελίες' in html and 'eleni@example.test' in html)
check('a link to confirm the address is sent', any(r == 'eleni@example.test' for r, _ in db("select recipient, subject from email_logs")))
shopper.request('/_shop/cart', data={'product': 'scarf0000000000a', 'quantity': '1'}, headers=ORIGIN)
st, _, html = shopper.get('/checkout')
check('the checkout knows who is signed in', 'eleni@example.test' in html and 'name="email"' not in html)
method = re.search(r'name="method" value="([a-z0-9]+)" checked', html).group(1)
st, hdr, _ = shopper.submit('/checkout', lambda f: (f['attrs'].get('action') or '').endswith('/checkout'), {'billing[first_name]': 'Eleni', 'billing[last_name]': 'K', 'billing[address]': 'Athinas 2', 'billing[city]': 'Athens', 'billing[postcode]': '10551', 'billing[country]': 'GR', 'billing[phone]': '210', 'payment': 'cod', 'method': method, 'terms': '1'}, button=('place', '1'))
check('an order with cash on delivery', st == 303 and '/checkout/order/' in (hdr.get('Location') or ''), (st, hdr.get('Location')))
second = db("select number, status, fee_cents, customer_id from shop_orders order by id desc limit 1")[0]
check('processing, with the fee, and the customer\'s', second[1] == 'processing' and second[2] == 200 and second[3] is not None, second)
st, _, html = shopper.get('/account')
check('the account lists it, and keeps the address for next time', second[0] in html and 'value="Athinas 2"' in html)
st, _, html = shopper.get('/account/orders/' + second[0])
check('and opens it', st == 200 and 'Αντικαταβολή' in html)
st, _, _ = shopper.get('/account/orders/' + order[1])
check('but not another customer\'s order', st == 404, st)
shopper.submit('/account', lambda f: (f['attrs'].get('action') or '').endswith('/signout'), {})
st, _, html = shopper.get('/account')
check('signed out', 'action="/account/signin"' in html)
st, hdr, _ = shopper.submit('/account', lambda f: (f['attrs'].get('action') or '').endswith('/signin'), {'email': 'eleni@example.test', 'password': 'wrong one'})
st, _, html = shopper.get(local(hdr.get('Location')))
check('a wrong password signs in nobody', 'δεν είναι σωστά' in html)
st, hdr, _ = shopper.submit('/account', lambda f: (f['attrs'].get('action') or '').endswith('/signin'), {'email': 'ELENI@example.test', 'password': 'a long password'})
check('the right one, in any case of the address', local(hdr.get('Location')) == '/account', hdr.get('Location'))
st, _, html = root.get('/admin/shop-customers')
check('the admin\'s Customers list her with one order', 'eleni@example.test' in html)
cid = db("select id from shop_customers where email = 'eleni@example.test'")[0][0]
st, _, html = root.get('/admin/shop-customers?id=%d' % cid)
check('and her screen lists it', second[0] in html and 'Not confirmed' in html)

# ---- signing in with Google (up to Google itself, which the test cannot reach)
guest = Client()
st, _, html = guest.get('/account')
st2, _, _ = guest.get('/account/google')
check('with Google off: no button, and its address is not there', 'account/google' not in html and st2 == 404, st2)
st, _, html = root.get('/admin/shop-settings?tab=accounts')
check('the Accounts tab offers Google, with the address to give Google', 'name="google"' in html and '/account/google/callback' in html)
# Google sign-in is turned on only with a site address; the pages here are checked with relative links, so it is set for this save only.
root.submit('/admin/settings', lambda f: any(x[0] == 'title' for x in f['fields']) and any(x[0] == 'date_format' for x in f['fields']), {'base_url': BASE})
st, hdr, _ = root.submit('/admin/shop-settings?tab=accounts', has_field('tab'), {'google': '1', 'google_client_id': '1234-abc.apps.googleusercontent.com', 'google_secret[client_secret]': 'GOCSPX-secret-9876'})
root.submit('/admin/settings', lambda f: any(x[0] == 'title' for x in f['fields']) and any(x[0] == 'date_format' for x in f['fields']), {'base_url': ''})
st, _, html = root.get('/admin/shop-settings?tab=accounts')
check('Google is saved, its secret only shown by its end', re.search(r'name="google" value="1"[^>]*checked', html) is not None and 'ends in 9876' in html and 'GOCSPX-secret' not in html)
check('the secret is kept apart from the Shop settings, and encrypted', 'GOCSPX' not in json.dumps(db("select value from system_meta where key = 'shop_settings'")) and 'GOCSPX' not in json.dumps(db("select value from system_meta where key = 'shop_secrets'")) and 'gzenc:v1:' in json.dumps(db("select value from system_meta where key = 'shop_secrets'")))
st, _, html = guest.get('/en/account?return=checkout')
check('the sign-in page offers Continue with Google', 'Continue with Google' in html and '/en/account/google?return=checkout' in html)
st, hdr, _ = guest.get('/en/account/google?return=checkout')
to = hdr.get('Location') or ''
q = dict(urllib.parse.parse_qsl(urllib.parse.urlparse(to).query))
check('which sends the shopper to Google, with the client, the shop\'s way back and a state', st == 303 and to.startswith('https://accounts.google.com/') and q.get('client_id') == '1234-abc.apps.googleusercontent.com' and q.get('redirect_uri', '').endswith('/account/google/callback') and '/en/' not in q.get('redirect_uri', '') and len(q.get('state', '')) == 32, (st, to))
st, hdr, _ = guest.get('/account/google/callback?state=forged&code=abc')
st, _, html = guest.get(local(hdr.get('Location')))
check('a way back with another state signs in nobody, in the shopper\'s language, back to the checkout', local(hdr.get('Location')) == '/en/account?return=checkout' and 'did not work' in html and 'action="/en/account/signin"' in html, hdr.get('Location'))
st, hdr, _ = guest.get('/account/google/callback?state=' + q.get('state', '') + '&code=abc')
st, _, html = guest.get(local(hdr.get('Location')))
check('and the state is forgotten after that, so the real one no longer works either', 'δεν ολοκληρώθηκε' in html and 'action="/account/signin"' in html, hdr.get('Location'))
root.submit('/admin/shop-settings?tab=accounts', has_field('tab'), {'google': None, 'google_clear': '1'})

# ---- ready-made layouts and sections (the shop's): complete pages in the editor, and each one a page that opens
st, _, edit = root.get('/admin/edit?type=pages&slug=the-look&lang=el')
data = json.loads(re.search(r'id="block-editor-data"[^>]*>(.*?)</script>', edit, re.S).group(1))
presets = {p['id']: p for p in data['presets']}
known = {d['type'] for d in data['definitions']}
check('the editor gets the shop layouts, with whole pages and sections', {'theme:page-shop-home-horizon', 'theme:page-shop-home-atelier', 'theme:section-shop-look', 'theme:section-shop-story'} <= set(presets), sorted(presets)[:5])
check('a layout for a list says so; its blocks are not this editor\'s', presets['theme:page-shop-collection']['for'] == 'archive' and 'archive-title' not in known)
for name in ('page-shop-home-horizon', 'page-shop-home-atelier'):
    write('app/content/pages/%s.md' % name, "---\ntitle: L\nstatus: published\ndate: '2026-03-05'\nblocks: " + json.dumps(presets['theme:' + name]['blocks']) + "\n---\n")
    st, _, html = pub.get('/' + name)
    if name.endswith('horizon'): check('the look of the Horizon layout shows its pieces in turn', 'data-hotspots-tour' in html)
    check(name + ' opens, its look found by itself', st == 200 and 'Twig\\Error' not in html and 'Fatal error' not in html and ('look-pieces' in html or 'looks-card' in html), html[:200])

# ---- a collection's page from its ready-made layout, with the look of that collection
write('app/content/taxonomies/collections.yaml', """title: Collections
terms:
  - { id: apella, slug: apella, labels: { el: Apella, en: Apella }, number: 1, tones: { bg: '#e7e9de', surface: '#cdd1bc', deep: '#5c6a4c' } }
  - { id: balos, slug: balos, labels: { el: Balos, en: Balos }, number: 2, image: /uploads/balos.jpg, tones: { bg: '#e3ecea', surface: '#c3d6d3', deep: '#3d6b6d' }, quote: { el: 'Η λιμνοθάλασσα.', en: 'The lagoon.' }, quote_author: Maria Patera }
  - { id: kampos, slug: kampos, labels: { el: Kampos, en: Kampos }, number: 3, tones: { bg: '#f3e5dc', surface: '#e4c7b5', deep: '#96583f' } }
""")
form = next(f for f in root.forms('/admin/theme?tab=archive_layouts') if any(x[0] == 'active_tab' for x in f['fields']))
overrides = {'archive_template[taxonomy:collections]': 'built'}
root.request('/admin/theme', data=[tuple(x) for x in form['fields'] if x[0] not in overrides and x[0] != 'active_tab'] + list(overrides.items()) + [('active_tab', 'archive_layouts')])
st, _, edit = root.get('/admin/theme?archive_template=taxonomy%3Acollections')
data = json.loads(re.search(r'id="block-editor-data"[^>]*>(.*?)</script>', edit, re.S).group(1))
stored = data['blocks'] if isinstance(data['blocks'], list) else data['blocks'].get('default', [])
check('a collection starts from the chapter, the chips, the pieces, the look and the next chapter', [b['type'] for b in stored][:7] == ['divider', 'archive-title', 'filter-bar', 'result-count', 'entry-list', 'shop-the-look', 'next-term'], [b['type'] for b in stored])
check('and its editor knows the layout made for it', 'archive-title' in {d['type'] for d in data['definitions']} and any(p['id'] == 'theme:page-shop-collection' for p in data['presets']))
st, _, html = pub.get('/collections/balos')
check('the collection\'s page shows the look that has one of its pieces', st == 200 and 'look-pieces' in html and 'ring00000000000a' in html, str(st) + html[:200])

# ---- Shop the look
st, _, html = pub.get('/the-look')
check('Shop the look: the look\'s pieces, the total, Add the look', st == 200 and 'look-pieces' in html and 'name="items[0][product]" value="ring00000000000a"' in html and 'name="items[0][variant]" value="gold"' in html and '€190' in html, re.findall(r'look-total[^<]*<span>[^<]*</span><strong>[^<]*', html))
check('and the Looks block: 2 pieces', 'looks-card' in html and '2 κομμάτια' in html)
st, _, body = pub.request('/_shop/cart', data={'items[0][product]': 'ring00000000000a', 'items[0][variant]': 'gold', 'items[1][product]': 'scarf0000000000a', 'items[1][variant]': ''}, headers=ORIGIN)
check('Add the look puts both in the cart', st == 200 and json.loads(body)['count'] == 2, body[:200])

# ---- limits for anonymous visitors (audit S4, S11): reached, refused with the same answer, free again after the window
def mails_to(address):
    return db("select count(*) from email_logs where recipient = ?", (address,))[0][0]

def age_limits():
    db("update action_limits set at = at - 7200")

def flash_of(client, hdr):
    st, _, html = client.get(local(hdr.get('Location')))
    m = re.search(r'role="(?:status|alert)"[^>]*>(.*?)</', html, re.S)
    return re.sub(r'\s+', ' ', m.group(1)).strip() if m else html[:300]

signup_pick = lambda f: (f['attrs'].get('action') or '').endswith('/signup')
forgot_pick = lambda f: (f['attrs'].get('action') or '').endswith('/forgot')
root.submit('/admin/shop-settings?tab=accounts', has_field('tab'), {'verify': '1'})
db("delete from action_limits")
fresh = Client()
st, hdr, _ = fresh.submit('/account', signup_pick, {'name': 'Nikos', 'email': 'nikos@example.test', 'password': 'a long password'})
new_answer = flash_of(fresh, hdr)
before = mails_to('eleni@example.test')
taken = Client()
st, hdr, _ = taken.submit('/account', signup_pick, {'name': 'Someone', 'email': 'eleni@example.test', 'password': 'another long one'})
taken_answer = flash_of(taken, hdr)
check('sign-up with an address that has an account answers as a new one does', new_answer.replace('nikos@', 'X@') == taken_answer.replace('eleni@', 'X@') and 'Στείλαμε σύνδεσμο' in taken_answer, (new_answer, taken_answer))
check('and the owner is mailed a way in instead; the account is not changed', mails_to('eleni@example.test') == before + 1 and 'έχετε ήδη λογαριασμό' in db("select subject from email_logs where recipient = 'eleni@example.test' order by id desc limit 1")[0][0] and db("select name from shop_customers where email = 'eleni@example.test'")[0][0] == 'Eleni', db("select subject from email_logs where recipient = 'eleni@example.test' order by id desc limit 1"))
check('nikos was made, not signed in, waiting to confirm', db("select verified_at from shop_customers where email = 'nikos@example.test'") == [(None,)])
root.submit('/admin/shop-settings?tab=accounts', has_field('tab'), {'verify': ''})

# forgot password, by the email asked for: three an hour
db("delete from action_limits")
asker = Client()
before = mails_to('nikos@example.test')
answers = set()
for i in range(4):
    st, hdr, _ = asker.submit('/account/forgot', forgot_pick, {'email': 'nikos@example.test'})
    answers.add(flash_of(asker, hdr))
check('forgot password: three links to one email in an hour, the fourth not sent', mails_to('nikos@example.test') == before + 3, mails_to('nikos@example.test') - before)
check('with the same answer each time', len(answers) == 1 and 'Αν υπάρχει λογαριασμός' in answers.pop(), answers)
age_limits()
asker.submit('/account/forgot', forgot_pick, {'email': 'nikos@example.test'})
check('an hour later, sent again', mails_to('nikos@example.test') == before + 4)

# by the address asking: six an hour, whatever the emails
db("delete from action_limits")
for i in range(6):
    asker.submit('/account/forgot', forgot_pick, {'email': 'nobody%d@example.test' % i})
before = mails_to('nikos@example.test')
asker.submit('/account/forgot', forgot_pick, {'email': 'nikos@example.test'})
check('one address asking for six emails: the seventh is not sent', mails_to('nikos@example.test') == before)
st, hdr, _ = Client().submit('/account', signup_pick, {'name': 'Late', 'email': 'late@example.test', 'password': 'a long password'})
check('nor is a sign-up from it made, though it answers as one', db("select count(*) from shop_customers where email = 'late@example.test'")[0][0] == 0 and mails_to('late@example.test') == 0)
age_limits()
asker.submit('/account/forgot', forgot_pick, {'email': 'nikos@example.test'})
check('an hour later, free again', mails_to('nikos@example.test') == before + 1)

# the confirmation again, for a signed-in customer not confirmed yet
db("delete from action_limits")
before = mails_to('eleni@example.test')
for i in range(4):
    shopper.submit('/account', lambda f: (f['attrs'].get('action') or '').endswith('/verify-again'), {})
check('verify again: three an hour, the fourth not sent', mails_to('eleni@example.test') == before + 3, mails_to('eleni@example.test') - before)
age_limits()
shopper.submit('/account', lambda f: (f['attrs'].get('action') or '').endswith('/verify-again'), {})
check('an hour later, sent again', mails_to('eleni@example.test') == before + 4)

# orders: Shop settings' number an hour from one address
root.submit('/admin/shop-settings?tab=general', has_field('order_prefix'), {'orders_per_hour': '2'})
st, _, html = root.get('/admin/shop-settings?tab=general')
check('the general tab keeps the order limits', 'name="orders_per_hour" value="2"' in html and 'name="unpaid_holds" value="3"' in html)
db("delete from action_limits")
def guest_order(email):
    buyer = Client()
    buyer.request('/_shop/cart', data={'product': 'scarf0000000000a', 'quantity': '1'}, headers=ORIGIN)
    st, _, html = buyer.get('/checkout')
    picked = re.search(r'name="method" value="([a-z0-9]+)" checked', html).group(1)
    data = {'email': email, 'billing[first_name]': 'G', 'billing[last_name]': 'Uest', 'billing[address]': 'Athinas 2', 'billing[city]': 'Athens', 'billing[postcode]': '10551', 'billing[country]': 'GR', 'billing[phone]': '210', 'payment': 'cod', 'method': picked, 'terms': '1'}
    return buyer.submit('/checkout', has_field('email'), data, button=('place', '1'))
placed = [guest_order('g%d@example.test' % i)[0] for i in range(2)]
st, _, html = guest_order('g2@example.test')
check('two orders an hour from one address; the third is refused, with why', placed == [303, 303] and st == 200 and 'Πολλές παραγγελίες' in html and db("select count(*) from shop_orders where email = 'g2@example.test'")[0][0] == 0, (placed, st))
age_limits()
check('an hour later, it is placed', guest_order('g2@example.test')[0] == 303)
root.submit('/admin/shop-settings?tab=general', has_field('order_prefix'), {'orders_per_hour': '10'})

# ---- a new password signs out the customer's other browsers (S5); a verify link leaves a reset link working (S13)
import hashlib
db("delete from action_limits")
signin_pick = lambda f: (f['attrs'].get('action') or '').endswith('/signin')
reset_pick = lambda f: (f['attrs'].get('action') or '').endswith('/account/reset')
details_pick = lambda f: (f['attrs'].get('action') or '').endswith('/account/details')
here, there = Client(), Client()
for c in (here, there):
    c.submit('/account', signin_pick, {'email': 'eleni@example.test', 'password': 'a long password'})
st, _, html = there.get('/account')
check('two browsers signed in as one customer', 'action="/account/signout"' in html and 'action="/account/signin"' not in html)
link = 'ab' * 24
db("update shop_customers set reset_hash = ?, reset_expires = ? where email = 'eleni@example.test'", (hashlib.sha256(link.encode()).hexdigest(), int(time.time()) + 600))
here.submit('/account', lambda f: (f['attrs'].get('action') or '').endswith('/verify-again'), {})
st, _, html = here.get('/account/reset?token=' + link)
check('a new confirmation link leaves the waiting reset link working', st == 200 and 'name="password"' in html and 'action="/account/reset"' in html, st)
st, hdr, _ = here.submit('/account/reset?token=' + link, reset_pick, {'password': 'a reset password'})
st, _, html = here.get('/account')
check('the reset signs in the browser that used it', 'action="/account/signout"' in html)
st, _, html = there.get('/account')
check('and signs out the other one', 'action="/account/signin"' in html and 'action="/account/signout"' not in html)
there.submit('/account', signin_pick, {'email': 'eleni@example.test', 'password': 'a reset password'})
st, hdr, _ = here.submit('/account', details_pick, {'password': 'a reset password', 'new_password': 'a long password'})
st, _, html = here.get('/account')
check('changing the password in the details keeps that browser signed in', 'action="/account/signout"' in html)
st, _, html = there.get('/account')
check('and signs out the other one too', 'action="/account/signin"' in html)

# ---- robots signing up, and clearing them away
db("delete from action_limits")
root.submit('/admin/shop-settings?tab=accounts', has_field('tab'), {'verify': None})
def signup_now(client, email, more=()):
    token = re.search(r'name="_csrf" value="([0-9a-f]+)"', client.get('/account')[2]).group(1)
    return client.request('/account/signup', data=[('_csrf', token), ('return', 'account'), ('name', 'Bot'), ('email', email), ('password', 'a long password')] + list(more))
known = lambda email: db("select count(*) from shop_customers where email = '%s'" % email)[0][0]
bot = Client()
st, hdr, _ = signup_now(bot, 'bot1@example.test')
check('a sign-up as soon as the page opens is not made, and says to try again', known('bot1@example.test') == 0 and 'πολύ γρήγορα' in flash_of(bot, hdr))
import time as _time
_time.sleep(3.1)
st, hdr, _ = signup_now(bot, 'bot1@example.test', [('website', 'http://spam.test')])
check('one that fills the hidden field is answered as any other, and not made', known('bot1@example.test') == 0 and 'Στείλαμε σύνδεσμο' in flash_of(bot, hdr) and mails_to('bot1@example.test') == 0)
signup_now(bot, 'bot1@example.test')
check('the same browser a little later may', known('bot1@example.test') == 1)
db("insert into shop_customers (email, name, created_at) values ('bot2@example.test', 'B2', 1000), ('bot3@example.test', 'B3', 1000)")
buyer = db("select c.id from shop_customers c join shop_orders o on o.customer_id = c.id limit 1")[0][0]
st, _, html = root.get('/admin/shop-customers?f[]=no_orders&f[]=not_confirmed')
check('the filters find them', st == 200 and all('bot%d@example.test' % i in html for i in (1, 2, 3)) and 'Delete all' in html and 'eleni@example.test' not in html, st)
bulk = lambda f: any(x[0] == 'ids[]' for x in f['fields']) or ('data-confirm' in f['attrs'] and any(x == ['action', 'bulk_delete'] or tuple(x) == ('action', 'bulk_delete') for x in f['fields']) and not any(x[0] == 'all' for x in f['fields']))
bot2 = db("select id from shop_customers where email = 'bot2@example.test'")[0][0]
st, hdr, _ = root.submit('/admin/shop-customers', bulk, {'ids[]': [str(bot2), str(buyer)]})
check('the ticked ones are deleted, but not one with orders', known('bot2@example.test') == 0 and db("select count(*) from shop_customers where id = %d" % buyer)[0][0] == 1 and 'left+alone' in (hdr.get('Location') or ''), hdr.get('Location'))
st, hdr, _ = root.submit('/admin/shop-customers?f[]=no_orders&f[]=not_confirmed', has_field('all'), {})
check('all that match are deleted, the rest stay', known('bot1@example.test') == 0 and known('bot3@example.test') == 0 and known('eleni@example.test') == 1, hdr.get('Location'))
left = db("select count(*) from shop_customers")[0][0]
token = re.search(r'name="_csrf" value="([0-9a-f]+)"', root.get('/admin/shop-customers')[2]).group(1)
root.request('/admin/shop-customers', data=[('_csrf', token), ('action', 'bulk_delete'), ('all', '1'), ('up_to', '99999')])
check('without a filter "all" deletes nobody', db("select count(*) from shop_customers")[0][0] == left)

# ---- an editor
root.submit('/admin/users-edit', has_field('username'), {'username': 'shop_ed2', 'email': 'shop_ed2@example.test', 'display_name': 'shop_ed2', 'role': 'editor', 'status': 'active', 'password': 'Sturdy-pass-99', 'password_confirm': 'Sturdy-pass-99'})
ed = Client(); ed.login('shop_ed2', 'Sturdy-pass-99')
st, _, html = ed.get('/admin')
check('an editor has no Shop group', 'admin/shop-orders' not in html)
st, _, _ = ed.get('/admin/shop-orders')
check('nor the orders\' screen', st in (302, 303, 403), st)

# ---- off
toggle(root, 'products', False)
st, _, _ = pub.get('/cart')
check('with the shop off, /cart is an ordinary address again', st == 404, st)

print('ALL PASSED' if not fails else f'{len(fails)} FAILED')
sys.exit(1 if fails else 0)
