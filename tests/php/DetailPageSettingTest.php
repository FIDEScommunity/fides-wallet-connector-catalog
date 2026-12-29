<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;

/**
 * Detail page URL setting: resolution on save, validation, the stored ID read per request, the admin notice text and
 * the /connector/{id}/ request mapping. WordPress functions are stubbed; each test counts the lookups it causes.
 */
#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
final class DetailPageSettingTest extends TestCase {
    public static string $home = 'https://site.example';
    /** @var array<string, mixed> */
    public static array $options = array();
    /** @var array<string, int> url => post id */
    public static array $urls = array();
    /** @var array<int, object> */
    public static array $posts = array();
    /** @var list<string> */
    public static array $errors = array();
    /** @var array<string, int> */
    public static array $calls = array();
    /** @var mixed */
    public static $filter = null;

    private function load(): void {
        if (! class_exists('WP_Post')) {
            eval('class WP_Post { public $ID = 0; public $post_type = "page"; public $post_status = "publish"; public $post_content = ""; public $post_title = ""; }');
        }
        $stubs = array(
            'get_option'         => 'function get_option($k, $d = false) { DetailPageSettingTest::$calls["get_option"] = (DetailPageSettingTest::$calls["get_option"] ?? 0) + 1; return array_key_exists($k, DetailPageSettingTest::$options) ? DetailPageSettingTest::$options[$k] : $d; }',
            'update_option'      => 'function update_option($k, $v, $a = null) { DetailPageSettingTest::$options[$k] = $v; return true; }',
            'home_url'           => 'function home_url($p = "") { return DetailPageSettingTest::$home . $p; }',
            'wp_parse_url'       => 'function wp_parse_url($u, $c = -1) { return parse_url($u, $c); }',
            'url_to_postid'      => 'function url_to_postid($u) { DetailPageSettingTest::$calls["url_to_postid"] = (DetailPageSettingTest::$calls["url_to_postid"] ?? 0) + 1; return DetailPageSettingTest::$urls[$u] ?? 0; }',
            'get_post'           => 'function get_post($id) { DetailPageSettingTest::$calls["get_post"] = (DetailPageSettingTest::$calls["get_post"] ?? 0) + 1; return DetailPageSettingTest::$posts[(int) $id] ?? null; }',
            'has_shortcode'      => 'function has_shortcode($c, $t) { return strpos((string) $c, "[" . $t) !== false; }',
            'add_settings_error' => 'function add_settings_error($s, $c, $m, $t = "error") { DetailPageSettingTest::$errors[] = $m; }',
            'apply_filters'      => 'function apply_filters($tag, $v) { return $tag === "fides_connector_detail_page_id" && DetailPageSettingTest::$filter !== null ? DetailPageSettingTest::$filter : $v; }',
            'add_action'         => 'function add_action(...$a) {}',
            'add_filter'         => 'function add_filter(...$a) {}',
        );
        foreach ($stubs as $name => $code) {
            if (! function_exists($name)) {
                eval($code);
            }
        }
        require_once dirname(__DIR__, 2) . '/wordpress-plugin/fides-wallet-connector-catalog/includes/class-fides-connector-settings.php';
    }

    private function page(int $id, string $content, string $status = 'publish', string $type = 'page'): void {
        $p               = new WP_Post();
        $p->ID           = $id;
        $p->post_content = $content;
        $p->post_status  = $status;
        $p->post_type    = $type;
        $p->post_title   = 'Page ' . $id;
        self::$posts[$id] = $p;
    }

    public function test_valid_url_is_resolved_once_and_the_id_is_stored(): void {
        $this->load();
        $this->page(42, '<!-- wp:shortcode -->[fides_connector_detail id="x"]<!-- /wp:shortcode -->');
        self::$urls['https://site.example/connector/'] = 42;
        $saved = Fides_Connector_Settings::sanitize_detail_url(' https://site.example/connector/ ');
        $this->assertSame('https://site.example/connector/', $saved);
        $this->assertArrayNotHasKey(Fides_Connector_Settings::DETAIL_ID, self::$options, 'sanitizing has no side effects');
        $this->assertSame($saved, Fides_Connector_Settings::store_detail_page_id($saved));
        $this->assertSame(42, self::$options[Fides_Connector_Settings::DETAIL_ID]);
        $this->assertSame(array(), self::$errors);
        $this->assertSame(1, self::$calls['url_to_postid']);
    }

    public function test_site_path_is_accepted_and_made_absolute(): void {
        $this->load();
        self::$home = 'https://staging.example/design-review';
        $this->page(7, '[fides_connector_detail]');
        self::$urls['https://staging.example/design-review/connector/'] = 7;
        $saved = Fides_Connector_Settings::sanitize_detail_url('/connector/');
        $this->assertSame('https://staging.example/design-review/connector/', $saved);
        Fides_Connector_Settings::store_detail_page_id($saved);
        $this->assertSame(7, self::$options[Fides_Connector_Settings::DETAIL_ID]);
    }

    public function test_other_site_is_rejected(): void {
        $this->load();
        Fides_Connector_Settings::store_detail_page_id('https://other.example/connector/');
        $this->assertSame(0, self::$options[Fides_Connector_Settings::DETAIL_ID]);
        $this->assertStringContainsString('use a URL on this site', self::$errors[0]);
        $this->assertArrayNotHasKey('url_to_postid', self::$calls);
    }

    public function test_unknown_url_draft_post_or_page_without_shortcode_is_rejected(): void {
        $this->load();
        $this->page(1, '[fides_connector_detail]', 'draft');
        $this->page(2, 'Hello');
        $this->page(3, '[fides_connector_detail]', 'publish', 'post');
        self::$urls += array('https://site.example/draft/' => 1, 'https://site.example/plain/' => 2, 'https://site.example/post/' => 3);
        $cases = array(
            'https://site.example/missing/' => 'no page was found',
            'https://site.example/draft/'   => 'is not published',
            'https://site.example/plain/'   => 'does not contain the [fides_connector_detail] shortcode',
            'https://site.example/post/'    => 'no page was found',
        );
        foreach ($cases as $url => $message) {
            self::$errors = array();
            self::$options[Fides_Connector_Settings::DETAIL_ID] = 99;
            $this->assertSame($url, Fides_Connector_Settings::store_detail_page_id($url), $url);
            $this->assertSame(0, self::$options[Fides_Connector_Settings::DETAIL_ID], $url);
            $this->assertStringContainsString($message, self::$errors[0] ?? '', $url);
        }
    }

    public function test_empty_url_clears_the_id_without_error(): void {
        $this->load();
        self::$options[Fides_Connector_Settings::DETAIL_ID] = 42;
        $this->assertSame('', Fides_Connector_Settings::sanitize_detail_url(''));
        Fides_Connector_Settings::store_detail_page_id('');
        $this->assertSame(0, self::$options[Fides_Connector_Settings::DETAIL_ID]);
        $this->assertSame(array(), self::$errors);
    }

    public function test_request_lookup_is_one_option_and_one_post_by_id(): void {
        $this->load();
        $this->page(42, '[fides_connector_detail]');
        self::$options[Fides_Connector_Settings::DETAIL_ID] = 42;
        self::$calls = array();
        $this->assertSame(42, Fides_Connector_Settings::detail_page_id());
        $this->assertSame(array('get_option' => 1, 'get_post' => 1), self::$calls);
    }

    public function test_page_that_stopped_qualifying_gives_zero(): void {
        $this->load();
        self::$options[Fides_Connector_Settings::DETAIL_ID] = 42;
        $this->assertSame(0, Fides_Connector_Settings::detail_page_id());
        $this->page(42, '[fides_connector_detail]', 'trash');
        $this->assertSame(0, Fides_Connector_Settings::detail_page_id());
        $this->page(42, 'shortcode removed');
        $this->assertSame(0, Fides_Connector_Settings::detail_page_id());
    }

    public function test_notice_text_for_missing_invalid_and_valid_setting(): void {
        $this->load();
        $this->assertStringContainsString('The detail page URL is not set', Fides_Connector_Settings::problem());
        self::$options[Fides_Connector_Settings::DETAIL_URL] = 'https://site.example/plain/';
        $this->page(2, 'Hello');
        self::$urls['https://site.example/plain/'] = 2;
        $this->assertStringContainsString('does not contain the [fides_connector_detail] shortcode', Fides_Connector_Settings::problem());
        $this->page(2, '[fides_connector_detail]');
        self::$options[Fides_Connector_Settings::DETAIL_ID] = 2;
        $this->assertSame('', Fides_Connector_Settings::problem());
    }

    public function test_filter_overrides_and_silences_the_notice(): void {
        $this->load();
        self::$filter = 0;
        $this->assertSame('', Fides_Connector_Settings::problem());
    }

    public function test_record_route_maps_to_the_template_page_or_404(): void {
        $this->load();
        $source = (string) file_get_contents(dirname(__DIR__, 2) . '/wordpress-plugin/fides-wallet-connector-catalog/fides-wallet-connector-catalog.php');
        if (! preg_match('/^function fides_wallet_connector_catalog_map_share_request\(.*?^\}/ms', $source, $m)) {
            self::fail('map_share_request not found');
        }
        eval('final class Fides_Connector_Design { public static int $id = 0; public static function detail_page_id(): int { return self::$id; } }');
        eval($m[0]);
        $route = array('fides_connector_share' => '1', 'connector' => 'acme', 'pagename' => 'connector/acme');
        $this->assertSame(array('connector' => 'acme', 'error' => '404'), fides_wallet_connector_catalog_map_share_request($route));
        Fides_Connector_Design::$id = 42;
        $this->assertSame(array('connector' => 'acme', 'page_id' => 42), fides_wallet_connector_catalog_map_share_request($route));
        $other = array('pagename' => 'learn');
        $this->assertSame($other, fides_wallet_connector_catalog_map_share_request($other));
    }
}
