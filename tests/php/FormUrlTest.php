<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;

/** Fides_Connector_Design::form_url() needs WordPress; the method is extracted from the source and run against stubs. */
#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
final class FormUrlTest extends TestCase {
    public static string $home = 'https://site.example';
    /** @var array<string, object> */
    public static array $pages = array();

    private function load(): void {
        if (! class_exists('WP_Post')) {
            eval('class WP_Post { public $post_status = "publish"; public $post_content = ""; }');
        }
        $stubs = array(
            'get_option'       => 'function get_option($k, $d = false) { return $k === "home" ? FormUrlTest::$home : $d; }',
            'wp_parse_url'     => 'function wp_parse_url($u, $c = -1) { return parse_url($u, $c); }',
            'get_page_by_path' => 'function get_page_by_path($p) { return FormUrlTest::$pages[$p] ?? null; }',
            'has_shortcode'    => 'function has_shortcode($c, $t) { return strpos((string) $c, "[" . $t) !== false; }',
            'apply_filters'    => 'function apply_filters($tag, $v) { return $v; }',
        );
        foreach ($stubs as $name => $code) {
            if (! function_exists($name)) {
                eval($code);
            }
        }
        $source = (string) file_get_contents(dirname(__DIR__, 2) . '/wordpress-plugin/fides-wallet-connector-catalog/includes/class-fides-connector-design.php');
        if (! preg_match('/^    public static function form_url\(.*?^    \}$/ms', $source, $m)) {
            self::fail('form_url not found');
        }
        eval('final class FormUrlHarness { ' . $m[0] . ' }');
    }

    private function page(string $content, string $status = 'publish'): object {
        $p               = new WP_Post();
        $p->post_content = $content;
        $p->post_status  = $status;
        return $p;
    }

    public function test_missing_page_hides_the_link(): void {
        $this->load();
        $this->assertSame('', FormUrlHarness::form_url('https://site.example/wallet-connectors-submit/', 'fides_wallet_connector_submit_form'));
    }

    public function test_published_page_with_the_shortcode_keeps_the_link(): void {
        $this->load();
        self::$pages['wallet-connectors-submit'] = $this->page('[fides_wallet_connector_submit_form]');
        $this->assertSame('https://site.example/wallet-connectors-submit/', FormUrlHarness::form_url('https://site.example/wallet-connectors-submit/', 'fides_wallet_connector_submit_form'));
    }

    public function test_page_without_the_form_or_unpublished_hides_the_link(): void {
        $this->load();
        self::$pages['a'] = $this->page('Hello');
        self::$pages['b'] = $this->page('[fides_wallet_connector_submit_form]', 'draft');
        $this->assertSame('', FormUrlHarness::form_url('https://site.example/a/', 'fides_wallet_connector_submit_form'));
        $this->assertSame('', FormUrlHarness::form_url('https://site.example/b/', 'fides_wallet_connector_submit_form'));
    }

    public function test_subdirectory_site_and_language_prefix(): void {
        $this->load();
        self::$home = 'https://staging.example/design-review';
        self::$pages['wallet-connectors-update'] = $this->page('[fides_wallet_connector_update_form]');
        $this->assertSame('https://staging.example/design-review/nl/wallet-connectors-update/', FormUrlHarness::form_url('https://staging.example/design-review/nl/wallet-connectors-update/', 'fides_wallet_connector_update_form'));
    }

    public function test_other_host_is_kept_as_configured(): void {
        $this->load();
        $this->assertSame('https://forms.example/connector/', FormUrlHarness::form_url('https://forms.example/connector/', 'fides_wallet_connector_submit_form'));
    }
}
