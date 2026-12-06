/**
 * Wallet connector overview and record page (design pilot, styleguide v3).
 *
 * The overview is a server-rendered GET form. This script only improves it:
 *  - 1024px and wider: a sidebar choice, a chip, Clear, the sort select, the view toggle or paging updates the results
 *    at once without a page load (fetch + region swap + history), keeping scroll position and focus; the result count
 *    is announced in a live region. Without fetch it falls back to a normal GET.
 *  - Below 1024px: the sidebar is a modal filter panel with draft choices. "Show N results" applies them, Close and
 *    Escape restore the choices from before opening, "Clear all" clears every draft choice (the default EUDI filter too). N and the
 *    option counts are computed from the embedded index with the same rules as the server; only "Show N results"
 *    loads the new results.
 *  - The "Sort by" sheet (phone) and the logo fallback.
 * Catalog-agnostic apart from the "cx" class prefix and the "connector" return key.
 */
(function () {
  "use strict";

  var WIDE = window.matchMedia("(min-width: 1024px)");
  var FOCUSABLE = 'a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select:not([disabled]), summary, [tabindex]:not([tabindex="-1"])';

  function onReady(fn) {
    if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", fn);
    else fn();
  }

  function visible(el) {
    return !!(el.offsetWidth || el.offsetHeight || el.getClientRects().length);
  }

  function trapFocus(container, event) {
    if (event.key !== "Tab") return;
    var items = Array.prototype.filter.call(container.querySelectorAll(FOCUSABLE), visible);
    if (!items.length) return;
    var first = items[0];
    var last = items[items.length - 1];
    if (event.shiftKey && document.activeElement === first) {
      event.preventDefault();
      last.focus();
    } else if (!event.shiftKey && document.activeElement === last) {
      event.preventDefault();
      first.focus();
    }
  }

  function logoFallbacks(root) {
    Array.prototype.forEach.call(root.querySelectorAll("img[data-cx-logo]"), function (img) {
      function fail() {
        var fallback = img.nextElementSibling;
        img.remove();
        if (fallback) fallback.hidden = false;
      }
      if (img.complete && img.naturalWidth === 0) fail();
      else img.addEventListener("error", fail, { once: true });
    });
  }

  /* ---------- Overview ---------- */

  function initOverview(root) {
    var form = root.querySelector("[data-cx-form]");
    if (!form) return;
    var panel = form.querySelector("[data-cx-filters]");
    var openBtn = form.querySelector("[data-cx-open]");
    var live = root.querySelector("[data-cx-live]");
    var indexEl = root.querySelector("[data-cx-index]");
    var index = { kinds: {}, items: [] };
    try {
      index = JSON.parse(indexEl ? indexEl.textContent : "{}") || index;
    } catch (e) { /* the server-side counts stay */ }
    var snapshot = null;
    var panelOpen = false;

    function checkboxes() {
      return Array.prototype.slice.call(form.querySelectorAll("input[data-cx-filter]"));
    }

    function selection() {
      var out = {};
      checkboxes().forEach(function (box) {
        var group = box.getAttribute("data-cx-filter");
        out[group] = out[group] || [];
        if (box.checked) out[group].push(box.value);
      });
      return out;
    }

    function matches(values, sel, skip) {
      for (var group in sel) {
        if (!sel[group].length || group === skip) continue;
        var own = values[group] || [];
        if (index.kinds[group] === "flags") {
          for (var i = 0; i < sel[group].length; i++) if (own.indexOf(sel[group][i]) === -1) return false;
        } else if (!sel[group].some(function (v) { return own.indexOf(v) !== -1; })) {
          return false;
        }
      }
      return true;
    }

    /** Draft count and option counts while the phone panel is open. */
    function updateDraft() {
      var sel = selection();
      var total = index.items.filter(function (values) { return matches(values, sel, ""); }).length;
      var countEl = form.querySelector("[data-cx-draft-count]");
      if (countEl) countEl.textContent = String(total);
      var one = form.querySelector("[data-cx-word-one]");
      var many = form.querySelector("[data-cx-word-many]");
      if (one && many) {
        one.hidden = total !== 1;
        many.hidden = total === 1;
      }
      checkboxes().forEach(function (box) {
        var group = box.getAttribute("data-cx-filter");
        var n = index.items.filter(function (values) {
          return matches(values, sel, group) && (values[group] || []).indexOf(box.value) !== -1;
        }).length;
        var label = box.closest(".fides-cx-option");
        var count = label && label.querySelector("[data-cx-option-count] span");
        if (count) count.textContent = String(n);
      });
      var active = 0;
      for (var g in sel) active += sel[g].length;
      var badge = form.querySelector("[data-cx-active-badge]");
      if (badge) {
        badge.hidden = active === 0;
        badge.querySelector("span").textContent = String(active);
      }
    }

    /** Clean URL: default values left out, groups comma-joined (same model as url_for on the server). */
    function targetUrl() {
      var params = new URLSearchParams();
      var data = new FormData(form);
      var q = (data.get("q") || "").toString().trim();
      if (q) params.set("q", q);
      var sel = selection();
      Object.keys(sel).forEach(function (group) {
        var values = sel[group];
        if (group === "eudi") {
          if (values.length === 1 && values[0] === "eudi") return;
          params.set(group, values.length ? values.join(",") : "none");
        } else if (values.length) {
          params.set(group, values.join(","));
        }
      });
      var ids = data.get("connectors");
      if (ids) params.set("connectors", ids.toString());
      var sort = (data.get("sort") || "explore").toString();
      if (sort !== "explore") params.set("sort", sort);
      if (data.get("view") === "list") params.set("view", "list");
      var query = params.toString().replace(/%2C/g, ",");
      return form.getAttribute("action").split("?")[0] + (query ? "?" + query : "");
    }

    var seq = 0;
    var pending = null;

    /* An old link with a sort that is no longer offered renders the fallback sort; drop the stale value from the URL. */
    var sortParam = new URLSearchParams(location.search).get("sort");
    var sortField = form.querySelector("[data-cx-sort]");
    if (sortParam !== null && sortField && sortParam !== sortField.value && window.history.replaceState) {
      var fixed = new URLSearchParams(location.search);
      if (sortField.value === "explore") fixed.delete("sort"); else fixed.set("sort", sortField.value);
      var rest = fixed.toString().replace(/%2C/g, ",");
      window.history.replaceState(window.history.state, "", location.pathname + (rest ? "?" + rest : "") + location.hash);
    }

    function announce() {
      var count = root.querySelector("[data-cx-count]");
      var applied = root.querySelector("[data-cx-text-filters-applied]");
      if (!live || !count) return;
      live.textContent = "";
      window.setTimeout(function () {
        live.textContent = count.textContent.replace(/\s+/g, " ").trim() + ". " + (applied ? applied.textContent : "");
      }, 50);
    }

    /* Brings the form controls in line with a freshly rendered overview (chips, paging and history change state). */
    function syncControls(doc) {
      var fresh = {};
      Array.prototype.forEach.call(doc.querySelectorAll("input[data-cx-filter]"), function (box) {
        var label = box.closest(".fides-cx-option");
        var count = label && label.querySelector("[data-cx-option-count] span");
        fresh[box.getAttribute("data-cx-filter") + ":" + box.value] = { checked: box.checked, count: count ? count.textContent : null };
      });
      checkboxes().forEach(function (box) {
        var f = fresh[box.getAttribute("data-cx-filter") + ":" + box.value];
        if (!f) return;
        box.checked = f.checked;
        var label = box.closest(".fides-cx-option");
        var count = label && label.querySelector("[data-cx-option-count] span");
        if (count && f.count !== null) count.textContent = f.count;
      });
      Array.prototype.forEach.call(form.querySelectorAll("[data-cx-group]"), function (group) {
        var dot = group.querySelector(".fides-cx-group__dot");
        if (dot) dot.hidden = !group.querySelector("input[data-cx-filter]:checked");
      });
      var badge = form.querySelector("[data-cx-active-badge]");
      var freshBadge = doc.querySelector("[data-cx-active-badge]");
      if (badge && freshBadge) {
        badge.hidden = freshBadge.hidden;
        badge.innerHTML = freshBadge.innerHTML;
      }
      var clear = form.querySelector("[data-cx-clear]");
      var freshClear = doc.querySelector("[data-cx-clear]");
      if (clear && freshClear) {
        clear.hidden = freshClear.hidden;
        clear.setAttribute("href", freshClear.getAttribute("href"));
      }
      var search = form.querySelector("#fides-cx-search-input");
      var freshSearch = doc.querySelector("#fides-cx-search-input");
      if (search && freshSearch && document.activeElement !== search) search.value = freshSearch.value;
      var sort = form.querySelector("[data-cx-sort]");
      var freshSort = doc.querySelector("[data-cx-sort]");
      if (sort && freshSort) sort.value = freshSort.value;
      var view = form.querySelector("[data-cx-view-input]");
      var freshView = doc.querySelector("[data-cx-view-input]");
      if (view && freshView) {
        view.value = freshView.value;
        view.disabled = freshView.disabled;
      }
      Array.prototype.forEach.call(form.querySelectorAll("[data-cx-view]"), function (button) {
        var f = doc.querySelector('[data-cx-view="' + button.getAttribute("data-cx-view") + '"]');
        if (f) button.setAttribute("aria-pressed", f.getAttribute("aria-pressed"));
      });
      var ids = form.querySelector("[data-cx-ids]");
      if (ids && !doc.querySelector("[data-cx-ids]")) ids.remove();
    }

    function swapRegions(doc) {
      Array.prototype.forEach.call(root.querySelectorAll("[data-cx-swap]"), function (el) {
        var fresh = doc.querySelector('[data-cx-swap="' + el.getAttribute("data-cx-swap") + '"]');
        if (!fresh) return;
        el.innerHTML = fresh.innerHTML;
        el.hidden = fresh.hidden;
      });
      try {
        index = JSON.parse(indexEl ? indexEl.textContent : "{}") || index;
      } catch (e) { /* keep the previous index */ }
      logoFallbacks(root);
    }

    /*
     * Applies the current form state without a page load: the overview is fetched as HTML, the result regions are
     * replaced and the address is updated. Only the newest request may update the page (older ones are aborted
     * and their late answers ignored), so quick successive choices never fall back to an older state.
     * opts.page: page number to show; opts.focus: element to focus after the update when focus was lost;
     * opts.scrollToResults: bring the results into view (paging).
     */
    function update(opts) {
      opts = opts || {};
      var url = targetUrl();
      if (opts.page && opts.page !== "1") url += (url.indexOf("?") === -1 ? "?" : "&") + "catalog_page=" + opts.page;
      if (!window.fetch || !window.DOMParser || !window.history.pushState) {
        window.location.assign(url);
        return;
      }
      if (url !== location.pathname + location.search && url !== location.href) window.history.pushState({ cx: 1 }, "", url);
      load(url, opts);
    }

    function load(url, opts) {
      var mine = ++seq;
      if (pending) pending.abort();
      pending = "AbortController" in window ? new AbortController() : null;
      root.setAttribute("aria-busy", "true");
      fetch(url, { credentials: "same-origin", headers: { Accept: "text/html" }, signal: pending ? pending.signal : undefined })
        .then(function (response) {
          if (!response.ok) throw new Error("HTTP " + response.status);
          return response.text();
        })
        .then(function (html) {
          if (mine !== seq) return;
          var doc = new DOMParser().parseFromString(html, "text/html");
          if (!doc.querySelector("[data-cx-overview] [data-cx-swap=\"list\"]")) throw new Error("No overview in response");
          var active = document.activeElement;
          swapRegions(doc);
          syncControls(doc);
          root.removeAttribute("aria-busy");
          pending = null;
          if ((!active || active === document.body || !root.contains(active) || !visible(active)) && opts.focus) {
            var target = typeof opts.focus === "function" ? opts.focus() : opts.focus;
            if (target && visible(target)) target.focus({ preventScroll: true });
            else root.querySelector("[data-cx-count]").focus({ preventScroll: true });
          }
          if (opts.scrollToResults) {
            var top = root.querySelector(".fides-cx-results");
            var y = top ? top.getBoundingClientRect().top : 0;
            if (y < 0) window.scrollTo({ top: window.scrollY + y - 16, behavior: "instant" });
          }
          announce();
        })
        .catch(function (error) {
          if (mine !== seq || (error && error.name === "AbortError")) return;
          window.location.assign(url);
        });
    }

    window.addEventListener("popstate", function () {
      if (location.pathname === form.getAttribute("action").split("?")[0].replace(/^https?:\/\/[^/]+/, "")) load(location.href, {});
    });

    function resetFilters(clearSearch) {
      checkboxes().forEach(function (box) {
        box.checked = false;
      });
      var ids = form.querySelector("[data-cx-ids]");
      if (ids) ids.remove();
      if (clearSearch) form.querySelector("#fides-cx-search-input").value = "";
    }

    form.addEventListener("submit", function (event) {
      event.preventDefault();
      var submitter = event.submitter;
      if (submitter && submitter.hasAttribute("data-cx-apply")) {
        closePanel(false);
        update({ focus: openBtn });
      } else {
        update({});
      }
    });

    form.addEventListener("change", function (event) {
      var target = event.target;
      if (target.matches("input[data-cx-filter]")) {
        if (panelOpen) {
          updateDraft();
          return;
        }
        if (WIDE.matches) update({});
      } else if (target.matches("[data-cx-sort]")) {
        update({});
      }
    });

    Array.prototype.forEach.call(form.querySelectorAll("[data-cx-view]"), function (button) {
      button.addEventListener("click", function () {
        var input = form.querySelector("[data-cx-view-input]");
        input.disabled = button.getAttribute("data-cx-view") !== "list";
        input.value = button.getAttribute("data-cx-view");
        Array.prototype.forEach.call(form.querySelectorAll("[data-cx-view]"), function (b) {
          b.setAttribute("aria-pressed", b === button ? "true" : "false");
        });
        update({ page: new URLSearchParams(location.search).get("catalog_page") });
      });
    });

    /* Chips, Clear, paging and the sort sheet change the form state too, so they never use a stale link. */
    root.addEventListener("click", function (event) {
      if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
      var el = event.target.closest && event.target.closest("[data-cx-chip], [data-cx-clear], [data-cx-reset], .fides-cx-pagination a, [data-cx-sort-option]");
      if (!el || !root.contains(el)) return;
      event.preventDefault();
      if (el.hasAttribute("data-cx-chip")) {
        var key = el.getAttribute("data-cx-chip");
        var items = Array.prototype.slice.call(root.querySelectorAll("[data-cx-chip]"));
        var pos = items.indexOf(el);
        var box = null;
        if (key === "connectors") {
          var ids = form.querySelector("[data-cx-ids]");
          if (ids) ids.remove();
        } else {
          var split = key.indexOf(":");
          box = form.querySelector('input[data-cx-filter="' + key.slice(0, split) + '"][value="' + key.slice(split + 1).replace(/"/g, "") + '"]');
          if (box) box.checked = false;
        }
        update({
          focus: function () {
            var left = root.querySelectorAll("[data-cx-chip]");
            if (left.length) return left[Math.min(pos, left.length - 1)];
            return box && visible(box) ? box : null;
          }
        });
      } else if (el.hasAttribute("data-cx-clear") || el.hasAttribute("data-cx-reset")) {
        resetFilters(el.hasAttribute("data-cx-reset"));
        update({ page: "1", focus: function () { return form.querySelector("input[data-cx-filter]"); } });
      } else if (el.hasAttribute("data-cx-sort-option")) {
        form.querySelector("[data-cx-sort]").value = el.getAttribute("data-cx-sort-option");
        closeSheet();
        update({ focus: sortBtn });
      } else {
        var page = new URL(el.href, location.href).searchParams.get("catalog_page") || "1";
        var rel = el.getAttribute("rel");
        update({ page: page, scrollToResults: true, focus: function () { return (rel && root.querySelector('.fides-cx-pagination a[rel="' + rel + '"]')) || root.querySelector(".fides-cx-pagination a") || root.querySelector(".fides-cx-card__link"); } });
      }
    });

    /* Phone filter panel */
    function openPanel() {
      snapshot = checkboxes().map(function (box) { return box.checked; });
      panelOpen = true;
      panel.classList.add("is-open");
      panel.setAttribute("role", "dialog");
      panel.setAttribute("aria-modal", "true");
      openBtn.setAttribute("aria-expanded", "true");
      document.documentElement.classList.add("fides-ds-scroll-locked");
      updateDraft();
      var close = panel.querySelector("[data-cx-close]");
      if (close) close.focus();
    }

    function closePanel(restore) {
      if (!panelOpen) return;
      if (restore && snapshot) {
        checkboxes().forEach(function (box, i) { box.checked = snapshot[i]; });
        updateDraft();
      }
      panelOpen = false;
      panel.classList.remove("is-open");
      panel.removeAttribute("role");
      panel.removeAttribute("aria-modal");
      openBtn.setAttribute("aria-expanded", "false");
      document.documentElement.classList.remove("fides-ds-scroll-locked");
      openBtn.focus();
    }

    if (openBtn && panel) {
      openBtn.addEventListener("click", openPanel);
      panel.querySelector("[data-cx-close]").addEventListener("click", function () { closePanel(true); });
      var clearDraft = panel.querySelector("[data-cx-clear-draft]");
      if (clearDraft) {
        clearDraft.addEventListener("click", function () {
          checkboxes().forEach(function (box) {
            box.checked = false;
          });
          updateDraft();
        });
      }
      panel.addEventListener("keydown", function (event) {
        if (!panelOpen) return;
        if (event.key === "Escape") {
          event.preventDefault();
          closePanel(true);
        } else {
          trapFocus(panel, event);
        }
      });
      WIDE.addEventListener("change", function () {
        if (WIDE.matches) closePanel(true);
      });
    }

    /* Sort sheet */
    var sheet = root.querySelector("[data-cx-sort-sheet]");
    var sortBtn = root.querySelector("[data-cx-sort-open]");
    function closeSheet() {
      if (!sheet || sheet.hidden) return;
      sheet.hidden = true;
      sortBtn.setAttribute("aria-expanded", "false");
      document.documentElement.classList.remove("fides-ds-scroll-locked");
      sortBtn.focus();
    }
    if (sheet && sortBtn) {
      sortBtn.addEventListener("click", function () {
        sheet.hidden = false;
        sortBtn.setAttribute("aria-expanded", "true");
        document.documentElement.classList.add("fides-ds-scroll-locked");
        var current = sheet.querySelector('[aria-current="true"]') || sheet.querySelector("a");
        if (current) current.focus();
      });
      sheet.querySelector("[data-cx-sort-close]").addEventListener("click", closeSheet);
      sheet.addEventListener("click", function (event) {
        if (event.target === sheet) closeSheet();
      });
      sheet.addEventListener("keydown", function (event) {
        if (event.key === "Escape") {
          event.preventDefault();
          closeSheet();
        } else {
          trapFocus(sheet, event);
        }
      });
    }

    /* Back from a record returns to this exact overview state */
    root.addEventListener("click", function (event) {
      var link = event.target.closest && event.target.closest(".fides-cx-card__link");
      var card = link && link.closest("[data-connector-id]");
      if (card && window.FidesDS && window.FidesDS.rememberReturn) {
        window.FidesDS.rememberReturn("connector", card.getAttribute("data-connector-id"), window.location.href, event.detail === 0);
      }
    });
  }

  /* ---------- Record page: the section link of the section in view is marked current ---------- */

  function initTabs(root) {
    var nav = root.querySelector("[data-cx-tabs]");
    if (!nav || !("IntersectionObserver" in window)) return;
    var links = Array.prototype.slice.call(nav.querySelectorAll('a[href^="#"]'));
    function mark(id) {
      links.forEach(function (link) {
        if (link.getAttribute("href") === "#" + id) link.setAttribute("aria-current", "true");
        else link.removeAttribute("aria-current");
      });
    }
    var observer = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) mark(entry.target.id);
      });
    }, { rootMargin: "-20% 0px -70% 0px" });
    links.forEach(function (link) {
      var target = document.getElementById(link.getAttribute("href").slice(1));
      if (target) observer.observe(target);
      link.addEventListener("click", function () { mark(link.getAttribute("href").slice(1)); });
    });
  }

  /**
   * Record description: from 1024px it is clamped so the text column (description + integrations) ends level with the
   * media area; below that to about ten lines. "Show more" reveals the full text, "Show less" clamps it again. A text
   * that fits gets no button. Re-measured on resize; while expanded nothing is clamped.
   */
  function initDescription(root) {
    var box = root.querySelector("[data-cx-desc]");
    if (!box) return;
    var body = box.querySelector(".fides-cx-desc__body");
    var toggle = box.querySelector("[data-cx-desc-toggle]");
    var expanded = false;
    function limit() {
      if (!WIDE.matches) return Math.round(parseFloat(getComputedStyle(body).lineHeight) * 10) || 250;
      var media = root.querySelector(".fides-cx-about .fides-cx-media");
      var integrations = root.querySelector(".fides-cx-about__text .fides-cx-integrations");
      if (!media) return 400;
      var gap = parseFloat(getComputedStyle(box.parentElement).rowGap) || 0;
      var used = integrations ? integrations.offsetHeight + gap : 0;
      return Math.max(160, media.offsetHeight - used - 46);
    }
    function apply() {
      body.style.maxHeight = "";
      body.classList.remove("is-clamped");
      var max = limit();
      var overflows = body.scrollHeight > max + 8;
      toggle.hidden = !overflows;
      if (!overflows) { expanded = false; return; }
      toggle.setAttribute("aria-expanded", expanded ? "true" : "false");
      toggle.querySelector("[data-cx-desc-more]").hidden = expanded;
      toggle.querySelector("[data-cx-desc-less]").hidden = !expanded;
      if (!expanded) {
        body.style.maxHeight = max + "px";
        body.classList.add("is-clamped");
      }
    }
    toggle.addEventListener("click", function () {
      expanded = !expanded;
      apply();
      if (!expanded && box.getBoundingClientRect().top < 0) box.scrollIntoView({ block: "start", behavior: "instant" });
    });
    var timer = 0;
    window.addEventListener("resize", function () { clearTimeout(timer); timer = setTimeout(apply, 120); });
    window.addEventListener("load", apply);
    apply();
  }

  onReady(function () {
    Array.prototype.forEach.call(document.querySelectorAll(".fides-cx"), function (root) {
      logoFallbacks(root);
      if (root.hasAttribute("data-cx-overview")) initOverview(root);
      else { initTabs(root); initDescription(root); }
    });
  });
})();
