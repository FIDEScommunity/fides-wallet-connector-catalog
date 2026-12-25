<?php
/**
 * Plugin Name: FIDES Wallet Connector Catalog
 * Description: Wallet connector overview ([fides_wallet_connector_catalog]) and record pages at /connector/{id}/ served from one detail template page ([fides_connector_detail]), plus submit/update forms backed by the shared submission core. Requires FIDES Community Tools Tiles with the design system.
 * Version: 1.5.0-pilot.3
 * Author: FIDES Community
 * License: Apache-2.0
 * Text Domain: fides-wallet-connector-catalog
 */

if (! defined('ABSPATH')) {
    exit;
}

define('FIDES_WALLET_CONNECTOR_CATALOG_VERSION', '1.5.0-pilot.3');
define('FIDES_WALLET_CONNECTOR_CATALOG_DIR', plugin_dir_path(__FILE__));
define('FIDES_WALLET_CONNECTOR_CATALOG_URL', plugin_dir_url(__FILE__));

/** Default site path of the page hosting [fides_wallet_connector_update_form]. */
define('FIDES_WALLET_CONNECTOR_CATALOG_DEFAULT_UPDATE_FORM_PATH', '/wallet-connectors-update/');

/** Default site path of the Learn article behind the catalog "Learn more" link. */
define('FIDES_WALLET_CONNECTOR_CATALOG_DEFAULT_LEARN_PATH', '/learn/topics/for-businesses/how-do-wallet-connectors-work/');

require_once FIDES_WALLET_CONNECTOR_CATALOG_DIR . 'includes/class-fides-wallet-connector-catalog-ssr.php';
require_once FIDES_WALLET_CONNECTOR_CATALOG_DIR . 'includes/class-fides-wallet-connector-catalog-v1-normalizer.php';
require_once FIDES_WALLET_CONNECTOR_CATALOG_DIR . 'includes/class-fides-wallet-connector-catalog-tier.php';
require_once FIDES_WALLET_CONNECTOR_CATALOG_DIR . 'includes/class-fides-wallet-connector-catalog-submission-adapter.php';
require_once FIDES_WALLET_CONNECTOR_CATALOG_DIR . 'includes/class-fides-wallet-connector-catalog-submission-forms.php';
require_once FIDES_WALLET_CONNECTOR_CATALOG_DIR . 'includes/class-fides-connector-settings.php';
require_once FIDES_WALLET_CONNECTOR_CATALOG_DIR . 'includes/class-fides-connector-design.php';
require_once FIDES_WALLET_CONNECTOR_CATALOG_DIR . 'includes/class-fides-connector-overview.php';
require_once FIDES_WALLET_CONNECTOR_CATALOG_DIR . 'includes/class-fides-connector-detail-page.php';
Fides_Wallet_Connector_Catalog_SSR::bootstrap();
Fides_Connector_Settings::bootstrap();
Fides_Connector_Design::bootstrap();
Fides_Connector_Detail_Page::bootstrap();
Fides_Wallet_Connector_Catalog_Submission_Adapter::bootstrap();
Fides_Wallet_Connector_Catalog_Submission_Forms::bootstrap();

/**
 * Resolve the public connector update form URL (option or default path).
 */
function fides_wallet_connector_catalog_update_form_url(): string {
    $option = trim((string) get_option('fides_wallet_connector_update_form_url', ''));
    if ($option !== '') {
        return esc_url_raw($option);
    }
    return home_url(FIDES_WALLET_CONNECTOR_CATALOG_DEFAULT_UPDATE_FORM_PATH);
}

/**
 * Resolve the Learn article URL for the "Learn more" link.
 *
 * Environment-dependent: the Learn base path differs per site (live and staging use /learn/, the local
 * pilot uses /fides-design-pilot/learn/). Override with the option fides_wallet_connector_learn_url (full URL
 * or site path) or the filter fides_wallet_connector_catalog_learn_url. Without either, home_url() plus the default path.
 */
function fides_wallet_connector_catalog_learn_url(): string {
    $option = trim((string) get_option('fides_wallet_connector_learn_url', ''));
    if ($option !== '') {
        $url = $option[0] === '/' ? home_url($option) : esc_url_raw($option);
    } else {
        $url = home_url(FIDES_WALLET_CONNECTOR_CATALOG_DEFAULT_LEARN_PATH);
    }
    $filtered = apply_filters('fides_wallet_connector_catalog_learn_url', $url);
    return is_string($filtered) ? $filtered : $url;
}

/**
 * Connector overview, record and forms use the same 1440px frame and white content area as the other catalog views.
 * The theme paints the body blue for its header and limits page content to its content width.
 */
function fides_wallet_connector_catalog_is_connector_view(string $content): bool {
    return (has_shortcode($content, 'fides_wallet_connector_catalog') && strpos($content, 'design="pilot"') !== false)
        || has_shortcode($content, 'fides_connector_detail')
        || has_shortcode($content, 'fides_wallet_connector_submit_form')
        || has_shortcode($content, 'fides_wallet_connector_update_form');
}

add_filter('body_class', static function (array $classes): array {
    $post = is_singular() ? get_post() : null;
    if ($post instanceof WP_Post && fides_wallet_connector_catalog_is_connector_view((string) $post->post_content)) {
        $classes[] = 'fides-connector-view';
    }
    return $classes;
});

add_action('wp_head', static function (): void {
    $post = is_singular() ? get_post() : null;
    if (! $post instanceof WP_Post || ! fides_wallet_connector_catalog_is_connector_view((string) $post->post_content)) {
        return;
    }
    echo '<style id="fides-connector-view">'
        . 'body.fides-connector-view main#main{display:flow-root;background:var(--theme-palette-color-5,#fff)}'
        . 'body.fides-connector-view main#main .entry-content>.wp-block-stackable-spacer:first-child{margin-top:0;margin-bottom:0;'
        . 'background:var(--theme-palette-color-1,#0a6ef3);box-shadow:0 0 0 100vmax var(--theme-palette-color-1,#0a6ef3);clip-path:inset(0 -100vmax)}'
        . 'body.fides-connector-view .entry-content>:is(.fides-ds.fides-cx,.fides-connector-submission-root)'
        . '{max-width:none!important;width:auto!important;margin-inline:0!important}'
        // Listing information that stays below the overview.
        . 'body.fides-connector-view .entry-content>.fides-connector-listing-note{box-sizing:border-box;max-width:84rem!important;'
        . 'width:calc(100% - 40px)!important;margin:0 auto!important;padding:24px 0 48px;border-top:1px solid #D9E2EC;color:#51647C;font-size:.875rem;line-height:1.5rem}'
        . '@media (min-width:768px){body.fides-connector-view .entry-content>.fides-connector-listing-note{width:calc(100% - 64px)!important}}'
        . '@media (min-width:1440px){body.fides-connector-view .entry-content>.fides-connector-listing-note{width:calc(100% - 96px)!important}}'
        . 'body.fides-connector-view .fides-connector-listing-note a{color:#0A56C2!important;text-decoration:underline}'
        . "</style>\n";
}, 100);

function fides_wallet_connector_catalog_shortcode($atts, $content = ''): string {
    $atts = shortcode_atts(array(
        'title'      => '',
        'intro'      => '',
        'add_url'    => '',
        'update_url' => '',
    ), $atts, 'fides_wallet_connector_catalog');
    if (! Fides_Connector_Design::available()) {
        return current_user_can('manage_options')
            ? '<p class="fides-wallet-connector-catalog__notice">' . esc_html__('The wallet connector overview needs FIDES Community Tools Tiles with the design system.', 'fides-wallet-connector-catalog') . '</p>'
            : '';
    }
    Fides_Connector_Design::enqueue();
    if (has_action('fides_assistant_enqueue_headless') !== false) {
        do_action('fides_assistant_enqueue_headless');
    }
    // Enclosed content ([fides_wallet_connector_catalog]…[/fides_wallet_connector_catalog]) replaces the built-in intro.
    $atts['content'] = is_string($content) ? $content : '';
    return Fides_Connector_Overview::render($atts);
}
add_shortcode('fides_wallet_connector_catalog', 'fides_wallet_connector_catalog_shortcode');

function fides_wallet_connector_catalog_query_vars(array $vars): array {
    $vars[] = 'connector';
    $vars[] = 'fides_connector_share';
    return $vars;
}
add_filter('query_vars', 'fides_wallet_connector_catalog_query_vars');

/** /connector/{id}/ is served by the detail template page, with the record id in the connector query var. */
function fides_wallet_connector_catalog_rewrites(): void {
    add_rewrite_rule('^connector/([^/]+)/?$', 'index.php?fides_connector_share=1&connector=$matches[1]', 'top');
}
add_action('init', 'fides_wallet_connector_catalog_rewrites', 6);

/** Maps the record route to the template page by stored ID; without a configured template page the route is a 404. */
function fides_wallet_connector_catalog_map_share_request(array $query_vars): array {
    if (empty($query_vars['fides_connector_share']) || empty($query_vars['connector'])) {
        return $query_vars;
    }
    unset($query_vars['fides_connector_share'], $query_vars['pagename'], $query_vars['name']);
    $detail_page = Fides_Connector_Design::detail_page_id();
    if ($detail_page > 0) {
        $query_vars['page_id'] = $detail_page;
    } else {
        $query_vars['error'] = '404';
    }
    return $query_vars;
}
add_filter('request', 'fides_wallet_connector_catalog_map_share_request');
