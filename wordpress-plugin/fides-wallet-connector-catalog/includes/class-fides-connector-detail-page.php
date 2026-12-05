<?php
/**
 * [fides_connector_detail] — server-rendered wallet connector record (design pilot, styleguide v3).
 *
 * Served at /connector/{id}/ (the core detail SEO adds title, description, canonical, Open Graph and JSON-LD for
 * that path). Order: top row (Back, breadcrumb from 1024px, Share), identity, actions, section bar, Overview
 * (description, media, integrations, Learn), Compatible wallets, Specifications, closing block.
 *
 * Supported / not supported / unknown: ✕ only where the record explicitly says "no" (openSource, managedService
 * false). Anything missing or empty reads "Not provided".
 *
 * Attributes:
 *  - id           Default connector id (used when the page is opened without a record id).
 *  - listing_url  Connector overview (Back, breadcrumb).
 *
 * @package fides-wallet-connector-catalog
 */

if (! defined('ABSPATH')) {
    exit;
}

final class Fides_Connector_Detail_Page {

    private const NOT_PROVIDED = 'Not provided';

    public static function bootstrap(): void {
        add_shortcode('fides_connector_detail', array(__CLASS__, 'shortcode'));
    }

    /**
     * @param array<string, string>|string $atts
     */
    public static function shortcode($atts = array()): string {
        $atts = shortcode_atts(array('id' => '', 'listing_url' => ''), is_array($atts) ? $atts : array(), 'fides_connector_detail');
        if (! Fides_Connector_Design::available()) {
            return '';
        }
        Fides_Connector_Design::enqueue();
        $listing = trim((string) $atts['listing_url']);
        $listing = $listing !== '' && $listing[0] === '/' ? home_url($listing) : $listing;
        if ($listing === '') {
            $listing = Fides_Connector_Design::overview_url() ?: home_url('/');
        }
        $id   = Fides_Connector_Design::requested_id();
        $id   = $id !== '' ? $id : (Fides_Connector_Design::is_detail_route() ? '' : trim((string) $atts['id']));
        $item = $id !== '' ? Fides_Connector_Design::find($id) : null;
        if ($item === null) {
            return '<div class="fides-ds fides-cx fides-cx-detail"><div class="fides-ds-page fides-cx-state fides-cx-state--missing">'
                . '<p class="fides-ds-kicker">Wallet connector</p>'
                . '<h1 class="fides-ds-heading-2 fides-ssr-detail__name">This wallet connector is not in the current FIDES catalog.</h1>'
                . '<p>It may have been renamed or removed by its provider.</p>'
                . '<p><a class="fides-ds-action-link" href="' . esc_url($listing) . '"><span aria-hidden="true">←</span> <span>All wallet connectors</span></a></p>'
                . '</div></div>';
        }
        return self::render($item, $listing);
    }

    /** @param array<string, mixed> $item */
    public static function render(array $item, string $listing_url): string {
        $id          = (string) $item['id'];
        $name        = (string) $item['name'];
        $provider    = Fides_Connector_Design::provider($item);
        $country     = Fides_Connector_Design::country_label(Fides_Connector_Design::country_code($item));
        $kicker      = implode(' · ', array_filter(array($provider, $country)));
        $paragraphs  = self::paragraphs((string) ($item['description'] ?? ''));
        $images      = self::images($item);
        $videos      = self::videos($item);
        $wallets     = self::compatible_wallets($item);
        $updated_ts  = Fides_Connector_Design::updated_ts($item);
        $updated     = Fides_Connector_Design::date_label($updated_ts);
        $updated_iso = $updated_ts > 0 ? gmdate('Y-m-d', $updated_ts) : '';
        $page_url    = Fides_Connector_Design::detail_url($id);
        $update_url  = Fides_Connector_Design::update_url($item);
        $explorer    = class_exists('Fides_DS_Site_Shell') ? Fides_DS_Site_Shell::url('/ecosystem-explorer/') : home_url('/ecosystem-explorer/');
        $likes       = Fides_Connector_Design::likes($id);
        $status      = trim((string) ($item['status'] ?? ''));
        $learn       = Fides_Connector_Design::learn_url();

        $sections = array(
            'overview'       => array('Overview', false),
            'wallets'        => array('Compatible wallets' . ($wallets ? ' · ' . count($wallets) : ''), (bool) $wallets),
            'specifications' => array('Specifications', false),
        );

        ob_start();
        ?>
<div class="fides-ds fides-cx fides-cx-detail" data-connector-id="<?php echo esc_attr($id); ?>">
  <div class="fides-ds-page fides-cx__page">
    <?php
    echo Fides_DS_Detail_Top::render(array( // phpcs:ignore WordPress.Security.EscapeOutput
        'back_url'   => $listing_url,
        'back_label' => 'All wallet connectors',
        'back_attrs' => array('data-fides-ds-back' => 'connector', 'data-fides-ds-back-id' => $id),
        'crumbs'     => array(array('Ecosystem Explorer', $explorer), array('Wallet Connectors', $listing_url)),
        'share_url'  => $page_url,
    ));
    ?>

    <header class="fides-cx-hero">
      <div class="fides-cx-hero__logo"><?php echo Fides_Connector_Overview::logo_html($item, true); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
      <div class="fides-cx-hero__identity">
        <?php if ($kicker !== '') : ?>
          <p class="fides-ds-kicker"><?php echo esc_html($kicker); ?></p>
        <?php endif; ?>
        <h1 class="fides-ds-heading-1 fides-ds-heading-1--detail fides-ssr-detail__name"><?php echo esc_html($name); ?></h1>
        <div class="fides-cx-hero__meta">
          <?php if ($status !== '') : ?>
            <span class="fides-ds-status"><?php echo esc_html(Fides_Connector_Design::value_label($status)); ?></span>
          <?php endif; ?>
          <?php if (Fides_Connector_Design::is_eudi($item)) : ?>
            <span class="fides-cx-tag">EUDI Wallet Connector</span>
          <?php endif; ?>
          <?php if ($likes > 0) : ?>
            <span class="fides-cx-hero__likes"><span aria-hidden="true">★</span> <span data-no-translation><?php echo esc_html((string) $likes); ?></span> <span><?php echo $likes === 1 ? 'like' : 'likes'; ?></span></span>
          <?php endif; ?>
        </div>
        <?php echo self::tier_html($item); // phpcs:ignore WordPress.Security.EscapeOutput ?>
      </div>
    </header>
    <?php echo self::actions_html($item, $update_url); // phpcs:ignore WordPress.Security.EscapeOutput ?>
    <?php echo self::summary_html($item); // phpcs:ignore WordPress.Security.EscapeOutput ?>

    <details class="fides-ds-section-nav fides-cx-sections" data-fides-ds-section-nav>
      <summary>On this page <svg class="fides-ds-section-nav__chevron" aria-hidden="true" focusable="false" width="12" height="8" viewBox="0 0 12 8"><path d="M1 1.5l5 5 5-5" fill="none" stroke="currentColor" stroke-width="1.5"/></svg></summary>
      <nav aria-label="On this page">
        <ul>
          <?php foreach ($sections as $anchor => $entry) : ?>
            <li><a href="#<?php echo esc_attr($anchor); ?>"<?php echo $entry[1] ? ' data-no-translation' : ''; ?>><?php echo esc_html($entry[0]); ?></a></li>
          <?php endforeach; ?>
        </ul>
      </nav>
    </details>

    <div class="fides-cx-detail__body">
      <section class="fides-cx-section" id="overview" aria-labelledby="overview-title">
        <h2 class="fides-ds-heading-2" id="overview-title">About the connector</h2>
        <div class="fides-cx-about">
        <div class="fides-cx-about__text">
        <?php if ($paragraphs) : ?>
          <div data-fides-ds-readmore="8" data-fides-ds-readmore-label="Read full overview">
            <div class="fides-ds-readmore__body fides-ds-prose"><?php echo self::paragraphs_html($paragraphs); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
          </div>
        <?php else : ?>
          <p class="fides-cx-muted">No description provided yet.</p>
        <?php endif; ?>
        </div>

        <?php $media_title = Fides_DS_Gallery::title(count($images), count($videos)); ?>
        <div class="fides-cx-media">
          <h3 class="fides-ds-heading-3"><?php echo esc_html($images || $videos ? $media_title : 'Videos and images'); ?></h3>
          <?php if ($images || $videos) : ?>
            <?php echo Fides_DS_Gallery::render(Fides_DS_Gallery::items($images, $videos), $media_title); // phpcs:ignore WordPress.Security.EscapeOutput ?>
          <?php else : ?>
            <p class="fides-cx-muted">No videos or images provided yet.</p>
          <?php endif; ?>
        </div>
        </div>

        <div class="fides-cx-integrations">
          <?php echo self::integration_block('Backend integration', 'backendIntegrations', $item); // phpcs:ignore WordPress.Security.EscapeOutput ?>
          <?php echo self::integration_block('Frontend integration', 'frontendIntegrations', $item); // phpcs:ignore WordPress.Security.EscapeOutput ?>
        </div>

        <?php if ($learn !== '') : ?>
          <aside class="fides-cx-learn fides-cx-learn--inline" aria-labelledby="fides-cx-learn-title">
            <h3 class="fides-cx-learn__title" id="fides-cx-learn-title">Learn more</h3>
            <p><a class="fides-cx-learn__link" href="<?php echo esc_url($learn); ?>">How do wallet connectors work?</a></p>
          </aside>
        <?php endif; ?>
      </section>

      <section class="fides-cx-section" id="wallets" aria-labelledby="wallets-title">
        <h2 class="fides-ds-heading-2" id="wallets-title">Compatible wallets<?php if ($wallets) : ?> <span class="fides-cx-count-inline" data-no-translation><?php echo esc_html((string) count($wallets)); ?></span><?php endif; ?></h2>
        <?php if ($wallets) : ?>
          <p class="fides-cx-muted">Wallets the provider lists as working with this connector.</p>
          <ul class="fides-cx-wallets">
            <?php foreach ($wallets as $wallet) : ?>
              <li><?php echo self::wallet_row($wallet); // phpcs:ignore WordPress.Security.EscapeOutput ?></li>
            <?php endforeach; ?>
          </ul>
        <?php else : ?>
          <p class="fides-cx-muted"><?php echo esc_html(self::NOT_PROVIDED); ?></p>
        <?php endif; ?>
      </section>

      <section class="fides-cx-section" id="specifications" aria-labelledby="specifications-title">
        <h2 class="fides-ds-heading-2" id="specifications-title">Specifications</h2>
        <div class="fides-cx-specs">
          <?php echo self::specs_html($item); // phpcs:ignore WordPress.Security.EscapeOutput ?>
        </div>
      </section>

      <section class="fides-cx-closing" id="listing" aria-labelledby="listing-title">
        <div>
          <h2 class="fides-cx-closing__title" id="listing-title">Help keep this listing current.</h2>
          <?php if ($updated !== '') : ?>
            <p class="fides-cx-closing__date"><span>Updated</span> <time datetime="<?php echo esc_attr($updated_iso); ?>" data-no-translation><?php echo esc_html($updated); ?></time></p>
          <?php endif; ?>
        </div>
        <p class="fides-cx-closing__actions">
          <?php if ($update_url !== '') : ?>
            <a class="fides-ds-button fides-ds-button--secondary" href="<?php echo esc_url($update_url); ?>"><span>Suggest an update</span> <span aria-hidden="true">→</span></a>
          <?php else : ?>
            <a class="fides-ds-action-link" href="<?php echo esc_url(wp_login_url($page_url)); ?>"><span>Sign in to suggest an update</span> <span aria-hidden="true">→</span></a>
          <?php endif; ?>
          <?php echo self::external_link('https://github.com/FIDEScommunity/fides-wallet-connector-catalog', 'Catalog data on GitHub', 'fides-ds-action-link'); // phpcs:ignore WordPress.Security.EscapeOutput ?>
        </p>
      </section>
    </div>
    <?php echo Fides_DS_Glossary::templates(); // phpcs:ignore WordPress.Security.EscapeOutput ?>
  </div>
</div>
        <?php
        return (string) ob_get_clean();
    }

    /** Listing tier with its explanation; records without an explicit Pro tier are Community listings. */
    private static function tier_html(array $item): string {
        if (! Fides_Connector_Design::tier_ui_enabled()) {
            return '';
        }
        $official = Fides_Connector_Design::is_official($item);
        $label    = $official ? 'Official listing' : 'Community listing';
        $text     = $official
            ? 'The provider manages this listing and keeps it up to date.'
            : 'The FIDES community contributed this listing from public sources. The provider has not claimed it yet, so some details may be missing or out of date.';
        return '<details class="fides-cx-tier fides-cx-tier--' . ($official ? 'official' : 'community') . '">'
            . '<summary><span class="fides-cx-tier__badge">' . esc_html($label) . '</span> <span class="fides-cx-tier__hint">What does this mean?</span></summary>'
            . '<p>' . esc_html($text) . '</p></details>';
    }

    /**
     * Primary action: the first real destination of playground, product page and documentation. The others follow as
     * secondary links. No button is shown for a destination the record does not have.
     */
    private static function actions_html(array $item, string $update_url): string {
        $targets = array();
        foreach ((array) ($item['playgroundUrls'] ?? array()) as $url) {
            $url = Fides_Connector_Design::http_url($url);
            if ($url !== '') {
                $targets[] = array('Try playground', $url);
                break;
            }
        }
        $site = Fides_Connector_Design::http_url($item['website'] ?? '');
        if ($site !== '') {
            $targets[] = array('Visit product page', $site);
        }
        $docs = Fides_Connector_Design::http_url($item['documentation'] ?? '');
        if ($docs !== '') {
            $targets[] = array('View documentation', $docs);
        }
        $html = '';
        foreach ($targets as $i => $target) {
            $html .= '<a class="fides-ds-button' . ($i === 0 ? '' : ' fides-ds-button--secondary') . '" href="' . esc_url($target[1]) . '" rel="noopener" target="_blank">'
                . '<span>' . esc_html($target[0]) . '</span> <span aria-hidden="true">↗</span><span class="fides-ds-visually-hidden"> (opens in a new tab)</span></a>';
        }
        if ($update_url !== '') {
            $html .= '<a class="fides-cx-edit fides-cx-wide-only" href="' . esc_url($update_url) . '">Edit listing</a>';
        }
        return $html !== '' ? '<p class="fides-cx-hero__actions">' . $html . '</p>' : '';
    }

    /** Summary row under the actions: capabilities, deployment and interoperability, as recorded. */
    private static function summary_html(array $item): string {
        $profiles = Fides_Connector_Design::strings($item, 'interoperabilityProfiles');
        $deploy   = trim((string) ($item['deploymentModel'] ?? ''));
        $rows     = array(
            'Capabilities'     => implode(' · ', Fides_Connector_Design::labels($item, 'connectorFunctions')),
            'Deployment'       => $deploy !== '' ? Fides_Connector_Design::value_label($deploy) : '',
            'Interoperability' => implode(' · ', $profiles),
        );
        $html = '';
        foreach ($rows as $label => $value) {
            $html .= '<div><dt>' . esc_html($label) . '</dt><dd>' . ($value !== '' ? esc_html($value) : '<span class="fides-cx-muted">' . esc_html(self::NOT_PROVIDED) . '</span>') . '</dd></div>';
        }
        return '<dl class="fides-cx-summary">' . $html . '</dl>';
    }

    private static function integration_block(string $title, string $field, array $item): string {
        $values = Fides_Connector_Design::labels($item, $field);
        $body   = $values
            ? '<ul class="fides-cx-pills">' . implode('', array_map(static function ($label) {
                return '<li>' . esc_html($label) . '</li>';
            }, $values)) . '</ul>'
            : '<p class="fides-cx-muted">' . esc_html(self::NOT_PROVIDED) . '</p>';
        return '<div class="fides-cx-integration"><h3 class="fides-cx-integration__title">' . self::term($title, $field) . '</h3>' . $body . '</div>';
    }

    /** Specification groups; every row is shown, with "Not provided" for a value the record does not give. */
    private static function specs_html(array $item): string {
        $list = static function (array $labels): string {
            return $labels ? esc_html(implode(', ', $labels)) : '';
        };
        $caps    = Fides_Connector_Design::strings($item, 'connectorFunctions');
        $cap_row = static function (string $value) use ($caps): string {
            return in_array($value, $caps, true) ? self::yes('Supported') : '';
        };
        $wallet_ref = is_array($item['walletReference'] ?? null) ? $item['walletReference'] : array();
        $wallet_id  = (string) ($wallet_ref['id'] ?? ($item['walletRef']['walletCatalogId'] ?? ''));
        $wallet     = '';
        if ($wallet_id !== '') {
            $wallet_name = trim((string) ($wallet_ref['name'] ?? '')) ?: $wallet_id;
            $wallet      = '<a href="' . esc_url(Fides_Connector_Design::wallet_url($wallet_id)) . '">' . esc_html($wallet_name) . '</a>';
        }
        $repo     = Fides_Connector_Design::http_url($item['repository'] ?? '');
        $deploy   = trim((string) ($item['deploymentModel'] ?? ''));
        $status   = trim((string) ($item['status'] ?? ''));
        $country  = Fides_Connector_Design::country_label(Fides_Connector_Design::country_code($item));
        $pricing  = trim((string) ($item['pricing'] ?? ''));

        $groups = array(
            array('Capabilities', 'connectorFunctions', array(
                'Issuer'   => $cap_row('issuer'),
                'Verifier' => $cap_row('verifier'),
            )),
            array('Formats and protocols', 'vcFormat', array(
                'Credential formats'         => $list(Fides_Connector_Design::labels($item, 'vcFormat')),
                'Issuance protocols'         => $list(Fides_Connector_Design::strings($item, 'issuanceProtocols')),
                'Presentation protocols'     => $list(Fides_Connector_Design::strings($item, 'presentationProtocols')),
                'Credential status methods'  => $list(Fides_Connector_Design::strings($item, 'credentialStatusMethods')),
                'Interoperability profiles'  => $list(Fides_Connector_Design::strings($item, 'interoperabilityProfiles')),
            )),
            array('Product information', '', array(
                'Status'           => $status !== '' ? esc_html(Fides_Connector_Design::value_label($status)) : '',
                self::term('Deployment model', 'deploymentModel') => $deploy !== '' ? esc_html(Fides_Connector_Design::value_label($deploy)) : '',
                self::term('Managed service', 'managedService')   => self::boolean($item['managedService'] ?? null),
                'Open source'      => self::boolean($item['openSource'] ?? null),
                self::term('License', 'license') => esc_html(Fides_Connector_Design::license_label($item)),
                'Repository'       => $repo !== '' ? self::external_link($repo, (string) preg_replace('~^https?://(www\.)?~i', '', $repo)) : '',
                'Provider'         => esc_html(Fides_Connector_Design::provider($item)),
                'Country'          => esc_html($country),
                'Wallet product'   => $wallet,
            )),
            array('eIDAS roles', 'eidasRoles', array(
                'Roles' => $list(Fides_Connector_Design::labels($item, 'eidasRoles')),
            )),
            array('Pricing', '', array(
                'Pricing' => $pricing !== '' ? esc_html($pricing) : '',
            )),
        );

        $html = '';
        foreach ($groups as $group) {
            list($title, $key, $rows) = $group;
            $html .= '<section class="fides-ds-panel fides-cx-spec"><h3 class="fides-ds-panel__title">' . ($key !== '' ? self::term($title, $key) : esc_html($title)) . '</h3><dl class="fides-cx-spec__rows">';
            foreach ($rows as $label => $value) {
                $value = $value !== '' ? $value : '<span class="fides-cx-muted">' . esc_html(self::NOT_PROVIDED) . '</span>';
                // Labels built by term() are already HTML; plain labels are escaped here.
                $dt    = strpos((string) $label, '<') === 0 ? (string) $label : esc_html((string) $label);
                $html .= '<div class="fides-cx-spec__row"><dt>' . $dt . '</dt><dd>' . $value . '</dd></div>';
            }
            $html .= '</dl></section>';
        }
        return $html;
    }

    /** ✓ for true, ✕ for an explicit false, '' (shown as "Not provided") otherwise. */
    private static function boolean($value): string {
        if ($value === true) {
            return self::yes('Yes');
        }
        if ($value === false) {
            return '<span class="fides-cx-mark fides-cx-mark--no"><span aria-hidden="true">✕</span> <span>No</span></span>';
        }
        return '';
    }

    private static function yes(string $label): string {
        return '<span class="fides-cx-mark fides-cx-mark--yes"><span aria-hidden="true">✓</span> <span>' . esc_html($label) . '</span></span>';
    }

    /** Heading text with a definition button when the vocabulary has the term. */
    private static function term(string $label, string $key): string {
        $entry = Fides_Connector_Design::vocabulary($key);
        return $entry ? Fides_DS_Glossary::term($label, $key, $entry) : esc_html($label);
    }

    /** @return list<array{id:string, name:string, provider:string, logo:string}> */
    private static function compatible_wallets(array $item): array {
        $out = array();
        foreach ((array) ($item['compatibleWallets'] ?? array()) as $row) {
            if (is_array($row) && ! empty($row['id'])) {
                $out[ (string) $row['id'] ] = array(
                    'id'       => (string) $row['id'],
                    'name'     => trim((string) ($row['name'] ?? '')) ?: (string) $row['id'],
                    'provider' => trim((string) ($row['providerName'] ?? '')),
                    'logo'     => Fides_Connector_Design::http_url($row['logo'] ?? ''),
                );
            }
        }
        foreach (Fides_Connector_Design::strings($item, 'walletCompatibility') as $wallet_id) {
            if (! isset($out[ $wallet_id ])) {
                $out[ $wallet_id ] = array('id' => $wallet_id, 'name' => $wallet_id, 'provider' => '', 'logo' => '');
            }
        }
        return array_values($out);
    }

    private static function wallet_row(array $wallet): string {
        $logo = $wallet['logo'] !== ''
            ? '<img src="' . esc_url($wallet['logo']) . '" alt="" loading="lazy" decoding="async" data-cx-logo><span class="fides-cx-logo-fallback" aria-hidden="true" hidden>' . esc_html(mb_substr($wallet['name'], 0, 1)) . '</span>'
            : '<span class="fides-cx-logo-fallback" aria-hidden="true">' . esc_html(mb_strtoupper(mb_substr($wallet['name'], 0, 1))) . '</span>';
        return '<a class="fides-cx-wallet" href="' . esc_url(Fides_Connector_Design::wallet_url($wallet['id'])) . '">'
            . '<span class="fides-cx-wallet__logo">' . $logo . '</span>'
            . '<span class="fides-cx-wallet__text"><span class="fides-cx-wallet__name">' . esc_html($wallet['name']) . '</span>'
            . ($wallet['provider'] !== '' ? '<span class="fides-cx-wallet__provider">' . esc_html($wallet['provider']) . '</span>' : '')
            . '</span><span class="fides-cx-wallet__arrow" aria-hidden="true">→</span></a>';
    }

    /** @return list<string> */
    private static function images(array $item): array {
        return array_values(array_unique(array_filter(array_map(static function ($url) {
            return is_string($url) ? Fides_DS_Gallery::http_url($url) : '';
        }, (array) ($item['media']['images'] ?? array())))));
    }

    /** @return list<array<string, string>> */
    private static function videos(array $item): array {
        $videos = array();
        foreach ((array) ($item['media']['videos'] ?? array()) as $row) {
            $url   = is_array($row) ? (string) ($row['url'] ?? '') : (string) $row;
            $video = Fides_DS_Gallery::video($url, is_array($row) ? (string) ($row['provider'] ?? '') : null);
            if ($video !== null && ! isset($videos[ $video['url'] ])) {
                $videos[ $video['url'] ] = $video;
            }
        }
        return array_values($videos);
    }

    private static function external_link(string $url, string $text, string $class = ''): string {
        return '<a' . ($class !== '' ? ' class="' . esc_attr($class) . '"' : '') . ' href="' . esc_url($url) . '" rel="noopener" target="_blank">'
            . esc_html($text) . '<span aria-hidden="true"> ↗</span><span class="fides-ds-visually-hidden"> (opens in a new tab)</span></a>';
    }

    /** @return list<string> */
    private static function paragraphs(string $text): array {
        $text = trim(str_replace("\r\n", "\n", $text));
        return $text === '' ? array() : array_values(array_filter(array_map('trim', preg_split('/\n\s*\n/', $text))));
    }

    /** @param list<string> $paragraphs */
    private static function paragraphs_html(array $paragraphs): string {
        $html = '';
        foreach ($paragraphs as $paragraph) {
            $html .= '<p>' . nl2br(esc_html($paragraph), false) . '</p>';
        }
        return $html;
    }
}
