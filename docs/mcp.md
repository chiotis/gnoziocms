# MCP: AI assistants and scheduled jobs

GnozioCMS has an MCP server, so an AI assistant (Claude, ChatGPT) or a job of theirs that runs on a schedule can read and write the site's content as one of its accounts. The plan and what comes next are in `docs/plans/mcp-plan.md`; this file describes what is built.

## Turning it on

**Settings > MCP** (super admin only, `mcp.manage`). It is off until turned on; off, its addresses answer as ordinary pages and no connection works, and connections are kept for when it is on again. The screen shows the address to give the assistant, checks from the browser that the discovery documents answer (a web server that does not pass `/.well-known/` to the site shows a red cross), lists the connections, and makes tokens by hand.

While MCP is on, the two discovery documents are also written as files, `public/.well-known/oauth-protected-resource` and `public/.well-known/oauth-authorization-server` (with a `.htaccess` that gives them their JSON type on Apache), and they are removed when it is turned off. A web server that answers `/.well-known/` itself, as nginx panels such as CloudPanel do for certificates, then serves them without the site. Each visit of the screen writes them again if the site's address changed.

That is enough for Claude and Codex, but not for ChatGPT: nginx sends a file without an extension as `application/octet-stream`, and ChatGPT refuses discovery documents that are not `application/json` ("Couldn't discover OAuth settings"). On nginx add these two blocks before its `location ~ /.well-known` (in CloudPanel: the site's Vhost tab). The first gives the files their type, and passes the addresses to the site when there are no files. The second answers the `/mcp` form of the protected resource, which has no file of its own, from the same file: where the block on port 443 has no PHP and passes pages on with `proxy_pass` (CloudPanel), `/index.php` would reach the site as the address `/index.php` and answer 404.

```nginx
location ^~ /.well-known/oauth- {
    default_type application/json;
    try_files $uri /index.php?$query_string;
}
location = /.well-known/oauth-protected-resource/mcp {
    default_type application/json;
    try_files /.well-known/oauth-protected-resource /index.php?$query_string;
}
```

The installer checks this on nginx once `public/` is the document root and shows the blocks when the type is missing (optional: Continue anyway). It also ends with the blocks as its last instruction, before the admin opens, unless it saw nginx send JSON or the server is Apache or LiteSpeed (which read the `.htaccess`). Behind Varnish or a tunnel its own check often cannot reach the site, so the closing note is what reminds you.

Admin > MCP checks it too: while MCP is on, the screen asks for the two documents and the `/mcp` form of the protected resource from the browser, marks each one that does not answer or is not sent as `application/json`, and then shows these blocks (and the Cloudflare rule below) under Server.

Without access to the vhost, behind Cloudflare: Rules > Transform Rules > Modify Response Header, for `starts_with(http.request.uri.path, "/.well-known/oauth-")`, set `Content-Type` to `application/json`.

The site's address comes from Settings > *Base URL* (`base_url`), or the address of the request when it is empty. It must be the public HTTPS address: tokens are bound to `<address>/mcp`.

## Connecting

- **Claude** (web and desktop): Settings > Connectors > *Add custom connector*, with `https://<site>/mcp`. Claude registers itself, sends you to the consent screen of this admin, and keeps its tokens. For a scheduled job, set the tools it writes with to **Always allow**; otherwise the run stops at the first write, waiting for an approval nobody gives.
- **ChatGPT**: Developer mode, a new app with that address and OAuth.
- **A client that sends its own header** (Claude Code, the API, n8n): *Make a token by hand* in Settings > MCP, then `Authorization: Bearer <token>`. The token is shown once and works for the days chosen (at most 365).

On the consent screen you choose whom the connection **acts as** (yourself, or an automation account from Users > *Add automation account*, which keeps your name out of the history) and untick any permission it should not have. Approving sends you back to the assistant.

## Scopes

| Scope | Allows |
|---|---|
| `content:read` | read entries, terms and what the site offers, drafts included |
| `content:write` | write and edit drafts and scheduled entries |
| `content:publish` | publish, schedule and change published entries |
| `media:write` | add pictures to the media library |
| `terms:write` | add, change and remove the terms of every taxonomy: categories, tags and the site's own (the shop's need the shop scopes) |
| `site:read` | read the menus, redirects, the site's name and tagline, the SEO and Theme settings, and the forms (not what visitors sent) |
| `site:write` | change those (and read them) |
| `shop:read` | read the shop: products with their prices, variants and stock (while the shop is on) |
| `shop:write` | change prices, sales, stock, product categories and collections, and take products off sale (while the shop is on) |
| `shop:delete` | delete products and coupons, remove product categories and collections |
| `shop:orders` | see orders, with customers' names and addresses, and move them along (status, tracking, notes) |

The shop scopes, `terms:write`, `site:read` and `site:write` are unticked on the consent screen and in *Make a token by hand*: a person gives them on purpose.

A tool needs one of its scopes and, on every call, the permission it asks of the account's role at that moment (a role that loses `content.manage` takes it from its connections at once).

## Tools

| Tool | Scope | What it does |
|---|---|---|
| `site_info` | any | the site's name, address, languages, time zone and current time, its content types with their fields (for each: its kind, what it takes, whether MCP may write it, whether it is shared by the translations, the types an entry it points at may be, and a repeater's own fields), its taxonomies, and the connection itself (name, account, scopes, paused, its rules and publications left) |
| `list_entries` | read | entries of a type, newest first, drafts and scheduled included; by language, status, changed since; paged |
| `get_entry` | read | one entry: text in Markdown, status, dates, terms, fields (an entry pointed at as its address, `type/slug`), translations, its `blocks`, `updated_at` |
| `list_blocks` | read | the theme's blocks (type, name, purpose); with `type`, that block's fields, layouts and the fields every block shares |
| `search_entries` | read | the words in title, address or text |
| `list_terms` | read | the terms of a taxonomy, with ids and labels |
| `find_by_source` | read | the entry made earlier for a `source_key` |
| `validate_entry` | write | the arguments of `create_entry`, checked, nothing saved |
| `create_entry` | write | a new entry; `status` (draft, published, scheduled with `publish_at`) is required; `source_key` returns the entry made before for the same source; `translation_of` makes it a translation |
| `update_entry` | write | changes what is given and keeps the rest; `expected_updated_at` refuses a change made meanwhile |

`create_entry`, `update_entry` and `validate_entry` take `blocks`: the whole list of the entry's blocks, in order, each `{type, ...fields}` as `list_blocks` describes them (a `content` block places the text among them; `[]` removes every block). They are checked as strictly as fields: an unknown block, field or option, or a video link that is not YouTube, Vimeo or a video file, is named and nothing is saved. They are kept as the block editor keeps them, Markdown in them checked as in the text.

| `file_entries` | write | files up to 500 entries of one type and language under a term (their other terms stay) or takes them out of it, in one call; every entry is checked first. Published entries need `content:publish`; `shop:write` alone may file products under collections and product categories |
| `add_image_from_url` | media | fetches a picture from a public address (`url`) or a file from the chat (`file`) into the media library, with its alt text, and gives its address for `main_image` or the body |
| `create_term` | terms write, or shop write | adds a term to a taxonomy: names and texts by language, address, parent, picture, texts for search engines; a collection's number, tones (a deep tone hard to read on its background is warned about) and quote. A name the taxonomy already has is refused with the id to use. Gives its id |
| `update_term` | terms write, or shop write | changes what is given and keeps the rest (a language left out keeps its text); a new address keeps the old one working, as in the admin |
| `remove_term` | terms write, or shop delete | removes one, as the admin does: it is taken off the entries filed under it, its terms below move up |
| `get_site_settings`, `update_site_settings` | site | the site's name and tagline (with its address, languages and time zone to read) |
| `get_seo_settings`, `update_seo_settings` | site | the settings of Admin > SEO: titles, the home page's title and description, share picture, crawling, sitemap, feed, identity. An update gives only the parts to change, in the shape `get_seo_settings` gives |
| `list_redirects`, `save_redirect`, `delete_redirect` | site | the redirects: list (words, paged), add or change one (source, target, code, enabled, note), remove one |
| `list_menus`, `get_menu`, `save_menu` | site | the menus and the theme's places for them; a menu's items as a tree; `save_menu` replaces a menu's items (or adds a menu) and may place it (`places`, needs `settings.manage`) |
| `get_theme_settings`, `update_theme_settings` | site | the settings of Admin > Theme by section, each field with its kind, choices and value; an update gives only the fields to change |
| `list_forms`, `get_form`, `save_form` | site | the forms; one form's fields, button, messages and translations; `save_form` changes them or adds a form |
| `generate_main_image` | media | has the site make the entry's main picture in its own house style (Manage > AI publishing) and set it as `main_image`, in the background; takes `brief` (the subject, no style words) and `replace`. `get_entry` shows `image_status` and `image_brief`. Needs an OpenAI key in AI publishing |

| `shop_info` | shop | the currency and VAT rates, a product's fields, the shop's taxonomies with their term ids, and the connection's shop limits (how far a price may move, changes left) |
| `list_products` | shop | products, drafts included, with price, "was" price, sale, variants and stock; filters: category, collection, status, kind, words in title or SKU, stock (out, low, in), on sale; paged |
| `get_product` | shop | one product: what `list_products` gives, plus its entry as `get_entry` gives it, in the language asked |
| `update_prices` | shop write | up to 200 changes: `price` and/or `compare_at_price`, `sale_price` (starts a sale: the current price becomes the "was" price), or `end_sale`; per product or per variant. `dry_run` is the default and returns the table of what would change; `dry_run: false` saves it |
| `archive_product` | shop write | makes a product a draft in every language: off sale, kept with its history, prices and stock |
| `delete_product` | shop delete | deletes a product in every language, as Delete in the admin does: the text stays in the history; visitors of its address go to `redirect_to` (the shop by default, home, none, or an address of the site) |
| `list_orders` | orders | orders, newest first, with status, total, customer, payment, carrier and tracking; filters: status, dates, words in number, email or name; paged; the count in each status |
| `get_order` | orders | one order: lines, money, addresses, payments (read only), the timeline, and the statuses `update_order` can move it to |
| `update_order` | orders | moves an order to on hold, processing, shipped, completed or cancelled along the steps the order screen allows; `carrier`/`tracking` mark it shipped; `note` goes into its timeline; `notify_customer` emails the customer. Never to paid or refunded |
| `sales_summary` | orders or shop | what was sold between two days (30 by default, at most two years): orders, units, sales, discounts, shipping, VAT, refunds, net and the average order, per day, week or month, and the best sellers by product, variant, category or collection. Paid orders count (paid, processing, shipped, completed, refunded with their refund); `include_unpaid` adds those on hold or waiting. Names no customer; needs `shop.orders` |
| `list_coupons` | shop | the coupons with their rules and uses |
| `save_coupon` | shop write | makes a coupon or changes the one with this code (what is given changes, the rest stays); `new_code` renames it; products by address, collections by id |
| `delete_coupon` | shop delete | deletes a coupon |
| `set_stock` | shop write | up to 200 changes: `on_hand`, or `adjust` (+/-, in one statement, so an order placed meanwhile is not lost); a product with variants needs the variant; `dry_run` optional |

The read tools need `content.manage` on the account (they show drafts). Writing needs `content.manage`; published and scheduled entries, and changing them, need `content:publish` too. `add_image_from_url` and `generate_main_image` need `media:write` and `media.manage`; `create_entry` and `update_entry` take `image_brief`, the subject a picture made by the site will show; `main_image` takes a picture of the library (one added this way, or any other).

**Terms** (`src/McpTerms.php`) need `taxonomies.manage` and save through the admin's own taxonomy save, so renamed addresses, menus and entries filed under a removed term are handled as there. Categories, tags and the site's own taxonomies need `terms:write`. The shop's product categories and collections need the shop on and `shop:write` (`shop:delete` to remove one), and count towards the connection's shop changes.

**The site** (`src/McpSite.php`). Each part needs the permission its admin screen needs: `settings.manage` (the site's name), `theme.manage` (Theme settings), `seo.manage`, `redirects.manage`, `menus.manage`, `forms.manage`. Every change goes through the screen's own checks, every problem is named at once and nothing is saved while there is one; a change is in the activity log with the connection's name, and the page cache is emptied. A Theme setting or SEO setting left out stays as it is (a switch is never turned off by being left out). What could be used against the site's visitors or its owner stays with a person in the admin:

- a redirect to another website (a redirect's target must be an address of the site);
- where a form's emails go, its auto-reply, where it sends people after sending, whether it keeps what is sent, and what visitors sent (none of it is read or written; a new form sends no emails until a person sets them);
- the codes that prove who owns the site (Admin > SEO > Verification);
- Theme settings that are lists, links or galleries, the site's address, languages, limits, mail, backups and keys.

**The shop** (`src/McpShop.php`, `docs/plans/mcp-shop-plan.md`). Its tools are listed only while the shop is on, and need `shop.manage`, as the product editor does; `create_entry`, `update_entry` and the other entry tools need it too for the types `products` and `looks`. Its categories and collections are changed with the term tools above. Products themselves are entries of the type `products`, made and changed with `create_entry` and `update_entry`; `update_prices` and `set_stock` are the batch tools. Prices and stock are written as the admin writes them: the history keeps each change, prices reach every translation, and a published product's price can change without `content:publish`. Every problem in a batch is named at once and nothing is saved while there is one. Two rules of the connection (Settings > MCP, shown with `shop:write`) hold whatever the job asks:

**Orders** (`src/McpShopOrders.php`) hold shoppers' personal data: they need `shop:orders` and the account's `shop.orders`, and coupons need `shop.manage`. An order changes through the order screen's own actions, so stock, coupons, the customer's email and the timeline follow as there (a cancelled order gives its stock back). Money stays with a person: an order is never marked paid or refunded through MCP, and refunds are made in the admin.

- **Price limit:** a price (the product's or a variant's) may move at most this far in one change, 50% by default; 0 means no limit. It applies to `update_entry` too. A price set where there was none is not a move.
- **Shop changes in 24 hours:** each product whose prices change, each row of stock set, each category or collection added, changed or removed, each product archived or deleted, each order moved or noted and each coupon saved or deleted counts; 500 by default.

**Pictures from an address** (`src/SafeHttp.php`). The address is someone else's choice, so it never reaches the site's own network: http or https on ports 80 and 443 only, no name and password in it, every address its host resolves to must be public (private, loopback, link-local, carrier-grade NAT, documentation, multicast and reserved ranges are refused, IPv6 too), the connection goes to the very address that was checked, at most 3 redirects, each checked the same way, no cookies, 10 MB and 15 seconds. What arrives is kept only if its first bytes are a JPEG, PNG, WebP, GIF or AVIF the site takes, and only if the storage limit leaves room. The picture's id is its fingerprint, so the same picture fetched again (from any address) is the one already kept. Alt text is required; the uploader is the account and the connection.

**Pictures from the chat.** A picture the assistant made or was given is a file, not an address. The tool's `file` argument takes it as `{download_url, file_id, mime_type, file_name}`, and `_meta["openai/fileParams"]` tells ChatGPT to fill that argument with the chat's file (Apps SDK); other clients ignore it. The site fetches `download_url` with the same checks as `url`, and names the picture after `file_name`. A `file` without a `download_url` (a bare file id) is refused, since the site cannot fetch it. Base64 is not taken: a request is at most 1 MB, and a model would have to write the picture out character by character.

**Strict writes.** The job cannot see the page, so nothing it sends is quietly fixed: an unknown argument, type, language, taxonomy, term or field, a value a field does not take (a select's other options are named), a date that is not `YYYY-MM-DD` and a scheduled entry without `publish_at` are errors, all of them at once, in sentences that say what to send instead. Text is Markdown; HTML is shown as text and the result says so. Every kind of field can be written except video, file, location, link, icon and tone, which a person sets in the admin:

- a **decimal** (a price) takes a number; one outside the field's minimum or maximum is refused, not moved into range;
- an **image** takes a picture of the media library, as the path (or full address) `add_image_from_url` gave; a **gallery** takes a list of them, in order, and replaces the old list;
- a **relation** takes the address of an entry, `type/slug`, or a list of them; it is kept by the entry's id, as the admin keeps it, so it survives a change of address;
- a **repeater** takes the whole list of rows, each an object of its fields, checked one by one (`parts[2].price` names the place of a problem); rows replace the old ones, so a job sends every row it keeps;
- `""` or `[]` clears a field.

A field marked `shared` (a product's price, its variants) has one value for every translation: writing it in one language changes it in all, as a save in the admin does. New terms are added by a person.

**What is written.** Every save goes through the admin's own editor code (address from the title, translations, index, history, redirects). A new entry gets `generated_by: <connection>` (shown in the admin, marked *MCP* in the content list) and the connection's byline as `author` unless the job gives one. The history names the account and the connection. Each publication or scheduling leaves a notification in the admin, and the caches are emptied as after a save.

## Rules of a connection

Each connection in Settings > MCP has **Rules**: the content types and languages it may write (none ticked: all), how many entries it may publish or schedule in 24 hours (10 by default, 0 for no limit) and the byline for new entries. A draft is never counted. `site_info` tells the job its rules and what is left of today's limit.

## The protocol

- `POST /mcp`: Streamable HTTP without a session, one JSON-RPC message per request (no batches), `Content-Type: application/json`, at most 1 MB. Protocol versions `2025-06-18` and `2025-03-26`. A notification gets `202`. `GET` gets `405`.
- No token or a bad one: `401` with `WWW-Authenticate: Bearer resource_metadata="<site>/.well-known/oauth-protected-resource"`.
- Discovery: `/.well-known/oauth-protected-resource` (also with `/mcp`) and `/.well-known/oauth-authorization-server`.
- OAuth 2.1: registration `POST /_mcp/register` (public clients, HTTPS redirect addresses, or http on localhost), authorization `/admin/mcp-authorize` (S256 PKCE only, `resource` must be the endpoint), tokens `POST /_mcp/token` (`authorization_code`, `refresh_token`). The OAuth endpoints are under `/_mcp/` so they never take the address of a page.
- Lifetimes: codes 5 minutes and once; access tokens 1 hour; refresh tokens 90 days, rotated on each use, the replaced one still good for 60 seconds so two refreshes at once do not end the connection. Settings > MCP marks a connection that ends within a week.
- Limits: 300 requests a minute per address and 120 per token at `/mcp`; 60 token requests per 10 minutes and 20 registrations an hour per address. Over a limit: `429` with `Retry-After`.
- A request with an `Origin` other than the site's is refused (`403`).
- Errors of a tool are a result with `isError: true` and a sentence the model can act on.

## What is kept

Tables of the system database (`SystemDatabase::createMcpTables`): `mcp_clients`, `mcp_codes`, `mcp_connections` (the account it acts as, who approved it, scopes, paused, removed), `mcp_tokens` (hashes only), `mcp_rate_limits`, `mcp_sources` (the entry made for each `source_key`) and `mcp_publications` (for the daily limit). Old codes, tokens and counters are cleaned as new tokens are made. Every call, refusal and change is in the activity log as `mcp.*`.

## Code and tests

`src/McpStore.php` (tables), `src/McpOAuth.php` (OAuth), `src/McpServer.php` (the endpoint, `site_info`), `src/McpContent.php` (the content tools), `src/McpTerms.php` (terms), `src/McpSite.php` (menus, redirects, the site's name, SEO and Theme settings, forms), `src/SafeHttp.php` (fetching pictures), `src/McpAdmin.php` (the screen), `App::handleMcp`, `App::handleMcpAuthorize`, `admin/templates/mcp.twig`, `admin/templates/mcp-authorize.twig`. Tests: `tests/unit/mcp.php`, `tests/unit/mcp-images.php`, `tests/http/mcp_oauth_test.py`, `tests/http/mcp_tools_test.py`, `tests/http/mcp_site_test.py`. Security notes: `docs/security.md` (*MCP*).
