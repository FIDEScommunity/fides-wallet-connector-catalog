/**
 * Wallet connector overview and record page (design pilot, styleguide v3).
 *
 * The overview is a server-rendered GET form. This script only improves it:
 *  - 1024px and wider: a sidebar choice, the sort select or the view toggle submits at once; after the reload the
 *    focus returns to the control that was used and the result count is announced.
 *  - Below 1024px: the sidebar is a modal filter panel with draft choices. "Show N results" applies them, Close and
 *    Escape restore the choices from before opening, "Clear all" goes back to the default EUDI filter. N and the
 *    option counts are computed from the embedded index with the same rules as the server.
 *  - The "Sort by" sheet (phone) and the logo fallback.
 * Catalog-agnostic apart from the "cx" class prefix and the "connector" return key.
 */
(function () {
  "use strict";

  var WIDE = window.matchMedia("(min-width: 1024px)");
  var STORE = "fides-cx-after-submit";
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

    /* keepPage: the view toggle does not change the results, so it stays on the current page. */
    function go(focusKey, keepPage) {
      try {
        sessionStorage.setItem(STORE, JSON.stringify({ focus: focusKey || "", path: location.pathname }));
      } catch (e) { /* storage blocked: no focus restore */ }
      var url = targetUrl();
      var page = keepPage ? new URLSearchParams(location.search).get("catalog_page") : null;
      if (page && /^\d+$/.test(page) && page !== "1") url += (url.indexOf("?") === -1 ? "?" : "&") + "catalog_page=" + page;
      window.location.assign(url);
    }

    form.addEventListener("submit", function (event) {
      event.preventDefault();
      var submitter = event.submitter;
      go(submitter && submitter.hasAttribute("data-cx-apply") ? "open" : document.activeElement && document.activeElement.id === "fides-cx-search-input" ? "#fides-cx-search-input" : "");
    });

    form.addEventListener("change", function (event) {
      var target = event.target;
      if (target.matches("input[data-cx-filter]")) {
        if (panelOpen) {
          updateDraft();
          return;
        }
        if (WIDE.matches) go("filter:" + target.getAttribute("data-cx-filter") + ":" + target.value);
      } else if (target.matches("[data-cx-sort]")) {
        go("#fides-cx-sort-select");
      }
    });

    Array.prototype.forEach.call(form.querySelectorAll("[data-cx-view]"), function (button) {
      button.addEventListener("click", function () {
        var input = form.querySelector("[data-cx-view-input]");
        input.disabled = button.getAttribute("data-cx-view") !== "list";
        input.value = button.getAttribute("data-cx-view");
        go("view:" + button.getAttribute("data-cx-view"), true);
      });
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
            box.checked = box.getAttribute("data-cx-filter") === "eudi" && box.value === "eudi";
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

    /* After a reload caused by a choice: focus that control again and announce the result count */
    var after = null;
    try {
      after = JSON.parse(sessionStorage.getItem(STORE) || "null");
      sessionStorage.removeItem(STORE);
    } catch (e) { after = null; }
    if (after && after.path === location.pathname) {
      var focusEl = null;
      if (after.focus.indexOf("filter:") === 0) {
        var parts = after.focus.split(":");
        focusEl = form.querySelector('input[data-cx-filter="' + parts[1] + '"][value="' + parts.slice(2).join(":").replace(/"/g, "") + '"]');
      } else if (after.focus.indexOf("view:") === 0) {
        focusEl = form.querySelector('[data-cx-view="' + after.focus.slice(5) + '"]');
      } else if (after.focus.charAt(0) === "#") {
        focusEl = document.querySelector(after.focus);
      }
      if (!focusEl || !visible(focusEl)) focusEl = root.querySelector("[data-cx-count]");
      if (focusEl) focusEl.focus({ preventScroll: focusEl.matches("[data-cx-count]") ? false : true });
      var count = root.querySelector("[data-cx-count]");
      if (live && count) {
        var applied = root.querySelector("[data-cx-text-filters-applied]");
        window.setTimeout(function () {
          live.textContent = count.textContent.replace(/\s+/g, " ").trim() + ". " + (applied ? applied.textContent : "");
        }, 150);
      }
    }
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

  onReady(function () {
    Array.prototype.forEach.call(document.querySelectorAll(".fides-cx"), function (root) {
      logoFallbacks(root);
      if (root.hasAttribute("data-cx-overview")) initOverview(root);
      else initTabs(root);
    });
  });
})();
