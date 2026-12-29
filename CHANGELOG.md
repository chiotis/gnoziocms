# Changelog

## 0.1.363 — 2026-12-29 — Backups every hour, 6 hours or 12 hours
- **Backups > Settings > Frequency** has three more choices: **Every hour**, **Every 6 hours** and **Every 12 hours**. They need the cron job every 5 minutes to keep their times; without it a backup waits for the next visit.
- With one of them chosen, the screen says how far back the number of backups kept reaches (20 hourly ones: 20 hours). Each backup is a full copy of the site, so check the disk space, and raise *Backups to keep* to go further back.
- The system check shows the time of the last backup for these schedules, and says *overdue* after three missed in a row.
- Omni reports can carry the new values `hourly`, `every_6_hours` and `every_12_hours` (`docs/omni-protocol.md`).
- Tests: `backup-manager`, `site-settings`, `omni-report` (unit), `backup_schedule` (HTTP).

## 0.1.362 — 2026-12-23 — Fake customer accounts and form spam
- **Shop > Customers:** filters for accounts that never ordered, never signed in or are not confirmed, and bulk delete: the ticked ones, or all that match. An account with an order or a subscription is always left alone.
- **WooCommerce import:** says how many customers never ordered and can leave them out (`--only-customers-with-orders` in the command). The import screen has the phpMyAdmin query that gives exact counts; without its `orders` column, whoever has a billing address or phone counts as a customer.
- **Sign-up:** a hidden trap field and a 3-second minimum against robots. *Confirm the email address* is on in new shops; shops already running keep what they had (Shop settings > Accounts). A new sign-up that nobody confirms within 7 days and that has no orders is removed. Accounts from before this version, and imported ones, are never removed by themselves.
- **Forms:** the wait between two messages goes by the visitor's IP address as well as their session. A spam filter (on by default, a switch on each form) puts suspicious messages in a new **Spam** tab under Submissions, with the reason. They are not emailed, do not count as goals, can be moved to the inbox and are deleted after 30 days.
- Themes with their own form template: send the hidden field `form_shown` to take part in the check of how fast a form was sent (`docs/forms.md`).
- Tests: `form-spam`, `shop-fake-accounts` (unit), `form_logic`, `shop_checkout` (HTTP).

## 0.1.361 — 2026-12-23 — Email log: send an email again
- **Logs > Email:** an email's page has **Send again**. After a confirmation the email goes to the same people, from the site's sender address of now, and is logged as an email of its own; the two link to each other. Pressed twice within 30 seconds, it goes once.
- **Private links and attachments:** an email that has them keeps its original encrypted (the key, `storage/key`, is in no backup), opened only to send it again and removed with the log's copy after 30 days.
- **Not sent, with the reason shown:** password reset and address confirmation emails, whose links work once and for a short time; downloads that expired or were used up; attachments no longer on the site; emails logged before this version that had private links or attachments.
- The *Email log* permission now also covers sending again.
- Tests: `email-resend` (unit), `logs`, `shop_emails` (HTTP).

## 0.1.360 — 2026-12-22 — Email log: a full preview of each email
- **Logs > Email:** an email opens on its own page. It shows the message as it arrived, at a desktop's or a phone's width, with its plain text and HTML source, and how it was delivered: the provider's answer, the message ID, every address, the attachments' names, and the reason when it failed. The search also reads what emails say.
- **Privacy:** the keys in private links (password reset, a guest's order, a download) are hidden in the log's copy, and the preview runs no scripts. The copy is kept 30 days (`retention: email_content_days` in `settings.yaml`, `0` keeps none) and the row 90 as before. Deleting a shop customer empties the copies of the emails sent to them.
- Emails sent before this version have no copy to show.
- Tests: `email-copy`, `log-retention` (unit), `logs`, `shop_emails` (HTTP).

## 0.1.359 — 2026-12-22 — MCP: nginx block for the /mcp discovery address
- **Admin > MCP:** the warning shown when ChatGPT cannot connect now has a second nginx block, for `/.well-known/oauth-protected-resource/mcp`. On CloudPanel, whose server block on port 443 passes pages on instead of running PHP, the first block alone left that address answering 404. Where the first block is already in the vhost, add only the second.
- The installer and `docs/mcp.md` show the same two blocks.
- Tests: `mcp_oauth` (HTTP).

## 0.1.358 — 2026-12-22 — Cardlink: same-day refunds and slow IRIS payments
From a comparison with Cardlink's documentation and its WooCommerce plugin 1.1.3.
- **Same-day refunds:** a payment refunded on its own day is voided, and the bank answers a void it made with the status AUTHORIZED. The shop read that as a refusal and said the refund failed although the money went back; it now records the refund.
- **Slow payments:** when the time to pay runs out while the bank says the payment is still going on (IRIS gives the customer 30 minutes), the order is no longer cancelled. It is asked about again every ten minutes until an hour after that payment began, then let go with a note to check the bank's back office. A payment whose time ran out at the bank ends at once.
- **IRIS refunds:** Cardlink cannot refund IRIS payments. The order's screen says so, instead of offering a refund that the bank would refuse: send the money back by bank transfer, then mark the order refunded.
- Tests: `shop-cardlink` (unit), `shop_cardlink` (HTTP).

## 0.1.357 — 2026-12-22 — Product page: the button says Sold out
- **Product summary:** with nothing left in stock, the add-to-cart button now says **Sold out** (Εξαντλήθηκε) instead of its usual words, also when the block has its own button label. For a product with options the words follow the chosen one. Before, the button was only greyed out and the small stock line alone said why.
- Tests: `shop-catalogue` (unit).

## 0.1.356 — 2026-12-16 — New block: PDF
- **New block: PDF** (Media). Shows a PDF on the page in the browser's own viewer: a menu, a brochure, a report. Pick the file from the Library, whose picker now offers only PDFs for it. *Viewer with a bar* names the file (its name when no title is given) with its size and has **Open** (a new tab) and **Download**; *Viewer only* is the viewer alone. It can open at a chosen page; in the Design tab the height (60% or 85% of the screen, or a whole A4 page), the browser's PDF toolbar and *Offer the file for download*. Phones that cannot show a PDF on a page (most Android phones) get the *Picture for phones* with Open and Download buttons instead. A file that is not a PDF leaves the block empty. A PDF on another site shows only if that site allows it.
- Tests: `blocks_pack` (HTTP).

## 0.1.355 — 2026-12-16 — Cardlink: field limits, authorised payments on hold, IRIS and installments on the order
The second part of the Eurobank (Worldline) review: the shop now follows the rest of Cardlink's protocol.
- **Field limits:** paying with Cardlink, the checkout asks for a street and a city of at most 50 characters and an email of at most 64, the acquirers' limits, and marks the field that is too long. Before, they were cut off silently on the way to the bank. Other ways to pay are unchanged.
- **AUTHORIZED payments** (the bank holds the money but has not taken it) put the order **on hold** instead of leaving it waiting, so it is never let go when its time to pay runs out. The order notes to capture the payment in the bank's back office; marking the order paid then counts the payment as paid, so it can be refunded from the order's screen. The status lookup does the same when no answer came.
- **How it was paid:** the bank's payment method (IRIS, or the card's brand) and the installments the customer chose are kept on the order and shown on the order's page, in its emails and on the admin order screen.
- **Check connection** passes only when the bank answers with its own "no such order", which it gives only after accepting the Merchant ID and the digest. Maintenance, errors, an empty answer or one signed with another secret are reported with what the bank said, not passed.
- Tests: `shop-cardlink` (unit), `shop_cardlink` (HTTP).

## 0.1.354 — 2026-12-16 — Cardlink: payment confirmations, lookups and refunds checked strictly
From a review of the Eurobank (Worldline) integration. The payment request was already right; what the shop believes afterwards is now checked as strictly as the spec allows.
- **Answers from the bank** (`/_shop/pay/cardlink/confirm` and `/cancel`) are believed only in the exact form of Cardlink's response: only its fields, each once, in the spec's order, with version 2, the merchant, the order id, a status the bank sends, the amount, EUR, and `paymentTotal` for a payment. The digest covers the values and not the names, so before this the signed form the shop sends to the bank could be posted back with its fields renamed (a value the customer typed, such as the address, as the status) and mark an unpaid order paid. The payment method (card or IRIS) is noted with the payment.
- **An answer that is not believed** now gets a plain page (400) that names no order and links to none. Before, it sent the visitor to the order's private page with its key. The order still notes the answer it ignored.
- **The status lookup** (an order whose customer never came back) reads every transaction the bank lists, refuses an answer about another order id or without EUR, and does not count an order as paid when the bank also lists money given back. Two payments listed under one order id are noted on the order.
- **Refunds** count as done only with an answer signed with the shared secret and for the order's id. An answer that never came (a timeout) or cannot be believed is reported as "outcome not known: look in the bank's back office", and no void is sent after it. Before, a timeout on a full refund on the day of the payment sent a void at once.
- **Paid twice:** when a second attempt of the same order is also paid (two tabs, Pay now after a late answer), or another transaction comes for a payment already paid, the order's history says so and the order screen shows a red line under Payments: refund the extra payment.
- Tests: `shop-cardlink` (unit), `shop_cardlink` (HTTP).

## 0.1.353 — 2026-12-02 — Theme › Enhancements moves under Theme options
- **Theme > Enhancements** is now listed under the **Theme options** group, after Social profiles, instead of in a group of its own. Nothing else changes.
- Tests: `theme_page` (HTTP).

## 0.1.352 — 2026-12-02 — Theme › Enhancements: smooth scrolling
- **Theme > Enhancements** is a new section, in a group of its own, for effects on the public site. Each effect is off until it is turned on, and none runs for a visitor whose device asks for less motion.
- Its first effect is **Smooth scrolling** (off by default), with a short, medium or long **glide**: scrolling the page with a mouse wheel eases to a stop instead of jumping in steps. The script (`themes/default/assets/js/smooth-scroll.js`) is loaded only while it is on. Touch, keys, the scroll bar, zooming, sideways scrolling, boxes that scroll on their own (menus, tables, maps, text areas, anything marked `data-native-scroll`) and an open phone menu keep the browser's own scrolling, and any other input stops a glide.
- Tests: `smooth-scroll` (JS), `theme_page` (HTTP).

## 0.1.351 — 2026-12-02 — Admin › MCP warns when ChatGPT cannot read the discovery documents
- **Admin > MCP** already fetched the two discovery documents from the browser, but only checked that they could be read, so a server that sent them as `application/octet-stream` looked fine. That is what nginx does when it serves `/.well-known/` itself (CloudPanel and other panels), and ChatGPT then stops at "Couldn't discover OAuth settings" while Claude and Codex connect. The screen now also checks that each is sent as `application/json`, and checks the `/mcp` form of the protected resource too. When one fails, it is marked with the reason, and a box under Server shows the nginx block from docs/mcp.md to add before `location ~ /.well-known`, plus the Cloudflare Transform Rule for when the vhost cannot be changed.
- Tests: `mcp_oauth` (HTTP).

## 0.1.350 — 2026-11-30 — Always use HTTPS now redirects plain HTTP to HTTPS
- **Settings > General > Always use HTTPS** used to send only the HSTS header, which search engines ignore: Google fetched the `http://` address, got the page with a canonical link to HTTPS, and listed it as "Alternate page with proper canonical tag". With the setting on, a visit over plain HTTP now gets a permanent redirect to the same host (without its port), path and query over HTTPS: 301 for GET and HEAD, 308 for forms, `Cache-Control: no-store` so no cache in front mixes HTTP and HTTPS up.
- No redirect loops behind a proxy: there is no redirect when the request is on HTTPS (directly, or a trusted proxy says so), or when anything in front says the visitor came over HTTPS (`X-Forwarded-Proto`, Cloudflare's `CF-Visitor`, `X-Forwarded-Ssl`, `Front-End-Https`), even a proxy that is not in Trusted proxies, such as Cloudflare in Flexible mode. Those headers only hold the redirect back; they never make a request count as secure.
- `/.well-known/acme-challenge/` stays on plain HTTP, so certificates can renew.
- Tests: `request-origin` (unit), `request_trust` (HTTP).

## 0.1.349 — 2026-11-27 — Settings › Cache: how long pages are kept, refreshing only what changed, and building the cache
- **Keep each page for** sets how long the built-in cache uses a page before making it again: 5 minutes to 1 week, 10 minutes until it is set. Changes saved in the admin still show at once, so a long time is safe; a short one only matters for files changed on the server outside the admin.
- **Refresh only what changed** (on): saving a post or a page drops only its own page and the pages made from it: lists of its type (home page blocks, the archive, term pages, related entries, feeds, the sitemap), pages that show it through a relation, and its translations' language links. Every other page stays ready. Each kept page remembers what it was made from (`CacheTags`); a save stamps what it wrote, and a page made before that stamp is neither sent nor kept. Deleting an entry or changing its address, saving a form, and any other change saved in the admin still clear every page. MCP saves and AI publishing's status and main picture work the same way.
- **Build cleared pages again at once** (on): after a save or *Clear cache now*, once the response is sent, the site opens the pages it just cleared (the home pages first, then the newest, at most 50, for at most a minute), on this server first and through the public address otherwise. It needs PHP-FPM or LiteSpeed; the screen says when the server cannot.
- **Build cache now** opens every public page once from the browser, without the sign-in (home pages, lists, every published entry, term pages, the sitemap), three at a time, with a progress line and Stop, and says how many it built, how many were already ready and how many are never kept.
- Searches, filters, the shop's cart, checkout and accounts, forms and anyone signed in are still never kept. The Cache section has directions for each control. `docs/varnish.md` and the skill describe them.
- Tests: `page-cache` (unit), `page_cache` (HTTP).

## 0.1.348 — 2026-11-26 — Settings › Cache: the built-in page cache and Varnish in one section, with directions
- The page cache moves from **System** to its own **Settings › Cache** section (System group of the Settings list, `settings.manage`). System keeps a short card that links to it.
- **Cache status** says whether the built-in cache is on (pages kept and their size), which Varnish the site found, and what visitors get now. **Clear cache now** empties the built-in copies, asks the Varnish to drop the site's pages (and says what it answered: 200, 405 or no answer), and makes the compiled templates again.
- **Built-in page cache** comes first, because most hosts have no Varnish. It has the switch, a warning when a Varnish already does the job or the Base URL is missing, when to use it, what is and is not kept, the 10-minute freshness limit and how to check `X-Page-Cache`.
- **Varnish in front of the site** has the address and how to set it up (the VCL purge rule, trusted proxies, testing with Clear cache now) and what it must not keep. On CloudPanel it explains that there is nothing to set up.
- The switches are saved with the Settings form. A wrong Varnish address comes back to the Cache section with an error.
- Tests: `page_cache` and `settings_nav` (HTTP).

## 0.1.347 — 2026-11-26 — SVG uploads header: in the installer, a fix seen at once, and the nginx lines for CloudPanel
- **System > Status › SVG uploads header** asks for its test drawing with a query string no cache has seen, so a CDN (Cloudflare) that keeps the file with its old headers no longer hides a fixed server, and a warning is looked at again after ten minutes instead of a day. An ok answer is still kept a day.
- `docs/security.md` has the uploads lines for CloudPanel (no PHP in the block on port 443, so `try_files … /index.php` would break picture variants), where to put them, how to reload nginx, and to purge the CDN's cache afterwards.
- **The installer** asks an nginx site for the same test drawing when the document root is set and, unless the header comes back, lists the uploads block on its closing page (CloudPanel-safe, with where to put it and the CDN purge), next to the cron job and the block for ChatGPT. Apache needs nothing: it reads `public/uploads/.htaccess`.
- Tests: `system-status` (unit), `installer` (HTTP).

## 0.1.346 — 2026-11-26 — Reading width for plain text too
- **Theme > Layout and spacing > Reading width** now also holds the text of a post or page that has only the plain editor's text and no sidebar, centred as the blocks are. Before, it changed only pages with blocks. Left blank, the text still takes the container's whole width, as since 0.1.304. Block pages and pages with a sidebar are as before.

## 0.1.345 — 2026-11-24 — Search: an index, tolerance for typos, filters for places
- Search keeps its words in a SQLite index (`storage/cache/search/index.sqlite`, disposable, not in backups) and reads only the entries that can match. The old cache (a 16 MB file per type and language) was full at about 1,000 entries, after which every search extracted the rest again. Measured on entries of about 600 words: 3,000 entries 0.3 s a search (before 0.8 s), 10,000 entries 0.7 s (before 3 s). Visibility is still decided by the repository, so results are the same as before.
- Tolerance for typos: a word of five or more letters that is nowhere on the site also finds the site's words one letter away (two from nine letters; two neighbours swapped count as one). «ξενοδοχιο» finds «Ξενοδοχείο». They rank below the word as typed and its other forms, and the page says which words it included. A word on the site is never corrected; numbers and short words are not either.
- Filters for places: when the results include places, the search page offers Area (the `area` field) and Category (a parent includes its children), each with counts that follow the other filters, as `area=` and `category=`.
- Tests: `search-typos` (new), `search`, `search-document` (unit); `geo` (HTTP).

## 0.1.344 — 2026-11-24 — Import tools for every importer: a dry-run preview, one row undone, a stopped import resumed
- The dry run of the WordPress, WooCommerce and CSV imports says of each row whether it is new, would change (with the lines added and removed), would stay the same or is left out; `import-wordpress` writes it to `out/preview.txt` with the changed lines, and the WooCommerce screen shows it per product.
- Every import is kept as a run in `storage/import/runs/` (the 30 newest): each file it wrote, and a copy of the file it replaced. Admin › Imports lists the runs and undoes one row: the old file comes back, or the new one goes. A file edited since the import is undone only when asked again; a product needs `shop.manage`.
- An import that stopped goes on where it was: `--resume` on `import-wordpress` and `import-woocommerce`, and *Go on with the import* on the WooCommerce screen. Rows already written are skipped.
- Tests: `import-runs` (new), `wordpress-import`, `woocommerce-import`, `content-csv` (unit); `import` (HTTP).

## 0.1.343 — 2026-11-24 — Forms: show only when, steps, a rating, archived submissions and two looks
- A field, heading, paragraph or step can carry `condition: {field, op, value}` (is, not, filled, empty): it is shown only while that field's answer meets the test. The builder has "Show only when…" on each card, renames follow into conditions, and removing a field clears them. The server decides again from what was sent (`FormConditions`): hidden fields are not checked, kept or emailed.
- A `step` field splits a form into steps with progress, Back and Next (`form-logic.js`, loaded only where needed). Next checks the step's required fields, a step hidden by its condition is skipped, and after a server error the step with it is opened. Without JavaScript every step is shown.
- A `rating` field of 2 to 10 stars (default 5), shown as "4 / 5" on the Submissions screen and in emails. The Feedback template uses it.
- Submissions can be archived and restored, one or several at a time, with Inbox and Archived views, a CSV export of the archive and an archived count on the Forms list.
- A form's Settings offer the compact or stacked look (`style`). MCP `save_form`/`get_form` take and return `style`, `condition`, `step` and `rating`.
- Tests: `form-logic` (unit, HTTP and JS, new), `form-fields`.

## 0.1.342 — 2026-11-24 — Settings, Shop settings, SEO and AI publishing in the Theme's field rows
- **Settings**, **Shop settings**, **SEO** and **AI publishing** lay out their fields as the Theme sections do: the label in a column on the left, the control on the right with its help under it, checkboxes under the controls, compact boxes (numbers short, lists at most 20rem, texts at most 32rem). On a phone the rows stack.
- Settings: the storage limit and its unit are one row and Used now another; picture quality and the kinds of file allowed are small cards beside their label; Google Sign-In is a checkbox like the Theme's. The card headings lose the line under them, as on Theme.
- Shop settings: General, Payments, Accounts, Emails and Marketing. The shipping zones, Product details sections and the email texts stay as they were (they are editors, not rows).
- AI publishing: Instructions, every card of a schedule, and Settings (OpenAI, Limits). The prices stay a table.
- SEO: its rows take the Theme's measures (also on Analytics, Omni, Redirects and the content type screen, which share them); a checkbox in a card with rows sits under the controls; Crawling, Identity and Verification are one column of cards. Search and Social keep their preview beside them.
- One class does it for every screen: `.set-rows` in `public/assets/css/app.css`. No field names or saved values changed.

## 0.1.341 — 2026-11-24 — WordPress importer v2: a type's own fields, categories as their own taxonomy, pictures of other sites, a redirect check
- A profile fills a custom type's own fields from its pages (`types.<name>.fields`: text, a part of it with `match`, a number, a link, a picture, a list, or a repeater's `rows` such as a book's buy links); `tabs.skip` leaves a tab whose facts went to the fields out of the text, and a field named `date` is the entry's date. `rest_types` fields take `{to, rows}` to bring an ACF repeater into a repeater field.
- `category_taxonomies` sends a category and the categories under it to a taxonomy of its own (the category kept as a term, or dropped with `root_to`); the old addresses lead to the new terms, and posts and custom types are filed under them.
- `--fetch-external` (or `--fetch-external=host,host`) brings pictures hosted on other sites into the library through SafeHttp; an address with no extension is kept as the kind of picture it is. Paths of other sites no longer get redirects.
- `src/Cli/check-redirects.php` reads the old sitemap (or a saved one, or `redirects.txt`) and asks the new site for each old address one step at a time: 301 then 200, or the same address; chains, temporary redirects, other sites, wrong targets, 404s and loops are listed, and the whole result is written as CSV.
- Tests: `wordpress-import`, `wordpress-rest-types`, `redirect-check` (new).

## 0.1.340 — 2026-11-24 — The admin menu by role, and a clean permission for every screen
- The admin menu has five groups, as on the Roles screen: Overview (Dashboard, Analytics), Content (Publishing calendar, the content types, Media, Taxonomies, History), Shop (Products, Looks, Orders, Customers, Subscriptions, Files, Coupons, Shop settings), Site (Theme, Menus, Forms, SEO, Redirects, Translations, AI publishing) and System (Content types, Users & Roles, Logs, Backups, Updates, System status, Settings). A group's heading shows only when its reader may open something in it, so an editor or a basic user no longer sees empty Manage or System headings.
- The shop's products and looks need `shop.manage` (Admin, Shop manager), in the admin (list, new, edit, save, delete, bulk, import, export, history, search) and over MCP (the shop tools and the entry tools for those types). An editor can no longer change a price or the stock.
- Theme has a permission of its own, `theme.manage`, so the look of the site can be given without Settings (email sending, Google sign-in). Settings includes it, so every role that had Settings keeps Theme. MCP's Theme settings tools use it too.
- Backups' settings (schedule, passphrase, remote storage) are on Backups > Settings and the update source on Updates > Source, each under the screen's own permission. Saving Settings leaves them as they are; saving one of them writes only its own part. The old Settings addresses lead there.
- Tests: `settings-and-front` (unit); `sidebar`, `sidebar_brand`, `settings_nav`, `shop`, `custom_roles`, `backup_remote`, `backup_schedule`, `update_install`, `omni_update` (HTTP).

## 0.1.339 — 2026-11-23 — Lighter: two polyfills and 4.5 MB of starter media out, plans in docs/plans
- Two unused polyfills (mbstring, php80) are gone from `vendor/` and no longer loaded on every request; `public/index.php` no longer loads Nette's `SmartObject` by hand (the autoload has it). The ctype polyfill stays: ctype is not a required extension and Twig, Yaml and Nette call it.
- The starter's media is 1.5 MB instead of 6.0 MB: a picture nobody used and a second copy of the proposal DOCX are gone, a photo saved as PNG is a JPEG, the largest photos are at most 1,440 px wide, and the DOCX has no embedded fonts. Every release package is 4.5 MB smaller.
- The finished plans (shop, MCP, MCP shop, AI publishing, typography tab, places and routes v2) moved to `docs/plans/`; every reference points there.
- ROADMAP.md: "Where we are" brought up to this version.
- Audit tasks B2, B5 and B6 are done. B3 (the skill's snapshot made by the build), B7 and B8 are left, with the reasons in the tasks file.

## 0.1.338 — 2026-11-23 — Importers through SafeHttp, logs kept for a set time, a setup code from the installer, a faster admin
- The WordPress and WooCommerce importers fetch through SafeHttp: no private or local addresses unless `--allow-local` (or the box in Shop > Import) says so, and no redirects to them.
- Logs are kept for a set time (activity 180 days, emails 90, gateway calls 180; `retention:` in settings.yaml), MCP clients unused for 7 days are removed, and an MCP refresh token used twice ends the connection.
- Analytics keeps at most 1,200 rows a day per address.
- Google sign-in in the admin finds a linked account by its Google id first and refuses an email linked to another Google account.
- installer.php shows a one-time setup code on its last screen; the first-administrator form asks for it.
- Admin pages run the due backup, scheduled entries and AI schedules after the page is sent (PHP-FPM, LiteSpeed).
- Saving a draft that stays a draft, and the shop's order, customer, coupon and subscription screens, no longer empty the page cache.
- Form submissions are listed by opening only the files of the page shown.
- Audit tasks S18, S21, S22, S23, S24, S25, S26, P9, P10 and P11 are done.
- Tests: `importer-http`, `log-retention` (new), `mcp`, `analytics`, `login-controller`, `first-admin`, `forms` (unit); `installer` and `page_cache` (HTTP).

## 0.1.337 — 2026-11-23 — Shop speed: one product read on its own, fewer picture encodes at once, downloads that resume
- A product is looked up through the content index and only its own file is read; the whole catalogue is loaded for listings only (5,000 products: about 1 ms instead of 400 ms).
- Adding to the cart prices the product once; a product's stock rows are kept for the request; the account page reads the customer's orders once.
- At most two picture sizes are made at once; a request over that gets the next smaller size that exists, or 503 with Retry-After.
- Downloads can be sent by the web server (X-Accel-Redirect for nginx, X-Sendfile for Apache), set in Shop settings > Downloads.
- The download key is read once per request; expired downloads are cleared by the shop's own requests only when cron has not run in 15 minutes, and on the checkout.
- Downloads resume (Range requests) and count once per 10 minutes, so a download manager does not use up the limit.
- Audit tasks P4, P5, P6, P7, P8 and S15 are done.
- Tests: `shop-catalogue`, `shop-downloads`, `image-variants` (unit) and `shop_downloads` (HTTP).

## 0.1.336 — 2026-11-23 — SVG uploads cleaned of scripts
- **SVG uploads are cleaned, not just screened**: an uploaded SVG is now read as a drawing and written again with only what a drawing needs. Scripts, event attributes (`onclick`…), `<foreignObject>`, animations that set an event or a link, stylesheets that import something, and links to other addresses are removed, however they are written (entity-encoded `javascript:` included). Links within the drawing and raster pictures inlined in it are kept. A file with a DOCTYPE, or one that does not parse, is refused with a message saying to save it again as plain SVG. An SVG with a script used to be refused; it is now kept without the script.
- **System > Status › SVG uploads header**: once a day the site asks itself for a small drawing to see that the web server sends uploaded SVG files with their Content-Security-Policy (Apache has it from `public/uploads/.htaccess`; nginx needs the uploads block in `docs/security.md`). A warning says what to add when it is missing.
- Audit task S17 (W22) is done.
- Tests: `svg-sanitizer` and `system-status` (unit), `upload_limits` (HTTP).

## 0.1.335 — 2026-11-23 — Signed releases, ready to switch on
- **Signed releases** (audit S20): a release's `release.json` can carry an Ed25519 signature made with a key that stays on the maintainer's computer, never on GitHub. Sites check it against the public key in the code before they install, so someone who gets into the GitHub account or the release workflow cannot make sites install a package.
- Nothing changes yet: the code lists no key, so releases install as before. Once a key is listed, a release that is unsigned, changed after signing or signed by another key is not offered; the Updates screen says it is waiting for its signature (or refused), and Omni's remote install follows the same rule. The install panel shows whether the package's signature was verified.
- The one-file installer checks the same signature with the same keys.
- `scripts/sign-release.php`: `keygen` makes the key, `release` signs the latest release after building it again from its tag and checking the package on GitHub is byte for byte the same, `sign` and `verify` work on a file. How to switch it on: `docs/signed-releases.md`.
- The release workflow keeps a signed `release.json` when it runs again for the same package. System status lists PHP's sodium extension (it checks the signatures).
- Tests: `release-signature` (unit), `system-status`.

## 0.1.334 — 2026-11-23 — Shop: order changes in one transaction, held stock checked, stuck renewals recovered
- **Order status changes are all or nothing**: an order's new status, the stock it holds or gives back and its coupon's use are now written in one transaction, so a failure half way can no longer leave a cancelled order still holding stock, or a coupon counted twice.
- **Held stock checked every hour**: the shop's scheduled work compares each product's held stock with what the orders waiting for payment really hold, puts it right when it differs, and writes a warning in Activity. A product changed in the last five minutes is left for the next run, so an order being placed is never disturbed.
- **Subscriptions stuck in a renewal**: a renewal that stopped half way (the server went down mid-charge) used to leave the subscription never charged again. After an hour it is now put back to its period and **paused**, with a warning in Activity and a note on its renewal order, so you can check in Viva whether the card was charged before resuming it. It is never charged twice on its own. Viva's recurring-charge API takes no idempotency key; each charge carries the renewal order's number, so a double charge can be traced.
- Audit tasks S10a, S10b and S10c (W11) are done.
- Tests: `shop-checkout` and `shop-subscriptions` (unit).

## 0.1.333 — 2026-11-23 — Theme: tidier settings rows
- Every Theme section (Branding, Typography, Header, Footer, Single and Archive Layouts, Social profiles and any other section a theme declares) now lays its settings out the same way: the name on the left, the control on the right, and its help right under the control. On a phone they stack.
- A setting that still follows the theme no longer says "Theme value": only one you changed is marked, with **Your value** and a Reset beside it.
- The note under Colour that pointed to Typography is gone; the card's intro says where fonts are.
- Smaller touches: number boxes are short, selects stop at a sensible width, the button-style pairs are one row each, the Library button beside a picture is compact, the Header's Bottom bar is a plain Show with a line of help, and a list's title and subtitle are rows like the rest.
## 0.1.332 — 2026-11-23 — Shop accounts: signed out everywhere after a new password, members-only coupons
- **Customers' sessions**: a new password (set from a reset link or in the account's details) signs the customer out in every other browser; the browser that set it stays signed in. A password cleared (an unconfirmed account linked to Google, or an old imported one) signs them out too. Sessions from before this release keep working.
- **Account links**: the link to confirm the address and the link to set a new password are kept apart, so asking for one no longer cancels the other.
- **Passwords brought from WordPress** that nobody has used here for six months are cleared by the shop's scheduled work (logged in Activity). Those customers set a new password with "Forgot password".
- **Coupons > Signed-in customers only**: guests cannot use the coupon, and "uses per customer" is counted by account, so a second order with another email address does not get around it. Also on MCP's `save_coupon` and `list_coupons`.
- Audit tasks S5, S13, S14 and S16 (W10) are done.
- Tests: `shop-checkout` (unit) and `shop_checkout` (HTTP).

## 0.1.331 — 2026-11-23 — One Export, import and reset page for the theme
- Theme had two exports: one in Branding for the look, and Advanced > Export and import for the whole theme. They are one page now, **Advanced > Export, import and reset**, and Branding links to it.
- **Export** has a box for each part (Branding, Header, Footer and the other sections, layouts, templates, Footer Blocks, Custom CSS), all ticked by default, and a *Branding only* shortcut. The file lists its parts, and an import only offers those.
- **Import** also reads the Branding zips of older versions, as the Branding part.
- **Reset** of a section to the theme's defaults moved here, and now covers every section (Header, Footer, …) besides the parts of Branding.
- **One undo** for the last import or reset, instead of one for Branding and one for the theme.

## 0.1.330 — 2026-11-23 — Theme preview: sticky in place, one toolbar
- The live preview beside Branding, Typography, Header and Footer now stays just under the page header while you scroll, instead of stopping far down and leaving a gap above it. The section list on the left of Settings, Theme, AI publishing and SEO now stays in view the same way.
- Site / Style samples / Buttons and links moved into the preview's toolbar, next to Computer / Tablet / Phone and Auto / Light / Dark. Reload is a small icon button at the end of that row.

## 0.1.329 — 2026-11-23 — Theme, AI publishing and SEO with the section list
- **Theme**: the tabs are a list on the left, as in Settings: Brand (Branding, Typography), Header and pages (Header, Single Layouts, Archive Layouts), Footer (Footer, Footer Blocks), Theme options (any other section the theme declares, such as Social profiles) and Advanced (Custom CSS, Export and import). A click shows the section in place and keeps `?tab=` in the address; the links between Branding and Typography still open each other.
- **AI publishing**: Publishing (Schedules, Runs), Setup (Instructions, Settings) and Reports (Usage). The Publishing calendar button is above the schedules.
- **SEO**: Health (Overview), Appearance (Search appearance, Social) and Search engines (Crawling & sitemap, Identity & schema, Verification).
- Each section of AI publishing and SEO is still its own page. Below 1024 px wide the lists are a select. Another box with `data-panel` on the page (the block editor's settings panel) is never hidden by the list.
- Tests: `settings_nav`, `theme_page`, `branding`, `footer_blocks`, `header_footer`, `layouts`, `theme_transfer` (HTTP) and `section-nav` (JS).

## 0.1.328 — 2026-11-23 — MCP and Omni under Settings
- **MCP** and **Omni** left the main menu: they are in the Settings list, under **Integrations** with APIs. Their screens keep their addresses (`/admin/mcp`, `/admin/omni`) and open with the Settings list beside them, MCP or Omni marked, and Settings is the current entry of the main menu. Each is listed only for whoever may open it (`mcp.manage`, `omni.manage`); someone who may open MCP or Omni but not Settings gets a Settings entry that opens the first of them.
- On the Settings screen a section with a page of its own is a plain link; the others still switch in place.
- Tests: `settings_nav`, `mcp_oauth` (HTTP) and `section-nav` (JS).

## 0.1.327 — 2026-11-23 — Settings with a section list on the left
- **Settings**: the tabs are now a list on the left under small group headings (Site: General; Communication: Email / SMTP; Access: Sign-in, APIs; System: Backups, Updates, Limits), each with an icon, the current one in a white pill and its form on the right. A click shows the section without loading the page and puts `?tab=` in the address, so a reload or a shared link opens the same section (`#smtp` works too); saving and Discard stay on it. The Auth tab is called **Sign-in**. Below 1024 px wide the list is a select above the form.
- **Shop settings** has the same list: Store (General, Product details), Checkout (Shipping, Payments), Customers (Accounts, Emails), Growth (Marketing) and Data (Import & export). Each section is still its own page.
- One partial draws both (`admin/templates/partials/section-nav.twig`, styles in `app.css`, behaviour in `admin.js`).
- Tests: `settings_nav` (HTTP) and `section-nav` (JS).

## 0.1.326 — 2026-11-23 — Product details for every product
- **Shop settings > Product details**: a new tab with up to eight sections (Shipping & returns, Warranty, Payment…), each with a title and Markdown text in every language of the site. They can be added, moved up and down, and removed. The **Product details** block shows them on every product page as accordions after the product's own Details. A language left empty shows the default language's words. A product's own section with the same title takes the place of the shop's. A product with no Details of its own now shows the shop's sections. Saving the tab clears the page cache.
- **Product details block > Add the shop's Details**: on by default; off, a template shows only the product's own sections.
- Tests: `shop-catalogue` (unit) and `shop` (HTTP).

## 0.1.325 — 2026-11-23 — The picture on hover on the product page
- **Product gallery block > Second picture on hover** (on by default): a product's "Picture on hover" lies over its first picture on the product page and shows while the pointer is on it, as on the shop's cards. In the "Large picture and thumbnails" layout it belongs to the first picture: choosing another thumbnail shows that one on its own, and choosing the first again brings the hover back.
- Tests: `shop` (HTTP) draws the product page of a product with a picture on hover and of one without.

## 0.1.324 — 2026-11-23 — The picture on hover in the shop's list
- **Product card in a list built with blocks**: a product's "Picture on hover" never showed on the shop's page or a collection's page. There the card sits under its entry's link, which covers the whole card, so the pointer was on the link and the card's hover never started. The list's item (`.entry-card`) now shows the second picture too, on hover and when its link has the focus (`themes/default/blocks/product-grid/block.css`).
- Tests: `shop` (HTTP) draws the shop built with blocks with a product that has a picture on hover.

## 0.1.323 — 2026-11-23 — A label of your own for Add to cart
- **Product summary block > Add to cart button label**: the button can say something else ("Buy now", "Pre-order"). Empty, it keeps the theme's words in each language (Add to cart, Στο καλάθι). A language with its own set of template blocks can have its own label. The label is also what the button shows again after the shop's script has added the product.
- Tests: `shop-catalogue` (unit) draws the block with and without a label, in both languages.

## 0.1.322 — 2026-11-23 — The preview with a site address that ends with /
- **Theme preview**: with a site address saved with a slash at the end (`https://example.com/`), the preview of Branding, Typography, Header and Footer loaded `https://example.com//` and stayed blank. The address is now joined with one slash.
- **Addresses with `//`**: PHP reads an address that starts with `//` as a host, so `//` was a server error (500) and `//products` drew the home page, from the page cache too. A page read at an address with `//` in its path now goes (301) to the same address with single slashes, before the page cache and the router; a form sent to one is answered as if it had them (`FrontRoute::collapsedSlashes()`, in `public/index.php`).

## 0.1.321 — 2026-11-23 — A trail of your own above the title
- **Entry title block > Trail**: the trail above an entry's title is written as a pattern, its parts separated by `>`: `{home}`, `{type}`, `{title}`, `{term:NAME}` (the entry's term in that taxonomy, with the terms above it; `{term:NAME:alone}` without them), `{taxonomy:NAME}` (the taxonomy's name), or text, with a link as `Text|/address`. A product page can show `Collections|/shop > {term:collections} > {term:product-categories:alone}` as "Collections // Balos // Earrings". A part with nothing to show is left out; an empty field keeps Home › type › title. When the trail does not end with `{title}`, its last part keeps its link and none is marked as the page.
- **Between the parts**: the Entry title and Archive title blocks choose what stands between the parts of the trail: the theme's ›, /, //, ·, — or |. Screen readers do not read it.
- `src/EntryTrail.php` and `entry_trail()` in templates; tests `entry-trail` (unit) and `entry_trail` (HTTP).

## 0.1.320 — 2026-11-23 — Limits for anonymous visitors in the shop
- **Account emails** (audit S4a): sign-up, forgot password and "send the confirmation again" send at most 6 emails an hour from one address and 3 an hour to one email. Past that the visitor gets the same answer and nothing is sent.
- **Sign-up with an address that has an account** (S11) answers like a new sign-up ("we sent a link to …") and mails the owner a link to set a new password instead, so the form no longer tells who has an account. The email is in Shop settings > Emails as "Already has an account".
- **Orders** (S4b): at most 10 an hour from one address and from one cart, and at most 3 card orders still waiting to be paid (they hold their pieces) per visitor. Both numbers are in Shop settings > General.
- **A guest's order not yet paid** (S4c): the confirmation sent to the email typed at the checkout leaves out the gift note; the shop's own notice keeps it.
- **Viva webhook** (S4d): an event is taken once by its key before Viva is asked about it. Events Viva does not know count against the address they came from: after 20 in ten minutes the webhook answers 429 without asking Viva.
- Counted in a new `action_limits` table (`src/ActionLimit.php`), by hashes, not addresses. Behind a proxy not listed under Trusted proxies, the limits by address are left off. The shop's sign-in throttle now uses the same visitor address as the rest of the site.

## 0.1.319 — 2026-11-23 — The QR code with a Greek title
- **Second factor**: the authenticator app names the site by its domain (from the site address, else the request; without `www.`), not its title. A title in Greek grew six-fold in the `otpauth://` address, so the QR code no longer fitted and was left out without a word. Accounts already set up keep the old name and keep working.
- When the QR code still cannot be drawn (a very long username), the setup screen says so and asks for the key to be typed.
- Completes 0.1.318, which already called the new name: its second factor screen needs this release.

## 0.1.318 — 2026-11-23 — The shop out of App.php
- **ShopController** (audit B1): the shop's wiring (its services, the cart, checkout and account pages, the product feed, the scheduled work) and the seven Shop screens of the admin moved from `src/App.php` to `src/Shop/ShopController.php`. App routes to it and gives it what it needs as functions. Nothing changes in what the shop does, its addresses or who may open what (`scripts/check-permissions.php` prints the same as before). `App.php` is 450 lines shorter.
- `shop_test` also opens Shop settings > Import & export and the import's status, which no test reached before.

## 0.1.317 — 2026-11-20 — The old name, renamed
- **The update check** (audit B4) uses `X-Gnozio-Update`, `_gnozio_check` and `X-Gnozio-Update-Check`. The check of an update is made by the code of the version it starts from, so the site still answers the old names, under which a site on 0.1.316 or older asks; they can go once no site is left on those.
- **Browser storage**: the colour mode, palette, dismissed banners, the editor's mode and the entry preview's panel are kept under `gnozio-…` names. A choice kept under the old name is read once and moved, so nobody loses one at the update.
- The default theme names its branding style `gnozio-branding`; the Branding preview also fills a `faros-branding` one, for a theme copied from an older default.
- Kept, as `docs/rebranding.md` lists: the backup manifest's name and the Branding export format (older releases read them), Omni's `faros` report field and its domain, the analytics script's address, and the `FarosCMS\` and `Faros…` JavaScript names for custom code.

## 0.1.316 — 2026-11-20 — A second factor for the admin
- **Second factor** (audit S9b): from their profile, anyone in the admin can add a code from an authenticator app (Google Authenticator, Microsoft Authenticator, 1Password and the like) to their password sign-in. The QR code is drawn by the site itself; turning it on gives ten recovery codes, shown once. After the password, the sign-in page asks for the code; wrong codes count against the same limits as wrong passwords. The secret is kept encrypted like the other secrets.
- **Required by role**: Users > Roles > *Second factor* lets the super admin require it for roles (none by default; the roles that can change the shop, the settings or the users are suggested). A person of such a role is taken to set it up after signing in with a password. Signing in with Google is not asked.
- The super admin can clear someone's second factor from their profile (a lost phone), and anyone with access to the server can with `php scripts/clear-second-factor.php <username>`; both are logged.

## 0.1.315 — 2026-11-19 — A kept page without booting the site
- **Page cache, faster** (audit P2): with System > Page cache on, a kept copy is sent by `public/index.php` before the application boots, for a visitor with no session and an address with no query. On a development copy a copy went from 44 ms to 0.7 ms to the first byte. An admin change still empties every copy at once, and an update makes new ones (the version is in the key).
- **Nothing asked after every visit** (audit P3): when nothing was due after a response (a backup, scheduled entries, pictures, jobs, Omni), copies are sent for the next minute without asking again; scheduled entries are released at most a minute later on a site without cron. The check that folds old per-language forms runs on admin pages, not on every visit.

## 0.1.314 — 2026-11-19 — Encrypted backups
- **Backup passphrase** (audit S19): a new setting in Settings > Backups. With it, every entry of a new backup (files, database, checksum manifest) is encrypted with AES-256, locally and in remote storage; the passphrase itself is kept sealed like the other secrets. The list marks encrypted archives, and verify and restore open them with the passphrase in Settings, or one typed on the restore screen for an archive made with another. Without the right one nothing is read.
- Without a passphrase the Backups screen says new archives are plain. Earlier archives stay as they were made.

## 0.1.313 — 2026-11-19 — Secrets encrypted at rest
- **Secrets encrypted in the database** (audit S8): the shop's payment keys (Viva Wallet, Cardlink, Meta, Google, WooCommerce), the passwords and keys of Settings (SMTP, SES, Google sign-in, S3, GitHub, YouTube) and the AI provider's key are stored encrypted (AES-256-GCM) under a key in `storage/key`, made on first use. The key is never put in a backup or an update, so a backup, local or on S3, opens no secret.
- Secrets stored before are read as they are and encrypted the next time their screen is saved.
- Restored on another server, the secrets cannot be opened: they read as empty, nothing fails, and the screens show them as *to be entered again*. To move a site with its secrets, copy `storage/key` along (`docs/security.md`).

## 0.1.312 — 2026-11-19 — Admin sessions end
- **Signed out after a time without use** (audit S9a): an admin session ends after 2 hours without use (Settings > General > *Sign out after*, 10 minutes to a day) and 24 hours after signing in in any case. The sign-in page says why, and signing in again goes back to the page the person was on. Sessions already open start counting at the update, so nobody is signed out by it.

## 0.1.311 — 2026-11-19 — Security headers
- **Content-Security-Policy, report-only** (audit S7), on the admin and the shop's pages (cart, checkout, account, payment pages): it lists what those pages use (the site itself, Google sign-in, Viva Wallet and the Cardlink acquirers, the Meta Pixel and the Google tag, the admin's Google font), so a browser reports in its console anything else that tries to load and blocks nothing yet. Checked in a browser on the admin's main screens and the shop's pages with the Pixel running: no report.
- **Permissions-Policy** on every page: no camera, microphone or USB; payments only from the site.
- **Always use HTTPS (HSTS)**, a new setting in Settings > General, off by default: sent only over HTTPS, for a year.

## 0.1.310 — 2026-11-19 — The Pixel sees no keys; templates compiled once
- **Meta Pixel** (audit S2): it no longer runs on the account's pages (sign in, sign up, forgot and reset password), nor on any address that carries a token. On the order's page the order's key is cut from the address before Meta's script loads, so Meta sees only the path; the Purchase event is still sent once. The key stays in the order's email; a visitor who never agrees to the Pixel keeps it in the address. The account's pages and the checkout tell the next page only the site's origin (`Referrer-Policy: strict-origin` by a meta tag).
- **Templates compiled once** (audit P1): Twig's compiled templates are kept in `storage/cache/twig`, so pages no longer parse their templates on every request. A compiled copy is used only for the exact file it was made from (time and size), so edits, theme changes and restored files show at once; an update and System > *Empty the page cache* empty it. On a development copy the home page went from 264 to 177 ms and a post list from 161 to 84 ms (`docs/performance.md`).

## 0.1.309 — 2026-11-19 — Cardlink no longer cancels an order that may be paid
- **Asking Cardlink about a payment** (audit S3): when an order's time runs out and Cardlink is asked whether it was paid, only the bank's own "no such order" answer lets the order go. Any other answer without a status (an error, maintenance, an empty answer) now counts as "could not ask": the order and its stock are kept, it is asked again every ten minutes, and after six hours it is let go with a note to check the bank's back office. Before, such an answer cancelled the order and put its stock back on sale although the customer may have paid.
- **Cardlink's XML answers are checked**: a status is believed only when the answer's digest is right for the shared secret, and, when the answer names a Merchant ID, it must be the site's.
- To confirm on the demo shop with a real Cardlink test account: that a paid order's lookup is accepted (the digest of the bank's real answers).

## 0.1.308 — 2026-11-19 — What the site trusts from a request
- **Links in emails come from the site address only** (audit S1): password-reset and verify emails, the order's link, download links and the payment gateways' return and webhook addresses are built from Settings > General > Site address, never from the request's `Host` or `X-Forwarded-Host`. With no address set they are paths without a host, so an email can never point to another site.
- **The shop needs the site address** for card payments (Viva Wallet, Cardlink) and customer accounts (sign-up, Google sign-in): without it they cannot be switched on, and Shop settings says why. What is on already stays on, with a warning.
- **Trusted proxies** (audit S6, S12): a new setting in Settings > General. `X-Forwarded-For`, `-Proto` and `-Host` count only from a listed proxy; the visitor is the first address of `X-Forwarded-For` from the right that is not a proxy, so a forged header is never used. It holds this machine (`127.0.0.1`, `::1`) until changed, which suits Varnish and cloudflared on the same server; empty it when nothing stands in front. MCP's limits, the sign-in throttle and the activity log use the same address (`RequestOrigin`). `docs/security.md` says what to list for CloudPanel, Varnish and cloudflared.

## 0.1.307 — 2026-11-19 — An Edit button on the site
- **Edit button on public pages:** signed in with the right to edit content, every page that shows an entry (a post, a page, the home page, any type) has a round blue button at the bottom left that opens that entry in the editor; it widens to say *Edit* on hover, and is named with the entry's title for screen readers. It sits above a theme's mobile bar and is left out when printing. Forms need the right to manage forms.
- Visitors never see it: only pages made for someone signed in carry it, and those are never kept by the page cache or a cache in front of the site. The editor's own preview, search and other pages that are not an entry have none.

## 0.1.306 — 2026-11-19 — Publishing calendar in dark mode
- **Publishing calendar, dark mode:** the AI schedules' planned runs no longer show as pale grey boxes, the cards lose their white outlines (the type's colour stays on the left), scheduled cards keep a soft blue edge, and the AI badges are readable.

## 0.1.305 — 2026-11-19 — Publishing calendar
- **New page: Overview › Publishing calendar**, below the Dashboard, for those who may edit content. Everything the site has published and will publish, of every active content type: published entries on their date and time, scheduled ones on the time they go live. Each shows who wrote it: a person (with the author), **AI** for AI publishing (with the schedule's name) or **MCP** for a connected assistant. Drafts and entries without a date are not shown.
- **Month or week**, with arrows and Today; the choice is remembered. Filters for who wrote it (All, People, AI), the content type (each with its colour) and the language. Totals of the period at the top. A day's number opens its week.
- **AI schedules on the calendar:** for those who manage AI publishing, the schedules' runs that have no post on the calendar show too (planned, writing, kept as a draft, failed, missed); in the week, an empty hour adds a schedule there.
- **AI publishing:** the Schedules tab's week view moved to the calendar; the tab links to it, and old week addresses lead there.

## 0.1.304 — 2026-11-19 — New sites in Athens time and Greek; clear the activity log; full-width text
- **New sites:** a new site starts in the **Europe/Athens** time zone with **Greek** as its only language. Both are written once, when the site first saves its settings; sites that already exist keep what they have, and a site whose stored settings have no time zone still uses the server's. Settings saved with an empty language box now keep Greek only.
- **Logs > Activity:** a **Clear logs** button, with a confirm, as on the Email tab. The log then starts with one entry saying who cleared it and how many entries went.
- **Single entries without a sidebar:** the text takes the whole width of the container instead of the narrow reading column. Entries with a sidebar, and the Page content block in templates (with its own Reading or Full width), are as before.
- **Tests:** the test site keeps Greek and English and the server's time zone through its own settings file; the skill's snapshot has the Gallery block as it is now, so the test run is green again.

## 0.1.303 — 2026-11-19 — Blocks through MCP
- **MCP writes blocks:** `create_entry`, `update_entry` and `validate_entry` take `blocks`, the entry's whole list of blocks in order (a Video block with a YouTube link, an Audio block, a Gallery…). A `content` block places the text among them; `[]` removes every block. They are checked as strictly as fields: an unknown block, field or option, or a video link that is not YouTube, Vimeo or a video file, is named and nothing is saved. Markdown in them is checked as the text is.
- **New tool `list_blocks`:** the theme's blocks, and with a type that block's fields and layouts. `get_entry` now gives an entry's `blocks`.

## 0.1.302 — 2026-11-19 — A gallery for posts and pages; upload from the image picker
- **Gallery for posts and pages:** the editor's **Media** tab has a **Gallery** card under the main image for every type with no gallery field of its own (posts, pages and the like): add pictures from the library, drag to reorder, remove. A Gallery block set to *The entry's gallery* shows them, on the entry and in a template. Types with a gallery field (products, places, routes) keep theirs in Details. The pictures are kept as `gallery:` at the top of the entry's file.
- **Upload in the image picker:** the *Choose an image* window has an **Upload** button and takes files dropped on it, for those who may edit content or the media library. Choosing one picture (main image, a block's image, a theme setting) takes the uploaded one at once; adding several (a gallery) adds each upload and stays open. A file of another kind stays in the library and the window says so.
- **Image picker:** closing and quickly opening it again no longer loses where the chosen picture goes.

## 0.1.301 — 2026-11-19 — Audio block; one picture shape in Columns
- **New block: Audio.** One sound file or a playlist, for music, talks and podcasts. Each track has a sound file (MP3, M4A, OGG or WAV; the Library offers only sound files), a title, the speaker or artist, a picture (or the block's for all), a length and a description. It plays as one player: the track playing with its picture, play and pause, the position and time, previous and next, and the list below, where a row plays its track. In the Design tab: *Podcast controls* (back 15 s, forward 30 s, speed 1× to 2×), *Play the next track when one ends* and *Offer each file for download*; layouts *Player with the list* and *Compact*. One player on a page plays at a time, and the phone's lock screen and headphones control it. The colours are the theme's. Without JavaScript each track is the browser's own player.
- **Columns:** a *Picture shape* in the Design tab (Landscape 4:3 by default, Wide 16:9, Portrait 4:5, Square, or As uploaded), so the pictures of the columns line up. Columns blocks with pictures of different shapes now show them at 4:3; choose *As uploaded* for the old look.
- **Tests:** three checks still expected the old caps on entries (12, 24, 60 per page) and kept the test run red since 0.1.298; they now check that there is no cap.

## 0.1.300 — 2026-11-19 — The strip's settings in the Design tab
- **Latest content:** Columns, Card style, Move by itself, Each move goes and Controls are in the **Design** tab beside the layout, each shown only for the layouts it applies to (the strip's settings for the Sliding strip, Columns for cards, image tiles and the strip). Saved blocks keep their values.

## 0.1.299 — 2026-11-19 — Sliding strip in image tiles; a counter for long strips
- **Latest content:** the Sliding strip has a **Card style**: Cards (as before) or **Image tiles**, the text on the picture like the archive layout *Image tiles with text on top* (they share their styles).
- With more than seven positions (a long list, or a phone with one card in view) the dots no longer run off the screen: a counter such as **3 / 18** between the arrows takes their place. Short strips keep their dots.

## 0.1.298 — 2026-11-19 — Sliding strip, all entries, shorter page links
- **Latest content:** the *Scrolling strip* is now a **Sliding strip**: no scroll bar, arrows and dots under the cards, and it can **move by itself** every 3, 5, 8 or 12 seconds with a pause button (it stops while a visitor points at it, touches or uses it, while it is off screen, and never for visitors who prefer reduced motion). *Each move goes* one card or a whole view on; *Controls* are arrows and dots, arrows, dots or none. *Columns* set how many cards are in view. Without JavaScript it is a list that scrolls, as before.
- **No limit on entries:** *Number of items* in Latest content, Cards and Portfolio has no maximum (it was 12, or 24 for Portfolio); **0 shows all of them**. *Entries per page* of archives and content types has no maximum of 60.
- **Pagination:** with more than eight pages, the page links show the first and the last page and two on each side of the current one, with "…" for the rest (page 8 of 26: 1 … 6 7 8 9 10 … 26). Archives, the Entry list block and search all count the same way.

## 0.1.297 — 2026-11-19 — Container backgrounds: position, size, opacity, still while scrolling
- **Containers:** a background picture now has a *position* (a 3 × 3 grid), a *size* (Cover as before, Contain, Natural size, Repeat for patterns), an *opacity* (100 to 10%; the section's colour, muted, contrast or accent, shows through) and *stays still while the page scrolls* (on wide screens; not on phones, tablets or with reduced motion). A block left on the default background inside a container no longer covers the picture. A new **100** layout puts one column at full width: *Wrap in container* on any block, then give the container its background. Existing containers look the same.

## 0.1.296 — 2026-11-19 — Two tests pass again
- **Tests:** the Updates screen test no longer counts Markdown marks shown on purpose inside code (a note quoting `****Title****`), and the shift-select test ends with the line the runner looks for, so a pass is reported as one.

## 0.1.295 — 2026-11-19 — Features items can show a picture
- **Blocks:** each item of Features can have a picture (a logo, a photo) in place of the icon, with a description. New settings: *Icon or picture position* (above the title as before, or beside the title and text; above on a phone), *Picture size* (48, 80 or 120px; the picture keeps its own shape, so logos are not cropped) and *Titles in the accent colour*. Pages saved before look the same.

## 0.1.294 — 2026-11-19 — WordPress import reads every page of the media list
- **WordPress import:** the importer stopped reading the media library after the first page that held fewer than 100 files. WordPress leaves out files a visitor may not see after it has counted them, so that can be the first page: posts whose featured picture was further down came over without a main image. It now reads every page. A site imported before: run the same import again; it fills in the main images and fetches only the missing files.
- A bold line inside a bold paragraph with a line break is now bold once, not `****Title****`.

## 0.1.293 — 2026-11-19 — MCP reaches terms, menus, redirects, SEO, Theme settings and forms
- **MCP:** three new scopes, unticked until a person gives them in Admin > MCP. **Terms: change** (`terms:write`) lets `create_term`, `update_term` and `remove_term` work on every taxonomy (categories, tags, the site's own), not only the shop's; a name the taxonomy already has is refused with the id to use. **Site: read** and **Site: change** (`site:read`, `site:write`) add tools for the site's name and tagline, the SEO settings, redirects, menus (read and replaced as a tree, placed in the theme's places), the Theme settings and forms (fields, button, messages, translations; a new form too). Each needs the permission of its admin screen and goes through the same checks; what is left out stays as it is.
- Left to a person on purpose: redirects to another website, where a form's emails go and where it sends visitors, what visitors sent, the codes that prove who owns the site, and Theme settings that are lists, links or galleries. See `docs/mcp.md`.

## 0.1.292 — 2026-11-16 — Cardlink's check names the host it asked
- **Shop:** Check connection for Cardlink now names the acquirer, live or test, and the host it asked, when it fails too. A Merchant ID "not found in system" usually means the wrong acquirer is chosen or test mode is on (the test host knows only test Merchant IDs); the message now says so.

## 0.1.291 — 2026-11-11 — Customers sign in with Google
- **Shop:** customers can sign in with Google. Turn it on in Shop settings › Accounts, with the shop's own OAuth client or, leaving the Client ID blank, the admin's Google Sign-In client; add the address shown there (`/account/google/callback`) to the client's redirect URIs in Google Cloud. A Google account finds the customer with its address and links to them; a new one gets an account when customers can create one. Google confirms the address, so earlier guest orders with it join the account. An account made with Google can set a password later, and confirms deleting with its email.

## 0.1.290 — 2026-11-11 — A product shows the Look it is part of
- **Shop:** on a product's page, Shop the look no longer needs the Look picked in the product's Looks. With none picked there, it shows the newest Look that has the product among its pieces. A Look picked in the block or in the product's Looks still comes first.

## 0.1.289 — 2026-11-11 — Block settings show their defaults
- **Blocks:** in every block editor (pages, single and archive templates, footer blocks), a setting left at its default looked empty when a block was opened again: a blank number, no choice selected, an unticked box. Saving leaves defaults out of the file, and the panel did not show them. It now shows the default, so what you see is what the page uses. Nothing was lost; saved pages are unchanged.

## 0.1.288 — 2026-11-11 — A Look offers only published products
- **Shop:** the Product picker of a Look's pieces offers only published products; drafts and hidden products are no longer in its list. A product already chosen stays, marked as a draft, until it is removed or published.
- **Content types:** any relation field can do the same with `published_only: true` (docs/theming.md, *Relationships*).

## 0.1.287 — 2026-11-11 — Draft products can be picked again
- **Admin:** in a relation picker (a Look's pieces, a coupon's products, any relation field), choosing a draft or hidden entry seemed to do nothing: it was chosen, but a leftover style hid its chip. The chip now shows, with its Draft or Hidden label. Looks saved meanwhile may already hold such products; their chips show up now.
- **Blocks:** a block switched off in the builder no longer vanishes from it; it shows dashed and faded, as intended.

## 0.1.286 — 2026-11-11 — No flash of light mode behind Cloudflare
- **Admin and default theme:** on sites where Cloudflare's Rocket Loader is on, the dark mode showed a moment of light mode on every page load, because Rocket Loader ran the colour-mode script after the first paint. The script is now marked for Rocket Loader to leave alone (`data-cfasync="false"`), so dark pages load dark again.

## 0.1.285 — 2026-11-11 — File many entries under a term
- **Content lists:** tick entries (or use "select all"), then choose **Add to** or **Remove from** a term in the Bulk action menu, for example *Add to Collections: Balos*. Their other terms stay, and the history keeps each entry as it was. Works for every taxonomy of the type: collections, product categories, categories, tags.
- **MCP:** `file_entries` does the same for up to 500 entries in one call, so an assistant no longer changes products one by one. A connection with only **Shop: change** may file products under collections and product categories.

## 0.1.284 — 2026-11-11 — A filter bar and taxonomy columns in content lists
- **Admin:** every content list has a filter bar that is always open: search, Status and one dropdown for each taxonomy the type uses (products: Product categories and Collections; posts: Categories and Tags; any custom taxonomy too). Each dropdown takes several values, shows how many entries each term has, and a term takes in the terms below it. The list updates when a dropdown closes, a choice changes, or typing stops.
- **More filters:** main image (with or without), last updated between two days, author (when entries have one) and, for products, stock (in, low, out or not tracked).
- The filters in use show as chips you can remove one by one, and stay in the address, so a filtered list can be bookmarked or shared. Bulk actions and "select all" follow them.
- The product search also looks at the SKU.
- **Columns:** a list shows a column for each of its taxonomies in use, with the terms of each entry; clicking a term filters the list by it.

## 0.1.283 — 2026-11-11 — Shift-click in admin lists
- **Admin:** in the lists of every content type, Media, Redirects, form submissions and taxonomy terms, tick one box and shift-click another to tick (or clear) every row between them. "Select all", the counters and the bulk bars follow.

## 0.1.282 — 2026-11-11 — Sales summary through MCP
- **MCP:** `sales_summary` tells an assistant what the shop sold between two days: orders, units, sales, discounts, shipping, VAT, refunds and the average order, per day, week or month, and the best sellers by product, variant, category or collection. Only paid orders count unless asked otherwise, and no customer is named.
- Step 6 of `docs/mcp-shop-plan.md`; what is left is a real run on the demo shop.

## 0.1.281 — 2026-11-11 — Orders and coupons through MCP
- **MCP:** assistants can list and read the shop's orders (lines, money, addresses, timeline) and move them along: on hold, processing, shipped with carrier and tracking number, completed or cancelled, with a note and, when asked, an email to the customer. A cancelled order gives its stock back, as in the admin.
- Money stays with you: an order is never marked paid or refunded through MCP, and refunds are made in Shop › Orders.
- Coupons can be listed, made, changed, renamed and deleted.
- Orders need a new permission, **Shop: orders**, unticked until you tick it, since they hold customers' names and addresses. Deleting a coupon needs **Shop: delete**.
- Step 5 of `docs/mcp-shop-plan.md`.

## 0.1.280 — 2026-11-11 — Categories, collections and deleting through MCP
- **MCP:** assistants can add, rename and change product categories and collections (names and texts in each language, address, picture, a collection's number, colours and quote), and remove them. They work as in the admin: a new address keeps the old one working, and a removed category is taken off its products.
- `archive_product` takes a product off sale in every language and keeps its prices and stock; `delete_product` deletes it as Delete in the admin does, kept in History and with its visitors sent to the shop.
- Deleting and removing need a new permission, **Shop: delete**, unticked until you tick it.
- Stock set through MCP now shows on the site at once.
- Step 4 of `docs/mcp-shop-plan.md`.

## 0.1.279 — 2026-11-11 — The shop through MCP
- **MCP:** Claude, ChatGPT and other assistants can work on the shop: `shop_info`, `list_products` (with filters for category, collection, stock, sale and more) and `get_product` read it; `update_prices` changes up to 200 prices at once (a price, a "was" price, a sale started or ended, per product or variant), showing what would change first and saving only when told; `set_stock` sets or adjusts stock. Products are made and changed with `create_entry` and `update_entry`.
- Two new permissions, **Shop: read** and **Shop: prices and stock**, are unticked until you tick them, on the consent screen and in Admin > MCP. The tools appear only while the shop is on.
- Each connection's **Rules** gain two limits: how far a price may move in one change (50% by default, also when a product is changed with `update_entry`) and how many shop changes it may make in 24 hours (500).
- Step 3 of `docs/mcp-shop-plan.md`.

## 0.1.278 — 2026-11-11 — Variants on sale
- **Shop:** each variant has a **Was (€)** price of its own, so one finish or size can be put on sale alone. Left empty, the variant has the product's. On the product page the old price shows, struck through, when a variant on sale is chosen, and hides for one that is not.
- The product feed (Google, Meta) gives each variant its own "was" price and sale price.
- **Import from WooCommerce:** a variation on sale keeps its regular price as its "was" price.
- Through MCP, a variant's `compare_at_price` is written like its price (`docs/mcp-shop-plan.md`, step 2).

## 0.1.277 — 2026-11-11 — Every kind of field through MCP
- **MCP:** a connection can now write prices and other decimals, pictures, galleries, lists of rows (a product's variants and options) and links to other entries, so a product can be made or changed in full from Claude or ChatGPT. Pictures must be in the media library (`add_image_from_url` first); other entries are given by their address, such as `makers/acme`. A bad value is refused with the reason, inside rows too, and nothing is written.
- Fields shared by the translations (a product's price) change in every language at once, as in the admin.
- `site_info` says what each field takes and whether it is shared; `get_entry` gives linked entries as addresses.
- First step of `docs/mcp-shop-plan.md`: running the shop through MCP.

## 0.1.276 — 2026-11-11 — Tests follow the last two releases
- The search, geo, relations and taxonomies tests now expect what 0.1.274 and 0.1.275 do: lists, search and maps show someone signed in what visitors see, and a removed term is taken off its entries. No change to the site.

## 0.1.275 — 2026-11-11 — Drafts only on their own page
- Someone signed in to the admin no longer sees drafts in the site's lists: type archives such as /products, search, product grids, latest entries, looks and maps show what visitors see. A draft still opens at its own address and in the editor's Preview.

## 0.1.274 — 2026-11-11 — Removed terms leave the entries too
- **Taxonomies:** removing a term (a category, a tag, a product category, any taxonomy's) and saving now also takes it off every entry filed under it, in every content type and language, so the site stops showing it. Only that field of each entry changes.
- Terms removed before this release are named on their taxonomy's screen, with **Take them off the entries**.

## 0.1.273 — 2026-11-11 — Picture quality
- **Settings › Basics › Picture quality:** Standard (as before: WebP at 72, AVIF at 50), High (85 and 65) or Best (92 and 80). The copies of the pictures in the sizes a page needs are made at that quality, so photos keep more detail, at the cost of larger files. A change applies to every picture: the new copies are made as pages ask for them, and the old ones are removed after a week.

## 0.1.272 — 2026-11-11 — Import & export in Shop settings
- **Shop settings › Import & export:** a new tab that holds the products' CSV (Export CSV, Import CSV) and the WooCommerce import, which moves here from its own item in the Shop menu. The old address opens the tab.
- The products list no longer has the Import CSV and Export CSV buttons; the other content types keep them.

## 0.1.271 — 2026-11-11 — Shop › Import from WooCommerce
- **Shop › Import:** a WooCommerce shop brought over from the admin, in three steps. **Connect:** the shop's address, its read keys (optional; kept with the shop's secrets, never shown again, forgotten when the import is done), the language of its texts and the customers' CSV. **Review:** a dry run that changes nothing, with the products, categories, pictures and redirects it found, what cannot be carried over, each product's address here and whether it is new, updated or left alone, and the report and redirects list to download. **Import:** the redirects and replacing the site's own products as choices, then a progress bar, and links to what to look at next.
- Reading the shop and importing it are background jobs: the screen keeps them going while it is open, the site's scheduled tasks when it is not, and the pictures go a slice at a time, so a large shop does not run into the server's time limit. Running it again updates what it brought.

## 0.1.270 — 2026-11-11 — The importers ship with releases
- The WordPress and WooCommerce importers are now in the release package, as `src/Cli/import-wordpress.php` and `src/Cli/import-woocommerce.php`: on a live site, `php src/Cli/import-woocommerce.php https://shop.example` in its folder, with the same options. In the repository `scripts/import-*.php` still work and point there. They live inside `src/` because an older site's updater refuses a new single file outside its folders. They run only from the command line.

## 0.1.269 — 2026-11-11 — The WooCommerce import with REST keys
- **WooCommerce import:** the REST keys go in a Basic-auth header, and in the query only when a shop refuses the header. A shop behind Cloudflare refused them in the query (403), since WooCommerce saw plain http at the origin.
- With the keys, product categories get their old addresses too, so their redirects from `/product-category/…` are made: the REST API gives none, so they come from the public Store API, or from the category's slug path.

## 0.1.268 — 2026-11-11 — The Mosaic hero fits its column
- Hero › Mosaic: the three pictures stay inside their column. The grid took its height from the row and its 5:4 shape then made it wider than the column, so the two small pictures were cut at the right edge; it now takes the column's width and the shape sets the height.

## 0.1.267 — 2026-11-11 — Two tests brought up to date
- The analytics test ran its clean-up at a date counted from a fixed day, so from 11 November the visits of the day it ran were newer and stayed; it now counts from the day it runs.
- The permission check lists the Shop manager (0.1.263) among the built-in roles, with a column of what it may open: the dashboard, content, media, taxonomies, Analytics, Shop settings and its own profile. No change to the CMS itself.

## 0.1.266 — 2026-11-11 — Preferred source on Google
- **SEO › Social › Preferred source on Google:** a button that lets readers signed in to Google pick the site as a preferred source, so its articles show up more often for them in Top Stories. Off by default; once on, a card after the article and a link in the footer, and a chip above the title when chosen, on the content types chosen (Posts when none is). A plain link to Google's page for the site's domain, with no script of Google's; a site with no domain of its own (in a folder, no address, a local name) shows none, and the screen says why.
- **Preferred source on Google block** (Convert): the button for an About or "Follow us" page, as a card with a line of text or a button alone, whether the setting is on or off.
- Texts in Greek and English, the theme's colours and dark mode; `docs/seo.md`.

## 0.1.265 — 2026-11-10 — Coupons for chosen products
- Shop › Coupons: a coupon can be limited to products, as many as wanted, chosen with a search picker (as Complete the look in the product editor). With collections too, a piece counts when it is in one of them or is one of the products. The list shows how many.

## 0.1.264 — 2026-11-10 — Cookie settings
- With the Meta Pixel on and consent asked, the footer's copyright line has **Cookie settings**, which opens the banner again, so a visitor can change their answer as easily as they gave it. Any link to `#cookie-settings` (a menu item) does the same. Saying no after yes reloads the page without the Pixel.

## 0.1.263 — 2026-11-10 — Meta Commerce, the Pixel and the Shop manager
- **Product feed** at /feeds/products.xml (?lang= for another language), for Meta Commerce Manager, Instagram Shopping and Google Merchant Center: the physical products with prices, sale prices, pictures, availability, brand, identifiers and the Google category; each variant an item of its product's group. Switched on in Shop settings › Marketing.
- **Meta Pixel** with the shop's events (PageView, ViewContent, AddToCart, InitiateCheckout, Purchase), the feed's ids, and a consent banner in the site's languages (or the site's own consent tool through `gnozioConsent.grant()`). Not loaded for people signed in to the admin.
- **Conversions API:** a paid order's purchase is also sent from the server, only for a visitor who agreed, hashed as Meta asks and with the page's event id so it is counted once. The access token is kept as a secret; a test event can be sent from the tab.
- **Shop manager**, a new built-in role: products, media, collections, orders and customers, Shop settings and Analytics; no site settings or users.

## 0.1.262 — 2026-11-09 — The search preview in dark mode
- Entry form, SEO tab: the title and address in the search preview are readable in dark mode.

## 0.1.261 — 2026-11-09 — The orders table lines up
- Customer account: the columns of the orders list line up from row to row, the status pill fits its text, the amounts are aligned right, and the heading has room above the list.

## 0.1.260 — 2026-11-09 — Files in the product
- Digital products: a product's files are uploaded and removed in its Downloads card, at once and without saving. The card warns when there is no file.
- Shop › Files is now an overview: totals, and for each file its product (with a link to edit it), size, date, orders, downloads and last download. Digital products with no file are listed.

## 0.1.259 — 2026-11-09 — Icons for Products and Looks
- Admin sidebar: Products has a price tag and Looks a clothes hanger, instead of the plain lines.

## 0.1.258 — 2026-11-09 — A tidy product form
- Product details: the fields are in cards (Price, Pictures, Description, Options and variants, Stock, Shipping and more), with the kind of product as chips at the top.
- Only what applies to the chosen kind shows: Stock and Shipping for a physical product, Downloads for a digital one, Subscription for a subscription. A switch that no longer applies turns off.
- Content types: a field's `when` now works in the entry form, and two new settings, `group` (the card a field sits in) and `chips` (a short choice drawn as chips).

## 0.1.257 — 2026-11-09 — The accent on title blocks
- Archive title and Entry title: with the accent tone, the title band shows the colour scheme's accent. Until now the band was painted dark over it. A band with a picture keeps its dark base.

## 0.1.256 — 2026-11-09 — The Atelier home page
- Hero: two new optional fields, **Line above the heading** and **Small note** (under the buttons).
- Term tiles, list layout: the term whose picture is showing is marked, from the first one on.
- The shop's Atelier home page layout uses both new fields and has a colour band above the maker's section.

## 0.1.255 — 2026-11-09 — Filters keep their place
- Choosing a filter or a sort order on a list reloads the page at the filters, clear of a header that stays on screen, instead of at the top.

## 0.1.254 — 2026-11-09 — A look of one product
- Shop the look on a product's page: a look that holds only that product still shows, with that product. Until now the block disappeared.

## 0.1.253 — 2026-11-09 — Options without variants
- A product with options and no variants can be added to the cart: any combination of its options, at the product's price and from its one stock. The choice shows in the cart and on the order. Until now such a product was refused as not available.

## 0.1.252 — 2026-11-09 — Shop the look: the pieces in turn
- **Show the pieces in turn**, a new option of Shop the look: each piece lights up with its note on the picture and its row in the list, then the next, in a loop. It runs only on screen, waits while a visitor points at the look, stops once they open a note, and stays still for visitors who ask for less motion.
- The shop's layouts and starting templates have it on.

## 0.1.251 — 2026-11-09 — Options for an editorial shop design
- **Product card** block for the card of a list of products: picture, second picture on hover, name and price.
- **Header:** search, account and cart can be words, with the cart's count in brackets; the band of colours can use the collections' lighter tones.
- **Divider:** the thread can use the terms' surface tone.
- **Shop the look:** heading beside the picture, total in the button; Complete the look can show the picture and an add button for each piece. Pieces and looks show their collection's dot.
- **Entry list:** a picture after a chosen number of entries, the term's by default.
- The shop's layouts and starting templates use these.

## 0.1.250 — 2026-11-09 — Ready-made shop layouts and sections
- **Four complete page layouts** while the shop is on: Horizon and Atelier home pages, a collection page and a product page. The last two are offered in the editors of Archive Layouts and Single Layouts.
- **Thirteen ready-made sections**: heroes, collections, new pieces, looks, the story, trust and newsletter, and parts of the collection and product pages. Greek and English, with placeholder text.
- A collection's page starts from the chapter, chips, pieces, its look and the next chapter; the product page starts with Complete the look.
- Shop the look with no look chosen finds one: on a collection's page one with a piece of that collection, on other pages the newest.
- Ready-made sections and layouts appear only where all their blocks exist.

## 0.1.249 — 2026-11-09 — The checkout's country list
- The checkout's country list is never empty: while no shipping zone names a country it offers every country the shop knows. Once zones name countries, it shows only those.
- Greece comes first in the list, the other countries alphabetically after it.

## 0.1.248 — 2026-11-08 — HTML emails and the WooCommerce import
- **HTML emails:** the shop's emails go as text and HTML (SMTP multipart/alternative, SES Html body): the shop's colour, logo, the order as a table, the bank accounts, downloads and a button, a footer line. The email log says whether one had HTML.
- **Shop settings › Emails:** HTML on or off, the colour, a logo and a footer line, and each email's subject and opening text in each language (blank: the theme's words), with a preview per language and a test email.
- **WooCommerce import** (`scripts/import-woocommerce.php`): a dry run by default, `--apply` to import product categories (with their tree), products with options, variants, prices, SKUs, pictures, weights and stock, downloads, drafts, the redirects from `/product/…` and `/product-category/…`, and customers from a CSV of the old site's users. Read-only REST keys in `WC_KEY`/`WC_SECRET` give everything; without them the public Store API.
- Customers brought from WordPress sign in with their old passwords (phpass, WordPress 6.8's bcrypt, old MD5), hashed again on the first sign-in.
- Tests: `tests/unit/shop-emails.php`, `tests/http/shop_emails_test.py`, `tests/unit/woocommerce-import.php`.

## 0.1.247 — 2026-11-08 — Subscriptions
Phase 7 of the shop (`docs/shop-plan.md`). Nothing changes on a site until a product's Kind is Subscription.
- **Subscription products**: charged every 1–12 weeks, months or years, with an optional sign-up fee and a number of renewals (0: until cancelled).
- The checkout asks for an account and offers only Viva Wallet, allowing the card to be charged again. The subscription starts once its first order is paid.
- **Renewals** are charged by the cron script (and at most hourly from Shop › Subscriptions), each as an order of its own, never twice for one period. A refused charge is tried again after 1, 3 and 7 days, the customer emailed each time, then the subscription is cancelled.
- The customer's account lists their subscriptions, with **Cancel** and, for one past due, **Pay now** (the card used becomes the subscription's).
- **Shop › Subscriptions**: by status, each with its orders; pause, resume, skip the next period, cancel.
- Not yet checked against a real Viva demo account; Cardlink subscriptions come later.
- Tests: `tests/unit/shop-subscriptions.php`, `tests/http/shop_subscriptions_test.py`.

## 0.1.246 — 2026-11-08 — Digital products
Phase 6 of the shop (`docs/shop-plan.md`). Nothing changes on a site until a product's Kind is Digital product.
- **Digital products** are sold: two new fields, *Downloads per purchase* and *Days to download* (0: no limit).
- **Shop › Files** uploads each digital product's files. They are kept in `storage/shop-files` under a random name, never served by the site.
- A cart of downloads only has no shipping step, no gift and no cash on delivery; a mixed cart ships as usual.
- When the order is paid (or completed, when paid on delivery), each file gets a signed link with its count and days: in the paid email, on the order's page and in the account. A cancel or refund turns it off; the order's screen shows the counts and can **allow it again from the start**.
- Tests: `tests/unit/shop-downloads.php`, `tests/http/shop_downloads_test.py`.

## 0.1.245 — 2026-11-08 — Card payments through Cardlink (Eurobank, Alpha, Cardlink)
Phase 5 of the shop (`docs/shop-plan.md`). Nothing changes on a site until the shop is on and Cardlink is set up.
- **Cardlink** on **Shop settings › Payments**: the acquirer (Cardlink, Nexi/Alpha Bank, Worldline/Eurobank), test mode, the Merchant ID, the shared secret (kept apart, never shown again, never exported), installments by amount, and **Save and check connection**. The same keys as Cardlink's WooCommerce plugin.
- At the checkout, the customer goes to a short page that asks for installments where the amount allows them, then on to the bank's card page. The bank's answer pays the order only when its digest, merchant and amount are right, once; the emails go out then. A cancel leaves the order waiting with **Pay now**.
- An order whose answer never came (the browser closed) is asked about at the bank before it is cancelled: paid after all, it is paid.
- **Refunds** in part or in full from the order's screen; on the day of the payment, a void when the bank cannot refund yet.
- Not yet checked against a real Cardlink test account.
- Tests: `tests/unit/shop-cardlink.php`, `tests/http/shop_cardlink_test.py` (against a fake Cardlink).

## 0.1.244 — 2026-11-08 — Card payments through Viva Wallet
Phase 4 of the shop (`docs/shop-plan.md`). Nothing changes on a site until the shop is on and Viva Wallet is set up.
- **Viva Wallet Smart Checkout** on **Shop settings › Payments**: Merchant ID, API key, Client ID and secret (kept apart, never shown again, never exported), demo mode, the payment source, installments by amount, and **Save and check connection**. The card lists the success, failure and webhook addresses to set at Viva.
- At the checkout, cards, Apple Pay, Google Pay and IRIS come first. The order waits for its payment with its stock held; the customer pays on Viva's page and comes back to the order's page. An order is paid only after Viva's API confirms the transaction for its exact amount and number, once; the emails go out then. Viva's webhook pays it too, if the customer closed the page.
- An unpaid order can be paid again (**Pay now**) while its stock is held, and is cancelled when the hold runs out. If Viva cannot be reached, the order is not placed.
- **Refunds** in part or in full from the order's screen; all of it makes the order refunded. The order's screen lists its payments.
- Not yet checked against a real Viva demo account.
- Tests: `tests/unit/shop-viva.php`, `tests/http/shop_viva_test.py` (against a fake Viva).

## 0.1.243 — 2026-11-07 — The shop's cart, checkout, orders and accounts
Phase 3 of the shop (`docs/shop-plan.md`). Nothing changes on a site until the **Products** content type is switched on.
- **Cart and checkout** at `/cart` and `/checkout` (under each language's prefix): Add to cart on the product page opens a cart drawer without leaving the page; the header shows the account and the cart with its count. The checkout is one page: contact, address (with an invoice's company and VAT number), shipping worked out from the country and postcode, gift wrapping and a gift note, the way to pay, the terms. Everything is priced again on the server; product pages stay cacheable (the shop's pages have their own session).
- **Payments:** bank transfer (the order waits on hold, its page and email show the shop's accounts with the order number as the reference) and cash on delivery (with a fee, limited to some zones). Viva Wallet and Cardlink come next.
- **Orders:** numbers follow on within a year after the prefix (AL-2026-00001); stock is taken when the order is placed and put back when it is cancelled, with the coupon's use; VAT is kept on each line. **Shop › Orders**: status chips, search, dates, a CSV with a row per line and its VAT; each order with its timeline, status changes, shipping with tracking, notes, its email again and a packing slip.
- **Customers' accounts** at `/account`: sign up, sign in (throttled), a new password by email, confirming the address (guest orders with it then join the account), the orders, details and address, deleting the account. **Shop › Customers** lists them with their orders.
- **Coupons** (**Shop › Coupons**): a percentage or an amount off, or free shipping; a minimum, dates, uses in all and per customer, only some collections.
- **Shop settings** gains **Shipping** (zones by country and postcode prefix; flat, free over an amount, by weight, pickup at a store), **Payments** and **Accounts**.
- **Emails** in the order's language, plain text: order received, the shop's notice, paid, shipped, cancelled, refunded, confirm the address, a new password. Their texts are theme strings (Translations). The HTML version and an Emails tab come later.
- **Blocks:** **Shop the look** (a look's picture with its pieces, the total and Add the look; Complete the look on a product's page), **Looks** and **Mini cart**. Switching the shop on gives the product and look pages their starting templates, unless the site already chose a layout.
- Tests: `tests/unit/shop-checkout.php`, `tests/http/shop_checkout_test.py`.

## 0.1.242 — 2026-11-07 — The shop's catalogue and design blocks
The first two phases of the shop (`docs/shop-plan.md`). Nothing changes on a site until the **Products** content type is switched on.
- **Products** (a catalogue type, off by default): price, old price, VAT rate, SKU, barcode, brand, pictures, a picture on hover, options and variants, Details sections and "Complete the look". Switching it on turns the shop on: **Looks** comes with it, the **Collections** and **Product categories** taxonomies are written, and **System › Shop settings** appears (General: store, currency, VAT rates with the Greek defaults, order number prefix, how long unpaid orders hold stock, guest checkout, terms and returns pages). Two new permissions: `shop.orders` and `shop.manage`.
- **Shared fields**: a field marked `shared: true` in a type's YAML has one value for every translation; saving one language writes it into the others. Products share their price, SKU, options and variants; a translation names the options in its own words ("Gold = Χρυσό").
- **Stock** is kept in the database (`shop_stock`), edited in the product's **Stock** box, one row per variant; holding pieces for an unpaid order can never sell the same last one twice.
- **Collections** have a chapter number, three tones (background, surface, deep, with a contrast warning) and an intro quote. A collection's page and its products' pages take its tones in light mode.
- **Shop blocks**, there only while the shop is on (`requires: shop` in a block.yaml): Product grid (with a picture between the cards), Product gallery, Product summary (options pick the variant's price and stock), Product details and Product price. Starting templates for the product page and the list. Products have Product structured data with their Offer.
- **Design blocks for every site**, from the ALALEON design: Divider › Band of colours, Quote › Statement, Hero › Mosaic, Text and image › Story, Features › Strip, Archive title › Chapter, Filters › Chips, and new blocks **Term tiles**, **Next term**, **Newsletter** and **Image hotspots**. Header › Band of colours puts the collections' colours above the header.
- The cart, checkout and payments (Viva Wallet, Cardlink) come in the next phases.
- Tests: `tests/unit/shop-catalogue.php`, `tests/http/shop_test.py`, `tests/http/design_blocks_test.py`.

## 0.1.241 — 2026-11-06 — AI publishing in dark mode
- **Dark mode fixes** in Manage > AI publishing, made in the admin's shared dark styles so other screens benefit: dark violet text on violet (the week view's writing chips, the Runs tab's *Working* line, the posts list's AI pictures bar) is now light violet; violet borders are toned down; chosen day, content-type and term chips get a soft blue tint instead of staying light blue; pink badges have a dark version.
- The leftover "(used from phase 3)" note is gone from the *Writing model* label in Settings.

## 0.1.240 — 2026-11-06 — A title pattern for AI schedules
- **Title pattern** (optional) in a schedule's *What* card: a fixed title with tags, for example `Weekly news: {title} – {date}`. `{title}` is the model's title, `{term}` the name of the post's first term (`{term:category}` of one taxonomy), `{date}` the post's date in its language (`{date:d/m/Y}` in a PHP date format), `{weekday}`, `{day}`, `{month}`, `{year}`, `{week}` (ISO week) and `{schedule}`. The date is the one the post goes out on. An empty tag takes its separator with it; an unknown tag stays as written. Empty, the model writes the title as before.
- The model is told the pattern, so its title fits into it. Its own title is kept as `ai_title` in the front matter, and the repeat check compares that, so fixed words shared by every post do not make them look alike.
- Tests: `tests/unit/ai-writer.php`, `tests/http/ai_publishing_test.py`.

## 0.1.239 — 2026-11-06 — No repeated AI posts, MCP and automatic main pictures
- **No repeats**: every AI schedule run is shown the site's published and scheduled posts of the same type and language from the last 60 days, whoever wrote them, and told not to repeat them. After writing, a post with a near-identical title (accents, case and punctuation aside) or sharing at least two sources, half of its own, with a recent post is sent back once; a second repeat fails the run with the similar post linked, and nothing is saved.
- **What a failed run looked at**: failed runs keep how many searches the model made, what it searched for and the pages it used, shown under *What it looked at* on the Runs tab.
- **MCP**: a new `generate_main_image` tool makes the main picture in the site's house style (an existing one is kept unless `replace` is set); `create_entry` and `update_entry` accept `image_brief`, the picture's subject; `get_entry` shows the picture's status. The server's instructions ask assistants to use the tool instead of making pictures in the chat.
- **Automatic main pictures**: *Instructions › Pictures* can make a main picture for the content types you tick, when a published or scheduled entry is saved without one from the editor or through MCP.
- **Fix**: the editor's save dropped the `ai_schedule`, `ai_sources` and `image_brief` front-matter keys, so posts written by schedules since 0.1.235 lost their schedule link and sources. They are kept now.
- Tests: `tests/unit/ai-writer.php`, `tests/unit/mcp-images.php`, `tests/http/ai_publishing_test.py`.

## 0.1.238 — 2026-11-06 — A week calendar of the AI schedules
- **Manage > AI publishing > Schedules** has a **List | Week** switcher at the right of the tab row; the choice is remembered.
- **Week**: Monday to Sunday in the site's time zone, today shaded, every run of every schedule a chip at its time: planned, off, writing, scheduled, published, draft, waiting for its picture, failed (the reason on hover), missed, or post deleted. A written run shows its post as it is now. A chip opens the post, the failed runs or the schedule. Arrows for the previous and next week, and *This week*.
- **+ Add** on any empty hour opens a new schedule set to that day and time.
- Tests: `tests/unit/ai-writer.php`, `tests/http/ai_publishing_test.py`.

## 0.1.237 — 2026-11-06 — AI schedules search the web and read feeds
- **Search the web while writing**, on by default for every schedule (existing ones included): the model searches and reads while it writes, prefers official and primary sources, and gives the addresses it used. The sources are kept with the post and, unless you untick it, listed as links at its end. *What to search for* steers it. Each search is billed by OpenAI and counted on the Usage tab (fill the search price of your model in the price table).
- **Feeds and pages** in a schedule's new **Material** card: RSS or Atom feeds, of which each run takes the newest items it has not used (a number per post, no older than N days), so an item is written about once; and pages read every run. They are passed to the model as quoted information, never as instructions. Greek sites in older encodings read correctly.
- **When the model cannot write a real post** (the facts cannot be found or confirmed, the material says nothing useful), nothing is saved and no picture is made: the run fails on the Runs tab with the model's reason. Feeds with nothing new and search off stop the run before OpenAI is called.
- `php src/ai-check.php --search` tries web search with your key and model.
- Tests: `tests/unit/feed-reader.php`, `tests/unit/ai-writer.php`, `tests/http/ai_publishing_test.py`.

## 0.1.236 — 2026-11-06 — Bylines in every title area, feed times, wider titles
- The line above an entry's title (author, categories, date) now shows in every page layout, not only on the post template: the sidebar layout (also chosen by the table of contents), the generic single template and the **Entry title** block draw it too. The default layout adds tags and the site's own taxonomies. One shared piece, `components/entry-byline.twig`, draws it everywhere; **Single Layouts** offers the byline switch for every content type but pages and forms.
- RSS feeds give each entry the time of day it was made, not 00:00, when its date is a day only (as lists already order them).
- The title in the default title area can run to 32 characters a line (was 22), about as wide as the line under it.
- Tests: `tests/unit/feed.php`, `tests/unit/entry-bindings.php`.

## 0.1.235 — 2026-11-06 — AI publishing: schedules that write posts
- **Manage > AI publishing > Schedules** (new, the first tab once there is a key): each schedule writes **one post each time it runs**, on the days of the week and at the time you choose (in the site's time zone), with optional start and end dates. It is written ahead (30 minutes by default) and goes live on the minute. For twenty posts a day, add twenty schedules; **Duplicate** makes it quick.
- Each schedule says what its posts are about in a few lines, the content type and language, categories that are always given and taxonomies the model may choose from (only existing terms), what to avoid in the text and in the picture, what the pictures show, and the result: **published at its time**, **published as soon as it is ready**, or **kept as a draft**. **Run now**, **Switch off**, **Duplicate** and **Delete** on each.
- **Instructions > Writing** (new): the writing instructions every post starts from, what never to write, facts about the site, and the byline.
- A run asks OpenAI for the post as structured JSON, checks it (title, length, no HTML, terms from the list) and asks once more if it falls short, saves it as a draft through the editor (history, address and categories as usual), makes its picture in the house style from the writer's picture description, and then gives it its status. With **Publish only with a picture** (on by default) a post whose picture fails stays a draft. Each run is told the titles the schedule wrote before, so it does not repeat them. A slot runs once; one missed by more than an hour (site or cron down) is skipped.
- **Runs** shows posts and pictures together and keeps working while the page is open. Posts written by a schedule carry an **AI** badge in the content list.
- Tests: `tests/unit/ai-writer.php`, `tests/http/ai_publishing_test.py`; `tests/unit/site-limits.php` derives every level from the measured size of the empty database.

## 0.1.234 — 2026-11-06 — The AI pictures bar leaves when the pictures are done
- On a content list, the purple **AI pictures** bar now shows only while pictures are waiting or being made, and afterwards only if some failed (with **See why**). A run that went well leaves just the **AI picture** chip on each row.
- Tests: `tests/http/ai_publishing_test.py`.

## 0.1.233 — 2026-11-06 — AI pictures for many posts at once
- **Content list > Bulk action > Generate main images (AI)**: tick posts (or select all matching) and the site makes one picture for each, in the house style of **Manage > AI publishing**, and sets it as the main image. Posts that have a main image are left as they are unless **Replace existing images** is ticked (the old picture stays in the Media library and in the history). The confirmation says how many pictures will be made and about what they cost.
- Each picture is made from its post's **title and excerpt** (else the start of its text), as Generate in the editor does. They are made one at a time in the background: the list shows **Making AI pictures: 7 left · 5 done** and works the next one while it is open; the cron job goes on without it. Each row shows a chip: waiting, making, **AI picture**, or failed with the reason. A post that got a main image meanwhile, or was deleted, is skipped before anything is paid for.
- **Manage > AI publishing > Runs** (new tab): every picture made, from the editor, a test or in bulk, with its post, subject, result and cost; **Retry** a failed one, **Cancel** a waiting one, or cancel all that wait.
- The admin stylesheet is rebuilt, so the layout and colours of the AI publishing screens added in 0.1.232 show as intended.
- Tests: `tests/unit/ai-pictures.php`, `tests/unit/content-screens.php`, `tests/http/ai_publishing_test.py`.

## 0.1.232 — 2026-11-06 — AI publishing: pictures in the site's own style
- **Manage > AI publishing** (new; the `ai.manage` permission, given to super admins and admins). The site makes main images itself with OpenAI, from one house style, so every post gets the same look. Three tabs:
  - **Instructions**: the house style (sent word for word), what to avoid in the picture, up to four **reference pictures** from the Media library whose style new pictures follow, shape, quality, format, variants, and a **Test picture**.
  - **Settings**: the OpenAI key (kept on the server only, never shown again, exported or logged), the picture and writing models read from the key's own list (**Check key**), monthly caps in estimated cost and in pictures (stop or warn only), and an editable **price table**. A short guide says how to get a key.
  - **Usage**: the exact tokens of every call and their estimated cost, by day, source, kind and model, with last month, a month-end forecast and **Export CSV**.
  - **Pause all / Resume** at the top. When OpenAI says there is no credit left, everything pauses with a notice.
- **Editor > Media > Main image > Generate with AI**: say what the picture shows (filled from the title and excerpt), add something to avoid for this picture, make 1–4 variants, and **Use this** puts one in the Media library (tagged `generated`, with alt text) as the main image. Editors can use it too.
- Pictures are made in the background and work while the editor waits, after visits, and from the **cron job**, which now also makes waiting AI pictures. A model OpenAI no longer offers, a refused key or a server without curl each fail with a plain sentence; rate limits are retried later.
- For developers: `AiHttp` (provider calls), `JobRunner` (background jobs, `jobs` table), `OpenAiProvider`, `AiSettings`, `AiUsage` (`ai_usage`), `AiPictures` (`ai_pictures`), and `php src/ai-check.php`, a command-line check of a real key. The plan is `docs/ai-publishing-plan.md`; schedules that write posts come next.
- Tests: `tests/unit/ai-http.php`, `tests/unit/job-runner.php`, `tests/unit/ai-pictures.php`, `tests/http/ai_publishing_test.py`; `tests/unit/site-limits.php` no longer assumes the empty system database stays under 80% of 1 MB.

## 0.1.231 — 2026-11-06 — One place for the cron job
- **Admin > System > Cron job** now recommends the job **every 5 minutes** (`*/5 * * * * php '…/src/cron-backup.php'`), as the installer does, and says everything it does: scheduled entries, missing picture sizes and the automatic backup. It also says where to add it in CloudPanel and cPanel. The health checks are unchanged.
- The **"When does it run?"** box on the Backups screen is gone; the cron line is on the System screen.
- Tests: `tests/unit/cron-status.php`, `tests/http/backup_schedule_test.py`.

## 0.1.230 — 2026-11-06 — The installer's last screen says what is left to do
- The installer's last screen now always shows the **cron job** to add, with this site's real path and a copy button: `*/5 * * * * php '…/src/cron-backup.php'`. That one job publishes scheduled entries, writes picture sizes and takes the automatic backups. It also says where to add it in CloudPanel and cPanel.
- The **nginx block for ChatGPT** (MCP) is on the same screen, as before only where the server was not seen sending those files as JSON.
- The screen no longer opens the admin by itself after a moment: **Open the admin** does, so there is time to copy the lines.
- Tests: `tests/http/installer_test.py`.

## 0.1.229 — 2026-11-06 — A smaller backup before an update
- The **verified backup** on the Updates screen is now a **data backup**: the system database, `content/`, `custom/` and the form files (`storage/form-uploads/`). This is what the new version can change once it runs, for example when it folds older form copies together on its first visit or changes the database.
- It leaves out the **code**, which the update keeps itself in `storage/updates/<version>/previous` and which a restore never puts back, and **`public/uploads/`**, which no update changes. The scheduled and manual full backups still hold the uploads. The backup is much smaller and faster on sites with many images.
- The Backups screen labels these archives **Data**. A restore from one offers only the areas it holds.
- Tests: `tests/unit/backup-admin.php`.

## 0.1.228 — 2026-11-06 — Typography is complete: buttons, forms and font details
- **Theme > Typography > Buttons and forms**: the size, weight, case and new **letter spacing** of button text, the size and weight of labels, and a new **field text size** (never below 16px, so phones do not zoom into a field). They moved from Branding's Buttons and Forms cards, which keep the height, padding, corners and colours. Saved values are unchanged.
- **Fonts**: an **Interface** font for menus, buttons, labels, eyebrows, dates and breadcrumbs (the text font by default, the heading font, any stack, or your own family), a **Code** font (system monospace or your own family), **Numbers** (same width in tables and dates, or old-style in text) and **Ligatures** (off, or extra where the font has them). Your own fonts can now be used for the interface and for code too.
- **Text**: a **text size on phones**, **justified** article text (with hyphenation) and **hyphenation** that follows each page's language.
- **Headings**: **balanced line breaks**, or no lone last word.
- Fixed: since 0.1.226 the new Typography settings were also listed in Branding's "More" card, so they appeared twice on the screen. They are now only on the Typography tab, and a test checks that no setting appears twice.
- Tests: `tests/unit/branding-extras.php`, `tests/http/branding_test.py`.

## 0.1.227 — 2026-11-06 — Every heading level and more text elements
- **Theme > Typography > Headings** now sets **H1 to H6**, each with a size (a step of the scale), weight, line height, letter spacing and a new **Case** (as typed, capitals, first letters, small capitals). A case set for one level wins over the heading case above it.
- **Text elements** adds the **eyebrow**, **meta** (dates, bylines, categories), **quotes** (the Quote block and quotes in text), **captions** (under pictures and videos; they win over Small text) and **card titles** (lists of entries, not their large lead story), next to Lead and Small, with the same five choices.
- **Style samples** in the preview now shows every element of the tab, the menus, a dropdown, breadcrumbs and the footer, so each choice can be seen before saving.
- The rows of the tab have even columns, so every choice reads in full.
- As before, "Theme" adds nothing, so a site looks the same until a value is chosen.
- Tests: `tests/unit/branding-extras.php`, `tests/http/branding_test.py`.

## 0.1.226 — 2026-11-06 — Menu and navigation text sizes
- New card **Theme > Typography > Navigation**: the **header menu**, **dropdowns**, **mobile menu**, **top bar**, **footer menu**, **footer headings**, **breadcrumbs** and the **site name** each get a text size in pixels, a weight, a case (as typed, capitals, first letters) and a letter spacing. An empty size or "Theme" keeps the theme's own, so nothing changes until a value is chosen.
- The dropdown follows the header menu unless it is set. The full-screen mobile menu keeps its large links and takes the size for its inner links.
- The size of the site name moved here from Branding > Identity (the setting is the same, nothing to redo).
- The theme reads these as `--type-*` variables with its own values as fallbacks (`docs/theme-developer-guide.md`). **Reset a section > Typography** in Branding's export screen resets them too.
- Fixed: the `related-entries` unit test was reported as failed although every check passed.
- Tests: `tests/unit/branding-extras.php`, `tests/http/branding_test.py`.

## 0.1.225 — 2026-11-06 — Typography has its own tab
- New tab **Theme > Typography**, right after Branding, with the same live preview (Site and Style samples, computer, tablet, phone, light and dark). Its cards are **Fonts** (font pairing, heading and text fonts, your own font families), **Text** (size, line height, weight, space between paragraphs), **Headings** (scale, weight, letter spacing, line height, capitals, and H1 to H3 each) and **Text elements** (lead paragraph and small text). Each card has its own reset.
- Branding no longer has the Typography card; a line there leads to the new tab, and the heading colour stays under Branding > Colour.
- Nothing saved changes: the values keep their place in the theme settings, so Branding's export and import, Theme > Export and import, and the section resets carry them as before.
- The next steps (sizes for the menus, more text elements, button and label text) are planned in `docs/typography-tab-plan.md`.
- The gnoziocms skill's snapshot of the theme is up to date again.
- Tests: `tests/http/branding_test.py`, `tests/http/theme_page_test.py`.

## 0.1.224 — 2026-11-06 — A wider description in the centered footer
- In the **Centered** footer, the site description now spans 70% of the footer's width instead of a narrow column, so it reads in fewer lines. On phones it takes the full width.
- Tests: `tests/http/header_footer_test.py`.

## 0.1.223 — 2026-11-06 — No empty space above a block without a heading
- A block with no **eyebrow**, **heading** or **introduction** now starts right at its content. **Latest content** and **Cards** drop their head row (kept when a "view all" link is set), so the list no longer sits under an empty gap.
- The split layouts of **FAQ**, **Checklist**, **Form**, **Video** and **Text** become one full-width column when there is nothing for the side column, instead of leaving it empty. With a heading they look as before.
- Tests: `tests/http/blocks_pack_test.py`.

## 0.1.222 — 2026-11-05 — Related posts in the sidebar
- New sidebar part **Related entries**, chosen for each content type in **Theme > Single Layouts** (row "Related entries" under "In the sidebar"): **Same category**, **Same tags** or **Latest**, 3 to 6 of them, with or without **Thumbnails**. Off by default.
- Compact rows: a small square picture, the title and the date. Entries sharing more terms come first, then the newest; an entry filed under no term gets the newest. Never the entry itself, a draft, a hidden entry, another type or another language. Read from the content index, no entry file is opened.
- Templates can use `related_entries(item, 'categories', 4)` (`'tags'`, any taxonomy, or `'latest'`).
- Before this, the sidebar's "Related pages" only listed the main-menu branch of the page, so posts outside the menu had nothing there. That part is unchanged.
- Tests: `tests/unit/related-entries.php`, `tests/unit/single-layouts.php`, `tests/http/layouts_test.py`.

## 0.1.221 — 2026-11-04 — Export and import the whole theme
- New tab **Theme > Export and import**. **Export theme** downloads one zip with everything the Theme screen sets: Branding and its font files, Header, Footer and the other sections, Single and Archive Layouts (with the search page), the templates built with blocks, Footer Blocks and Custom CSS.
- **Import…** on another site shows what each part would change and lets you choose the parts. Brand and Social profiles start unticked, since the logo and profiles belong to the other site. Layouts for content types or taxonomies the site does not have are left out with a warning, and pictures under `/uploads/` that the site lacks are named.
- Every value is checked the way the Theme screen checks it, including the HTML rules for blocks. **Undo the last import** puts the theme back as it was. Template files and blocks of your own in `custom/` are code and are still copied by hand.
- Tests: `tests/unit/theme-transfer.php`, `tests/http/theme_transfer_test.py`.

## 0.1.220 — 2026-11-04 — The admin carries the site's name and icons
- Admin tabs, the sign-in page and the first-run setup page are titled with the **site name** ("Dashboard - Acme Studio") instead of GnozioCMS. The sign-in and setup pages show it as their heading too. Without a site name, they still say GnozioCMS.
- Admin pages use the site's **favicon**, **app icon** and **browser colour** from **Theme > Branding**, so the admin tab shows the same icon as the site.
- Tests: `tests/unit/branding.php`, `tests/http/sidebar_brand_test.py`.

## 0.1.219 — 2026-11-04 — The installer ends with the nginx block for ChatGPT
- The installer's last screen shows the nginx block that ChatGPT needs to connect over MCP (`location ^~ /.well-known/oauth-`), with a **Copy** button and the Cloudflare alternative. The admin then opens when you click **Open the admin**. Before, the block showed only when the installer could prove the type was wrong. Behind Varnish or cloudflared it usually could not, so sites such as insights.gr were installed without it.
- The note is left out when the installer saw nginx send the discovery documents as JSON, and on Apache and LiteSpeed, which read the `.htaccess`.
- Tests: `tests/http/installer_test.py`, `tests/unit/installer.php`.

## 0.1.218 — 2026-11-04 — Early hints and a speed guide
- Every public page tells the browser, in its headers, to start fetching its stylesheet and its opening picture straight away. Behind Cloudflare, with **Early Hints** turned on there, these are sent while the server is still making the page.
- A page's headers say how long it took to make (`Server-Timing`), or that it came from the page cache. Browsers show this in their developer tools.
- New guide, `docs/performance.md`: what the CMS does for speed, and what a site should turn on. That means a page cache (**System > Page cache** when there is no Varnish), the cron job for picture sizes, loading the Google tag after the page, and Cloudflare Early Hints and caching.
- Tests: `tests/unit/early-hints.php`, `tests/http/page_cache_test.py`.

## 0.1.217 — 2026-11-04 — Smaller stylesheets, one request fewer
- The theme's stylesheets and your own (`custom/assets`) are sent **minified**: comments and spacing are removed, nothing else changes. The files you edit stay as they are. The theme's main stylesheet is about 28% smaller once compressed. Its address has a new version, so browsers and caches fetch the new copy.
- The styles of a page's blocks go **into the page itself** when they are small (up to 32 KB, about 6 KB compressed; a hero, a slider and a list of posts is about 23 KB). The browser then waits for one stylesheet instead of two before it draws the page. Larger ones stay a separate file.
- Tests: `tests/unit/css-minify.php`, `tests/unit/public-assets.php`.

## 0.1.216 — 2026-11-04 — The Google tag can wait for the page
- **Analytics** has a new setting, **Load the tag**: **Right away** or **After the page has loaded**. After the page has loaded, the Google tag or Tag Manager script no longer slows the page down, which gives a better PageSpeed score. Events sent before it arrives are kept and sent with it. A visitor who leaves within the first second or two may not be counted.
- Sites that already have a Google tag stay on **Right away** until the setting is changed. A site without a tag starts with **After the page has loaded**.
- The header's script no longer makes the browser lay the page out again while it loads or scrolls (PageSpeed's "forced reflow"). Sticky, smart and transparent headers work as before.
- Tests: `tests/unit/analytics.php`, `tests/http/analytics_test.py`.

## 0.1.215 — 2026-11-04 — Lighter pictures
- Pictures come in **AVIF** where the server's PHP can write it, with WebP for browsers that cannot show AVIF. WebP is written at a lower quality (72 instead of 80). Together they make pictures about half the size.
- A new **800 px** size, so a common phone no longer downloads the 960 px picture for a full-width hero.
- Pages no longer keep the temporary `/_image/…` address of a picture size that did not exist yet, which made PHP answer every visitor's picture. The sizes a page asks for are written right after the page is sent (on PHP-FPM and LiteSpeed). The cron job (`php src/cron-backup.php`) writes every missing size of every picture, a couple of minutes' worth per run, and removes files of the old quality after a week. The page cache keeps a page that still names a temporary address for one minute, not ten, so it is drawn again with the files' own addresses.
- In a **Hero slider**, the pictures of the slides after the first are no longer downloaded with the page: they load once the page has loaded, or as soon as the visitor touches the slider.
- After updating, run the cron job once to write the new sizes.
- Tests: `tests/unit/image-variants.php`, `tests/unit/page-cache.php`, `tests/unit/public-assets.php`.

## 0.1.214 — 2026-11-04 — Both kinds of analytics at once
- **Analytics** has a fourth choice, **GnozioCMS analytics and your own code**: the site counts visits itself (with the reports in the admin) and also puts your own tracking code on every page, such as a Google Analytics tag or a Tag Manager container.
- The settings of both show with this choice. **Do not count people who are signed in** applies to both.
- The dashboard warns when this choice has no tracking code, as it does for **Your own tracking code**. The Omni page names the new choice.
- Tests: `tests/unit/analytics.php`.

## 0.1.213 — 2026-11-04 — Hero titles link to the post
- In a **Hero slider** that shows posts (or another content type), each slide's title now links to its entry, as the **Read more** button does. So does the title of a **Hero** that shows an entry.
- The linked title looks like the title: its own colour and no underline, on hover too. A keyboard user sees an outline around it.
- Slides and heroes with typed text are as before.
- Tests: `tests/unit/hero-entries.php`.

## 0.1.212 — 2026-11-04 — Bylines by name
- The byline of a post is its **Author** field. A connection or an import could write an account's username there, and the site showed the username ("By unibot"). When the field holds the username of an account, the site now shows that account's **display name**: in the line under the title (the post template and the **Entry title** block), in the structured data, and in a block bound to the author. Any other byline is shown as typed, and the field itself is not changed.
- A page kept in the page cache shows the new byline once it is drawn again.
- Tests: `tests/unit/entry-bindings.php`.

## 0.1.211 — 2026-11-04 — People by name in the admin
- The history (**History**, one version, the history panel of the editor and of the form editor), the **Activity logs** and the dashboard showed who did something by username. They now show the account's **display name**, or the username when it has none. The username is still what is recorded, so changing a display name changes it on every earlier entry too.
- The **Actor** filter of the activity logs finds people by display name as well as by username.
- The public site shows no accounts (the byline of a post is its **Author** field), so nothing changes there.
- Tests: `tests/unit/accounts.php`, `tests/unit/admin-screens.php`.

## 0.1.210 — 2026-11-04 — The content lists come in pages
- The list of every content type in the admin (Pages, Posts and the rest) showed all its entries at once. It now shows **50 a page**, with 25, 50, 100 or **All** to choose from below it, and says which ones it shows: "1–50 of 340 entries".
- The search, the status, the term and the page size are kept from page to page and when changing language. A bulk action comes back to the same page of the same list.
- **Select all** ticks the entries of this page only. Once they are all ticked, a bar offers **Select all 340 posts** (or all the matching ones, with filters): the bulk action then takes every entry the filters let through, on every page. Unticking one, or **Clear the selection**, goes back to this page.
- Tests: `tests/unit/content-screens.php`.

## 0.1.209 — 2026-11-04 — Scheduled entries stay off the site, for admins too
- Someone signed in sees drafts and hidden entries on the site, and so also saw **Scheduled** ones: their page, the lists, the blocks of entries (Hero slider, Latest content, Cards), search and related entries. A scheduled entry is now left out of the site's pages for everyone until it goes live; **Preview** in the editor still shows it.
- Drafts and hidden entries are still shown to someone signed in, as before. The admin's screens list scheduled entries as before.
- Tests: `tests/http/scheduled_test.py`.

## 0.1.208 — 2026-11-04 — A second save changes nothing
- A page or post with blocks was written with its blocks above `created` on the first save and below it on the next, so saving without changing anything still changed the file (and its history). The blocks are now always written last. A file saved before keeps its order until it is next saved.
- Tests: `block_containers` counts the page text in the body only (the head repeats it in its descriptions) and passes again; the recorded files of `save` follow the new order.

## 0.1.207 — 2026-11-04 — A draft published gets a date
- A draft without a date (one written through MCP, or with its date cleared) stayed without one when it was published, in the editor or with **Publish** from the list. Now an entry published after being a draft or scheduled gets today as its date when it has none.
- Like a scheduled entry when it goes live, it also counts as made at the moment it is published, so it comes first in the lists, newest first.
- Entries published already, new entries and forms are left as they were.
- Tests: `tests/unit/content-screens.php`.

## 0.1.206 — 2026-11-04 — Entries of one day in the order they were made
- An entry's date keeps the day only, so the entries of one day were tied: with the content index they came by their address (A–Z), without it in the order the files were read. A post added today could show fourth in a blog and third in a Hero slider. Now the time of day the entry was made breaks the tie, so the newest comes first everywhere: lists, blocks of entries, Hero slider, the pages of a term and the feed. Entries older than `created` (made before it was kept) still go by their day.
- A **Scheduled** entry counts as made when it goes live: on release it takes the time it was scheduled for as its creation time (and its day as its date), so it comes first among that day's entries, not where it was written.
- The content index is built again once, on the first visit after the update.
- Tests: `tests/unit/archive-query.php`, `tests/unit/scheduled-publishing.php`.

## 0.1.205 — 2026-11-04 — Content lists: Updated only, and the scheduled time
- The lists of posts, pages and every other type no longer have a **Created** column, only **Updated**. They keep their order, newest made first, so editing an entry does not move it.
- A **Scheduled** entry shows when it goes live (date and time, in the site's time zone) under its status.
- Tests: `tests/unit/content-screens.php`.

## 0.1.204 — 2026-11-04 — Times in the site's time zone
- The time zone chosen in **Settings > Localization** was used only for scheduled publishing; every other time was shown in the server's zone (UTC on most hosts), so a post saved at 9:28 in Athens showed 7:28 in the admin. The site's zone now applies everywhere: the lists of entries, the dashboard, media, backups, users, the System screen and the dates on the site. Stored times are unchanged (they carry their offset or are UTC).
- The "server's" choice in Settings and the Timezone line on the System screen still name the server's own zone (System shows both when they differ).

## 0.1.203 — 2026-11-04 — Hero and Hero slider: the measure of an entry's title
- The heading of a Hero, and of every slide of a Hero slider, could be 17ch wide and its text 38rem, so a long heading broke into many short lines. They now take the measure of the title area of an entry's page: 22ch for the heading and 62ch for the text (56ch in the centred layouts).

## 0.1.202 — 2026-11-04 — Hero slider: lined up with the page
- With the arrows over the slides, the text of a slide started about 96px further in than every other block: the room for the arrows was added inside a container that already has the page's width. It now moves in only as far as the arrows need (nothing once the page is wider than the container by that much). On a phone, where the arrows are at the bottom, it no longer gets a second gutter.

## 0.1.201 — 2026-11-04 — Blocks of entries: an Order setting
- Latest content, Cards, Portfolio, Hero and Hero slider (when they show entries) get **Order**: newest first (the default, as before), oldest first, title A–Z or Z–A, or random (new each time the page is made; a cached page keeps it until the cache is renewed). The same orders as a list of a content type, the same with the content index and without.
- *Skip the newest* becomes **Skip the first**, counted in that order.
- Tests: `tests/unit/hero-entries.php`, `tests/unit/latest-content.php`.

## 0.1.200 — 2026-11-04 — Content list by creation; shared links with a picture and a description
- The first save of an entry writes `created` (ISO 8601); later saves, moves and the extra front matter keep it, and a file from before takes its date (or else its file time) on its first save. The content list in the admin is sorted by it, newest first, with a *Created* column, so editing an entry no longer moves it up. The site keeps its order by `date`.
- SEO tab of every content type: *When the link is shared* shows the link as networks draw it, and an empty image or description says what it falls back to (the main image, then the site's; the search description, the excerpt, the start of the text, then the site's).
- Pages: an entry without an excerpt is described by the start of its text (about 160 characters), in search and when shared, before the site's description.
- `docs/editor.md`. Tests: `tests/unit/content-screens.php`, `tests/http/save_test.py`, `tests/http/seo_test.py`.

## 0.1.199 — 2026-11-03 — Blocks of entries: no duplicates on a page
- Latest content, Cards, Portfolio, Hero and Hero slider (when they show entries) get **Skip the newest** (0 to 50): leaves out that many of the newest entries, in the category or tag if one is chosen.
- And **Leave out entries shown above** (off to begin with): the entries a block higher on the page already shows, in a column too, and the page's own entry are left out, and the next ones take their place. With both, the newest are skipped first. A block left with no entry is not drawn. Only the hero or slider that opens the page loads its entries before the others; the rest load in the order of the page.
- Tests: `tests/unit/hero-entries.php`, `tests/unit/latest-content.php`.

## 0.1.198 — 2026-11-03 — Hero and Hero slider: entries as slides
- Both blocks have a **Show** choice: the typed text or slides (as before), or a content type. The Hero then shows the newest entry, the Hero slider a slide for each of the newest entries (Number of slides, 3 to begin with, 8 at most; one layout for all). Each shows the entry's title, excerpt (or the start of its text), first category as the eyebrow (a typed eyebrow wins), main image and a button to it (Button text, "Read more" when empty). An optional category or tag narrows the entries. With no entry the block is left out, and the next block opens the page.
- Tests: `tests/unit/hero-entries.php`, `tests/http/hero_video_test.py`.

## 0.1.197 — 2026-11-03 — MCP: pictures from the chat
- `add_image_from_url` takes a `file` in place of `url`: a picture the assistant made or was given in the chat, as `{download_url, file_id, mime_type, file_name}`. `_meta["openai/fileParams"]` tells ChatGPT to fill it with the chat's file; Claude and Codex ignore it. The site fetches `download_url` with the same checks as an address, and names the picture after `file_name`. A file without a `download_url` is refused with a message that says so. Base64 is not taken: a request is at most 1 MB.
- `docs/mcp.md`. Tests: `tests/unit/mcp-images.php`.

## 0.1.196 — 2026-11-03 — Installer: the nginx rule for MCP
- On nginx, once `public/` is the document root, the installer writes a test file in `public/.well-known/` and asks for it at the site's address. When it does not come back as `application/json` (CloudPanel serves `/.well-known/` itself, without a type for a name with no extension), it shows the block to add before `location ~ /.well-known`, with Check again and Continue anyway: ChatGPT cannot connect over MCP without it, Claude and Codex can. Other web servers are not asked.
- `docs/mcp.md`. Tests: `tests/http/installer_test.py`.

## 0.1.195 — 2026-11-03 — MCP: the discovery file where ChatGPT looks
- The protected-resource file is again `public/.well-known/oauth-protected-resource`, the form without the endpoint's path: ChatGPT asks for that one (its log on a CloudPanel site), and 0.1.193 had made it a folder that nginx answered with 403. The `401` names it again; the form with `/mcp` still answers through the site where the web server passes it on. The folder of 0.1.193 is removed on the next visit of Admin > MCP.
- `docs/mcp.md`: ChatGPT refuses discovery documents that are not `application/json`, and nginx sends the files as `application/octet-stream`. The nginx block now sets their type (`default_type application/json`); without the vhost, a Cloudflare response-header rule does the same.
- Tests: `tests/http/mcp_oauth_test.py`.

## 0.1.194 — 2026-11-03 — Theme files and image variants with no web server rule
- **Theme and site files are copied into `public/`** (`public/_themes/<theme>/`, `public/_custom/`) by the first page after a change, at the same addresses, so the web server serves them itself. A server whose static-file rule answers 404 for a missing `.css`, `.js`, font or image without asking `index.php` (CloudPanel's nginx) now shows the site with its styles and needs no change to its configuration. A changed file is copied again and a deleted one removed; SVG files of `custom/` are still served by `index.php`, with their CSP. Where `public/` cannot be written, `index.php` answers the same addresses as before.
- **Block bundles are files**: `/_themes/<theme>/_blocks/<hash>.css` and `.js` (the `?b=` after them only names the blocks inside).
- **Image variants not yet written** are named `/_image/<file>/<width>-<version>`, an address with no extension that every server passes to `index.php`, which writes the variant; from then on pages name the `.webp` file itself.
- The installer asks for the home page before it checks the stylesheet, and its notice names a `public/` that cannot be written first. Backups leave out the copies. Most of this code went out in 0.1.193 without its note.
- `docs/theming.md`, `docs/architecture.md`, `docs/security.md`. Tests: `tests/unit/public-assets.php` and the HTTP tests of block bundles and custom fonts.

## 0.1.193 — 2026-11-03 — MCP: ChatGPT finds the discovery documents
- The protected-resource file is now `public/.well-known/oauth-protected-resource/mcp`, the form with the endpoint's path that ChatGPT asks for (0.1.190 wrote the form without it, which only Claude and Codex used, so ChatGPT said it could not discover the OAuth settings on a CloudPanel site). The `401` names this address again. The file of 0.1.190 is replaced on the next visit of Admin > MCP.
- `docs/mcp.md`. Tests: `tests/http/mcp_oauth_test.py`.

## 0.1.192 — 2026-11-03 — Installer: the CloudPanel rule for theme files
- CloudPanel's PHP site passes pages from its block on port 443 to Varnish or to port 8080, with no PHP in that block, so `try_files … /index.php` there reaches the site as `/index.php` and theme files still answer 404. The installer's notice and `docs/security.md` now give the rule for it: `try_files $uri @app;` with a `location @app` that has the lines of `location /`. Before, `docs/security.md` named this for Varnish only.

## 0.1.191 — 2026-11-03 — Installer: theme stylesheet check
- Once `public/` is the document root, the installer asks the site for `/_themes/default/css/site.css`. When the web server answers 404 for it (a static-file rule with no fall-back to `index.php`, the CloudPanel default), it says so with the `try_files` line to add, and offers to check again or to continue anyway. Before, the site installed and showed its pages without styles.
- `docs/security.md`: the same rule behind Varnish, where the fall-back goes to Varnish through a named location. Tests: `tests/http/installer_test.py`.

## 0.1.190 — 2026-11-03 — MCP: discovery documents as files
- While MCP is on, Admin > MCP writes the two discovery documents as files, `public/.well-known/oauth-protected-resource` and `public/.well-known/oauth-authorization-server` (with a `.htaccess` for their JSON type on Apache), and removes them when it is turned off. A web server that answers `/.well-known/` itself, as CloudPanel's nginx does for certificates, now serves them with no change to its configuration. Each visit of the screen writes them again if the site's address changed.
- The `401` of `/mcp` names `/.well-known/oauth-protected-resource`, the address that is a file; the form with `/mcp` still answers through the site.
- `docs/mcp.md` (with the nginx block for a site whose `public/` cannot be written). Tests: `tests/http/mcp_oauth_test.py`.

## 0.1.189 — 2026-11-03 — MCP: pictures from an address
- **`add_image_from_url`** (scope `media:write`, permission `media.manage`): a job fetches a picture from a public address into the media library, with its alt text (required), and gets its address for `main_image` or the body. The uploader is the account and the connection; it counts against the storage limit.
- The picture's id is its fingerprint, so the same picture fetched again, from any address, is the one already kept.
- **Fetching is safe** (`src/SafeHttp.php`): http or https on ports 80 and 443, no name and password in the address, every address of the host must be public (private, loopback, link-local and cloud metadata, CGNAT, multicast and reserved ranges refused, IPv6 too), the connection goes to the address that was checked, at most 3 redirects checked the same way, no cookies, 10 MB and 15 seconds. Only JPEG, PNG, WebP, GIF and AVIF, told by their bytes, are kept.
- `docs/mcp.md`, `docs/security.md`. Step 6 of `docs/mcp-plan.md`: the code of phase 1 is complete. Tests: `tests/unit/mcp-images.php`, `tests/http/mcp_tools_test.py`.

## 0.1.188 — 2026-11-02 — MCP tools that read and write content
- **MCP tools:** `list_entries`, `get_entry`, `search_entries`, `list_terms`, `find_by_source`, `validate_entry`, `create_entry` and `update_entry`, so a scheduled job in Claude or ChatGPT can write and publish posts. Every save goes through the admin's editor code (address, translations, index, history); the history names the account and the connection.
- `create_entry` needs `status` (draft, published, or scheduled with `publish_at`); with `source_key` it returns the entry made before for the same source; with `translation_of` it makes a translation at the same address. `update_entry` changes what is given, keeps the rest (the entry's own fields too) and, with `expected_updated_at`, refuses a change made meanwhile. Published and scheduled entries need the `content:publish` scope.
- Writes are strict: an unknown argument, type, language, taxonomy, term, field or option, a bad date or a scheduled entry without a time is an error that says what to send, all of them at once. HTML is shown as text and the result says so.
- **Rules per connection** (Admin > MCP > Rules): the types and languages it may write, publications in 24 hours (10 by default; drafts do not count) and the byline for new entries. `site_info` tells the job its rules and what is left.
- New entries get `generated_by` (shown as *MCP* in the content list); each publication leaves a notification.
- `docs/mcp.md`. Step 4 of `docs/mcp-plan.md`. Tests: `tests/http/mcp_tools_test.py`.

## 0.1.187 — 2026-11-02 — MCP server for AI assistants
- **Admin > MCP** (super admin, `mcp.manage`): an MCP server for Claude, ChatGPT and their scheduled jobs, off until turned on. It shows the address to give the assistant, checks that the discovery documents answer, lists the connections (account, scopes, last use, end) with Pause, Resume and Remove, and makes tokens by hand for clients that send their own header (shown once, at most a year).
- **`POST /mcp`:** Streamable HTTP without a session, one JSON-RPC message per request, protocols `2025-06-18` and `2025-03-26`. For now one tool, `site_info` (languages, time zone, content types and their fields, taxonomies, the connection); the tools that write come next.
- **OAuth 2.1:** discovery under `/.well-known/`, registration of public clients (`/_mcp/register`), consent in the admin (`/admin/mcp-authorize`: the account the connection acts as, yourself or an automation account, and the scopes), S256 PKCE, codes once for 5 minutes, access tokens of an hour, refresh tokens of 90 days that rotate with a 60-second grace (`/_mcp/token`). Only hashes are stored.
- Rate limits per address and token, a foreign `Origin` refused, and every call and change in the activity log (`mcp.*`). The account must be active and the connection not paused on every call.
- `public/.htaccess` passes the `Authorization` header to PHP on Apache.
- `docs/mcp.md`, `docs/security.md` (*MCP*), `docs/varnish.md`. Step 3 of `docs/mcp-plan.md`. Tests: `tests/unit/mcp.php`, `tests/http/mcp_oauth_test.py`.

## 0.1.186 — 2026-11-02 — Automation accounts
- **Users > Add automation account:** an account that a connection (MCP) will write as. It has a role like anyone, and its name is in the history and the logs; it has no password, email or Google link, and nobody signs in with it (the password form, Google sign-in and an existing session all refuse it).
- Only someone who manages users makes one. It can never be the super admin, a person never becomes one or the other way round, and making it inactive stops whatever uses it. The list of users marks it *Automation*.
- When no super admin is left, the account made one is always a person, never an automation account.
- Step 2 of `docs/mcp-plan.md`; `docs/security.md` (*Automation accounts*). Tests: `tests/unit/accounts.php`, `tests/http/automation_accounts_test.py`.

## 0.1.185 — 2026-11-02 — Scheduled entries and the site's time zone
- **Scheduled:** an entry can be saved as *Scheduled* with a *Publish at* time (`status: scheduled`, `publish_at: 'Y-m-d H:i'`). Until then it is seen like a draft; scheduled without a time is saved as a draft.
- When the time has passed the entry is published: `date` becomes that day, `publish_at` goes, the history keeps a version *Published on schedule* by *Schedule*, the index and the caches are updated, and the admin logs it and shows a notification.
- It runs from the cron script (`src/cron-backup.php`, every 5 minutes on a site that schedules), after a public page where the server can finish the response first, and when the admin is opened; at most once a minute from the last two.
- **Settings > Localization > Time zone:** the zone publishing times are written and read in; empty is the server's. Times with an offset (ISO 8601) are turned into it. Other dates of the site are unchanged.
- The content list filters by *scheduled*; bulk *Publish* and *Move to draft* drop a waiting time; the dashboard no longer counts scheduled entries as published.
- First step of the MCP plan (`docs/mcp-plan.md`). Tests: `tests/unit/scheduled-publishing.php`, `tests/http/scheduled_test.py`.

## 0.1.184 — 2026-10-27 — Old product name left in comments and internal names
- The admin scripts call the shared picture picker by its new name, `GnozioMediaPicker`. They fall back to `FarosMediaPicker` when only a custom script sets that one.
- The icon picker is also `GnozioIconPicker`. `FarosIconPicker` stays the same object.
- Comments in the admin CSS, the default theme's CSS and JS, and `.gitignore` name GnozioCMS.
- Internal names that are never stored now use the new name: the boundary of a mail with attachments, the temporary file for zipping form uploads, the wrapper used while turning HTML into Markdown, and the file the S3 connection test writes and deletes.
- Stored formats, updater headers, the Omni protocol, browser storage keys and the analytics script keep their old names, as listed in `docs/rebranding.md`.

## 0.1.183 — 2026-10-23 — Menu items shown to chosen roles
- **Menus:** an item can be shown only to some roles of the site (`roles`, a list of role keys in the menu file; the editor's *Only for roles* ticks). Nothing ticked means everyone. With roles, only a signed-in user of one of them sees the item, so a visitor who is not signed in never does; the super admin sees every item. What is under a hidden item goes with it.
- The page cache keeps no copy of a page for a signed-in visitor, so a page shown to one role is never sent to another. A role that is later deleted matches nobody.
- The editor's preview shows the menu as a visitor who is not signed in sees it.
- `docs/theming.md` (*Menu items*) describes it; the ROADMAP's menu item is done and removed.

## 0.1.182 — 2026-10-23 — Menu item settings, term pictures, taxonomy rules
- **Menus:** an item can be shown only in some languages (`languages`; the editor's *Show in* ticks), with an icon of the theme, a badge per language (shown only in its language) and link relations (`rel`: nofollow, sponsored, ugc, noreferrer; noopener is added for a link in a new tab). The editor's **Suggest** names a theme text key `nav.<menu>.<item>`, under the key of the item above when it has one.
- A theme text key the theme does not know is no longer shown as the label of the item.
- **Taxonomies:** a term has a picture (`image`, with alternative text per language), drawn behind the title of its page in the default and cover title areas and given to templates as `term_image`; and its own title and description for search engines per language (`seo_title`, `seo_description`), used as the page's SEO text.
- A taxonomy can name the content types whose entries it is filed by (*Filed by*, `assign` in its file). The entry editor offers only those taxonomies; terms an entry already has under another taxonomy stay as they are.
- `docs/theming.md` (*Menu items*, and the taxonomy section) describes them; the ROADMAP's taxonomy item is done and the menu item keeps only the role part.

## 0.1.181 — 2026-10-23 — Search finds other forms of a Greek word
- A Greek word of four or more letters also finds its other forms: «πόλη» finds «πόλεις», «πόλης» and «πόλεων», «βιβλίο» finds «βιβλία». A light stemmer takes one usual ending off the word, and a text word matches when it is that stem alone or with one usual ending. Whole words only, so «πόλη» does not find «πόλεμος» or «πολιτεία».
- A match in another form ranks below the word as typed in the same field; the whole word is highlighted and the excerpt is cut around it. Latin words, words under four letters and words with no usual ending are matched as before.
- `docs/search.md` describes it; the ROADMAP's search item keeps typo tolerance and the filters for places.

## 0.1.180 — 2026-10-23 — Importer: descriptions, floated pictures, videos
- A picture with no alternative text is described by its title, else by its caption (a figure's `figcaption`, WordPress's `wp-caption-text`). A file name or a camera's name (`IMG_0042`, `DSC00123`) is never used. A library file with no alternative text takes its title by the same rule.
- A picture that floated to a side (`alignleft`, `alignright`, a `float` style or the `align` attribute, also on its link or the box of its caption) is written with `{align=left}` or `{align=right}` in the paragraph that goes around it, as the editor writes it.
- A link to a YouTube video that stands alone in a paragraph cuts the page there: the text before and after become Text blocks and the video a Video block. A link in a sentence, a list, a quote or code stays a link.
- A site imported earlier gets these only by importing again with `--overwrite`. `docs/wordpress-import.md` and the ROADMAP are updated; the ROADMAP's heading is now 0.1.179 with a line for what came since 0.1.154.

## 0.1.179 — 2026-10-23 — Caching closed: Latest content from the index, the site's own copy of its pages
- **Latest content** asks the content index for the newest entries of a type (a category or a tag, a language) and reads only the files it shows. When the index cannot be trusted the entries are read as before.
- **The site's own copy of its public pages** for a host with no cache in front (System > Page cache, off until turned on, needs the site's address). A GET with no query, without a session, that answered 200 with a page, sitemap or feed and no cookie is kept in `storage/cache/pages` and sent again; answers carry `X-Page-Cache: hit` or `miss`.
- Every change saved in the admin empties it, with the same call that empties Varnish. A new generation number is written when the saving request ends, so a visit that overlaps a save cannot put the old page back; a copy is not used for more than 10 minutes either.
- The ROADMAP's Caching section is closed. Emptying page by page is not planned (`docs/varnish.md`).

## 0.1.178 — 2026-10-23 — Security review fixes
- Markdown fields bound from an entry (the excerpt, a custom field, a column of a list) show any HTML in them as text. Before, an editor without the raw HTML permission could put script in an excerpt and have it run in a block-built archive card.
- Links and addresses with control characters are refused everywhere (table cells included): a browser drops them before the scheme, so a hidden `javascript:` was accepted as a relative link.
- Sign-in uses the database alone once it is there. An account that only `users.yaml` still knows (renamed or deleted since) no longer signs in, and a session that came from that file ends at its next look.
- A form's `redirect_url` refuses backslashes, control characters and full addresses when the site has no `base_url` to compare with.
- The session is refreshed at the start of each request: a deactivated account stops seeing drafts on the public site at once.
- The export of a form's submissions writes cells that start like a formula (`=`, `+`, `-`, `@`) as text.
- `/admin/save` answers only POST; opened as an address it writes nothing.

## 0.1.177 — 2026-10-21 — Export not-found paths
- Admin > Redirects > Not found can download the matching paths as plain text, one per line, including ignored paths from their own view and results beyond the screen's 200-row limit.
- The export respects the current search; file probes filtered before logging remain outside it.

## 0.1.176 — 2026-10-21 — Pages of terms, redirects of old addresses
- **Pages of terms for sites of places**: a taxonomy whose pages list only types with a place (an activity, a kind of point) opens as a map unless the site chooses another layout; its card says *Map by default*, and the importer's new taxonomies list their types so they do.
- A term in a tree has its sub-terms as chips under the title, with how many entries each has (a leaf shows its siblings). The bar over its map no longer offers the page's own taxonomy.
- `scripts/import-wordpress.php --redirects=apply` puts the old addresses straight into the site's Redirects, again and again without duplicates, never over a redirect the site made. The old English addresses of terms, with their own slugs, now redirect too.
- Fixed: an old address written with Greek letters, pasted in Redirects or imported, never matched a visitor's request.

## 0.1.175 — 2026-10-21 — Places and routes: galleries and the page of one
- **Galleries for entries.** A new field kind, `gallery`, holds the pictures of the media library an entry shows, in order. Any content type can have one, also from Admin > Content types, and routes, points and businesses have one under the key `gallery`. In the editor it is a row of thumbnails: add several pictures at once, move them with buttons or by dragging, remove them, or edit the addresses as text.
- Theme > Single Layouts can show the gallery as a strip under the title, at the end of the text, or not at all. An entry with no pictures shows nothing and loads nothing extra. The Gallery block can show the entry's gallery, and in a template built with blocks its pictures can be bound to it.
- **A route's height profile and its map point at each other.** Moving along the profile (pointer, finger or arrow keys, since it works as a slider) shows the distance and the height and marks the place on the line, and the pointer on the line marks the profile.
- Points, routes and businesses get a `subtitle`, shown under the title. Businesses get `services` and `packages`, and a route's season moves into its bar of facts. Empty fields show nothing.
- An entry's terms in the site's own taxonomies and its tags appear as chips that link to their pages, one row for each taxonomy. Nearby lists are grouped under the top term of a taxonomy with a tree, and stay a single list when nothing is filed in a tree. Single Layouts gets two switches, `show_terms` and `nearby_groups`.

## 0.1.174 — 2026-10-21 — Filters from taxonomies on maps
- **The bar over a map offers any taxonomy of the list, not only categories**: a menu for each, with the terms the entries on the map have and how many have each. It works in the Map layout of an archive, the Map block and the Map of the list block. A tree is offered as groups.
- Several terms of one taxonomy mean "any of them", different taxonomies "all of them", and the numbers follow the other choices. The bar works before the map is loaded.
- Theme > Archive Layouts has a **Map filters** row on each card; until something else is ticked, a list offers categories and every taxonomy for its types with 2 to 40 terms. Without JavaScript the archive's own form filters by the same taxonomies. A type with no taxonomies is unchanged.
- The cache of the maps' data has a new format, so data cached before the update is never served.

## 0.1.173 — 2026-10-21 — WordPress import: custom types, ACF fields, merged terms
- **The importer brings custom post types that the REST API shows, with their ACF fields** (`rest_types` in a profile): each field mapped to the field here with its exact spelling, Greek and English fields as two entries linked by `translation_id`, latitude and longitude as `location`, a route file fetched and checked (an unreadable one is skipped and reported; its length fills an empty `distance_km`), a gallery as library paths, a YouTube video as a Video block, and the site's own taxonomies with parents, descriptions, source ids and English names.
- **Duplicate terms are merged** by `term_map` lines and, when the profile sets `merge_same_names`, by names that differ only in case, accent or ς/σ. Every merge is printed and its old address redirected; with `skip_empty_terms` unused terms are left out.
- The dry run ends with a report (merges, skipped terms, entries without a place or a translation, unnamed ACF fields), also written to `report.txt`. `docs/wordpress-profiles/ruralgreece.yaml` is the first profile. See `docs/wordpress-import.md`.

## 0.1.172 — 2026-10-19 — Search by related titles, faster maps
- **Search finds an entry by the titles of the entries it points at**, for example a book by its author's name. The match ranks like a custom field. Titles follow the page's language, and a draft's title is shown only to someone signed in. The search cache keeps only the ids, so a renamed or unpublished entry counts at the next search. See `docs/search.md`.
- **Maps keep their data in a disposable cache** (`storage/cache/geo-data`): the markers and lines of a map, the map of one entry and *what is near*. Each route file also gets a small summary, so lists no longer read every track. On a test site with 700 places and routes, the Map archive and a place page went from about 3 seconds to under 0.1 s, and the pages are unchanged.
- The cache follows every save, delete, import and admin change, and a route file replaced in Media. See `docs/places-and-routes.md`.
- With this, step 4 of the roadmap is complete.

## 0.1.171 — 2026-10-19 — Archive lists: relation filters, sorting, a card per type, a map
- **The Filter bar can filter by a relation**, for example the books of one author. It uses the content index, with ordinary links, and filtered pages stay out of search engines.
- **Visitors can choose the order** among the ones the list allows. Page links keep the choice.
- **A list of several types can give each type its own card**, with a generic card for the rest.
- **A new Map block shows the entries of the list** that have a place, with the same filters, and reuses the existing maps. The Map archive layout is unchanged.
- With this, step 5 of the roadmap is complete. See *Templates built with blocks* in `docs/theming.md`.

## 0.1.170 — 2026-10-19 — Archive templates built with blocks
- **The list of a content type, and the page of a category, tag or taxonomy, can be built with blocks.** In Theme → Archive Layouts, each card switches between *The theme's* list and *Built with blocks*. **Edit template** opens the block editor with a live preview of the real list, and **Reset** goes back to the theme's list.
- **New blocks for lists:**
  - *Entry list*: its card is built with blocks bound to each entry's fields and relations. It sets the layout, the page size, numbered pages and the order.
  - *Filter bar*: taxonomies and filterable fields, as ordinary links that need no JavaScript.
  - *Result count*.
  - *Archive title*: the list's title area and a term's description.
- **Templates start from a sensible list.** Any type gets one generated from its definition, also a type added later in `custom/content-types/`. A theme can ship hand-made ones in `archive-templates/<type>.yaml`; the default theme has them for Books and Projects.
- Lists are answered by the content index (0.1.169). Filtered pages stay out of search engines as before, and sites that do not use built templates see no change.

## 0.1.169 — 2026-10-19 — Archives from the content index
- **The lists of a content type and the pages of a category or tag are answered by the content index** (the system database), not by reading every entry, so they stay fast on a large site. Filters, sorting, pagination, languages and visibility work as before, and the pages look the same. When the index is missing or out of date, the old way is used. This is the first part of step 5 (archive templates built with blocks).
- A test of the installer no longer fails now and then on CI: it waits for the old server's port to close before starting the next one.

## 0.1.168 — 2026-10-19 — Relations in templates built with blocks
- **The ⛓ picker offers an entry's relations as sources**: a field of the entry it points at (`author.title`, `author.main_image`), a list of the related entries, or the entries that point at this one, bound to a list block such as cards with the column mapping of 0.1.166. It works for any content type, including types added later.
- **The fact sheet shows relations as links**, and a relation field can declare `reverse_label` to name the list on the other side (for example *Books* on an author's page). See the relations section in `docs/theming.md`.

## 0.1.167 — 2026-10-19 — Content relationships
- **A content type can declare a `relation` field** that points at other entries: one or several, of the types it allows, also inside a list (related books, each with a note). Any type works, including one added later in `custom/content-types/`.
- **A reference survives a change of address.** It stores the `translation_id` of the entry pointed at and shows that entry in the language of the page. An older entry gets its id, as a single line, the first time something points at it.
- **Drafts, hidden and deleted entries are left out for visitors** and kept in the file, so publishing or restoring them brings them back.
- **The editor** picks entries with a search box and chips that can be reordered, also inside a list. A *Referenced by* tab shows who points at an entry, the delete page warns about references, and **Admin → Broken references** and the dashboard list references to entries that are gone.
- Templates can ask who points at an entry (`referenced_by(...)`), from the content index. Relations go through CSV import and export as addresses or ids. See the relations section in `docs/theming.md`.

## 0.1.166 — 2026-10-19 — Single templates: lists and starting points
- **A block's list can come from the entry's list.** The ⛓ button on a repeater, such as a block's buttons or cards, binds it to one of the entry's repeaters, such as a book's `buy_links`. A compact table in the settings panel maps each column to a field of the entry's rows, to a fixed value for every row, or leaves it empty. Rows are checked and limited like typed ones. A missing column shows a warning instead of an error.
- **A template built with blocks starts from a sensible page, not an empty one.** Any content type gets a starting template generated from its definition (entry title, fact sheet, text, its own blocks, and blocks for its picture and link lists), also a type added later in `custom/content-types/`. A theme can ship hand-made ones in `single-templates/<type>.yaml`, and the default theme has them for its six types, close to their current pages. **Start again** on the template screen goes back to it.
- A new **Buttons** block holds a row of buttons, for example the buy links of a book. See *Templates built with blocks* in `docs/theming.md`.

## 0.1.165 — 2026-10-19 — Single templates built with blocks
- **A content type's page can be built with blocks.** In Theme → Single Layouts, each type can switch from *The theme's* page to *Built with blocks*. **Edit template** opens the block editor with its settings panel and a live preview of a real entry of the type. **Reset** goes back to the theme's page and keeps the built template for later.
- **Blocks can show the entry's own fields.** A ⛓ button beside a block's field binds it to the entry's title, excerpt, main image or one of the type's fields. Only fields that fit are offered, and a bound value is checked like a typed one. A block can hide itself when its bound field is empty.
- **New blocks for templates:** *Entry title* (today's title area), *Fact sheet* (choose the fields), and *Entry blocks* (the entry's own blocks, where the template places them). *Page content* places the entry's text.
- Templates are kept in the theme settings, with a set for each language like Footer Blocks. An entry's own `template:` still wins, and sites that do not use it see no change. Everything is driven by the content type's definition, so a type added later in `custom/content-types/` gets a built template with no code. A binding to a field that was removed shows a warning in the editor and renders as empty. See *Templates built with blocks* in `docs/theming.md`.

## 0.1.164 — 2026-10-19 — Block settings in one panel
- **A block's settings open in a fixed panel at the side of the block editor**, with Content and Design apart, instead of opening inside the list of blocks. The list stays compact, with one row per block. On a phone the panel is a full-screen sheet. Esc closes it and focus returns to the block. Containers, columns, nested repeaters, the live preview and drag and drop work as before, and saved content does not change.
- The panel has a small API (`admin-panel.js`) that the coming template builder reuses.

## 0.1.163 — 2026-10-19 — Rendering out of App
- **The Twig environment and the site's template functions move out of `src/App.php`** into `SiteTwig`, and finding which template draws a page moves into `TemplateResolver`, each with unit tests. Behaviour is identical: the full suite passes and the rendered pages are unchanged. `App.php` is about 280 lines shorter, and the coming template builder works on code of its own. See `docs/architecture.md`.

## 0.1.162 — 2026-10-19 — Roadmap: the order of implementation
- **`ROADMAP.md`** sets the order by what builds on what: the off-canvas block settings panel and a small split of `src/App.php` first (in parallel), then the template builder for single templates, content relationships with the data and index cache, the template builder for archive templates, and a shop later. Repeaters are marked done.

## 0.1.161 — 2026-10-19 — Tests that say what is wrong
- **`tests/run.sh` checks the environment first**: the PHP version and extensions (from `composer.json` and the installer), python3 and curl for the HTTP tests, Node 20 for the JavaScript checks. On a mismatch it prints one line per problem and runs nothing (exit code 3); `GNOZIO_TESTS_SKIP_PREFLIGHT=1` skips the check.
- **No test waits forever**: HTTP tests share a `wait_until` with a deadline, every request has a timeout, and each HTTP test has a time limit (`GNOZIO_TEST_TIMEOUT`, 180 seconds by default). A test that runs out is reported as `TIMEOUT <name>` and the rest carry on.
- **Step-by-step tests stop at the first failed step**: the installer, update and fresh-install flows mark the checks that depended on it as skipped, and the summary counts skipped checks apart from failures. See `tests/README.md`.

## 0.1.160 — 2026-10-19 — Search pages follow the SEO setting again
- **Search result pages follow SEO → Search appearance** for whether search engines may index them (kept out by default). Since 0.1.146 they were always `noindex`, whatever the setting said, and the suite's SEO test failed on every push since then.
- **`AGENTS.md`** (and `CLAUDE.md`, which imports it) tells coding agents what the tests need (PHP 8.5 and its extensions) and how to report tests their environment cannot run instead of reporting them as code failures. It also covers reading the latest CI run before new work, and how versions and releases go out.

## 0.1.159 — 2026-10-18 — A one-file installer
- **`installer.php` installs a new site from the browser.** Set its key, upload it to an empty site folder and open it: it checks the server, downloads the latest release, verifies its size and SHA-256, unpacks it with the updater's safety rules and can start from the demo site. Each step shows its progress, in Greek or English, light or dark.
- It then asks you to point the document root at the site's `public/` folder (with a note for CloudPanel) and waits for your OK. It continues only once it is served from `public/`, removes itself and opens `/admin` to create the first administrator.
- It refuses to run without a key of at least 12 characters, or where a site is already installed. It is published with every release as its own file, next to the package, and is not part of the package. See `update.md`.

## 0.1.158 — 2026-10-18 — Books: several buy links
- **A book can have up to six buy links**, one per shop, each with its own text; the first is the main button, the others secondary. Books saved with a single buy link show it as the first row and keep their button; saving the book writes the list and drops the old fields.
- Content types can declare `legacy` on a repeater to read flat fields it replaces as its first row; templates can read checked field values with `content_values(item)`.

## 0.1.157 — 2026-10-18 — Hero slider: a slide's buttons are a list
- **Each slide of the Hero slider has a list of buttons** (up to three), each with its text, link and style, instead of two fixed buttons. Slides saved before are converted when they are read, each button keeping its style, and are written in the new shape on the next save; pages look the same. The importer, the block checker, the starter page and the skill know the new shape.

## 0.1.156 — 2026-10-18 — Repeaters: two levels, and in content types
- **A repeater can hold a repeater in its rows** (two levels in all): several buttons for each slide, several shops for each book. A repeater nested deeper is left out of the definition and named by its path, instead of disappearing silently.
- **Content types can declare repeater fields**, stored under `custom_fields` as YAML lists and checked against the definition before they reach a template. The default theme's fact sheet shows them as lists (nested lists for inner rows).
- **Both editors handle nested lists**: add, remove and reorder act only on their own list, `min` and `max` hold at each level, and an inner list whose rows are all empty leaves its row empty. CSV import/export, search, HTML checks and the skill's validator know the nesting. See *Repeaters* in `docs/theming.md`.
- Existing content is unchanged. The hero slider's buttons and the Books buy links move to repeaters in a following release.

## 0.1.155 — 2026-10-18 — Roadmap: the next priorities in order
- **`ROADMAP.md`** brought to this version: *Where we are* now covers search, branding, the block builder, the GnozioCMS name and both live client sites. *Next* lists the owner's priorities in the agreed order: general and nested repeaters, then content relationships with the data and index cache, the off-canvas block settings panel in parallel, then the template builder and later a shop. Finished items (categories in a tree, form translation, theme options already delivered) are removed; the search work goes to *Now* to be checked on a real site.

## 0.1.154 — 2026-10-18 — Search: ellipsis in pagination
- **Search pagination shows “…” where pages are skipped** (1 … 4 5 6 7 8 … 12); a gap of a single page shows that page instead. Templates receive `gap_before` on each link.

## 0.1.153 — 2026-10-18 — Search: faster on large sites
- **Search no longer re-normalizes every entry on every request**: the extracted-text cache also keeps the normalized text. Older cache files are rebuilt automatically.
- **Only the first 10 distinct words of a query count**, so a very long query cannot slow the site down.
- **Signed-in and public searches no longer rewrite the cache in turn.** Deleted entries leave the cache on the next signed-in search.

## 0.1.152 — 2026-10-18 — Search: whole words rank higher
- **A whole word ranks above a word start, and a word start above the middle of a word**: *art* puts “Art gallery” before “Party hall”.
- **Short words such as «ο», «της», "a" or "of" match only whole words** and are no longer highlighted inside longer words. Beside longer words they are optional and only raise an entry's position; a query made only of short words needs all of them.

## 0.1.151 — 2026-10-18 — Remove the old search method
- Remove the unused `ContentRepository::search()`; public search lives in `ContentSearch`.

## 0.1.150 — 2026-10-18 — Search: content-type names in results
- Each search result shows the content type's own name, the same one as the type filters (for example a custom type's Greek label instead of its slug). Templates receive it as `hit.type_label`.

## 0.1.149 — 2026-10-18 — Search: punctuated titles rank first
- Exact titles and phrases in titles now rank first even when the title has punctuation: **“Hello, World!”** is an exact match for *hello world*.

## 0.1.148 — 2026-10-18 — GZ monograms and the gnoziocms skill
- Use **GZ** instead of **GC** for the login and setup monograms, preserving their existing styling.
- Rename the skill for AI assistants to **`gnoziocms`**: the folder `skills/gnoziocms`, the helper `gnozio_lib.py` and the archive `gnoziocms-skill.zip`. Its snapshot is refreshed to this version. Remove an installed `faroscms` skill and install the new one; it still recognises requests that say FarosCMS or Faros.

## 0.1.147 — 2026-10-18 — GnozioCMS name and repository
- Rename the product to **GnozioCMS** in admin labels, messages, defaults, documentation and starter content. Login/setup text initials are now **GC**; layout, CSS, colours and typography are unchanged.
- Use the `GnozioCMS\` PHP namespace with `FarosCMS\` aliases for existing custom code. JavaScript exposes the new product names alongside the existing globals.
- Name release packages `gnoziocms-<version>.zip`, keeping the manifest format. Preserve backup/import formats, updater headers, Omni's protocol, browser preferences and existing site data. See `docs/rebranding.md`.
- Use `chiotis/gnoziocms` as the canonical repository in update sources, release builds and documentation. Recognised official legacy sources resolve to the new repository while custom sources are preserved; stored settings are rewritten only on an explicit Settings save. Blank update URLs remain automatic and follow the selected repository and branch.

## 0.1.146 — 2026-10-16 — Public search: content, relevance and results
- **Search finds the content in blocks and declared public fields**, including repeaters and container columns, book authors and ISBNs. Hidden blocks, retired/private fields, technical settings, URLs and form definitions are excluded. Field definitions may opt out with `searchable: false`.
- **Greek matching ignores case, accents and final sigma.** All words in a query must match, in any order and across fields; titles rank above mentions in the body. The original spelling stays in the results. Results belong to the current language, without links to missing translations.
- **A fuller results page:** a result count, relevant excerpts with highlighted words, filters by content type and ten results per page. The title-area settings and header search keep working, with no suggestions while typing. Existing custom search templates still receive the complete ranked `results` list; the new paginated presentation uses `search.hits`.
- Search uses the existing parsed-content cache and a disposable cache of extracted text, invalidated by content, schema and version changes. No content migration or new server dependency is needed. The admin's separate search is unchanged. See `docs/search.md`.

## 0.1.145 — 2026-10-16 — PHP 8.5, update checks and CI diagnostics
- **PHP 8.5 or newer is required.** Releases are built and tested on PHP 8.5. The installer checks the package requirement, system checks use the same minimum, and a fresh installation on an older PHP explains what to upgrade before loading the application.
- **A short check after installing an update** asks the login page, home page, one published internal page when available, and the sitemap (including the site's choice to disable it). Each request proves that the expected version answered freshly, bypasses page caching and uses a short timeout. A definite failure puts the previous code back; a timeout, redirect, restricted or stale response leaves an explicit *Unverified* result and the option to roll back. The result lists what was checked. The extended check applies to updates started by this version or later; the first upgrade uses the updater already installed.
- **Pushes and releases remain immediate.** The full test suite runs independently in GitHub Actions, on PHP 8.5 only, with a result summary and full diagnostic logs retained for seven days. A test that exits with an error can no longer pass just because its output says `ALL PASSED`; HTTP setup failures are reported immediately.

## 0.1.144 — 2026-10-16 — Block editor: Image and Text first
- **Image and Text are the first two choices in Add block**, followed by the container layouts and the remaining blocks. The order applies to pages, blocks inside container columns and Footer Blocks. Category filters and search keep working as before; existing page content is unchanged.

## 0.1.143 — 2026-10-16 — Branding: the palette is the one place for colours
- **One row of palettes.** *Branding > Colour* now starts with one row of chips: the seven ready-made palettes, then the palettes made on your site (for example "Wemetrix"), then **+ Custom**. Exactly one is in use, and the row works with the keyboard (arrow keys, Home and End).
- **Ready-made palettes are read-only.** Choosing one shows its colours, light and dark, with their hex codes. **Customise** makes a copy ("Teal (custom)"), chooses it and opens it for editing.
- **A palette of your site is edited right there.** Accent, Background, Surface, Text, Muted text, Border, Secondary and Dark panels, for light and dark, each with its contrast. Changes go into that palette, and the preview follows at once. You can rename it or delete it; deleting the palette in use puts the site back on the ready-made palette it started from.
- **The separate colour fields under the palette are gone**, with their "Theme value" and Reset links. There is one place to change a colour, so there is no longer a question of which one wins.
- **Nothing changes on sites you already have.** Colours you had set by hand under a ready-made palette become a palette called "<Palette> (custom)" with those colours, and it is the one in use; colours set on top of a site palette are added to that palette. This happens by itself, once, and every page is exactly as it was. A Branding export made before this version imports the same way.
- **+ Custom** starts a new palette in three ways: from two colours, from a pair in Duo (its address and on/off switch are now in *Settings* inside that start), or as a copy of a ready-made palette. The new palette is chosen and opened.
- **Fix for contrast.** Every failing check in the Contrast panel has a **Fix** button. It suggests the nearest shade of that colour, with the same hue, that reaches AA (4.5:1), shows before and after, and applies only when you click **Apply**, to that colour and that mode only. **Fix all** does it for every failing colour of the palette.
- Checked in the admin in light and dark, at computer and phone width, and on a public page before and after the change. Described in `docs/theming.md` and the FarosCMS skill.

## 0.1.142 — 2026-10-16 — Branding: checked together, two fixes
- **The secondary colour now works in buttons.** A button set to the *Secondary* colour (and a text button) fell back to the accent, because the button styles looked for a variable the palette never sets. They now use the secondary colour of the palette, in light and dark, and still fall back to the accent when no secondary colour is set.
- **Honest font coverage.** A WOFF2 file cannot be read on a server without the PHP brotli extension. The Branding screen now says "Cannot check this file on this server" and offers a TTF/OTF/WOFF of the same font for the check, instead of leaving it unclear. The check in your browser is also stricter: if the browser blocks or randomises canvas drawing, or the file does not draw at all, the chips stay "not checked" rather than showing "no Greek".
- Checked together on a scratch site: a palette with a secondary colour, two custom families, the three button styles, heading overrides, styled forms and export then import into a clean copy (identical CSS), in light and dark at desktop and phone width. A site that sets none of these renders as before 0.1.138.

## 0.1.141 — 2026-10-16 — Branding: type per element, forms, corners, shadows, phones, export and import
- **Type per element**: in *Typography > Sizes per element*, H1, H2, H3, the lead paragraph and small text can each take a size, weight, line height and letter spacing. The size is a *step* of the scale (5 largest to 0 for text), not pixels, so headings stay fluid and still follow *Text size* and *Heading scale*. H4 to H6 follow the scale. New: text weight and the space between paragraphs.
- **Forms**: a new *Forms* card sets the field background, border colour and width, label size and weight, and how focus and errors look. They apply to the public forms, the form block and the search field. The choices are built from your palette, so the text keeps its contrast; focus is always a visible ring (the theme's, an accent outline, or a high-contrast outline), and errors do not rely on colour alone.
- **Corners, borders and shadows**: separate corner radius for cards, images and form fields (empty follows *Corner radius*), a border width for cards (none, 1, 2 or 3 px) and four shadow choices: *None*, *Soft*, *Medium* and *Strong*. Shadows you had already chosen (*None*, *Strong*) look exactly as before.
- **Phones**: an optional *Phones* card sets the side margin and the space between sections on screens up to 640 px. Left empty, the automatic sizes stay.
- **Export, import and reset**: *Branding > Export, import and reset* downloads your whole Branding as a zip (with the custom font files it uses) to reuse on another site. Importing shows exactly what would change first, keeps a backup of the settings you had, and can be undone in one click. Each section (Colour, Typography, Layout, Shape, Forms, Buttons) can also be reset to the theme defaults and saved, and undone. Only people who may change the theme can use these.
- **Nothing changes until you choose something.** A site that sets none of these gets exactly the CSS it had; the live preview follows every new choice. Documented in `docs/theming.md` and the FarosCMS skill.

## 0.1.140 — 2026-10-16 — Branding: your own font families
- **Theme > Branding > Typography has *Your own fonts*.** Upload the files of a typeface (WOFF2 is best; WOFF, TTF and OTF work too, with a hint that WOFF2 downloads faster), give the family a name, and choose it for Headings and for Text by setting that font to *Your own font*. Headings and text can use different families.
- **Each file is tagged with its weight and style**, read from the file (a variable font's weight range, the name such as *SemiBold*, or the font's own table) and editable. A family can have regular, bold, italic and any other weights.
- **Greek check.** Every file shows chips for Latin, Greek, Greek Extended, Cyrillic and Symbols. On a site with Greek, a family without Greek letters gets a clear warning. If the server cannot read a WOFF2 file, your browser checks it and you can correct the chips. Each file also shows a Greek and a Latin sample in its own weight and style.
- **Fast and steady pages.** Fonts load with `font-display: swap`, only the characters the font has are asked of it, a similar system font is sized to stand in while it loads (less jumping), and only the weights headings and text actually use are fetched early, in the language of the page.
- **Nothing changes for existing sites.** The single font file of earlier versions keeps working exactly as before, and one button turns it into a family. Files are stored in `custom/assets/fonts/`, are part of backups, and are served with the right type and long caching. The live preview follows every change. Described in `docs/theming.md` and the FarosCMS skill.

## 0.1.139 — 2026-10-16 — Branding: palettes from two colours, Duo pairings, secondary colour, contrast
- **Make a palette from two colours.** In *Branding > Colour*, *New from two colours*: give an accent and a base, say whether the base is the background or the ink, and swap them with one button. The six colours (accent, background, surface, text, muted text, border) are worked out for light **and** dark mode, with the shades, the dark panel colour and a readable text colour on the accent. Text and the accent always reach WCAG AA, and the preview follows every change. Save it with a name: it sits next to the seven ready-made palettes as a **site palette**; you can have several, fine-tune each colour, rename, remake and delete them. Colours you set by hand still win.
- **Colour pairings from Duo.** Open *Colour pairings from Duo* to pick from Alex Pate's collection of colour pairs, shown as swatches with an *Only AA pairs* switch and our own contrast badge; a pick fills the generator. The list is fetched live by the admin when you open it and kept for 7 days; nothing from Duo is part of FarosCMS and your public site never contacts it. If it cannot be reached, a quiet note replaces the picker. The address and an on/off switch are in *Colour pairings settings*. Credit: *Colour pairings from Duo by Alex Pate*, linking to duo.alexpate.com.
- **An optional secondary brand colour** (light and dark), available to themes and blocks as `--color-secondary` with hover, soft and contrast shades. Blocks do not use it yet; see the developer guide.
- **Contrast feedback.** A *Contrast* panel shows, for light and dark, the ratio and an AA/AAA badge for text on the background and on the surface, muted text, the text on the accent and links, using the colours the site really gets, including those inherited from the palette. The generator, the palette table and the Duo swatches have the same badges.
- **Nothing changes for existing sites** until they use a site palette or a secondary colour; their pages are byte for byte what they were.

## 0.1.138 — 2026-10-16 — Branding: links and button styles
- **Links in Theme > Branding**: choose the link colour and hover colour for light and for dark from the palette (accent, text, secondary and so on), the underline (always, on hover or never), and how thick it is and how far from the text. A link colour of your own is used only when it is readable (4.5:1) on the page in light and in dark, and a badge shows the ratio.
- **Three button styles, set in one place**: Primary, Secondary (outline) and Text (looks like a link). For each, choose the background, text and border colour for the normal and hover states, the border width and its own corners. Hover is worked out for you unless you choose it. Form buttons follow Primary. Hero, CTA, Text and Text and image blocks can now use the Text style as well.
- **Focus and disabled are not settings**: a visible focus ring and a clearly dimmed but readable disabled button are built in, so a button never loses them.
- **A specimen beside the preview**: *Buttons and links* shows the three styles in normal, hover, focus and disabled states, and a paragraph with links, in light and dark, following your unsaved choices.
- **Nothing changes unless you choose something**: a site that sets none of these looks exactly as before. The new settings are `design.link_*` and `design.btn_*`.

## 0.1.137 — 2026-10-16 — Branding: clearer inherited styles
- **Button controls show the matching concrete choice instead of a redundant Theme option**: Semi for the default text weight, and Pill for the Soft and Rounded shape presets. They still inherit until you explicitly choose a value; Reset restores inheritance. Sharp retains *From shape*, because its 4 px button radius differs from the fixed choices. Changing a shape keeps any button radius you chose yourself.
- **Inherited styles have more useful names**: Normal spacing, Soft shadows, *By element* for heading weight, letter spacing and line height, and *Theme scale* for the theme's responsive heading sizes. The Theme value / Your value status also describes each control to assistive technology.
- These shortcuts apply to the bundled default theme without Custom CSS. Other themes and sites with Custom CSS keep the explicit Theme choice. Existing saved settings and site appearance are unchanged; the form also works without JavaScript.

## 0.1.136 — 2026-10-16 — Branding: reliable controls and preview
- **The Branding live preview follows unsaved choices again**, including cleared logos and resets. Computer, tablet and phone widths and light/dark preview choices stay independent of the Header and Footer tabs; Auto restores the site's mode, and custom CSS keeps its place after the branding styles.
- **Resets use the theme's declared defaults.** Each override shows *Theme value* or *Your value*, with an individual reset. Group resets clear that group's overrides while keeping the selected palette, font pairing and shape. Empty colour swatches show the inherited colour without saving it as an override.
- **Typography choices reach the actual text and headings**, including prose and Hero variants on phones: line height, heading font, weight, tracking and scale. An explicitly chosen accent also colours Slate's accent panels, keeping their automatically selected text colour readable. Sites with no overrides retain their existing appearance.
- **Button corners are with the other Buttons controls**, and Heading colour is with Colour. The preview can switch between the site and *Style samples*: headings, Greek and Latin text, buttons, a card, form fields and contrasting backgrounds, using the theme's real styles and the current unsaved choices. The sample is available only inside the admin and stores nothing.

## 0.1.135 — 2026-10-16 — FAQ block: how the page opens
- **The FAQ block has the same choice as the Accordion: *When the page opens*, with *All closed* (the default) or *First item open*.** It replaces the old *Open the first answer* switch, in the same place (the *Content* tab), and works in every layout (single column and heading beside the questions), with or without JavaScript. The FAQ structured data for search engines is unchanged.
- **Nothing changes for existing pages.** A page that had *Open the first answer* on still opens the first answer, and the editor shows it as *First item open*; the default writes nothing to the page. Described in `docs/theming.md` and the FarosCMS skill.

## 0.1.134 — 2026-10-16 — Image block: picture width
- **The Image block can show a picture narrower than its column.** In the *Design* tab, *Picture width* offers chips (25, 33, 50, 66, 75, 100 %) and a number box with a **% / px** switch: a percentage of the column (10 to 100) or a fixed size in pixels (40 to 2000). The height always follows the picture, so nothing is cropped or stretched. A picture in pixels is never wider than its column.
- **Position**: a narrower picture sits on the left, in the middle (the default) or on the right; the caption follows its width and position. Both choices appear only while the picture is narrower than its column.
- **Full width on a phone** (on by default): on a screen up to 640 px the picture fills the column, so small columns stay readable. Turn it off to keep the chosen width on phones.
- **Lighter downloads**: a narrower picture asks for a smaller file, matched to its width.
- **Works everywhere the Image block does**: all three layouts (page width, text width, edge to edge), links, shapes and rounded corners, a block with a narrower *Width*, and the columns of a container. The live preview follows each change.
- **Nothing changes for existing pages.** The default is the whole column, nothing is written to the page for it, and the markup is the same as before. Stored as `image_width`, `image_width_unit`, `image_align` and `image_full_mobile`; described in `docs/theming.md` and the FarosCMS skill.

## 0.1.133 — 2026-10-16 — Accordion block
- **A new *Accordion* block (Content), made to sit in narrow columns.** Items open and close like the FAQ, but the titles are only a small step above the body text, the padding is tight and the icon is small, so it looks right at Width 25 % / 33 % / 50 % and inside the columns of a container. Use *FAQ* for a page of questions: the Accordion adds no FAQ structured data.
- **Fields**: optional eyebrow, heading and introduction; items with a title and Markdown content (lists and links work); *When the page opens*: *All closed* (the default) or *First item open*.
- **Design tab**: *Allow several open at once* (on by default), the icon (chevron, or plus and minus) and the items (lines between them, or separate cards).
- **Works without JavaScript** (native `<details>`); a small script smooths the height change, is skipped when a visitor asks for less motion, and handles *one open at a time*. Titles are headings one level under the block's heading, and the focus is clearly visible.
- A ready-made section, *Accordions in columns*, and an example in the blocks library page.

## 0.1.131 — 2026-10-15 — Containers: rows with columns in the block builder
- **A new kind of entry in the builder, the *Container*: a row with one to six columns, and blocks inside each column.** Add one from *Add block* (the *Container* row offers the layouts 50 / 50, 33 / 67, 67 / 33, 3 × 33, 25 / 50 / 25 and 4 × 25) and use it for what a block's Width cannot do: a text beside a picture beside a form, or a band with a picture behind its columns. A container is a card in the list like a block. Open, it shows its columns side by side with their blocks inside, an *Add block* button in each column, and a *Design* tab. Pages without containers are drawn exactly as before.
- **Drag and drop works across the whole page.** Containers move in the list; blocks move inside a column, between columns and containers, and in and out of a container to the top level. A container is never dropped into a column. With the keyboard, pick a block up with Space or Enter and use **Shift and the left or right arrow** to carry it to the next column or back to the top level; every step is announced ("Block Text moved to column 2 of 3 in container 1, position 1 of 2").
- **Wrap and unwrap.** A block's **…** menu has *Wrap in container* (a container with one column, in its place) and, inside a column, *Move out of the container*; a container's **…** menu has *Unwrap*, which puts its blocks on the top level in order. Taking a column away moves its blocks to the next one, so nothing is lost.
- **Design of a container**: the number of columns and the six layouts; for each column its width (an equal share, its content, a fraction, a percentage or a fixed size, with a minimum and a maximum), its own vertical alignment, order, padding, background and corners, and the *Advanced* grow, shrink and basis; direction, wrap, justify content, align items and align content; the gap between columns and between rows (the theme's spacing steps); **how the columns stack on a computer, a tablet and a phone** (stay in a row, wrap to 2, stack to 1, and reverse the order on a phone); the background colour, a picture from the Library with a light or dark overlay, the inner width (container, narrow, full bleed), spacing, minimum height, anchor and CSS class.
- **A block in a column takes the room of the column**: its own Width is not shown there and is not used (it is kept, so a block moved out has it back). Blocks lay themselves out for the column (a Features grid, a Text split or a Form in a third of the row becomes one column, as in a narrow block).
- **The live preview follows every change**, and a click on a container, or on a block inside one, in the preview opens it in the builder.
- **Stored in the front matter** as `type: container` with `settings` and `columns` (each with `settings` and `blocks`), only what differs from the default. One level: a container inside a column is not kept. Everything that reads a page's blocks knows them: the page, the stylesheets of the blocks inside, saved sections, Theme > Footer Blocks, the history, the media and link checks, `scripts/check-blocks.php`, the audit script (`themeAudit.containers`) and the FarosCMS skill (`validate_content.py`).
- **On the page**: classes and custom properties only (no inline style but the variables), no JavaScript, and the container styles (`block-container.css`) are loaded only on a page that has one. Gaps and paddings are the theme's spacing steps. Light and dark, checked at desktop, tablet and phone width with the accessibility audit. Described in `docs/editor.md`, `docs/theming.md` (*Containers*) and `docs/theme-developer-guide.md`. Checked by `tests/unit/block-containers.php`, `tests/http/block_containers_test.py` and `tests/js/block-containers.test.js`.

## 0.1.130 — 2026-10-15 — Drag and drop to reorder blocks
- **Blocks are reordered by dragging**, and the up and down arrows are gone. Drag the grip (six dots) at the start of a block's header, or the whole header of a collapsed block. A copy of the block is lifted under the pointer, a blue line shows where it will land, and the page scrolls by itself near the top and bottom edges. It works with a mouse, a finger and a pen. Blocks that share a row through their Width are still one list: dragging only changes the order.
- **The same for the rows inside a block** (items, slides, columns, FAQ entries) and for the short texts of a list such as Highlights. A row can only be moved inside its own list.
- **With the keyboard:** focus the grip, press Space or Enter to pick the block up, use the arrow keys to move it, Space or Enter to drop it, Escape to cancel. Each step is announced to screen readers ("Block Text moved to position 3 of 7"). A block's new **…** menu also has *Move to top* and *Move to bottom*.
- What is saved is the same as before: only the order changes.

## 0.1.129 — 2026-10-15 — A live preview beside the editor
- **A *Preview* button in the editor's header shows the page beside the form**, drawn by the theme from what is in the form right now: blocks, front matter, title, template and text, saved or not. Nothing is saved and no version is written. It updates shortly after you stop typing and after every change in the Blocks tab (add, remove, move, a field, a design setting), and keeps its place on the page.
- **Computer, tablet and phone, light and dark**, as in Theme. Drag the edge of the panel (or use the arrow keys on it) to make it wider or narrower; the width and whether it is shown are remembered. On a narrow window it is a drawer over the form.
- **Click a block in the preview to open it in the builder**, and click a block in the builder to see it outlined in the preview.
- An editor without the right to add raw HTML sees raw HTML as plain text in the preview, as it would be saved.

## 0.1.128 — 2026-10-15 — Text and image: the picture above or below the text
- **Text and image has two more layouts, *Image above the text* and *Image below the text*** (`image-top`, `image-bottom`), next to *Image on the right* and *on the left*. The text and the picture are one column: the picture runs across the whole width, never taller than 34 rem, and the text keeps a readable measure. They have their own small drawings in the layout choice of the editor, and work with the block's Width like the other layouts.
- **A new picture shape, Wide (16:9)**, for a picture across the whole width.

## 0.1.127 — 2026-10-15 — A picture alone in a Columns column fills the column
- **In *Columns*, a column that has a picture but no text and no link shows the picture across the whole column.** In the *Picture beside the text* layout (the default) the picture sits in a narrow column of 7 to 14 rem and the text takes the rest, so a column of only a picture (a row of logos or certificates, say) showed a small picture and an empty space beside it. Such a column is marked `is-bare`, drops its empty text area, and asks for a larger file (`sizes`) so the picture stays sharp. Columns with text, or with a link, look as before.

## 0.1.126 — 2026-10-15 — Form buttons follow the theme's button style
- **The buttons of a form (the Submit button, the *Choose a file* button of an upload field) and of the search form now follow the button choices of Theme > Branding**: height, side padding, text size, weight and capitals. Before, they kept their own fixed size and weight, so a site with taller or uppercase buttons had forms that did not match. The corner shape already followed the theme. A site that sets nothing looks as before.

## 0.1.125 — 2026-10-15 — No big gap inside a narrow block
- **A block in a column no longer has a large empty space inside it.** The side-by-side layouts (Form, FAQ, Checklist and Hero split, Contact with a form, Text, Video, Map and Tabs) keep a gap sized for a full row (up to 6rem); in a 25, 33 or 50% column their two halves are one above the other, so that gap became the space between them. There it is now the theme's large space (2rem).
- **A Form beside the text with no heading starts at the top of its column.** Its empty heading area took a row of its own when stacked, in a column and on a phone; it is now left out there. On a full row the form keeps its place on the right.

## 0.1.124 — 2026-10-15 — Custom CSS in Theme settings
- **Theme > Custom CSS** is a new last tab: the site's own stylesheet as an editable text area (monospace, Tab inserts two spaces, Escape then Tab moves on). It reads and writes `custom/assets/css/custom.css`, the file that is already loaded after the theme's stylesheet on every page, so a file edited by hand or kept in git shows up in the box and the other way round. It is saved with the rest of the theme settings; the file is written whole or not at all, line endings are made `\n`, an unchanged text is not rewritten (the file keeps its version), and an empty box empties the file. Up to 512 KB.

## 0.1.123 — 2026-10-15 — Thirds, for three equal columns
- **Width also offers 33% and 66%** (25, 33, 50, 66, 75, 100), stored as `width: 33` or `66`. Three Text blocks at 33 + 33 + 33 are three exactly equal columns (the row is twelve columns, so a third is exactly a third of the row minus the gaps); 66 + 33, 33 + 66 and 25 + 75 work too, and rows wrap as before. On a tablet 33 becomes 50 and 66 becomes 100, on a phone every block is full width; a 33% block is treated as a narrow block like 25% and 50%.

## 0.1.122 — 2026-10-15 — Blocks side by side
- **Every block has a *Width*** in its Design tab: 25%, 50%, 75% or 100% (the default). Blocks narrower than 100% that follow each other sit side by side in one row and wrap when the row is full: 25 + 25 + 50, 50 + 50, 75 + 25, four at 25, or 25 + 50 with the rest left empty. A block at 100% always starts a new row. Three Text blocks as three columns is three blocks at 25, 25 and 50.
- **It works the same in every place blocks live**: pages and posts, Footer Blocks, sections saved to *custom/presets*, the ready-made sections and page layouts, and the revision history (the change shows as a `width:` line). Stored as `width: 25|50|75` in the front matter; nothing is written for 100%, and a page without widths renders exactly as before, with no extra markup or styles.
- **On smaller screens**: a tablet turns 25% into 50% and 75% into 100%; a phone shows every block full width. Columns line up with the container of the page template (standard, landing, sidebar), with the theme's gap, and a row keeps the vertical space of one section.
- **A block with a background of its own** (a background other than Default, a cover Hero, a Hero slider) becomes a contained card in its column. The block that opens the page (a Hero or Hero slider) always stays full width, because the header and the page title belong to it.
- **Narrow blocks, checked for all 35 types** at 25%, 50% and 75%, desktop, tablet and phone, light and dark. Special cases: side-by-side layouts (Text split and contents, Text & image, Hero split, FAQ, Form, Map, Contact, Checklist split, Tabs vertical, Latest featured/editorial, Pricing list, Quote with photo, Video split, Playlist featured) and grids of items (Features, Gallery incl. masonry, Team, Latest, Cards, Video, Testimonials, Pricing) become one column, or two in a half row; large headings, quotes and numbers come down a step; Logos show one per row in a quarter; cover Heroes and Hero sliders are as tall as their content, not the screen; a Cards list puts the picture above the text. Gallery strip, Hero slider, Tabs and the tables of Compare keep scrolling inside their own frame.
- **In the editor**: the width is a row of chips (25 / 50 / 75 / 100) in Design, a block that is narrower shows a small badge (`50%`), and consecutive narrow blocks are drawn side by side in the list, so the row is visible. Reordering works as before.
- **The Divider's own *Width* is now *Line width*** (`line_width`), so `width` means the same in every block. Dividers already saved with `width: short`, `narrow` or `page` are read as before and save under the new name; nothing changes on the page. A site's own override of `blocks/divider/block.twig` should read `block.line_width`, and a block of a site's own with a `width` field of its own can name where it moves with `width_moved_to: <field>` in its `block.yaml`.
- **Stylesheet**: the row styles (`block-row.css`) are added to a page's block stylesheet only when the page has a narrow block. No JavaScript. `scripts/check-blocks.php` accepts `width: 50`, `scripts/theme-audit.js` has `themeAudit.rows()`, and the skill documents `width`. Described in `docs/theming.md` (Block widths and rows). Checked by `tests/http/block_widths_test.py` and `tests/unit/blocks.php`.

## 0.1.121 — 2026-10-15 — A file upload field for forms
- **A new field, *File upload*, in the form builder.** One file or several (with a smallest and largest number), a size for each file and an optional size for all of them together, and the kinds that are allowed: a chip each for images, PDF, documents and archives, and a list for any others. The inspector shows the limit that really applies, which is never more than the server and the site's upload limit allow, and says so when the server caps what was asked for. The label, help, button text and the messages for too big, wrong kind, too many and too few files are translated like the rest of the form.
- **Files are checked by what they are, not by what they are called.** The real content is compared with the extension, so a PDF renamed to `.jpg` is refused. Programs, scripts, web pages and SVG are never accepted, whatever a form says, in any part of the name or by content.
- **The visitor chooses files by dragging them in or with a button.** It works without JavaScript (the browser's own file control). With JavaScript there is a list of the chosen files with their size, a way to take one out before sending, and the same checks told at once, announced to screen readers. Keyboard and phone friendly, light and dark; the picker's styles and script load only on a page that has such a form. Nothing is written until the rest of the form is valid.
- **Files get the name you decide.** A pattern mixes text with the visitor's other answers and the form: `{field:surname}`, `{form}`, `{date}`, `{time}`, `{submission}`, `{index}`, `{original}`, `{random}`, `{lang}`. `cv-{field:surname}-{field:name}-{date}` makes `cv-papadopoulos-giorgos-2026-10-15.pdf` (Greek goes to Latin like page addresses, the extension is always the real one, a name used twice gets `-2`). The inspector shows the result for sample values as you type.
- **Files are private and kept with their submission.** They live in `storage/form-uploads/<form>/<submission>/`, outside the public folder and shut off for the web server (Apache by a file the CMS writes, nginx by a rule in `docs/security.md`). Only a signed-in person who may manage forms can download them, one by one or as a ZIP, as downloads that are never shown in the browser. They are kept until their submission is deleted, and then deleted with it; the confirmation says how many files go.
- **In the admin.** Submissions shows how many files each has, lists them with size and a download link, filters *Only with files*, and the CSV has the file names. The storage screen counts them (*files sent through forms*), and backups include them: a restore has its own area, *Form files*.
- **Email.** The notification always has a link to each file for the admin. *Email > Also attach the files to the email* sends them too, up to a size you set (10 MB by default); above it only the links go, and the message says so. The visitor's automatic reply never carries files or links, only their names when it copies the answers.
- Checked by `tests/unit/form-uploads.php` and `tests/http/form_upload_test.py`. Described in `docs/forms.md` and `docs/security.md`.

## 0.1.120 — 2026-10-15 — A form is built once, and translated
- **A form is one form in every language.** Its fields, choices, order, checks and email settings are built once, in the site's first language. Each other language is a set of translations stored in the same file: for a field its label, placeholder, help text and the labels of its choices (the values of the choices stay the same); for the form its name, the text on the button, the thank-you message, the text above it and the subject and text of the emails. Adding, removing or moving a field happens once and shows in every language.
- **Translating happens in the builder.** A chip for each language sits above the tabs. With a language chosen, the form on the page is shown in that language, the inspector of a field edits its texts (with the first language's text under each box), and the button, messages, emails and the form's name change in Settings, Email and Page. What is not translated yet is shown in the first language and flagged: a badge on the field, a count on the language's chip, and a count for each language in the forms list. Everything that is not a text is for the first language only and is hidden while translating.
- **The form appears in the language of the page.** Its own page and any page or block that shows it use the page's language (the first language's text where there is no translation). A submission records the language the form was shown in, the automatic reply and the notification are written in it, and the submissions list can be filtered by language.
- **Forms already made in two languages are folded together, once, by themselves.** The first time the site is opened after this update, each copy (`contact.en.md`, or a copy with an address of its own that shares the form's translation) becomes the translations of the form in the first language; fields are matched by name. A text that has no field to go to is not dropped: the Forms list shows a note with every such text and every setting that differed (the address mails went to, for example). The copies are kept in `storage/form-translation/copies`. A copy with an address of its own leaves the old address working (it is redirected, and a block or shortcode that used it still shows the form), and its submissions move to the form. It is safe to run again: `php scripts/migrate-form-translations.php --default-lang=el --langs=el,en`.
- **Forms and form pickers list each form once** (the starter site's contact form is one file now). A new form is always started in the first language; asking for a form in another language in the admin opens the one builder on that language. Checked by `tests/unit/form-translations.php` and `tests/http/form_translation_test.py`.

## 0.1.119 — 2026-10-15 — Categories in a tree
- **A category can have a parent.** Its address holds its parents' (`/category/books/english`, and `/en/category/books/english`), its page, its feed (`/category/books/english/feed`), its pages of results (`?page=2`, and the old WordPress `/page/2`) and its place in the sitemap all follow. Categories are a tree by default; tags are not, and a taxonomy of a site's own says whether it is when it is made (or later, under its settings). A site with no parents set works exactly as before.
- **The same name can sit under two parents**: "Logicomix" under News and under Reviews are two terms with the same address ending, each under its own parent.
- **Moving a term, or renaming a parent, keeps the old addresses working**: the term and everything below it leave a redirect behind, in every language, and links in menus are updated. Deleting a parent moves its children up a level.
- **A parent's page lists its children's entries too** (and so does its feed). It is a choice on the taxonomy's card in *Theme > Archive Layouts* ("List entries of the sub-terms too", on by default).
- **Breadcrumbs follow the tree**: Home, the parents, then the term.
- **Taxonomies screen**: the term dialog has a *Parent* (never the term itself or something below it; a loop is refused with a message), the list shows the tree indented with each term's whole address, and the arrows move a term among its brothers. A taxonomy can be turned into a tree, or back to a flat list (the changed addresses are redirected). The entry editor lists a tree's terms in tree order.
- **The WordPress importer keeps the categories' tree** instead of flattening names like "Logicomix (News)": a category keeps its name, its parent and its old address, and a post is filed under the categories it has. Run it again on a site imported before to get the tree. Checked by `tests/unit/taxonomies.php`, `taxonomy-editor.php`, `wordpress-import.php`, `public-site.php` and `tests/http/category_tree_test.py`.

## 0.1.118 — 2026-10-15 — The skill knows this version, and how to move a whole site
- **`skills/faroscms` is brought to this version of the CMS.** The snapshot and the generated references (blocks, theme settings) are refreshed; the hand-written ones now cover the Hero slider in place of the Slider, the feed and the WordPress list pages that need no redirect, a title area per term (`hero_layout` on a term), heading colour, the fading header, breadcrumbs, the page cache, System > Page cache, Not found > Ignore all, backups from cron and in remote storage, and Omni (left to the superadmin).
- **A new section, *Moving a whole website*, in `references/importing.md`:** survey the old site, map each part onto blocks, content types and theme settings, keep the old addresses, report what the CMS cannot do instead of patching its code, check, then watch Not found after launch. The WordPress importer's profiles are described.
- **Files written outside the admin do not empty a page cache in front of the site**, so the skill tells the assistant to have *System > Page cache > Empty the page cache* pressed before checking and at hand-over.
- The README says how to install the skill in Codex.

## 0.1.117 — 2026-10-15 — Maps: three rough edges smoothed
- **A popup's text starts at the first paragraph.** An entry with no excerpt used to show its Markdown headings first; now the headings and any block code are skipped, the same way the RSS feed builds its text.
- **"Near" lists have a limit for each kind.** *Theme > Single Layouts* has a number for routes, points and businesses (18 when empty, as before), so a crowded route cannot push the points out. A single `nearby_limit` set by a site still works for every kind.
- **The Map block no longer offers *List: Below* over the map.** With the layout *Full width, list over the map* the choice is Right, Left or None; a saved *below* still works and is read as right. The block editor can now hide a choice that does not fit the layout (`options_when` in a select field).

## 0.1.116 — 2026-10-15 — A change in the admin empties the page cache
- **Whatever is saved in the admin empties the cache in front of the site** (content, settings, menus, media, redirects, an update), so visitors see the change at once however long the cache keeps a page. Screens that only read, preview or export do not.
- **On CloudPanel it works by itself**: the CMS finds CloudPanel's Varnish controller and hands it a purge of the site's cache tag. CloudPanel keeps pages as long as its Cache Lifetime says (its controller replaces the CMS's `Cache-Control`), so before this a change could take up to a week to show.
- **Any other Varnish**: its address under **System > Page cache**; the CMS sends `PURGE /` with the site's host, which the VCL turns into a ban (`docs/varnish.md`).
- **System > Page cache** shows which cache the site found and has an "Empty the page cache" button.
- Not kept by the cache: what an editor sees (they may see drafts), the maintenance page during an update, the analytics beacon and a picture that could not be made. Checked by `tests/unit/front-cache.php`.

## 0.1.115 — 2026-10-15 — Public pages are lighter on the server
- **A visitor of the public site no longer gets a session.** The admin, a form that is sent and anyone who already has a session (an editor, who sees drafts) still do; everyone else gets no cookie. A public page seen without a session says `Cache-Control: public, max-age=0, s-maxage=60`, so a cache in front of the site (Varnish, a CDN) may keep it for a minute and the browser still asks each time; with a session it says `private, no-store`. Before, every page set a session cookie, so a cache in front of the site passed every visit to PHP.
- **Content files are parsed once, not on every visit.** The front matter and the HTML of each Markdown file are kept in `storage/cache/content` (one file per type) and read from there while the file's time and size are the same; a new, changed or removed file is seen at once, a file whose front matter cannot be read is never kept (so it is still reported), and a new version of the code starts the store over. Before, each page parsed and converted every file of each type it listed, which on a site with many posts kept PHP busy. Checked by `tests/unit/content-store.php`.

## 0.1.114 — 2026-10-13 — The Hero's highlights are three boxes in a row
- **In the block editor, the highlights of a Hero are three text boxes in one row**, each with a button to remove it and an "Add highlight" button in the place of the next one, as the highlights of a Hero slider slide are. A list of one short text can be shown this way with `inline: true` on a repeater in `block.yaml`; what is saved does not change.

## 0.1.113 — 2026-10-13 — Three fields to a row in the block editor
- **A field can take a third of the row** (`span: third` in `block.yaml`; the fields of a block are still two to a row by default, and `span: full` takes the whole row). The Hero slider uses it: the text, link and style of each button are on one row, so are the three highlights, and each step's title, link and link text (its text below).

## 0.1.112 — 2026-10-13 — A hero slider that starts with a plain slide has a dark header
- **Fixed: a Hero slider whose first slide is not a picture (split, centered, minimal) opened the page with light header text** over a light slide, so the header could not be read until the slider moved. The header now starts as the first slide needs it. Found by `tests/http/hero_layouts_test.py`.

## 0.1.111 — 2026-10-13 — check-blocks knows the old Slider
- `scripts/check-blocks.php` checks a block as what it is now, so a page that still has a Slider block is no longer reported as an unknown block type; it is a Hero slider.

## 0.1.110 — 2026-10-13 — The old Slider is gone; smaller text in the hero on a phone
- **The Slider block is removed; the Hero slider takes its place.** A page saved with a Slider block is shown, edited and saved as a Hero slider, so nothing breaks: the large slide and the banner become cover slides, the cards become split slides, a slide's title, text, picture and first two links come along (as heading, text, image and two buttons), and so do the arrows, the automatic movement, the background, spacing and anchor. What a Hero slider has no place for is dropped: a slide's third link, the heading and introduction above the slider, and its width (a Hero slider always runs edge to edge). The home page the WordPress importer builds is a Hero slider too (`docs/wordpress-profiles/themelio.yaml`).
- The strip, arrows and dots of the old Slider now belong to the Hero slider (`blocks/hero-slider`); the Slider's own files, styles and texts are gone, and so is its example in the starter page.
- **Smaller text on a phone in the Hero and the Hero slider.** The heading is about 32 px instead of 38 and the text 16 px instead of 18, the highlights and the steps are a size down, so a long text and its buttons fit the screen with the heading. With the arrows over the slides, a phone no longer takes 68 px each side of the text for them: the arrows sit along the bottom edge beside the dots and the text has the whole width.

## 0.1.109 — 2026-10-13 — Videos in the hero slider play only on the slide that shows
- **A slide of the Hero slider can have a video behind its text** (Picture > Video, as in the Hero: a file from the library, or a YouTube or Vimeo link, with a still image and a pause button). Before, every video slide loaded and played at once, also the ones off screen. Now a video starts when its slide shows and stops when the slide goes (a YouTube or Vimeo frame is removed, a video file is paused), so a slider with several videos asks the visitor's device for one at a time. A visitor who paused a video keeps it paused.
- The slider tells its slides which one shows through `slider:change`, which the video script of the Hero uses.

## 0.1.108 — 2026-10-13 — The hero slider works with "Transparent over an opening hero"
- **A Hero slider that opens the page sits under a transparent header, whatever its slides are.** Before, it did only when every slide was a cover over a picture. Now it opens the page like a Hero does (Theme settings > Header, or the entry's own "Transparent over an opening hero"), the page has no title area of its own, and every slide clears the header: a cover by the measure of an opening cover hero, any other layout by the measure of an opening hero.
- **The header follows the slide that shows.** Light text over a slide that is a picture (cover and steps layouts), dark text over the others. The page draws it for the first slide, and the script changes it as the slides move (arrows, dots, swipe, automatic movement). The Slider block now says when its slide changes (`slider:change` on the slider).

## 0.1.107 — 2026-10-13 — The layout of a hero slide shows the hero's drawings
- **In the Hero slider, the Layout of each slide is a row of small drawings**, the same as the layout picker of the Hero block, instead of a plain menu.
- **A choice field can be drawn:** `drawn: true` on a `select` in `block.yaml` (also inside a repeater) takes `variants/<option>.svg` of the block, and `drawn: hero` those of another block, so the Hero slider reuses the Hero's drawings and they cannot drift apart.

## 0.1.106 — 2026-10-13 — Hero slider
- **New block: Hero slider.** A slider whose every slide is a Hero. Each slide picks its own hero layout (text and image side by side, centered, text over a full-width image, centered over an image, the two with numbered steps, or a large heading) and has everything a Hero has: eyebrow, heading, text, two buttons with a style, three highlights, up to four steps, and an image or a video behind the text. A slide looks exactly like that hero, on a phone too, instead of the Slider's own layouts. Arrows and dots go below or over the slides; it can move by itself (5, 8 or 12 seconds) with a pause button.
- The hero's content moved into one component (`components/hero-content.twig`) that the Hero block and each slide use, so they cannot drift apart. The Hero block's output is unchanged. When every slide is a cover over a picture and the block opens the page, the header sits over it like over an opening hero.
- The existing Slider is unchanged, so pages that use it stay as they are.

## 0.1.105 — 2026-10-13 — Omni on PHP 8.1 to 8.3
- **Fixed: a site on PHP 8.1, 8.2 or 8.3 could not connect to an Omni** ("No Omni answered at …"), since 0.1.103. The status of Omni's answers was read in a way only PHP 8.4 and later fill in, so every answer looked like none. `OmniClient` now reads it from the stream's own metadata, which every PHP version gives (and which is not deprecated in PHP 8.5).
- Found by the test suite on PHP 8.1 and 8.3 (`tests/http/omni_test.py`), which now passes there.

## 0.1.104 — 2026-10-13 — Long text no longer widens block rows
- **In the block editor, a long summary stays on one line and is cut with an ellipsis.** A slider slide, or any repeater row, block card or block body, with long text in it used to grow past its container and push the move and remove buttons out. The block list, the rows of a repeater and a block's content and design columns now never grow wider than the editor (`public/assets/css/app.css`).

## 0.1.103 — 2026-10-13 — Connect the site to an Omni
- **Admin > Omni connects the site** (super admin only). Enter the address of an Omni and the connection code it gave for this site. The address is filled in with `https://omni.faroscms.com`; any other works, over https, or http for a local one. **Connect** first checks that an Omni answers there, then trades the code for the site's id and secret, then sends the first report. Each refusal says what to do: no Omni at that address, a code that is wrong, used or expired, too many attempts, or another protocol.
- **While connected**, the screen shows the Omni, the site id, the last report, how often it reports, and the last problem with when it tries again. It has **Send report now** and **Disconnect**: the site tells Omni it leaves, and forgets its secret even when Omni cannot be told. Connecting and disconnecting go to the activity log. When Omni's owner removes the site, the next report learns it (`410`): the secret is forgotten and the form comes back.
- **The site reports by itself, signed** (HMAC-SHA256 with a timestamp and a nonce):
  - every 6 hours, or what Omni asks for, kept between 15 minutes and a day;
  - at once after a backup run or an update;
  - from the work the site already does on a schedule: after a visit (only where the response is finished first, so no visitor waits), after an admin page, and from the cron script (`src/cron-backup.php`, whose answer is still about the backup).
- **When Omni cannot be reached**, the next attempt waits 15 minutes (or what a `429` says), so an Omni that is down slows an admin page at most once in that time. Requests use PHP's streams, so they work where hosts switch `curl_exec` off, and never follow a redirect. The secret stays in the system database and is never shown.
- **`OmniClient`** does the work; `docs/omni-protocol.md` says when a site reports and how.
- **Tests:**
  - `tests/unit/omni-client.php`: the addresses accepted, connecting and every refusal, when a report is due, every answer Omni can give, disconnecting, and the signature against a known value.
  - `tests/http/omni_test.py` runs an Omni stand-in that checks every signature the way Omni does. It connects through the screen, then checks the reports sent after an admin page, after a backup and from the cron script, removal by Omni, disconnecting, and that an administrator can do none of it.
  - Tried end to end against Omni 0.1.0 in Chromium.

## 0.1.102 — 2026-10-13 — The Omni protocol, as Omni was built
- `docs/omni-protocol.md` says what building Omni 0.1.0 made exact. The signature is keyed with the secret exactly as `connect` returned it (its 43 characters, not the bytes they encode). `connect` answers `403 invalid_code`, `400 invalid_request` (no code, or no http(s) `site.url`), `426` or `429` with `Retry-After`; every attempt counts towards the 10 an hour, and the code is taken in any case, with or without dashes.
- The section on Omni describes the app as it now is (the `faros-omni` repository): the owner's account made on the first visit, the states and chips of the list, the page per site, and its tests.
- Documentation only.

## 0.1.101 — 2026-10-13 — What a site would report to Omni
- **Admin > Omni** (super admin only): what this site would send to an Omni, as `docs/omni-protocol.md` fixes it. A row of chips shows what Omni would see (health, storage against the limit, the last backup, analytics, the version) and *Report preview* opens the exact JSON. The site is not connected to anything yet and sends nothing; connecting comes next.
- **`OmniReport`** builds the report from what the site already knows: `SiteLimits` (sizes in bytes, now readable through `measurement()`), the backup runs and settings, `CronStatus`, the cached update check (sending never checks again), `AnalyticsSettings` (only whether visits are counted and how) and `SystemStatus`. Times are UTC, a value the site cannot know is `null`, and it holds no content, users, submissions, visitor figures, keys, tracking code or paths.
- **A new permission, `omni.manage`**, which only the super admin has and which cannot be given to another role (Admin > Roles shows it as super admin only).
- The protocol page says what changed while it was built: `disk_free` is `null` when the host hides it, `keep_local` is `true` without remote storage, and `source_status` can also be `not_configured`.
- Tests: the report's shape and every value, the cases with nothing to say, and that no secret from the settings gets in (`tests/unit/omni-report.php`); the screen, its JSON, the sidebar link, and that an administrator can neither open nor see it (`tests/http/omni_test.py`); the screen is in the accessibility audit. Looked at in Chromium at computer and phone width.

## 0.1.100 — 2026-10-13 — The Omni protocol
- **`docs/omni-protocol.md`** is the contract between a FarosCMS site and Omni, a separate app where one person sees every site connected to it (storage, backups, analytics, updates, health checks, a link to each admin). The public Omni is `https://omni.faroscms.com`; anyone can run their own, so the address is a setting of each site.
- The site always calls Omni, never the other way, so a site opens no new public endpoint. It joins with a one-time connection code (24 hours), gets a secret of its own, and signs every report (HMAC-SHA256 with a timestamp and a nonce). Omni has four endpoints: `ping`, `connect`, `report` and `disconnect`.
- The report: the version, storage against the limit, backups (schedule, remote copy, the last run, the cron job), whether analytics are on and which kind, the update check (from its cache), and the health checks, extensions and environment of Admin > System. It never holds content, users, submissions, visitor figures or secrets. A site reports right after connecting, every 6 hours from its scheduled work, after every backup and update, and when asked; Omni calls a site silent after 48 hours without one.
- Documentation only; the site's side (the report, then the connection) comes next.

## 0.1.99 — 2026-10-13 — Restore a backup that lives only in remote storage
- **Admin > Backups > Remote storage** (superadmins, when remote storage is on): *Show backups in remote storage* reads the bucket when asked (never on a normal visit) and lists the FarosCMS archives in it with their type, size and date, and whether each is already on this server. *Fetch to this server* downloads one into the backups folder, where it joins *Local backups* and is restored like any other. Until now a backup kept only remotely (the default: no copy stays on the server once it is uploaded) could not be restored from the admin; the zip had to be downloaded from the provider and put in `storage/backups/` by hand.
- **A fetched file is trusted only after checks:** it is written under a temporary name, compared with the size the bucket listed, and verified against its own checksum manifest; one that is cut short, is not a backup or does not match is deleted and the message says why. Only names the bucket lists under the prefix, in FarosCMS's own naming, can be fetched. It keeps the date it was made, and there must be room on the disk. Fetching restores nothing.
- **Remote storage on a host that switches `curl_exec` off** now says that cURL is needed (the backup is kept on the server, as a warning) instead of stopping with a fatal error.
- The setting's help text and `docs/backups.md` describe it.
- Tests: the manager's list and fetch with every way it can fail (`tests/unit/backup-manager.php`), and the whole path against an S3 stand-in run by the test: the real signed uploads and downloads, the screen reading the bucket only when asked, fetching, restoring from the fetched file, files that are cut short, wrong or refused, nothing left behind, and a role that is not a superadmin (`tests/http/backup_remote_test.py`). Looked at in Chromium at computer and phone width and in dark mode.

## 0.1.98 — 2026-10-13 — Two backup numbers that say what they count
- **Settings > Backups:** the two retention fields are named for what they do. *Retention* is now *Backups to keep on this server* and *Remote retention* is *Backups to keep in remote storage*, each with a line saying that it is a number of backups (not days), that the newest ones stay, and that the other number is separate. The remote one says that older archives are deleted right after each upload, so a lower number takes effect with the next backup. The Backups screen uses the same words (*Keep on this server*, *Keep in remote storage*). Found with a site on Bunny storage (issue #13): the remote setting was working (it was left at the default of 20, so the bucket held 20 archives and the next backup deleted the oldest), but two fields that both said *retention* looked like one.
- `docs/backups.md` says the same.

## 0.1.97 — 2026-10-13 — One scrollbar in the admin lists
- **Fixed the double scrollbar on Admin > Redirects** (issue #10): the page scrolled in its content area and again in the window, far below the end of the content. Each row carries a hidden label for screen readers, placed with `position: absolute`; the content area (`<main>`) scrolls but was not itself positioned, so those labels were placed against the window and made it as tall as the longest list. The content area is now positioned, so it holds them. Any long list of the admin with such labels (the redirects and the not found list the most) was affected.
- Tests: the content area is a positioned scroll area (`tests/http/redirects_test.py`). Looked at in Chromium on the redirects and not found lists at computer and phone width: the window is as tall as the screen and only the content area scrolls.

## 0.1.96 — 2026-10-13 — Ignore the addresses that are only noise
- **Admin > Redirects > Not found has an *Ignore all* button** next to *Clear the list* (issue #9). Bots keep asking for old WordPress addresses and the list filled up with them again after every clearing. An ignored address is now kept in the log (its visits are still counted) but hidden for good: it does not come back when it is asked for again, and it is not counted in the tab, the SEO check or the dashboard.
- **Ignore is lasting for one address too** (it used to delete the row, which returned with the next visit). With a search typed, *Ignore all* ignores only the addresses that match it.
- **Show ignored (N)** lists them with their visit counts, each with *List again*, and *List all again* (or *List these again*, for a search) brings them back. *Clear the list* empties the list and keeps what was ignored; making a redirect for an address still removes it from the log.
- A new migration adds the `ignored` column to `not_found_log`. The log stays capped at 1000 addresses, ignored ones included (the ones not asked for the longest go first).
- Tests: ignoring one and all, with and without a search, staying hidden after another visit, listing again, clearing, and the screens (`tests/unit/redirect-admin.php`, `tests/http/redirects_test.py`).

## 0.1.95 — 2026-10-12 — Theme options the second site asked for
- **Headings in colour** (Branding > Typography > *Heading colour*): the colour of the text (the usual), the palette colour (the accent, following the mode), or colours of your own for light and dark (Branding > Colour, a *Headings* row). It colours the headings of the text, section titles and the title of a page or a list; dark panels, the footer and headings over pictures keep their own colour (`--heading-color`).
- **A header that fades into the page** (Theme > Header > *Background*): *Fade* goes from the muted colour, *Fade tint* from the soft tint of the palette colour, down into the page background (the line under the header goes). A fixed header is a plain tint, and one over a hero is clear, as with the other backgrounds.
- **A title area for each term** (Admin > Taxonomies, in a term's dialog): the entries filed under a category, tag or term of the site's own open with the layout it chooses (Default, Centered, Split, Cover, Minimal), so they need no `hero_layout` one by one. An entry's own choice wins, then the first of its terms that has one (categories, tags, the site's own), then its content type's. A form that does not send the choice leaves it as it was.
- **Visible breadcrumbs**: a *Breadcrumbs* chip on every Single Layouts card (Home, the list of its type, the entry) and on every Archive Layouts card (Home and the list, or a category or tag by its own title). Off by default; the trail is in the title area, takes the colours of the area (so it reads over a picture) and is centred where the title is.
- **A picture beside the text**: in the visual editor a picked picture has *In the text*, *Left* and *Right* in its bar; the Markdown is `![…](…){align=left}` (or `right`), which the Markdown already drew as `align`. The theme floats it (up to 45% of the width, the text goes around it, it takes the width on a phone) and the editor draws it the same way. A picture pasted from WordPress or Word with a float or an `alignleft` class is written the same way.
- The skill for AI assistants is refreshed (the new settings, the picture attribute).
- Tests: the heading colour in CSS, the saved choice and the style sheet (`tests/unit/branding.php`, `tests/http/branding_test.py`), the fade classes (`tests/http/header_footer_test.py`), a term's choice stored, kept when not sent and used by an entry (`tests/unit/taxonomies.php`, `tests/http/taxonomies_test.py`), the chips and the trails in both languages (`tests/http/layouts_test.py`), the picture's side in the editor and in the Markdown it writes (`tests/js/editor-tools.test.js`, `tests/js/serializer-samples.js`) and on the site (`tests/http/editor_test.py`). Looked at in Chromium: a floated picture on the left and right at computer width and on a phone.
- Not done, and asked about: *slides of one height on phones*. A row of slides already takes the height of the tallest, so what was meant needs to be seen (see the roadmap).

## 0.1.94 — 2026-10-12 — A feed, and the pages of a list as WordPress wrote them
- **An RSS feed** (found moving apostolosdoxiadis.com): `/feed` lists the newest posts, `/en/feed` those of another language, `/projects/feed` the entries of any other content type, and `/category/news/feed` (`/tag/…`, a site's own taxonomy) the entries of every type filed under a term. Each item has its title, address, date, categories and its excerpt, or the start of its text without the code of blocks; drafts and hidden entries are never listed. Every page announces the feed in its head. A page or an entry called "feed" keeps its address.
- **Admin > SEO > Crawling & sitemap has a Feed card:** on or off (a site that asked to stay out of search has none) and the number of entries (10, 20, 30 or 50). On by default.
- **`/category/news/page/2/` goes to `/category/news?page=2`** (301), for categories, tags, taxonomies of the site's own and the list of a content type, in any language: old WordPress links and search results land on the right page. The first page goes to the list itself. An address that is not a list is still a not found.
- Tests: the feed's scopes, document and settings, and the addresses (`tests/unit/feed.php`); the screen, the feeds, the head link, a page named feed, the limit, the switch and the redirects against a running site (`tests/http/feed_test.py`).

## 0.1.93 — 2026-10-12 — The roadmap: the second client site
- **`ROADMAP.md`:** *Where we are* brought to this version (Footer Blocks, title areas, the WordPress importer, the skill, backups from cron, the first client site live). A new *Now* section for the second client site (apostolosdoxiadis.com), moved with the CMS as it is, and what it accepts for now. *Next* in a new order from what the move asked for: categories in a tree, nested repeaters, theme options (headings in the palette colour, a header gradient, slides of one height on phones, a title area per term, visible breadcrumbs, a picture beside the text), a second version of the importer; then form translation, places and routes, the runtime cache and search. Menu ordering by drag and drop is out of *Next* (done with the menu editor).

## 0.1.92 — 2026-10-12 — A page that is not found shows the site's menus
- **The 404 page has the site's own menus.** A page that was not found was drawn without the site's menus, so its header fell back to the theme's sample links (Home, About, Services, Projects, News, Contact) and its footer menus were empty: on every site the 404 page had another menu. It now gets the menus of its language like every other page.
- Tests: `tests/http/menu_editor_test.py` checks that a missing page has the same menu as the others.

## 0.1.91 — 2026-10-12 — The skill finds the WordPress importer for a site installed from the zip
- **`skills/faroscms/references/importing.md`:** a site installed from the release zip has no `scripts/import-wordpress.php`. An assistant working in such a site is now told not to fall back to the skill's own scripts for a WordPress site, but to find a clone of the repository (or ask for its path, or clone it into a scratch folder), run the importer from there with every path of the site given (`--content`, `--uploads`, `--custom`, `--out`, because the defaults point at the clone's own folders), and never copy the script into the site.

## 0.1.90 — 2026-10-12 — Hero: two centred layouts over a picture
- **Two new Hero layouts, in the layout choice with their own drawings:** *Centered text over a full-width image* and *Centered text over a full-width image, with numbered steps*, next to the ones they follow. They replace the *Text alignment* field of 0.1.86 (a layout is easier to see than a hidden choice); a hero saved with that field becomes the matching layout when it is shown, edited or saved, and nothing else changes.
- Centred, the text sits in the middle of the picture (with the steps, at the bottom as before), buttons and highlights are centred, the shade does not favour a side, and the steps stay in a row of the block's width, each centred under its line.
- A layout can now be declared a variant of another in `block.yaml` (`variant_extends`): its section also gets the other's class, so the styles of the cover apply to the centred cover and a site's own CSS for `.block--cover` keeps working. `variant_migrations` moves blocks saved in a layout that has become another (see `docs/theming.md`).
- The skill for AI assistants (`skills/faroscms`) is refreshed with the new layouts.
- Tests: the layouts, the migration and what is stored (`tests/unit/blocks.php`), the page for each, the old alignment shown centred and the editor's drawings and labels (`tests/http/blocks_pack_test.py`), the skill's snapshot (`tests/unit/skill.php`). Looked at in Chromium: the seven tiles, an old centred hero opening as the new layout, and the steps in a row.

## 0.1.89 — 2026-10-12 — The System screen tells about the cron job
- **A *Cron job* card in Admin > System:** the entry to add (every day at 03:00, with the real path of the site's `src/cron-backup.php`), the status, when the cron job was last seen, and whether this server starts due work after a visit (PHP-FPM, LiteSpeed) or not (mod_php, the built-in server). With short notes on adding it in cPanel and on using the full path of the right PHP.
- **A *Cron job* line in the health checks** (so also on the dashboard): *running, last …* when it was seen in the last 36 hours; a warning, while scheduled backups are on, when it has not been seen for longer (*stopped?*) or when it was never set up on a server where a visit cannot start due work (they would wait for someone to open the admin); otherwise a note. The cron script records the time it ran for this.
- The *Scheduled tasks* text no longer says there is no cron requirement: due tasks start after a visit or in the admin, and a cron job makes them run on time on a quiet site.
- Tests: the states and the line (`tests/unit/cron-status.php`), the check in the list (`tests/unit/system-status.php`), and the screen before and after the script runs (`tests/http/backup_schedule_test.py`). Looked at in Chromium.

## 0.1.88 — 2026-10-12 — Scheduled backups no longer wait for the admin
- **Found on a live site:** the daily backup was only taken on days someone opened the admin, because the schedule was checked only there. A site that nobody opens the admin of went days without one.
- **A scheduled backup now also starts after a visit to the public site** (once the page has been sent, so the visitor does not wait; PHP-FPM and LiteSpeed), and **from a cron job**: `php src/cron-backup.php`, once a day. It prints `off`, `not due`, `busy`, `ok` or `failed` and does nothing when no backup is due. Backups > Policy shows the line to add, with the site's real path. Where the page cannot be finished before the work starts (mod_php, the built-in server), a visit does not start it, and the cron job is the way.
- **A job at the same time every day is no longer found early:** the last run was a few seconds after that time, so the next day it was a few seconds short of 24 hours and had to wait for the day after. A backup is due two hours before its interval is up.
- The script is in `src/` because an update replaces that folder and a new file elsewhere would stop older sites from updating (it is a rule of the release test).
- Tests: the schedule and its slack, what a run answers (`tests/unit/backup-manager.php`), and the script run for real against a site (`tests/http/backup_schedule_test.py`). `docs/backups.md` says when a backup runs.

## 0.1.87 — 2026-10-06 — A character count in the SEO tab
- **The SEO tab of an entry (and of a form) counts the characters of its four texts and says whether the length suits, in colour:** green for a good length, amber for a little short or a little long, red for too long. It is in the line under each field, and the words say the same as the colour ("62 characters · a little long, it may be cut off (over 60)").
- **Lengths:** search title 30–60 (cut off over 70), search description 70–160 (over 180), share title 30–70 (over 90), share description 60–200 (over 250). Letters are counted, not bytes (Greek letters and emoji count as one).
- **A field left empty counts the text the page will use instead and says so:** the page title for the search title, the excerpt for the description, and for the share texts the search text, then the title or excerpt ("34 characters (from the title)").
- A field of the admin can ask for a count with `data-count="min,max,cut"` (`data-count-from`, `data-count-label`; see `public/assets/js/admin-seo-count.js`).
- Along the way: the helper that draws Markdown for the serializer test printed a PHP 8.5 notice into its JSON and stopped that test on this PHP; it keeps notices out now.
- Tests: the count, its states at the limits, the text it falls back to, its place and typing (`tests/js/seo-count.test.js`, in `tests/run.sh js`), and the fields in the entry and form screens (`tests/http/editor_test.py`). Looked at in Chromium: a red, a green and a fallback count.

## 0.1.86 — 2026-10-06 — Hero: centred text over a picture, and each layout drawn
- **The Hero layouts that put the text over a full-width picture (*Text over a full-width image*, and the one with numbered steps) can have the text centred.** *Text alignment: Left or Centered* sits beside the layout in the Design tab. Centred, the text is in the middle of the picture (with the steps, at the bottom as before), buttons and highlights are centred too, and the shade over the picture no longer favours the left side. Left is what it was, and existing heroes are unchanged.
- **The layout choice of the Hero shows a small drawing of each layout** (text beside a picture, centred text with a wide picture, text over a picture, with steps, large heading) instead of long button labels; the drawing of the two layouts over a picture follows the alignment. A block can have this too: `variants/<layout>.svg` next to its `block.yaml`, and `design_fields` for the fields that change how a layout looks (see `docs/theming.md`). Blocks with no drawings keep the plain buttons.
- Tests: the hero's field, drawings and storage (`tests/unit/blocks.php`), the page in each layout and the definition the editor gets (`tests/http/blocks_pack_test.py`). Looked at in Chromium: the tiles with the selected layout, the drawing changing with the alignment, and a centred cover hero.

## 0.1.85 — 2026-10-06 — Random order for an archive
- **Random is a new choice of *Order* on every archive card** (content types and taxonomies, Theme > Archive Layouts; `order: random` in a definition). The list comes in a new order for each visit.
- **Paging stays right:** the order comes from a number carried by the paging links (`?seed=…`), so while someone pages through the list the order does not change and no entry is shown twice or missed; a visit without the number gets a new one. A filter chosen on the page starts a new order. No global random state is used: the same number always gives the same order.
- A page that is stored and served again as it is (a cache in front of the site) would show the same order to everyone until it is renewed; the runtime cache of the roadmap will have to leave a random list out of the page cache.
- Tests: the order, the paging and the links with a number, numbers that are not numbers, and the other orders unchanged (`tests/unit/archive-builder.php`); the choice on the cards and the page (`tests/http/layouts_test.py`).

## 0.1.84 — 2026-10-06 — A dark menu bar has no line around it
- **With a dark or colour menu bar (Header > stacked layout > bar colour), the light line above and under the bar is gone.** It was the header's own line and the divider between the row of the logo and the bar, both drawn in the page's light border colour, so a thin light edge showed around the dark bar. The header now carries a `bar-dark` class in that case and drops both lines. A floating header keeps its outline, which is the edge of its card, and a light bar keeps its lines.
- Tests: the class for a dark, a colour and a default bar and for another layout, and the two rules in the style sheet (`tests/http/header_footer_test.py`). Looked at in Chromium with a dark bar.

## 0.1.83 — 2026-10-06 — A transparent header reads over any picture
- **A dropdown of the menu has a panel of its own while the header is transparent over a picture:** dark and nearly solid (with a soft blur), so its links read on a light or busy picture. The header itself still has no background, and once the page scrolls and the header turns solid the dropdown is the same as before.
- **The top of the picture is a little darker under the transparent header** (a shade that fades out below the header) on a Hero block that covers, a cover title area, and the first slider, so the header's light text reads on any picture. The rest of the picture is as it was.
- Tests: the dropdown panel and the three shades are in the style sheet (`tests/http/header_footer_test.py`). Looked at in Chromium over a hero with a picture: the open dropdown and the shade at the top.

## 0.1.82 — 2026-10-06 — The search page has a title area too
- **The search page can have a title area like a list or a page:** a new *Search* card under *Other pages* in Theme > Archive Layouts, with the five layouts, a picture from the Library, parallax, and a title and subtitle of its own (a version for each language when the site has several, with the language chips of Footer and Header). Without any of it the page is the plain band with the theme's words ("Search" and its line from Admin > Translations), as before.
- **The search box stays inside the title area in every layout** (the component takes a `hero_extra` for it), and the results below are unchanged. A header set to sit over the title area sits over the picture, as on the other pages.
- Stored in the theme settings as `search_page`, only what differs from the defaults (`SearchPage`); an unsafe picture address or an unknown layout is not kept.
- Tests: the card, saving and the defaults, the page in each layout with its search box, the title for a language and the site's own for another, and the stored values (`tests/http/layouts_test.py`). Looked at in Chromium: a cover search page with its title and box, and the card.

## 0.1.81 — 2026-10-06 — A title area for every archive
- **Each archive layout card has a title area, as a single layout has:** the five layouts (default, centered, split, cover, minimal), a picture chosen from the Library, and parallax. It is on the card of every content type that has a list and of every taxonomy (the pages of a category or a tag): *Title area*, *Picture* and *Parallax* in Theme > Archive Layouts, stored with the rest of the archive's settings (`title_layout`, `title_image`, `title_parallax`; only what differs from the defaults is written).
- Like an entry's page: a cover needs its picture (without one the area is the default one), the picture is the background in the default and cover layouts, and a header set to sit over the title area sits over the picture, in light colours; centered and split show the picture as a picture, and parallax applies to default and cover.
- `components/title-area.twig` is the new home of the five title layouts: `page-header.twig` (entries) and `archive.twig` (lists) both draw through it, so a site that styles or replaces one changes both; a site's own `page-header.twig` keeps working as it was.
- Tests: the card, saving (only what differs, an unsafe address or an unknown layout are not kept), and the list page in each layout, with and without a picture, also for a tag (`tests/http/layouts_test.py`); the entry pages are unchanged (`hero_layouts`). Looked at in Chromium: a cover archive with a picture over its heading, and the new rows on the cards.

## 0.1.80 — 2026-10-06 — Parallax for the title area
- **The picture of the title area can move slower than the page (parallax).** For a content type: Theme > Single Layouts, *Effect > Parallax* on its card (off by default). For one entry: *Parallax picture* in the Title area card of its editor (*Follow settings*, *On* or *Off*; `hero_parallax` in the front matter; a form has it too). It applies to the **Default** and **Cover** title areas, the two that use the main picture as the background; Centered and Split show it as a picture and Minimal has none.
- **How it behaves:** while the area is on screen the picture follows the page at about a third of its speed, within room made for it (the picture is 15% taller above and below, so no edge shows and nothing is scaled or blurred). It does nothing when scripts do not run or the visitor asks for less motion (it starts and stops with that setting), and the picture is not moved while the area is out of view.
- Tests: the setting for a type and for an entry, which layouts have it, a page with no picture, the editor and the front matter (`tests/http/hero_layouts_test.py`). Looked at in Chromium: a Cover and a Default title area, the picture moved as the page scrolled and stopped at its room.

## 0.1.79 — 2026-10-06 — Updates: release notes in Markdown, and a button that stands out
- **The release notes and the safe update guide of Admin > Updates are shown as Markdown.** The marks typed in the changelog (`code`, **bold**, *italic*, [links](https://…)) were shown as they are; they are now formatted (`Format::inlineMarkdown`: everything else is escaped, so no HTML gets in, and a link out opens in a new tab, as in the footer's credits line).
- **Create verified backup is yellow**, the step to take before installing an update (amber, dark text, readable in light and dark mode, with a focus ring).
- Tests: the Markdown in notes (`tests/unit/branding.php`) and the screen (`tests/http/updates_screen_test.py`: marks gone, code and bold shown, nothing injected, the button class). Looked at in Chromium in dark and light mode.

## 0.1.78 — 2026-10-06 — A language taken out of Settings stays out
- **Taking `en` out of Settings > General > Available languages and saving now keeps it out.** The settings were read over the built-in defaults place by place, so the stored list `[el]` was laid over the default `[el, en]` and `en` came back every time. A list is now the stored list as it is (groups still merge by name, and an empty stored list still leaves the default). The same fix covers every other list in the settings.
- Content already written in the language is kept; its pages are simply not offered or served until the language is added again.
- Tests: the merge (`tests/unit/site-settings.php`) and the flow of saving only `el` and adding `en` back, which showed the bug before the fix (`tests/http/translations_test.py`).

## 0.1.77 — 2026-10-06 — Admin: no flash of light before dark
- **A page of the admin no longer shows light for an instant before it turns dark.** The colour mode was applied by `admin.js`, which loads at the end of the page, so every page the browser drew first in light. A small script in the head of every admin document (the pages, the sign in page and the first-run page) now applies it before the first paint, reading what the switch stores. Same key and default as `admin.js` (a test keeps them together).
- **Dark mode of the admin, checked page by page** (about thirty screens, with a sweep for light surfaces and low-contrast text): everything holds up but the breadcrumb link above an entry (a dark blue on the dark page) and the round icon of an empty Media library, both fixed. The white buttons in the action bar and the white knob of a switch are by design.
- **The front of the site** was checked the same way: no flash was found. A site on *system* mode is drawn by the style sheet alone, and a remembered *dark* or *light* is applied by the script in the head before the style sheet. The hard-coded whites in the blocks' styles are text over pictures and video.
- **Found by the accessibility test along the way:** the boxes for the other languages of a translatable text (0.1.75) had no name for a screen reader; each now says what it is ("Summary (EN)").
- Tests: the colour mode is set in the head before the style sheets on an admin page and on the sign in page; the key is the one `admin.js` uses (`tests/http/admin_a11y_test.py`).

## 0.1.76 — 2026-10-06 — Footer Blocks: a set for each language
- **Each language can have its own footer blocks.** With more than one language the editor of Theme > Footer Blocks has a chip for each (the site's own first, a dot on the ones that have blocks) and shows one set at a time; one save keeps them all. A language with no set of its own shows the site's own blocks, so logos that are the same everywhere are made once. Where it has no set the editor says so and offers *Start from a copy of the site's own blocks*, to translate from.
- **Stored** as before when there is one set (a plain list, so nothing had to be moved), or a map: `default` for the site's own language and a language code for each other, the way a translatable text is kept (`FooterBlocks`). A site that goes down to one language and back keeps the sets of the others. The checks of the blocks, and of raw HTML for someone who may not add it, apply to every set.
- Tests: `tests/unit/footer-blocks.php` (the shape and which blocks a language shows) and the HTTP test (a set for each language, a language with none, only another language, a plain list over sets, all emptied). Looked at in Chromium: switched to a language with no blocks (the note and the copy button), copied, and both sets were kept in what is saved.

## 0.1.75 — 2026-10-06 — Footer and header texts in every language
- **The texts of Theme > Footer and Header have a version for each language of the site**: the footer's summary, copyright line, credits line, address and opening hours, and the header's button text, top bar message and the labels of the bottom bar links. Before, one text was shown on every language. When the site has more than one language, the cards that hold such texts get language chips (the site's own language first); one choice covers the whole page. An empty translation shows the site's own text (the box says so with its placeholder, and the chip carries a dot while a translation is missing). A site with one language sees no change.
- **How it is stored:** a plain text as before (the site's own language, so nothing had to be moved), or a map: `default` for the site's own language and a language code for each translation. A field of a theme (or a block, or a content type) can be marked `translatable: true` (text and textarea only); in a template `value|localized` gives the text for the page's language, else the default, else the first there is (`Format::localized`). A plain text saved over a map changes only the default text and keeps the translations.
- **Translations screen:** eleven footer strings that nothing used any more (`footer.services`, `footer.service_*`, `footer.company_about|careers|press`, `footer.support_faq`, `footer.legal_privacy|terms|cookies`, left from an older footer) are removed from the theme's language files. A site that had edited them sees them as its own strings.
- Tests: the schema and `Format::localized` (`tests/unit/branding.php`), the Footer tab's inputs, saving, each language's page, the fallback, a plain text over a map, and the header's button and top bar (`tests/http/header_footer_test.py`). Looked at in Chromium: typed a summary in the site's own language, switched to English (dot on the chip, the empty box shows the site's text as its placeholder).

## 0.1.74 — 2026-10-06 — Footer Blocks: blocks above the footer, on every page
- **New tab *Footer Blocks* in Theme (after Footer).** The block editor of an entry, for blocks that show **above the footer on every page and in every language**: a row of logos, a call to action, a form. Logos are the first use. Ready-made sections work; whole-page layouts are left out, and the texts of the editor speak of the footer, not of a page.
- **They are drawn on every kind of page** (a page, a list, search, the 404 page), with the styles and scripts they need in the head, and nothing is added to a page when the list is empty. A block can be hidden without removing it.
- **The footer's own call to action band is gone** (the four *Call to action* fields of Theme > Footer): the CTA block does the same, in any place and with more choices. A site that had one filled in loses the band; its old values stay in the settings, unused. To bring it back, add a CTA block in Footer Blocks.
- Stored in the theme settings (`footer_blocks`), checked on save like an entry's blocks. Someone without the *Raw HTML in content* permission sees HTML they type as text; HTML already there stays. A save from a page where the editor did not load keeps the blocks.
- Tests: the footer test no longer expects the band; `tests/http/footer_blocks_test.py` (the tab, saving, the blocks on a page, a list, another language and a missing page, the style sheet in the head, hidden blocks, an empty list). Looked at in Chromium: added a Logos block in the editor, saved, and saw it above the footer of the 404 page.

## 0.1.74 — 2026-10-06 — Backups: nothing is kept on the server when remote storage is on
- **With remote storage enabled, a scheduled or manual backup (full or database-only) is deleted from the server as soon as it is safely uploaded.** New choice in Settings > Backups, *Also keep a copy on this server* (off by default), for those who want both. Existing sites with remote storage enabled therefore stop keeping local copies from now on (the ones already there are pruned by *Keep local* as before).
- **Nothing is lost on the way:** a failed upload keeps the archive on the server (the run is a warning, as before), and the pre-update and pre-restore safety snapshots always stay (an update is undone, and a restore started, from them). The message of the run says when the archive was not kept here.
- The Backups screen lists the archives on the server, so a backup kept only remotely is not listed and cannot be restored from the admin (download it from the provider into `storage/backups/` first). The dashboard and the system check use the run history too, so they no longer say "no backup yet" when the backups are all remote. The run history now records the size of the backup that was made, not of the file that is left.
- Tests: removal after upload, kept on failure / pre-update / pre-restore / keep_local, the run size, the latest known remote-only backup (`tests/unit/backup-manager.php`), the new field (`tests/unit/site-settings.php`).

## 0.1.73 — 2026-10-06 — Footer: a credits line, and {copyright} for the © sign
- **New *Credits line* in Theme > Footer**, shown under the copyright row in every footer layout (for example "Designed by Unicorg"). A link is written `[text](https://address)`; web links open in a new tab, a site path (`/about`) and `mailto:` work too, and anything else is shown as plain text (everything typed there is escaped, so no HTML gets in). Empty shows nothing.
- **`{copyright}` is the © sign**, next to `{year}` and `{site}`, in both the copyright line and the credits line.
- Tests: `Format::inlineLinks` (`tests/unit/branding.php`), the credits line and the token in the footer (`tests/http/header_footer_test.py`).

## 0.1.72 — 2026-10-06 — Logos: the height is a choice, and the usual one is bigger
- **New choice in the Logos block, *Height of the logos*:** small (2.5 rem, what it was), **medium (4 rem, the new usual height)**, large (5.5 rem) or extra large (7.5 rem). The names shown as text, for a logo with no image, grow with it. Existing blocks have no choice stored, so they take medium: they are bigger than before (the old height was too small for most logos); pick *Small* to keep the old look.
- **The taller they are, the fewer fit in a row**, because a logo is about as wide as three times its height: up to 7, 5, 4 or 3 in a row (more are in rows of the same length, as before), so a bigger height is really that height and the logos still fill the width of the content. On a tablet a row holds fewer (3, or 4 when small, 2 when large), and on a phone the heights are smaller (2, 2.75, 3.75 and 5 rem) and large and extra large logos are one to a row.
- Tests: the field and its fallback (`tests/unit/blocks.php`), the size and the number of columns for each size (`tests/http/blocks_pack_test.py`). Looked at in Chromium at desktop, tablet and phone width: the logos have the height chosen (except extra large on a tablet, where the width of the row limits it a little) and every row spans the width of the content.

## 0.1.71 — 2026-10-05 — A backup is no longer "not verified" because of a stray file
- **A full backup now verifies when the project holds a file named `faroscms-backup.json`** (it appears when a backup is unzipped inside the project). The archive writes its own checksum manifest under that name, over the site's file, so the check found a size mismatch every time ("Size mismatch: faroscms-backup.json") and the pre-update backup could never be marked verified. The site's file is now left out of the archive. Test in `tests/unit/backup-manager.php`. If your site has such a file in its root, it can be deleted.

## 0.1.70 — 2026-10-05 — A failed backup check says what is wrong
- **The message after "Verify checksums" and "Create verified backup" names the problems.** It said only "Verification failed: 1 problem(s) found."; the file and the kind of problem (size or checksum mismatch, missing or unexpected file) were only in the activity log. The first three are now part of the message.

## 0.1.69 — 2026-10-05 — Logos: always the full width of the content, and the colour is a choice
- **The Logos block fills the width of the content however many logos it has.** Up to six are one row, each in an equal column across the whole width; more are in rows of the same length (7 in 4 and 3, 12 in 6 and 6, 18 in 6, 6 and 6), and a last row with fewer logos spreads over the width too. Before, they were centered in a loose group that was as wide as the logos happened to be. On a tablet a row is at most four, on a phone two. The framed grid does the same, so it has no empty cells.
- **New choice, *Colour of the logos*:** *Black and white, in colour when pointed at* (what the block did, and the default, so existing blocks do not change), *Always black and white*, or *Their own colours* (also for the names shown as text when a logo has no image).
- Tests: the field and its fallback in `tests/unit/blocks.php`; the columns for 1 to 18 logos and the three colour choices in `tests/http/blocks_pack_test.py`. Also looked at in Chromium at desktop, tablet and phone width with 1, 2, 3, 5, 7 and 18 logos in both layouts: every row of logos spans the full width of the content.

## 0.1.68 — 2026-10-05 — The visual editor: a picture can be removed or changed where it is
- **Click a picture in the visual editor** and it is outlined, with a small bar over it: *Edit* (the address and the description, with *Library…*, and *Remove picture* in the same form) and *Remove picture*. Delete and Backspace remove a picked picture too; Escape, or a click anywhere else, lets it go. Until now a picture could only be taken away by going back to Markdown.
- A paragraph that held only the picture goes with it, a link that held only the picture goes with it, and the words round a picture in a line stay. A picked picture (or HTML box) no longer makes its block be written again when something else is edited: the mark of what is picked is left out of the comparison with how the block was drawn.
- Tests: `tests/js/editor-tools.test.js` covers picking, the bar, Remove, Edit and Apply, Delete, Backspace and Escape, the picture in a line and in a link, and that a picked picture is written as it was.
- The save test's pattern for the random translation id allows the quotes YAML puts round one that looks like a number (about one id in a thousand), which had failed once in CI.

## 0.1.67 — 2026-10-05 — The visual editor: text alignment, and the picture library works
- **Text alignment** in the visual editor of the main content: four buttons (left, center, right, justify) for the paragraphs and headings the selection touches. It is written in the Markdown as a line before the block, `{align=center}`, so the stored text stays plain Markdown, and drawn on the site with the `align` attribute, which the theme styles. `align` is the one new attribute the Markdown accepts (besides `target` on a link). It is not offered for list items, table cells or code, and says so.
- **The picture button's *Library…* did nothing**: the small form closed itself the moment the library opened (a click in the library counted as a click outside the form), so the picture chosen had nowhere to go. A click in a dialog that the form opened no longer closes it. (Typing an address and pressing *Insert* worked all along, which is why Markdown mode and a typed address seemed fine.)
- A line that is only `{…}` in the text is now escaped when the visual editor writes it, and so are `{key=value}`, `{.class}` and `{#id}` inside a line: the Markdown would read them as attributes of what is next to them and drop them. Text that happens to contain them is now kept as it was typed.
- The visual editor's source for a block now includes the line of attributes before it, so a block that is not touched is still written back byte for byte.
- Tests: the serializer test has samples and browser-made cases for alignment and braces (`tests/js/serializer*.js`); a second JavaScript test (`tests/js/editor-tools.test.js`) runs the editor's whole script in jsdom and covers the picture dialog with the library (the bug above) and the alignment buttons; the visual-Markdown unit test and the visual-editor HTTP test cover how it is drawn and on the site.

## 0.1.66 — 2026-10-05 — Clean addresses: posts are at `/my-post`, not `/posts/my-post`
- **Pages and posts have their address at the root of the site**: `/about` and `/my-post` (and `/en/my-post` in another language). Every other type keeps its name in front, as before: `/projects/my-project`, `/points/spring`. The list of posts is still at `/posts`. The rule is one list (`ContentPaths::ROOT_TYPES`), so it can be widened in one place.
- **Old addresses keep working**: `/posts/my-post` (and `/en/posts/my-post`) lead to `/my-post` with a permanent redirect, so links already shared, in search results or in the menus do not break. A search engine is told the new address is the one (the canonical address, the sitemap, the language links, the structured data).
- **A page and a post cannot share an address.** A new post or page that would take the address of the other gets `-2`, as two pages always have; and a post cannot take a word the site already uses (`search`, a language, the name of a type: it becomes `search-page`), as a page could not. A new taxonomy cannot take the address of a post either. Where a page and a post of the same address already exist, the page is shown at the address, and the post stays readable at `/posts/<address>` (it is not redirected, so it is not hidden).
- **The links the theme draws** (cards, the latest block, the portfolio block, the search, the places near one) take the address from one template function, `item_path()`; so does the address a menu picker offers, the one a menu link follows when an address changes, and the one a map block gives. A custom theme that built `type/slug` by hand keeps working through the redirect, and can use `item_path(item, prefix)`.
- **Importing from WordPress**: a post keeps the address it had when it was `/my-post/`, so it needs no redirect; a post and a page of the same address on the old site get different ones here (the page keeps it, the post takes `-2`).
- Tests: `tests/unit/content-paths.php` (where each type lives and how an address is read back), `tests/http/clean_addresses_test.py` (the post at the root, the old address, the list, the search, the sitemap, the canonical address, a page and a post with one address, new addresses that cannot clash), and the checks that had `/posts/…` in them now have the clean address.
- **To think about on a site that already has posts**: a menu item or a redirect that was stored as `posts/my-post` still works through the redirect, in one step more; change it to `my-post` when convenient. A post that has the same address as a page, or whose address is a word the site uses, is found by the new checks only when it is saved again.

## 0.1.65 — 2026-10-05 — `LoginController`: signing in, out and the first administrator, out of `App.php`
- **No change for the people who use the site.** `src/App.php` goes from 3,683 to about 3,510 lines; the whole suite passes.
- **`LoginController`** answers the addresses of the admin that need no sign-in: the login screen and a sign-in with a password (the block after too many failures, the warning for the password that ships), signing in with Google, signing out, and the first visit to a site with no account. It builds `SignIn`, `GoogleSignIn` and `FirstAdmin` itself (three factories and properties fewer in `App`), and draws, redirects and sets the status of the answer only through closures. `handleAdmin()` asks it first and carries on when the address is not one of its own.
- New unit test `tests/unit/login-controller.php` (26 checks) with what the site is asked to do recorded instead of done: every step at which a sign-in with Google can stop, signing out only by the form, the shipped password's notification, the block with its 429, and the first administrator. Until now these paths were tested only through a running server, and the Google callback as a whole (state, user lookup, linking) not at all.

## 0.1.64 — 2026-10-05 — `BlockRuntime`: what the blocks need from the site, out of `App.php`
- **No change for the people who use the site.** `src/App.php` goes from 3,812 to about 3,680 lines; the whole suite passes.
- **`BlockRuntime`** holds the block registry (and the choices it offers for types of content, types with a place and forms), the renderer of a page's blocks (the entries, forms, YouTube playlists and maps they show), the maps of content (`GeoView`) and the YouTube services, each built the first time it is asked for. The settings, the language and who is signed in are still read when they are used. `App` keeps one small factory for it and the output of a kept picture (`_yt/…jpg`), whose check (the address's signature) is now a method that returns the file, and is tested.
- The list of the types that can have a place was written twice (once for the maps, once for a page's own map); it is one rule now.
- New unit test `tests/unit/block-runtime.php`. The blocks, Map and Playlist HTTP tests cover the rendering as before.

## 0.1.63 — 2026-10-05 — `App.php` is smaller: dead code out, the template functions of the page and the maps in their own classes
- **No change for the people who use the site.** `src/App.php` goes from 3,942 to about 3,800 lines, and the whole suite passes before and after each step.
- **Dead code removed**: twelve private methods that nothing called (`neutralizeRawHtml`, `storedHtmlFragments`, `eachMarkdownField`, `getSystemMeta`, `buildContentPath`, `buildArchivePath`, `normalizeMetaList`, `parseCommaList`, `titleFromSlug`, `buildFilename`, `splitFrontMatter`, `transliterateGreek`), left behind by earlier extractions, four unused imports, and three methods that only forwarded to `Slug`, `Format` and `Theme` (called directly now).
- **`PageTwigFunctions`** (analytics, SEO and branding template functions: `analytics_head`, `analytics_body`, `seo_*`, `branding_*`) and **`GeoTwigFunctions`** (the maps: `geo_*`, `route_facts`, `elevation_profile`) moved out of `App::initTwig()`. The same thirty functions are registered (checked by name against the old code). They still read the site's settings, the language and the signed-in person when a function runs, as before, and a page with no map still builds nothing of the maps. New unit test `tests/unit/twig-site-functions.php`.

## 0.1.62 — 2026-10-05 — The suite is green again, and the visual editor's serializer is tested
- **Reading CI for 0.1.41 to 0.1.61** (the debt named in the roadmap). Of the 20 CI runs (0.1.56 was pushed with 0.1.57), 10 ran red: 0.1.46 to 0.1.49 (`sidebar_brand`, on all three PHP versions, mended in 0.1.50), 0.1.54 (`hero_layouts`, mended in 0.1.55), and 0.1.57 to 0.1.61 (`youtube-playlist`, on PHP 8.1 only, still red on `main`), with one more red job on PHP 8.5 in 0.1.58 (`system-status`, not seen again). This version mends the two that were still open or likely to come back, and the whole suite passes here (PHP 8.3).
- **`youtube-playlist`**: the test that a picture kept for 30 days is fetched again aged the file with `touch()` and then asked, in the same process, for its age; on some PHP versions `touch()` does not clear PHP's file status cache, so the old age was read back. The test clears the cache after `touch()`. The code was right (each request is a new process).
- **`system-status`**: a check compared the minute of a file's time with the minute of "now minus 50 seconds" worked out again later, so it failed when a minute passed between the two. The time is worked out once. (This is the likely cause of the single red PHP 8.5 job in 0.1.58; the log kept only the end of the run, so it was not seen.)
- **`translations`** (found when run here as root, not seen in CI): "a folder that cannot be written is reported" used a path that is only missing, which root can create. It now uses a path below a file, which nobody can.
- **An automatic test for the visual editor's serializer** (`tests/js/serializer.test.js`, run by `tests/run.sh` and by CI): the part of `admin-editor.js` that writes the page back as Markdown, tested as it is shipped (the real code is cut out of the file and run in jsdom, so the editor itself is not changed for the test), over 63 texts: headings, escapes, shortcodes, links (also `{target=_blank}`), images, nested and loose lists, quotes, code, tables with alignment, raw HTML, definitions, Greek and other scripts. The server's own Markdown code draws each text (`tests/js/render-markdown.php`, the application's Markdown environment), and four things are proved: opened and left, a text is written back byte for byte; every block written again reads back as the same page; written twice it does not change; one block edited, only that block changes. Another 56 cases cover the HTML a browser leaves while typing, and 9 the edits. A change to the serializer that damages any of this now fails the suite; four deliberate breakages of the serializer (bold, an underscore, a code fence, a table rule) were each caught. `tests/run.sh js` runs it alone; Node 20 or later is needed, and the first run installs jsdom from `tests/js/package-lock.json` (nothing of it is part of the release package).
- **A fix the new test found**: a definition of a link written over two lines (`[a]:` and the address on the next line, which is valid Markdown) was not recognised as a definition, so the editor wrote the whole text again and the definition was lost: the link `[a]` became plain text. It is recognised, kept whole at the end of the text like the other definitions, and the text is no longer written again. Test in `tests/unit/visual-markdown.php`.

## 0.1.61 — 2026-10-04 — The roadmap, in order
- **`ROADMAP.md` is rewritten as Now, Next and Later**: a short picture of where the project is, the debt to clear first (the whole suite and CI for the last releases, a test for the visual editor's serializer, what was built but not yet seen), the order of the work worth doing next (form translation, a second phase for places and routes, the runtime cache, search, menu ordering), what is wanted but not urgent, and what is not planned. The history is in this file and in `docs/`, not in the roadmap.

## 0.1.60 — 2026-10-04 — A calmer dashboard, and the pre-update backup in green
- **The *+ New Page / Post / Project* buttons are gone from the top of the dashboard**: the sidebar already lists every content type, and a button for the first three was an arbitrary choice. The greeting stays.
- **"Verified pre-update backup created" is green.** On the Updates screen the message after a successful backup before an update was drawn as an error (red) whatever happened; it is a success when the backup was made and verified, and an error only when it was not.

## 0.1.59 — 2026-10-04 — Points of interest, routes and businesses, with maps
- **Three new ready-made content types** (switch them on in Admin > Content types): **Points of interest**, **Routes** and **Businesses**, each with the fields such a site needs and each with its own page. See `docs/places-and-routes.md`.
- **Routes from a GPX, KML or GeoJSON file.** Upload the file in Media (a new group of allowed files, *Route files*; one that cannot be read as a route, or has a DOCTYPE or markup a browser could run, is refused) and choose it in the route. The page works out the length, the climb and descent, the highest point and a profile of the height, draws the line, its ends and the places the file marks, and offers the file as a download. What the editor types (length, climb, descent) wins over the file. A file is read once and kept in `storage/cache/geo`.
- **Interactive maps** with Leaflet and marker grouping, shipped inside the theme (nothing is fetched from a third party except the map tiles). By default a map loads when the visitor asks, so no request is made until then; *Settings > APIs > Maps* chooses that, the tile server (OpenStreetMap, or a provider's or one's own) and the credit.
- **A new archive layout, Map**, for every type and every category or tag: all the entries that have a place on one map with a list beside it (a route as a line), a bar to filter by kind, category and a search. Theme > Archive Layouts has its picture and its height and list choices.
- **The Map block can show content**: one place typed in (as before), or the entries of a type, or everything with a place, with a category, a limit, filters, a list and grouping. Block fields can now say `when: {source: '!manual'}` (anything but), and a block's layouts can say which fit which content (`variant_when`): *Details beside the map* is for one place only.
- **A layout with the list over the map**: the map as wide as the screen, the list and its filters floating on one side, the map centred on the part that is left free, the zoom buttons and credit on the other side. In the Map block (*Full width, list over the map*) and in an archive (*List > Over the map*).
- **A page for each**: a title band with the picture, the area and the categories, the facts (a route: length, duration, climb, descent, highest point, difficulty, type), a map (a route: large, with the whole line and the profile of the height; a point or business: in the sidebar with directions), the information card with an icon on each line, and the routes, points and businesses **near** it, worked out from positions, nearest first. Theme > Single Layouts has a card for each. Search engines get `TouristAttraction` and `LocalBusiness` data with coordinates.
- **Two new field kinds**: `location` (a position, checked as typed, stored as `35.2012, 26.2744`, with a Map button to click the place on) and, for content types too, `file` (with a Library that can offer only route files).
- `businesses` is now read as the type of the page `single-business.twig` (and `stories` as `story`). Admin media picker: kinds *all* and *route files*.
- Tests: unit tests of positions, distances, line simplification, the three file formats, the facts of a route, what is kept, what is near what and the tiles (`tests/unit/geo.php`), and an HTTP test of uploads, the three pages, the map archive, the block, the maps settings, the editor and the layout card (`tests/http/geo_test.py`). The full suite and CI were not run.

## 0.1.58 — 2026-10-04 — Eight new blocks, switch pricing, and thirteen page layouts
- **Eight new blocks.** *Image* (one picture with a caption, a link that can open in a new tab, and a shape: original, 16:9, 4:3, square, 4:5, 21:9; page width, text width or edge to edge). *Divider* (space, a rule, or a rule with a label). *Quote* (one large quotation, centered, with a bar, or beside a photo). *Downloads* (documents as a list or cards, with the kind of file and its size read from the file). *Checklist* (points with a tick or an icon, and points marked as not included). *Portfolio* (a grid of work with category filter buttons, typed in or taken from a content type). *Table* (a data table typed one row to a line or pasted from a spreadsheet). *Marquee* (a scrolling band of big words or logos, with a pause button, still for visitors who ask for less motion).
- **Pricing has a monthly / yearly switch.** Each plan can have a yearly price; the visitor chooses, and without JavaScript both prices show. Existing pricing blocks are unchanged.
- **Text has a layout with a contents list** made from its `##` headings: for terms, privacy pages and long guides.
- **Thirteen page layouts** in *Add block > Page layouts* (Greek and English): lead generation landing, pricing page, work index, case study, careers, blog home (magazine), FAQ and help center, resources and downloads, event or webinar, services overview, legal page, coming soon, link in bio. Four use the Landing template.
- **A new field type for blocks, `file`**: the address of a file with a *Library* button that lists every kind of file in the media library (the picker now offers images, videos or all files). A row in a list is named by its file when it has no title.
- **The block editor shows a field that depends on the layout correctly from the start** (a field with `when: {variant: …}` used to wait until the layout had been chosen once).
- Tests: the unit test of the blocks (the new blocks and their layouts, the reading of a table, every page layout: both languages, every value kept) and an HTTP test of every new block, the switch, the contents list and the thirteen layouts (`tests/http/blocks_pack_test.py`). The full suite and CI were not run; the blocks, blocks_pack and unit blocks tests were.

## 0.1.57 — 2026-10-04 — A block for YouTube playlists
- **A new block, *YouTube playlist*** (Media group): give it the address of a playlist and the site draws its videos itself. Four layouts: a grid of 2 to 4 columns, a list with descriptions, a player with the list beside it (choosing a video in the list plays it in the player), and a scrolling strip. The editor sets how many videos (up to 50), the order (as in the playlist, newest, oldest, most viewed), the picture shape, how a video plays (a large viewer, in place, or on YouTube), whether to show descriptions, lengths, views, dates and numbers, a link to the playlist, and whether the heading is the playlist's own title
- **No key needed, a key makes it better.** Without one, a playlist shows its 15 newest videos from YouTube's public feed. With a YouTube Data API key it shows up to 50, with their lengths, and leaves out private and deleted videos. A key that does not work (wrong, over its quota) falls back to the feed, and a person who is signed in is told why
- **Settings > APIs** is no longer empty: the YouTube key (kept like the other secrets: never sent back to the browser, a blank box keeps it, one tick removes it), how long a playlist is kept (1, 6, 24 or 72 hours), *Save and test the key*, and steps to get a key
- **Gentle on the page and on visitors' privacy.** A playlist is fetched once and kept; a page never waits for YouTube, shows the last copy when YouTube cannot be asked, and waits five minutes before trying again. By default nothing is asked of YouTube until a visitor plays a video: the pictures are fetched by the server, kept in `storage/cache/youtube/` for 30 days and served from `/_yt/…` with a signature (so the route cannot fetch other pictures), and the player is `youtube-nocookie.com`, created on play. *Pictures: From YouTube* is there for sites that prefer it
- Tests: a unit test of reading addresses, the feed, the API, the fallback, keeping and the pictures (`tests/unit/youtube-playlist.php`) and an HTTP test of the block's layouts and options, the pictures route, what a visitor and a signed-in person see, and the key in Settings (`tests/http/youtube_playlist_test.py`); neither reaches the internet. Documented in `docs/youtube-playlist.md`. The full suite and CI were not run

## 0.1.56 — 2026-10-04 — Links that open in a new tab
- **The link box of the content editor has *Open in a new tab*.** It is ticked when you edit a link that already opens that way, and in Markdown mode the button asks the same. The Markdown stays Markdown: the link is written `[text](address){target=_blank}`, and the site draws `target="_blank"` with `rel="noopener noreferrer"` (also in the Markdown fields of blocks). Only `target` is accepted as an attribute that way, so no classes, ids or event handlers can be added to content. Braces that are not an attribute (`{name}`) stay as text; a line that is only `{.class}` or `{key=value}` is read as an attribute and is not shown
- Tests: the drawing of such a link in the unit test of the visual Markdown, and the page, the other attributes and the braces in the editor HTTP test. The full suite and CI were not run

## 0.1.55 — 2026-10-04 — Block settings: compact, with Content and Design apart
- **A block is one line that opens.** The line has its small wireframe, number and name, the layout it uses, a *Hidden* mark, and the start of its text; on the right a new eye button hides or shows the block at once, then move up and down, add below, duplicate and remove. Cards are tighter and smaller everywhere
- **Content and Design are apart.** An open block shows its *Content* first, in compact fields two to a row. Its *Design* tab holds what every block shares: the layout (as buttons that show the choices), the background (as four colour swatches), spacing, the anchor and hiding the block. Choices of a few short words (columns, alignment, spacing) are a row of buttons instead of a menu
- **Lists inside a block are one line per item** (people, plans, steps, questions): the line shows its picture, number, title and the start of its text, opens to its fields, and has its own move and remove buttons; *Expand all* and *Collapse all* are at the head of the list, and a new item opens ready to fill in. An image field has a thumbnail, its address, *Library* and a clear button
- **The block picker is filtered by kind**: *All, Openers, Content, Media, Showcase, Convert* beside the search, with smaller cards and the layout and ready-made sections the same size. A block (or a theme's own) names its kind with `category:` in its `block.yaml`
- Nothing about what is saved changed: the same values go to the same fields. Tests: the unit test of the blocks checks the kinds, the blocks test checks what the editor is given and what the script draws, and the hero layouts test now looks at the custom fields tab itself (it had looked at the end of the page by accident). The full suite and CI were not run

## 0.1.54 — 2026-10-04 — The content editor: visual over Markdown
- **The main content can be written visually, and is still saved as Markdown.** *Visual* (the default) shows the text as it will look on the site, with a toolbar: a style menu (paragraph, headings 2 to 4, code block), bold, italic, strikethrough, code, link, lists, quote, image (library or address, with a description), table (with *+ Row* and *+ Column*), divider, undo and redo. Typing `## `, `- `, `1. ` or `> ` at the start of a line makes a heading, list or quote; pasting from Word, Google Docs or a web page keeps bold, italic, headings, lists and links and drops the rest; pasting Markdown draws it. *Markdown* is the plain text with its buttons; the choice is remembered. If the visual editor cannot start, the Markdown is shown and nothing is lost
- **The file does not change under your hands.** The server draws the Markdown block by block with the lines each block came from (`POST /admin/markdown-visual`, `VisualMarkdown`); nothing is written until you type, and a block you did not touch is written back exactly as it was, so only what you changed is rewritten and the History shows that. Raw HTML is shown as an **HTML** box that is never run in the admin and is kept character for character, so embeds survive and the raw-HTML guard for editors still recognises them; underline and embeds are offered only to people who may write HTML
- **Strikethrough works on the site**: `~~text~~` is now drawn as struck text (the Strike button always wrote it)
- **The entry screen is rebuilt in the style of the other settings screens.** The first tab is *Content*: a large title with the web address under it, the main content in a wide editor, and the excerpt, with a side card to publish (status, language, template, date, author, visibility) and the title area. The title shows a pill for draft or published beside the language. Media has a small preview next to the address of the image and its buttons; Taxonomies are choices you tick as chips; Custom Fields, Translations and History are compact rows; SEO shows how the entry will look in a search result as you type, and the sharing fields follow it
- Tests: a unit test of how the Markdown is drawn (`tests/unit/visual-markdown.php`), an HTTP test of the screen, the endpoint, who may use it and what is saved (`tests/http/editor_visual_test.py`). The part of the editor that turns the page back into Markdown runs in the browser; it was checked by hand against 28 pieces of Markdown (headings, nested and loose lists, quotes, code, tables with alignment, escapes, shortcodes, raw HTML, links, images, definitions, Greek text) by writing each back and comparing what the server draws, and has no automatic test yet. The full suite and CI were not run

## 0.1.53 — 2026-10-04 — Dashboard: what needs attention, and the last 90 days
- **A part that says what needs attention**, most serious first, each line with where to deal with it: a new version, storage nearly full, a system check that is not fine, no backup yet or one that is old or overdue, mail that could not be sent this week, a site that asks search engines to stay away, pages with no search description or the same title, links in content that still use an old address, addresses that were asked for and not found, drafts left alone for over 30 days, entries missing a language, no way of counting visits (or tracking code that is chosen but empty), and a site address that is not set. A site with nothing to say shows one calm line. Only six lines show; the rest open under *Show N more*. Each person sees only what they may deal with: an editor is told about drafts and languages, not about backups, mail or the system
- **When the site's own analytics are on, a widget as wide as the page shows the last 90 days**: visitors, page views, pages per visit, bounce rate and visit time with their change against the 90 days before, the chart, the pages most seen and where the visitors come from, how many are on the site now, and a link to the reports. With nothing counted yet it says how to see the first visit. It is the same chart as the reports (shared parts in `partials/analytics-parts.twig`)
- **A tidier top**: a greeting with a shortcut for each of the first types (*+ New Page*, *+ New Post*…), and the figures as small tiles that open the screen they are about (content, form submissions of the last 7 days, storage with its bar, backups, system status)
- **Drafts to finish**: the newest drafts, how long each has been left (old ones are marked), with the number in all. *Recent content* has a row of the types with their counts. The recent activity, emails and system checks are compact rows; the storage bar is a tile of its own, where the users tile was
- *1 checks to review* is now *1 check to review*
- Tests: a new unit test for the list of things to watch and the counts that feed it (`tests/unit/dashboard.php`), more checks in the dashboard unit test, and an HTTP test of the page for the super admin and for an editor, the drafts, the lines, and the widget with and without visits (`tests/http/dashboard_test.py`). The full suite and CI were not run

## 0.1.52 — 2026-10-04 — Media: thumbnails first, details in a window
- **Admin > Media opens on thumbnails** (it opened on the list); the list is one click away and is remembered for the visit. A file is a tile: its picture, name, size, date, and a dot that says whether it is used (*Used in 2 places*, which opens the pages, or *Unused*); a kind of file with no picture has an icon in its colour. On hover a tile has a checkbox, a button to copy its address and one to open it
- **A click on a file opens its details in a window**, instead of a form of its own under every file: a large preview, name and kind, its address with *Copy* and *Open*, the alt text and tags to edit, where it is used, and *Delete this file* (it still asks first, and names the places when the file is in use). The same window opens from the list. The page is much lighter and calmer, with no alt and tag boxes repeated for every file
- **One bar to find files**: the kinds (*All*, *Image*, *Document*…), a search, *Any / In use / Unused* with how many are unused, a tag list, and thumbnails or list. The filter panel and the *Filter* button are gone, and *Clear filters* appears when a filter is on. Under the files: how many are shown, *Per page* and the pages. A *select all* box sits above the files, and choosing files shows a bar to tag or delete them together (*All N of this list* applies it to the whole list)
- **The upload line** is tidier (a drop target with an icon, the chosen file names, tags and *Upload*) and the page is a lighter one: the script moved out of the template to `admin-media.js`. Nothing about how files are stored, tagged or deleted changed
- Tests: a new `tests/http/media_test.py` (thumbnails by default, the tile, the details and what they carry, saving them, the list and its memory, search, tags and kinds, deleting from the details), the other media tests follow the new screen, and the unit test follows the new default view. The full suite and CI were not run

## 0.1.51 — 2026-10-04 — Redirects, as quick rows
- **Admin > Redirects is rebuilt as compact rows.** The four big figures are small tiles; the form to add a redirect is one line (the old address, an arrow, the new address with a pick of your pages, the type, a note, Add), and the same line is used to edit one (with *Turned on* and *Cancel*); *Add many at once* is a fold under it. Each redirect is a row instead of a table line: the old address, an arrow and the new one, chips for what is notable (*Permanent* or *Temporary*, *Automatic* or *By hand*, *Off*, a page that hides it, nothing at the new address, a loop, a chain, another website, links that still use the old address), how many visits and when the last was, and on the right *Edit*, a switch to turn it on or off and a bin to delete it. The filters (*All*, *Never used*, *Turned off*, and who made it) are links with counts and keep the search; there is one box to select every row of the page, and *Delete selected* appears with how many are chosen
- **The Not found tab is rows too**: the address, what it looks like, where visitors came from, how many times and when, *Create redirect* (the form starts filled in) and *Ignore*
- Nothing about what a redirect does changed. Tests: the redirects test checks the new rows, figures, form, filters and the editing form, and the links test follows the new chip. The full suite and CI were not run

## 0.1.50 — 2026-10-04 — Content types, as cards and compact rows
- **Admin > Content types is a list of cards.** Each type shows its icon, name and address, a one-line description, how many fields and entries it has, how its list looks, who defines it (the theme, the site, both) and, for the ready-made ones, a switch that turns it on or off; a type that is on has *Entries* and *Edit*. A new type is made from a small form that opens at the top. The big table is gone
- **The editor of a type is compact.** Names and a pointer to the layouts (Archive Layouts, Single Layouts) are in a narrow column; the fields are in rows instead of a table with eight columns: key (marked *Theme* when the theme defines it), label, kind, and the ways the field is used as chips (*Filter* for a select, *Card*, *Page*, *Retired*). A field you added also has a help text and, for a select, its options, shown only for that kind. **A field you added can now be removed** (the page said so, but there was no way to): its row is dimmed and *Undo* brings it back until the type is saved; the values already in content are kept. A row that was just added can be taken away at once, and a retired field is dimmed
- **Fixed:** saving a type no longer wipes the help text of a field that had one (the form did not carry it, so it was read as emptied); it has a box now
- Tests: a new `tests/http/content_types_test.py` (the cards, the switch, a new type, a field with options and help, how it comes back, saving as it is, retiring and removing, a field from the theme, who may) and the sidebar test follows SEO in the menu. The full suite and CI were not run

## 0.1.49 — 2026-10-04 — A calmer, quicker Translations screen
- **Admin > Translations is rebuilt around how people translate.** The language is picked from buttons that show how far each is translated (instead of a list and an Apply button); a search finds a key or a text as you type; filters show only what is *Missing*, still *the same as the source language* or *Customized* (each with its count) and an area list narrows it to one part of the site. The strings are grouped by area (*Archive*, *Footer*, *Form*…, which can be folded), and each row has the source text under its key with the box to type in beside it, so a long page of keys and badges becomes a compact list. A missing string has a *Use Greek text* link that puts the source in the box; a customized one has *Back to the theme text* (or *Delete this string* for one you added). What you changed is marked in the row and counted in the bar below, and leaving with changes that are not saved asks first. A string of your own is added from a box at the top, in its own area. Long texts get a box that grows. The strings and the way they are saved are unchanged (`custom/lang/<lang>.yaml`)
- Tests: `tests/unit/translations.php` (areas, states, counts, progress of each language, customized and own strings) and a new `tests/http/translations_test.py` (the screen, the language, who may, a change that the site shows and its way back, missing strings, a string of your own, the log). The full suite and CI were not run

## 0.1.48 — 2026-10-04 — Analytics: no more gap when the reports are scrolled
- **The reports no longer make the whole window scroll.** The table that repeats the chart for screen readers was hidden by a class that does not clip a table, so its rows (a few hundred pixels of them) stretched the page below the admin and left an empty band when the window was scrolled. It is now inside a box that hides it. A test checks it

## 0.1.47 — 2026-10-03 — Analytics: your own tracking code, or the site's own
- **A new System > Analytics screen** with a first choice: *No tracking* (the default), *Your own tracking code* or *FarosCMS analytics*. Your own code takes a Google tag or Tag Manager ID (`G-…`, `GT-…`, `AW-…`, `GTM-…`, made into its code for you) and boxes for any other code (Plausible, Matomo, Meta Pixel…), one for the head and one for the start of the body; saving code needs the raw HTML permission, and a person who is signed in gets none of it unless the site chooses to count them
- **FarosCMS analytics count visits without cookies and without keeping an address.** A 2 KB deferred script reports each page view with `sendBeacon` to `/_a/collect`, and the clicks on links that leave the site, downloads, email and phone links (never the address or the number); a form that is sent is counted on the server. A visitor is a hash of the address, the browser and a secret made again every day, so it cannot be traced or matched with the next day. Robots, signed-in people, Do Not Track and Global Privacy Control, pages the site lists as ignored, reports from other sites and floods are not counted. Two days of rows are kept in the system database and every finished day is summed into small counts (so a site stays small however long reports are kept: 1, 2 or 5 years, or forever)
- **The reports**: a period (today, yesterday, 7/30/90 days, 12 months, this or last month, two dates), visitors, page views, pages per visit, bounce rate and visit time with the change from the period before, a chart (an hour, a day or a month at a time, with the same numbers in a table for screen readers), lists of pages, entry pages, channels, sources, campaigns, devices, browsers, systems, countries, languages and goals (each exportable as CSV), and who is on the site now (refreshed every 30 seconds). A site that never opens the screen is unchanged
- New capability `analytics.manage` (administrators; a custom role can have it). New tables `analytics_hits` and `analytics_daily` (part of the backups). Docs: `docs/analytics.md`. Theme 1.18.7 (the layout adds the tracking where the site chose it)
- Tests: `tests/unit/analytics.php` (the settings and the code they make, what a visit is made into and refused as, the store, a day summed and read back, the periods, totals, chart and lists) and `tests/http/analytics_test.py` (who may, each choice and what the pages get, what is counted and what is not, a form as a goal, the reports, CSV, who is on the site now, deleting what was counted). The full suite and CI were not run

## 0.1.46 — 2026-10-03 — SEO: one place for how the site meets search engines
- **A new Manage > SEO screen with six tabs**, each saved on its own and each with a modern, condensed layout. *Overview* checks the site (open to search engines, address and https, tagline, sitemap, share image, verification, addresses not found) and every published entry in every language (no description, a description too short or too long, a title that is cut, titles and descriptions that two entries share, no picture to share, what is kept out of search), each with a link to its editor. *Search appearance* sets the title separator and format (`{title}`, `{site}`, `{tagline}`, `{sep}`), the home page's title and description, the default description, a title format and "No index" and "Sitemap" for every content type, and whether the search results and the term pages are kept out of search, with a live preview of the result (computer or phone). *Social* sets the default share image, the card on X, the X account and the Facebook app, with a preview of a shared link. *Crawling & sitemap* has the visibility switch for the whole site, large previews, the robots.txt paths (moved here from Settings > General), blocking the crawlers of AI products, and the sitemap options. *Identity & schema* says whether the site is an organization, a local business (address, price range) or a person, the type of a post, and whether breadcrumbs and the site search are offered. *Verification* takes the ownership codes of Google, Bing, Yandex, Pinterest, Baidu and Facebook (a pasted meta tag is reduced to its code)
- **What changes on the site** (nothing, until something is set): the title of a page follows the format; descriptions fall back to the home page's or the default one; pages ask for large previews (`max-image-preview:large`); the search results are kept out of search by default (turn it off in Search appearance); a site that asked to stay out closes robots.txt, says `noindex, nofollow` and has no sitemap; the sitemap leaves out entries with "No index" (it did not before), lists the term pages that have entries, can carry the main picture of each entry and can leave addresses out; robots.txt can block AI crawlers and does not name a sitemap that is off; structured data follows the identity (organization, local business or person), the type of a post and the breadcrumb and search choices
- New capability `seo.manage` (administrators; a custom role can have it). Settings > General no longer has the robots.txt box: it points to SEO, and the rules already saved are kept. Docs: `docs/seo.md`
- Tests: `tests/unit/seo.php` (the settings, the title, description and robots rules, the head, what each tab saves, the exclusions, robots.txt) and `tests/http/seo_test.py` (every tab, who may, the effect of each setting on the pages, the sitemap, robots.txt, structured data, the codes, the overview's findings); the robots, public-site and accessibility tests follow the new screen. The full suite and CI were not run

## 0.1.45 — 2026-10-03 — The footer layouts say where their links come from
- **Theme > Footer, under the layouts:** a short note that the links come from the menu with the place *Footer* in Menus (with a link to it), and what separates *Columns* (all the links in one column) from *Mega* (a column for each top-level link that has links under it, titled with that link)
- Not run: the full test suite and CI

## 0.1.44 — 2026-10-03 — A video behind the Hero
- **The Hero block can have a video instead of an image.** In the block, *Picture* is *Image* (as before) or *Video that plays behind the text*. The video is chosen from the **media library** (a new Library button for videos, `.mp4` and `.webm`), or it is a **YouTube** or **Vimeo** link, or the address of a **video file on another site**. A still image goes with it (recommended): it shows while the video loads, under a paused video, and for a visitor whose device asks for less motion or less data, and it is the page's share image when the page has none
- It plays silently, in a loop, inline on a phone, behind the text of the *cover* and *steps* layouts and in the frame of *split* and *centered* (the minimal hero has no picture). **A pause button** is on it for everyone (a video that moves by itself must be stoppable), and it rests while it is off screen. A video file is a plain `<video>`; **YouTube and Vimeo are put in a frame by the page's script once the page is open** (YouTube through youtube-nocookie.com, Vimeo in its background mode), so a page asks nothing of them before, and a frame is made big enough to cover the space like an image. A link that is not a video the site can play (or a script address) is not used and the image is the picture. A hero saved before is unchanged
- Under the hood: a new field type `video` (a safe address; the block editor gives it a Library button that lists videos, the generic theme form too), `when: {field: value}` on a field (the block editor shows the field only while the other has that value: the image fields for *Image*, the video fields for *Video*), the media picker can list videos (`kind=video`), `BlockRenderer::backgroundVideo()`. Theme 1.18.5
- Tests: `tests/http/hero_video_test.py` (the editor's fields, a file, a file on another site, YouTube, Vimeo, every layout, links that are refused, the share image, the style and the script) and the block unit test (the links, the field type and `when`). Checked in the browser with a video file: it plays, the pause button pauses and resumes it, and the editor shows the right fields and the library for videos. YouTube's frame was checked for size and for where it is put, not for playback

## 0.1.43 — 2026-10-03 — A floating header floats over the page from the start
- **A floating header (Theme > Header > Shape) now floats over the opening section when the page loads**, instead of sitting in the flow with a strip of page background above it and the hero starting below. Over a Hero block, a Slider, a title area, a list, the search or the page not found, the header takes no space of its own, keeps its own background, rounded corners and detachment from the edges, and the section makes room for it, as it does for a transparent header. On a page that opens with something else (a text, say) it stays in the flow, as there is nothing to float over
- A transparent header overlays in the same way and stays transparent; both together work. The body gets a class for each (`has-header-overlay`, `has-transparent-header`); the darkening of a picture under a transparent header is only for the transparent one
- Tests: the header test covers a floating header over a hero, a title area, a list, the search and the not found page, a full width one, a transparent one, and both

## 0.1.42 — 2026-10-03 — Header and Footer have the real site beside them
- **Theme > Header and Footer now have a live preview in a frame beside the cards, like Branding**: the real site, drawn with the choices that are not saved yet, at computer, tablet or phone width, in light or dark, with a Reload button. A header or footer choice changes what the page is made of (a layout, a menu, a bar), so the server draws the page with the unsaved settings and the frame shows it: where the page was scrolled is kept, and a link followed inside the frame is drawn the same way. The page is asked for as a visitor's GET: nothing is stored, no form is submitted, and only an administrator can ask
- The little wireframe pictures of the Header and Footer tabs (and their styles and script) are gone: the real page is the picture. The layouts are still chosen from small pictures, and the cards are in one column to leave room
- One script, `admin-preview.js`, now serves the three tabs (Branding keeps its quick way, which changes the page's style in place; `admin-branding.js` keeps the colours and the "back to the theme" links)
- Tests: `tests/http/header_footer_test.py` (a header and a footer layout that are not saved, another page and language, a list with its query, addresses that fall back to the home page, the search, a page with a form, who may ask) and the branding test follows the shared script

## 0.1.41 — 2026-10-03 — Add the demo content to a site that has content
- **Admin > System > Demo content** adds what a site lacks of the demo site (`starter/`): pages, posts, projects, books, forms, taxonomies, and the pictures and files they use, chosen by group (each says how many files are new, or that it is all there). **Only files that are missing are copied; one that exists is never replaced**, so a site's own pages, edits and deletions are safe, and doing it again adds nothing. The menus are never touched. A question is asked first, the result is told, the content index is brought up to date, and it is written to the activity log. For live sites that cannot run `php scripts/use-starter.php` (which refuses to run on a site with content, and needs a command line)
- Tests: the new `tests/unit/starter-content.php` (missing only, the groups, nothing replaced, doing it again, a folder that cannot be written) and `tests/http/demo_content_test.py` (the card, adding, the books and the Genre taxonomy working afterwards, who may)

## 0.1.40 — 2026-10-03 — The catalogue test follows the title of the books list
- The check that the list of books exists looked for the English word "Books" on a Greek page; since 0.1.39 the list has its own Greek title and subtitle ("Βιβλία"). The test now looks for them. No change to the product

## 0.1.39 — 2026-10-03 — Books and custom taxonomies in the starter site
- **The starter site (the demo a new site can start from, `scripts/use-starter.php`) now shows the newer parts of the CMS.** Six **books** (Pride and Prejudice, Frankenstein, Moby-Dick, Dracula, Alice's Adventures in Wonderland, The Time Machine), each in Greek and English, with a cover made for it (a solid colour, a frame, a simple shape, the title and the author, 800 x 1200), author, publisher, year, a buy link on example.org and genres. Two **taxonomies of the site's own**: *Genre* (for the books, with six terms) and *Project types* (Workplaces, Retail, Hospitality), the three projects filed under it. Their pages are at `/genre/gothic` and `/project-types/workplace`. The Books type has to be on (Admin > Content types)
- A book is now listed by its cover wherever it appears (the list of books, a category or genre page, the Latest content block): portrait, with the spine. The list of books can still choose square or landscape in Archive Layouts. The books list has its own title and subtitle ("Books", "Our books, with their covers and details") instead of the generic ones
- Items of the Latest content layouts carry a class for their content type (`type-books`), for style sheets. Theme 1.18.4

## 0.1.38 — 2026-10-03 — A book cover looks like a book
- **The cover on the book page has the shape of a book cover**: 2 by 3 (a picture of another shape is cropped to fit), with the **spine** along the left edge (a darker band and a fold line), the corners a little rounder on the right, and the **pages showing under the lower right corner** with a soft shadow. Solid colours only, no gradients. The cover keeps working with every placement (left, right, above)
- **A new option on the book card, Cover style**: *Book* (the new default) or *Flat picture* (the image as uploaded, as before)
- **In the list of books** the portrait covers (2 by 3, the default shape) have the spine too
- Theme 1.18.3. Tests: `tests/http/type_options_test.py` and the option unit tests cover the style option and the styles

## 0.1.37 — 2026-10-03 — Content types bring their own options to Single and Archive Layouts
- **A content type can declare options for its page and for its list**, and they appear on its card in Theme > Single Layouts and Archive Layouts, next to the standard choices. A type with a page of its own used to show only "This page has a layout of its own"; now its card has what its template can do. A definition (the theme's `content-types/<type>.yaml`, or the site's `custom/content-types/<type>.yaml`, merged option by option) declares `single: {sidebar, header, options}` and `archive_options`, with the kinds of field a card can draw (choices as segments or a list, toggles as chips, numbers, text, colour). A type the site makes gets its options the same way, with no code
- **Books use it.** The book card now has: **cover** left, right or above; what shows (**author, summary, details, buy button**); a **sidebar** (none, right, left, with contents, related pages and the contact card, drawn by the book page itself); and the **header over the book** (solid, over the opening section, or the site's choice). The book list card has the **shape of the covers**: portrait (now the default, a book cover is not landscape), square or landscape
- Values are checked against the declaration and stored apart from the standard choices: a page's with the theme settings (`single_layouts.<type>.options`), a list's in the type's own file (`archive.options`, only what differs from the theme's, so going back to the theme's choice removes it). Templates read them with `single_layout(item.type).options` and `archive.settings.options`; the default archive template adds a class for each to the list (`opt-cover-shape-portrait`). A template that opens with a section of its own sets `opens_under_header` so a transparent header works over it. Theme 1.18.2
- Tests: `tests/http/type_options_test.py` (the card, the page for each choice, saving, invalid values, the list, a type of the site's own, an option a site adds to a theme type) and the content type, single layout and layout admin unit tests extended

## 0.1.36 — 2026-10-03 — An address with more after it is a 404
- **An address names one thing and nothing after it.** `/about/anything` used to show the About page, and so did `/en/about/anything`, `/about/a/b/c`, `/projects/alpha/anything`, `/search/anything`, `/tag/news/anything` and `/pages/about/anything`: the same page under any number of addresses, which search engines count as duplicates. They are now a 404 (a redirect made for such an old address still applies, as for any other 404). What has exactly its parts is served as before: `/about`, `/about/` (the trailing slash is dropped), `/en/about`, `/projects`, `/projects/alpha`, `/search?q=…`, `/tag/news`, `/pages/about` (still sent to `/about`). A language that is not one of the site's, as in `/de/about`, is not found either
- Tests: the route unit test (`settings-and-front.php`) and `tests/http/custom_taxonomies_test.py` (ten extra addresses, and the ones that must still work)

## 0.1.35 — 2026-10-03 — Delete a taxonomy, and a more compact New taxonomy
- **A taxonomy of the site's own can be deleted** (Taxonomies > its Settings and pages tab > Delete taxonomy, after a confirmation that says what happens). Its terms and its pages go, and the address is free again. The entries that were filed under it keep the terms in their own files, so nothing of the content is lost; they are simply no longer shown. Categories and tags cannot be deleted. It is logged
- **New taxonomy is compact**: a small button opens one row (name, address, Create) with the content types as chips, instead of a tall form with bare checkboxes
- Tests: delete in the editor unit test and in `tests/http/custom_taxonomies_test.py` (the button and its question, who may, categories and tags refused, the pages and the menu editor afterwards, the entries untouched, the address used again)

## 0.1.34 — 2026-10-03 — New taxonomy, with pages of its own
- **Admin > Taxonomies > New taxonomy** makes a taxonomy of the site's own (for example "Project types" or "Industries"): a name, an address (made from the name, Greek letters become Latin) and, if you like, the content types its pages list. Until now only categories and tags existed, and a third could only be made by writing a file, with no public page
- **Every taxonomy has pages now.** The terms of "Project types" are at `/project-types/web` (and `/en/project-types/web`), titled "Project types: Websites", laid out by the card of the taxonomy in Theme > Archive Layouts (which content types it lists, columns, order, filters), with `hreflang` links, and a term that changes address leaves a redirect and updates the menus, as categories and tags do. `/project-types` alone is an ordinary page address: a page can be made there. Categories and tags keep `/category/...` and `/tag/...`
- Entries show their terms under the title (posts and projects), the menu editor offers them, and the Theme's archive card, the link review and the redirects work with them. A name that the site already uses is refused with the reason (a reserved word, a language, a content type, a taxonomy, the home page, a page), and a content type can no longer take the name of a taxonomy
- Templates: `item_terms(item, prefix)` lists an entry's terms in the taxonomies a site added; `taxonomy_url()` and `taxonomy_label()` work for them. Theme 1.18.1
- Tests: `tests/http/custom_taxonomies_test.py` (making one, what is refused, the public page and its languages, the types it lists, the entry's links, a moved address, the menu editor, who may) and the taxonomy, route and editor unit tests extended

## 0.1.33 — 2026-10-03 — A branding check no longer depends on how PHP rounds
- The 0.1.32 check of the corner radius compared a size that falls exactly between two roundings (0.35625rem), which PHP 8.1 and 8.3 round differently from 8.5; it failed on those two in CI. The check now uses a radius whose sizes are exact. Nothing in the product changed (a site could never see a difference of 0.00005rem)
## 0.1.32 — 2026-10-03 — Branding: one tab for the whole look of the site
- **Theme > Branding** joins Appearance and Brand and adds everything a designer needs to make the look of the site their own, with **the real site beside the cards**: it shows the home page with the unsaved choices as they are made, at computer, tablet or phone width, in light, dark or as it is (nothing is stored until Save). Cards, all condensed, open and close: **Identity** (logo, a logo for dark backgrounds, the site name beside the logo, logo height on a computer, a phone and in the footer, the size of the name, favicon, app icon, browser colour, share image), **Colour** (seven palettes as chips, the mode, and your own accent, background, surface, text, muted text and border for light and for dark, with a picker, the hex code and a clear button; the near-black of the dark panels and the footer), **Typography** (the pairing, a family for headings and one for text out of thirteen system stacks or your own WOFF2 file, text size, line height, a heading scale from 1.125 to 1.618, weight, letter spacing, line height and capitals of headings), **Layout and spacing** (content width, reading width, side margin, space between sections, header height, a spacing scale), **Shape and depth** (corners, a radius in pixels, button corners, shadows, decoration) and **Buttons** (height, side padding, text size, weight, capitals). Each card has a link back to the theme's own values
- **Empty means the theme's own value**, so a site that changes nothing looks exactly as before. The hover and soft shades of the accent, the second shade of a surface or a border and a readable text colour on the accent (white or the near-black) are worked out from the colours you give; a heading scale is a ratio that grows with the window and is gentler on a phone
- **A logo for dark backgrounds**: shown in dark mode, in a dark or colour footer and header row, and over a dark opening hero (the header's transparent state); the logo is used everywhere without it. The header can show the name next to the logo. The logo heights apply to the header sizes (compact, regular, tall), the shrinking header and the phone
- **Icons**: a favicon, an app icon (`apple-touch-icon`) and a browser colour (`theme-color`), in the head of every page
- Under the hood: `src/Branding.php` turns the choices into one `<style id="faros-branding">` (only numbers, hex colours and words from fixed lists are ever put in it), `branding_css()` and `branding_head()` in the layout, and the theme's style sheet reads new tokens with the old values as fallback (`--type-scale`, `--space-scale`, `--section-scale`, `--header-min`, `--btn-*`, `--logo-height*`, `--brand-name-size`). Field schema: `number` can be `blank: true` (empty = not set) and `color` can be `hex: true`. Theme 1.18.0
- Tests: `tests/unit/branding.php` (every choice and what it makes, hex colours, number limits, nothing a person types reaches the style) and `tests/http/branding_test.py` (the tab, saving, the page, the icons, both logos in the header and the footer, the font file, the preview and who may ask); the theme page test follows the new tab. Checked with axe-core (WCAG 2.2 AA, light and dark admin, no violations) and on a phone

## 0.1.31 — 2026-10-03 — A transparent header works over a slider too
- **Transparent over an opening hero now covers a Slider block as well as a Hero block.** When a page starts with a Slider that runs edge to edge (width *Full width of the screen*, the *One large slide* or *Wide banner* layout) and the header is transparent (Theme > Header, a content type's Single Layout, or the entry), the header sits over the slider in light colours and turns solid when the page scrolls. The slide has no space above it, is taller by the height of the header, its text clears the header, and a flat dark tint over the picture keeps the header readable
- Such a page has no title area of its own, as with a Hero (the title stays the visually hidden `<h1>`), and the text of the page comes after the slider. With the header solid, or a slider that is not full width or shows several slides at once, nothing changes. Theme 1.17.1
- Tests: `tests/http/hero_layouts_test.py` covers the slider (both layouts, the ones that do not qualify, an entry or a content type deciding, the solid header)

## 0.1.30 — 2026-10-03 — Single Layouts, Archive Layouts, Header and Footer
- **Theme > Single Layouts** replaces Hero Layouts, Transparent Header and the Sidebar tab. It has **one card for each content type** the site has (pages, posts, projects, forms, books, and a type added later gets its card by itself), with a small picture of the page that follows what you choose. A card sets the **page layout** (Standard, Landing, or any page template the theme or the site adds), the **title area** (Default, Centered, Split, Cover, Minimal) shown as pictures, whether the **header sits over it**, what shows (image, excerpt, date and terms), and the **sidebar**: None, Right or Left for any type, with what it holds (contents, related pages, contact card). The text of the card stays in one panel below. A type with a page of its own (the book page) says so and links to its fields
- **Theme > Archive Layouts** is the one place for the list of each content type and each taxonomy (the pages of a category or tag): the layout as seven pictures, columns, order, items per page, what shows, the filters, and the title and subtitle (a taxonomy also chooses which content types it lists). The Content types and Taxonomies screens no longer hold these settings and link here; what a site stored is where it was (`custom/content-types/<type>.yaml`, `content/taxonomies/<name>.yaml`), and only a card that changed writes its file
- Sites keep what they had: the older Hero Layouts, Transparent Header and Sidebar settings are the starting point of every card until it is saved. A content type has a page layout of its own now (a post can have the sidebar by default); an entry can ask for the plain one (`template: standard`) and still chooses its own title area and header in its editor, which now says "Title area"
- **Theme > Header and Footer are rebuilt the same way**: a picture of the result that follows what is chosen (and a phone beside the header's), the layouts as pictures, and a few small cards. **Header**: seven layouts (classic, menu left, split, centered, stacked, minimal, minimal centered); full width or **floating**; contained or wide; regular, compact or tall; an edge of a line, nothing or a shadow; the row's background (page, muted, soft, **dark, palette colour**); menu links soft, underlined or plain; **smart sticky** (hides when scrolling down, returns on scroll up) and a header that **shrinks** when scrolled; search as an icon, a box or **none**; the language and dark mode switches can be turned off; the button solid or outline; a top bar with a **link**, a dark or palette background and **social icons**. **Footer**: a fifth layout, **mega** (a column for each top-level link of the footer menu); a **dark, page, muted or palette background**; the brand as name, logo or nothing; a **call to action band**; the copyright line of your own; opening hours; the **links at the bottom** (a new menu place, *Footer bottom links*, shows the menu called `legal`); social icons, a language switcher and a back to top link, each optional
- Everything a site had stays as it was: the new choices are added with the look the theme always had as their default. The header's solid colour once the page scrolls under a transparent header is now its own background (a muted or dark header keeps its tone).
- The line that names the theme and its version moved from the top of the Theme screen to the bottom, so the tabs come first
- Theme 1.17.0: the manifest declares what a card offers (`single_layouts`), templates read it with `single_layout(type)`, the sidebar can be on the left, and the title area's image, excerpt and line above the title can be switched off for a type
- Tests: the new `single-layouts.php` and `layouts-admin.php`, `tests/http/layouts_test.py`, `tests/http/header_footer_test.py` (every layout and style as the site draws it, the footer menu columns, the bottom links, old settings, permissions) (the cards, saving, the effect on the public page, a new type, the old settings, permissions), and the taxonomy, theme page, hero layout and content type tests moved to the new screens. Checked with axe-core (WCAG 2.2 AA, light and dark, no violations) and on a phone

## 0.1.29 — 2026-10-02 — The version stamp of an asset is read afresh
- The stamp at the end of an asset address (0.1.27) is read from the file's date and size with PHP's file status cache cleared first, so a file written earlier in the same request (or in a long-running process) is not described as it was. It made one check fail on PHP 8.1 only (the 0.1.28 run); a request on a site was never affected

## 0.1.28 — 2026-10-03 — A new form builder
- **The form editor is rebuilt as a builder.** A palette of fields on the left (click one, or drag it into the form), the form drawn as the visitor will see it in the middle, and an inspector on the right for the field that is selected: label, help, placeholder, required, starting value, the choices of a dropdown or single or multiple choice (reordered by dragging, pasted as a list, with the value of each when you want it), and the field's name under Advanced. Fields are moved by dragging the handle (or with the arrow keys on it: up and down move it, left and right make it narrower or wider), duplicated and deleted, with **Undo and Redo**. **Edit and Preview, Desktop and Phone** show the form as it will look
- **Width and layout.** A field can take the whole row, a half, a third or two thirds (a new field dropped beside a narrower one takes its width; on a phone every field has a row to itself), and a form can have **headings** and **text** between its fields. The site's form template and the theme (1.15.0) draw them; a heading or a text takes no answer, is not checked and is not in the emails. Names are made from the labels (Greek letters become Latin) until the field has been saved, and two fields can no longer end up with the same name
- **New form starts from a template** (Admin → Forms → New form): Contact, Newsletter sign-up, Request a quote, Appointment, Event registration, Support request, Feedback, or a blank form, each with its fields, button, thank-you message and emails ready, in English and Greek. A new translation of a form now starts as a copy of the form in the default language instead of an empty one
- **Settings and Email tabs** replace the long page of inputs: the button, the thank-you message and the page to go to, whether answers are kept, and the spam protection; then the email to you and the automatic reply to the visitor, with the address to reply to chosen from the form's email fields, a warning when no address is set, and the form's **answers put in a subject or message** (`Hello {full-name}`; click a field to insert it where the cursor is). A **Page** tab keeps what a form's own page uses (the line under the title, the text above the form, the title layout, search engines) and the shortcode to put it on a page is shown with a Copy button
- Saving sends the fields as one JSON list (`form_fields_json`); a list that cannot be read leaves the stored fields as they are, and the old `form_fields[...]` rows are still accepted. A new form no longer gets a date. The old rows of inputs are gone from the generic editor
- Tests: `form-fields.php` and `forms.php` extended, the new `form-templates.php` (every template whole, in three languages) and `tests/http/form_builder_test.py` (templates, saving, cleaning, the site, translations, permissions). The builder was checked with axe-core (WCAG 2.2 AA, no violations in Edit and Preview) and on a phone

## 0.1.27 — 2026-10-02 — After an update the admin no longer shows an old stylesheet
- **Fixed: the admin looked broken after an update** (the new menu editor in one column instead of two) when a CDN such as Cloudflare, or the browser, still had the old `admin.build.css`: those files were served for a month under an unchanged address. The admin's stylesheets and scripts now carry a stamp that changes with the file (`admin.build.css?v=…`), like the theme's already did, so an update is picked up at once. Template function `asset('css/…')` does this for any file in `public/assets`; the admin templates use it. Until a site has this version, purge the CDN's copy of `/assets/css/admin.build.css` (and `app.css`, `admin*.js`) once

## 0.1.26 — 2026-10-02 — Updating a site from an older version works again
- **Fixed: a site on an older version refused the update** ("The package holds a file an update may not write (scripts/import-wordpress.php)"). An update is installed by the installer of the site being updated, which refuses any single file it does not know; 0.1.24 and 0.1.25 added the importer script to the package. The importer is no longer in the package (run it from a copy of the repository, as `docs/wordpress-import.md` says). A new check in `release-package.php` fails when the package holds a single file the installer of 0.1.23 does not know, so this cannot happen again unnoticed

## 0.1.25 — 2026-10-03 — A new menu editor
- **The menu editor is rebuilt.** Two panels: on the left, everything on the site a menu can link to (pages and the entries of every content type, the home page, the list of each type, search, categories and tags, with a search box), and on the right the menu itself as cards. Add an entry with its **+** button, tick several and add them together, or **drag** it into the menu; drag the handle of a card to move it, and sideways to nest it (up to three levels, with a line showing where it will land). The arrow keys on the handle do the same from the keyboard, and each card has buttons for move up and down, out and in. Items can be duplicated and removed (with Undo), and **Undo and Redo** cover every change on the screen
- **Translations are handled on the same screen.** Adding a page fills the label of every language from the title of that page's translation. A switch shows the menu in one language and counts the items that have no label in it, marks them, and **fills them from the pages they link to**. The theme's own words for the old `nav.*` labels show as the placeholder where nothing is typed
- **Each item has**: a label per language, an address (with suggestions from the site's pages), open in a new tab, show as a button (the theme's call to action style), **hide from visitors** (the item stays in the menu without being shown), CSS classes and, under Advanced, the theme text key. A card says when its address matches no page ("Not found") or a page that is not published, and an item with a missing translation carries the language code
- **Where the menu appears** is set on the same screen: tick Header, Footer or any other place of the theme to show this menu there (the menu that was there is kept, just not shown); a place that shows the theme's own menu says so. Needs permission to change the settings
- **Settings → Menus is gone**: the Menu Locations and Extra Locations fields moved into the menu editor (above), so there is one place for it. Saving Settings leaves the places of menus as they are; places a site added earlier keep working and show in the editor. Extra places now come from the theme's `menu_locations`
- A **preview** of the menu in the language chosen, a note for unsaved changes with a warning before leaving, and a layout that puts the menu first on a phone with the position buttons inside the open card
- The menu file now holds only what is set (no empty `class:` or `target:` lines); a hidden item is skipped by the theme, and a menu with more than 300 items is refused. `Menus::fromAdminRows()` is replaced by `fromRows()` (a flat list of rows with their depth, as the editor sends it), and there are new `Menus::locations()`, `MenuSources` (what can be added) and `SiteSettings::setMenuLocation()`
- Tests: `menus.php` and `admin-screens.php` extended, `site-settings.php` (setting a place), and the new `tests/http/menu_editor_test.py` (the screen's data, saving, hiding, a field that cannot be read, places, an editor without the right to change settings, deleting). The page was also checked with axe-core (WCAG 2.2 AA, no violations) and on a phone and in the dark theme

## 0.1.24 — 2026-10-02 — Moving a WordPress site over (first part)
- **One Content types list with Enable / Disable beside Edit.** Every type is a row (fields, files, archive layout, where it is defined); the theme's ready-made types can be enabled and disabled, and pages and the site's own types say "Always on". Also fixed: the admin menu lost the list of types under Content while this screen was open
- **A catalogue of ready-made content types.** Every content type the theme ships (posts, projects and the new **Books**) can be switched on or off; pages and forms are always on. A type that is off disappears from the admin menu, the site, the sitemap and search, and its files stay where they are. Types a site creates itself are always on. A prebuilt type with files in its folder is on, as before; an empty folder does not switch one on. More types can be added to the catalogue with one definition file in the theme
- **Books**: fields for the author, publisher, year, ISBN, language and a buy link; an archive of cards (A to Z, filtered by category); and its own page layout (cover beside the title, author, summary, facts and buy button, then the text and blocks)
- **`php scripts/import-wordpress.php <site>`** reads a WordPress site through its public REST API and brings its pages, posts, categories, tags and pictures over. It first says what it would do (how many are new, what is left alone, which files it would fetch, which links it cannot resolve) and changes nothing until `--apply` is added. Every imported file records where it came from, so running it again updates it and never makes a second copy; a file of the site's own is not overwritten. See `docs/wordpress-import.md`
- The HTML becomes Markdown (`HtmlToMarkdown`): structure is kept; inline styles, Word's classes, float classes, empty paragraphs and broken markup are cleaned; a table used only to place a picture beside text is taken apart; YouTube, Vimeo and similar embeds stay; the rest is listed in the report
- Categories are flattened (the same name under two parents gets its parent in the name and address), pictures and files go into the media library under an id made from their address (sizes WordPress made are the picture itself; a file the old site no longer has is dropped from the text and listed), links between pages are rewritten, and the run writes a `redirects.txt` of old addresses to paste into Admin → Redirects → Import
- `MediaLibrary::import()` brings in a file that is already on disk under an id the caller chooses
- Tests: `html-to-markdown.php` (61 checks) and `wordpress-import.php` (answering from a made-up site)
- **Profiles** (`--profile=FILE`, see `docs/wordpress-profiles/themelio.yaml`) tell the importer where to find, with XPath, what the API does not give: the pages of **custom post types** (found in the site's sitemap; a cover and description become a Text and image block and the tabs a Tabs block), the **slides** of the home page, and a **menu** (written only with `--menus`). A profile can also define the content types, map an old list address to its new one, and describe the **home page as blocks**
- **Slider: a new `banner` variant** (a wide picture with a text panel over it, like the slider of many older sites) and **up to three buttons per slide** in that variant (the slide's link and a second and third link). The default theme is now 1.14.0
- **The block picker is redone**: each block has a small one-colour wireframe of what it looks like on the left (a `preview.svg` next to its `block.yaml`; the 26 blocks the theme ships all have one, and a block without one gets a plain placeholder), the cards are roomier, there is a search box for the list of blocks, and ready-made sections and page layouts show the wireframe of their first block. Only plain shapes in the current colour are kept from a `preview.svg`, so a file cannot bring script, links or images into the admin. The admin stylesheet was rebuilt (it also had classes missing from the new Content types list)
- **Slider arrows redone**: round frosted buttons with drawn chevrons (and a drawn pause and play), over the picture or below it. With the arrows over the picture, the text now keeps clear of them (at every width, including a phone), and the dots no longer touch the button on a phone. The footer's Bar layout drops the lines between links when they wrap on a narrow screen
- **Slider: Width (within the page, or full width of the screen) and Arrows and dots (below, or over the slides).** In full width the pictures run edge to edge and the text panel keeps to the width of the page; set the block's spacing to None to sit against the header
- **Header: Header background (page, muted, or a soft tint of the palette colour) and Search (an icon, or a search box in the header)**; in the stacked menu bar the current page is highlighted (gold in Garnet). **Footer: a new Bar layout** (copyright on the left, the links on the right with a thin line between them). **Slider: with the arrows inside a full-width slider they are tall flat buttons against the edges of the screen.** All solid colours, no gradients. In Garnet the near-black is now a neutral charcoal (it was warm brown)
- **The text under a page title is the page's excerpt, or nothing.** It used to fall back to the site tagline, which put the same line under the title of every page without an excerpt
- The WordPress profile can read **which categories a custom page (a book) is in**, from the category archives that list it (`categories_of_custom_types: true`), so "Books in English" and "Books in Greek" list the books, and the books list can be filtered by them
- **Appearance: Decoration** (soft glows, or solid colours only): the soft coloured glow behind page titles, the Hero block and cards can be switched off
- **A new block, Columns**: two or three columns side by side, each with a label, a heading that can link, a picture (beside the text or above it), text and a link
- Two neighbouring blocks no longer lose their gap when the first has its spacing set to None
- The WordPress profile can now bring the **logo** into the library (`logo:`), and the home page blocks can take a field from a page read from the site (`@page:books:<old address>:title|text|image|address|excerpt`); the importer prints where the logo is, to set it in Theme settings → Brand
- The footer's Contact column is left out when no email, phone or address is set (it showed a heading with nothing under it)
- **The near-black behind pictures, panels and the footer follows the palette** (new token `--ink`; it was a fixed dark blue in the footer, the opening hero, video, gallery, slider and latest content). Garnet makes it warm brown, and its dark mode and footer with it
- **A new palette, Garnet** (Appearance → Palette): deep red on warm paper in light mode, with its own dark variant
- **Fixed: a card without an excerpt showed Markdown marks** (`[text](/address)`), because the summary was cut from the Markdown source. Cards (archives, categories, the Latest content block) now take their summary from the words of the page (new template function `plain_text`)
- A new `docs/wordpress-profiles/themelio.yaml` describes apostolosdoxiadis.com: books and plays (a cover beside the description and tabs), the home page (a banner slider, the introduction, the books) and the menu

## 0.1.23 — 2026-10-02 — A media id made only of digits
- **Fixed a rare error in the Media screen.** A media id is 16 random hexadecimal characters, and about one in two thousand is only digits. PHP turns such a text into a number when it is used as an array key, and the next function wanted text, so selecting that file for a bulk action (tags, delete) failed with a type error. Ids are now kept as text. It showed up as an occasional failure of the test suite on PHP 8.5

## 0.1.22 — 2026-10-02 — Installing and the admin work on hosts that switch functions off
- **Fixed: Install did nothing on a host that disables `set_time_limit` or `ignore_user_abort`** (the request ended with an empty 500 page and left no trace in the activity log). A function a host disables is not there to call: calling it is a fatal error that `@` does not catch. Every optional function the install uses (`set_time_limit`, `ignore_user_abort`, `disk_free_space`, `opcache_reset`, `curl_exec`) is now asked about first, and the same was done for the storage figures that every admin screen reads (`SiteLimits`), the restore check (`BackupService`) and the cURL calls of mail and Google sign-in. Without cURL the download and the check of the site use PHP's own streams
- **OPcache**: when a host does not allow `opcache_reset`, the install waits for OPcache to look at the files again before it asks the new version whether it starts (otherwise it would be asking the old code), and says so when PHP is set never to look again (then the new version starts when PHP is restarted)
- The test server now runs with those functions disabled, and `update-installer-restricted.php` runs the installer's whole test the same way, so a call that is not guarded fails the suite
- **A site on 0.1.20 or 0.1.21 cannot use the Install button until it has this version**: update it once by hand (unzip the new package over the site folder, see `update.md`), after which the button works

## 0.1.21 — 2026-10-02 — Safer installs, and a fix for PHP 8.5
- **A vendored library call made safer.** `vendor/nette/schema` (used by the Markdown library) called one of its own private methods as `self::isInRange()` from an instance method. PHP has always accepted that, but on PHP 8.5 the call failed intermittently with "Non-static method … cannot be called statically" on some servers and in CI. It is now `$this->isInRange()` (a two-line change in `vendor/nette/schema/src/Schema/Elements/Base.php`; reapply it if the library is ever updated)
- **The copy of the database kept before an install** no longer depends on `VACUUM INTO` (SQLite 3.27 or newer): when that is not possible the file is copied after its log is folded in, and the message says what was missing if neither works. The installer also forgets what the request remembers about files before it starts
- The update tests no longer depend on the release notes the Updates screen shows (they mention the buttons), and the installer test no longer deletes and re-creates a database at the same path inside one process

## 0.1.20 — 2026-10-02 — Install updates from the admin; the repository holds code only
- **Install updates from Admin → Updates.** A release is now a ZIP of the code only (`faroscms-<version>.zip`) with a `release.json` (version, lowest PHP, SHA-256, size), built by `scripts/build-release.php` and attached to each GitHub Release by the workflow. The **Install** button downloads it, checks its size and checksum, unpacks it beside the live code (refusing a package that holds any path an update may not write, such as `content/`, `custom/`, `storage/` or `public/uploads/`, a path that climbs out, or a link), closes the public site with a "back in a moment" page, swaps the code folder by folder (undone in reverse if one fails), asks the new version whether it starts, and puts the old code (and the database, if its structure had changed) back if it does not. It needs a verified backup made today. After an install, **Put version … back** restores the old code. Pages, posts, media, `custom/`, settings and accounts are never touched; tests check them byte for byte through an install, a roll back, an undone update and a refused package. See `update.md` and `docs/update-workflow.md`
- **The repository holds code only.** `content/` and `public/uploads/` are no longer tracked (your files stay where they are); the demo site is in `starter/`, and `php scripts/use-starter.php` copies it into a new site (it never overwrites one). **A git clone made before this version still has the demo tracked: copy out your `content/` and `public/uploads/` before pulling, because git removes the files that are no longer tracked.**
- **First administrator.** A site with no accounts (a new install ships none) asks for its first administrator on the sign-in page, once. The demo's `admin` / `1234` account is gone from `starter/`, so a new site has no default password
- **Maintenance mode**: `storage/maintenance.flag` answers public requests with 503 and `Retry-After` while an update runs; the admin stays open, and a flag older than 15 minutes is ignored so a failed update cannot close a site for ever
- **Settings → Updates** has a **Release manifest URL** (blank uses the latest release of the repository)
- Tests: `release-package.php` (the package holds code only, is reproducible, and every file in it is one an update may write), `update-installer.php` (90 checks), `first-admin.php`, and the browser-level `update_install_test.py`, `setup_test.py` and `fresh_install_test.py` (a site made from the package alone opens every page). The HTTP test server now runs with four workers so an install can ask the site about itself

## 0.1.19 — 2026-10-02 — The Settings screen, the admin extras and the public address routing have their own classes
- Three more groups left `src/App.php` (from about 3,300 to about 3,100 lines; it was 9,800 at the start of the split). Behaviour is unchanged: every check that passed before passes after, and on a copy of the site the settings were saved, a test email and a backup made from the screen, and the public pages (home, languages, lists, entries, categories, the old `/pages/` addresses, search, sitemap, robots, a form) opened
- **`SettingsAdmin`**: saving the settings form (with the storage and upload limit changes noted in the activity log, the theme settings the form carries, and the three buttons: send a test email, test the remote backup, make a backup now), measuring the storage again, and the data of the screen. **`AdminChrome`**: what every admin screen gets besides its own data (notifications, the version and whether an update is available, the default-password warning, the storage level and, when it is almost full, the email to write to the super admin)
- **`FrontRoute`**: which kind of public page an address asks for (sitemap, robots, an old `/pages/` address, a category or tag, the search, the list of a type, one entry, a page) and the language it is in
- Test `settings-and-front.php` (46 checks)
- `docs/architecture.md` lists the classes and what is left to split

## 0.1.18 — 2026-10-02 — The content screens, menus, logs, updates, term pages, public forms and sitemap have their own classes
- Fifteen more groups of code left `src/App.php` (from about 5,000 to about 3,300 lines; it was 9,800 at the start of the split), each with unit tests for code that had none of its own. Behaviour is unchanged: every check that passed before passes after, including the browser-level ones, and the admin screens and public pages were opened and the forms, menus, logs, updates check and CSV export used on a copy of the site
- **Content screens**: **`ContentAdmin`** (the content list with its search, status and term filters, the bulk actions, and deleting one entry, which for a public one asks where visitors should go instead), **`EntryForm`** (everything the editor screen shows for one entry: fields, blocks, how it opens, translations, address and old addresses, the links that still use an address that just changed, the latest versions, and a form's fields, notifications and submissions), **`RevisionAdmin`** (the History screens and bringing back a version or a deleted entry), **`ContentTransfer`** (the CSV file and the two-step import, with the preview kept in the session for an hour) and `MediaAdmin::uploadMainImage` (the main image uploaded with the form). Test `content-screens.php` (96 checks)
- **Menus, logs, updates, taxonomies**: **`MenuAdmin`** (list, create, copy, edit, delete), **`LogAdmin`** (the activity and email logs with their filters and paging, clearing the email log), **`UpdateAdmin`** (the Updates screen, the check, the backup before updating, the checks to pass before updating) with **`AdminNotices`** (the notices the site raises by itself: a new version, a system check that needs attention), and `TaxonomyEditor` now also builds the Taxonomies screen and saves its form. Test `admin-screens.php` (49 checks)
- **The public side**: **`Sitemap`**, **`TaxonomyPage`** (a category or tag page), **`PublicForms`** (what happens when a form is sent, what a form needs to be shown, the `[form slug="..."]` shortcode) and **`TwigFunctions`** (the template functions that depend on nothing about the request). Test `public-site.php` (50 checks), including a bot that fills the hidden field, the wait between submissions, the ways back a form may use (never another site), and a sitemap with no drafts or hidden entries
- **The admin router** is a table of addresses and handlers (`ADMIN_ROUTES`) instead of forty `if` blocks
- **One latent bug removed on the way**: after a form was sent and no way back was given, the success message was read from a variable that the loop sending the emails had reused, so it could show the last email instead of the message. The forms the theme draws always give a way back, so it was not seen
- `docs/architecture.md` lists the classes and what is left to split

## 0.1.17 — 2026-09-30 — Forms, sign-in, users, roles, content types, archives and backups have their own classes
- Nine more groups of code left `src/App.php` (from about 6,250 to about 5,000 lines; it was 9,800 at the start of the split), each with unit tests for code that had none of its own. Behaviour is unchanged: every check that passed before passes after, including the browser-level ones
- **Forms**: **`FormProcessor`** is what happens to a form someone fills in on the site (the starting values, checking what was sent against each field, the record kept, the notification and automatic-reply emails and who they reply to); **`FormsAdmin`** is the Forms screens (the list with counts, one form's submissions filtered and paged, deleting, the CSV export). Test `forms.php` (67 checks)
- **Sign-in, users, roles**: **`SignIn`** (password sign-in with the block after repeated failures), **`GoogleSignIn`** (its settings, the address, the two calls, and whether a profile may sign in; the calls can be replaced in tests), **`UserAdmin`** (the user form within what the person may change, the password checks) and **`RoleAdmin`** (the permission table, custom roles, the log of permission changes). Test `accounts.php` (58 checks), including a sign-in blocked after too many failures, every password rule, and that nobody changes their own role or status
- **Content types**: **`ContentTypeAdmin`** (making a type, saving a definition with only what differs from the theme, the rows it shows). Test `content-type-admin.php` (39). **Archives**: **`ArchiveBuilder`** (the filters an archive offers, the order, the page). Test `archive-builder.php` (30)
- **Backups**: **`BackupAdmin`** (verify, create, delete, restore with a mandatory safety snapshot and only the areas chosen, the backup before an update, the screens' data). Test `backup-admin.php` (36), which restores real archives: content put back, a page added since is gone, other areas untouched, an archive without checksums needs an acknowledgement, a damaged one restores nothing
- **Settings**: the form the settings screen sends is read in `SiteSettings::formFromPost` (tested: a ticked box is 1, an unticked one 0, a form without the robots box does not clear the rules)
- **One bug fixed on the way**: restoring a backup passed a variable that did not exist (`$theme`) to the archive check. PHP ignored the extra argument but wrote a warning into the error log on every restore
- `docs/architecture.md` lists the classes and what is left to split

## 0.1.16 — 2026-09-30 — Storage limits, system checks, and the dashboard have their own classes
- Three groups left `src/App.php` (now about 6,250 lines). **`SiteLimits`**: what the site uses against the storage limit (measured once, kept for twelve hours, adjusted by each upload and deletion), whether a file still fits, the message when it does not, the size of one upload (the site's limit, never more than the server takes), and the readers of the limits on the settings form. **`SystemStatus`**: the health checks (PHP, database, folders that must be writable, mail, disk space, the content index, scheduled backups), the one-line verdict, the PHP extensions, and the environment table of the System screen. **`DashboardData`**: what the dashboard shows each role (an editor sees only content; people, backups, logs, mail and system health need their own permission). The permission checks stay in `App`: the classes are handed what the person may do. Behaviour is unchanged: every check that passed before passes after
- New unit tests for code that had none of its own: `site-limits.php` (46 checks: measuring, the twelve-hour copy and its adjustments, an expired copy, a clock that went backwards, a damaged copy, every level at its threshold, room for one more byte, upload limits, every form reader) and `system-status.php` (33: every check in each state, the verdict, extensions, the environment, a database that cannot open, and the dashboard for a super admin, an editor, and a mixed set of capabilities)
- `docs/architecture.md` lists the classes and what is left to split

## 0.1.15 — 2026-09-30 — The Media screen has its own class
- What the Media screen does moved out of `src/App.php` (now about 6,600 lines) into **`MediaAdmin`**: which list is asked for and how the person lands back on it after an action, uploading several files at once within the storage limit and the size limit (a refused file is reported and the others are kept), saving tags and text, deleting one file (a file that content uses is only deleted after the screen asked) or many (files in use are kept and counted), adding tags in bulk (also to "all that match" the filters, not just the ticked rows), the list with where each file is used, and the page of pictures the image picker asks for. The upload size and storage checks are handed to it, so it does not know how they are measured. A small file-name cleaner only the old delete form used went with it. Behaviour is unchanged: every check that passed before passes after
- New unit test `media-admin.php` (46 checks) that uploads real files into a temporary library: the list asked for and kept, single and multiple uploads, a refused type, no room, the size limit, tags and text, deleting with and without the confirmation, bulk actions with files in use, the filters, paging, and the picker
- `docs/architecture.md` lists the class and what is left to split

## 0.1.14 — 2026-09-30 — Translations have their own classes
- Three groups of code left `src/App.php` (now about 6,940 lines). **`ThemeStrings`**: the theme's words as the Translations screen edits them (what is shown for a language, what a submitted form keeps or drops: a value equal to the theme's, a ticked reset, and menu labels are never overrides; an emptied override file is removed). **`EntryTranslations`**: the translations of an entry as the admin lists them (which languages each entry of a list also exists in, and one entry's row per language with a link to edit or to start that translation, matched by `translation_id` or, for older entries, by address). **`LanguageAlternates`**: the other languages of a public page (the language switcher's links, and the `hreflang` addresses of an entry, a content type's list, and a category or tag page). Behaviour is unchanged: every check that passed before passes after
- Three one-line wrappers in `App` that only called the content editor were removed; the callers use it directly
- New unit test `translations.php` (40 checks): overrides written, reset, and left alone; entries matched by id, by address, and at different addresses; the switcher and `hreflang` for pages, the home page, posts, a type's list, and tags, including drafts and languages with no translation (which show the default language's entry, so they are listed)
- `docs/architecture.md` lists the classes and what is left to split

## 0.1.13 — 2026-09-30 — Redirects have their own classes
- What the Redirects screen does moved out of `src/App.php` (now about 7,200 lines) into two classes. **`RedirectAdmin`**: checking and saving a redirect typed in the form (a duplicate address, an address that already has a page, the repository's checks), switching one on or off, deleting one or several, importing a pasted list (comma, tab, arrow, or space; 301 or 302; at most 500 lines; the lines that cannot be used are reported with their line number and reason), the list of addresses visitors asked for that do not exist with the closest existing address for each, describing each redirect for the list (its target exists, is a chain, a loop, or missing; a page hides it), and which permanent redirects are ready for the links in content to be pointed at their targets. **`PublicPaths`**: which paths lead to a real page, the list of every published address, the closest address to one that was missed, and how a pasted address of the site itself becomes a path. The delete screen uses `PublicPaths` too. Behaviour is unchanged: every check that passed before passes after
- New unit test `redirect-admin.php` (61 checks) for what had none of its own: which addresses exist (home, pages in each language, drafts, posts, tags, the sitemap), suggestions for a typo, pasted addresses, each action with its result and log entry, an import with good and bad lines, the 500-line limit, and the states of the list
- `docs/architecture.md` lists the classes and what is left to split

## 0.1.12 — 2026-09-30 — Taxonomies, rebuilt
- **A new Taxonomies screen**, laid out like the term managers of modern CMSs. A switcher at the top moves between Categories and Tags (each shows how many terms it has). Inside, two tabs: **Terms** and **Settings and pages**
- **Terms** is a list, not a grid of inputs: the name (the other languages under it, with a "not translated" note where one is missing), the public page address (a link to the page), and how many entries are filed under it, split by content type, each a link to the content list already narrowed to that term. You can **search**, **add** and **edit** a term in a dialog (a name and an optional description for every language, and the page address, with a note that the old address keeps working when it changes), **remove** one or several at once, **reorder** (drag the handle, or the arrow buttons for keyboard and touch), and **sort A–Z**. Removals wait for Save and can be undone (a term removed by mistake is one click away, and the row says how many entries still use it); rows that are new or changed are marked; the bar at the bottom says "Unsaved changes", and leaving the page with unsaved changes asks first
- **Descriptions**: a term can have a short text in each language. The term's page shows it under the title, unless the taxonomy's own subtitle is set (`term_description` is also given to the theme's template)
- **The content list can be narrowed to a term** (`/admin/content?type=posts&taxonomy=tags&term=design`, which is where the entry counts lead): a chip says what it is filtered by, with a way to remove it and a link back to Taxonomies. An unknown term or taxonomy is ignored
- The name and the layout of the pages moved to the second tab; their fields, and the fields of the terms, are the ones the server has always read, so nothing about saving or about addresses, redirects and menu links changed
- **Code**: what the screen does with a submitted form (reading the rows, saving terms and layout, the redirects and menu updates for a moved address, counting the entries under each term in one pass) moved out of `src/App.php` into **`TaxonomyEditor`** (`App.php` is now about 7,400 lines). New unit test `taxonomy-editor.php` (17 checks), the terms unit test grew from the descriptions (49 in all), and the HTTP test grew to 72 (the new screen, the content-list filter, descriptions on the public page, and that a form without description boxes leaves them alone)
- **Accessibility**: the screen was scanned with axe-core in light and dark mode, in every state (list, some rows selected, one removed, the dialog open, the settings tab) and has no violations. The small dark-mode gaps it needed (blue text and borders of the selection bar) are in `app.css`

## 0.1.11 — 2026-09-30 — Taking backups has its own class
- The scheduling and the making of backups moved out of `src/App.php` into **`BackupManager`** (about 330 lines; `App.php` is now about 7,400): when a scheduled backup is due (and the lock that lets only one request run it), a full or database-only snapshot with local retention and the optional upload to remote storage, the run history, the notification, the words and levels for a result, the remote connection test, and the status line of the system check. The screens that ask for backups, the download, and the restore stay in `App`. Behaviour is unchanged: every check that passed before passes after, including the browser-level ones
- New unit test `backup-manager.php` (40 checks) for code that had none: every schedule against its interval, the result wording, a real snapshot on a small test site (name, reason, version, recorded size), local retention (a safety snapshot before a restore never deletes and is never uploaded), remote upload with a stand-in storage (success with object and pruned count, failure as a warning that keeps the archive), one notification per outcome and no repeats, the scheduled run (off, unknown schedule, due, just ran, another request holding the lock), and the overdue status
- `docs/architecture.md` lists the class and what is left to split

## 0.1.10 — 2026-09-30 — The site settings have their own class
- Reading, defaults, the values the settings form shows, and saving a submitted form moved out of `src/App.php` into **`SiteSettings`** (about 500 lines; `App.php` is now about 7,700). Behaviour is unchanged: every check that passed before passes after, including the browser-level ones. It covers the settings stored in the system database (and the old `content/settings/site.yaml`, read once), the checks on languages, menu locations, backup schedule and remote storage, updates, the robots box, and the limits, and the secrets rule (they never go back to the browser; a blank input keeps the stored one; only "remove" clears it)
- New unit test `site-settings.php` (39 checks) for what had none: the old file read once, defaults, blank and invalid values falling back, list and slug clean-up, the port as a number, secrets kept, replaced or cleared, a form without the robots box leaving the rules alone, and no database meaning nothing is saved
- `docs/architecture.md` lists the class and what is left to split

## 0.1.9 — 2026-09-30 — App.php is smaller: five groups of code have their own classes
- `src/App.php` went from about 9,800 to 8,200 lines. Behaviour is unchanged (every check that passed before passes after, including the browser-level tests); what moved: **`Menus`** (the menu files, checking, nesting from the admin form, theme locations, labels, the active item; 605 lines), **`ContentCsv`** (the CSV export and the two-step import with backups and rollback; 750 lines), **`StructuredData`** (the JSON-LD graph and its script tag), **`FormFields`** (reading form fields for the site and the editor, next to the code that already cleaned them on the way in), and two small shared helpers, **`ArrayPath`** and `Format::list` / `Format::commaList`, which replace private copies
- Each new class takes what it needs through its constructor, with closures for what can change during a request (the settings, the language's strings), so it can be used and tested on its own. Unit tests were written for them, which the code did not have: `menus.php` (40 checks), `content-csv.php` (70: reading files, every kind of preview row, applying, a stale file, a failed write, raw HTML), and `form-fields.php` (20), 130 in all
- `docs/architecture.md` lists the new classes and what is left to split

## 0.1.8 — 2026-09-30 — The "where is it used" scan is kept between visits
- Finding where each media file is used means reading every content file. That result is now kept in the system database with a **fingerprint** of what it was made from: the name, size, and time of change of every content file, and the settings texts. Opening Media only asks the file system for those facts (nothing is read), and while the fingerprint is the same the kept result is used; any edit, new page, deletion, or settings change makes it differ, so the answer is never out of date and nothing has to be cleared by hand. On a test site of 4,000 content files the check takes about 15 ms instead of about 100 ms, and with 20,000 files about 80 ms instead of about 550 ms (with the files already in the operating system's cache; a slow disk gains more)
- A kept copy that is damaged, from another format, or missing its map is ignored and made again; a result over 4 MB is not kept. New test `media_usage_cache_test.py` (17 checks) proves the kept result is really the one used (by planting a false one), and that content changes, a page letting go of a file, a file deleted by hand, and a settings change each bring the real answer back

## 0.1.7 — 2026-09-30 — Keep paths out of search engines' reach (robots.txt)
- **Settings > General > Search engines**: a box for paths crawlers should not visit, one per line (`/private/`, `/thank-you`, `/*.pdf$`). They become `Disallow` lines in `/robots.txt`, between `Allow: /` and the sitemap. With nothing listed the file is exactly what it was before. A line typed as a whole rule (`Disallow: /x`) is accepted; comments, full addresses, paths with spaces, and anything that is not a path are dropped, duplicates are removed, and at most 100 rules of 200 characters are kept, so nothing typed can add a line of its own to the file. A rule of `/` closes the whole site to crawlers (useful for a staging copy). The text says that robots.txt only asks well-behaved crawlers to stay away and is not protection, and points to the per-page "No index" setting for keeping a page out of results
- The file is written by a small class (`src/RobotsTxt.php`), with unit tests (19) and an HTTP test (19): the default file, saving, checking, that a form sent without the box does not clear the rules, and that only who may change settings can

## 0.1.6 — 2026-09-30 — Fuller structured data for search engines
- **Posts and projects**: a post is a `BlogPosting` and a project is now an `Article` (before, projects had none). Each names its **author** (the person typed in the editor; before, it was always the organization), the **date published** (a date that the YAML reader had turned into a Unix time was ignored before, so posts written that way had no date), the date modified, the summary, and a **picture**: the entry's main image, then its SEO share image, then the first picture in its blocks, then the site's default share image, always as a full address. The headline is cut at 110 characters, which search engines require
- **Every other page** is a `WebPage` (name, address, language, summary) that points to the site
- The **organization** carries a contact point when the Footer has a phone number or an email
- The home page keeps its `WebSite` with the site search action, per language, and the search page it points at is checked by the tests. Text typed in the admin cannot end the script tag (checked with a title and an author made of markup)
- New test `seo_jsonld_test.py` (31 checks)

## 0.1.5 — 2026-09-30 — The admin passes an accessibility audit
- Every admin screen and every state that needs a click (the icon and image pickers, confirmation dialogs, messages in the bottom bar, the phone sidebar, the block editor with every block open, each tab of the editor, Settings, and Theme) was scanned with axe-core in light mode, dark mode, and at phone width. It found real problems, all fixed; the scan now reports none. Details and how to repeat it: `docs/admin-accessibility.md`
- **Muted text was too pale**: the grey of helper text, table headers, and labels was 2.6:1 on white (4.5:1 is the minimum), and several other greys, the green and orange text, and some dark-mode greys were also short. The four Tailwind shades involved are nudged in `tailwind.config.js` (the markup is unchanged), the dark-mode shades are lightened, a few dark-mode gaps are filled (translucent panels, delete buttons, message text), and a few places that used near-invisible grey for meaningful text (a missing translation, "new" in taxonomies) are readable now
- **Tab bars are real tabs** for assistive technology: roles, the panel each controls, which one is selected, one tab stop, and the arrow, Home, and End keys (the editor, Settings, and Theme each switched their tabs their own way, and none said so to a screen reader)
- **Names for controls**: the body and front matter boxes of the editor, the snippet menu, custom field rows, media checkboxes and search, taxonomy and translation fields, menu locations, and "rows per page" now have names; the empty table headers have hidden text
- **Headings**: screens went from the `h1` straight to `h3`; cards are `h2` now (the editor, Settings, user editor, lists, and empty-state notes)
- **Wide tables** that scroll sideways on a phone can be focused, so a keyboard user can scroll them
- **A message in the bottom bar** is shown to assistive technology while it is up (its Dismiss button takes focus for an error, and the layer was hidden from screen readers)
- New test `admin_a11y_test.py` keeps the parts that need no browser from slipping back: heading order, control names, tab panels, and the colour tokens

## 0.1.4 — 2026-09-30 — One image picker with search and pages
- Choosing a picture from the library is one dialog everywhere: the **main image** of an entry, the **image fields of blocks**, and now the **image settings** of the theme (logo, share image, footer background) and of content types, which had only a text box. The dialog has a **search box** (name or tag), a **tag filter**, and **pages** (24 at a time, with Previous and Next), and asks the server for one page at a time. Before, the editor page carried the first 120 pictures inside it, had no search for the main image, and could not reach the 121st picture at all
- Nothing is embedded in the editor page any more, so pages with a large library open faster. The dialog is keyboard friendly and named for screen readers. Anyone who can edit content, use Media, or change settings may use it (`/admin/media-picker`, JSON)
- New test `media_picker_test.py` (29 checks)

## 0.1.3 — 2026-09-30 — Where each media file is used
- **Media** shows, for every file, **where it is used**: "Unused", or "Used in 3 places" that opens a list of links to the pages, posts, projects, forms, menus, taxonomies, and the site and theme settings that point at it (in a list and in the grid). A file counts as used when its address appears in a content file (front matter, blocks, or text) or in the settings; it does not know about links people typed by hand elsewhere
- **Deleting a used file asks first** and names the places ("This file is used in About, Home page and 2 more"); the server refuses if it is not confirmed. **Bulk delete keeps files in use** and says how many it kept. A new **Use** filter (Any, In use, Unused) and an "N unused" link in the toolbar find the files nothing points at; with "Apply to all filtered" this cleans up every unused file at once
- The activity log records which places a deleted file was still used in. New test `media_usage_test.py` (26 checks)

## 0.1.2 — 2026-09-30 — The version is visible on GitHub
- Every time the `VERSION` file changes on `main`, a GitHub Actions workflow (`.github/workflows/release.yml`) tags it (`v0.1.2`) and publishes a **Release** whose notes are that version's entry from this changelog. The repository page now shows the latest version and the list of releases, and the README has a version badge. Until now the number lived only in the `VERSION` file, so nothing on the repository page showed it
- The site's own update check is unchanged: it compares its local `VERSION` with the `VERSION` file on the configured branch. It reports an update only when the site is older than GitHub, so a site running this very code (such as the development copy) is always "up to date"

## 0.1.1 — 2026-09-30 — Line endings, roadmap, and the Actions warnings
- Saving content from the editor now writes line breaks as LF. Browsers send a text box's line breaks as CRLF, so a page edited in the admin came out with some lines ending in CRLF and Git warned about it on every commit (and would show whole files as changed). Applies to the Markdown body and to raw front matter typed in the Advanced tab. `.gitattributes` also keeps code, docs, and tests LF on every machine, and marks fonts and images as binary
- The GitHub Actions workflow uses `actions/checkout@v7` (v4 ran on Node 20, which is being retired) and a fixed `ubuntu-24.04` runner instead of `ubuntu-latest`, which changes version on 19 October
- The roadmap is brought up to date: what has been done since it was last edited is listed, and items that were done or no longer apply (custom roles, the right utility rail, image transforms, the first theme polish list) are removed

## 2026-09-30 — A lighter repository
- The `_reference/` folder (the old PicolinoCMS code and the admin HTML templates the admin was built from, 39 MB in 5,600 files) and the unused `scripts/vendorize.py` are removed from the repository; they stay in the Git history. The working notes `docs/todo.md`, `docs/migration-plan.md` and `docs/admin-gap-list.md` and the local `.claude/` folder are no longer tracked (they are in `.gitignore`). Full backups no longer list `_reference/` as excluded, since the folder is gone

## 2026-09-30 — Works on PHP 8.1 again
- One migration in the system database was declared with the return type `null`, which only exists from PHP 8.2, so on PHP 8.1 (the stated minimum) every page failed with a fatal error. It is `void` now. Found by the new GitHub Actions run on PHP 8.1
- A test of roles left a database connection with an open write transaction, which locked the database for the rest of the run on Linux (each request waited five seconds); it closes its connection now

## 2026-09-30 — Tests run on every push
- A GitHub Actions workflow (`.github/workflows/tests.yml`) runs the whole suite (PHP unit checks and the HTTP tests) on PHP 8.1, 8.3 and 8.5 for every push to `main` and every pull request. The README's Tests badge is now the live result of that workflow

## 2026-09-30 — The storage size is measured every 12 hours
- Adding up every file in uploads, content and the system folder took about a minute on a large site, and it ran on the first admin page of each request that needed it. The result is now kept in the system database with the time it was measured and used for **12 hours**; after that the next admin page measures again. Uploads and deletions in Media adjust the kept size at once, so the storage limit still holds between measurements, and a kept value that is missing, damaged, incomplete, or dated in the future is simply measured again
- **Settings > Limits > Storage** says when it was last measured, and a **Recalculate now** button (super admin only, written to the activity log) measures at once, for example after copying files in by hand. Content saved and backups taken change the size a little between measurements; the figure catches up at the next one

## 2026-09-30 — A typo in one file no longer takes the site down
- A content file whose front matter cannot be read (for example an unquoted comma inside `{ … }`) used to make **every page** of the site fail with a fatal error. Now only that file is affected: it is treated as an unpublished draft (visitors do not see it, and it is not in the sitemap), shows an **Unreadable** badge in the content list, and every admin gets one notification (per file) with the file name, what the parser said, and a link to it. The rest of the site, the admin lists, search, and the dashboard carry on
- The editor still opens such a file, with a red notice, the parser's message, and the raw front matter in the Advanced tab to correct. Saving front matter that still cannot be read writes nothing and returns to the editor with the reason (before, it was an error page). Once it reads again the page is public again and the badge is gone

## 2026-09-30 — Every message in the bottom bar
- All admin messages now use the bottom bar, including on screens with no Save button (Updates "Check status", Media, Menus, Import, Backups, and the like). Before, only screens with an action bar did; the others still showed the old boxes in the corner. On a screen without a bar, one with no buttons slides up for the message (same colours, countdown line, Dismiss, Escape, and queueing) and away again. The old corner toasts, the copy "URL copied" box, and the boxes that some screens drew themselves are gone; the last inline error boxes (Import, Backup restore) are messages too now. Explanations with their own buttons (the address-change notice, the delete page) and the permanent banners (default password, storage) stay where they are, since they are not passing messages

## 2026-09-30 — Upload limits in Settings
- **Settings > Limits > File uploads** (super admin only): the **largest file** (default 20 MB, 0 to let the server decide) and the **kinds of file allowed** as tick boxes: images, SVG drawings, documents, archives, audio, video. The page says what the server itself allows (PHP `upload_max_filesize` and `post_max_size`) and the real limit is never higher than that. The size used to be a hidden setting; a site that had set it keeps its value. A file that is too big or of an unticked kind is refused with the reason. Dangerous kinds (programs, scripts, web pages) can never be ticked, at least one kind always stays on, and changes are written to the activity log
- The **Media** screen shows the real limit and the kinds under the drop text, and its file field only offers the allowed kinds. The extra **Upload files** buttons (at the top and in the empty library) are gone, since the upload row is always in view

## 2026-09-30 — A compact upload row in Media
- The upload area of **Media** is one row instead of a tall box: a small icon with "Drop files to upload / max 20 MB per file", the file field, the tags field, and the Upload button. On a phone the fields stack. Files can be dropped anywhere on the row (it turns blue while you drag over it), where before only the file field itself took a drop. The tags field keeps its label for screen readers

## 2026-09-30 — Clearer number pills on tabs
- The small number on a tab (blocks in a page, versions in its history) has a darker grey background, so it stands out from the page; on the current tab it is a shade darker still. It is one `.tab-count` style in the stylesheet, with a dark-mode variant

## 2026-09-30 — One tab style for the whole admin
- Tabs (the content editor, Settings, Theme, Logs, Users & Roles) now look the same and match the rest of the admin: quiet grey text on a hairline, a light wash on hover, and the current tab in dark text with a 2px dark underline. Before, the colours came from three different scripts and stylesheets that fought each other (dark filled tabs, boxed white ones, and blue underlines depending on the screen). Now the look is one rule in the stylesheet, keyed on `.active` / `aria-selected` / `aria-current`, with a visible keyboard focus ring and a dark-mode variant

## 2026-09-30 — The theme has its own screen
- **Theme** moved out of Settings into its own screen under **Manage** in the admin sidebar (after Menus). Every section the theme declares is a tab (Appearance, Brand, Header, Hero Layouts, Transparent Header, Footer, Social profiles, and whatever a theme adds), with one Save for all of them; the tab you were on is kept after saving, and `admin/theme?tab=header` opens a tab directly. Same permission as Settings (`settings.manage`); changes are written to the activity log
- Settings lost its Theme tab (an old link to it lands on the new screen). Saving Settings no longer touches the theme options at all, so it cannot reset one by mistake. Choosing which theme the site uses stays in Settings > General, and menu locations stay in Settings > Menus

## 2026-09-30 — View site at the top, the version at the bottom
- In the admin sidebar the **View site** button moved to the top, beside the site name (a small button with an arrow, announced as opening a new tab), and the **FarosCMS v…** version badge moved to the bottom, above the storage bar. The badge still turns blue and links to Updates when an update is available

## 2026-09-30 — Content types, Redirects and Translations under Manage
- **Content types**, **Redirects** and **Translations** moved from the System group to **Manage** in the admin sidebar, after Taxonomies and before History, since they shape and organise the content rather than the installation. Their addresses and permissions did not change. The Content types item now also tells screen readers when it is the current page

## 2026-09-30 — The sidebar shows the site's own name
- The top of the admin sidebar no longer has the "FC" logo square. It shows the **Site name** from Settings (cut with "…" when it is long, with the full name on hover), and the version badge now reads **FarosCMS v0.1.0**. The name follows Settings, so a client's admin carries the client's name

## 2026-09-30 — Content as a section of the menu
- In the admin sidebar **Content** is now a section heading, like Manage and System. Under it, **Pages**, **Posts**, **Projects** (and any other content type) are ordinary menu items with their own icons, and **Media** moved there from Manage. The old "Content" link to the list of everything and the small indented list under it are gone (the address `admin/content` still works). Every sidebar item now also tells screen readers when it is the current page

## 2026-09-30 — Users & Roles in one section
- **Users** and **Roles** are now the two tabs of one **Users & Roles** section: one entry in the sidebar instead of two, and a tab strip at the top of each screen. Editing or adding a person keeps the Users tab and the sidebar entry current. The addresses and permissions did not change (`users.manage` for Users, `roles.manage` for Roles, both only for the super admin). A person editing only their own profile sees no tabs

## 2026-09-30 — One Logs section
- **Activity** and **Email logs** are now the two tabs of one **Logs** section: one entry in the sidebar (System group) instead of two, and a tab strip at the top of each screen to switch between them. The addresses, filters, and permissions did not change: a person who may read only one of them sees only that tab, and the sidebar entry opens the first one they may use. The top bar says "Logs" on both

## 2026-09-30 — A bottom bar you edit, and one icon picker
- **Bottom bar on phones** (Theme settings > Header): while it is on, the **hamburger button leaves the header** on phones (the bar has its own Menu button, always first), and the links beside it are a list you edit: up to four, each with an **icon**, a label, and a link (a page, a path, `tel:`, `mailto:`, or a full address). Rows can be added, removed, and moved. With an empty list the bar keeps its automatic links (call, email, and the header button). A row without a link is left out, and a link without an icon gets an arrow. On wider screens, where the bar is off, the header button stays
- **Icons are chosen from a popup of small pictures**, with a search box, instead of a list of names. It is one picker for every place an icon is chosen: the fields of blocks (Features, Contact, Banner, and any block a site adds with `type: icon`), the bottom bar, and any theme setting that declares `type: icon`. They share one library, the theme's `icons/` plus the site's `custom/icons/`, so an icon added there shows up everywhere. Works with the keyboard (arrows, Enter, Escape) and on a phone
- Theme settings can now hold **lists** (repeaters) with the same add, remove, and move controls as the block editor. New field type `icon` for `theme.yaml` and `block.yaml` (choices are the icon set). Rows left empty are not saved. Theme version 1.13.0

## 2026-09-30 — The phone menu, and an accessibility pass
- **Fixed the phone menu breaking on the new heroes.** The menu panel sat inside the header. A header that is sticky or blurred (it scrolls with the page) became the frame of the panel, and a transparent header over a dark hero handed it light-on-dark colours, so on a phone the menu showed as white text on the page behind it. The panel now sits after the header, outside it, and looks the same everywhere
- **Five ways to open the phone menu** (Theme settings > Header > Phone menu): side drawer from the left (as before, the default), side drawer from the right, full screen with large links, a sheet dropping from the top, and a sheet rising from the bottom (it has a handle and suits the bottom bar). All use the same markup, so the list, sub-menus, search, language links, and the header button are the same in each
- While the menu is open the rest of the page is **inert** (no keyboard, pointer, or screen-reader access to what is behind it), focus goes to the close button and returns to the opener, and Escape closes it. The panel is the full visible height on phones with a moving address bar
- **Accessibility scan at phone width, and with the menu open, in light and dark** (`themeAudit.pages(paths, {width: 375, menu: true})`): the home page, the blocks page, cover and steps heroes, a post, and every one of the five menu styles. What it found and what changed: the comparison table's scroll area was a second landmark with the same name as its section (now a named group); the visually hidden texts in the comparison table widened the whole page at 320 px (the table now contains them); an empty list was announced for a Cards block with nothing to show (no list is written); a title area with a photo now has a dark base, so its light text stays readable while the picture loads or if it never does, and the transparent header gets a darker top edge over a photo. Text over photos (about 30 places on the blocks page) is left to a human eye, as the tool says. Theme version 1.12.0

## 2026-09-29 — Choose how each entry opens
- **Every entry can choose its own title layout** (Default, Centered, Split, Cover, Minimal) in its editor, for pages, posts, projects, forms, and any other content type: the new card **Hero Layout** in the right column. "Follow settings" (the default) uses Theme settings > Hero Layouts and says what that currently is. Kept in the front matter as `hero_layout`
- **Transparent over an opening hero** can now be set **per content type** (Theme settings > Transparent Header: Site default, On, Off for pages, posts, projects, forms, and other types) and **per entry** (`header_transparent`, same card). Site default follows Header > Transparent over an opening hero. The header now also sits over the **title area** of a page, not only over a Hero block: room is left above the title, and over a Cover (or a Default with an image) the header text turns light. A site that already had the Header setting on will see it over title areas too; set the content type to Off to keep them solid
- The decision is made in one place, `components/hero-layout.twig`, used by the layout and the title area. Templates that show the title area set `title_header`. Theme version 1.11.0

## 2026-09-29 — Title layouts like the Hero block
- **Theme settings > Hero Layouts** (the title area of pages, posts, projects, and forms) now offers the layouts of the Hero block besides Default and Centered: **Split** (text beside the image), **Cover** (text over a full-width image, with the same two shades that keep the text readable) and **Minimal** (a large centred heading, no image). Split and Minimal get the soft palette glow of the Hero block. A Cover without an image falls back to Default. The line above the title (date, tags, categories, author) is kept in every layout
- The five templates that each carried their own copy of the title markup (page, post, project, form, sidebar) now share one component, `components/page-header.twig`, so a layout is written once. Covered by `tests/http/hero_layouts_test.py`. Theme version 1.10.0
- Removed **Theme settings > Home Sections** (show latest projects/posts and their limits). It only applied to a home page without blocks; a home page built with blocks ignored it, and the **Latest** block does the same job with more control. A home page with no blocks now shows just its title, text, and image. Values already stored are left alone and ignored

## 2026-09-29 — Hero with numbered steps
- The **Hero** block has a new layout, *Text over a full-width image, with numbered steps*: the cover hero with up to four numbered steps (a title and a short text each) under the heading and buttons, in the style of Features > Numbered steps. It works with a transparent header like the cover layout, is on the blocks showcase page, and is covered by tests. On phones the steps stack. Each step can also have a link (and link text): its title becomes the link, which covers the whole step, and a "Learn more" hint with an arrow shows under it, as in Features

## 2026-09-29 — Spacing after a cover hero
- A section right after a hero with a full-width cover image lost its top space (two sections on the same background share one gap, but the cover image is a background of its own), so the Logos block's heading touched the image. Every block after a cover hero now keeps its top space. Theme version 1.8.1

## 2026-09-29 — A storage limit, and a quieter dashboard
- **Storage limit** (Settings > Limits, super admin only, default 1 GB, 0 for none): a way to give a client a fixed amount of space and watch it. What counts is uploads, content, and the system database with its backups. The bar in the sidebar and on the dashboard shows use against the limit ("128 MB / 1 GB"), turns **orange from 80%** and **red from 90%**, and from 90% every person in the admin sees a message at the top of every page with a button to write to the super admin (a ready-made email with the site name and the figures; the super admin sees a button to change the limit instead). At 100% new uploads (the media library and a picture added while editing) are refused with the reason, while editing, saving, and backups carry on. The change is written to the activity log
- New permission `limits.manage`, held only by the super admin and never grantable, so an admin cannot lift a limit that was set for them
- Removed the **Quick actions** panel from the dashboard and the **+ New** button from the top bar

## 2026-09-29 — One title per admin page
- The page title now appears once, in the top bar, and is specific to the page ("Edit Page", "Import Pages", "History of …", "Delete “…” (EL)"). The repeated heading inside the content is gone; the description and the buttons beside it stay. The grey line under it ("FarosCMS admin / Menus") is gone too. Every admin page has exactly one `<h1>`. A screen sets its title with `{% set page_heading = … %}` after `extends`

## 2026-09-29 — System in the account menu
- **System** (health checks, scheduled tasks, environment) moved out of the sidebar into the account menu at the top right, under Settings. It only shows information, so it no longer takes a place among the things you work with

## 2026-09-29 — Roles of your own
- **Admin > Roles** can now make roles beyond Admin, Editor, and Basic user (a photographer, a translator, an intern): a name, a description, and a starting point (only signing in, or a copy of Basic user, Editor, or Admin). A new role becomes a column in the permission table, where you tick exactly what it may do; it appears in Users for giving to people, with its own badge, and can be renamed. Up to 20 per site
- The same limits as the built-in roles: signing in and the own profile stay on, and managing users, roles, and restoring backups can never be given. A role cannot be deleted while someone has it. A form that names a role that does not exist gives the person Basic user
- Permission changes to your own roles are written to the activity log with what was added and removed
- The permission table now also ignores a role that was created in another window after the page was opened, instead of clearing it

## 2026-09-29 — Messages take over the action bar
- On every screen with the bottom action bar, messages (saved, warnings, errors) no longer appear as separate boxes: the bar turns into the message. The buttons slide up and away, the message comes up from below, and the bar takes its colour (green, amber, red) with a thin countdown line. It goes back by itself after three seconds (longer only for a long message); an error stays until it is dismissed (Dismiss or Escape). Several messages show one after another. Screen readers get the message through a live region, and with reduced motion there is no movement. Screens without a bar keep the small box at the bottom right

## 2026-09-29 — A fixed action bar, and two new blocks
- **Save and its companions stay at the bottom of the window** on every screen with a form to save: content editor (Preview, Delete, Save), Settings (Discard, Save), content types, roles, menus, new menu, taxonomies, users, and translations. One shared bar (`partials/action-bar.twig`) sits to the right of the sidebar on wide screens and across the window on phones, so nothing has to be found at the top of a long page. Notifications moved above it
- New block **Comparison table** (`compare`): up to four columns, one of them highlightable with a badge and a button, up to 30 rows with group headings; `yes`/`no` become a check or a cross with text for screen readers. A real table in a named, focusable, scrolling region. Lines and striped variants
- New block **Before and after** (`before-after`): a slider you drag or move with the arrow keys (a native range input laid over the picture), or the two pictures side by side; without JavaScript they sit side by side. Labels, shape, and caption are editable
- Both blocks have ready-made sections, are on the blocks showcase page, and are covered by tests. Theme version 1.8.0

## 2026-09-29 — Layouts per taxonomy, links after an address change, and deleting with a redirect
- **Each taxonomy has its own page layout** (Admin > Taxonomies, "How its pages look"): the same choices a content type has (layout, columns, order, items per page, what shows on each entry, page title and subtitle, filters from other taxonomies) plus which content types are listed, so categories can be a magazine and tags a plain list. `{term}` in the title or subtitle stands for the term's name. Category and tag pages are now paged, filterable, and list entries of several types newest first. The archive form is shared with Content types
- **Term addresses are automatic**: a new category or tag gets its address from its name, with Greek converted to Latin (`Ελληνική κουζίνα` → `elliniki-kouzina`). Changing an address leaves a permanent redirect in every language and updates menu links; entries keep referring to the term by its id, which never changes. Removing a term that entries still use warns how many. The terms table shows how many entries use each term
- **Links inside content follow an address change**: after an address changes, the editor is told how many links in other content still use the old one, and *Review and update* points them at the new address (text, HTML, and block buttons; full addresses of the site and anchors and query strings are kept). Admin > Redirects has a Links column for every permanent redirect and the same review screen. Only the address in the text changes, earlier versions stay in the history, and menus and theme settings are not touched
- **Deleting a public entry asks where visitors should go**: nowhere, the list of its type, the home page, or any address (on the site or another website), which becomes a permanent redirect; the page also shows how many links elsewhere point to it. Drafts are deleted as before. Bulk delete now keeps the deleted text in the history, which it did not before, and says how many public entries went
- New `Taxonomies` and `LinkScanner` classes; taxonomy storage moved out of `App.php`

## 2026-09-29 — Tests, a smaller App.php, and revision history
- **History** (Admin > History, and a History tab in the editor): every save, import, restore, and delete keeps the whole text, so an earlier version can be compared line by line ("what this version changed" or "if you restore it") and brought back. Deleted items are listed and can be brought back exactly as they were. The latest 50 versions of each item are kept, and deleted items for 180 days
- A file changed outside the editor (by hand or through git) is kept as its own version before the next save overwrites it, and the first save of an item that existed before history began keeps what was there
- History follows an item when its address changes, in every language that moves with it
- Restoring passes the same raw HTML rule as saving: someone who may not add HTML gets any HTML that is not already in the current file shown as text. Forms are visible in history only to people who may manage forms
- Content saving moved out of `App.php` into `ContentEditor`, with `HtmlGuard`, `FormFields`, `ContentPaths`, and `FrontMatter` alongside it; `App.php` is about 500 lines shorter and behaves the same (25 public pages compared before and after)
- **Test suite**: `tests/run.sh` runs 660 checks (PHP unit checks, and HTTP tests of the editor role, roles, import, redirects, saving every field, and history) against a temporary copy of the site with fixtures; `tests/README.md` explains what is covered. `scripts/check-blocks.php` validates a site's blocks

## 2026-09-29 — Web addresses and redirects
- New content gets its address from the title, with Greek converted to Latin by the ELOT rules (`ου` → `ou`, `μπ` → `b`, `ευ` → `ev`/`ef`, …); the editor shows it live and nobody types a slug. A title that is already used gets `-2`, and a page cannot take a word the site uses itself (`admin`, `search`, a content type, a language code). Before, saving a new item with a used address silently overwrote the other one
- Changing an address is a deliberate step ("Change" beside the address): the old address becomes a permanent (301) redirect, the other languages can move with it, menu links follow, and redirects that already pointed at the old address are repointed so nobody goes through a chain. The home page and forms keep their address. Drafts that were never public leave no redirect
- New screen **Admin > Redirects** (permission `redirects.manage`, admin and super admin by default): every redirect with its visits, whether the target still exists, and whether a page already sits at the old address; add, edit, turn off, delete, bulk add from a list, filter by origin or use. A pasted full address of this site becomes a path
- **Not found** tab: addresses visitors asked for that do not exist, most asked first, with the referring site and a suggested page; one click makes a redirect. Files and probes (`.php`, `/uploads/`) and POST requests are not recorded, and the list is capped
- Redirects keep the query string, are case-insensitive, stop after six hops, and treat a loop as Not found. Targets are paths on this site or `http(s)` addresses only
- `scripts/check-slugs.php` checks the conversion and the redirect store

## 2026-09-29 — Permissions per role
- New screen **Admin > Roles** (super admin only): a matrix of every permission against Admin, Editor, and Basic user, with a description and a Sensitive or Critical label on the ones that can expose personal data or change the site itself; switching one of those on asks for confirmation
- Changes apply on the person's next click, are stored in the system database (`role_permissions`, only for roles that differ from the built-in set), are written to the activity log with what was added and removed, and can be undone per role with "Reset"
- Never switchable: the super admin's own permissions, and managing users, roles, and restoring backups; sign-in and editing one's own profile are always on for every role
- Importing content from CSV now follows the raw HTML rule, so granting import does not open a way around it
- `scripts/check-permissions.php` also checks custom permissions

## 2026-09-29 — Editor role
- New role **Editor**: writes, edits, publishes, and deletes pages, posts, and projects, and manages media, categories, and tags. It cannot open forms, menus, settings, content types, translations, users, logs, backups, updates, or import/export, and it gets a content-only dashboard without system figures or notifications
- Raw HTML is an administrator privilege: an editor's HTML is shown as plain text (with a notice), while HTML an administrator placed in a page stays intact when an editor saves it; this covers the text, block Markdown fields, and raw front matter
- Markdown links with script addresses (`javascript:`) lose their address for everyone
- Admin actions with no explicit permission are now administrator-only instead of open to anyone who can edit content
- Users screens list all roles with descriptions; new users default to Editor, and an unknown or missing role can no longer turn into Admin
- Refused requests for forms are written to the activity log

## 2026-09-29 — Demo content, accessibility pass, and developer guide (phase 7)
- Demo content: Services, Design & Build, Project Management, Careers, and FAQ are built from blocks (pricing, tabs, timeline, FAQ, cards) in Greek and English; Privacy, Terms, and Cookies use the sidebar template with a contents list; posts and projects are full articles and case studies with results, gallery, and a quote; project excerpts describe web work for each client
- Accessibility (checked with axe-core on every page in light and dark, plus the mobile menu, image and video viewers, and open FAQ): blocks without a heading give their items `<h2>`; contact details are a real list; the slider follows the WAI-ARIA carousel pattern (no duplicate landmark); submenus close with Escape; the sidebar layout no longer widens on phones
- Markdown tables are supported and scroll in a keyboard-focusable box on narrow screens
- Sites can add their own page templates in `custom/page-templates.yaml`
- `docs/theme-developer-guide.md` (recipes, quality checklist, troubleshooting) and `scripts/theme-audit.js` (axe-core scan, 320 px reflow, palette contrast)
- Theme version 1.7.0

## 2026-09-29 — Content types with declared fields (phase 6)
- Content types: definitions in `themes/default/content-types/` (projects and posts ship with one) and `custom/content-types/`, merged per field; fields use the same schema as theme settings and blocks, plus a new `date` type
- Admin > Content types: create a type, set its title and archive layout, and add, reuse, or retire fields; the site's file records only differences from the theme
- Editor: a "<Type> details" tab with an input per declared field, values stored under `custom_fields` (existing content keeps working)
- Pages: declared fields appear as a fact sheet on the item's page and, where marked, on its card; the project page no longer hard-codes client, location, and duration
- Archives: any of the eight Latest-content layouts, ordering (including by a declared field), pagination, and filters from taxonomies and select fields; filtered pages are `noindex`, paginated pages have their own canonical URL; category and tag pages use the same layout
- The demo projects gain a sector (a filter) and a year

## 2026-09-28 — Dynamic and interactive blocks (phase 5)
- New blocks: latest content (8 layouts from a minimal text list to a magazine, optional category or tag filter), video (large viewer by default, YouTube, Vimeo, or a file, nothing loaded until played), slider, pricing, tabs, and banner (dismissible)
- Ready-made sections: magazine posts, project tiles, video, plans and pricing, services in tabs
- Icons: play, pause, chevrons, info, megaphone, x
- Dynamic blocks with nothing to show (no matching content, no valid video) render nothing instead of an empty section
- Theme version 1.5.0; the showcase page includes every new block and variant

## 2026-09-28 — Page templates and ready-made sections (phase 4)
- Page templates: Standard, Landing (no title header, blocks only), and With sidebar ("On this page" contents, related pages from the main menu, contact card from Theme settings > Sidebar template); chosen per page in the editor's Publish panel
- Ready-made sections: 8 section presets and 5 page layouts (company home, service, about, contact, campaign landing) in Greek and English; page layouts can replace or follow existing blocks and set their suggested template
- Saved sections: tick blocks in the editor and save them as a reusable section in `custom/presets/` (kept across updates and in backups); delete from the picker
- Hero: the split layout without an image uses one wide column
- Demo: the Workplace Strategy pages use the sidebar template

## 2026-09-28 — Block editor, second block family, header and footer options (phase 3)
- Admin: Blocks tab in the editor with a block picker, move, duplicate, hide, remove with undo, schema-generated fields (including repeaters, Markdown, and image fields with a media library picker); the server re-checks values and stores only non-default ones; existing blocks are kept when the editor cannot load
- Blocks: gallery (grid, masonry, strip, accessible viewer), team, timeline, contact (details with an optional form), and map (OpenStreetMap, loaded on request by default); demo About and Contact pages use them
- Blocks: optional `block.js` per block, bundled and deferred like block CSS; new `decimal` field type
- Header: classic, centered, minimal, and stacked layouts; transparent over an opening hero; sticky modes; CTA button; top bar; bottom action bar on phones
- Footer: columns, one-row, and centered layouts
- Fonts: Inter is self-hosted with the theme (Latin and Greek subsets, preloaded per language, no third-party requests); new "System fonts" option
- Fixes: Greek initials drop the accent (ΑΡ, not ΆΡ); timeline steps wrap instead of scrolling

## 2026-09-28 — Design system and first block family (phase 2)
- Blocks: pages and posts can list `blocks:` in front matter; 12 blocks (hero, content, text, text-image, features, stats, testimonials, logos, faq, cta, cards, form) with variants, background tones, and spacing; values are checked against each block's `block.yaml`
- Blocks: an opening hero becomes the page title; block CSS loads only where used, bundled into one request per page; a hidden `/blocks` showcase page shows every block and variant
- Design system: new `site.css` with tokens for palette (six palettes, light and dark), fonts, and corner shape (new setting); the palette and font settings now change the site; dark mode follows the system without a flash
- Images: `image()` renders width/height, WebP srcset, lazy or high-priority loading; variants are generated on first request under `/uploads/_v/`, excluded from backups, and removed with the media item
- Media: default alt text per image (Admin > Media), used when a page does not give its own
- Accessibility: skip link, visible focus, reduced motion, accessible mobile menu (dialog, focus handling, Escape), one link per card, labelled form controls with linked errors, correct heading levels in templates and demo content; checked for WCAG AA contrast in all palettes
- SEO: page titles with the site name, Open Graph type/site/locale/image, Twitter cards, share-image fallbacks, and a JSON-LD graph (Organization, WebSite, BlogPosting, BreadcrumbList, FAQPage)
- Theme settings: Brand (logo, default share image) and Social profiles; footer social icons show only when set
- Admin: saving a page keeps its `blocks:` intact (it was previously turned into text custom fields)
- Local development: run `php -S 127.0.0.1:8087 -t public public/index.php` so generated files work as on Apache/nginx; the nginx example in `docs/security.md` now falls back to `index.php`
- Demo content: home pages rebuilt with blocks; English projects pointed to an existing image; post headings start at h2

## 2026-09-28 — Theme foundation (phase 1)
- Theme: `themes/default` is reorganised into `layouts/`, `templates/`, `components/`, and `assets/`, with a `theme.yaml` manifest; rendered pages are unchanged
- Theme: the admin Theme tab is generated from the manifest, and stored theme settings are checked against it on every request (new fields get defaults, invalid values fall back)
- Theme: theme CSS/JS are served from outside `public/` at `/_themes/default/…` with versioned, long-lived caching; the inline theme script moved to `assets/js/site.js`
- Update safety: new `custom/` folder for site-specific CSS/JS, template overrides (by path or by extending `@theme/…`), and string overrides; updates never touch it
- Update safety: Admin > Translations stores only changed strings in `custom/lang/<lang>.yaml` instead of rewriting the theme's language files, with a per-string reset
- Backups: `custom/` is a restore area ("Site customizations") replacing "Theme translations"; restoring an area that did not exist before can now be rolled back cleanly
- Docs: `docs/theming.md` describes the theme contract and the compatibility rules for theme changes

## 2026-09-28
- Remote backups: S3-compatible upload (streamed, not loaded into memory), connection test, and retention pruning limited to FarosCMS backup archives
- A failed remote upload no longer marks the local snapshot as failed; scheduled backups advance and the run is recorded as a warning
- Theme settings are edited through a form (palette, font, hero layouts, home sections, footer) that matches the default theme options
- Site/theme settings live in SQLite; legacy `content/settings/*.yaml` files are still imported once on upgrade
- Development-only folders (`_reference/`, `node_modules/`) are excluded from full snapshots
- Security: CSRF protection on all admin forms, POST-only sign-out, hardened session cookies with id rotation, and immediate effect of user deactivation/role changes
- Security: failed sign-in throttling, masked settings secrets, upload type allowlist with SVG script checks, and security response headers
- Security: admin banner and notification while the shipped default password is still in use
- Backups: every archive carries a SHA-256 manifest and a consistent `VACUUM INTO` database copy; new Verify action
- Backups: superadmin restore of content, uploads, translations, and the system database with verification, mandatory safety snapshot, staged swap, and automatic rollback
- Updates: verified pre-update backup action and preflight gate; safe update design documented in `docs/update-workflow.md`
- Forms: standalone `/admin/forms` module with submission counts, shortcode copy, language versions, filters, and sorting
- Forms: submissions browser with search, language/date filters, pagination, detail panel, reply-by-email, and single/bulk delete
- Admin UI: shared macros (`partials/ui.twig`), one toast placement with auto-hide, Filters buttons with an active dot, sortable tables, confirmation modal instead of `confirm()`, and consistent status badges
- Admin CSS: Tailwind is compiled locally (`npm run build:css`) instead of loading the runtime CDN
- Removed dead code: unused legacy file-upload, menu-translation, and YAML helper methods, the unreachable `files.twig`, and two unreferenced stylesheets
- System: `/admin/system` page with health checks, scheduled tasks, PHP extensions, environment, and content index status/rebuild
- Admin search across all content via the SQLite content index (header search box)
- Email: SMTP/SES sending moved to `Mailer`; SMTP now checks the server's answer after DATA, MIME-encodes non-ASCII subjects and sender names, strips CR/LF from headers, and uses socket timeouts; SES without cURL no longer reports HTTP errors as success
- Content list: search and status filters, language pills, and bulk publish/draft/delete (the home page stays protected)
- Fix: CSV export/import no longer emits PHP 8.4+ `fputcsv`/`fgetcsv` deprecation output into the file
- Updates: remote status is cached in SQLite and refreshed every 12 hours; a notification appears once per new release, and the sidebar version badge and dashboard show when an update is available

## 2026-03-01
- Media/files consolidation completed:
  - `Files` is now unified into `Media Library` (single source of truth)
  - `/admin/files` now redirects to `/admin/media?type=document&view=list`
  - sidebar `Files` entry removed to avoid duplicate management flows
- Media indexing expanded to include legacy `/uploads/files` assets in the unified media registry
- Media admin actions aligned with UOP icon style (save tags, open/view, copy URL, delete, file placeholder icon)
- Media list/thumb controls aligned with UOP behavior:
  - explicit `Filters` toggle button
  - `List` / `Thumbnails` state buttons
  - bulk actions panel appears only when at least one image is selected
- Media thumbs card overflow/layout fixes applied (`min-w-0`, constrained preview/tag row)
- Content editor `Main image` tab upgraded to UOP-like workflow:
  - open in-tab media picker with existing library images
  - choose image to set `main_image` URL directly
  - upload new image from edit screen (`main_image_upload`) and auto-assign
  - clear image action + live preview sync
  - edit form switched to multipart submit to support direct media upload
- Admin shell navigation refreshed:
  - left sidebar switched to fixed-position UOP-like dark navigation style
  - left sidebar bottom actions remain pinned and no longer move with page content scroll
  - sidebar typography compacted and site tagline removed from header block
- Added fixed right utility rail (white background) with icon-only actions:
  - `Translations`, `Settings`, `Logout`
  - replaced temporary off-canvas quick-actions drawer with persistent rail

## 2026-02-14
- Default theme structure simplified to a clean CSS/Twig baseline for faster iteration
- Desktop navigation rebuilt and stabilized:
  - multi-level dropdown behavior with delayed hide
  - active link + active trail state support
  - right-aligned nav with search icon, language switcher, and mode toggle
- Mobile navigation implemented for widths below `780px`:
  - hamburger trigger in header
  - left off-canvas drawer (`~300px`) with smooth slide animation
  - close button, overlay close, ESC close, and auto-close on route change
  - accordion support for nested menu levels
  - mobile social icon section
- Header sticky behavior added:
  - appears after scroll threshold (`200px`)
  - smooth slide-down reveal
  - layout spacer handling to avoid content jump
- Footer refined:
  - footer social icons fixed and decoupled from off-canvas icon classes
  - full-width outer footer shell + constrained inner footer container
  - optional footer background color/image support via theme settings
- Hero/content layout standardized across theme:
  - full-width hero + constrained inner container for all `single-*`
  - same hero structure applied to archives, search, and 404
  - search input moved into hero area; results-only body section
- Added selectable hero variants for single templates via theme settings:
  - `default` (existing hero behavior)
  - `centered` (editorial-style centered heading/meta with media block)
  - per-content-type assignment (`pages`, `posts`, `projects`, `forms`) through `theme_settings.hero_layouts`
- Centered hero refinements:
  - removed divider line and top body gap under centered hero
  - matched image centering and spacing behavior
- Typography/spacing tuning:
  - increased `.single-body` reading size/line-height
  - removed custom `.prose-block` grid gap to rely on natural element flow
  - adjusted hero/body paddings based on visual feedback

## 2026-02-09
- Taxonomies moved to dedicated admin section (`/admin/taxonomies`) with centralized term management
- Content editor now has a separate `Taxonomies` tab with checkbox term selection (no free-text tags/categories)
- Taxonomy model now uses stable term IDs + localized labels/slugs for translation-safe archives
- Taxonomy rendering updated in theme (`taxonomy_url`, `taxonomy_label`) for translated term output
- Added full bilingual starter content set (EL/EN): core pages, service pages, legal pages, posts, and projects
- Main and footer menus updated to production-style starter structure
- Navigation changed from `Insights` to `News` category archive (`/category/news`)
- Added bilingual `contact` form content type with localized fields, submit labels, success messages, and notifications
- Embedded contact form in both contact pages using shortcode (`[form slug=\"contact\"]`)
- Menus refactored to single-file-per-menu definitions (removed language-split menu files)
- Menu editor refactored to one unified screen with inline multilingual labels per item (`label_key` + `Label EL/EN`)
- Menu namespace convention applied: `nav.main.*` for main navigation and `nav.footer.*` for footer navigation
- Admin Translations screen now hides all `nav.*` keys and preserves them on save to avoid accidental overwrite
- Theme header fallback keys updated to `nav.main.*`
- Menu labels now managed directly in Menu edit (per-language columns) instead of through Admin Translations
- Contact form shortcode rendering hardened: HTML-entity-safe shortcode parsing + language fallback when resolving forms
- Added `Settings -> Backup` tab with local snapshot management (create now, retention, download list)
- Added automatic local backup scheduling (`daily` / `weekly` / `monthly`) with last-run tracking
- Backup snapshots now stored in `storage/backups` as full-site zip archives with exclusions for runtime/system paths
- Removed Google Drive/rclone backup integration for now (including UI/actions and snapshot upload button)
- Backup UX cleanup: checkbox is the single enable/disable control; schedule dropdown no longer includes `Disabled`

## 2026-02-08
- Forms system: form builder UI, form rendering, and submissions storage
- Admin submissions tab with CSV export (filename includes site + form title)
- Notifications + auto-reply (optional submission copy)
- SMTP/AWS SES email drivers + SMTP settings tab with test email
- Settings UI reorganized into tabs (Basics/Menus/APIs/SMTP/Advanced)
- Forms: translatable validation/rate-limit error messages via theme language files
- Forms: per-form submit button label (`submit_label`) with fallback to translated `form.submit`
- Forms: per-form success message kept as unique form-level setting
- Content CSV export for all content types except forms (all languages, site/type/lang metadata)
- Content CSV import flow added (with import backups + conflict handling)
- Menus moved to dedicated admin section + settings now keep menu location mapping only
- Menus translation model aligned with content (`translation_id` linking + create/edit translation flow)
- Menus now support nested navigation up to 3 levels (admin + frontend rendering)
- Default main menu includes sample nested items (2nd/3rd level) for review
- Menus list now shows translation language availability in `Lang` column (muted indicators)
- Menu edit actions aligned with content editor layout (save/delete at top-right)
- Theme menus: active link highlighting + active parent trail for nested navigation
- Theme menus: state classes (`is-active`, `is-trail`) and top-level trail styling
- Theme menus: generic recursive macro for rendering any mapped menu location
- Admin content type detection hardened to ignore hidden/system content folders

## 2026-02-07
- Files manager (admin) with uploads to `/public/uploads/files`
- Images now stored in `/public/uploads/images` with migration + content URL rewrite
- File/media URL copy-to-clipboard UX (inline toast + focus styling)
- Media UI: delete link in metadata and smaller preview
- Markdown toolbar for editor (headings, formatting, lists, code, image, snippets)
- Added default 404 template + styling

## 2026-02-06
- Navigation builder (menus in settings + dynamic header)
- SEO helpers (dynamic `sitemap.xml`, `robots.txt`, canonical URLs)
- SEO: Open Graph fields + output, `seo.noindex` with admin toggle, and `hreflang` alternates
- Admin UX: clean defaults for new content (no SEO placeholders)
- Admin UX: translations editor for theme strings
- Admin UX: delete content (with home page protection)
- Admin UX: sidebar content types + active highlighting
- Admin UX: settings form inputs + Advanced YAML toggle + language defaults
- Admin UX: edit screen tabs (Basics/Media/SEO/Custom/Translations/Advanced)
- Admin UX: non-index pill + main-image indicator in lists (with preview tooltip)
- Admin UX: translations tab + translation_id linking (slug fallback)
- Admin UX: table-based list layout + language indicators
- Media uploads + asset manager (admin)
- Main image field for all content types
- Tag/category archives + date format setting
- Taxonomy archive template hierarchy (archive-tag/category)
- Custom fields UI (namespaced `custom_fields`)
- Excerpt field (replaces summary)
- Language defaults switched to Greek; content files realigned
