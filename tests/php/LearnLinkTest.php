<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

/**
 * The "Learn more" link helpers live in the main plugin file, which needs WordPress to load.
 * The two functions are extracted from the source and evaluated against small stubs.
 */
final class LearnLinkTest extends TestCase {
    public static array $options = array();
    public static array $filters = array();

    public static function setUpBeforeClass(): void {
        if (! defined('FIDES_WALLET_CONNECTOR_CATALOG_DEFAULT_LEARN_PATH')) {
            define('FIDES_WALLET_CONNECTOR_CATALOG_DEFAULT_LEARN_PATH', '/learn/topics/for-businesses/how-do-wallet-connectors-work/');
        }
        $stubs = array(
            'get_option'  => 'function get_option($k, $d = false) { return LearnLinkTest::$options[$k] ?? $d; }',
            'home_url'    => 'function home_url($p = "") { return "https://site.example" . $p; }',
            'apply_filters' => 'function apply_filters($tag, $v) { foreach (LearnLinkTest::$filters[$tag] ?? array() as $f) { $v = $f($v); } return $v; }',
            'esc_url'     => 'function esc_url($u) { return htmlspecialchars((string) $u, ENT_QUOTES); }',
            'esc_html'    => 'function esc_html($s) { return htmlspecialchars((string) $s, ENT_QUOTES); }',
            'esc_html__'  => 'function esc_html__($s, $d = "") { return htmlspecialchars((string) $s, ENT_QUOTES); }',
            'esc_attr__'  => 'function esc_attr__($s, $d = "") { return htmlspecialchars((string) $s, ENT_QUOTES); }',
        );
        foreach ($stubs as $name => $code) {
            if (! function_exists($name)) {
                eval($code);
            }
        }
        $source = (string) file_get_contents(dirname(__DIR__, 2) . '/wordpress-plugin/fides-wallet-connector-catalog/fides-wallet-connector-catalog.php');
        foreach (array('fides_wallet_connector_catalog_learn_url', 'fides_wallet_connector_catalog_learn_more_html') as $fn) {
            if (! preg_match('/^function ' . $fn . '\(\): string \{.*?^\}/ms', $source, $m)) {
                self::fail("function $fn not found");
            }
            if (! function_exists($fn)) {
                eval($m[0]);
            }
        }
    }

    protected function setUp(): void {
        self::$options = array();
        self::$filters = array();
    }

    public function test_default_url_uses_home_url_and_default_path(): void {
        $this->assertSame('https://site.example/learn/topics/for-businesses/how-do-wallet-connectors-work/', fides_wallet_connector_catalog_learn_url());
    }

    public function test_option_path_is_resolved_against_home_url(): void {
        self::$options['fides_wallet_connector_learn_url'] = '/fides-design-pilot/learn/topics/for-businesses/how-do-wallet-connectors-work/';
        $this->assertSame('https://site.example/fides-design-pilot/learn/topics/for-businesses/how-do-wallet-connectors-work/', fides_wallet_connector_catalog_learn_url());
    }

    public function test_filter_can_override(): void {
        self::$filters['fides_wallet_connector_catalog_learn_url'][] = static fn ($u) => 'https://other.example/x/';
        $this->assertSame('https://other.example/x/', fides_wallet_connector_catalog_learn_url());
    }

    public function test_markup_links_to_the_article_with_descriptive_label(): void {
        $html = fides_wallet_connector_catalog_learn_more_html();
        $this->assertStringContainsString('href="https://site.example/learn/topics/for-businesses/how-do-wallet-connectors-work/"', $html);
        $this->assertStringContainsString('>Learn more →</a>', $html);
        $this->assertStringContainsString('aria-label="Learn more about how wallet connectors work"', $html);
    }
}
