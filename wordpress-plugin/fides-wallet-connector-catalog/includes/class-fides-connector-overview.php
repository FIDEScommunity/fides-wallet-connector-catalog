<?php
/**
 * Server-rendered wallet connector overview for the design pilot (styleguide v3 sidebar pattern).
 *
 * Desktop (1024px and wider): intro with Learn more / Add / Update, then one results panel with the filter sidebar
 * on the left and search, sort, view toggle, active chips, KPIs, cards or list rows and pagination on the right.
 * A sidebar choice submits the form at once, so URL, chips, counts and results always agree.
 * Below 1024px: the sidebar becomes a full-screen filter panel with draft choices ("Show N results" applies them,
 * Close / Escape drops them, Clear all restores the default EUDI filter), sorting opens a "Sort by" sheet, and the
 * KPIs, view toggle, Ask FIDES and the top Add / Update actions are not rendered visually nor in the focus order.
 *
 * Everything works without JavaScript: the form is a plain GET form and every chip, sort option and page is a link.
 *
 * @package fides-wallet-connector-catalog
 */

if (! defined('ABSPATH')) {
    exit;
}

final class Fides_Connector_Overview {

    private const ICON_SEARCH  = '<svg aria-hidden="true" focusable="false" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>';
    private const ICON_CHEVRON = '<svg aria-hidden="true" focusable="false" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>';
    private const ICON_RIGHT   = '<svg aria-hidden="true" focusable="false" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg>';
    private const ICON_X       = '<svg aria-hidden="true" focusable="false" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>';
    private const ICON_HOME    = '<svg aria-hidden="true" focusable="false" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-5v-6h-6v6H4a1 1 0 0 1-1-1z"/></svg>';
    private const ICON_GRID    = '<svg aria-hidden="true" focusable="false" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>';
    private const ICON_LIST    = '<svg aria-hidden="true" focusable="false" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/></svg>';
    private const ICON_CHECK   = '<svg aria-hidden="true" focusable="false" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>';

    /**
     * @param array<string, string> $atts title, intro, add_url, update_url, content (enclosed shortcode content)
     */
    public static function render(array $atts): string {
        $items = Fides_Connector_Design::items();
        $state = Fides_Connector_Design::requested_state();
        $base  = self::base_url();
        $title = trim((string) ($atts['title'] ?? '')) ?: 'Wallet Connectors';
        $intro = trim((string) ($atts['intro'] ?? ''));
        $body  = trim((string) ($atts['content'] ?? ''));
        $add_attr = trim((string) ($atts['add_url'] ?? ''));
        $upd_attr = trim((string) ($atts['update_url'] ?? ''));
        // Without an attribute: the submit page path and the update form setting of main.
        $add   = $add_attr !== '' ? Fides_Connector_Design::form_url(self::local($add_attr), 'fides_wallet_connector_submit_form') : Fides_Connector_Design::submit_url();
        $upd   = $upd_attr !== '' ? Fides_Connector_Design::form_url(self::local($upd_attr), 'fides_wallet_connector_update_form') : Fides_Connector_Design::update_form_url();
        $orgs  = Fides_Connector_Design::organization_catalog_url();
        if (class_exists('Fides_Catalog_Closing')) {
            Fides_Catalog_Closing::register('wallet-connectors', array(
                'title'       => 'Add or update a listing',
                'about_title' => 'About this catalog',
                'anchor'      => 'add-or-update-a-listing',
            ));
            $closing_actions = array();
            if ($add !== '') {
                $closing_actions[] = array('url' => $add, 'label' => 'Add a wallet connector', 'form' => '1');
            }
            if ($upd !== '') {
                $closing_actions[] = array('url' => $upd, 'label' => 'Update a wallet connector', 'form' => '1');
            }
            if ($orgs !== '') {
                $closing_actions[] = array('url' => $orgs, 'label' => 'Organizations catalog');
            }
            Fides_Catalog_Closing::set_actions('wallet-connectors', $closing_actions);
        }
        $learn = Fides_Connector_Design::learn_url();

        $filtered    = Fides_Connector_Design::sort_items(Fides_Connector_Design::filter_items($items, $state), $state);
        $total       = count($filtered);
        $pages       = max(1, (int) ceil($total / Fides_Connector_Design::PAGE_SIZE));
        $page        = min($state['page'], $pages);
        $visible     = array_slice($filtered, ($page - 1) * Fides_Connector_Design::PAGE_SIZE, Fides_Connector_Design::PAGE_SIZE);
        $facets      = Fides_Connector_Design::facets($items, $state);
        $active      = Fides_Connector_Design::active_count($state);
        $chips       = self::chips($base, $state);
        $metrics     = Fides_Connector_Design::metrics($filtered);
        $clear_state = Fides_Connector_Design::default_state();
        $clear_state['q']    = $state['q'];
        // Clear removes every filter, the default EUDI choice too; eudi=none keeps that after a reload.
        $clear_state['filters']['eudi'] = array();
        $clear_state['sort'] = $state['sort'];
        $clear_state['view'] = $state['view'];
        $clear_url   = Fides_Connector_Design::url_for($base, $clear_state);
        $ask_fides   = has_action('fides_assistant_enqueue_headless') !== false;
        $explorer    = class_exists('Fides_DS_Site_Shell') ? Fides_DS_Site_Shell::url('/ecosystem-explorer/') : home_url('/ecosystem-explorer/');
        $home        = class_exists('Fides_DS_Site_Shell') ? Fides_DS_Site_Shell::url('/') : home_url('/');
        $index       = Fides_Connector_Design::client_index($items, $state);

        ob_start();
        ?>
<div class="fides-ds fides-cx fides-cx-overview" data-cx-overview<?php echo Fides_Connector_Design::detail_page_id() > 0 ? ' data-cx-record-base="' . esc_url(home_url(Fides_Connector_Design::DETAIL_PATH)) . '"' : ''; // phpcs:ignore WordPress.Security.EscapeOutput ?>>
  <div class="fides-ds-page fides-cx__page">
    <?php
    // Same breadcrumb as Learn (shared page-header styleguide).
    echo class_exists('Fides_DS_Page_Header') ? Fides_DS_Page_Header::crumbs(array( // phpcs:ignore WordPress.Security.EscapeOutput
        array('label' => 'Ecosystem Explorer', 'url' => $explorer),
        array('label' => $title, 'url' => ''),
    ), 'fides-cx-crumbs') : '';
    ?>

    <header class="fides-cx-intro">
      <h1 class="fides-cx-title"><?php echo esc_html($title); ?></h1>
      <div class="fides-cx-intro__row">
      <div class="fides-cx-intro__text">
        <div class="fides-cx-intro__full fides-cx-wide-only">
          <?php if ($body !== '') : ?>
            <?php // A listing explanation from the page content gets the same open/close icon as the built-in one.
            echo preg_replace('#(<details class="fides-cx-tiers">\s*<summary><span>[^<]*</span>)#', '$1' . self::ICON_CHEVRON, wp_kses_post(wpautop(do_shortcode(shortcode_unautop($body))))); // phpcs:ignore WordPress.Security.EscapeOutput ?>
          <?php else : ?>
          <p>The Wallet Connector Catalog provides an overview of commercial and open-source offerings that help organizations integrate digital wallets, including European Digital Identity (EUDI) Wallets, into their websites, apps and existing systems. With a connector, an organization can request information from a wallet and verify the verifiable credentials people choose to share. Some wallet connectors also let organizations issue their own data as verifiable credentials to digital wallets.</p>
          <p>Use this catalog to compare what different providers offer and find a connector that fits your needs.</p>
          <?php endif; ?>
          <?php if (strpos($body, 'fides-cx-tiers') === false) : // Page content may bring its own explanation. ?>
          <details class="fides-cx-tiers">
            <summary><span>What is the difference between Community and Official Listings?</span><?php echo self::ICON_CHEVRON; // phpcs:ignore WordPress.Security.EscapeOutput ?></summary>
            <p>Official listings are managed by the provider through a linked FIDES account. Only the provider can update them.</p>
            <p>Community listings are contributed by the community. Anyone with a FIDES Community account can suggest an update, and every submission is reviewed before publication.</p>
          </details>
          <?php endif; ?>
        </div>
        <?php if ($intro !== '') : ?>
          <p class="fides-cx-intro__lead fides-cx-narrow-only"><?php echo esc_html($intro); ?></p>
        <?php endif; ?>
        <?php if ($learn !== '') : ?>
          <a class="fides-cx-intro__more fides-cx-narrow-only" href="<?php echo esc_url($learn); ?>"><span>Learn more</span><span class="fides-ds-visually-hidden"> about how wallet connectors work</span><?php echo self::ICON_RIGHT; // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
        <?php endif; ?>
      </div>
      <div class="fides-cx-intro__actions fides-cx-wide-only">
        <?php if ($learn !== '') : ?>
          <a class="fides-cx-btn fides-cx-btn--outline fides-cx-learn-link" href="<?php echo esc_url($learn); ?>"><span>Learn more</span><span class="fides-ds-visually-hidden"> about how wallet connectors work</span> <span aria-hidden="true">→</span></a>
        <?php endif; ?>
        <?php if ($add !== '') : ?>
          <a class="fides-cx-btn fides-cx-btn--outline" href="<?php echo esc_url($add); ?>"><span>Add</span><span class="fides-ds-visually-hidden"> a wallet connector</span> <span aria-hidden="true">→</span></a>
        <?php endif; ?>
        <?php if ($upd !== '') : ?>
          <a class="fides-cx-btn fides-cx-btn--outline" href="<?php echo esc_url($upd); ?>"><span>Update</span><span class="fides-ds-visually-hidden"> a wallet connector</span> <span aria-hidden="true">→</span></a>
        <?php endif; ?>
      </div>
      </div>
    </header>

    <?php if (! $items) : ?>
      <div class="fides-cx-state fides-cx-state--error" role="status">
        <h2 class="fides-cx-state__title">The wallet connector catalog could not be loaded right now.</h2>
        <p>Please try again in a few minutes. The catalog data is also available on <a href="https://github.com/FIDEScommunity/fides-wallet-connector-catalog">GitHub</a>.</p>
      </div>
    <?php else : ?>
    <form class="fides-cx-panel" method="get" action="<?php echo esc_url($base); ?>" data-cx-form>
      <button type="submit" class="fides-ds-visually-hidden" tabindex="-1">Search</button>
      <input type="hidden" name="view" value="<?php echo esc_attr($state['view']); ?>" data-cx-view-input<?php echo $state['view'] === 'list' ? '' : ' disabled'; ?>>
      <?php if ($state['ids']) : ?>
        <input type="hidden" name="connectors" data-cx-ids value="<?php echo esc_attr(implode(',', $state['ids'])); ?>">
      <?php endif; ?>

      <aside class="fides-cx-filters" id="fides-cx-filters" aria-labelledby="fides-cx-filters-title" data-cx-filters>
        <div class="fides-cx-filters__head">
          <h2 class="fides-cx-filters__title" id="fides-cx-filters-title"><span>Filters</span></h2>
          <span class="fides-cx-badge" data-cx-active-badge<?php echo $active > 0 ? '' : ' hidden'; ?>><span data-no-translation><?php echo esc_html((string) $active); ?></span><span class="fides-ds-visually-hidden"> active</span></span>
          <a class="fides-cx-clear fides-cx-wide-only" href="<?php echo esc_url($clear_url); ?>" data-cx-clear<?php echo $active > 0 ? '' : ' hidden'; ?>><span aria-hidden="true">×</span> <span>Clear</span><span class="fides-ds-visually-hidden"> filters</span></a>
          <button type="button" class="fides-cx-filters__close fides-cx-narrow-only" data-cx-close aria-label="Close filters"><?php echo self::ICON_X; // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
        </div>
        <div class="fides-cx-filters__body" data-cx-filters-body>
          <?php echo self::groups_html($facets, $state); // phpcs:ignore WordPress.Security.EscapeOutput ?>
        </div>
        <div class="fides-cx-filters__foot fides-cx-narrow-only">
          <button type="button" class="fides-cx-btn fides-cx-btn--outline" data-cx-clear-draft>Clear all</button>
          <button type="submit" class="fides-cx-btn fides-cx-btn--primary" data-cx-apply>
            <span>Show</span> <span data-cx-draft-count data-no-translation><?php echo esc_html((string) $total); ?></span>
            <span data-cx-word-one<?php echo $total === 1 ? '' : ' hidden'; ?>>result</span><span data-cx-word-many<?php echo $total === 1 ? ' hidden' : ''; ?>>results</span>
          </button>
        </div>
        <noscript><button type="submit" class="fides-cx-btn fides-cx-btn--primary fides-cx-noscript-apply">Apply filters</button></noscript>
      </aside>

      <div class="fides-cx-results">
        <div class="fides-cx-controls">
        <div class="fides-cx-toolbar">
          <div class="fides-cx-search" role="search">
            <label class="fides-ds-visually-hidden" for="fides-cx-search-input">Search wallet connectors</label>
            <span class="fides-cx-search__icon"><?php echo self::ICON_SEARCH; // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
            <input id="fides-cx-search-input" class="fides-cx-search__input" type="search" name="q" value="<?php echo esc_attr($state['q']); ?>" placeholder="Search wallet connectors" autocomplete="off">
          </div>
          <?php if ($ask_fides) : ?>
            <span class="fides-cx-or fides-cx-wide-only" aria-hidden="true">or</span>
            <button class="fides-cx-btn fides-cx-btn--primary fides-cx-toolbar__ask" id="fides-ask-fides-trigger" type="button" data-cx-ask-fides="search" data-cx-ask-placeholder="<?php echo esc_attr(Fides_Connector_Design::translated('Ask anything about wallet connectors…')); ?>">Ask FIDES</button>
          <?php endif; ?>
          <label class="fides-cx-sort fides-cx-wide-only" for="fides-cx-sort-select">
            <span>Sort by:</span>
            <select id="fides-cx-sort-select" name="sort" data-cx-sort>
              <?php foreach (Fides_Connector_Design::SORTS as $value => $label) : ?>
                <option value="<?php echo esc_attr($value); ?>"<?php selected($state['sort'], $value); ?>><?php echo esc_html($label); ?></option>
              <?php endforeach; ?>
            </select>
          </label>
          <div class="fides-cx-views fides-cx-wide-only" role="group" aria-label="View">
            <button type="button" class="fides-cx-view" data-cx-view="grid" aria-pressed="<?php echo $state['view'] === 'grid' ? 'true' : 'false'; ?>"><?php echo self::ICON_GRID; // phpcs:ignore WordPress.Security.EscapeOutput ?><span class="fides-ds-visually-hidden">Card view</span></button>
            <button type="button" class="fides-cx-view" data-cx-view="list" aria-pressed="<?php echo $state['view'] === 'list' ? 'true' : 'false'; ?>"><?php echo self::ICON_LIST; // phpcs:ignore WordPress.Security.EscapeOutput ?><span class="fides-ds-visually-hidden">List view</span></button>
          </div>
        </div>

        <div class="fides-cx-mobilebar fides-cx-narrow-only">
          <button type="button" class="fides-cx-mobilebar__filters" data-cx-open aria-controls="fides-cx-filters" aria-expanded="false" aria-haspopup="dialog">
            <span>Filters</span>
            <span data-cx-swap="mobile-active" data-no-dynamic-translation><?php if ($active > 0) : ?><span aria-hidden="true">·</span> <span data-no-translation><?php echo esc_html((string) $active); ?></span><span class="fides-ds-visually-hidden"> active</span><?php endif; ?></span>
            <?php echo self::ICON_CHEVRON; // phpcs:ignore WordPress.Security.EscapeOutput ?>
          </button>
          <button type="button" class="fides-cx-mobilebar__sort" data-cx-sort-open aria-controls="fides-cx-sort-sheet" aria-expanded="false" aria-haspopup="dialog">
            <span class="fides-ds-visually-hidden">Sort by: </span><span data-cx-swap="mobile-sort" data-no-dynamic-translation><?php echo esc_html(Fides_Connector_Design::SORTS[ $state['sort'] ]); ?></span><?php echo self::ICON_CHEVRON; // phpcs:ignore WordPress.Security.EscapeOutput ?>
          </button>
        </div>

          <ul class="fides-cx-chips" aria-label="Active filters" data-cx-swap="chips" data-no-dynamic-translation<?php echo $chips ? '' : ' hidden'; ?>>
            <?php foreach ($chips as $chip) : ?>
              <li><a class="fides-cx-chip" href="<?php echo esc_url($chip['href']); ?>" data-cx-chip="<?php echo esc_attr($chip['key']); ?>"><span><?php echo $chip['html']; // phpcs:ignore WordPress.Security.EscapeOutput ?></span><span aria-hidden="true" class="fides-cx-chip__x">×</span><span class="fides-ds-visually-hidden"> (remove filter)</span></a></li>
            <?php endforeach; ?>
          </ul>

        <h2 class="fides-cx-count" id="fides-cx-count" tabindex="-1" data-cx-count data-cx-swap="count" data-no-dynamic-translation>
          <span data-no-translation><?php echo esc_html((string) $total); ?></span><?php if ($active > 0 || $state['q'] !== '' || $total !== count($items)) : ?> <span>of</span> <span data-no-translation><?php echo esc_html((string) count($items)); ?></span><?php endif; ?> <span><?php echo $total === 1 && $total === count($items) ? 'wallet connector' : 'wallet connectors'; ?></span>
        </h2>
        <?php if ($active > 0 || $total !== count($items)) : ?>
          <p class="fides-cx-filter-note" data-cx-filter-note><a href="<?php echo esc_url($clear_url); ?>" data-cx-clear>Clear filters</a> <span>to see all</span> <span data-no-translation><?php echo esc_html((string) count($items)); ?></span> <span>wallet connectors</span>.</p>
        <?php endif; ?>
        </div>

        <div class="fides-cx-kpiblock fides-cx-wide-only">
        <ul class="fides-cx-kpis" data-cx-swap="kpis" data-no-dynamic-translation>
          <li><span class="fides-cx-kpis__value" data-no-translation data-cx-kpi="total"><?php echo esc_html((string) $metrics['total']); ?></span><span class="fides-cx-kpis__label">Wallet Connectors</span></li>
          <li><span class="fides-cx-kpis__value" data-no-translation data-cx-kpi="eudi"><?php echo esc_html((string) $metrics['eudi']); ?></span><span class="fides-cx-kpis__label">EUDI Connectors</span></li>
          <li><span class="fides-cx-kpis__value" data-no-translation data-cx-kpi="countries"><?php echo esc_html((string) $metrics['countries']); ?></span><span class="fides-cx-kpis__label">Countries</span></li>
          <?php if ($metrics['updated'] !== null) : ?>
            <li><span class="fides-cx-kpis__value" data-no-translation data-cx-kpi="updated"><?php echo esc_html((string) $metrics['updated']); ?></span><span class="fides-cx-kpis__label">Updated in the last 30 days</span></li>
          <?php endif; ?>
        </ul>
        </div>

        <div class="fides-cx-list" data-cx-swap="list" data-no-dynamic-translation>
        <?php if ($visible) : ?>
          <ul class="fides-cx-cards<?php echo $state['view'] === 'list' ? ' fides-cx-cards--list' : ''; ?>" data-cx-results>
            <?php if ($state['view'] === 'list') : ?>
              <li class="fides-cx-cards__head" aria-hidden="true"><span></span><span>Name</span><span>Provider</span><span>Capabilities</span></li>
            <?php endif; ?>
            <?php foreach ($visible as $index_pos => $item) : ?>
              <li><?php echo self::card($item, $index_pos < 6); // phpcs:ignore WordPress.Security.EscapeOutput ?></li>
            <?php endforeach; ?>
          </ul>
          <div class="fides-cx-pager">
            <p class="fides-cx-range"><span>Showing</span> <span data-no-translation><?php echo esc_html(((($page - 1) * Fides_Connector_Design::PAGE_SIZE) + 1) . '–' . (($page - 1) * Fides_Connector_Design::PAGE_SIZE + count($visible))); ?></span> <span>of</span> <span data-no-translation><?php echo esc_html((string) $total); ?></span></p>
            <?php echo self::pagination($base, $state, $page, $pages); // phpcs:ignore WordPress.Security.EscapeOutput ?>
          </div>
        <?php else : ?>
          <div class="fides-cx-state" role="status">
            <h3 class="fides-cx-state__title">No wallet connectors match your search and filters.</h3>
            <p>Try another search term or remove a filter.</p>
            <?php if ($active > 0 || $state['q'] !== '') : ?>
              <?php
              $reset      = Fides_Connector_Design::default_state();
              $reset['sort'] = $state['sort'];
              $reset['filters']['eudi'] = array();
              $reset['view'] = $state['view'];
              ?>
              <p><a class="fides-cx-btn fides-cx-btn--outline" href="<?php echo esc_url(Fides_Connector_Design::url_for($base, $reset)); ?>" data-cx-reset>Clear search and filters</a></p>
            <?php endif; ?>
          </div>
        <?php endif; ?>
        </div>
      </div>
    </form>

    <div class="fides-cx-sheet" id="fides-cx-sort-sheet" role="dialog" aria-modal="true" aria-labelledby="fides-cx-sort-title" hidden data-cx-sort-sheet>
      <div class="fides-cx-sheet__panel">
        <div class="fides-cx-sheet__head">
          <h2 class="fides-cx-sheet__title" id="fides-cx-sort-title">Sort by</h2>
          <button type="button" class="fides-cx-filters__close" data-cx-sort-close aria-label="Close sort options"><?php echo self::ICON_X; // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
        </div>
        <ul class="fides-cx-sheet__options" data-cx-swap="sheet" data-no-dynamic-translation>
          <?php foreach (Fides_Connector_Design::SORTS as $value => $label) : ?>
            <?php
            $sorted          = $state;
            $sorted['sort']  = $value;
            $sorted['page']  = 1;
            $current         = $state['sort'] === $value;
            ?>
            <li><a data-cx-sort-option="<?php echo esc_attr($value); ?>" class="fides-cx-sheet__option<?php echo $current ? ' is-current' : ''; ?>" href="<?php echo esc_url(Fides_Connector_Design::url_for($base, $sorted)); ?>"<?php echo $current ? ' aria-current="true"' : ''; ?>><span><?php echo esc_html($label); ?></span><?php echo $current ? self::ICON_CHECK : ''; // phpcs:ignore WordPress.Security.EscapeOutput ?></a></li>
          <?php endforeach; ?>
        </ul>
      </div>
    </div>
    <?php endif; ?>

    <?php echo self::learn_block($learn); // phpcs:ignore WordPress.Security.EscapeOutput ?>

    <?php if (($add !== '' || $upd !== '') && ! (class_exists('Fides_Catalog_Closing') && Fides_Catalog_Closing::replaces('contribute', 'wallet-connectors'))) : ?>
      <section class="fides-cx-contribute" id="add-or-update-a-listing" aria-labelledby="fides-cx-contribute-title">
        <h2 class="fides-cx-contribute__title" id="fides-cx-contribute-title">Add or update a listing</h2>
        <p>Help keep the Wallet Connector Catalog up to date. You can submit a wallet connector or suggest changes to an existing listing. If your organisation is not yet listed, add it to the Organizations catalog first. You need a FIDES Community account to submit a wallet connector or an update. Submissions are reviewed before publication.</p>
        <?php if ($add !== '' || $upd !== '') : ?><p class="fides-cx-contribute__note fides-cx-narrow-only">To add or update a listing, please use a desktop or laptop.</p><?php endif; ?>
        <div class="fides-cx-contribute__actions">
          <?php if ($add !== '') : ?><a class="fides-cx-btn fides-cx-btn--outline fides-cx-wide-only" href="<?php echo esc_url($add); ?>"><span>Add a wallet connector</span> <span aria-hidden="true">→</span></a><?php endif; ?>
          <?php if ($upd !== '') : ?><a class="fides-cx-btn fides-cx-btn--outline fides-cx-wide-only" href="<?php echo esc_url($upd); ?>"><span>Update a wallet connector</span> <span aria-hidden="true">→</span></a><?php endif; ?>
          <?php if ($orgs !== '') : ?><a class="fides-cx-btn fides-cx-btn--outline" href="<?php echo esc_url($orgs); ?>"><span>Organizations catalog</span> <span aria-hidden="true">→</span></a><?php endif; ?>
        </div>
      </section>
    <?php endif; ?>

    <p class="fides-ds-visually-hidden" aria-live="polite" data-cx-live></p>
    <span hidden data-cx-text-results>results</span><span hidden data-cx-text-result>result</span><span hidden data-cx-text-filters-applied>Filters applied.</span>
    <?php if ($items) : ?>
    <script type="application/json" data-cx-index data-cx-swap="index" data-no-dynamic-translation><?php echo wp_json_encode($index); // phpcs:ignore WordPress.Security.EscapeOutput ?></script>
    <?php echo self::client_templates($index); // phpcs:ignore WordPress.Security.EscapeOutput ?>
    <?php endif; ?>
    <?php echo class_exists('Fides_DS_Glossary') ? Fides_DS_Glossary::templates() : ''; // phpcs:ignore WordPress.Security.EscapeOutput ?>
  </div>
</div>
        <?php
        return (string) ob_get_clean();
    }

    /**
     * Inert markup the browser assembles results from without a request: one card per indexed record and the
     * translatable pieces (count words, list head, range, paging edges, empty state) exactly as the server writes them.
     */
    private static function client_templates(array $index): string {
        $cards = '';
        foreach ($index['items'] as $row) {
            $item = Fides_Connector_Design::find((string) $row['_']['id']);
            if ($item) {
                $cards .= '<li data-cx-card="' . esc_attr((string) $item['id']) . '">' . self::card($item, false) . '</li>';
            }
        }
        return '<template data-cx-cards data-cx-swap="cards" data-no-dynamic-translation>' . $cards . '</template>'
            . '<template data-cx-parts data-no-dynamic-translation>'
            . '<span data-cx-part="one">wallet connector</span><span data-cx-part="many">wallet connectors</span>'
            . '<li class="fides-cx-cards__head" aria-hidden="true" data-cx-part="head"><span></span><span>Name</span><span>Provider</span><span>Capabilities</span></li>'
            . '<span data-cx-part="showing">Showing</span><span data-cx-part="of">of</span>'
            . '<span data-cx-part="prev"><span aria-hidden="true">←</span> <span>Previous</span></span>'
            . '<span data-cx-part="next"><span>Next</span> <span aria-hidden="true">→</span></span>'
            . '<span data-cx-part="pages">Catalog pages</span>'
            . '<div data-cx-part="empty"><h3 class="fides-cx-state__title">No wallet connectors match your search and filters.</h3><p>Try another search term or remove a filter.</p></div>'
            . '<a class="fides-cx-btn fides-cx-btn--outline" data-cx-part="reset">Clear search and filters</a>'
            . '<span data-cx-part="remove"> (remove filter)</span>'
            . '</template>';
    }

    /** Compact "Learn more" block (shared by overview and record page). */
    public static function learn_block(string $learn): string {
        if ($learn === '') {
            return '';
        }
        return '<aside class="fides-cx-learn" aria-labelledby="fides-cx-learn-title">'
            . '<h2 class="fides-cx-learn__title" id="fides-cx-learn-title">Learn more</h2>'
            . '<ul class="fides-cx-learn__list">' . implode('', array_map(static function ($link) {
                return '<li><a class="fides-cx-learn__link" href="' . esc_url($link[1]) . '">' . esc_html($link[0]) . '</a></li>';
            }, Fides_Connector_Design::learn_links())) . '</ul>'
            . '</aside>';
    }

    /** One card (grid) or row (list); the same markup is laid out by CSS. */
    public static function card(array $item, bool $eager): string {
        $id       = (string) $item['id'];
        $name     = (string) $item['name'];
        $provider = Fides_Connector_Design::provider($item);
        $country  = Fides_Connector_Design::country_label(Fides_Connector_Design::country_code($item));
        $caps     = Fides_Connector_Design::labels($item, 'connectorFunctions');
        if (Fides_Connector_Design::is_eudi($item)) {
            $caps[] = 'EUDI';
        }
        $likes    = Fides_Connector_Design::likes($id);
        return '<article class="fides-cx-card" data-connector-id="' . esc_attr($id) . '"' . Fides_Connector_Design::analytics_attrs($item) . '>'
            . '<div class="fides-cx-card__logo">' . self::logo_html($item, $eager) . '</div>'
            . '<div class="fides-cx-card__body">'
            . '<h3 class="fides-cx-card__title"><a class="fides-cx-card__link" href="' . esc_url(Fides_Connector_Design::detail_url($id)) . '">' . esc_html($name) . '</a></h3>'
            . ($provider !== '' || $country !== '' ? '<p class="fides-cx-card__provider">' . Fides_Connector_Design::provider_line_html($provider, $country) . '</p>' : '')
            . ($caps ? '<p class="fides-cx-card__meta">' . esc_html(implode(' · ', $caps)) . '</p>' : '')
            . '</div>'
            . '<p class="fides-cx-card__likes"' . ($likes > 0 ? '' : ' hidden') . '><span aria-hidden="true">★</span> <span data-no-translation>' . esc_html((string) $likes) . '</span><span class="fides-ds-visually-hidden"> likes</span></p>'
            . '</article>';
    }

    /** Logo image, or initials on a tinted tile when the record has no usable image. */
    public static function logo_html(array $item, bool $eager = false): string {
        $logo = Fides_Connector_Design::logo($item);
        $name = (string) $item['name'];
        $initials = strtoupper(implode('', array_map(static function ($word) {
            return mb_substr($word, 0, 1);
        }, array_slice(preg_split('/[\s\-]+/', trim(preg_replace('/\([^)]*\)/', '', $name))) ?: array(), 0, 2))));
        $fallback = '<span class="fides-cx-logo-fallback" aria-hidden="true"' . ($logo !== '' ? ' hidden' : '') . '>' . esc_html($initials !== '' ? $initials : '?') . '</span>';
        if ($logo === '') {
            return $fallback;
        }
        return '<img src="' . esc_url($logo) . '" alt="" loading="' . ($eager ? 'eager' : 'lazy') . '" decoding="async" data-cx-logo>' . $fallback;
    }

    /** Sidebar groups: checkbox lists with counts that follow the other groups. */
    private static function groups_html(array $facets, array $state): string {
        $html = '';
        foreach (Fides_Connector_Design::GROUPS as $group => $def) {
            if (! isset($facets[ $group ])) {
                continue;
            }
            $selected = $state['filters'][ $group ];
            $open     = $selected || in_array($group, array('eudi', 'capability', 'deployment'), true);
            $empty    = ! array_filter($facets[ $group ], static function ($option) {
                return ! $option['hidden'];
            });
            $vocab    = Fides_Connector_Design::vocabulary((string) $def['vocab']);
            $info     = class_exists('Fides_DS_Glossary') ? self::filter_info($group, (string) $def['label'], $vocab, $facets[ $group ]) : '';
            // The (i) sits next to the summary, not inside it: a button inside <summary> is not keyboard-reliable.
            // The (i) follows the title inline: an invisible copy of the title (aria-hidden) sets its position.
            $info     = $info !== '' ? '<span class="fides-cx-grouphead__info"><span class="fides-cx-grouphead__ghost" aria-hidden="true">' . esc_html($def['label']) . '</span>' . $info . '</span>' : '';
            $html    .= '<div class="fides-cx-grouphead' . ($info !== '' ? ' has-info' : '') . '">' . $info
                . '<details class="fides-cx-group"' . ($open ? ' open' : '') . ($empty ? ' hidden' : '') . ' data-cx-group="' . esc_attr($group) . '">'
                . '<summary class="fides-cx-group__title"><span>' . esc_html($def['label']) . '</span>'
                . '<span class="fides-cx-group__dot"' . ($selected ? '' : ' hidden') . ' aria-hidden="true"></span>' . self::ICON_CHEVRON . '</summary>'
                . '<fieldset class="fides-cx-group__options"><legend class="fides-ds-visually-hidden">' . esc_html($def['label']) . '</legend>';
            if ($group === 'eudi') {
                // Unchecking the default must reach the server: "none" stands for an empty EUDI group.
                $html .= '<input type="hidden" name="eudi[]" value="none">';
            }
            foreach ($facets[ $group ] as $option) {
                $checked = in_array($option['value'], $selected, true);
                $html   .= '<label class="fides-cx-option"' . ($option['hidden'] ? ' hidden' : '') . '>'
                    . '<input type="checkbox" name="' . esc_attr($group) . '[]" value="' . esc_attr($option['value']) . '"' . checked($checked, true, false) . ' data-cx-filter="' . esc_attr($group) . '">'
                    . '<span class="fides-cx-option__label">' . esc_html($option['label']) . '</span>'
                    . '<span class="fides-cx-option__count" data-cx-option-count><span data-no-translation>' . esc_html((string) $option['count']) . '</span></span>'
                    . '</label>';
            }
            $html .= '</fieldset></details></div>';
        }
        return $html;
    }

    /** Vocabulary key per filter option where it differs from the option label (CONNECTOR_OPTION_TO_VOCAB on main). */
    private const OPTION_VOCAB = array(
        'eudi'     => array('eudi' => 'EUDI Wallet Connector', 'intermediary' => 'Intermediary'),
        'deployment' => array('saas' => 'SaaS', 'on_premises' => 'On-premises'),
        'license'  => array('open' => 'openSource', 'proprietary' => 'proprietary'),
        'backend'  => array('other' => ''),
        'frontend' => array('other' => ''),
    );

    /**
     * Filter group (i) with its own dialog template, as the vocabulary popup on main: the group definition, then every
     * option that has a vocabulary definition as "Option: definition". '' when there is nothing to explain.
     */
    private static function filter_info(string $group, string $label, array $vocab, array $options): string {
        $items = '';
        foreach ($options as $option) {
            $value = (string) $option['value'];
            $keys  = isset(self::OPTION_VOCAB[ $group ][ $value ]) ? array(self::OPTION_VOCAB[ $group ][ $value ]) : array($value, (string) $option['label']);
            foreach (array_filter($keys, 'strlen') as $key) {
                $entry = Fides_Connector_Design::vocabulary($key);
                $description = trim((string) ($entry['description'] ?? ''));
                if ($key === 'Intermediary' && $description !== '' && ! str_contains($description, '(intended)')) {
                    $description .= ' (intended)';
                }
                if ($description !== '') {
                    $items .= '<li><strong>' . esc_html($option['label']) . '</strong>: ' . esc_html($description) . '</li>';
                    break;
                }
            }
        }
        $description = trim((string) ($vocab['description'] ?? ''));
        if ($description === '' && $items === '') {
            return '';
        }
        $id = Fides_DS_Glossary::template_id('cx-filter-' . $group);
        return Fides_Connector_Detail_Page::info_button($id, 'Explain filter: ' . $label)
            . '<template id="' . esc_attr($id) . '" data-fides-ds-term-title="' . esc_attr($label) . '">'
            . ($description !== '' ? '<p>' . esc_html($description) . '</p>' : '')
            . ($items !== '' ? '<ul class="fides-cx-dialog-list">' . $items . '</ul>' : '')
            . '</template>';
    }

    /** @return list<array{html:string, href:string, key:string}> */
    private static function chips(string $base, array $state): array {
        $chips = array();
        foreach ($state['filters'] as $group => $values) {
            foreach ($values as $value) {
                $next                       = $state;
                $next['page']               = 1;
                $next['filters'][ $group ]  = array_values(array_diff($values, array($value)));
                $label                      = Fides_Connector_Design::option_label($group, $value);
                $html                       = $group === 'eudi'
                    ? esc_html($label)
                    : '<span>' . esc_html(Fides_Connector_Design::GROUPS[ $group ]['label']) . '</span>: <span>' . esc_html($label) . '</span>';
                $chips[] = array('html' => $html, 'href' => Fides_Connector_Design::url_for($base, $next), 'key' => $group . ':' . $value);
            }
        }
        if ($state['ids']) {
            $next         = $state;
            $next['ids']  = array();
            $next['page'] = 1;
            $chips[]      = array('html' => esc_html('Linked connectors'), 'href' => Fides_Connector_Design::url_for($base, $next), 'key' => 'connectors');
        }
        return $chips;
    }

    private static function pagination(string $base, array $state, int $page, int $pages): string {
        if ($pages < 2) {
            return '';
        }
        $link = static function (int $target) use ($base, $state): string {
            $next         = $state;
            $next['page'] = $target;
            return Fides_Connector_Design::url_for($base, $next);
        };
        $html = '<nav class="fides-cx-pagination" aria-label="Catalog pages"><ul>';
        if ($page > 1) {
            $html .= '<li><a class="fides-cx-pagination__edge" href="' . esc_url($link($page - 1)) . '" rel="prev"><span aria-hidden="true">←</span> <span>Previous</span></a></li>';
        }
        $numbers = array_unique(array_filter(array(1, $page - 1, $page, $page + 1, $pages), static function ($n) use ($pages) {
            return $n >= 1 && $n <= $pages;
        }));
        sort($numbers);
        $last = 0;
        foreach ($numbers as $n) {
            if ($last && $n > $last + 1) {
                $html .= '<li class="fides-cx-pagination__gap" aria-hidden="true">…</li>';
            }
            $html .= $n === $page
                ? '<li><span class="fides-cx-pagination__page is-current" aria-current="page" data-no-translation>' . $n . '</span></li>'
                : '<li><a class="fides-cx-pagination__page" href="' . esc_url($link($n)) . '" data-no-translation>' . $n . '</a></li>';
            $last = $n;
        }
        if ($page < $pages) {
            $html .= '<li><a class="fides-cx-pagination__edge" href="' . esc_url($link($page + 1)) . '" rel="next"><span>Next</span> <span aria-hidden="true">→</span></a></li>';
        }
        return $html . '</ul></nav>';
    }

    /** The overview path without query (keeps /nl/ on the Dutch site). */
    private static function base_url(): string {
        $uri  = isset($_SERVER['REQUEST_URI']) ? (string) wp_unslash($_SERVER['REQUEST_URI']) : '/';
        $path = (string) strtok($uri, '?');
        return $path !== '' ? $path : '/';
    }

    private static function local(string $url): string {
        $url = trim($url);
        return ($url !== '' && $url[0] === '/' && strpos($url, '//') !== 0) ? home_url($url) : $url;
    }
}
