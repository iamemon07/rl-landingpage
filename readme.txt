=== RemitLand Site ===
Requires at least: 6.0
Requires PHP: 7.4
Stable tag: 2.7.62
License: GPLv2 or later

Puts the RemitLand website (homepage and every page, the new design) on this WordPress site, exactly as designed, with live rates from the RemitLand Rates plugin.

== How to use ==
1. Make sure RemitLand Rates is installed and active, and that Settings → RemitLand Rates points to the live CRM.
   Sign In and Open Account go to the App address in Settings → RemitLand Bank Notes (or RLS_APP_URL in wp-config.php); empty, they go to the Contact page.
   Bank Notes rates and order limits come from the API address in Settings → RemitLand Bank Notes (or RLBN_API_BASE in wp-config.php); there is no built-in address.
2. Plugins → Add New → Upload Plugin → choose remitland-site.zip → Install. If RemitLand Site is already installed, choose "Replace current with uploaded".
3. Activate (a fresh install) or open any dashboard page (an update). The site goes live right away: every page is published with the design and the homepage becomes the front page.
4. RemitLand Site → Pages lists every page with its address, and shows whether live rates are connected.
5. Changed your mind? "Undo: restore the previous site" (or deactivating the plugin) puts everything back exactly as it was.

== Live rates ==
* The RemitLand Rates plugin talks to the CRM and keeps the token. This plugin only reads from it: on the server for the first paint, then in the browser through the site's own route (/wp-json/remitland-site/v1/rates; Bank Notes live, Online FX up to 10 seconds old) on every page load, every minute and when a visitor clicks the refresh icon beside "Last updated".
* Branch rates feed the Toronto rates list and every Bank Notes calculator. Online FX uses the onlineFx rates from RemitLand Rates 1.1.0 and later; while that list is empty it shows indicative rates.
* RemitLand Rates' own front-end script is switched off on the design pages only (it fills the old site's markup). Its settings, REST route and shortcodes are untouched.
* If RemitLand Rates is inactive or returns nothing, the site shows "Rates are temporarily unavailable" and never made-up numbers.

== Notes ==
* The design brings its own header, menu and footer; on these pages the theme's styling is left out so nothing alters the design. All other pages of the site are untouched.
* All images, videos, icons and fonts ship inside the plugin; nothing needs to be uploaded to the Media Library.
* Retired pages have no WordPress page; their old addresses forward (301) to the closest live page.
* Contact page: requests are saved under RemitLand Site → Messages and emailed to the address set on the RemitLand Site screen.
* If a caching or optimisation plugin is used (WP Rocket, LiteSpeed Cache, Autoptimize...), clear its cache after updating. The design's scripts are already marked to be skipped by JavaScript optimisers, and the rates re-check themselves right after a cached page loads.

== Changelog ==

= 2.7.62 =
* Bank Notes calculators: the CAD minimum and maximum of a pair (QuoteMinAmount / QuoteMaxAmount from the bank notes API) now show the red strip too ("The minimum order is CAD 300."). The foreign-currency limits work as before; an order has to fit both.
* The changed scripts have new file names, so browsers and CDNs that cached the old ones load the fix.

= 2.7.61 =
* Bank Notes rates and order limits are read live from the bank notes API on every page load, refresh click and one-minute refresh, with no saved copy in between: a change in the CRM shows on the next reload. Online FX keeps its 10 second copy.
* If the API does not answer, the last good rates are shown and it is asked again after 10 seconds.

= 2.7.60 =
* Bank Notes rates and order limits: a rate, minimum or maximum changed in the CRM is now served within about 20 seconds (it could take 70). An open page still re-reads it every minute, or at once with the refresh icon.
* The rates feed (/wp-json/remitland-site/v1/rates) names the pair on each Bank Notes row, as the bank notes API does: conversion ("CAD/USD") and limitCurrency (the currency the minimum and maximum are in).

= 2.7.59 =
* Dashboard: the Bank notes booking text no longer mentions a CAD 3,000 cap; the amount limits come from the bank notes API.

= 2.7.58 =
* Sign In and Open Account no longer go to a built-in app address. They use the App address in Settings → RemitLand Bank Notes (or RLS_APP_URL in wp-config.php); with none set they go to the Contact page. The dashboard shows which address is used.
* The changed scripts have new file names, so browsers and CDNs that cached the old ones load the fix.

= 2.7.57 =
* Bank Notes calculators: the red minimum / maximum strip ("The minimum order is USD 502." / "To book rates for amounts over … please contact us") now always shows when the amount is outside the pair's BaseMinAmount / BaseMaxAmount from the bank notes API, as in the app. It used to show only while the Bank Notes booking was switched on.
* The changed scripts have new file names, so browsers and CDNs that cached the old ones load the fix.

= 2.7.56 =
* Bank Notes rates, currencies and order limits (for example "The minimum order is USD 502.") no longer come from a built-in dev address. They are read from the API address set in Settings → RemitLand Bank Notes (or RLBN_API_BASE in wp-config.php), the same back-end the booking uses. RLS_NOTES_API in wp-config.php still overrides it.
* With no API address set, the Bank Notes calculators show no rates instead of another environment's.
* The cached rates are kept per API address and cleared when the Bank Notes settings are saved, so a new address shows at once.
* The dashboard (Live rates) shows which address the Bank Notes rates come from.

= 2.7.55 =
* Bank Notes calculators: the mouse pointer now turns into a hand over Pick up, like the other buttons. It stays an arrow while Pick up is disabled.
* The changed stylesheet has a new file name, so browsers and CDNs that cached the old one load the fix.

= 2.7.54 =
* Bank Notes calculators: Home Delivery is now the same height and width as Pick up and sits level with it (on the Toronto page it used to be taller and drop below Pick up).
* The "Coming soon" tooltip on Home Delivery shows its white text again (a light-surface colour rule was turning it black on black).
* The changed scripts and stylesheet have new file names, so browsers and CDNs that cached the old ones load the fix.

= 2.7.53 =
* Bank Notes calculators: the "Pickup" button now reads "Pick up".
* The changed scripts have new file names, so browsers and CDNs that cached the old ones load the new label.

= 2.7.52 =
* Bank Notes calculators: "Place an order" is now "Pickup" and "Sign up" is now "Home Delivery". Pickup opens the booking page straight away with the amount (method=pickup); the "Place an Order" / Lock Rate & Proceed popup moved to the booking page (RemitLand Bank Notes 1.6.1 or later), which then picks Cash Pickup for the customer.
* Home Delivery is shown disabled; clicking, hovering or focusing it shows a "Coming soon" tooltip.
* The changed scripts have new file names, so browsers and CDNs that cached the old ones load the new buttons.

= 2.7.51 =
* Order limits come only from the pairs API (Emon, Dec 21): each leg's BaseMinAmount / BaseMaxAmount, checked against the foreign amount. An empty value means no limit; the hardcoded USD 100 / USD 10,000 is gone.

= 2.7.50 =
* Bank Notes calculators follow the pairs API's direction rules (Emon, Dec 21): Sell leg = CAD to the currency at Sell.ExchangeRateCalculated, Buy leg = the currency to CAD at Buy.ExchangeRateCalculated. A missing, inactive or zero leg turns that direction off; no rate is ever worked out as 1 / rate.
* "I have" lists CAD plus every currency with a Buy leg; "I want" lists every Sell-leg currency for CAD, only CAD for a foreign currency. Foreign to foreign is never offered. Default CAD to USD; swap only when both legs exist and keeps the "I have" amount.
* Rate lines show the API's values exactly (thousands separators only); the second line is the other leg's own rate and is hidden when that leg is missing.
* Order limits: a leg's BaseMinAmount / BaseMaxAmount, checked against the foreign amount, when the API sends them; USD 100 to USD 10,000 otherwise.

= 2.7.49 =
* Bank Notes now run fully on the bank notes API (getExchangePairs): calculator rates, the currencies offered and the branch rates table. RemitLand Rates is used for Online FX only. The API is read on the server and kept for a minute (last good copy for a day). Dev address by default; set RLS_NOTES_API in wp-config.php for another one.
* Order limit message: red text with an alert icon right under the amount boxes ("To book rates for amounts over USD 10,000 please contact us", "contact us" bold and underlined); the amount turns red and Place an order is greyed out. Replaces the red strip.
* Chatbot: the photo always fills the round button, centred, on every screen size; the green dot is removed.

= 2.7.48 =
* Chatbot: the green online dot is a bit smaller (12px) with a softer glow.

= 2.7.47 =
* Chatbot: the green "online" dot always shows on the chat button, open or closed, on the photo's bottom-right edge with a soft glow (it used to be clipped and hidden while the chat was open).

= 2.7.46 =
* Chatbot: the round chat button keeps the assistant's photo while the chat is open (Emon), instead of the dark circle with an arrow. Clicking it still closes the chat.

= 2.7.45 =
* Toronto Retail calculator fits in one view (also on 768px-high laptops): the bank list shows one and a half banks, the second fading out, the rest scroll inside it; the "Bank figures are estimates" note moved to the end of that list; tighter spacing.
* Shorter fine print under every calculator: "Indicative rates. The final rate and fee are confirmed before you proceed."
* Chatbot: when the chat is open, its round button shows the close arrow centred again (the widget pushed it out of the circle).

= 2.7.44 =
* Bank Notes order limits: USD 100 to USD 10,000, the same value in every currency (the typed amount is turned into USD at the mid rate). Outside them a red strip under the amount field explains it ("To book rates for amounts over USD 10,000 (CAD 14,215.00) please contact us" / "The minimum order is USD 100 (CAD 142.15).") and Place an order is greyed out. Replaces the CAD 3,000 limit.
* Support chatbot: the ClientServe chatbot loads on every page (guest only, loaded once), and every "Contact us" on the site, including the one in the limit strip, opens it with an empty message box. Until the domain is on ClientServe's allowlist, an email to support@remitland.com opens instead.
* Wording: "Create booking" is now "Place an order"; the popup is "Place an Order".

= 2.7.43 =
* Currency code before the amount everywhere: rate lines read CAD 1 = USD 0.6954, amounts read CAD 1,000.00 (calculators, bank comparison, "What CAD 1,000.00 gets you in USD", the gain badge USD +15.14, photo chips, cards and examples on every page).

= 2.7.42 =
* Bank Notes calculators with booking on: Create booking on the left, the primary Sign up on the right, in every calculator. On narrow phones, where the two stack, Sign up comes first.

= 2.7.41 =
* Toronto Retail sliding calculator: the currency menu's search box no longer takes the big amount size (it read "Search currency" at 24px and stretched the menu). It now matches the other calculators: 15px text, the same height and width.

= 2.7.40 =
* Branch rates table never scrolls sideways (Toronto Retail and the sliding rail): the columns share the width, spacing shrinks with the table, the country name sits under the code on every row (phones now show it too), and very narrow screens use a slightly smaller size. Only up and down scrolling remains.

= 2.7.39 =
* Amount fields keep their thousands separators while typing (12,500 as you type it), in every calculator, on both the amount and the result field. The cursor stays after the digit you typed; at most 2 decimals.

= 2.7.38 =
* Thousands separators everywhere: the inner-page calculators now show the amount as 1,000.00 (plain digits only while typing) and the result as 1,274.50; rate lines read 1 CAD = 11,933.1742 IDR. The homepage calculator, bank comparison and booking already did.

= 2.7.37 =
* Rates as the feed writes them (Bahri, Dec 10, for testing): the branch rates table and every calculator rate line show the feed's buyText / sellText exactly (IDR 0.00007210, TRY 0.0300). Rates worked out on the site (e.g. 1 CAD = x USD) keep 4 decimals, and below 0.01 keep 4 significant digits instead of collapsing to 0.0001. Without the texts (older feeds) the previous formatting applies.

= 2.7.36 =
* Bank Notes calculators: Create booking now works both ways, CAD to a foreign currency and a foreign currency to CAD (e.g. USD to CAD). The CAD 3,000 limit is checked in CAD, converting foreign amounts with the shown rate. Pairs without CAD (e.g. USD to EUR) stay greyed out.

= 2.7.35 =
* Page caches (LiteSpeed Cache, WP Rocket, W3 Total Cache, WP Super Cache, Cache Enabler, Autoptimize, SiteGround) are emptied after a plugin update and after every Save in RemitLand Site → Pages. The test website's LiteSpeed Cache had kept an old copy of Toronto Retail without the Create booking button.

= 2.7.34 =
* Bank notes booking moved to its own plugin, RemitLand Booking (install it next to this one). This plugin keeps the calculator buttons, the Book Transaction popup and the two switches in RemitLand Site → Pages → Bank notes booking: "Show Create booking" (connects the calculators to RemitLand Booking; untick to hide the whole process) and "Demo mode".
* The old WordPress page "Book Foreign Bank Notes" goes to the Bin on update; RemitLand Booking serves /book-bank-notes/ itself.

= 2.7.33 =
* Booking page: the photo from the Figma design (staff member at the RemitLand counter), with the payment app's logo on the customer's phone painted out. "Existing account? Log in" is an outline pill, as in the design.

= 2.7.32 =
* Bank notes booking on the test website (dev.canadacreate.com): the whole flow runs in the browser with sample data marked TEST, no settings and no backend needed. Create booking shows in every Bank Notes calculator there. The live site is unchanged (booking stays off until the CRM is connected and switched on).

= 2.7.31 =
* Bank notes booking: demo mode for the test website (RemitLand Site → Pages → Bank notes booking → Demo mode). The whole flow works with sample data marked TEST and the rate the calculator shows; nothing is sent to the CRM, and a strip on the booking page says it is a demo. Never on the live site.
* The lock-rate popup now says "We couldn't lock the rate right now. Please try again in a moment." when the CRM refuses, in place of "The booking could not be completed".

= 2.7.30 =
* Bank notes online booking without an account (Figma, route Wire to Cash): on Bank Notes, the calculators show Sign up (primary) and Create booking (secondary) side by side, with "See extended rates" as a text button below. Create booking (CAD to foreign cash, up to CAD 3,000) locks the rate for 30 minutes and opens /book-bank-notes: details, cash pickup at the Toronto branch, domestic wire (E-Transfer, Cash, Bill Payment "Coming soon"), the "we don't carry coins" adjustment, review and submit, then the payment instructions with the order link.
* Bookings go to the CRM through WordPress (wp-json/remitland-site/v1/booking/*) with the RemitLand Rates connection; bank details always come from the CRM. Rate limited, bot field, no personal details in the address, page kept out of search and the sitemap.
* Off by default: RemitLand Site → Pages → Bank notes booking. While it is off the calculators stay exactly as in 2.7.29 and /book-bank-notes says online booking isn't available.

= 2.7.29 =
* Mobile app: the Google Play listing was taken down for now, so both store badges are back to "Coming soon" (not clickable), the QR code is replaced by the coming-soon panel again, and the "Download mobile app" link is hidden. Setting GOOGLE_PLAY_URL in App.tsx brings it all back.

= 2.7.28 =
* Calculators: Bank Notes quotes now follow the branch board exactly. When a customer brings a currency they get the board's Buy price; when they want one they pay its Sell price. Since 25 Nov the rates feed's extra conversion fields were the wrong way round, and the calculators quoted customers the better side in both directions (e.g. 1,000 USD gave 1,438 CAD instead of 1,407.50). For currencies not on the board, and for Online FX, the lower CRM figure is always what the customer gets and the higher what they pay. The currency pairs offered are unchanged. This also replaces the direct edit made on the live server on 4 Dec.

= 2.7.27 =
* Mobile app: the Android app is live. "Get it on Google Play" badges link to https://play.google.com/store/apps/details?id=com.remitland.app (new tab), and the QR code is back, opening the same listing. The App Store badge stays "Coming soon" and is not clickable. "Download mobile app" on the Multi-Currency Wallet page links to Google Play.

= 2.7.26 =
* Calculators (Pejman): the currency menus have a search field. It finds a currency by code, name or country ("japan", "yen" and "jpy" all find JPY). Enter picks the first match, × clears, "No currency found" when nothing matches. On desktop the field takes focus when the menu opens; on phones the keyboard waits for a tap, and the homepage menu opens from the left.

= 2.7.25 =
* Calculators (Pejman and Bahri): the line under the exchange rate is now the same rate flipped (1 / rate), e.g. 1 USD = 1.405 CAD and 1 CAD = 0.7117 USD, instead of the reverse transaction's rate. The "Rate type" row is removed from every calculator.

= 2.7.24 =
* Calculators: both directions of the exchange rate (e.g. 1 USD = 1.405 CAD and 1 CAD = 0.6935 USD) now show in the same style and size, one under the other (Thomas's note).

= 2.7.23 =
* Homepage calculator, Bank Notes, on phones 420px wide or narrower: "See extended rates" and "Sign up" stack at full height again (they were squeezed to the height of their text). "Rate type" stays on one line.

= 2.7.22 =
* The spinning coin in "How it works" always renders sharp: full screen resolution (up to 2x) with smooth edges, and its face relief drawn at 1024px. It used to drop to 1x without smoothing whenever the site's lite mode switched on.

= 2.7.21 =
* Smoother in Safari and Firefox: the Personal Dashboard, Foreign Bank Notes and Multi-Currency Wallet heroes no longer redraw blur filters while scrolling (the light ray is a pre-drawn image, the heading fades and rises, the frames use a solid translucent fill). Headline and word entrances across the site fade and rise without blur. The homepage hero card no longer re-blurs the moving globe behind it.
* Loading: the first screen appears in one short fade once the page and its top image are ready; pages cross-fade in Safari 18.2+ and Chrome; the header no longer flashes light while a page loads.
* Phones: the homepage opening animation comes before the headline; Security and Compliance shows full-width photos that change as you scroll, with the points right under them; across the site, photos run edge to edge, lists, cards, FAQs and closing sections open up (no boxes), with more room between sections.

= 2.7.20 =
* Calculators: the reverse rate shows under the exchange rate, smaller (for example 1 USD = 1.41 CAD under 1 CAD = 0.80 USD), taken from the rate feed. Rates show up to 4 decimals, following the feed's own precision.
* Bank Notes calculators read "I have" and "I want" instead of "You send" and "They receive".
* Toronto branch page (wide screens): the calculator keeps the bank comparison while it follows the visitor, sits centred under the header and fits the screen; the bank list scrolls inside its own box. The "Compare with the big banks" heading is no longer dark on the dark glass.

= 2.7.19 =
* Footer: a short bottom bar with the copyright in the middle and "Powered by Hashthink.com" (opens hashthink.com in a new tab) on the side; stacked on phones.

= 2.7.18 =
* Latest RemitLand logo from the design (square dot on the i; deep green wordmark on light backgrounds) in the header, footer and everywhere else, now as sharp SVG.

= 2.7.17 =
* Footer: YouTube link (youtube.com/@RemitLand).

= 2.7.16 =
* Foreign bank notes (Travel Money): How it works now shows two routes after booking, Pick up at the branch and Delivered to your address, side by side (stacked on phones), joined by a right-angle line with rounded corners.

= 2.7.15 =
* Blog comments: updated RemitLand logo for team replies.

= 2.7.13 =
* Blog comments: replies from the RemitLand team (posted while logged in by an Administrator or Editor) show the RemitLand logo as their avatar.

= 2.7.12 =
* Blog: comments section under each article (approved comments with replies, and a comment form). It follows WordPress's own settings: each post's Allow comments box and Settings, Discussion (approval, name and email required, logged-in only, threading). Same spam trap as the contact form.

= 2.7.11 =
* Security: contact form spam protection (hidden trap field, minimum fill time, field length limits, 30 requests an hour site-wide plus 5 per visitor per 10 minutes); Request received shows only once the server accepted it.
* Security: only Editors and Administrators can export contact messages.
* Security: standard browser security headers on the public site (HSTS, X-Frame-Options, nosniff, Referrer-Policy, Permissions-Policy).

= 2.7.10 =
* Online FX Coming soon label made larger (scales from about 26 px on phones to 34 px on wide screens).

= 2.7.9 =
* Online FX Coming soon: a larger label over the amount inputs and rate lines only; Open Account / Sign up stay usable, and the bank comparison lists the five banks with a dash for each figure.

= 2.7.8 =
* Online FX shows Coming soon until the CRM sends online rates: the calculator and the bank comparison are blurred under a glass label, and calculators open on Bank Notes meanwhile. It clears by itself (within a minute) once rates arrive.

= 2.7.7 =
* Contact: the light centred hero of the other Resources pages; the 3D card animation is removed.

= 2.7.6 =
* Bank Notes: every currency the CRM can send stays pickable under You send; when They receive does not pair with it, it moves to the next valid currency.
* Live currency lists show every currency's real flag (INR included), each flag loaded only when shown; the stylesheet that inlined all 271 flags (about 350 KB) is gone.
* Smoother pages: the hero globe redraws only its turning dots, motion icons off screen drop their animation layers (homepage: 317 layers to about 134), and the header tone check, glass light and section reveals no longer redo work on every scroll frame.

= 2.7.5 =
* Speed: the plugin's files are compressed and kept in the browser's cache (one year for build files, 7 days for media and fonts), through .htaccess rules that a server without those modules ignores.

= 2.7.4 =
* An existing page at a design address (for example /personal/ on the old site) takes the design's title and description, and its old content is cleared (kept as a revision).

= 2.7.3 =
* Ready for remitland.com: the old addresses /branch/ and /acceptable-use-policy/ redirect to the Toronto Retail Branch and the Acceptable Use section.
* App Store and Google Play badges say Coming soon and are not links until the apps are published; Download mobile app is hidden until then.
* Footer links to RemitLand on Instagram, LinkedIn and X (YouTube appears once its address is set).
* Contact requests go to admin@remitland.com unless another address is set, and RemitLand Site, Messages has an Export CSV link.

= 2.7.2 =
* Bank comparison: Online FX shows estimates for the five banks; Bank Notes shows a bank's published cash rate only while RemitLand gives more, otherwise an estimate. Estimates always stay below RemitLand and are marked est.

= 2.7.1 =
* Calculators offer exactly the currency pairs the RemitLand CRM quotes. Pairs it does not quote are greyed out, and so is the swap button when the reverse pair is not quoted.
* If the CRM sends no Online FX rates, the calculator says rates are unavailable instead of showing fixed rates.
* Links to a section of the current page (such as Terms & Conditions on /privacy-policy) show the section in the address bar.

= 2.7.0 =
* Bank comparison uses the banks' own published rates, read by WordPress every 30 minutes in the background: TD (cash and non-cash), RBC (cash and non-cash), BMO (cash) and Scotiabank (non-cash). Cash rates on Bank Notes, non-cash rates on Online FX.
* A bank with no published rate for a tab (CIBC always, BMO on Online FX, Scotiabank on Bank Notes) is shown as an estimate, marked "est.", from its typical margin on the published banks' midpoint. If a bank's site cannot be read, its last copy is kept for up to 24 hours, then it is shown as an estimate.
* The note under the list names the banks whose figures are published and when they were read.
= 2.6.1 =
* Calculators convert at the CRM's own rates for each currency (rateFromBase and rateToBase), exactly as the backend sends them, on both Bank Notes and Online FX. The site no longer turns buy and sell round. The bank comparison is based on the same rates.
= 2.6.0 =
* Legal page: now at /privacy-policy/ (Terms & Conditions at /privacy-policy/#terms-conditions, Acceptable Use at /privacy-policy/#acceptable-use). The existing Legal page is moved there on update and set as WordPress's privacy policy page; /legal/ and the old policy addresses redirect to it. "Legal" is no longer in the footer.
* Toronto branch: one calculator that starts in the hero and follows the visitor down without moving sideways. Its glass and text follow the section underneath (dark over the hero, light over the rates section), the bank comparison and "See extended rates" fold away beside the rates table, and it rests level with the table's top. Scrolling back up reverses it.
* Free Invoice Generator: new PDF design. Exact page count (no blank pages), table heading repeated on new pages, totals never split, footer with the RemitLand logotype, the site address and the time generated (EDT), page numbers on multi-page invoices, file named after the invoice number. Works offline. Checks the uploaded logo (type, size, readable), keeps percentages between 0 and 100, limits field lengths, warns when the due date is before the invoice date, and skips empty rows.
= 2.5.1 =
* Fix: Bank Notes calculators quote in the right direction. The backend's bank notes list gives buy and sell from the customer's side (the reverse of the branch board); the site now reads every rate list from RemitLand's side, so buying foreign cash uses the sell price and selling it uses the buy price, matching the branch rates table.
= 2.5.0 =
* Blog: the Blog page lists the posts published under Posts (newest first, topic filter from categories, nine per page).
* Blog: every post opens on the design's article page at its own address: title, date, reading time, cover photo, the post's text, images and tables, and three more articles.
* Posts without a featured image get a blog photo as cover. Search engines get the post's summary and image.
= 2.4.4 =
* App boxes: until the apps are in the stores, the QR code is replaced by a moving phone icon with coming-soon text.
= 2.4.3 =
* Calculators: the Fee row shows on Bank Notes only, not on Online FX.
= 2.4.2 =
* Trust and Security: new English photo for "Protecting your information".
= 2.4.1 =
* Fix: the header's stylesheet (mega menu panels and link descriptions) is now loaded on WordPress, so the Products, Solutions and Resources menus look as designed.
= 2.4.0 =
* Clean-up: only the new design's pages stay. Every other page (retired design pages, older copies, theme pages, Sample Page) moves to the Bin, restorable for 30 days. Old addresses of retired pages still 301 to their closest live page.
* Homepage is named "Homepage" with the address /home/ (still served at the site root).
= 2.3.2 =
* The homepage page is named "Homepage" in the dashboard (an existing "homepage #2" is renamed on update). Its address and front-page setting are unchanged.
= 2.3.1 =
* "Publish all" also removes retired pages first (plugin-created ones to the bin, your own pages back to their previous status) and only ever publishes live pages.
= 2.3.0 =
* Page not found: any address that does not exist shows the design's own 404 page (with the 404 status), with links to popular pages. A page that fails to load shows a designed "Something went wrong" screen with a Reload button.
* Clean-up: everything not on the live site is gone. Retired pages (Business, API & Platform Access, Payment Companies, Enterprise Partners, USD/EUR/GBP to CAD, separate legal pages, Stablecoin Payouts, Book Foreign Bank Notes) no longer have WordPress pages: their addresses redirect (301) to the closest live page. Pages this plugin created for them go to the bin on update; existing site pages that were linked get their own status back.
* Removed the online booking flow, the currency-pair pages and the standalone animation page from the app.
* Calculators: choosing the currency already on the other side swaps the two, on every calculator.
= 2.2.1 =
* Menu link descriptions always show on desktop (one line on shorter windows) and now also in the tablet menu.

= 2.2.0 =
* New page: Free Invoice Generator (/free-invoice-generator/), linked from the footer only. Builds an invoice in the browser and saves it as a PDF.
* Multi-Currency Wallet: the hero steps through the business wallet (10 web screens, 5 mobile tabs); the business account section plays the same screens inside a laptop photo; new photo for Confidence in every exchange.
* Foreign Bank Notes: the hero plays one booking from receiver details to pickup on both devices.
* Phones in the heroes wear the same glass frame as the web window.
* Sign In goes to app.remitland.com/auth/sign-in; Personal and Business cards lead to Open Account.
* Fonts preload with the page, removing the reflow (second refresh) some pages showed; the header no longer shifts after load.

= 2.1.5 =
* Works with RemitLand Rates 1.3.0. Online FX offers exactly the currencies in onlineFx (e.g. AED, EUR, USD).
* Rates are never served from a page, host or CDN cache: the site's rates route sends no-cache headers and the browser adds a timestamp; pages re-check the rates as soon as they load.
* The site's server copy of the rates lasts 10 seconds (was 30) and is cleared when Settings → RemitLand Rates is saved.

= 2.1.4 =
* Rates table reads the CRM's board list (already rounded); without it, currencies are shown to 4 decimals. Calculators keep using currencies.
* Currency flags come from the API's flag URL (drawn with flag-icons), so new CRM currencies get their flag automatically.
* Both calculator amounts are editable (They receive works the send amount back); the wheel never scrolls the page.
* Blog fix: a design page set as the WordPress Posts page now shows the design, and going live releases that setting; links load the next page directly without flashing it first.

= 2.1.3 =
* Sign up and Open Account go to app.remitland.com; Bank Notes show Sign up instead of the booking flow.
* Personal and Business cards: Open Account button. Amount fields: no inner focus ring; the mouse wheel never scrolls the page while changing an amount.

= 2.1.2 =
* Works with RemitLand Rates 1.1.0: Online FX reads its onlineFx rates (indicative rates while that list is empty).
* RemitLand Rates 1.1.0 no longer caches, so the site keeps its own 10 second copy and serves it at /wp-json/remitland-site/v1/rates: the CRM sees about two calls a minute whatever the traffic.
= 2.1.1 =
* Bank Notes calculators list every branch currency the RemitLand Rates API returns (Online FX stays CAD, USD, EUR, GBP); the currency menus scroll and stay legible over the rate rows.
* Currency names fall back to the design's country names when the CRM sends none.
= 2.1.0 =
* The new design only (v1 and the design switch are retired). Goes live on activation or update.
* Live rates from the RemitLand Rates plugin: Toronto rates list, Bank Notes calculators, refresh every minute and on click.
* New Book Foreign Bank Notes page; retired pages forward to their closest live page.
= 2.0.0 =
* Adds the v2 design (new homepage and all pages) next to v1.
= 1.0.4 =
* Montserrat Black only on headings 26px and larger.
= 1.0.3 =
* Headings in Montserrat Black on one type scale across the site; homepage and site-wide layout updates.
= 1.0.2 =
* Updated to the 28 Oct design export: 4 new pages; Payment Infrastructure and Strategic Partnerships forward to Partnerships.
= 1.0.1 =
* Poppins is served from the plugin.
= 1.0.0 =
* First release.
