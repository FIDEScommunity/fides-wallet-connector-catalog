<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;

/**
 * Fides_Connector_Page_Index against a small in-memory WordPress: posts, options, actions and a $wpdb that answers the
 * discovery query. The helpers fire the same hooks as wp_insert_post, wp_trash_post, wp_untrash_post and wp_delete_post.
 */
#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
final class PageIndexTest extends TestCase {
    /** @var array<int, WP_Post> */
    public static array $posts = array();
    /** @var array<string, mixed> */
    public static array $options = array();
    /** @var array<string, list<array{0:callable, 1:int}>> */
    public static array $actions = array();
    /** @var mixed */
    public static $filter = null;
    public static int $get_post_calls = 0;
    public static int $next_id = 100;

    private function load(): void {
        if (! defined('ABSPATH')) {
            define('ABSPATH', '/tmp/');
        }
        eval('class WP_Post { public $ID = 0; public $post_type = "page"; public $post_status = "publish"; public $post_content = ""; }');
        eval('function get_post($id = null) { PageIndexTest::$get_post_calls++; return PageIndexTest::$posts[(int) $id] ?? null; }');
        eval('function get_option($k, $d = false) { return PageIndexTest::$options[$k] ?? $d; }');
        eval('function update_option($k, $v, $a = null) { PageIndexTest::$options[$k] = $v; return true; }');
        eval('function has_shortcode($c, $t) { return strpos((string) $c, "[" . $t . "]") !== false || strpos((string) $c, "[" . $t . " ") !== false; }');
        eval('function add_action($h, $cb, $p = 10, $n = 1) { PageIndexTest::$actions[$h][] = array($cb, $n); }');
        eval('function apply_filters($tag, $v) { return $tag === "fides_connector_detail_page_id" ? PageIndexTest::$filter : $v; }');
        eval('function get_permalink($id) { return "https://site.example/page-" . (int) $id . "/"; }');
        $GLOBALS['wpdb'] = new class() {
            public string $posts = 'wp_posts';
            public int $queries = 0;
            public function esc_like(string $s): string { return addcslashes($s, '_%\\'); }
            public function prepare(string $sql, string $like): string { return $sql . '|' . $like; }
            /** @return list<string> */
            public function get_col(string $query): array {
                $this->queries++;
                $needle = stripcslashes(trim(substr($query, strrpos($query, '|') + 1), '%'));
                $ids    = array();
                foreach (PageIndexTest::$posts as $post) {
                    if ($post->post_type === 'page' && $post->post_status === 'publish' && strpos($post->post_content, $needle) !== false) {
                        $ids[] = (string) $post->ID;
                    }
                }
                sort($ids, SORT_NUMERIC);
                return array_slice($ids, 0, 20);
            }
        };
        $dir = dirname(__DIR__, 2) . '/wordpress-plugin/fides-wallet-connector-catalog/includes/';
        require $dir . 'class-fides-connector-page-index.php';
        require $dir . 'class-fides-connector-design.php';
        Fides_Connector_Page_Index::bootstrap();
    }

    private static function fire(string $hook, ...$args): void {
        foreach (self::$actions[$hook] ?? array() as [$cb, $n]) {
            $cb(...array_slice($args, 0, $n));
        }
    }

    /** New request: static caches are gone, the option stays. */
    private static function request(): void {
        Fides_Connector_Design::flush_cache();
        Fides_Connector_Page_Index::$discoveries = 0;
        self::$get_post_calls = 0;
    }

    private static function insert(string $content, string $status = 'publish', string $type = 'page'): int {
        $post               = new WP_Post();
        $post->ID           = self::$next_id++;
        $post->post_type    = $type;
        $post->post_status  = $status;
        $post->post_content = $content;
        self::$posts[$post->ID] = $post;
        self::fire('transition_post_status', $status, 'new', $post);
        self::fire('save_post_' . $type, $post->ID, $post, false);
        return $post->ID;
    }

    private static function update(int $id, ?string $content = null, ?string $status = null): void {
        $post = self::$posts[$id];
        $old  = $post->post_status;
        if ($content !== null) {
            $post->post_content = $content;
        }
        if ($status !== null) {
            $post->post_status = $status;
        }
        self::fire('transition_post_status', $post->post_status, $old, $post);
        self::fire('save_post_' . $post->post_type, $id, $post, true);
    }

    private static function trash(int $id): void {
        self::update($id, null, 'trash');
        self::fire('trashed_post', $id);
    }

    private static function untrash(int $id): void {
        self::update($id, null, 'publish');
        self::fire('untrashed_post', $id);
    }

    private static function delete(int $id): void {
        $post = self::$posts[$id];
        unset(self::$posts[$id]);
        self::fire('deleted_post', $id, $post);
    }

    public function test_no_page_is_cached_as_none(): void {
        $this->load();
        self::insert('Plain page');
        $this->assertSame(0, Fides_Connector_Design::detail_page_id());
        $this->assertSame(1, Fides_Connector_Page_Index::$discoveries);
        $this->assertSame(0, self::$options[Fides_Connector_Page_Index::OPTION]['detail']);
        self::request();
        $this->assertSame(0, Fides_Connector_Design::detail_page_id());
        $this->assertSame(0, Fides_Connector_Page_Index::$discoveries, 'the none sentinel answers without a query');
        $this->assertSame(0, self::$get_post_calls);
    }

    public function test_cached_page_is_validated_by_id_without_discovery(): void {
        $this->load();
        $id = self::insert('[fides_connector_detail]');
        $this->assertSame($id, Fides_Connector_Design::detail_page_id());
        self::request();
        $this->assertSame($id, Fides_Connector_Design::detail_page_id());
        $this->assertSame(0, Fides_Connector_Page_Index::$discoveries);
        $this->assertSame(1, self::$get_post_calls);
    }

    public function test_create_and_publish_after_none(): void {
        $this->load();
        $this->assertSame(0, Fides_Connector_Design::detail_page_id());
        $draft = self::insert('[fides_connector_detail]', 'draft');
        self::request();
        $this->assertSame(0, Fides_Connector_Design::detail_page_id(), 'a draft does not host the record page');
        self::update($draft, null, 'publish');
        self::request();
        $this->assertSame($draft, Fides_Connector_Design::detail_page_id());
    }

    public function test_edit_that_removes_the_shortcode(): void {
        $this->load();
        $id = self::insert('[fides_connector_detail]');
        $this->assertSame($id, Fides_Connector_Design::detail_page_id());
        self::update($id, 'No shortcode any more');
        self::request();
        $this->assertSame(0, Fides_Connector_Design::detail_page_id());
    }

    public function test_back_to_draft(): void {
        $this->load();
        $id = self::insert('[fides_connector_detail]');
        $this->assertSame($id, Fides_Connector_Design::detail_page_id());
        self::update($id, null, 'draft');
        self::request();
        $this->assertSame(0, Fides_Connector_Design::detail_page_id());
    }

    public function test_trash_untrash_and_delete(): void {
        $this->load();
        $id = self::insert('[fides_connector_detail]');
        $this->assertSame($id, Fides_Connector_Design::detail_page_id());
        self::trash($id);
        self::request();
        $this->assertSame(0, Fides_Connector_Design::detail_page_id());
        self::untrash($id);
        self::request();
        $this->assertSame($id, Fides_Connector_Design::detail_page_id());
        self::delete($id);
        self::request();
        $this->assertSame(0, Fides_Connector_Design::detail_page_id());
    }

    public function test_change_outside_the_hooks_is_caught_on_read(): void {
        $this->load();
        $id = self::insert('[fides_connector_detail]');
        $this->assertSame($id, Fides_Connector_Design::detail_page_id());
        self::$posts[$id]->post_status = 'private';
        self::request();
        $this->assertSame(0, Fides_Connector_Design::detail_page_id());
        $this->assertSame(1, Fides_Connector_Page_Index::$discoveries);
    }

    public function test_lowest_id_wins_and_unrelated_saves_keep_the_cache(): void {
        $this->load();
        $first  = self::insert('[fides_connector_detail]');
        self::insert('[fides_connector_detail]');
        $this->assertSame($first, Fides_Connector_Design::detail_page_id());
        self::insert('Learn article');
        self::insert('[fides_connector_detail]', 'publish', 'post');
        self::request();
        $this->assertSame($first, Fides_Connector_Design::detail_page_id());
        $this->assertSame(0, Fides_Connector_Page_Index::$discoveries);
    }

    public function test_filter_zero_switches_the_route_off_and_override_wins(): void {
        $this->load();
        self::insert('[fides_connector_detail]');
        self::$filter = 0;
        $this->assertSame(0, Fides_Connector_Design::detail_page_id());
        $this->assertSame(0, Fides_Connector_Page_Index::$discoveries, 'a filtered answer skips the index');
        self::request();
        self::$filter = 9361;
        $this->assertSame(9361, Fides_Connector_Design::detail_page_id());
        self::request();
        self::$filter = null;
        $this->assertSame(100, Fides_Connector_Design::detail_page_id());
    }

    public function test_overview_needs_the_pilot_design(): void {
        $this->load();
        self::insert('[fides_wallet_connector_catalog]');
        $this->assertSame('', Fides_Connector_Design::overview_url());
        $pilot = self::insert('[fides_wallet_connector_catalog design="pilot"]');
        self::request();
        $this->assertSame('https://site.example/page-' . $pilot . '/', Fides_Connector_Design::overview_url());
        self::request();
        Fides_Connector_Design::overview_url();
        $this->assertSame(0, Fides_Connector_Page_Index::$discoveries);
    }
}
