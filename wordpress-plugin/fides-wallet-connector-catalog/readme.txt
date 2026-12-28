=== FIDES Wallet Connector Catalog ===
Contributors: fidescommunity
Tags: wallet, connector, oid4vci, oid4vp, eudi
Requires at least: 6.4
Requires PHP: 8.0
Stable tag: 1.5.3
License: Apache-2.0

Wallet connector overview and one record page per connector at /connector/{id}/, served from a single detail template page.

== Description ==

Requires FIDES Community Tools Tiles 1.13.77 or later (design system and shared catalog core).

* `[fides_wallet_connector_catalog]` renders the overview (attributes `title`, `intro`, `add_url`, `update_url`).
* `[fides_connector_detail]` goes on ONE published page: the detail template page. Do not create a page per connector.

= Setup =

Settings → FIDES Wallet Connector Catalog → **Detail page URL**: enter the URL of the template page (full URL or site path). On save the URL is resolved once with `url_to_postid()` and checked (same site, published page, contains `[fides_connector_detail]`); the resolved page ID is stored in `fides_wallet_connector_detail_page_id`. The same validation runs for `wp option update fides_wallet_connector_detail_page_url <url>`. While the setting is empty or invalid, administrators see a notice with the reason, `/connector/{id}/` answers 404 and `?connector=` links are not redirected.

Optional **Overview page URL** (`fides_wallet_connector_overview_url`) for Back and the breadcrumb on record pages; empty means the `listing_url` attribute of the detail shortcode, otherwise `/ecosystem-explorer/wallet-connectors/`.

Developers: the filter `fides_connector_detail_page_id` returns a page ID that overrides the setting (0 switches the record pages off).

= URLs =

* Record URL: `/connector/{id}/` (and `/nl/connector/{id}/` with TranslatePress). A rewrite maps it to the template page with the record id in the `connector` query var. The record URL is the canonical; the template page URL itself redirects (301) to the record named in its `id` attribute.
* `?connector={id}` on any front-end page redirects (301) to the record URL, except on the submit and update form pages (they read `?connector=`) and while the detail page URL is not set.
* Unknown ids on `/connector/{id}/` answer 404 with noindex.

== Changelog ==

= 1.5.3 =
* Logged-out Add and Update forms show a compact sign-in card with a visible heading and button.

= 1.5.2 =
* Below 1024px the overview hides Add a wallet connector and Update a wallet connector and shows a short note to use a desktop or laptop. Organizations catalog stays available. Contribute buttons stay on one row when they fit and otherwise stack at the same width.

= 1.5.1 =
* The overview hides its generated Add or update card when the page has [fides_catalog_contribute catalog="wallet-connectors"]. The add-or-update-a-listing anchor stays on the replacement card.

= 1.5.0 =
* While a filter is active, the overview shows the current count against the catalog total and a Clear filters link. The default EUDI filter stays.

= 1.5.0-pilot.4 =
* Form section titles keep the form font now that they are H2 headings.
* All playground links are shown on the connector detail page; further ones are labelled "Playground 2", "Playground 3".
* Unfiltered follow-on overview pages (?catalog_page=2) have their own canonical and og:url, also with Yoast.

= 1.5.0-pilot.3 =
* White page frame, one H1 and H2 main sections on the forms, page content and old #id links preserved.
* Record template page kept out of search and sitemaps; no links to wallets this site does not know.

= 1.5.0-pilot.2 =
* Interop profile names on the connector detail page link to Interop Profiles when that plugin is active.

= Unreleased (design pilot) =
* 1.5.0-pilot.1: Same form and filter behaviour as release 1.3.1. The Service filter and the Managed service checkbox are gone. New submissions do not store managedService, and the record page does not show the field. eIDAS roles require a hosted deployment (SaaS or hybrid). Connector functions and Deployment model sit on one row under the description; the deployment label is Hosted (SaaS). The record page has a Share button to the right of likes (LinkedIn and Copy link). The "Help keep this listing current." block is removed.
* 1.5.0-pilot.1: Desktop Add and Update forms use Overview (always open) plus closed accordions for Capabilities, Integrations, Specifications, Media and Compatible wallets. Success screens follow the Paper confirmation. The Business wallet field is hidden when the organization has none. The record header no longer has Edit or LinkedIn icons; Edit is a button to the left of Ask FIDES from 1024px, with the same visibility rules.
* 1.5.0-pilot.1: Explore sort matches main: Official first includes a record with no catalogTier whose organization is on the official-org list (and only while the tier UI is on). The overview remembers the last sort in the browser (same storage key as main) when the URL has no sort.
* 1.5.0-pilot.1: Record header icons (Edit when available, LinkedIn) sit side by side in one row above the logo from 1024px; below 1024px there are no header icons (the closing band links the update form).
* 1.5.0-pilot.1: Record action buttons sit in one row or stack full width (no 2 + 1); Learn more links in normal weight; filter (i) dialogs list the group definition and each option with its vocabulary definition, as on main; the record share icon is a LinkedIn button (same share link).
* 1.5.0-pilot.1: Learn more shows only the three question links (record page and overview); record actions in two groups (outbound buttons; Ask FIDES with the likes, also below 1024px), each wrapping as a whole; the listing (i) opens the shared glossary dialog instead of an inline text.
* 1.5.0-pilot.1: Learn more on the record page lists three questions with a short description (three columns from 1024px, stacked below), on the same Learn base as the existing link; below 1024px the header keeps the earlier layout (Share icon top right, no Edit icon; the closing band links the update form); Last updated with less space above and more below.
* 1.5.0-pilot.1: record header per the Paper proposal: listing (with its explanation) under the provider line, logo with Edit above Share as 40px icon buttons (44px on phones; Share moves up when Edit is not available); "Last updated" moved to the bottom right of the page; overview Ask FIDES as tall as the search field; filter panel header keeps its height when a selection exists.
* 1.5.0-pilot.1: KPI scope line removed, KPI order Wallet Connectors, EUDI Connectors, Countries, Updated; selection dot after the filter (i); overview Ask FIDES stays right after the search box at every width; record Ask FIDES stays right-aligned beside the action buttons (or just under them on phones).
* 1.5.0-pilot.1: filter (i) inline right after the group name (separate button, still keyboard reachable); editable intro links underlined in link colour with hover and focus states; EUDI Wallet Connector shows Yes or No (same rule as the filter); "Updated in the last 30 days" KPI, the "Last updated" sort (as on main) and a localized "Last updated" date in the record header are back.
* 1.5.0-pilot.1: record page Ask FIDES is the blue primary button, as on the overview. Specifications from 1024px: left Key capabilities, Formats and protocols, eIDAS roles; right Product information stretched to the height of the first two groups, Pricing beside eIDAS roles. One column below 1024px.
* 1.5.0-pilot.1: outbound links on the record page (product page, documentation, playground, repository, media) get the same attribution as the old modal: utm_source=fides.community, utm_medium=referral, utm_campaign=connector_catalog; not for this site, (*.)fides.community, non-http(s) links or links that already carry utm_source. Filter `fides_catalog_outbound_utm` (false) switches it off.
* 1.5.0-pilot.1: Matomo and likes as on main. Overview cards and the record page carry the analytics attributes (data-provider-id, data-entity-type="connector", ...); product page, documentation, playground and repository links carry data-sales-track="wallet-link" with link types product, documentation, demo and code_repository. Clicks send "Wallet Connector Catalog / Provider Outbound", the record page sends "Detail Open" (only when _paq exists, Do Not Track respected). Signed-in users like and unlike on the record page through the shared fides-catalog/v1 ratings endpoint (one like per user); signed-out visitors see the count and a sign-in link.
* 1.5.0-pilot.1: Ask FIDES works again on the overview (FIDES Assistant, prefilled with the search text as on main) and is added to the record page (prefilled with the connector name; the assistant takes no other context). Overview: text between [fides_wallet_connector_catalog] and [/fides_wallet_connector_catalog] replaces the desktop intro; Add/Update default to the submit page and the update form setting and are only shown when that page has the form; the contribute block links the Organizations catalog (option fides_wallet_connector_organization_url, default as on main). KPIs: Wallet Connectors, Countries, EUDI Connectors, labelled as figures for the current results; "Updated in the last 30 days" stays hidden because updatedAt is the git date of the organization file, not a content change. Filter groups get the glossary (i) of main. Record page: update link with main's rule (Community: any signed-in user; Official: linked owner or admin), EUDI Wallet Connector moved from the header to the summary row (Yes, else Not provided) and repeated with Capabilities in Specifications, (i) on Wallet product, provider link underlined.
* 1.5.0-pilot.1: Record page: Ask FIDES sits on the right next to the likes and opens with the editable question "What is <name> and which wallets and protocols does it support?"; Specifications start with "Key capabilities" (Capabilities, EUDI Wallet Connector) above "Formats and protocols" in the left column; the "Help keep this listing current." band leads to the update form for this connector (signed-out visitors: sign in first, then the form), with the GitHub data link only when no update form is available to the viewer.
* 1.5.0-pilot.1: The plugin only supports the new overview and record page. `[fides_wallet_connector_catalog]` always renders the new overview (the `design` attribute is ignored); the classic listing, the connector modal and their assets (`wallet-connector-catalog.js`, `style.css`, the local `assets/lib/fides-catalog-ui.*` copy) are removed. The record page is configured with the new Detail page URL setting (resolved to a page ID on save, validated, admin notice when missing or invalid) instead of being discovered; the page index option `fides_connector_page_index` from 1.4.0-pilot.2 is no longer read or written (an old value can be deleted). `?connector=` on any page redirects to `/connector/{id}/`. Published-submission emails link to the record URL. Upgrading needs one admin action: set the Detail page URL.
* 1.4.0-pilot.2 (performance): The record page and the pilot overview are found through a cached page index (autoloaded option `fides_connector_page_index`, checked by ID on read, cleared when a page is saved, changes status, is trashed, restored or deleted; "none found" is cached too) instead of a post_content search on every request. Ordinary pages (Learn, other catalogs) no longer look up the record page at all. The filter `fides_connector_detail_page_id` still wins (0 switches the record route off). On desktop, filters, chips, Clear, sort, view and paging update the overview in the browser from the embedded index and card templates (no request); a new search term or linked connectors still load from the server with busy marking. Options without results stay in the markup as hidden, so the browser can show them again.
* 1.4.0-pilot.1 (staging review build): Add, Update and "Sign in to suggest an update" only show when this site has a published page with the matching form shortcode (`[fides_wallet_connector_submit_form]`, `[fides_wallet_connector_update_form]`); a URL on another host is kept as configured (filter `fides_connector_form_url`). Record pages print `og:locale` (en_US / nl_NL from the page language) when Yoast does not own the Open Graph tags. Buttons, the listing-type label and the phone sort bar wrap at a 200% browser text size. Needs fides-community-tools-tiles 1.13.77.
* Final check: Clear moves focus to the results heading when the focused control disappears; glossary term headings wrap at 200% text; text in the brand blue uses #075DCC (AA), #0871F4 stays for borders and fills; provider country sits in its own element so NL shows translated country names.
* Product information links the provider to the organization profile (same mapping as the header); "Last updated" sort removed (old ?sort=lastUpdated links fall back to Explore and drop the stale parameter); detail breadcrumb row lays out like the overview, the Back hit area overflows a 24px layout box instead of shifting the row.
* Provider name links to the organization profile when orgId exists in the organization catalog; list view per Paper (header row, logo | name | provider | capabilities); no migration date on cards; only Wallet Connectors and Countries KPIs; detail breadcrumb text level with the overview.
* Detail: hybrid deployment reads "Hosted (SaaS) · On-premises" (main filter labels); wallet card link never underlines, only the name; glossary terms stay dashed on hover; compact listing block without the updated date (updatedAt follows bulk migrations).
* Overview KPIs: "New/Updated in the last 30 days" hidden; updatedAt follows bulk file changes and firstSeenAt history is younger than 30 days. Detail: 14px regular spec values, wallet gap, wrapping media tiles with a subtler selection, breadcrumb spacing equal to the overview.
* Detail page: compact summary row, one 96x72 tile per media item (three placeholders only without media), plain supporting text, spec rows in the eIDAS option style, calmer Learn more block, product status no longer shown. Overview: breadcrumb spacing as in Learn.
* Detail page: media area with an always-visible row of tiles (Paper), neutral placeholders; only the wallet name underlines on hover/focus; smaller supporting text; dashed glossary underline; `fides_connector_detail_item` filter.
* Overview cards: column count follows the width of the results area (3 while cards are at least 250px, then 2, phones 1); long connector and organization names wrap.
* Design pilot: `[fides_wallet_connector_catalog design="pilot"]` renders the server-side v3 overview (sidebar filters, phone filter panel with draft choices, sort sheet) and `[fides_connector_detail]` the record page at `/connector/{id}/`; without these the classic listing and modal stay unchanged.
* Design pilot: overview and record page restyled to the Paper connector artboards (Inter scale in rem, rectangular controls, blue primary action, full intro with the Community/Official explanation, sidebar Clear, mobile chips and count in the filter block, record header with share, read-only like count). The view toggle keeps the current page. Unknown records get noindex and no canonical. The connector registry entry opts in to `localized_pretty_path` (needs fides-community-tools-tiles 1.13.77 or later) so /nl/connector/{id}/ gets the core title, canonical and JSON-LD.
* Design pilot: desktop filtering, chips, Clear, sort, view and paging update the results in place (fetch + region swap + history, newest request wins) with scroll position and focus kept; the phone panel still applies only on "Show N results". The count line above the KPIs is screen-reader only on desktop. Sort control aligned with search, compact filter rows, card capability line spacing, intro buttons level with the intro text, mobile status and likes on one row, a 16:9 media placeholder for records without media, and the Dutch document title part.
* Design pilot: Clear (desktop) and Clear all (phone, committed on "Show results") remove every filter including the default EUDI one; the cleared state is kept in the URL as `eudi=none` so a reload stays cleared. Learn-style breadcrumbs on overview and record page (record keeps "Back to results"). Glossary headings are plain text with a separate ⓘ button. Integrations and eIDAS roles show the full option list (stated options ticked, others an empty box, "provided"/"not provided" for screen readers); specs are lighter and show "No" for an explicit false, without ✕. Compatible wallets use the reusable `.fides-relation-card` hover and focus style.
* Design pilot: the desktop filter sidebar is no longer sticky with its own scrollbar and Country has no inner scroll area; the page scrolls as a whole (the phone filter window keeps one scroll area). Record page: calmer summary bar, specs per Paper with equal-height blocks per row, (i) definitions on summary and spec labels, on format/protocol values and on the EUDI tag (as in the old modal), Dutch accessible names for the (i) buttons, description clamped to the media area with Show more / Show less, and a no-media placeholder that keeps the size of a gallery with thumbnails. The document title part uses its own dictionary source ("Wallet connector catalog") so the menu label "Wallet connectors" can be translated separately.
* Design pilot: overview and record page use the Learn frame (1440px max, same gutters), the design-system font, link and focus styles, and Learn's square button shape and colours at catalog size. Record top: Back then breadcrumb on one row on desktop, Back only on phones, compact status/EUDI labels, one divider band around the summary. Phone order: description, media, integrations, Learn link. Missing media keeps a short empty state with a compact thumbnail row. Issuer, Verifier and the eIDAS role options open their own glossary definitions.

= Unreleased =
* Listing: "Learn more" link above the catalog that opens the Learn article "How do wallet connectors work?". The URL is environment-dependent: default `home_url('/learn/topics/for-businesses/how-do-wallet-connectors-work/')`, override with the option `fides_wallet_connector_learn_url` (full URL or site path) or the filter `fides_wallet_connector_catalog_learn_url`.

= 1.3.0 =
* Data model simplification. Deployment is now two checkboxes (Hosted (SaaS) and On-premises; both means hybrid, stored in the same deploymentModel field as before).
* Service models are replaced by one Managed service flag (managedService): the provider runs issuance and/or verification on behalf of the customer. It is only asked for SaaS and hybrid, and eIDAS roles (rp_intermediary, eaa_provider, qeaa_provider) now require it. Stored submissions with the old serviceModels list are converted automatically.
* Status and certificate management are removed from forms, filters, sorting and the modal. Status stays optional in the schema.
* The JSON schema now only requires id, name and description, so listings can be prepared with partial data. The submit/update forms still require the full set.
* Fix: the Ask FIDES button works again (the headless assistant is now enqueued by the shortcode).

= 1.2.5 =
* Add the shared outbound attribution from tiles 1.13.76 to the connector modal (the rest of the connector UI is unchanged): outbound links in the modal now carry utm_source=fides.community, utm_medium=referral and utm_campaign=<type>_catalog so receiving sites can see FIDES as the source. Links that already have a utm_source, links to fides.community and mailto links are left alone. Set window.fidesCatalogOutboundUtm = false to switch it off.

= 1.2.4 =
* Deeplinks (`?connector=` and `/connector/{id}/`) no longer flash the server-rendered detail page before the modal opens. Crawlers still get the detail HTML in a hidden block.
* List view: the Capabilities column (renamed from Function) fits Issuer, Verifier and EUDI on one line, and is hidden below 1280px.

= 1.2.3 =
* Filter counts follow the other active filters. A country with no EUDI connector no longer shows a count while the EUDI Wallet Connector filter is on.
* Pricing, same as the business wallet: optional Pro field (max 1000 characters) in the schema, forms and modal. Empty full listings say "No pricing information provided."
* The connector modal always shows Supported personal wallets, the playground link and a media box. Empty values say "Not provided.", "Playground link not provided." and "Media not provided."
* A long description is clamped to the media box height, with Read more for the rest.

= 1.2.2 =
* Listing filters: EUDI Wallet is a filter group at the top, with EUDI Wallet Connector (on by default) and eIDAS Intermediary. Removed the quick-filter row for those options, plus organization, status, credential status, VC format, interop profile, service model, the eIDAS role group, and the "Added last 30 days" quick filter.
* Deployment is two checkboxes, Hosted (SaaS) and On-premises. A hybrid connector matches both.
* Filter groups are ordered EUDI Wallet, Capabilities, Deployment Model (those three open by default), Backend Integration, Frontend Integration, Country, License.
* Connector modal: eIDAS and EUDI Wallet is the first block inside Specifications, ahead of Key capabilities, and includes the eIDAS roles and certificate management. A Business wallet field in Additional Product Information links to the suite this connector belongs to. Integration shows every backend and frontend option. The EUDI Wallet filter selection counts toward the active-filter indicator.

= 1.2.1 =
* Renamed "Compatible personal wallets" to "Supported personal wallets" (modal, forms, validation messages).
* Connector modal (shared Tiles lib): spec row labels are plain text, only values link to the glossary; demo video carousel is initialised; nested glossary overlay stacks above the modal like in the wallet catalog.

= 1.2.0 =
* Listing: removed the "Official listings only" quick filter; the connector-specific filters (function, deployment, service model, backend/frontend integration, eIDAS role, status) now have (i) info buttons backed by new glossary terms (requires glossary vocabulary 1.14.0 from fides-interop-profiles for the new texts; bundled fallback updated).
* Modal (needs the matching shared modal library): the Business wallet accordion is replaced by a Business Wallet entry under Key capabilities that links to the wallet record; integration options, service model, deployment, status, eIDAS roles and certificate management link to the glossary.
* New optional Pro field `media` (videos and images, same shape and limits as the Wallet Catalog): schema, crawler, validation, tier rules (stripped for Community), submission/export, update form prefill and a Media section in both forms (image upload via the shared card-image endpoint).
* Forms: supported personal wallets use a type-ahead field with removable chips (same pattern as the Use Case Catalog forms).

= 1.1.1 =
* Community/Pro listing tiers for connectors, mirroring the Wallet Catalog: Community listings cap the description at 200 characters and cannot publish website, documentation and repository (server-side enforcement on submit and export, tier-aware locks, hints and plan badge in both forms). Official and full Community listings keep all fields. Export stamps `catalogTier` / `catalogListingDepth`.
* Crawler inherits `catalogTier` and `catalogListingDepth` from the organization when the connector has none; the JSON schema accepts both fields.
* Community updates never copy the crawler's organization logo/website fallback into the connector's own data.
* Requires the shared `fides_catalog_tier_ui_enabled` switch and `Fides_Catalog_Org_Tier` / `org-tier` REST route from `fides-community-tools-tiles`.

= 1.1.0 =
* New shortcodes `[fides_wallet_connector_submit_form]` and `[fides_wallet_connector_update_form]` (same flow and UX as the Wallet Catalog forms) with all connector schema fields, conditional fields and server-side schema/cross-catalog validation.
* Submissions use the shared tiles submission core (`wallet-connector` type, review in wp-admin, GitHub export to `data/wp-export/wallet-connector.json`). Requires `fides-community-tools-tiles` with the submission registry.
* Adds a settings page for the update-form URL and the REST endpoint `fides-catalog/v1/wallet-connector/org-context`.

= 1.0.1 =
* SSR/noscript detail output now shows human-readable labels (e.g. SD-JWT VC, REST API, Hosted UI (redirect)) matching the interactive modal; unknown codes are humanized.

= 1.0.0 =
* Initial connector listing, filtering, shared modal, SSR/SEO registry, and deeplink support.
