<?php
/**
 * Design-system data layer for wallet connectors (design pilot, styleguide v3).
 *
 * Data, labels, filters, facets, sorting and URLs for the overview
 * ([fides_wallet_connector_catalog]) and the record page
 * ([fides_connector_detail], served at /connector/{id}/). The filter groups,
 * matching rules, option counts and sort keys are those of the former classic
 * listing, so the overview lists the same records for the same choices.
 * Every value comes from the record; nothing is inferred.
 *
 * Supported / not supported / unknown: only the booleans openSource and
 * managedService can say "no". List fields (formats, protocols, integrations,
 * connectorFunctions) only say what is supported; an absent value is unknown.
 *
 * Shareable later (v3 standard for the other catalogs): the URL state model
 * (requested_state / url_for), facet counting with "all groups but its own",
 * the sidebar + draft panel markup in Fides_Connector_Overview and
 * assets/connector-design.js are catalog-agnostic apart from the group table.
 *
 * @package fides-wallet-connector-catalog
 */

if (! defined('ABSPATH')) {
    exit;
}

final class Fides_Connector_Design {

    public const STYLE_HANDLE  = 'fides-connector-design';
    public const SCRIPT_HANDLE = 'fides-connector-design';
    public const PAGE_SIZE     = 18;
    public const PAGE_PARAM    = 'catalog_page';
    public const DETAIL_PATH   = '/connector/';
    public const LEARN_PATH    = '/learn/topics/for-businesses/how-do-wallet-connectors-work/';

    private const ARF_PROFILE = 'EUDI Wallet ARF';

    /** Sort keys and labels of the listing script, in its order. */
    public const SORTS = array(
        'explore'     => 'Explore',
        'lastUpdated' => 'Last updated',
        'rating'      => 'Likes',
        'az'          => 'A-Z',
    );

    /**
     * Filter groups (URL parameter => definition), in the sidebar order of the listing script.
     * kind: "flags" = independent on/off options; "list" = OR within the group, AND between groups.
     */
    public const GROUPS = array(
        'eudi'       => array('label' => 'EUDI Wallet', 'kind' => 'flags', 'vocab' => 'EUDI Wallet'),
        'capability' => array('label' => 'Capabilities', 'kind' => 'list', 'vocab' => 'connectorFunctions'),
        'deployment' => array('label' => 'Deployment Model', 'kind' => 'list', 'vocab' => 'deploymentModel'),
        'backend'    => array('label' => 'Backend Integration', 'kind' => 'list', 'vocab' => 'backendIntegrations'),
        'frontend'   => array('label' => 'Frontend Integration', 'kind' => 'list', 'vocab' => 'frontendIntegrations'),
        'country'    => array('label' => 'Country', 'kind' => 'list', 'vocab' => 'country'),
        'license'    => array('label' => 'License', 'kind' => 'list', 'vocab' => 'license'),
    );

    /** Labels mirrored from VALUE_LABELS / CONNECTOR_VALUE_LABELS. */
    private const VALUE_LABELS = array(
        'issuer'               => 'Issuer',
        'verifier'             => 'Verifier',
        'saas'                 => 'Hosted (SaaS)',
        'on_premises'          => 'On-premises',
        'hybrid'               => 'Hybrid',
        'oidc_oauth2'          => 'OIDC / OAuth 2.0',
        'saml2'                => 'SAML 2.0',
        'rest_api'             => 'REST API',
        'webhooks'             => 'Webhooks',
        'server_sdk'           => 'Server SDK',
        'hosted_ui_redirect'   => 'Hosted UI (redirect)',
        'headless_api'         => 'Headless API',
        'frontend_sdk'         => 'Frontend SDK',
        'web_component'        => 'Web component',
        'other'                => 'Other',
        'rp_intermediary'      => 'RP intermediary',
        'eaa_provider'         => 'EAA provider',
        'qeaa_provider'        => 'QEAA provider',
        'development'          => 'In Development',
        'beta'                 => 'Beta',
        'production'           => 'Production',
        'deprecated'           => 'Deprecated',
        'sd_jwt_vc'            => 'SD-JWT VC',
        'mdoc'                 => 'ISO mDoc',
        'jwt_vc'               => 'JWT VC',
        'vcdm_1_1'             => 'VCDM 1.1',
        'vcdm_2_0'             => 'VCDM 2.0',
        'anoncreds'            => 'AnonCreds',
        'idemix'               => 'Idemix',
        'apple_wallet_pass'    => 'Apple Wallet Pass',
        'google_wallet_pass'   => 'Google Wallet Pass',
        'acdc'                 => 'ACDC',
    );

    /** Option labels that differ from the plain value label inside one filter group. */
    private const OPTION_LABELS = array(
        'eudi'       => array('eudi' => 'EUDI Wallet Connector', 'intermediary' => 'eIDAS Intermediary'),
        'deployment' => array('saas' => 'Hosted (SaaS)', 'on_premises' => 'On-premises'),
        'license'    => array('open' => 'Open Source', 'proprietary' => 'Proprietary'),
    );

    private const LICENSE_LABELS = array(
        'GPL-3.0-or-later'  => 'GPL-3.0 or later',
        'AGPL-3.0-or-later' => 'AGPL-3.0 or later',
        'LGPL-3.0-or-later' => 'LGPL-3.0 or later',
        'proprietary'       => 'Proprietary (closed source)',
        'other'             => 'Other',
    );

    private const COUNTRY_NAMES = array(
        'AD' => 'Andorra', 'AL' => 'Albania', 'AT' => 'Austria', 'AU' => 'Australia', 'BE' => 'Belgium', 'BG' => 'Bulgaria',
        'BA' => 'Bosnia and Herzegovina', 'CA' => 'Canada', 'CH' => 'Switzerland', 'CY' => 'Cyprus', 'CZ' => 'Czech Republic',
        'DE' => 'Germany', 'DK' => 'Denmark', 'EE' => 'Estonia', 'ES' => 'Spain', 'EU' => 'European Union', 'FI' => 'Finland',
        'FR' => 'France', 'GB' => 'United Kingdom', 'GR' => 'Greece', 'HR' => 'Croatia', 'HU' => 'Hungary', 'IE' => 'Ireland',
        'IL' => 'Israel', 'IN' => 'India', 'IS' => 'Iceland', 'IT' => 'Italy', 'JP' => 'Japan', 'KR' => 'South Korea',
        'XK' => 'Kosovo', 'LI' => 'Liechtenstein', 'LT' => 'Lithuania', 'LU' => 'Luxembourg', 'LV' => 'Latvia', 'MC' => 'Monaco',
        'MD' => 'Moldova', 'ME' => 'Montenegro', 'MK' => 'North Macedonia', 'MT' => 'Malta', 'NL' => 'Netherlands',
        'NO' => 'Norway', 'NZ' => 'New Zealand', 'PL' => 'Poland', 'PT' => 'Portugal', 'RO' => 'Romania', 'RS' => 'Serbia',
        'SE' => 'Sweden', 'SG' => 'Singapore', 'SI' => 'Slovenia', 'SK' => 'Slovakia', 'SM' => 'San Marino', 'TR' => 'Turkey',
        'UA' => 'Ukraine', 'US' => 'United States', 'VA' => 'Vatican City',
    );

    /** @var list<array<string, mixed>>|null */
    private static ?array $items = null;
    /** @var array<string, int>|null */
    private static ?array $likes = null;
    private static ?int $detail_page_id = null;
    private static ?string $overview_url = null;
    /** @var array<string, mixed>|null */
    private static ?array $vocabulary = null;
    /** @var array{lower: array<string, array{key: string, entry: array<string, mixed>}>, fold: array<string, array{key: string, entry: array<string, mixed>}>}|null */
    private static ?array $vocabulary_match_index = null;

    public static function bootstrap(): void {
        add_action('wp_enqueue_scripts', array(__CLASS__, 'register_assets'), 24);
        add_action('wp_enqueue_scripts', array(__CLASS__, 'enqueue_for_current_post'), 25);
        add_action('template_redirect', array(__CLASS__, 'redirect_to_detail_route'), 5);
        add_filter('get_canonical_url', array(__CLASS__, 'filter_canonical'), 20, 2);
        add_filter('document_title_parts', array(__CLASS__, 'filter_title_parts'), 20);
        add_filter('pre_get_document_title', array(__CLASS__, 'filter_document_title'), 30);
        add_filter('wp_robots', array(__CLASS__, 'filter_robots'), 20);
        // Yoast prints its own robots and canonical tags; core lists pages in the sitemap when Yoast sitemaps are off.
        add_filter('wpseo_robots_array', array(__CLASS__, 'filter_yoast_robots'), 20);
        add_filter('wpseo_canonical', array(__CLASS__, 'filter_yoast_canonical'), 100);
        add_filter('wpseo_opengraph_url', array(__CLASS__, 'filter_yoast_opengraph_url'), 100);
        add_filter('wp_sitemaps_posts_query_args', array(__CLASS__, 'filter_sitemap_query'), 20, 2);
        add_filter('wpseo_exclude_from_sitemap_by_post_ids', array(__CLASS__, 'filter_yoast_sitemap_exclusions'), 20);
        add_action('wp_head', array(__CLASS__, 'render_og_locale'), 100);
    }

    /** og:locale of the page language on a record page; Yoast prints its own when it owns the Open Graph tags. */
    public static function render_og_locale(): void {
        if (defined('WPSEO_VERSION') || self::routed_record() === null) {
            return;
        }
        $locale = (string) get_locale();
        if (preg_match('/^[a-z]{2,3}_[A-Z]{2}$/', $locale)) {
            echo '<meta property="og:locale" content="' . esc_attr($locale) . "\" />\n";
        }
    }

    /** True on the page that hosts [fides_connector_detail] when it is reached through /connector/{id}/. */
    private static function on_detail_route(): bool {
        return self::is_detail_route() && is_page() && (int) get_queried_object_id() === self::detail_page_id();
    }

    private static function routed_record(): ?array {
        if (! self::on_detail_route()) {
            return null;
        }
        $id = self::requested_id();
        return $id !== '' ? self::find($id) : null;
    }

    /** The record URL is the canonical, never the page that hosts the shortcode; unknown records get none. */
    public static function filter_canonical($url, $post = null) {
        if (! self::on_detail_route()) {
            $paged = self::overview_paged_url();
            return $paged !== '' && self::is_own_permalink($url) ? $paged : $url;
        }
        $item = self::routed_record();
        return $item !== null ? self::detail_url((string) $item['id']) : '';
    }

    /**
     * URL of an unfiltered follow-on overview page (?catalog_page=2), which is its own canonical. '' for page 1, for
     * filtered, searched or sorted URLs (they keep the plain overview) and on every other page. A page number past the
     * end shows the last page, so it points there.
     */
    public static function overview_paged_url(): string {
        if (self::is_detail_route() || ! is_page()
            || ! class_exists('Fides_CX_Shell') || ! method_exists('Fides_CX_Shell', 'overview_canonical_url')) {
            return '';
        }
        $post = get_post((int) get_queried_object_id());
        if (! $post instanceof WP_Post
            || ! preg_match('/\[fides_wallet_connector_catalog\b[^\]]*\bdesign="pilot"/', (string) $post->post_content)) {
            return '';
        }
        $plain = (string) get_permalink($post);
        $page  = self::requested_state()['page'];
        if ($page <= 1 || Fides_CX_Shell::overview_canonical_url($plain, self::PAGE_PARAM) === $plain) {
            return '';
        }
        $total = count(self::filter_items(self::items(), self::default_state()));
        $page  = min($page, max(1, (int) ceil($total / self::PAGE_SIZE)));
        return $page > 1 ? add_query_arg(self::PAGE_PARAM, $page, $plain) : '';
    }

    /** True when $url is the plain address of the current page; a canonical an editor typed in Yoast is left alone. */
    private static function is_own_permalink($url): bool {
        return is_string($url) && $url !== ''
            && untrailingslashit($url) === untrailingslashit((string) get_permalink((int) get_queried_object_id()));
    }

    /** @param array<string, string> $parts */
    public static function filter_title_parts($parts) {
        if (! self::on_detail_route() || ! is_array($parts)) {
            return $parts;
        }
        $item           = self::routed_record();
        $parts['title'] = $item !== null ? (string) $item['name'] . ' - ' . self::translated('Wallet connectors', 'Wallet connector catalog') : self::translated('Wallet connector not found');
        return $parts;
    }

    /**
     * TranslatePress translates the document title as one string, so "{name} - Wallet connectors" would need a row per
     * record. The catalog label is therefore looked up in the TranslatePress dictionary of the current language.
     */
    public static function filter_document_title($title) {
        if (! self::on_detail_route() || ! is_string($title) || $title === '') {
            return $title;
        }
        $item = self::routed_record();
        if ($item === null) {
            return $title;
        }
        $sep   = apply_filters('document_title_separator', '-');
        $parts = array((string) $item['name'], self::translated('Wallet connectors', 'Wallet connector catalog'));
        $blog  = trim((string) get_bloginfo('name'));
        if ($blog !== '') {
            $parts[] = $blog;
        }
        return implode(' ' . $sep . ' ', $parts);
    }

    /** A UI string in the current TranslatePress language (the English text when there is no translation). */
    /**
     * Looks $text up in the TranslatePress dictionary of the current language. $source names a separate dictionary
     * row when the same English text needs another translation here (the menu label "Wallet connectors" vs this title part).
     */
    public static function translated(string $text, string $source = ''): string {
        return class_exists('Fides_CX_Shell') ? Fides_CX_Shell::translated($text, $source) : $text;
    }

    /** @param array<string, bool|string> $robots */
    public static function filter_robots($robots) {
        if (! is_array($robots)) {
            return $robots;
        }
        if (self::hides_record_template()) {
            $robots['noindex'] = true;
        } elseif (is_singular() && ! self::on_detail_route() && class_exists('Fides_CX_Shell')) {
            $post = get_post();
            if ($post instanceof WP_Post && has_shortcode((string) $post->post_content, 'fides_wallet_connector_catalog')) {
                $robots = Fides_CX_Shell::robots_for_overview($robots, true);
            }
        }
        return $robots;
    }

    /** The record template shown without a record (directly, or an unknown id) is not a page of its own. */
    private static function hides_record_template(): bool {
        if (self::on_detail_route()) {
            return self::routed_record() === null;
        }
        $post = is_page() ? get_post() : null;
        return $post instanceof WP_Post && has_shortcode((string) $post->post_content, 'fides_connector_detail');
    }

    /** @param array<string, string> $robots */
    public static function filter_yoast_robots($robots) {
        if (is_array($robots) && self::hides_record_template()) {
            $robots['index'] = 'noindex';
        }
        return $robots;
    }

    public static function filter_yoast_canonical($canonical) {
        if (self::on_detail_route()) {
            return self::routed_record() === null ? false : $canonical;
        }
        // Yoast leaves the canonical out on a noindex page; an empty value stays empty.
        $paged = self::overview_paged_url();
        return $paged !== '' && self::is_own_permalink($canonical) ? $paged : $canonical;
    }

    /** og:url follows the same page number, also where search engines are blocked and there is no canonical. */
    public static function filter_yoast_opengraph_url($url) {
        // An unknown record has no address of its own; do not advertise the record template.
        if (self::on_detail_route() && self::routed_record() === null) {
            return false;
        }
        $paged = self::overview_paged_url();
        return $paged !== '' && self::is_own_permalink($url) ? $paged : $url;
    }

    /** @return list<int> published pages holding the record shortcode, with or without the setting */
    private static function record_template_ids(): array {
        $pages = get_posts(array('post_type' => 'page', 'post_status' => 'publish', 'posts_per_page' => 20, 's' => 'fides_connector_detail'));
        $ids   = array();
        foreach ($pages as $page) {
            if (has_shortcode((string) $page->post_content, 'fides_connector_detail')) {
                $ids[] = (int) $page->ID;
            }
        }
        return $ids;
    }

    public static function filter_sitemap_query($args, $post_type) {
        if ($post_type === 'page') {
            $args['post__not_in'] = array_merge((array) ($args['post__not_in'] ?? array()), self::record_template_ids());
        }
        return $args;
    }

    public static function filter_yoast_sitemap_exclusions($ids) {
        return array_merge((array) $ids, self::record_template_ids());
    }

    public static function flush_cache(): void {
        self::$items                    = null;
        self::$likes                    = null;
        self::$detail_page_id           = null;
        self::$overview_url             = null;
        self::$vocabulary               = null;
        self::$vocabulary_match_index   = null;
    }

    /** True when the shared design system is loaded (tiles with the DS classes). */
    public static function available(): bool {
        return class_exists('Fides_DS_Detail_Top') && class_exists('Fides_DS_Gallery') && class_exists('Fides_CX_Shell');
    }

    public static function register_assets(): void {
        $css = FIDES_WALLET_CONNECTOR_CATALOG_DIR . 'assets/connector-design.css';
        $js  = FIDES_WALLET_CONNECTOR_CATALOG_DIR . 'assets/connector-design.js';
        // The shared "fides-cx" shell (fides-community-tools-tiles) carries the common styles and scripts.
        if (class_exists('Fides_CX_Shell')) {
            Fides_CX_Shell::register();
        }
        $style_deps  = wp_style_is('fides-cx-shell', 'registered') ? array('fides-cx-shell') : array();
        $script_deps = wp_script_is('fides-cx-shell', 'registered') ? array('fides-cx-shell') : array();
        wp_register_style(
            self::STYLE_HANDLE,
            FIDES_WALLET_CONNECTOR_CATALOG_URL . 'assets/connector-design.css',
            $style_deps,
            file_exists($css) ? (string) filemtime($css) : FIDES_WALLET_CONNECTOR_CATALOG_VERSION
        );
        wp_register_script(
            self::SCRIPT_HANDLE,
            FIDES_WALLET_CONNECTOR_CATALOG_URL . 'assets/connector-design.js',
            $script_deps,
            file_exists($js) ? (string) filemtime($js) : FIDES_WALLET_CONNECTOR_CATALOG_VERSION,
            true
        );
    }

    /** Styles in <head> on pilot pages (and on /connector/{id}/, which renders the detail page). */
    public static function enqueue_for_current_post(): void {
        if (! is_singular()) {
            return;
        }
        $post = get_post();
        if ($post instanceof WP_Post && self::is_pilot_content((string) $post->post_content)) {
            self::enqueue();
        }
    }

    public static function is_pilot_content(string $content): bool {
        return has_shortcode($content, 'fides_connector_detail') || has_shortcode($content, 'fides_wallet_connector_catalog');
    }

    public static function enqueue(): void {
        if (! wp_style_is(self::STYLE_HANDLE, 'registered')) {
            self::register_assets();
        }
        wp_enqueue_style('fides-design-system');
        wp_enqueue_script('fides-design-system');
        // Shared shell first (its script also carries the REST config for likes), then the connector files.
        if (class_exists('Fides_CX_Shell')) {
            Fides_CX_Shell::enqueue();
        }
        wp_enqueue_style(self::STYLE_HANDLE);
        wp_enqueue_script(self::SCRIPT_HANDLE);
    }

    // ---------- Routing ----------

    /**
     * Detail template page (Settings → Detail page URL, resolved to an ID on save); 0 when unset or invalid, which
     * switches the record route off. The filter fides_connector_detail_page_id may return a page ID instead (0 = off).
     * Cost per request: one autoloaded option and one get_post() by ID; nothing searches post_content.
     */
    public static function detail_page_id(): int {
        if (self::$detail_page_id !== null) {
            return self::$detail_page_id;
        }
        $filtered = apply_filters('fides_connector_detail_page_id', null);
        self::$detail_page_id = is_int($filtered) ? $filtered : Fides_Connector_Settings::detail_page_id();
        return self::$detail_page_id;
    }

    /**
     * Overview URL for Back and the breadcrumb: Settings → Overview page URL, else the listing_url attribute of the
     * detail shortcode on the template page, else the default listing path.
     */
    public static function overview_url(): string {
        if (self::$overview_url !== null) {
            return self::$overview_url;
        }
        $url = trim((string) get_option(Fides_Connector_Settings::OVERVIEW_URL, ''));
        $id  = $url === '' ? self::detail_page_id() : 0;
        if ($id > 0 && preg_match('/\[fides_connector_detail[^\]]*\blisting_url="([^"]+)"/', (string) get_post_field('post_content', $id), $m)) {
            $url = $m[1];
        }
        self::$overview_url = $url !== '' ? esc_url_raw($url) : home_url(Fides_Wallet_Connector_Catalog_SSR::LISTING_PATH);
        return self::$overview_url;
    }

    /** Canonical record URL: /connector/{id}/ (home_url keeps /nl/ on the Dutch site). */
    public static function detail_url(string $id): string {
        return home_url(self::DETAIL_PATH . rawurlencode($id) . '/');
    }

    /** Requested record id: /connector/{id}/ (query var) or ?connector=. */
    public static function requested_id(): string {
        $id = (string) get_query_var('connector', '');
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if ($id === '' && isset($_GET['connector']) && is_string($_GET['connector'])) {
            $id = (string) wp_unslash($_GET['connector']); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        }
        $id = trim(rawurldecode($id));
        return preg_match('/^[a-z0-9][a-z0-9._-]*$/i', $id) ? $id : '';
    }

    /** True when the request path is /connector/{id}/ (with or without a language prefix). */
    public static function is_detail_route(): bool {
        $path = (string) wp_parse_url(isset($_SERVER['REQUEST_URI']) ? (string) wp_unslash($_SERVER['REQUEST_URI']) : '', PHP_URL_PATH);
        return (bool) preg_match('#(^|/)connector/[^/]+/?$#', $path);
    }

    /**
     * Every record has one address, /connector/{id}/:
     * - ?connector={id} on any front-end page moves there (301), except on the submit and update form pages, which
     *   read ?connector= to preselect a record;
     * - the template page under its own path moves to the record named in its id attribute;
     * - an unknown id on /connector/{id}/ answers 404.
     * Nothing happens while the detail page URL is not set (see Fides_Connector_Settings::problem()).
     */
    public static function redirect_to_detail_route(): void {
        if (is_admin() || wp_doing_ajax() || (defined('REST_REQUEST') && REST_REQUEST) || is_feed()) {
            return;
        }
        $post    = is_singular() ? get_post() : null;
        $content = $post instanceof WP_Post ? (string) $post->post_content : '';
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if (! isset($_GET['connector']) && ! has_shortcode($content, 'fides_connector_detail')) {
            return;
        }
        $detail_page = self::detail_page_id();
        if ($detail_page === 0) {
            return;
        }
        $is_detail = $post instanceof WP_Post && (int) $post->ID === $detail_page;
        $id        = self::requested_id();
        if ($is_detail && self::is_detail_route()) {
            if ($id === '' || self::find($id) === null) {
                status_header(404);
                nocache_headers();
            }
            return;
        }
        if ($content !== '' && (has_shortcode($content, 'fides_wallet_connector_update_form') || has_shortcode($content, 'fides_wallet_connector_submit_form'))) {
            return;
        }
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $from_query = isset($_GET['connector']);
        if (! $from_query) {
            $id = '';
        }
        if ($is_detail && $id === '' && preg_match('/\[fides_connector_detail[^\]]*\bid="([^"]+)"/', $content, $m)) {
            $id = $m[1];
        }
        if ($id === '' || self::find($id) === null) {
            if ($from_query && $id !== '') {
                // An unknown record in an old ?connector= link answers 404 (no redirect to an address that answers 404).
                status_header(404);
                nocache_headers();
            }
            return;
        }
        wp_safe_redirect(self::detail_url($id), 301);
        exit;
    }

    // ---------- Data ----------

    /** @return list<array<string, mixed>> */
    public static function items(): array {
        if (self::$items !== null) {
            return self::$items;
        }
        $items = array();
        if (class_exists('Fides_Catalog_Source')) {
            $source = Fides_Catalog_Source::for('connector');
            if ($source) {
                $items = $source->all();
            }
        }
        if (empty($items)) {
            $path  = FIDES_WALLET_CONNECTOR_CATALOG_DIR . 'data/aggregated.json';
            $data  = file_exists($path) ? json_decode((string) file_get_contents($path), true) : null;
            $items = is_array($data) && isset($data['connectors']) && is_array($data['connectors']) ? $data['connectors'] : array();
        }
        /** Filters the connectors used by the design views (tests inject fixtures). */
        $items       = apply_filters('fides_connector_design_items', $items);
        self::$items = array_values(array_filter(is_array($items) ? $items : array(), static function ($item) {
            return is_array($item) && ! empty($item['id']) && ! empty($item['name']);
        }));
        return self::$items;
    }

    /** @return array<string, mixed>|null */
    public static function find(string $id): ?array {
        foreach (self::items() as $item) {
            if ((string) $item['id'] === $id) {
                return $item;
            }
        }
        return null;
    }

    /** Like counts of all connectors (one query); 0 when the ratings table is unavailable. */
    public static function likes(string $id): int {
        if (self::$likes === null) {
            self::$likes = array();
            if (class_exists('Fides_Catalog_Ratings') && method_exists('Fides_Catalog_Ratings', 'like_counts_for_ids')) {
                $counts      = Fides_Catalog_Ratings::like_counts_for_ids('connector', array_map(static function ($item) {
                    return (string) $item['id'];
                }, self::items()));
                self::$likes = is_array($counts) ? array_map('intval', $counts) : array();
            }
        }
        return (int) (self::$likes[ $id ] ?? 0);
    }

    /** Vocabulary entry for an exact glossary key (bundled copy of the interop-profiles vocabulary). */
    public static function vocabulary(string $key): array {
        self::load_vocabulary();
        $entry = self::$vocabulary[ $key ] ?? null;
        return is_array($entry) ? $entry : array();
    }

    /**
     * Glossary entry for a catalog value that may not use the vocabulary key.
     *
     * Order: exact key, then a case-insensitive key or alias, then a
     * separator-insensitive match (letters and digits only) when that match is
     * unique. duplicateOf is followed until an entry has a description.
     * An ambiguous fold is skipped, so a longer name is not attached to a
     * shorter term. Definitions are never invented here.
     *
     * @return array{key: string, entry: array<string, mixed>}
     */
    public static function vocabulary_match(string $value): array {
        $value = trim($value);
        if ($value === '') {
            return array();
        }
        self::load_vocabulary();
        if (isset(self::$vocabulary[ $value ]) && is_array(self::$vocabulary[ $value ])) {
            $resolved = self::vocabulary_with_description($value);
            if ($resolved !== array()) {
                return $resolved;
            }
        }
        $index = self::vocabulary_match_index();
        $lower = strtolower($value);
        if (isset($index['lower'][ $lower ])) {
            return $index['lower'][ $lower ];
        }
        $fold = self::vocabulary_fold($value);
        if ($fold !== '' && isset($index['fold'][ $fold ])) {
            return $index['fold'][ $fold ];
        }
        return array();
    }

    private static function load_vocabulary(): void {
        if (self::$vocabulary !== null) {
            return;
        }
        $path             = FIDES_WALLET_CONNECTOR_CATALOG_DIR . 'assets/vocabulary.json';
        $data             = file_exists($path) ? json_decode((string) file_get_contents($path), true) : null;
        self::$vocabulary = is_array($data) && isset($data['terms']) && is_array($data['terms']) ? $data['terms'] : array();
    }

    /**
     * @return array{key: string, entry: array<string, mixed>}
     */
    private static function vocabulary_with_description(string $key): array {
        $seen = array();
        while ($key !== '' && ! isset($seen[ $key ])) {
            $seen[ $key ] = true;
            $entry        = self::$vocabulary[ $key ] ?? null;
            if (! is_array($entry)) {
                return array();
            }
            if (trim((string) ($entry['description'] ?? '')) !== '') {
                return array('key' => $key, 'entry' => $entry);
            }
            $next = trim((string) ($entry['duplicateOf'] ?? ''));
            if ($next === '' || $next === $key) {
                return array();
            }
            $key = $next;
        }
        return array();
    }

    /**
     * @return array{lower: array<string, array{key: string, entry: array<string, mixed>}>, fold: array<string, array{key: string, entry: array<string, mixed>}>}
     */
    private static function vocabulary_match_index(): array {
        if (self::$vocabulary_match_index !== null) {
            return self::$vocabulary_match_index;
        }
        self::load_vocabulary();
        $lower = array();
        $fold  = array();
        foreach (self::$vocabulary as $key => $entry) {
            if (! is_string($key) || ! is_array($entry)) {
                continue;
            }
            $resolved = self::vocabulary_with_description($key);
            if ($resolved === array()) {
                continue;
            }
            $labels = array($key);
            foreach ((array) ($entry['aliases'] ?? array()) as $alias) {
                if (is_string($alias) && trim($alias) !== '') {
                    $labels[] = trim($alias);
                }
            }
            foreach ($labels as $label) {
                self::vocabulary_index_put($lower, strtolower($label), $resolved);
                self::vocabulary_index_put($fold, self::vocabulary_fold($label), $resolved);
            }
        }
        self::$vocabulary_match_index = array(
            'lower' => array_filter($lower),
            'fold'  => array_filter($fold),
        );
        return self::$vocabulary_match_index;
    }

    /**
     * @param array<string, array{key: string, entry: array<string, mixed>}|null> $map
     * @param array{key: string, entry: array<string, mixed>}                     $resolved
     */
    private static function vocabulary_index_put(array &$map, string $label, array $resolved): void {
        if ($label === '') {
            return;
        }
        if (! array_key_exists($label, $map)) {
            $map[ $label ] = $resolved;
            return;
        }
        if (is_array($map[ $label ]) && $map[ $label ]['key'] !== $resolved['key']) {
            $map[ $label ] = null;
        }
    }

    private static function vocabulary_fold(string $value): string {
        return (string) preg_replace('/[^a-z0-9]+/', '', strtolower($value));
    }

    // ---------- Field helpers ----------

    /** @return list<string> */
    public static function strings(array $item, string $field): array {
        $raw = $item[ $field ] ?? array();
        $raw = is_array($raw) ? $raw : array($raw);
        return array_values(array_unique(array_filter(array_map(static function ($value) {
            return is_scalar($value) ? trim((string) $value) : '';
        }, $raw), 'strlen')));
    }

    public static function value_label(string $value): string {
        if (isset(self::VALUE_LABELS[ $value ])) {
            return self::VALUE_LABELS[ $value ];
        }
        return strpos($value, '_') === false ? $value : ucfirst(str_replace('_', ' ', $value));
    }

    /** @return list<string> */
    public static function labels(array $item, string $field): array {
        return array_values(array_unique(array_map(array(__CLASS__, 'value_label'), self::strings($item, $field))));
    }

    public static function provider(array $item): string {
        return trim((string) ($item['organization']['name'] ?? ''));
    }

    public static function country_code(array $item): string {
        return strtoupper(trim((string) ($item['organization']['country'] ?? '')));
    }

    /**
     * "Provider · Country" with each part in its own element, so the translation layer translates the country name
     * as a standalone string while the provider name is never translated.
     */
    public static function provider_line_html(string $provider, string $country, string $org_url = '', string $link_class = ''): string {
        $parts = array();
        if ($provider !== '') {
            $parts[] = $org_url !== ''
                ? '<a' . ($link_class !== '' ? ' class="' . esc_attr($link_class) . '"' : '') . ' href="' . esc_url($org_url) . '" data-no-translation>' . esc_html($provider) . '</a>'
                : '<span data-no-translation>' . esc_html($provider) . '</span>';
        }
        if ($country !== '') {
            $parts[] = '<span>' . esc_html($country) . '</span>';
        }
        return implode(' · ', $parts);
    }

    public static function country_label(string $code): string {
        return self::COUNTRY_NAMES[ $code ] ?? $code;
    }

    public static function http_url($url): string {
        $url = is_string($url) ? trim($url) : '';
        return preg_match('#^https?://[^\s/]+#i', $url) ? $url : '';
    }

    /**
     * Outbound attribution, same rules as appendOutboundUtm() in the shared fides-catalog-ui.js (modal links on main):
     * only http(s) links to another host get utm_source=fides.community, utm_medium=referral,
     * utm_campaign=connector_catalog; links to this site or (*.)fides.community and links that already carry utm_source
     * stay as they are. Filter fides_catalog_outbound_utm (false) switches it off, like window.fidesCatalogOutboundUtm.
     * Candidate to move to the shared core when the other catalogs get their new pages.
     */
    public static function outbound_url(string $url): string {
        if (! apply_filters('fides_catalog_outbound_utm', true, 'connector')) {
            return $url;
        }
        $parts = wp_parse_url($url);
        if (! is_array($parts) || ! in_array(strtolower((string) ($parts['scheme'] ?? '')), array('http', 'https'), true) || empty($parts['host'])) {
            return $url;
        }
        $host = preg_replace('/^www\./', '', strtolower((string) $parts['host']));
        $own  = preg_replace('/^www\./', '', strtolower((string) wp_parse_url(home_url('/'), PHP_URL_HOST)));
        if ($host === $own || $host === 'fides.community' || substr($host, -16) === '.fides.community') {
            return $url;
        }
        parse_str((string) ($parts['query'] ?? ''), $query);
        if (array_key_exists('utm_source', $query)) {
            return $url;
        }
        return add_query_arg(array(
            'utm_source'   => 'fides.community',
            'utm_medium'   => 'referral',
            'utm_campaign' => 'connector_catalog',
        ), $url);
    }

    /**
     * Matomo attributes, same contract as connectorAnalyticsAttrString() / connectorSalesTrackAttrString() in the
     * shared fides-catalog-ui.js: provider id = orgId (or organization.id) without "org:", lowercased, "|" and spaces
     * replaced by "-". connector-design.js sends "Provider Outbound" on click and "Detail Open" on the record page.
     */
    public static function analytics_attrs(array $item): string {
        $org = is_array($item['organization'] ?? null) ? $item['organization'] : array();
        return Fides_CX_Shell::analytics_attrs(
            'connector',
            (string) ($item['orgId'] ?? ($org['orgId'] ?? ($org['id'] ?? ''))),
            (string) ($org['name'] ?? ''),
            (string) ($item['id'] ?? ''),
            (string) ($item['name'] ?? '')
        );
    }

    /** @param string $link_type product | documentation | demo | code_repository (main's provider outbound link types). */
    public static function sales_track_attrs(array $item, string $link_type): string {
        $attrs = self::analytics_attrs($item);
        return $attrs === '' ? '' : ' data-sales-track="wallet-link"' . $attrs . ' data-link-type="' . esc_attr($link_type) . '" data-matomo-ignore="1"';
    }

    public static function logo(array $item): string {
        $logo = self::http_url($item['logo'] ?? '');
        return $logo !== '' ? $logo : self::http_url($item['organization']['logoUri'] ?? '');
    }

    public static function is_eudi(array $item): bool {
        return in_array(self::ARF_PROFILE, self::strings($item, 'interoperabilityProfiles'), true) || ($item['isEudiWalletConnector'] ?? false) === true;
    }

    /** Official listing: explicit Pro tier (catalogListingIsOfficial in fides-catalog-ui.js); everything else is Community. */
    public static function is_official(array $item): bool {
        $tier = strtolower(trim((string) ($item['catalogTier'] ?? '')));
        return $tier !== '' && $tier !== 'gratis' && $tier !== 'community';
    }

    /**
     * Explore band, same as tierIsPro() in the listing script on main: 0 = Official first.
     * With the tier UI off, every record is band 1. An empty catalogTier still counts as
     * Official when the provider organization is in the official-org list.
     */
    private static function explore_band(array $item): int {
        if (! self::tier_ui_enabled()) {
            return 1;
        }
        if (self::is_official($item)) {
            return 0;
        }
        if (trim((string) ($item['catalogTier'] ?? '')) !== '') {
            return 1;
        }
        $org = trim((string) ($item['orgId'] ?? ''));
        if (strpos($org, 'org:') !== 0) {
            return 1;
        }
        return in_array($org, self::pro_org_ids(), true) ? 0 : 1;
    }

    /** @return list<string> */
    private static function pro_org_ids(): array {
        static $ids = null;
        if ($ids !== null) {
            return $ids;
        }
        $listed = class_exists('Fides_Catalog_Org_Entitlement') && method_exists('Fides_Catalog_Org_Entitlement', 'list_official_org_ids')
            ? Fides_Catalog_Org_Entitlement::list_official_org_ids()
            : array();
        $ids = is_array($listed) ? array_values(array_filter($listed, 'is_string')) : array();
        return $ids;
    }

    public static function tier_ui_enabled(): bool {
        return function_exists('fides_catalog_tier_ui_enabled') && fides_catalog_tier_ui_enabled();
    }

    public static function license_label(array $item): string {
        $license = trim((string) ($item['license'] ?? ''));
        if ($license === 'other' && trim((string) ($item['licenseOther'] ?? '')) !== '') {
            return trim((string) $item['licenseOther']);
        }
        return self::LICENSE_LABELS[ $license ] ?? $license;
    }

    public static function updated_ts(array $item): int {
        foreach (array('updatedAt', 'fetchedAt') as $field) {
            $ts = ! empty($item[ $field ]) ? strtotime((string) $item[ $field ]) : false;
            if ($ts) {
                return (int) $ts;
            }
        }
        return 0;
    }

    /** Deployment as the main catalog's filter labels; hybrid lists both models it matches. '' when not stated. */
    public static function deployment_label(string $model): string {
        $labels = self::OPTION_LABELS['deployment'];
        $model  = strtolower(trim($model));
        if ($model === 'hybrid') {
            return implode(' · ', $labels);
        }
        return $labels[ $model ] ?? ($model !== '' ? self::value_label($model) : '');
    }

    public static function added_ts(array $item): int {
        foreach (array('firstSeenAt', 'createdAt', 'addedAt') as $field) {
            $ts = ! empty($item[ $field ]) ? strtotime((string) $item[ $field ]) : false;
            if ($ts) {
                return (int) $ts;
            }
        }
        return 0;
    }

    /** Date in the page language (WordPress locale), e.g. "3 Dec 2026". */
    public static function date_label(int $ts): string {
        return $ts > 0 ? (string) wp_date('j M Y', $ts) : '';
    }

    public static function update_url(array $item): string {
        if (! self::can_edit($item)) {
            return '';
        }
        $form = self::update_form_url();
        return $form !== '' ? add_query_arg('connector', rawurlencode((string) $item['id']), $form) : '';
    }

    /**
     * Who may open the update form, same rule as userCanEditCatalogItem() in the shared fides-catalog-ui.js (the
     * modal's "Suggest an update" on main): signed in; catalog admins always; Community listings any signed-in user;
     * Official (Pro) listings only a user linked to the organization.
     */
    public static function can_edit(array $item): bool {
        if (! is_user_logged_in()) {
            return false;
        }
        $access = class_exists('Fides_Catalog_Org_Tier') && method_exists('Fides_Catalog_Org_Tier', 'edit_access_for_user')
            ? (array) Fides_Catalog_Org_Tier::edit_access_for_user(get_current_user_id())
            : array('isAdmin' => current_user_can('manage_options'));
        if (! empty($access['isAdmin'])) {
            return true;
        }
        $org = trim((string) ($item['orgId'] ?? ''));
        if (strpos($org, 'org:') !== 0) {
            return true;
        }
        $pro = self::is_official($item)
            || (trim((string) ($item['catalogTier'] ?? '')) === '' && in_array($org, (array) ($access['proOrgIds'] ?? array()), true));
        return ! $pro || in_array($org, (array) ($access['ownedOrgIds'] ?? array()), true);
    }

    /** Organization catalog overview: the option of main's organizationCatalogUrl, else this site's own page. */
    public static function organization_catalog_url(): string {
        return self::http_url((string) get_option('fides_wallet_connector_organization_url', home_url('/organizations/')));
    }

    /** Update form URL for this record regardless of who is viewing ('' without a form page); for the sign-in redirect. */
    public static function update_form_url_for(array $item): string {
        $form = self::update_form_url();
        return $form !== '' ? add_query_arg('connector', rawurlencode((string) $item['id']), $form) : '';
    }

    /** Update form page, '' when this site has no published page with [fides_wallet_connector_update_form]. */
    public static function update_form_url(): string {
        if (! function_exists('fides_wallet_connector_catalog_update_form_url')) {
            return '';
        }
        return self::form_url(fides_wallet_connector_catalog_update_form_url(), 'fides_wallet_connector_update_form');
    }

    public static function submit_url(): string {
        return self::form_url(home_url('/wallet-connectors-submit/'), 'fides_wallet_connector_submit_form');
    }

    /**
     * A form link only when it leads to a form: a URL on this site must be a published page that contains $shortcode
     * (otherwise the button would open a 404 or an unrelated page). URLs on another host are kept as configured.
     */
    public static function form_url(string $url, string $shortcode): string {
        $url = trim($url);
        if ($url === '') {
            return '';
        }
        $host = (string) wp_parse_url($url, PHP_URL_HOST);
        $home = (string) wp_parse_url((string) get_option('home'), PHP_URL_HOST);
        if ($host !== '' && $home !== '' && strcasecmp($host, $home) !== 0) {
            return (string) apply_filters('fides_connector_form_url', $url, $shortcode);
        }
        $path      = trim((string) wp_parse_url($url, PHP_URL_PATH), '/');
        $home_path = trim((string) wp_parse_url((string) get_option('home'), PHP_URL_PATH), '/');
        if ($home_path !== '' && strpos($path . '/', $home_path . '/') === 0) {
            $path = trim(substr($path, strlen($home_path)), '/');
        }
        $page = $path !== '' ? get_page_by_path($path) : null;
        if (! $page instanceof WP_Post && preg_match('#^[a-z]{2}(?:_[A-Z]{2})?/(.+)$#', $path, $m)) {
            $page = get_page_by_path($m[1]);
        }
        $ok = $page instanceof WP_Post && $page->post_status === 'publish' && has_shortcode((string) $page->post_content, $shortcode);
        return (string) apply_filters('fides_connector_form_url', $ok ? $url : '', $shortcode);
    }

    /** Learn article "How do wallet connectors work?" for the current environment. */
    public static function learn_url(): string {
        return function_exists('fides_wallet_connector_catalog_learn_url') ? fides_wallet_connector_catalog_learn_url() : home_url(self::LEARN_PATH);
    }

    /**
     * Learn more questions on the record page: [question, URL, description]. The first is learn_url(); the others sit
     * beside it on the same Learn base (pilot path included), or under home_url() when learn_url() is set elsewhere.
     *
     * @return list<array{0:string, 1:string, 2:string}>
     */
    public static function learn_links(): array {
        $first = self::learn_url();
        $base  = substr($first, -strlen(self::LEARN_PATH)) === self::LEARN_PATH ? substr($first, 0, -strlen(self::LEARN_PATH)) : untrailingslashit(home_url());
        $links = array(
            array('How do wallet connectors work?', $first, 'What a connector does and how frontend and backend integration fit together.'),
            array('How can your organization request data from an EUDI Wallet?', $base . '/learn/topics/for-businesses/requesting-data-from-an-eudi-wallet/', 'The next step for organizations that want to request information, including their role as relying party.'),
            array('How do wallets and services exchange information?', $base . '/learn/topics/technology/how-do-wallets-and-services-exchange-information/', 'Technical background on the exchange a connector supports.'),
        );
        // The first link is the page's own Learn link. The other two are only shown when this site has the article.
        return array_values(array_filter($links, static function (array $link) use ($first): bool {
            if ($link[1] === $first || strpos($link[1], untrailingslashit(home_url()) . '/') !== 0) {
                return true;
            }
            $path = trim((string) wp_parse_url($link[1], PHP_URL_PATH), '/');
            return url_to_postid($link[1]) > 0 || get_page_by_path($path) instanceof WP_Post;
        }));
    }

    /** Organization profile URL when orgId exists in the loaded organization catalog, else '' (shown as plain text). */
    public static function organization_url(array $item): string {
        $org_id = trim((string) ($item['orgId'] ?? ''));
        if ($org_id === '' || ! class_exists('Fides_Organization_Design') || ! method_exists('Fides_Organization_Design', 'find') || Fides_Organization_Design::find($org_id) === null) {
            return '';
        }
        $base = method_exists('Fides_Organization_Design', 'pilot_detail_base') ? Fides_Organization_Design::pilot_detail_base() : '';
        return Fides_Organization_Design::detail_url($org_id, $base);
    }

    /**
     * Wallet record URL: the pilot wallet page when installed, else the canonical /wallet/{id}/. '' when the wallet
     * catalog on this site does not know the wallet (older or unavailable data), so no link leads to a 404.
     */
    public static function wallet_url(string $id): string {
        if ($id === '') {
            return '';
        }
        if (class_exists('Fides_Wallet_Design') && method_exists('Fides_Wallet_Design', 'find') && Fides_Wallet_Design::find($id) === null) {
            return '';
        }
        if (class_exists('Fides_Wallet_Design') && method_exists('Fides_Wallet_Design', 'detail_url')) {
            $base = method_exists('Fides_Wallet_Design', 'pilot_detail_base') ? Fides_Wallet_Design::pilot_detail_base() : '';
            return Fides_Wallet_Design::detail_url($id, $base);
        }
        return home_url('/wallet/' . rawurlencode($id) . '/');
    }

    // ---------- Filters ----------

    /**
     * Values of one filter group for a record (deployment "hybrid" matches both options).
     *
     * @return list<string>
     */
    public static function group_values(array $item, string $group): array {
        switch ($group) {
            case 'eudi':
                return array_values(array_filter(array(
                    self::is_eudi($item) ? 'eudi' : '',
                    in_array('rp_intermediary', self::strings($item, 'eidasRoles'), true) ? 'intermediary' : '',
                )));
            case 'capability':
                return self::strings($item, 'connectorFunctions');
            case 'deployment':
                $model = strtolower(trim((string) ($item['deploymentModel'] ?? '')));
                return $model === 'hybrid' ? array('saas', 'on_premises') : (in_array($model, array('saas', 'on_premises'), true) ? array($model) : array());
            case 'backend':
                return self::strings($item, 'backendIntegrations');
            case 'frontend':
                return self::strings($item, 'frontendIntegrations');
            case 'country':
                $code = self::country_code($item);
                return $code !== '' ? array($code) : array();
            case 'license':
                return array(! empty($item['openSource']) ? 'open' : 'proprietary');
        }
        return array();
    }

    public static function option_label(string $group, string $value): string {
        if (isset(self::OPTION_LABELS[ $group ][ $value ])) {
            return self::OPTION_LABELS[ $group ][ $value ];
        }
        return $group === 'country' ? self::country_label($value) : self::value_label($value);
    }

    /**
     * Default state: the EUDI Wallet Connector option is on (the listing starts that way and Clear restores it).
     *
     * @return array{q:string, sort:string, view:string, page:int, ids:list<string>, filters:array<string, list<string>>}
     */
    public static function default_state(): array {
        $filters = array_fill_keys(array_keys(self::GROUPS), array());
        $filters['eudi'] = array('eudi');
        return array('q' => '', 'sort' => 'explore', 'view' => 'grid', 'page' => 1, 'ids' => array(), 'filters' => $filters);
    }

    /**
     * State from the URL. eudi uses explicit values so the default can be switched off: no parameter = default,
     * eudi=none = nothing in that group.
     */
    public static function requested_state(): array {
        $state = self::default_state();
        // phpcs:disable WordPress.Security.NonceVerification.Recommended
        $get = wp_unslash($_GET);
        // phpcs:enable
        $state['q'] = isset($get['q']) && is_string($get['q']) ? trim($get['q']) : '';
        $sort       = isset($get['sort']) && is_string($get['sort']) ? $get['sort'] : '';
        $state['sort'] = isset(self::SORTS[ $sort ]) ? $sort : 'explore';
        $state['view'] = (isset($get['view']) && $get['view'] === 'list') ? 'list' : 'grid';
        $page          = isset($get[ self::PAGE_PARAM ]) && is_string($get[ self::PAGE_PARAM ]) ? (int) $get[ self::PAGE_PARAM ] : 1;
        $state['page'] = $page > 0 ? $page : 1;
        $ids           = isset($get['connectors']) && is_string($get['connectors']) ? $get['connectors'] : '';
        $state['ids']  = array_values(array_unique(array_filter(array_map('trim', explode(',', $ids)), 'strlen')));
        foreach (array_keys(self::GROUPS) as $group) {
            if (! isset($get[ $group ])) {
                continue;
            }
            $raw = is_array($get[ $group ]) ? $get[ $group ] : explode(',', (string) $get[ $group ]);
            $state['filters'][ $group ] = array_values(array_unique(array_filter(array_map(static function ($value) {
                return is_string($value) ? trim($value) : '';
            }, $raw), static function ($value) {
                return $value !== '' && $value !== 'none';
            })));
        }
        return $state;
    }

    /** Query arguments that represent a state (defaults left out, so the plain overview URL is the default state). */
    public static function query_args(array $state): array {
        $args = array();
        if ($state['q'] !== '') {
            $args['q'] = $state['q'];
        }
        foreach ($state['filters'] as $group => $values) {
            $default = self::default_state()['filters'][ $group ];
            $sorted  = $values;
            sort($sorted);
            if ($sorted === $default) {
                continue;
            }
            $args[ $group ] = $values ? implode(',', $values) : 'none';
        }
        if ($state['ids']) {
            $args['connectors'] = implode(',', $state['ids']);
        }
        if ($state['sort'] !== 'explore') {
            $args['sort'] = $state['sort'];
        }
        if ($state['view'] === 'list') {
            $args['view'] = 'list';
        }
        if ($state['page'] > 1) {
            $args[ self::PAGE_PARAM ] = $state['page'];
        }
        return $args;
    }

    /** Overview URL for a state. */
    public static function url_for(string $base, array $state): string {
        $args = self::query_args($state);
        return $args ? $base . '?' . http_build_query($args) : $base;
    }

    public static function active_count(array $state): int {
        $count = $state['ids'] ? 1 : 0;
        foreach ($state['filters'] as $values) {
            $count += count($values);
        }
        return $count;
    }

    private static function matches_search(array $item, string $q): bool {
        if ($q === '') {
            return true;
        }
        $haystack = implode(' ', array_merge(
            array((string) $item['name'], (string) ($item['description'] ?? ''), self::provider($item), (string) ($item['orgId'] ?? '')),
            self::strings($item, 'connectorFunctions'),
            self::strings($item, 'interoperabilityProfiles'),
            self::strings($item, 'vcFormat'),
            self::strings($item, 'issuanceProtocols'),
            self::strings($item, 'presentationProtocols')
        ));
        return mb_stripos($haystack, $q) !== false;
    }

    /** Record matches every group except $skip (option counts of a group ignore its own selection). */
    public static function matches(array $item, array $state, string $skip = ''): bool {
        if ($state['ids'] && ! in_array((string) $item['id'], $state['ids'], true)) {
            return false;
        }
        if (! self::matches_search($item, $state['q'])) {
            return false;
        }
        foreach ($state['filters'] as $group => $selected) {
            if (! $selected || $group === $skip) {
                continue;
            }
            $own = self::group_values($item, $group);
            if ((self::GROUPS[ $group ]['kind'] ?? 'list') === 'flags') {
                // Flags are independent requirements (EUDI Wallet Connector AND eIDAS Intermediary when both are on).
                if (array_diff($selected, $own)) {
                    return false;
                }
            } elseif (! array_intersect($selected, $own)) {
                return false;
            }
        }
        return true;
    }

    /** @return list<array<string, mixed>> */
    public static function filter_items(array $items, array $state): array {
        return array_values(array_filter($items, static function ($item) use ($state) {
            return self::matches($item, $state);
        }));
    }

    /**
     * Options per group with counts that follow the other groups. An option with no result is hidden unless it is
     * selected (EUDI options always show); hidden options stay in the markup so the browser can show them again.
     *
     * @return array<string, list<array{value:string, label:string, count:int, hidden:bool}>>
     */
    public static function facets(array $items, array $state): array {
        $out = array();
        foreach (array_keys(self::GROUPS) as $group) {
            $all    = array();
            $counts = array();
            foreach ($items as $item) {
                $values = self::group_values($item, $group);
                foreach ($values as $value) {
                    $all[ $value ] = true;
                }
                if (! self::matches($item, $state, $group)) {
                    continue;
                }
                foreach ($values as $value) {
                    $counts[ $value ] = ($counts[ $value ] ?? 0) + 1;
                }
            }
            if ($group === 'eudi') {
                $all = array('eudi' => true, 'intermediary' => true);
            }
            if (isset(self::OPTION_LABELS[ $group ]) && $group !== 'license') {
                $all = array_fill_keys(array_keys(self::OPTION_LABELS[ $group ]), true);
            }
            $options = array();
            foreach (array_keys($all) as $value) {
                $count    = (int) ($counts[ $value ] ?? 0);
                $selected = in_array((string) $value, $state['filters'][ $group ], true);
                $options[] = array(
                    'value'  => (string) $value,
                    'label'  => self::option_label($group, (string) $value),
                    'count'  => $count,
                    'hidden' => $count === 0 && ! $selected && $group !== 'eudi',
                );
            }
            if (! isset(self::OPTION_LABELS[ $group ]) || $group === 'license') {
                usort($options, static function ($a, $b) {
                    return strcasecmp($a['label'], $b['label']);
                });
            }
            if ($options) {
                $out[ $group ] = $options;
            }
        }
        return $out;
    }

    /** Daily deterministic shuffle score (dailyExploreScore in the listing script, FNV-1a over "YYYY-MM-DD|id"). */
    private static function explore_score(array $item): int {
        $seed = gmdate('Y-m-d') . '|' . (string) $item['id'];
        $hash = 2166136261;
        $len  = strlen($seed);
        for ($i = 0; $i < $len; $i++) {
            $hash ^= ord($seed[ $i ]);
            $hash  = ($hash * 16777619) & 0xFFFFFFFF;
        }
        return $hash;
    }

    /** @return list<array<string, mixed>> */
    public static function sort_items(array $items, array $state): array {
        return self::sorted($items, $state['sort'], $state['q'] === '' && self::active_count($state) === 0);
    }

    /** $defer: records without a logo go last (Explore on the unfiltered list). */
    private static function sorted(array $items, string $sort, bool $defer): array {
        usort($items, static function ($a, $b) use ($sort, $defer) {
            $name = strcasecmp((string) $a['name'], (string) $b['name']);
            if ($sort === 'rating') {
                $diff = self::likes((string) $b['id']) - self::likes((string) $a['id']);
                return $diff !== 0 ? $diff : $name;
            }
            if ($sort === 'az') {
                return $name;
            }
            if ($sort === 'lastUpdated') {
                $diff = self::updated_ts($b) - self::updated_ts($a);
                return $diff !== 0 ? $diff : $name;
            }
            if ($defer) {
                $logo = (self::logo($a) !== '' ? 0 : 1) - (self::logo($b) !== '' ? 0 : 1);
                if ($logo !== 0) {
                    return $logo;
                }
            }
            $band = self::explore_band($a) - self::explore_band($b);
            if ($band !== 0) {
                return $band;
            }
            $score = self::explore_score($a) <=> self::explore_score($b);
            return $score !== 0 ? $score : $name;
        });
        return $items;
    }

    /** KPI figures of the filtered list (getCatalogMetrics in the listing script). */
    public static function metrics(array $items): array {
        $countries = array();
        foreach ($items as $item) {
            if (self::country_code($item) !== '') {
                $countries[ self::country_code($item) ] = true;
            }
        }
        // firstSeenAt is the crawler's first sighting (the launch import for most records), so "new" stays hidden (null).
        $eudi    = count(array_filter($items, array(__CLASS__, 'is_eudi')));
        $updated = count(array_filter($items, array(__CLASS__, 'updated_recently')));
        return array('total' => count($items), 'new' => null, 'updated' => $updated, 'countries' => count($countries), 'eudi' => $eudi);
    }

    /** Updated in the last 30 days (updatedAt, else fetchedAt), as updatedLast30Days in the listing script on main. */
    public static function updated_recently(array $item): bool {
        $ts = self::updated_ts($item);
        return $ts > 0 && $ts >= time() - 30 * DAY_IN_SECONDS;
    }

    /** Date of updated_ts() as "7 December 2026", with Dutch month names on the Dutch site. */
    public static function updated_date(array $item): string {
        $ts = self::updated_ts($item);
        if ($ts <= 0) {
            return '';
        }
        $month = (int) gmdate('n', $ts);
        $nl    = strpos((string) determine_locale(), 'nl') === 0;
        $names = $nl
            ? array('januari', 'februari', 'maart', 'april', 'mei', 'juni', 'juli', 'augustus', 'september', 'oktober', 'november', 'december')
            : array('January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December');
        return gmdate('j', $ts) . ' ' . $names[ $month - 1 ] . ' ' . gmdate('Y', $ts);
    }

    /**
     * Filter index for the browser: the option counts of the phone panel and the instant desktop update are computed
     * from it with the same rules as the server. Search and linked ids are applied here (records that fail them are
     * left out), so the browser only filters, sorts and pages. Per record "_" holds the id, whether it has a logo
     * (Explore puts those first on the unfiltered list) and its position in each sort order.
     *
     * @return array{kinds:array<string, string>, q:string, ids:bool, pageSize:int, items:list<array<string, mixed>>}
     */
    public static function client_index(array $items, array $state): array {
        $base            = $state;
        $base['filters'] = array_fill_keys(array_keys(self::GROUPS), array());
        $kept            = array_values(array_filter($items, static function ($item) use ($base) {
            return self::matches($item, $base);
        }));
        $ranks = array();
        foreach (array_keys(self::SORTS) as $sort) {
            foreach (self::sorted($kept, $sort, false) as $pos => $item) {
                $ranks[ (string) $item['id'] ][ $sort ] = $pos;
            }
        }
        $rows = array();
        foreach ($kept as $item) {
            $id     = (string) $item['id'];
            $values = array();
            foreach (array_keys(self::GROUPS) as $group) {
                $values[ $group ] = self::group_values($item, $group);
            }
            $values['_'] = array('id' => $id, 'logo' => self::logo($item) !== '', 'upd' => self::updated_recently($item), 'rank' => $ranks[ $id ]);
            $rows[]      = $values;
        }
        return array(
            'kinds'    => array_map(static function ($def) {
                return $def['kind'];
            }, self::GROUPS),
            'q'        => $state['q'],
            'ids'      => (bool) $state['ids'],
            'pageSize' => self::PAGE_SIZE,
            'items'    => $rows,
        );
    }
}
