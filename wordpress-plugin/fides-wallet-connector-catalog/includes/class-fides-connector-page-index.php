<?php
/**
 * Remembers which page hosts the record page ([fides_connector_detail]) and which hosts the pilot overview
 * ([fides_wallet_connector_catalog design="pilot"]), so a request never searches post_content.
 *
 * Storage: one autoloaded option, kind => page ID, where 0 means "searched, none found". A kind that is missing from the
 * option is unknown and is discovered once (one LIKE query on published pages, at most 20 candidates). On read the stored
 * page is checked with get_post() (by ID): published page that still holds the shortcode; otherwise it is discovered again.
 * Page saves, status changes, trash, untrash and delete drop the kinds the page mentions or currently holds.
 */

if (! defined('ABSPATH')) {
    exit;
}

final class Fides_Connector_Page_Index {
    public const OPTION = 'fides_connector_page_index';
    private const NEEDLES = array(
        'detail'   => '[fides_connector_detail',
        'overview' => '[fides_wallet_connector_catalog',
    );

    /** @var array<string, int>|null */
    private static ?array $index = null;
    /** Number of discovery queries in this request (diagnostics and tests). */
    public static int $discoveries = 0;

    public static function bootstrap(): void {
        add_action('save_post_page', array(__CLASS__, 'on_post'), 10, 2);
        add_action('transition_post_status', array(__CLASS__, 'on_transition'), 10, 3);
        add_action('trashed_post', array(__CLASS__, 'on_post_id'));
        add_action('untrashed_post', array(__CLASS__, 'on_post_id'));
        add_action('deleted_post', array(__CLASS__, 'on_post_id'), 10, 2);
    }

    /** Page ID for $kind ('detail' or 'overview'); 0 when the site has none. */
    public static function get(string $kind): int {
        if (! isset(self::NEEDLES[$kind])) {
            return 0;
        }
        $index = self::index();
        if (array_key_exists($kind, $index)) {
            $id = (int) $index[$kind];
            if ($id === 0 || self::matches(get_post($id), $kind)) {
                return $id;
            }
        }
        $id = self::discover($kind);
        $index[$kind] = $id;
        self::$index  = $index;
        update_option(self::OPTION, $index, true);
        return $id;
    }

    public static function content_matches(string $content, string $kind): bool {
        if ($kind === 'detail') {
            return has_shortcode($content, 'fides_connector_detail');
        }
        return has_shortcode($content, 'fides_wallet_connector_catalog') && strpos($content, 'design="pilot"') !== false;
    }

    /** @param mixed $post */
    public static function matches($post, string $kind): bool {
        return $post instanceof WP_Post && $post->post_type === 'page' && $post->post_status === 'publish'
            && self::content_matches((string) $post->post_content, $kind);
    }

    /** @param mixed $post */
    public static function on_post($post_id, $post = null): void {
        self::invalidate($post instanceof WP_Post ? $post : get_post((int) $post_id));
    }

    public static function on_post_id($post_id, $post = null): void {
        self::invalidate($post instanceof WP_Post ? $post : get_post((int) $post_id));
    }

    /** @param mixed $post */
    public static function on_transition($new_status, $old_status, $post): void {
        if ($new_status !== $old_status) {
            self::invalidate($post);
        }
    }

    public static function reset(): void {
        self::$index = null;
    }

    /** @param mixed $post */
    private static function invalidate($post): void {
        if (! $post instanceof WP_Post || $post->post_type !== 'page') {
            return;
        }
        $index   = self::index();
        $changed = false;
        foreach (self::NEEDLES as $kind => $needle) {
            $mentions = strpos((string) $post->post_content, $needle) !== false;
            $holds    = isset($index[$kind]) && (int) $index[$kind] === (int) $post->ID;
            if (array_key_exists($kind, $index) && ($mentions || $holds)) {
                unset($index[$kind]);
                $changed = true;
            }
        }
        if ($changed) {
            self::$index = $index;
            update_option(self::OPTION, $index, true);
        }
    }

    /** @return array<string, int> */
    private static function index(): array {
        if (self::$index === null) {
            $stored      = get_option(self::OPTION, array());
            self::$index = is_array($stored) ? array_map('intval', $stored) : array();
        }
        return self::$index;
    }

    private static function discover(string $kind): int {
        global $wpdb;
        self::$discoveries++;
        $ids = $wpdb->get_col($wpdb->prepare(
            "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'page' AND post_status = 'publish' AND post_content LIKE %s ORDER BY ID ASC LIMIT 20",
            '%' . $wpdb->esc_like(self::NEEDLES[$kind]) . '%'
        ));
        foreach ((array) $ids as $id) {
            if (self::matches(get_post((int) $id), $kind)) {
                return (int) $id;
            }
        }
        return 0;
    }
}
