<?php
/**
 * [fides_connector_detail] — server-rendered wallet connector record (design pilot, styleguide v3).
 *
 * Served at /connector/{id}/ (the core detail SEO adds title, description, canonical, Open Graph and JSON-LD for
 * that path). Order: top row (Back, breadcrumb from 1024px), identity, actions (share sits to the right of
 * likes), section bar, Overview (description, media, integrations, Learn), Compatible wallets, Specifications.
 *
 * Supported / not supported / unknown: ✕ only where the record explicitly says "no" (openSource false).
 * Anything missing or empty reads "Not provided". Managed service is not shown.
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
    private const MEDIA_TILES  = 3;
    private const ICON_GLOBE = '<svg class="fides-cx-btn__icon" aria-hidden="true" focusable="false" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"/></svg>';
    private const ICON_BOOK  = '<svg class="fides-cx-btn__icon" aria-hidden="true" focusable="false" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 5a2 2 0 0 1 2-2h13v16H6a2 2 0 0 0-2 2z"/><path d="M4 21V5M8 7h7"/></svg>';
    private const ICON_IMAGE = '<svg class="fides-cx-media__icon" viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true" focusable="false"><rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="2"/><path d="m21 16-5-5-9 9"/></svg>';
    private const ICON_EDIT     = '<svg aria-hidden="true" focusable="false" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/></svg>';
    private const ICON_SHARE    = '<svg aria-hidden="true" focusable="false" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.59" x2="15.42" y1="13.51" y2="17.49"/><line x1="15.41" x2="8.59" y1="6.51" y2="10.49"/></svg>';
    private const ICON_LINKEDIN = '<svg aria-hidden="true" focusable="false" width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M20.45 20.45h-3.55v-5.57c0-1.33-.03-3.04-1.85-3.04-1.85 0-2.13 1.45-2.13 2.94v5.67H9.36V9h3.41v1.56h.05c.47-.9 1.63-1.85 3.36-1.85 3.59 0 4.26 2.36 4.26 5.43v6.31zM5.34 7.43a2.06 2.06 0 1 1 0-4.12 2.06 2.06 0 1 1 0 4.12zM7.11 20.45H3.56V9h3.55v11.45zM22.23 0H1.77C.79 0 0 .77 0 1.73v20.54C0 23.23.79 24 1.77 24h20.46c.98 0 1.77-.77 1.77-1.73V1.73C24 .77 23.21 0 22.23 0z"/></svg>';
    private const ICON_LINK     = '<svg aria-hidden="true" focusable="false" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>';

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
        if (has_action('fides_assistant_enqueue_headless') !== false) {
            do_action('fides_assistant_enqueue_headless');
        }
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
        $item        = (array) apply_filters('fides_connector_detail_item', $item);
        $id          = (string) $item['id'];
        $name        = (string) $item['name'];
        $provider    = Fides_Connector_Design::provider($item);
        $country     = Fides_Connector_Design::country_label(Fides_Connector_Design::country_code($item));
        $kicker      = implode(' · ', array_filter(array($provider, $country)));
        $paragraphs  = self::paragraphs((string) ($item['description'] ?? ''));
        $images      = self::images($item);
        $videos      = self::videos($item);
        $wallets     = self::compatible_wallets($item);
        $page_url    = Fides_Connector_Design::detail_url($id);
        $update_url  = Fides_Connector_Design::update_url($item);
        $explorer    = class_exists('Fides_DS_Site_Shell') ? Fides_DS_Site_Shell::url('/ecosystem-explorer/') : home_url('/ecosystem-explorer/');
        $likes       = Fides_Connector_Design::likes($id);
        $learn       = Fides_Connector_Design::learn_url();

        $sections = array(
            'overview'       => array('Overview', false),
            'wallets'        => array('Compatible wallets', false),
            'specifications' => array('Specifications', false),
        );

        ob_start();
        ?>
<div class="fides-ds fides-cx fides-cx-detail" data-connector-id="<?php echo esc_attr($id); ?>"<?php echo Fides_Connector_Design::analytics_attrs($item); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
  <div class="fides-ds-page fides-cx__page">
    <?php
    echo Fides_DS_Detail_Top::render(array( // phpcs:ignore WordPress.Security.EscapeOutput
        'back_url'   => $listing_url,
        'back_label' => 'Back',
        'back_attrs' => array('data-fides-ds-back' => 'connector', 'data-fides-ds-back-id' => $id),
        'crumbs'     => array(array('Ecosystem Explorer', $explorer), array('Wallet Connectors', $listing_url), array($name, '')),
        'page_header' => true,
        'return_label' => 'Back to results',
    ));
    ?>

    <header class="fides-cx-hero">
      <div class="fides-cx-hero__identity">
        <h1 class="fides-cx-hero__title fides-ssr-detail__name"><?php echo esc_html($name); ?></h1>
        <?php if ($kicker !== '') : ?>
          <p class="fides-cx-hero__provider"><?php
            $org_url = $provider !== '' ? Fides_Connector_Design::organization_url($item) : '';
            echo Fides_Connector_Design::provider_line_html($provider, $country, $org_url, 'fides-cx-hero__org'); // phpcs:ignore WordPress.Security.EscapeOutput
          ?></p>
        <?php endif; ?>
        <?php echo self::tier_html($item, 'fides-cx-hero__tier'); // phpcs:ignore WordPress.Security.EscapeOutput ?>
      </div>
      <div class="fides-cx-hero__side">
        <div class="fides-cx-hero__logo"><?php echo Fides_Connector_Overview::logo_html($item, true); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
      </div>
    </header>
    <div class="fides-cx-actionsrow">
      <?php echo self::actions_html($item); // phpcs:ignore WordPress.Security.EscapeOutput ?>
      <?php if ($update_url !== '') : ?>
        <a class="fides-cx-btn fides-cx-btn--outline fides-cx-edit" href="<?php echo esc_url($update_url); ?>" data-cx-edit><?php echo self::ICON_EDIT; // phpcs:ignore WordPress.Security.EscapeOutput ?><span>Edit</span><span class="fides-ds-visually-hidden"> this listing</span></a>
      <?php endif; ?>
      <div class="fides-cx-actionsrow__end">
      <?php if (has_action('fides_assistant_enqueue_headless') !== false) : ?>
        <button type="button" class="fides-cx-btn fides-cx-btn--primary fides-cx-ask" data-cx-ask-fides="record" data-cx-ask-prefill="<?php echo esc_attr(sprintf(Fides_Connector_Design::translated('What is %s and which wallets and protocols does it support?'), $name)); ?>" data-cx-ask-placeholder="<?php echo esc_attr(Fides_Connector_Design::translated('Ask anything about wallet connectors…')); ?>"><span>Ask FIDES</span><span class="fides-ds-visually-hidden"> about this wallet connector</span></button>
      <?php endif; ?>
      <?php echo self::likes_html($id, $likes, '', $page_url); // phpcs:ignore WordPress.Security.EscapeOutput ?>
      <?php echo self::share_html($page_url); // phpcs:ignore WordPress.Security.EscapeOutput ?>
      </div>
    </div>

    <nav class="fides-cx-tabs" aria-label="On this page" data-cx-tabs>
      <ul>
        <?php $first = true; foreach ($sections as $anchor => $entry) : ?>
          <li><a href="#<?php echo esc_attr($anchor); ?>"<?php echo $first ? ' aria-current="true"' : ''; ?><?php echo $entry[1] ? ' data-no-translation' : ''; ?>><?php echo esc_html($entry[0]); ?></a></li>
        <?php $first = false; endforeach; ?>
      </ul>
    </nav>

    <div class="fides-cx-detail__body">
      <section class="fides-cx-section" id="overview" aria-labelledby="overview-title">
        <h2 class="fides-cx-h2" id="overview-title">About the connector</h2>
        <div class="fides-cx-about">
        <div class="fides-cx-about__text">
        <?php if ($paragraphs) : ?>
          <div class="fides-cx-desc" data-cx-desc>
            <div class="fides-cx-desc__body fides-ds-prose" id="fides-cx-desc-body"><?php echo self::paragraphs_html($paragraphs); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
            <button type="button" class="fides-cx-desc__toggle" aria-controls="fides-cx-desc-body" aria-expanded="false" data-cx-desc-toggle hidden><span data-cx-desc-more>Show more</span><span data-cx-desc-less hidden>Show less</span><span class="fides-ds-visually-hidden"> of the description</span></button>
          </div>
        <?php else : ?>
          <p class="fides-cx-muted">No description provided yet.</p>
        <?php endif; ?>
          <div class="fides-cx-integrations">
            <?php echo self::integration_block('Backend integration', 'backendIntegrations', $item); // phpcs:ignore WordPress.Security.EscapeOutput ?>
            <?php echo self::integration_block('Frontend integration', 'frontendIntegrations', $item); // phpcs:ignore WordPress.Security.EscapeOutput ?>
          </div>
        </div>

        <?php echo self::media_html($images, $videos); // phpcs:ignore WordPress.Security.EscapeOutput ?>
        </div>

        <?php if ($learn !== '') : ?>
          <aside class="fides-cx-learn fides-cx-learn--inline" aria-labelledby="fides-cx-learn-title">
            <h3 class="fides-cx-learn__title" id="fides-cx-learn-title">Learn more</h3>
            <ul class="fides-cx-learn__list">
              <?php foreach (Fides_Connector_Design::learn_links() as $link) : ?>
                <li><a class="fides-cx-learn__link" href="<?php echo esc_url($link[1]); ?>"><?php echo esc_html($link[0]); ?></a></li>
              <?php endforeach; ?>
            </ul>
          </aside>
        <?php endif; ?>
      </section>

      <?php if ($wallets) : ?>
      <section class="fides-cx-section" id="wallets" aria-labelledby="wallets-title">
        <h2 class="fides-cx-h2 fides-cx-h2--sub" id="wallets-title"><span>Compatible wallets</span> <span aria-hidden="true">·</span> <span data-no-translation><?php echo esc_html((string) count($wallets)); ?></span></h2>
        <p class="fides-cx-muted fides-cx-lede">Wallets the provider lists as working with this connector.</p>
        <ul class="fides-cx-wallets" data-cx-wallets>
          <?php foreach ($wallets as $wallet) : ?>
            <li><?php echo self::wallet_row($wallet); // phpcs:ignore WordPress.Security.EscapeOutput ?></li>
          <?php endforeach; ?>
        </ul>
        <?php if (count($wallets) > 2) : ?>
          <button type="button" class="fides-cx-wallets-more" data-cx-wallets-more hidden aria-expanded="false">
            <span data-cx-wallets-more-label>View all&nbsp;<span data-no-translation><?php echo esc_html((string) count($wallets)); ?></span>&nbsp;compatible wallets&nbsp;<span aria-hidden="true">→</span></span>
            <span data-cx-wallets-less-label hidden>View less</span>
          </button>
        <?php endif; ?>
      </section>
      <?php else : ?>
      <section class="fides-cx-section" id="wallets" aria-labelledby="wallets-title">
        <h2 class="fides-cx-h2" id="wallets-title">Compatible wallets</h2>
        <p class="fides-cx-wallets-empty">No compatible wallets have been listed yet.</p>
      </section>
      <?php endif; ?>

      <section class="fides-cx-section" id="specifications" aria-labelledby="specifications-title">
        <h2 class="fides-cx-h2" id="specifications-title">Specifications</h2>
        <div class="fides-cx-specs">
          <?php echo self::specs_html($item); // phpcs:ignore WordPress.Security.EscapeOutput ?>
        </div>
      </section>

      <?php $updated = Fides_Connector_Design::updated_date($item); ?>
      <?php if ($updated !== '') : ?>
        <p class="fides-cx-updated"><span>Last updated</span> <time datetime="<?php echo esc_attr(gmdate('Y-m-d', Fides_Connector_Design::updated_ts($item))); ?>" data-no-translation><?php echo esc_html($updated); ?></time></p>
      <?php endif; ?>
    </div>
    <?php echo Fides_DS_Glossary::templates(); // phpcs:ignore WordPress.Security.EscapeOutput ?>
  </div>
</div>
        <?php
        return (string) ob_get_clean();
    }

    /** Listing tier with its explanation; records without an explicit Pro tier are Community listings. */
    private static function tier_html(array $item, string $class): string {
        if (! Fides_Connector_Design::tier_ui_enabled()) {
            return '';
        }
        $official = Fides_Connector_Design::is_official($item);
        $label    = $official ? 'Official Listing' : 'Community Listing';
        $text     = $official
            ? 'The provider manages this listing and keeps it up to date.'
            : 'The FIDES community contributed this listing from public sources. The provider has not claimed it yet, so some details may be missing or out of date.';
        // The explanation opens in the shared glossary dialog (overlay, Escape closes, focus returns to the (i)).
        $info = class_exists('Fides_DS_Glossary')
            ? self::info_html($label, 'listing-tier-' . ($official ? 'official' : 'community'), array('description' => $text), 'What does ' . $label . ' mean?')
            : '';
        return '<p class="fides-cx-tier fides-cx-tier--' . ($official ? 'official' : 'community') . ($class !== '' ? ' ' . $class : '') . '">'
            . '<span class="fides-cx-tier__badge">' . esc_html($label) . '</span>' . $info . '</p>';
    }

    /**
     * Like control on the shared ratings endpoint (fides-catalog/v1/ratings, one like per signed-in user, as in the
     * old modal). The button state (aria-pressed) and the count are filled in by connector-design.js from
     * ratings/batch, so a cached page stays correct; signed-out visitors get a sign-in link.
     */
    /** Share control: LinkedIn and copy link, same menu as the catalog modal. */
    private static function share_html(string $page_url): string {
        $shared = add_query_arg(
            array(
                'utm_source'   => 'linkedin',
                'utm_medium'   => 'social',
                'utm_campaign' => 'connector_share',
            ),
            $page_url
        );
        $linkedin = 'https://www.linkedin.com/sharing/share-offsite/?url=' . rawurlencode($shared);
        return '<div class="fides-cx-share" data-cx-share>'
            . '<button type="button" class="fides-cx-share__btn" aria-haspopup="menu" aria-expanded="false" aria-controls="fides-cx-share-menu" data-cx-share-url="' . esc_url($page_url) . '">'
            . self::ICON_SHARE
            . '<span class="fides-ds-visually-hidden">Share</span></button>'
            . '<div class="fides-cx-share__menu" id="fides-cx-share-menu" role="menu" hidden>'
            . '<p class="fides-cx-share__title">Share this connector</p>'
            . '<a class="fides-cx-share__option" role="menuitem" href="' . esc_url($linkedin) . '" target="_blank" rel="noopener noreferrer">' . self::ICON_LINKEDIN . '<span>Share on LinkedIn</span></a>'
            . '<button type="button" class="fides-cx-share__option" role="menuitem" data-cx-share-copy data-cx-share-copy-label="Copy link">' . self::ICON_LINK . '<span data-cx-share-copy-text>Copy link</span></button>'
            . '</div></div>';
    }

    private static function likes_html(string $id, int $likes, string $class, string $page_url): string {
        $count = '<span class="fides-cx-likes__count"><span aria-hidden="true" data-cx-like-star>☆</span> <span data-no-translation data-cx-like-count>'
            . esc_html((string) $likes) . '</span> <span data-cx-like-word>' . ($likes === 1 ? 'like' : 'likes') . '</span></span>';
        $html  = '<div class="fides-cx-likes' . ($class !== '' ? ' ' . $class : '') . '" data-cx-like="' . esc_attr($id) . '" data-cx-like-type="connector">';
        if (is_user_logged_in()) {
            $html .= '<button type="button" class="fides-cx-like" aria-pressed="false" data-cx-like-toggle>' . $count
                . '<span class="fides-ds-visually-hidden"> Like this wallet connector</span></button>';
        } else {
            $html .= $count . '<a class="fides-cx-likes__note" href="' . esc_url(wp_login_url($page_url)) . '">Sign in to like</a>';
        }
        $html .= '<template data-cx-like-parts><span data-part="one">like</span><span data-part="many">likes</span>'
            . '<span data-part="error">Your like could not be saved. Please try again.</span></template>'
            . '<p class="fides-cx-likes__status fides-ds-visually-hidden" role="status" data-cx-like-status></p></div>';
        return $html;
    }

    /**
     * Primary action: the first real destination of playground, product page and documentation. The others, including
     * any further playgrounds, follow as secondary links. No button is shown for a destination the record does not have.
     */
    private static function actions_html(array $item): string {
        $targets = array();
        // Every playground; the record data carries no names, so the further ones are numbered.
        $playgrounds = array_values(array_unique(array_filter(array_map(
            array('Fides_Connector_Design', 'http_url'),
            (array) ($item['playgroundUrls'] ?? array())
        ))));
        foreach ($playgrounds as $i => $url) {
            $label     = $i === 0 ? 'Try playground' : sprintf(Fides_Connector_Design::translated('Playground %d'), $i + 1);
            $targets[] = array($label, $url, 'demo');
        }
        $site = Fides_Connector_Design::http_url($item['website'] ?? '');
        if ($site !== '') {
            $targets[] = array('Visit product page', $site, 'product', self::ICON_GLOBE);
        }
        $docs = Fides_Connector_Design::http_url($item['documentation'] ?? '');
        if ($docs !== '') {
            $targets[] = array('View documentation', $docs, 'documentation', self::ICON_BOOK);
        }
        $html = '';
        foreach ($targets as $i => $target) {
            $html .= '<a class="fides-cx-btn ' . ($i === 0 ? 'fides-cx-btn--primary' : 'fides-cx-btn--outline') . '" href="' . esc_url(Fides_Connector_Design::outbound_url($target[1])) . '"' . Fides_Connector_Design::sales_track_attrs($item, $target[2]) . ' rel="noopener" target="_blank">'
                . ($i > 0 && isset($target[3]) ? $target[3] : '')
                . '<span class="fides-cx-btn__label">' . esc_html($target[0]) . ' <span aria-hidden="true">↗</span></span><span class="fides-ds-visually-hidden"> (opens in a new tab)</span></a>';
        }
        $class = 'fides-cx-hero__actions' . (count($playgrounds) > 1 ? ' fides-cx-hero__actions--multi' : '');
        return $html !== '' ? '<p class="' . $class . '">' . $html . '</p>' : '';
    }

    /** ✓ Yes / No by the catalog's rule (isEudiWalletConnector true or the EUDI Wallet ARF profile), as the EUDI filter. */
    private static function eudi_value(array $item): string {
        return Fides_Connector_Design::is_eudi($item) ? self::yes('Yes') : self::no();
    }

    /** Full option lists per integration field (Paper), keyed by the schema values. */
    private const INTEGRATION_OPTIONS = array(
        'backendIntegrations'  => array('oidc_oauth2' => 'OIDC / OAuth 2.0', 'rest_api' => 'REST API', 'saml2' => 'SAML 2.0', 'server_sdk' => 'Server SDK', 'webhooks' => 'Webhooks', 'other' => 'Other'),
        'frontendIntegrations' => array('hosted_ui_redirect' => 'Hosted UI (redirect)', 'headless_api' => 'Headless API', 'frontend_sdk' => 'Frontend SDK', 'web_component' => 'Web component', 'other' => 'Other'),
        'eidasRoles'           => array('rp_intermediary' => 'RP intermediary', 'eaa_provider' => 'EAA provider', 'qeaa_provider' => 'QEAA provider'),
    );

    /**
     * Read-only option list: a ticked box where the record states the option, an empty neutral box otherwise (never a
     * cross: not stated is not "not supported").
     */
    private static function option_list(string $field, array $item): string {
        $stated = array_map('strval', Fides_Connector_Design::strings($item, $field));
        $html   = '<ul class="fides-cx-checks fides-cx-checks--full">';
        foreach (self::INTEGRATION_OPTIONS[ $field ] as $value => $label) {
            $on    = in_array($value, $stated, true);
            $html .= '<li class="' . ($on ? 'is-provided' : 'is-empty') . '"><span class="fides-cx-checks__box" aria-hidden="true">' . ($on ? '✓' : '') . '</span>'
                . '<span>' . self::option_label($label) . '</span><span class="fides-ds-visually-hidden">' . ($on ? ' (provided)' : ' (not provided)') . '</span></li>';
        }
        return $html . '</ul>';
    }

    private static function integration_block(string $title, string $field, array $item): string {
        return '<div class="fides-cx-integration"><h3 class="fides-cx-integration__title">' . self::term($title, $field) . '</h3>' . self::option_list($field, $item) . '</div>';
    }

    /** Specification groups; every row is shown, with "Not provided" for a value the record does not give. */
    private static function specs_html(array $item): string {
        $wallet_ref = is_array($item['walletReference'] ?? null) ? $item['walletReference'] : array();
        $wallet_id  = (string) ($wallet_ref['id'] ?? ($item['walletRef']['walletCatalogId'] ?? ''));
        $wallet     = '';
        if ($wallet_id !== '') {
            $wallet_name = trim((string) ($wallet_ref['name'] ?? '')) ?: $wallet_id;
            $wallet_url  = Fides_Connector_Design::wallet_url($wallet_id);
            $wallet      = $wallet_url !== '' ? '<a href="' . esc_url($wallet_url) . '">' . esc_html($wallet_name) . '</a>' : esc_html($wallet_name);
        }
        $repo     = Fides_Connector_Design::http_url($item['repository'] ?? '');
        $deploy   = trim((string) ($item['deploymentModel'] ?? ''));
        $country  = Fides_Connector_Design::country_label(Fides_Connector_Design::country_code($item));
        $pricing  = trim((string) ($item['pricing'] ?? ''));
        $product  = array(
            self::term('Deployment model', 'deploymentModel') => esc_html(Fides_Connector_Design::deployment_label($deploy)),
            self::term('Open source', 'openSource')           => self::boolean($item['openSource'] ?? null),
        );
        $product[ self::term('License', 'license') ]        = esc_html(Fides_Connector_Design::license_label($item));
        $product['Repository'] = $repo !== '' ? self::external_link($repo, (string) preg_replace('~^https?://(www\.)?~i', '', $repo), '', Fides_Connector_Design::sales_track_attrs($item, 'code_repository')) : '';
        $product['Provider']   = self::provider_html($item);
        $product['Country']    = esc_html($country);
        $product[ self::term('Wallet product', 'walletProduct', self::WALLET_PRODUCT_NOTE) ] = $wallet;

        $groups = array(
            array('Key capabilities', '', array(
                self::term('Capabilities', 'connectorFunctions') => self::values_html($item, 'connectorFunctions'),
                self::term('EUDI Wallet Connector', 'EUDI Wallet Connector') => self::eudi_value($item),
            ), 'key'),
            array('Formats and protocols', '', array(
                self::term('Credential formats', 'vcFormat')                => self::values_html($item, 'vcFormat'),
                self::term('Issuance protocols', 'issuanceProtocol')        => self::values_html($item, 'issuanceProtocols'),
                self::term('Presentation protocols', 'presentationProtocol') => self::values_html($item, 'presentationProtocols'),
                self::term('Credential status methods', 'credentialStatus') => self::values_html($item, 'credentialStatusMethods'),
                self::term('Interoperability profiles', 'interopProfile')   => self::values_html($item, 'interoperabilityProfiles'),
            ), 'formats'),
            array('Product information', '', $product, 'product'),
            array('eIDAS roles', 'eidasRoles', null, 'eidas'),
            array('Pricing', '', $pricing, 'pricing'),
        );

        // From 1024px a grid (connector-design.css): left Key capabilities, Formats and protocols, eIDAS roles; right
        // Product information spanning the first two rows, Pricing beside eIDAS roles. Below 1024px one column in DOM order.
        $out = '';
        foreach ($groups as $group) {
            list($title, $key, $rows, $col) = $group;
            $html = '';
            $heading = '<h3 class="fides-cx-spec__title">' . ($key !== '' ? self::term($title, $key) : esc_html($title)) . '</h3>';
            if ($col === 'pricing') {
                $body = is_string($rows) && $rows !== ''
                    ? esc_html($rows)
                    : '<span class="fides-cx-muted">' . esc_html(self::NOT_PROVIDED) . '</span>';
                $out .= '<section class="fides-cx-spec fides-cx-spec--pricing">' . $heading . '<p class="fides-cx-spec__prose">' . $body . '</p></section>';
                continue;
            }
            if ($rows === null) {
                $out .= '<section class="fides-cx-spec fides-cx-spec--' . $col . '">' . $heading . self::option_list($key, $item) . '</section>';
                continue;
            }
            $html .= '<section class="fides-cx-spec fides-cx-spec--' . $col . '">' . $heading . '<dl class="fides-cx-spec__rows">';
            foreach ($rows as $label => $value) {
                $value = $value !== '' ? $value : '<span class="fides-cx-muted">' . esc_html(self::NOT_PROVIDED) . '</span>';
                // Labels built by term() are already HTML; plain labels are escaped here.
                $dt    = strpos((string) $label, '<') === 0 ? (string) $label : esc_html((string) $label);
                $html .= '<div class="fides-cx-spec__row"><dt>' . $dt . '</dt><dd>' . $value . '</dd></div>';
            }
            $html .= '</dl></section>';
            $out .= $html;
        }
        return $out;
    }

    /** ✓ Yes for true, the text "No" for an explicit false, '' (shown as "Not provided") otherwise. */
    private static function boolean($value): string {
        if ($value === true) {
            return self::yes('Yes');
        }
        if ($value === false) {
            return self::no();
        }
        return '';
    }

    private static function no(): string {
        return '<span class="fides-cx-mark fides-cx-mark--no">No</span>';
    }

    private static function yes(string $label): string {
        return '<span class="fides-cx-mark fides-cx-mark--yes"><span aria-hidden="true">✓</span> <span>' . esc_html($label) . '</span></span>';
    }

    /** Provider name, linked to the organization profile with the same mapping as the hero. */
    private static function provider_html(array $item): string {
        $provider = Fides_Connector_Design::provider($item);
        $org_url  = $provider !== '' ? Fides_Connector_Design::organization_url($item) : '';
        return $org_url !== '' ? '<a href="' . esc_url($org_url) . '">' . esc_html($provider) . '</a>' : esc_html($provider);
    }

    /** Explanation of the business wallet link, the same note as the old modal (fides-catalog-ui.js). */
    private const WALLET_PRODUCT_NOTE = array('description' => 'This connector is part of the named business wallet suite. It is the issuer or verifier function of that wallet, not a separate product. The link opens the wallet in the catalog.');

    private const OPTION_VOCAB = array('RP intermediary' => 'Intermediary', 'EAA provider' => 'EAA Provider', 'QEAA provider' => 'QEAA Provider');

    private static function option_label(string $label): string {
        $key   = self::OPTION_VOCAB[ $label ] ?? $label;
        $entry = self::mark_intended($key, Fides_Connector_Design::vocabulary($key));
        return $entry ? Fides_DS_Glossary::term($label, $key, $entry) : esc_html($label);
    }

    /** Intermediary is shown as an intention. The glossary definition itself stays unchanged. */
    private static function mark_intended(string $key, array $entry): array {
        if ($key !== 'Intermediary' || $entry === array()) {
            return $entry;
        }
        $description = trim((string) ($entry['description'] ?? ''));
        if ($description !== '' && ! str_contains($description, '(intended)')) {
            $entry['description'] = $description . ' (intended)';
        }
        return $entry;
    }

    /** Comma-separated values; a value with a vocabulary definition becomes a glossary button (as in the old modal). */
    private static function values_html(array $item, string $field, string $separator = ', '): string {
        $out = array();
        foreach (Fides_Connector_Design::strings($item, $field) as $raw) {
            $label = Fides_Connector_Design::value_label($raw);
            $match = Fides_Connector_Design::vocabulary_match($raw) ?: Fides_Connector_Design::vocabulary_match($label);
            // Interop profile names link to the comparison when the Interop Profiles plugin knows them.
            $linked = $field === 'interoperabilityProfiles' && function_exists('fides_interop_profile_value_html')
                ? fides_interop_profile_value_html($raw, $label, (string) ($match['key'] ?? ''), (array) ($match['entry'] ?? array()))
                : '';
            if ($linked !== '') {
                $out[ $label ] = $linked;
                continue;
            }
            $out[ $label ] = $match ? Fides_DS_Glossary::term($label, $match['key'], self::mark_intended($match['key'], $match['entry'])) : esc_html($label);
        }
        return implode($separator, $out);
    }

    /**
     * Plain heading text plus a separate small (i) button that opens the shared glossary definition. No button when
     * the vocabulary has no description for the term.
     */
    private static function term(string $label, string $key, ?array $entry = null): string {
        $entry = $entry ?? Fides_Connector_Design::vocabulary($key);
        $info  = self::info_html($label, $key, $entry);
        return $info === '' ? esc_html($label) : '<span class="fides-cx-termhead"><span>' . esc_html($label) . '</span>' . $info . '</span>';
    }

    /**
     * The small (i) button alone; it opens the shared glossary dialog. '' without a description. $name is the accessible
     * name (default "Definition of <label>"), translated through TranslatePress like the label.
     */
    public static function info_html(string $label, string $key, array $entry, string $name = ''): string {
        if (! $entry || strpos(Fides_DS_Glossary::term($label, $key, $entry), '<button') !== 0) {
            return '';
        }
        $name = $name !== '' ? $name : 'Definition of ' . (strlen($label) > 1 && ctype_upper($label[1]) ? $label : lcfirst($label));
        return self::info_button(Fides_DS_Glossary::template_id($key), $name);
    }

    /** The (i) button for a dialog template id; $name is translated through TranslatePress. */
    public static function info_button(string $template_id, string $name): string {
        return '<button type="button" class="fides-cx-info" data-fides-ds-term="' . esc_attr($template_id) . '" aria-haspopup="dialog" aria-label="' . esc_attr(Fides_Connector_Design::translated($name)) . '">'
            . '<svg viewBox="0 0 16 16" width="14" height="14" aria-hidden="true" focusable="false"><circle cx="8" cy="8" r="6.5" fill="none" stroke="currentColor" stroke-width="1.3"/><path d="M8 7v4.2M8 4.6v.1" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg></button>';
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
        $likes = class_exists('Fides_Wallet_Design') ? (int) Fides_Wallet_Design::likes((string) $wallet['id']) : 0;
        $like  = class_exists('Fides_CX_Shell') ? Fides_CX_Shell::relation_likes($likes) : '';
        $url = Fides_Connector_Design::wallet_url($wallet['id']);
        return ($url !== '' ? '<a class="fides-cx-wallet fides-relation-card" href="' . esc_url($url) . '">' : '<div class="fides-cx-wallet fides-relation-card">')
            . '<span class="fides-cx-wallet__logo">' . $logo . '</span>'
            . '<span class="fides-cx-wallet__text"><span class="fides-cx-wallet__name fides-relation-card__title">' . esc_html($wallet['name']) . '</span>'
            . ($wallet['provider'] !== '' ? '<span class="fides-cx-wallet__provider">' . esc_html($wallet['provider']) . '</span>' : '')
            . '</span>' . $like . ($url !== '' ? '<span class="fides-cx-wallet__arrow fides-relation-card__arrow" aria-hidden="true">→</span>' : '') . ($url !== '' ? '</a>' : '</div>');
    }

    /**
     * Media per Paper: a main area plus a row of compact tiles that is always shown. Real items use the shared
     * gallery contract (stage + .fides-ds-gallery__thumb), so selecting works through design-system.js: one tile per
     * item. Without media three neutral placeholders keep the row; they are neither links nor focusable.
     *
     * @param list<string> $images
     * @param list<array<string, string>> $videos
     */
    private static function media_html(array $images, array $videos): string {
        $items = Fides_DS_Gallery::items($images, $videos);
        $title = $items ? Fides_DS_Gallery::title(count($images), count($videos)) : 'Media';
        $tiles = '';
        foreach ($items as $index => $media) {
            $tiles .= '<li><a class="fides-ds-gallery__thumb fides-cx-tile" href="' . esc_url(Fides_Connector_Design::outbound_url($media['url'])) . '" data-kind="' . esc_attr($media['kind']) . '"'
                . ' data-label="' . esc_attr($media['label']) . '" data-poster="' . esc_url($media['poster']) . '"'
                . ' data-embed="' . esc_url($media['embed']) . '" data-provider="' . esc_attr($media['provider']) . '"'
                . ($index === 0 ? ' aria-current="true"' : '') . '>'
                . '<span class="fides-ds-gallery__thumb-media">' . ($media['poster'] !== '' ? '<img src="' . esc_url($media['poster']) . '" alt="" loading="lazy" decoding="async">' : '') . '</span>'
                . '<span class="fides-ds-visually-hidden">Show ' . esc_html($media['label']) . '</span></a></li>';
        }
        for ($i = $items ? self::MEDIA_TILES : 0; $i < self::MEDIA_TILES; $i++) {
            $tiles .= '<li class="fides-cx-tile fides-cx-tile--empty" aria-hidden="true">' . self::ICON_IMAGE . '</li>';
        }
        $html = '<div class="fides-cx-media' . ($items ? '' : ' fides-cx-wide-only') . '" role="group" aria-label="' . esc_attr($title) . '">';
        if ($items) {
            $html .= '<div class="fides-ds-gallery fides-cx-gallery" data-fides-ds-gallery>'
                . '<div class="fides-ds-gallery__stage" aria-live="polite">' . Fides_DS_Gallery::stage_html($items[0]) . '</div>';
        } else {
            $html .= '<div class="fides-cx-gallery"><div class="fides-cx-media__empty">' . self::ICON_IMAGE . '<p>No videos or images provided yet.</p></div>';
        }
        $list_label = $items ? ' aria-label="' . esc_attr($title) . '"' : ' aria-hidden="true"';
        return $html . '<ul class="fides-ds-gallery__strip fides-cx-tiles"' . $list_label . '>' . $tiles . '</ul></div></div>';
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

    private static function external_link(string $url, string $text, string $class = '', string $attrs = ''): string {
        return '<a' . ($class !== '' ? ' class="' . esc_attr($class) . '"' : '') . ' href="' . esc_url(Fides_Connector_Design::outbound_url($url)) . '"' . $attrs . ' rel="noopener" target="_blank">'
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
