<?php
/**
 * Settings → FIDES Wallet Connector Catalog: the URL of the detail template page and of the overview page.
 *
 * Detail template page: one published page that contains [fides_connector_detail]. Every record is served from it at
 * /connector/{id}/ (the rewrite maps that path to this page with the record id as query var; the canonical URL is the
 * record URL, never the template URL). The admin types the URL; on save it is resolved once with url_to_postid() and
 * validated (same site, published page, contains the shortcode). The resolved ID is stored next to the URL, so a
 * request reads one autoloaded option and checks the page by ID; nothing searches post_content.
 *
 * Nothing is written without an admin saving this form; an empty or invalid setting shows an admin notice.
 *
 * @package fides-wallet-connector-catalog
 */

if (! defined('ABSPATH')) {
    exit;
}

final class Fides_Connector_Settings {
    public const GROUP            = 'fides_wallet_connector_catalog_settings';
    public const DETAIL_URL       = 'fides_wallet_connector_detail_page_url';
    public const DETAIL_ID        = 'fides_wallet_connector_detail_page_id';
    public const OVERVIEW_URL     = 'fides_wallet_connector_overview_url';
    public const PAGE_SLUG        = 'fides-wallet-connector-catalog';

    public static function bootstrap(): void {
        // On init (not admin_init), so `wp option update` and the REST settings route run the same validation.
        add_action('init', array(__CLASS__, 'register'));
        add_action('admin_menu', array(__CLASS__, 'menu'));
        add_action('admin_notices', array(__CLASS__, 'notice'));
        add_filter('pre_update_option_' . self::DETAIL_URL, array(__CLASS__, 'store_detail_page_id'), 10, 1);
        add_action('update_option_' . self::DETAIL_URL, array(__CLASS__, 'flush_rewrites'));
        add_action('add_option_' . self::DETAIL_URL, array(__CLASS__, 'flush_rewrites'));
    }

    public static function register(): void {
        register_setting(self::GROUP, 'fides_wallet_connector_update_form_url', array(
            'type'              => 'string',
            'default'           => '',
            'sanitize_callback' => 'esc_url_raw',
        ));
        register_setting(self::GROUP, self::DETAIL_URL, array(
            'type'              => 'string',
            'default'           => '',
            'sanitize_callback' => array(__CLASS__, 'sanitize_detail_url'),
        ));
        register_setting(self::GROUP, self::OVERVIEW_URL, array(
            'type'              => 'string',
            'default'           => '',
            'sanitize_callback' => array(__CLASS__, 'sanitize_overview_url'),
        ));
    }

    /** Normalises the typed URL (site paths become absolute). WordPress may call this more than once per save. */
    public static function sanitize_detail_url($value): string {
        $url = trim((string) $value);
        return $url === '' ? '' : esc_url_raw(self::absolute($url));
    }

    /**
     * Runs once per save of the URL (also when it is unchanged): resolves it to the template page and stores the ID,
     * 0 when invalid. The URL itself is kept as typed, so the admin sees what to correct; the error says why.
     */
    public static function store_detail_page_id($value) {
        $result = self::resolve_detail_url(trim((string) $value));
        update_option(self::DETAIL_ID, $result['id'], true);
        if ($result['error'] !== '') {
            self::error(self::DETAIL_URL, $result['error']);
        }
        return $value;
    }

    public static function sanitize_overview_url($value): string {
        $url = trim((string) $value);
        if ($url === '') {
            return '';
        }
        $abs = self::absolute($url);
        if (! self::same_site($abs)) {
            self::error(self::OVERVIEW_URL, 'Overview page URL: use a URL on this site.');
            return '';
        }
        return esc_url_raw($abs);
    }

    /**
     * @return array{id:int, error:string}
     */
    public static function resolve_detail_url(string $url): array {
        if ($url === '') {
            return array('id' => 0, 'error' => '');
        }
        $abs = self::absolute($url);
        if (! self::same_site($abs)) {
            return array('id' => 0, 'error' => 'Detail page URL: use a URL on this site (' . home_url('/') . ').');
        }
        $id   = (int) url_to_postid($abs);
        $post = $id > 0 ? get_post($id) : null;
        if (! $post instanceof WP_Post || $post->post_type !== 'page') {
            return array('id' => 0, 'error' => 'Detail page URL: no page was found at ' . $abs . '.');
        }
        if ($post->post_status !== 'publish') {
            return array('id' => 0, 'error' => 'Detail page URL: the page "' . $post->post_title . '" is not published.');
        }
        if (! has_shortcode((string) $post->post_content, 'fides_connector_detail')) {
            return array('id' => 0, 'error' => 'Detail page URL: the page "' . $post->post_title . '" does not contain the [fides_connector_detail] shortcode.');
        }
        return array('id' => (int) $post->ID, 'error' => '');
    }

    /** Stored template page ID, or 0 when the setting is empty, invalid or the page no longer qualifies (O(1), by ID). */
    public static function detail_page_id(): int {
        $id = (int) get_option(self::DETAIL_ID, 0);
        if ($id <= 0) {
            return 0;
        }
        $post = get_post($id);
        return $post instanceof WP_Post && $post->post_type === 'page' && $post->post_status === 'publish'
            && has_shortcode((string) $post->post_content, 'fides_connector_detail') ? $id : 0;
    }

    /** Why the record route is off, for the admin notice; '' when it works. */
    public static function problem(): string {
        $url = trim((string) get_option(self::DETAIL_URL, ''));
        if (apply_filters('fides_connector_detail_page_id', null) !== null) {
            return '';
        }
        if ($url === '') {
            return 'The detail page URL is not set, so wallet connector pages (/connector/{id}/) answer 404 and old ?connector= links are not redirected.';
        }
        if (self::detail_page_id() === 0) {
            $check = self::resolve_detail_url($url);
            return $check['error'] !== '' ? $check['error'] : 'The detail page URL no longer points to a published page with [fides_connector_detail]. Save the settings again.';
        }
        return '';
    }

    public static function notice(): void {
        if (! current_user_can('manage_options')) {
            return;
        }
        $problem = self::problem();
        if ($problem === '') {
            return;
        }
        $link = admin_url('options-general.php?page=' . self::PAGE_SLUG);
        echo '<div class="notice notice-warning"><p><strong>FIDES Wallet Connector Catalog:</strong> ' . esc_html($problem)
            . ' Create (or pick) one published page that contains <code>[fides_connector_detail]</code> and enter its URL under '
            . '<a href="' . esc_url($link) . '">Settings → FIDES Wallet Connector Catalog</a> → Detail page URL.</p></div>';
    }

    public static function flush_rewrites(): void {
        flush_rewrite_rules(false);
    }

    public static function menu(): void {
        add_options_page('FIDES Wallet Connector Catalog', 'FIDES Wallet Connector Catalog', 'manage_options', self::PAGE_SLUG, array(__CLASS__, 'render'));
    }

    public static function render(): void {
        $id       = self::detail_page_id();
        $example  = home_url('/connector/');
        ?>
    <div class="wrap">
        <h1>FIDES Wallet Connector Catalog</h1>
        <form method="post" action="options.php">
            <?php settings_fields(self::GROUP); ?>
            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row"><label for="<?php echo esc_attr(self::DETAIL_URL); ?>">Detail page URL</label></th>
                    <td>
                        <input type="url" id="<?php echo esc_attr(self::DETAIL_URL); ?>" name="<?php echo esc_attr(self::DETAIL_URL); ?>"
                               value="<?php echo esc_attr((string) get_option(self::DETAIL_URL, '')); ?>" class="regular-text"
                               placeholder="<?php echo esc_attr($example); ?>" aria-describedby="fides-cx-detail-url-help">
                        <p class="description" id="fides-cx-detail-url-help">
                            URL of the one published page that contains <code>[fides_connector_detail]</code>. It is the template for every wallet connector:
                            a record is shown at <code><?php echo esc_html(home_url('/connector/{id}/')); ?></code> (also below a language prefix such as <code>/nl/</code>),
                            and that record URL is the canonical address. Do not create a page per connector.
                            <?php if ($id > 0) : ?>
                                <br>Current template page: <a href="<?php echo esc_url((string) get_edit_post_link($id)); ?>"><?php echo esc_html(get_the_title($id)); ?></a> (ID <?php echo (int) $id; ?>).
                            <?php endif; ?>
                        </p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="<?php echo esc_attr(self::OVERVIEW_URL); ?>">Overview page URL</label></th>
                    <td>
                        <input type="url" id="<?php echo esc_attr(self::OVERVIEW_URL); ?>" name="<?php echo esc_attr(self::OVERVIEW_URL); ?>"
                               value="<?php echo esc_attr((string) get_option(self::OVERVIEW_URL, '')); ?>" class="regular-text"
                               placeholder="<?php echo esc_attr(home_url(Fides_Wallet_Connector_Catalog_SSR::LISTING_PATH)); ?>">
                        <p class="description">Optional. Page with <code>[fides_wallet_connector_catalog]</code>, used for Back and the breadcrumb on record pages. Empty: the <code>listing_url</code> attribute of the detail shortcode, otherwise <code><?php echo esc_html(Fides_Wallet_Connector_Catalog_SSR::LISTING_PATH); ?></code>.</p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="fides_wallet_connector_update_form_url">Connector update form page URL</label></th>
                    <td>
                        <input type="url" id="fides_wallet_connector_update_form_url" name="fides_wallet_connector_update_form_url"
                               value="<?php echo esc_attr((string) get_option('fides_wallet_connector_update_form_url', '')); ?>" class="regular-text"
                               placeholder="<?php echo esc_attr(home_url(FIDES_WALLET_CONNECTOR_CATALOG_DEFAULT_UPDATE_FORM_PATH)); ?>">
                        <p class="description">Page with <code>[fides_wallet_connector_update_form]</code>, used for "Suggest an update" on record pages.</p>
                    </td>
                </tr>
            </table>
            <?php submit_button(); ?>
        </form>
        <hr>
        <h2>Shortcodes</h2>
        <table class="widefat" style="max-width: 800px;">
            <thead><tr><th>Shortcode</th><th>Attributes</th><th>Description</th></tr></thead>
            <tbody>
                <tr><td><code>[fides_wallet_connector_catalog]</code></td><td><code>title</code>, <code>intro</code> (short phone intro), <code>add_url</code>, <code>update_url</code> (default: the submit page and the update form setting)</td><td>Connector overview. Text between <code>[fides_wallet_connector_catalog]</code> and <code>[/fides_wallet_connector_catalog]</code> in the page editor replaces the built-in desktop intro.</td></tr>
                <tr><td><code>[fides_connector_detail]</code></td><td><code>id</code> (record shown on the template page itself), <code>listing_url</code></td><td>Detail template page (one page for all records)</td></tr>
                <tr><td><code>[fides_wallet_connector_submit_form]</code></td><td>none</td><td>Form to add a new connector (signed-in users)</td></tr>
                <tr><td><code>[fides_wallet_connector_update_form]</code></td><td><code>connector</code> (optional connector id; also read from <code>?connector=</code>)</td><td>Form to suggest an update to an existing connector (signed-in users)</td></tr>
            </tbody>
        </table>
        <p>Developers: the filter <code>fides_connector_detail_page_id</code> overrides the template page ID (return 0 to switch the record pages off).</p>
        <p>Submissions are reviewed under Tools &rarr; Catalog Submissions (FIDES Community Tools Tiles).</p>
    </div>
        <?php
    }

    /** Settings error on the admin screen; a warning on WP-CLI. */
    private static function error(string $setting, string $message): void {
        if (defined('WP_CLI') && WP_CLI && class_exists('WP_CLI')) {
            WP_CLI::warning($message);
        } elseif (function_exists('add_settings_error')) {
            add_settings_error($setting, $setting, $message, 'error');
        }
    }

    private static function absolute(string $url): string {
        return ($url !== '' && $url[0] === '/' && strpos($url, '//') !== 0) ? home_url($url) : $url;
    }

    private static function same_site(string $url): bool {
        $host = wp_parse_url($url, PHP_URL_HOST);
        $home = wp_parse_url(home_url('/'), PHP_URL_HOST);
        return is_string($host) && is_string($home) && strtolower($host) === strtolower($home);
    }
}
