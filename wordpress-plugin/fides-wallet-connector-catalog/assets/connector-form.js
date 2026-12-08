/**
 * FIDES Wallet Connector Catalog - submit / update form.
 *
 * Mirrors the Wallet Catalog form (wallet-form.js): same markup, class names, lookups,
 * validation UX and REST contract (fides-catalog/v1/submissions/<type>). Only the
 * connector-specific fields and conditional rules differ. Conditional rules live in
 * connector-form-rules.js (FidesConnectorFormRules).
 */
(function () {
  const config = window.FIDES_WALLET_CONNECTOR_FORM_CONFIG || {};
  const Rules = window.FidesConnectorFormRules;
  const mode = config.mode === "update" ? "update" : "create";
  const root =
    document.getElementById(
      mode === "update" ? "fides-connector-update-form-root" : "fides-connector-submit-form-root"
    ) || document.querySelector(".fides-connector-submission-root");
  if (!root || !Rules) return;

  const SUBMISSION_TYPE = "wallet-connector";
  const apiBase = String(config.apiBase || "").replace(/\/$/, "");
  const restNonce = String(config.restNonce || "").trim();
  const contactEmail = String(config.contactEmail || "").trim();
  const fieldHelp = config.fieldHelp && typeof config.fieldHelp === "object" ? config.fieldHelp : {};
  const enums = config.enums && typeof config.enums === "object" ? config.enums : {};
  const enumLabels = config.enumLabels && typeof config.enumLabels === "object" ? config.enumLabels : {};
  const limits = config.limits && typeof config.limits === "object" ? config.limits : {};
  const sectionIntro = String(config.sectionIntro || "").trim();
  const VOCABULARY_URL = config.vocabularyUrl ? String(config.vocabularyUrl) : "";
  const VOCABULARY_FALLBACK_URL = config.vocabularyFallbackUrl ? String(config.vocabularyFallbackUrl) : "";
  const WALLET_CATALOG_URL = config.walletCatalogUrl ? String(config.walletCatalogUrl) : "";
  let vocabulary = null;
  let wallets = Array.isArray(config.wallets) ? config.wallets.slice() : [];

  const FORM_FIELD_TO_VOCAB = {
    connectorFunctions: "capabilities",
    deploymentModels: "deploymentModel",
    managedService: "managedService",
    license: "license",
    vcFormat: "vcFormat",
    issuanceProtocols: "issuanceProtocol",
    presentationProtocols: "presentationProtocol",
    interoperabilityProfiles: "interopProfile",
    credentialStatusMethods: "credentialStatus",
    backendIntegrations: "backendIntegrations",
    frontendIntegrations: "frontendIntegrations",
    eidasRoles: "eidasRoles",
  };

  /** Map form option values to vocabulary.json term keys (when they differ). */
  const FORM_OPTION_TO_VOCAB = {
    capabilities: { issuer: "issuer", verifier: "verifier" },
    issuanceProtocol: {
      OpenID4VCI: "OpenID4VCI",
      "DIDComm Issue Credential v2": "DIDComm v2",
      "DIDComm Issue Credential v1": "DIDComm v1",
    },
    presentationProtocol: {
      "DIDComm Present Proof v2": "DIDComm v2",
    },
    credentialStatus: {
      "JWT Validity": "jwtValidity",
      "IETF Token Status List": "ietfTokenStatusList",
      "PKI Cert Validity": "pkiCertValidity",
    },
    deploymentModel: {
      saas: "SaaS",
      on_premises: "On-premises",
      hybrid: "Hybrid deployment",
    },
    license: {
      proprietary: "proprietary",
    },
    backendIntegrations: {
      oidc_oauth2: "OIDC / OAuth 2.0",
      saml2: "SAML 2.0",
      rest_api: "REST API",
      webhooks: "Webhooks",
      server_sdk: "Server SDK",
    },
    frontendIntegrations: {
      hosted_ui_redirect: "Hosted UI (redirect)",
      headless_api: "Headless API",
      frontend_sdk: "Frontend SDK",
      web_component: "Web component",
    },
    eidasRoles: {
      rp_intermediary: "Intermediary",
      eaa_provider: "EAA Provider",
      qeaa_provider: "QEAA Provider",
    },
  };

  let selectedConnectorId = mode === "update" ? String(config.preselectConnectorId || "").trim() : "";
  let selectedConnectorLabel = "";
  let selectedOrgId = "";
  let selectedOrgLabel = "";
  let orgHasQeaa = null;
  let compatSelected = [];
  const playgroundRowsState = [{ url: "" }];
  const imageRowsState = [{ url: "" }];
  const videoRowsState = [{ url: "" }];

  /* ---------------------------------------------- Community / Pro listing tier
   * Mirrors the Wallet Catalog form: Community listings lock the Pro fields and cap the description;
   * the server enforces the same rules (Fides_Wallet_Connector_Catalog_Tier). */

  let planTier =
    config.planTier && typeof config.planTier === "object"
      ? { ...config.planTier }
      : { tierUiEnabled: false, tier: "Community", isPro: false, hasFullListing: false, plansUrl: "/plans/", descriptionMaxLength: 2000 };

  function tierUiEnabled() {
    return planTier.tierUiEnabled === true;
  }

  function fullListingFieldsEnabled() {
    return !tierUiEnabled() || !!planTier.isPro || !!planTier.hasFullListing;
  }

  /** Connector fields that correspond to the wallet Pro fields (website, documentation, repository). */
  const CONNECTOR_PRO_FIELD_IDS = [
    "fides-connector-website",
    "fides-connector-documentation",
    "fides-connector-repository",
    "fides-connector-pricing",
  ];

  function proBadgeHtml() {
    if (!!planTier.isPro || planTier.tier === "Pro") {
      return '<span class="fides-pro-plan-badge fides-pro-plan-badge--label">Pro plan</span>';
    }
    if (fullListingFieldsEnabled()) {
      return '<span class="fides-pro-plan-badge fides-pro-plan-badge--label">Full listing</span>';
    }
    const url = String(planTier.plansUrl || "/plans/");
    return `<a href="${escapeHtml(url)}" class="fides-pro-plan-badge" target="_blank" rel="noopener">Pro plan</a>`;
  }

  function labelWithProIfNeeded(labelText, isProField) {
    if (!tierUiEnabled() || !isProField) return labelText;
    return `${labelText} ${proBadgeHtml()}`;
  }

  function updateProFieldLabels() {
    root.querySelectorAll("[data-pro-label]").forEach((el) => {
      const text = el.getAttribute("data-pro-label");
      if (text) el.innerHTML = labelWithProIfNeeded(text, true);
    });
  }

  async function refreshPlanTier(orgId) {
    const id = String(orgId || "").trim();
    if (!id || !apiBase) {
      planTier = {
        tierUiEnabled: planTier.tierUiEnabled,
        tier: "Community",
        isPro: false,
        hasFullListing: false,
        plansUrl: planTier.plansUrl || "/plans/",
        descriptionMaxLength: 200,
      };
      applyTierFieldState();
      return;
    }
    const headers = {};
    if (restNonce) headers["X-WP-Nonce"] = restNonce;
    try {
      const response = await fetch(`${apiBase}/org-tier?orgId=${encodeURIComponent(id)}`, {
        credentials: "same-origin",
        headers,
      });
      const json = await response.json().catch(() => ({}));
      if (response.ok && json && typeof json === "object") {
        planTier = { ...planTier, ...json };
      }
    } catch (_err) {
      /* keep current tier */
    }
    applyTierFieldState();
  }

  const CONNECTOR_DESC_MAX_COMMUNITY = 200;
  const CONNECTOR_DESC_MAX_PRO = 2000;

  function connectorDescriptionMaxLength() {
    if (!tierUiEnabled()) {
      return CONNECTOR_DESC_MAX_PRO;
    }
    const fromConfig = Number(planTier.descriptionMaxLength);
    if (fromConfig > 0) {
      return fromConfig;
    }
    return fullListingFieldsEnabled() ? CONNECTOR_DESC_MAX_PRO : CONNECTOR_DESC_MAX_COMMUNITY;
  }

  function updateDescriptionLimitUi() {
    const maxLen = connectorDescriptionMaxLength();
    const hasFullListing = fullListingFieldsEnabled();
    const descEl = root.querySelector("#fides-connector-description");
    const labelEl = root.querySelector("#fides-connector-description-label");
    const noticeEl = root.querySelector("#fides-connector-description-limit-notice");
    if (descEl) descEl.maxLength = maxLen;
    if (labelEl) {
      labelEl.textContent = "Description *";
    }
    if (noticeEl) {
      const plansUrl = escapeHtml(String(planTier.plansUrl || "/plans/"));
      if (hasFullListing) {
        noticeEl.textContent = `You can use up to ${CONNECTOR_DESC_MAX_PRO.toLocaleString("en-US")} characters in the published catalog description.`;
      } else {
        noticeEl.innerHTML = `Community plan: maximum ${CONNECTOR_DESC_MAX_COMMUNITY} characters in the catalog. <a href="${plansUrl}" target="_blank" rel="noopener">Pro plan</a> allows up to ${CONNECTOR_DESC_MAX_PRO.toLocaleString("en-US")} characters.`;
      }
    }
    updateDescriptionCounter();
  }

  function updatePlanTierBadgeEl(badge, visible) {
    if (!badge) return;
    if (!tierUiEnabled() || !visible) {
      badge.hidden = true;
      badge.textContent = "";
      return;
    }
    const isPro = !!planTier.isPro;
    const hasFullListing = fullListingFieldsEnabled();
    badge.hidden = false;
    badge.textContent = isPro ? "Pro plan" : hasFullListing ? "Full Community listing" : "Community plan";
    badge.className = `fides-update-banner-plan ${isPro ? "fides-pro-plan-badge" : "fides-free-plan-badge"}`;
    badge.title = isPro
      ? "This organization has a linked Pro account. Extended connector catalog fields are enabled."
      : hasFullListing
        ? "This Community listing includes all connector catalog fields."
        : "Community plan limits apply to fields published in the catalog.";
  }

  function updatePlanTierBanner() {
    updatePlanTierBadgeEl(
      root.querySelector("#fides-connector-update-plan-tier-badge"),
      mode === "update" && Boolean(selectedConnectorId) && Boolean(selectedOrgId)
    );
    updatePlanTierBadgeEl(
      root.querySelector("#fides-connector-org-plan-tier-badge"),
      mode === "create" && Boolean(selectedOrgId)
    );
  }

  function applyTierFieldState() {
    const hasFullListing = fullListingFieldsEnabled();
    CONNECTOR_PRO_FIELD_IDS.forEach((fieldId) => {
      const el = root.querySelector(`#${fieldId}`);
      if (!el) return;
      el.disabled = !hasFullListing;
      el.readOnly = !hasFullListing;
      el.classList.toggle("fides-input-pro-locked", !hasFullListing);
      const row = el.closest(".fides-form-row");
      if (row) row.classList.toggle("fides-form-row--pro-locked", !hasFullListing);
    });
    root.querySelectorAll(".fides-form-section--pro-tier").forEach((section) => {
      section.classList.toggle("fides-form-section--pro-locked", !hasFullListing);
    });
    const mediaSection = root.querySelector(".fides-connector-media-section");
    if (mediaSection) {
      mediaSection.querySelectorAll("input, button").forEach((el) => {
        el.disabled = !hasFullListing;
      });
    }
    updateLicenseOtherVisibility();
    updateDescriptionLimitUi();
    updatePlanTierBanner();
    updateProFieldLabels();
  }

  function escapeHtml(value) {
    return String(value)
      .replaceAll("&", "&amp;")
      .replaceAll("<", "&lt;")
      .replaceAll(">", "&gt;")
      .replaceAll('"', "&quot;")
      .replaceAll("'", "&#039;");
  }

  function helpText(key) {
    const text = fieldHelp[key];
    return typeof text === "string" ? text.trim() : "";
  }

  function helpHtml(key) {
    const text = helpText(key);
    return text ? `<p class="fides-help">${escapeHtml(text)}</p>` : "";
  }

  function slugify(text) {
    return String(text || "")
      .toLowerCase()
      .trim()
      .replace(/['"]/g, "")
      .replace(/[^a-z0-9]+/g, "-")
      .replace(/^-+|-+$/g, "")
      .slice(0, 80);
  }

  function setHidden(el, hidden) {
    if (!el) return;
    el.hidden = hidden;
    el.setAttribute("aria-hidden", hidden ? "true" : "false");
    el.classList.toggle("is-hidden", hidden);
  }

  function enumList(key) {
    return Array.isArray(enums[key]) ? enums[key] : [];
  }

  function enumLabelList(key) {
    const labels = enumLabels[key];
    return labels && typeof labels === "object" ? labels : {};
  }

  function enumDisplayLabel(fieldKey, value) {
    const labels = enumLabelList(fieldKey);
    return labels[value] || value;
  }

  function checkboxGroupHtml(name, values, labels) {
    const labelMap = labels && typeof labels === "object" ? labels : {};
    return values
      .map((value) => {
        const display = labelMap[value] || value;
        return `
        <label class="fides-form-choice">
          <input type="checkbox" name="${escapeHtml(name)}" value="${escapeHtml(value)}" data-field="${escapeHtml(name)}" />
          <span>${escapeHtml(display)}</span>
        </label>`;
      })
      .join("");
  }

  function labeledSelectOptionsHtml(values, labelMap, selected) {
    const labels = labelMap && typeof labelMap === "object" ? labelMap : {};
    return values
      .map((value) => {
        const sel = String(selected || "") === value ? " selected" : "";
        const label = labels[value] || value;
        return `<option value="${escapeHtml(value)}"${sel}>${escapeHtml(label)}</option>`;
      })
      .join("");
  }

  function submissionItemUrl(connectorId) {
    const id = String(connectorId || "").trim();
    if (!/^[a-z0-9-]+$/.test(id)) return "";
    return `${apiBase}/submissions/${SUBMISSION_TYPE}/${encodeURIComponent(id)}`;
  }

  const overviewUrl = String(config.overviewUrl || "").trim();
  const listingUrlBase = String(config.listingUrlBase || "").trim();
  /** Update opened from a record page (?connector=): Back and Cancel return to that record. */
  const enteredFromRecord = mode === "update" && Boolean(selectedConnectorId);

  function recordUrl(connectorId) {
    const id = String(connectorId || "").trim();
    return listingUrlBase && /^[a-z0-9-]+$/.test(id) ? `${listingUrlBase}${encodeURIComponent(id)}/` : "";
  }

  /** Collapsible form section; `<details>` keeps its values when closed and exposes open/closed to assistive tech. */
  function formSection(key, title, summary, bodyHtml, options) {
    const opts = options || {};
    return `
      <details class="fides-form-section fides-form-accordion fides-cxf-section${opts.extraClass ? ` ${opts.extraClass}` : ""}" id="fides-cxf-section-${key}" data-cxf-section="${key}"${opts.open ? " open" : ""}>
        <summary class="fides-form-accordion-summary fides-cxf-section__summary">
          <span class="fides-cxf-section__heading">
            <span class="fides-form-section-title fides-cxf-section__title" id="fides-cxf-section-${key}-title"${opts.proLabel ? ` data-pro-label="${escapeHtml(title)}"` : ""}>${opts.proLabel ? labelWithProIfNeeded(title, true) : escapeHtml(title)}</span>
            <span class="fides-cxf-section__summary-text">${escapeHtml(summary)}</span>
          </span>
          <span class="fides-form-accordion-chevron" aria-hidden="true"></span>
        </summary>
        <div class="fides-form-accordion-panel fides-cxf-section__panel">
          ${bodyHtml}
        </div>
      </details>`;
  }

  function formOrgPickerHtml() {
    return `
        <div id="fides-connector-org-picker" class="fides-form-section-body fides-org-update-picker-body">
          <div id="fides-connector-org-search-block" class="fides-linked-field">
            <label for="fides-connector-org-search">Organization *</label>
            ${helpHtml("orgSearch")}
            <div class="fides-linked-inputs">
              <input id="fides-connector-org-search" type="text" autocomplete="off" placeholder="Start typing organization name…" />
            </div>
            <div class="fides-lookup-panel">
              <p id="fides-connector-org-hint" class="fides-lookup-hint" hidden></p>
              <ul id="fides-connector-org-results" class="fides-lookup-results" role="listbox" aria-label="Organization search results"></ul>
            </div>
          </div>
          <div id="fides-connector-org-banner" class="fides-update-banner-row" hidden>
            <div class="fides-update-banner">
              <span class="fides-update-banner-label">Organization:</span>
              <strong id="fides-connector-org-name"></strong>
              <code id="fides-connector-org-id-display"></code>
              <span id="fides-connector-org-plan-tier-badge" class="fides-update-banner-plan" hidden></span>
            </div>
            <button type="button" class="fides-secondary-btn" id="fides-connector-org-change">Choose different</button>
          </div>
        </div>`;
  }

  function choiceRowHtml(fieldKey, rowKey, label, extra) {
    const vocab = FORM_FIELD_TO_VOCAB[fieldKey] ? ` data-vocab-field="${escapeHtml(fieldKey)}"` : "";
    return `
            <div class="fides-form-row"${vocab} data-row="${escapeHtml(rowKey || fieldKey)}"${extra || ""}>
              <span class="fides-form-label" id="fides-connector-${escapeHtml(fieldKey)}-label">${escapeHtml(label)}</span>
              ${helpHtml(fieldKey)}
              <div class="fides-form-choices" role="group" aria-labelledby="fides-connector-${escapeHtml(fieldKey)}-label">
                ${checkboxGroupHtml(fieldKey, enumList(fieldKey), enumLabelList(fieldKey))}
              </div>
            </div>`;
  }

  /** Media (Pro): same fields as the Wallet Catalog form (cover images with upload + demo videos). */
  function formMediaSectionHtml() {
    return `
        <section class="fides-form-section fides-form-section--pro-tier fides-connector-media-section" aria-labelledby="fides-connector-media-section-title">
          <h3 id="fides-connector-media-section-title" class="fides-cxf-visually-hidden">Media</h3>
          <p class="fides-form-section-intro">Visuals shown on your public connector listing — add cover images and optional demo videos.</p>
          <div class="fides-form-section-body fides-media-section-body">
            <div class="fides-form-grid fides-media-grid">
              <div class="fides-media-col">
                <label>Cover images</label>
                <p class="fides-help fides-media-col-help">${escapeHtml(helpText("mediaImages") || "Screenshot or product image URLs.")}</p>
                <div id="fides-connector-image-rows" class="fides-media-rows" aria-live="polite"></div>
              </div>
              <div class="fides-media-col">
                <label>Demo videos</label>
                <p class="fides-help fides-media-col-help">${escapeHtml(helpText("mediaVideos") || "YouTube or Vimeo links to demos.")}</p>
                <div id="fides-connector-video-rows" class="fides-media-rows" aria-live="polite"></div>
              </div>
            </div>
            <p id="fides-connector-image-upload-status" class="fides-lookup-hint" hidden></p>
          </div>
        </section>`;
  }

  /** Overview: name, id, description, links, and playground (shown once the organization or connector is chosen). */
  function formCoreFieldsHtml() {
    return `
      <div class="fides-form-section-body fides-connector-fields" hidden>
        <div class="fides-form-grid fides-form-grid-pair">
          <div class="fides-form-row" data-row="name">
            <label for="fides-connector-name">Connector name *</label>
            ${helpHtml("name")}
            <input id="fides-connector-name" name="name" type="text" required maxlength="${Number(limits.name) || 150}" />
          </div>
          <div class="fides-form-row" data-row="id">
            <label for="fides-connector-id">Connector id *</label>
            ${helpHtml("id")}
            <input id="fides-connector-id" name="id" type="text" required maxlength="80" pattern="[a-z0-9-]+" ${mode === "update" ? "readonly aria-readonly=\"true\"" : ""} />
          </div>
        </div>
        <div class="fides-form-row" data-row="description">
          <label for="fides-connector-description" id="fides-connector-description-label">Description *</label>
          ${helpHtml("description")}
          <textarea id="fides-connector-description" name="description" required maxlength="${Number(limits.description) || 2000}" placeholder="Short description of the connector and the credential flows it supports."></textarea>
          <div class="fides-field-meta">
            <p class="fides-description-limit-notice fides-pro-field-notice" id="fides-connector-description-limit-notice"></p>
            <p class="fides-description-counter" id="fides-connector-description-counter" aria-live="polite"></p>
          </div>
        </div>
        <div class="fides-form-grid fides-form-grid-pair">
          <div class="fides-form-row" data-row="logo">
            <label for="fides-connector-logo">Logo URL</label>
            ${helpHtml("logo")}
            <input id="fides-connector-logo" name="logo" type="url" placeholder="https://…/logo.png" />
          </div>
          <div class="fides-form-row" data-row="website">
            <label for="fides-connector-website" data-pro-label="Website">${labelWithProIfNeeded("Website", true)}</label>
            ${helpHtml("website")}
            <input id="fides-connector-website" name="website" type="url" placeholder="https://…" />
          </div>
        </div>
        <div class="fides-form-grid fides-form-grid-pair">
          <div class="fides-form-row" data-row="documentation">
            <label for="fides-connector-documentation" data-pro-label="Documentation URL">${labelWithProIfNeeded("Documentation URL", true)}</label>
            ${helpHtml("documentation")}
            <input id="fides-connector-documentation" name="documentation" type="url" placeholder="https://…" />
          </div>
          <div class="fides-form-row" data-row="repository">
            <label for="fides-connector-repository" data-pro-label="Repository URL">${labelWithProIfNeeded("Repository URL", true)}</label>
            ${helpHtml("repository")}
            <input id="fides-connector-repository" name="repository" type="url" placeholder="https://github.com/…" />
          </div>
        </div>
        <div class="fides-form-row" data-row="playgroundUrls">
          <label>Playground URLs</label>
          ${helpHtml("playgroundUrls")}
          <div id="fides-connector-playground-rows" class="fides-media-rows" aria-live="polite"></div>
        </div>
        <input type="hidden" id="fides-connector-org-id" name="orgId" value="" />
      </div>
    `;
  }

  function formOptionalSectionsHtml() {
    return `
        ${formSection("media", "Media", "Cover images and demo videos", formMediaSectionHtml(), { proLabel: true })}
        ${formSection(
          "capabilities",
          "Capabilities",
          "Issuer, verifier and eIDAS roles",
          `
          <div class="fides-form-section-body">
            ${choiceRowHtml("connectorFunctions", "connectorFunctions", "Connector functions *")}
            <div class="fides-connector-eidas-section">
              <p class="fides-form-section-intro">Optional roles the provider fulfils with this connector. Roles appear for the selected functions and need their prerequisites.</p>
              <div class="fides-form-row" data-row="eidasRoles" data-vocab-field="eidasRoles">
                <span class="fides-form-label" id="fides-connector-eidasRoles-label">eIDAS roles</span>
                ${helpHtml("eidasRoles")}
                <div class="fides-form-choices fides-connector-eidas-roles" id="fides-connector-eidas-roles" role="group" aria-labelledby="fides-connector-eidasRoles-label"></div>
              </div>
            </div>
          </div>`,
        )}
        ${formSection(
          "integrations",
          "Integrations",
          "Backend and frontend integration options",
          `
          <p class="fides-form-section-intro">How applications integrate with the connector.</p>
          <div class="fides-form-section-body fides-cxf-columns">
            ${choiceRowHtml("backendIntegrations", "backendIntegrations", "Backend integrations *")}
            ${choiceRowHtml("frontendIntegrations", "frontendIntegrations", "Frontend integrations")}
          </div>`
        )}
        ${formSection(
          "specifications",
          "Specifications",
          "Formats, protocols, deployment, license and pricing",
          `
          <p class="fides-form-section-intro">Credential formats and protocols. Issuance protocols apply to issuer connectors, presentation protocols to verifier connectors.</p>
          <div class="fides-form-section-body">
            ${choiceRowHtml("vcFormat", "vcFormat", "VC formats *")}
            ${choiceRowHtml("issuanceProtocols", "issuanceProtocols", "Issuance protocols *", ' data-protocol-group="issuance"')}
            ${choiceRowHtml("presentationProtocols", "presentationProtocols", "Presentation protocols *", ' data-protocol-group="presentation"')}
            ${choiceRowHtml("interoperabilityProfiles", "interoperabilityProfiles", "Interop profiles")}
            ${choiceRowHtml("credentialStatusMethods", "credentialStatusMethods", "Credential status")}
            <div class="fides-form-grid fides-form-grid-pair fides-form-grid-pair--aligned">
              <div class="fides-form-row" data-row="deploymentModel" data-vocab-field="deploymentModels">
                <span class="fides-form-label" id="fides-connector-deploymentModels-label">Deployment model *</span>
                ${helpHtml("deploymentModels")}
                <div class="fides-form-choices" role="group" aria-labelledby="fides-connector-deploymentModels-label">
                  ${checkboxGroupHtml("deploymentModels", ["saas", "on_premises"], { saas: "Hosted (SaaS)", on_premises: "On-premises" })}
                </div>
              </div>
              <div class="fides-form-row" data-row="managedService" data-vocab-field="managedService" id="fides-connector-managed-service-row" hidden>
                <span class="fides-form-label" id="fides-connector-managedService-label">Managed service</span>
                ${helpHtml("managedService")}
                <div class="fides-form-choices fides-form-choices--single" role="group" aria-labelledby="fides-connector-managedService-label">
                  <label class="fides-form-choice">
                    <input type="checkbox" name="managedService" value="1" data-field="managedService" />
                    <span>The provider runs issuance and/or verification on behalf of the customer</span>
                  </label>
                </div>
              </div>
            </div>
            <div class="fides-form-grid fides-form-grid-pair">
              <div class="fides-form-row" data-row="license" data-vocab-field="license">
                <label for="fides-connector-license">License *</label>
                ${helpHtml("license")}
                <select id="fides-connector-license" name="license" required>
                  <option value="">—</option>
                  ${labeledSelectOptionsHtml(enumList("license"), enumLabelList("license"), "")}
                </select>
              </div>
              <div class="fides-form-row" id="fides-connector-license-other-row" data-row="licenseOther">
                <label for="fides-connector-license-other">License (other)</label>
                ${helpHtml("licenseOther")}
                <input id="fides-connector-license-other" name="licenseOther" type="text" maxlength="${Number(limits.licenseOther) || 100}" placeholder="Custom license name" disabled />
              </div>
            </div>
            <div class="fides-form-row fides-form-section--pro-tier" data-row="pricing">
              <label for="fides-connector-pricing" data-pro-label="Pricing">${labelWithProIfNeeded("Pricing", true)}</label>
              ${helpHtml("pricing")}
              <textarea id="fides-connector-pricing" name="pricing" rows="3" maxlength="${Number(limits.pricing) || 1000}" placeholder="e.g. Free for citizens. Enterprise pricing on request."></textarea>
            </div>
          </div>`
        )}
        ${formSection(
          "wallets",
          "Compatible wallets",
          "Business wallet and personal wallets from the Wallet Catalog",
          `
          <div class="fides-form-section-body">
            <div class="fides-form-row" data-row="walletRef" hidden>
              <label for="fides-connector-wallet-ref">Business wallet</label>
              ${helpHtml("walletRef")}
              <select id="fides-connector-wallet-ref" name="walletRef"></select>
              <p id="fides-connector-wallet-ref-hint" class="fides-help" hidden></p>
            </div>
            <div class="fides-form-row fides-linked-field" data-row="walletCompatibility">
              <label for="fides-connector-compat-search">Personal wallets</label>
              ${helpHtml("walletCompatibility")}
              <div class="fides-linked-inputs">
                <input id="fides-connector-compat-search" type="text" autocomplete="off" placeholder="Search personal wallets by name…" />
              </div>
              <div class="fides-lookup-panel">
                <p id="fides-connector-compat-hint" class="fides-lookup-hint" hidden></p>
                <ul id="fides-connector-compat-results" class="fides-lookup-results" role="listbox" aria-label="Personal wallet search results"></ul>
              </div>
              <div id="fides-connector-compat-chips" class="fides-chip-list" aria-live="polite"></div>
            </div>
          </div>`
        )}
    `;
  }

  const NAV = [
    ["overview", "Overview"],
    ["media", "Media"],
    ["capabilities", "Capabilities"],
    ["integrations", "Integrations"],
    ["specifications", "Specifications"],
    ["wallets", "Compatible wallets"],
  ];
  const pageTitle = mode === "update" ? "Update wallet connector" : "Add a wallet connector";
  const pageLead = mode === "update"
    ? "Propose changes to an existing catalog listing. Every change is reviewed before publication."
    : "Submit a new connector for review before it appears in the catalog.";
  const backHref = enteredFromRecord ? recordUrl(selectedConnectorId) || overviewUrl : overviewUrl;
  const backLabel = enteredFromRecord && recordUrl(selectedConnectorId) ? "Back to the connector" : "Back to Wallet Connectors";
  const contactHtml = contactEmail
    ? `<div class="fides-form-row">
          <label for="fides-connector-contact">Contact email *</label>
          ${helpHtml("contactEmail")}
          <input id="fides-connector-contact" class="fides-input-locked" type="email" value="${escapeHtml(contactEmail)}" readonly aria-readonly="true" tabindex="-1" />
        </div>`
    : `<p class="fides-form-message is-error">Your WordPress profile must have a valid email address before you can submit.</p>`;

  // Same trail and markup as the catalog and detail pages (Fides_DS_Page_Header::crumbs).
  const explorerUrl = String(config.explorerUrl || "").trim();
  const crumbsHtml = explorerUrl && overviewUrl
    ? `<nav class="fides-ph__crumbs fides-cxf-crumbs" aria-label="Breadcrumb"><ol><li><a href="${escapeHtml(explorerUrl)}">Ecosystem Explorer</a></li><li><a href="${escapeHtml(overviewUrl)}">Wallet Connectors</a></li><li><span aria-current="page">${escapeHtml(pageTitle)}</span></li></ol></nav>`
    : "";
  root.classList.add("fides-cxf", `fides-cxf--${mode}`);
  root.innerHTML = `
    <div class="fides-cxf-small" role="note">
      <h2 class="fides-cxf-small__title">${escapeHtml(pageTitle)}</h2>
      <p>Adding and updating a wallet connector works on a larger screen (tablet in landscape, laptop or desktop). Open this page on a wider screen to continue.</p>
      ${backHref ? `<p><a href="${escapeHtml(backHref)}">${escapeHtml(backLabel)}</a></p>` : ""}
    </div>
    <div class="fides-cxf-page">
      <div class="fides-cxf-top">
        ${backHref ? `<p class="fides-cxf-back"><a href="${escapeHtml(backHref)}">${escapeHtml(backLabel)}</a></p>` : ""}
        ${crumbsHtml}
      </div>
      <header class="fides-cxf-intro">
        <h2 class="fides-cxf-intro__title">${escapeHtml(pageTitle)}</h2>
        <p class="fides-cxf-intro__lead">${escapeHtml(pageLead)}</p>
      </header>
      <section id="fides-cxf-done" class="fides-cxf-done" tabindex="-1" aria-labelledby="fides-cxf-done-title" hidden>
        <span class="fides-cxf-done__icon" aria-hidden="true">&#10003;</span>
        <h2 class="fides-cxf-done__title" id="fides-cxf-done-title"></h2>
        <p class="fides-cxf-done__text" id="fides-cxf-done-text"></p>
        <div class="fides-cxf-done__actions">
          ${overviewUrl ? `<a class="fides-cxf-done__primary" href="${escapeHtml(overviewUrl)}">Back to Wallet Connectors</a>` : ""}
          <button type="button" class="fides-cxf-cancel" id="fides-cxf-done-again">${mode === "update" ? "Update another connector" : "Add another connector"}</button>
        </div>
      </section>
      <form id="fides-connector-form" class="fides-use-case-form fides-connector-form" novalidate>
        ${
          mode === "update"
            ? `<div id="fides-connector-update-picker" class="fides-cxf-picker fides-org-update-picker-body">
          <div id="fides-connector-search-block" class="fides-linked-field">
            <h3 class="fides-cxf-picker__title">Find a connector</h3>
            ${sectionIntro ? `<p class="fides-form-section-intro">${escapeHtml(sectionIntro)}</p>` : ""}
            <label for="fides-connector-search">Find connector *</label>
            ${helpHtml("connectorSearch")}
            <div class="fides-linked-inputs">
              <input id="fides-connector-search" type="text" autocomplete="off" placeholder="Start typing…" />
            </div>
            <div class="fides-lookup-panel">
              <p id="fides-connector-lookup-hint" class="fides-lookup-hint" hidden></p>
              <ul id="fides-connector-lookup-results" class="fides-lookup-results" role="listbox" aria-label="Search results"></ul>
            </div>
          </div>
          <div id="fides-connector-update-banner" class="fides-update-banner-row fides-cxf-editing" hidden>
            <div class="fides-update-banner">
              <span class="fides-update-banner-label">Editing</span>
              <strong id="fides-connector-update-name"></strong>
              <code id="fides-connector-update-id"></code>
              <span id="fides-connector-update-plan-tier-badge" class="fides-update-banner-plan" hidden></span>
            </div>
            <div class="fides-cxf-editing__actions">
              <a id="fides-cxf-listing-link" class="fides-cxf-link" href="#" target="_blank" rel="noopener" hidden>View current listing<span class="fides-cxf-visually-hidden"> (opens in a new tab)</span></a>
              <button type="button" class="fides-secondary-btn" id="fides-connector-change">Choose different</button>
            </div>
          </div>
        </div>`
            : ""
        }
        <div class="fides-cxf-layout">
          <nav class="fides-cxf-nav" aria-label="Form sections">
            <ul>
              ${NAV.map(([key, label]) => `<li${key === "overview" ? "" : " data-cxf-optional"}><a href="#fides-cxf-section-${key}" class="fides-cxf-nav__link" data-cxf-nav="${key}">${escapeHtml(label)}</a></li>`).join("")}
            </ul>
          </nav>
          <div class="fides-cxf-main">
            <section class="fides-form-section fides-cxf-section fides-cxf-section--static" id="fides-cxf-section-overview" data-cxf-section="overview" aria-labelledby="fides-cxf-section-overview-title">
              <h3 class="fides-form-section-title fides-cxf-section__title fides-cxf-overview__title" id="fides-cxf-section-overview-title" tabindex="-1">Overview</h3>
              <p class="fides-cxf-required">Fields marked * are required.</p>
              ${mode === "update" ? "" : `${sectionIntro ? `<p class="fides-form-section-intro">${escapeHtml(sectionIntro)}</p>` : ""}${formOrgPickerHtml()}`}${formCoreFieldsHtml()}
            </section>
            <div class="fides-connector-optional-sections" hidden>
              ${formOptionalSectionsHtml()}
            </div>
            <div id="fides-connector-submit-block" class="fides-org-submit-block fides-cxf-submit" hidden>
              ${contactHtml}
              <div class="fides-consent">
                <label><input type="checkbox" name="consentPublish" required /> I confirm this information may be published *</label>
              </div>
              <div class="fides-form-actions fides-cxf-actions">
                ${
                  mode === "update" && !enteredFromRecord
                    ? `<button type="button" class="fides-cxf-cancel" data-cxf-cancel>Cancel</button>`
                    : backHref
                      ? `<a class="fides-cxf-cancel" href="${escapeHtml(backHref)}">Cancel</a>`
                      : ""
                }
                <button type="submit">${mode === "update" ? "Submit update proposal" : "Submit connector"}</button>
              </div>
            </div>
            <p id="fides-connector-form-message" class="fides-form-message" aria-live="polite"></p>
          </div>
        </div>
      </form>
    </div>
  `;

  const form = root.querySelector("#fides-connector-form");
  const messageEl = root.querySelector("#fides-connector-form-message");
  const fieldsWrap = root.querySelector(".fides-connector-fields");
  const nameInput = root.querySelector("#fides-connector-name");
  const idInput = root.querySelector("#fides-connector-id");
  const orgIdInput = root.querySelector("#fides-connector-org-id");
  const submitBlock = root.querySelector("#fides-connector-submit-block");
  const searchInput = root.querySelector("#fides-connector-search");
  const lookupResults = root.querySelector("#fides-connector-lookup-results");
  const lookupHint = root.querySelector("#fides-connector-lookup-hint");
  const updateBanner = root.querySelector("#fides-connector-update-banner");
  const searchBlock = root.querySelector("#fides-connector-search-block");
  const updateNameEl = root.querySelector("#fides-connector-update-name");
  const updateIdEl = root.querySelector("#fides-connector-update-id");
  const changeBtn = root.querySelector("#fides-connector-change");
  const listingLink = root.querySelector("#fides-cxf-listing-link");
  const descriptionEl = root.querySelector("#fides-connector-description");
  const licenseEl = root.querySelector("#fides-connector-license");
  const licenseOtherEl = root.querySelector("#fides-connector-license-other");
  const walletRefEl = root.querySelector("#fides-connector-wallet-ref");
  const playgroundRowsEl = root.querySelector("#fides-connector-playground-rows");

  /* ------------------------------------------------------------------ helpers */

  function val(selector) {
    const el = root.querySelector(selector);
    return el ? String(el.value || "").trim() : "";
  }

  function getCheckedValues(name) {
    return Array.from(form.querySelectorAll(`input[name="${name}"]:checked`)).map((el) => String(el.value));
  }

  function setCheckedValues(name, values) {
    const set = new Set((Array.isArray(values) ? values : []).map(String));
    form.querySelectorAll(`input[name="${name}"]`).forEach((el) => {
      el.checked = set.has(String(el.value));
    });
  }

  /** Managed service only counts when the connector can be vendor-hosted. */
  function managedServiceChecked() {
    const box = form.querySelector('input[name="managedService"]');
    const picks = getCheckedValues("deploymentModels");
    const hosted = picks.indexOf("saas") !== -1;
    return !!(box && box.checked && hosted);
  }

  function updateManagedServiceVisibility() {
    const row = form.querySelector("#fides-connector-managed-service-row");
    if (!row) return;
    const hosted = getCheckedValues("deploymentModels").indexOf("saas") !== -1;
    row.hidden = !hosted;
    if (!hosted) {
      const box = row.querySelector('input[name="managedService"]');
      if (box) box.checked = false;
    }
  }

  function currentRuleState() {
    return {
      orgId: selectedOrgId,
      connectorFunctions: getCheckedValues("connectorFunctions"),
      managedService: managedServiceChecked(),
      interoperabilityProfiles: getCheckedValues("interoperabilityProfiles"),
      eidasRoles: getCheckedValues("eidasRoles"),
      license: licenseEl ? String(licenseEl.value || "") : "",
      licenseOther: licenseOtherEl ? String(licenseOtherEl.value || "") : "",
      issuanceProtocols: getCheckedValues("issuanceProtocols"),
      presentationProtocols: getCheckedValues("presentationProtocols"),
      vcFormat: getCheckedValues("vcFormat"),
      backendIntegrations: getCheckedValues("backendIntegrations"),
      deploymentModel: Rules.deploymentFromChecks(
        getCheckedValues("deploymentModels").indexOf("saas") !== -1,
        getCheckedValues("deploymentModels").indexOf("on_premises") !== -1
      ),
      walletRef: walletRefEl ? String(walletRefEl.value || "") : "",
    };
  }

  /* ------------------------------------------------------------ description */

  function updateDescriptionCounter() {
    const counterEl = root.querySelector("#fides-connector-description-counter");
    if (!descriptionEl || !counterEl) return;
    const maxLen = Number(descriptionEl.maxLength) || Number(limits.description) || 2000;
    counterEl.textContent = `${String(descriptionEl.value || "").length.toLocaleString("en-US")} / ${maxLen.toLocaleString("en-US")} characters`;
  }

  /* ----------------------------------------------------------------- license */

  function updateLicenseOtherVisibility() {
    const otherRow = root.querySelector("#fides-connector-license-other-row");
    if (!licenseEl || !licenseOtherEl) return;
    const editable = Rules.licenseOtherApplies(licenseEl.value);
    licenseOtherEl.disabled = !editable;
    licenseOtherEl.readOnly = !editable;
    licenseOtherEl.required = editable;
    licenseOtherEl.classList.toggle("fides-input-pro-locked", !editable);
    setHidden(otherRow, !editable);
    if (!editable) licenseOtherEl.value = "";
  }

  /* -------------------------------------------------------- playground URLs */

  function playgroundMax() {
    return Number(limits.playgroundUrls) || 10;
  }

  function renderPlaygroundRows() {
    if (!playgroundRowsEl) return;
    const max = playgroundMax();
    const lastIndex = playgroundRowsState.length - 1;
    playgroundRowsEl.innerHTML = playgroundRowsState
      .map((entry, index) => {
        const isLast = index === lastIndex;
        const canAdd = playgroundRowsState.length < max;
        let rowAction = "";
        if (isLast && canAdd) {
          rowAction = `<button type="button" class="fides-secondary-btn fides-media-action-btn" data-add-playground="1">Add</button>`;
        } else if (!isLast || playgroundRowsState.length > 1) {
          rowAction = `<button type="button" class="fides-secondary-btn fides-media-action-btn" data-remove-playground="${index}" aria-label="Remove playground URL">Remove</button>`;
        }
        return `
          <div class="fides-media-row" data-playground-index="${index}">
            <div class="fides-media-inputs fides-media-inputs--video">
              <input type="url" class="fides-media-url-input" data-playground-url="${index}" aria-label="Playground URL ${index + 1}" value="${escapeHtml(entry.url || "")}" placeholder="https://playground.example.com" inputmode="url" autocomplete="url" />
              ${rowAction}
            </div>
          </div>`;
      })
      .join("");
  }

  function setPlaygroundRows(urls) {
    playgroundRowsState.length = 0;
    const list = (Array.isArray(urls) ? urls : []).slice(0, playgroundMax());
    if (list.length) {
      list.forEach((url) => playgroundRowsState.push({ url: String(url) }));
    } else {
      playgroundRowsState.push({ url: "" });
    }
    renderPlaygroundRows();
  }

  function initPlaygroundControls() {
    renderPlaygroundRows();
    if (!playgroundRowsEl) return;
    playgroundRowsEl.addEventListener("input", (event) => {
      const target = event.target;
      if (!(target instanceof HTMLInputElement) || !target.hasAttribute("data-playground-url")) return;
      const index = Number(target.getAttribute("data-playground-url"));
      if (!Number.isFinite(index) || !playgroundRowsState[index]) return;
      playgroundRowsState[index].url = target.value.trim();
    });
    playgroundRowsEl.addEventListener("click", (event) => {
      const target = event.target;
      if (!(target instanceof HTMLElement)) return;
      if (target.hasAttribute("data-add-playground")) {
        if (playgroundRowsState.length >= playgroundMax()) return;
        playgroundRowsState.push({ url: "" });
        renderPlaygroundRows();
        return;
      }
      const indexAttr = target.getAttribute("data-remove-playground");
      if (indexAttr == null) return;
      const index = Number(indexAttr);
      if (!Number.isFinite(index) || playgroundRowsState.length <= 1) return;
      playgroundRowsState.splice(index, 1);
      renderPlaygroundRows();
    });
  }

  /* ------------------------------------------------------------- media (Pro) */

  const imageRowsEl = root.querySelector("#fides-connector-image-rows");
  const videoRowsEl = root.querySelector("#fides-connector-video-rows");
  const imageUploadStatusEl = root.querySelector("#fides-connector-image-upload-status");

  function mediaImageMax() {
    return Number(limits.mediaImages) || 10;
  }

  function mediaVideoMax() {
    return Number(limits.mediaVideos) || 3;
  }

  function collectMediaUrls(state) {
    return state.map((entry) => String(entry.url || "").trim()).filter(Boolean);
  }

  function setImageUploadStatus(text) {
    if (!imageUploadStatusEl) return;
    imageUploadStatusEl.hidden = !text;
    imageUploadStatusEl.textContent = text || "";
  }

  function renderImageRows() {
    if (!imageRowsEl) return;
    const max = mediaImageMax();
    const lastIndex = imageRowsState.length - 1;
    imageRowsEl.innerHTML = imageRowsState
      .map((entry, index) => {
        const isLast = index === lastIndex;
        let rowAction = "";
        if (isLast && imageRowsState.length < max) {
          rowAction = `<button type="button" class="fides-secondary-btn fides-media-action-btn" data-add-image="1">Add</button>`;
        } else if (!isLast || imageRowsState.length > 1) {
          rowAction = `<button type="button" class="fides-secondary-btn fides-media-action-btn" data-remove-image="${index}" aria-label="Remove image">Remove</button>`;
        }
        return `
          <div class="fides-media-row" data-image-index="${index}">
            <div class="fides-media-inputs fides-media-inputs--image">
              <input type="url" class="fides-media-url-input" data-image-url="${index}" aria-label="Image URL ${index + 1}" value="${escapeHtml(entry.url || "")}" placeholder="https://…" inputmode="url" autocomplete="url" />
              <label class="fides-secondary-btn fides-media-action-btn fides-upload-btn">
                Upload
                <input type="file" data-image-file="${index}" accept="image/jpeg,image/png,image/webp,image/gif" hidden />
              </label>
              ${rowAction}
            </div>
            ${entry.url ? `<div class="fides-image-preview"><img src="${escapeHtml(entry.url)}" alt="Image preview" loading="lazy" /></div>` : ""}
          </div>`;
      })
      .join("");
  }

  function renderVideoRows() {
    if (!videoRowsEl) return;
    const max = mediaVideoMax();
    const lastIndex = videoRowsState.length - 1;
    videoRowsEl.innerHTML = videoRowsState
      .map((entry, index) => {
        const isLast = index === lastIndex;
        let rowAction = "";
        if (isLast && videoRowsState.length < max) {
          rowAction = `<button type="button" class="fides-secondary-btn fides-media-action-btn" data-add-video="1">Add</button>`;
        } else if (!isLast || videoRowsState.length > 1) {
          rowAction = `<button type="button" class="fides-secondary-btn fides-media-action-btn" data-remove-video="${index}" aria-label="Remove video">Remove</button>`;
        }
        return `
          <div class="fides-media-row" data-video-index="${index}">
            <div class="fides-media-inputs fides-media-inputs--video">
              <input type="url" class="fides-media-url-input" data-video-url="${index}" aria-label="Video URL ${index + 1}" value="${escapeHtml(entry.url || "")}" placeholder="https://youtube.com/…" inputmode="url" autocomplete="url" />
              ${rowAction}
            </div>
          </div>`;
      })
      .join("");
  }

  function setMediaRowsFromUrls(images, videos) {
    imageRowsState.length = 0;
    const imageUrls = (Array.isArray(images) ? images : []).slice(0, mediaImageMax());
    if (imageUrls.length) imageUrls.forEach((url) => imageRowsState.push({ url: String(url) }));
    else imageRowsState.push({ url: "" });
    videoRowsState.length = 0;
    const videoUrls = (Array.isArray(videos) ? videos : []).slice(0, mediaVideoMax());
    if (videoUrls.length) videoUrls.forEach((url) => videoRowsState.push({ url: String(url) }));
    else videoRowsState.push({ url: "" });
    renderImageRows();
    renderVideoRows();
    setImageUploadStatus("");
    applyTierFieldState();
  }

  async function uploadImageFile(file, rowIndex) {
    if (!file || !apiBase) {
      setImageUploadStatus("Missing API configuration.");
      return;
    }
    setImageUploadStatus("Uploading…");
    const formData = new FormData();
    formData.append("file", file);
    const headers = {};
    if (restNonce) headers["X-WP-Nonce"] = restNonce;
    try {
      const response = await fetch(`${apiBase}/submissions/card-image`, {
        method: "POST",
        credentials: "same-origin",
        headers,
        body: formData,
      });
      const json = await response.json().catch(() => ({}));
      if (!response.ok) {
        setImageUploadStatus(json.message || "Image upload failed.");
        return;
      }
      const url = json.url ? String(json.url) : "";
      if (!url) {
        setImageUploadStatus("Upload succeeded but no URL was returned.");
        return;
      }
      if (imageRowsState[rowIndex]) imageRowsState[rowIndex].url = url;
      renderImageRows();
      applyTierFieldState();
      setImageUploadStatus("Image uploaded.");
    } catch (_err) {
      setImageUploadStatus("Image upload failed due to a network error.");
    }
  }

  function initMediaControls() {
    renderImageRows();
    renderVideoRows();
    if (imageRowsEl) {
      imageRowsEl.addEventListener("input", (event) => {
        const target = event.target;
        if (!(target instanceof HTMLInputElement) || !target.hasAttribute("data-image-url")) return;
        const index = Number(target.getAttribute("data-image-url"));
        if (!Number.isFinite(index) || !imageRowsState[index]) return;
        imageRowsState[index].url = target.value.trim();
      });
      imageRowsEl.addEventListener("change", (event) => {
        const target = event.target;
        if (target instanceof HTMLInputElement && target.hasAttribute("data-image-url")) {
          renderImageRows();
          applyTierFieldState();
          return;
        }
        if (!(target instanceof HTMLInputElement) || !target.hasAttribute("data-image-file")) return;
        const index = Number(target.getAttribute("data-image-file"));
        const file = target.files && target.files[0];
        target.value = "";
        if (!Number.isFinite(index) || !file) return;
        uploadImageFile(file, index);
      });
      imageRowsEl.addEventListener("click", (event) => {
        const target = event.target;
        if (!(target instanceof HTMLElement)) return;
        if (target.hasAttribute("data-add-image")) {
          if (imageRowsState.length >= mediaImageMax()) return;
          imageRowsState.push({ url: "" });
          renderImageRows();
          applyTierFieldState();
          return;
        }
        const indexAttr = target.getAttribute("data-remove-image");
        if (indexAttr == null) return;
        const index = Number(indexAttr);
        if (!Number.isFinite(index) || imageRowsState.length <= 1) return;
        imageRowsState.splice(index, 1);
        renderImageRows();
        applyTierFieldState();
      });
    }
    if (videoRowsEl) {
      videoRowsEl.addEventListener("input", (event) => {
        const target = event.target;
        if (!(target instanceof HTMLInputElement) || !target.hasAttribute("data-video-url")) return;
        const index = Number(target.getAttribute("data-video-url"));
        if (!Number.isFinite(index) || !videoRowsState[index]) return;
        videoRowsState[index].url = target.value.trim();
      });
      videoRowsEl.addEventListener("click", (event) => {
        const target = event.target;
        if (!(target instanceof HTMLElement)) return;
        if (target.hasAttribute("data-add-video")) {
          if (videoRowsState.length >= mediaVideoMax()) return;
          videoRowsState.push({ url: "" });
          renderVideoRows();
          applyTierFieldState();
          return;
        }
        const indexAttr = target.getAttribute("data-remove-video");
        if (indexAttr == null) return;
        const index = Number(indexAttr);
        if (!Number.isFinite(index) || videoRowsState.length <= 1) return;
        videoRowsState.splice(index, 1);
        renderVideoRows();
        applyTierFieldState();
      });
    }
  }

  /* ------------------------------------------------------------ wallet pickers */

  function walletLabel(wallet) {
    return wallet.provider ? `${wallet.name} (${wallet.provider})` : wallet.name;
  }

  /** Business wallet select (walletRef): only business wallets of the selected organization. */
  function renderWalletRefOptions(selectedId) {
    if (!walletRefEl) return;
    const wanted = selectedId !== undefined ? String(selectedId || "") : String(walletRefEl.value || "");
    const candidates = Rules.organizationalWalletsForOrg(wallets, selectedOrgId);
    const hint = root.querySelector("#fides-connector-wallet-ref-hint");
    let html = '<option value="">— None —</option>';
    candidates.forEach((wallet) => {
      html += `<option value="${escapeHtml(wallet.id)}">${escapeHtml(walletLabel(wallet))}</option>`;
    });
    if (wanted && !candidates.some((wallet) => wallet.id === wanted)) {
      html += `<option value="${escapeHtml(wanted)}">${escapeHtml(wanted)}</option>`;
    }
    walletRefEl.innerHTML = html;
    walletRefEl.value = wanted;
    // No business wallet for this organization: leave the field out (its value stays empty, so walletRef is not sent).
    const row = walletRefEl.closest('[data-row="walletRef"]');
    if (row) row.hidden = candidates.length === 0 && !wanted;
    if (hint) {
      const empty = candidates.length === 0;
      hint.hidden = !empty;
      hint.textContent = empty
        ? "This organization has no business wallet in the Wallet Catalog yet. Add one first to link it here."
        : "";
    }
  }

  const COMPAT_RESULT_LIMIT = 8;

  function renderCompatChips() {
    const chips = root.querySelector("#fides-connector-compat-chips");
    if (!chips) return;
    const byId = new Map(wallets.map((wallet) => [wallet.id, wallet]));
    chips.innerHTML = compatSelected
      .map((id) => {
        const wallet = byId.get(id);
        const label = wallet ? wallet.name : id;
        return `<span class="fides-chip">${escapeHtml(label)}<button type="button" data-remove-compat="${escapeHtml(id)}" aria-label="Remove ${escapeHtml(label)}">×</button></span>`;
      })
      .join("");
  }

  /** Type-ahead over the personal wallets of the Wallet Catalog (same pattern as the Use Case Catalog link fields). */
  function renderCompatResults() {
    const resultsEl = root.querySelector("#fides-connector-compat-results");
    const hint = root.querySelector("#fides-connector-compat-hint");
    const searchEl = root.querySelector("#fides-connector-compat-search");
    if (!resultsEl || !searchEl) return;
    const query = String(searchEl.value || "").trim().toLowerCase();
    const setHint = (text) => {
      if (!hint) return;
      hint.hidden = !text;
      hint.textContent = text || "";
    };
    const personal = Rules.personalWallets(wallets);
    if (!personal.length) {
      resultsEl.innerHTML = "";
      setHint(query ? "The personal wallet list is not available right now." : "");
      return;
    }
    if (query.length < 2) {
      resultsEl.innerHTML = "";
      setHint("");
      return;
    }
    const matches = personal.filter(
      (wallet) => !compatSelected.includes(wallet.id) && `${wallet.name} ${wallet.provider || ""} ${wallet.id}`.toLowerCase().includes(query)
    );
    if (!matches.length) {
      setHint("");
      resultsEl.innerHTML = '<li class="fides-lookup-empty"><span>No matching personal wallets.</span></li>';
      return;
    }
    const shown = matches.slice(0, COMPAT_RESULT_LIMIT);
    setHint(
      matches.length > shown.length
        ? `Showing top ${shown.length} of ${matches.length} matches. Type a more specific name to narrow results.`
        : matches.length === 1
          ? "1 match — click to add"
          : `${matches.length} matches — click to add`
    );
    resultsEl.innerHTML = shown
      .map((wallet) => {
        const title = escapeHtml(wallet.name);
        const subtitle = wallet.provider ? escapeHtml(wallet.provider) : "";
        return (
          `<li><button type="button" class="fides-lookup-option" data-compat-id="${escapeHtml(wallet.id)}" aria-label="Add ${title}${subtitle ? `, ${subtitle}` : ""}">` +
          `<span class="fides-lookup-option-main"><span class="fides-lookup-option-title">${title}</span>` +
          (subtitle ? `<span class="fides-lookup-option-subtitle">${subtitle}</span>` : "") +
          `</span><span class="fides-lookup-option-action">Add</span></button></li>`
        );
      })
      .join("");
  }

  function renderCompatList() {
    renderCompatChips();
    renderCompatResults();
  }

  function initCompatControls() {
    const searchEl = root.querySelector("#fides-connector-compat-search");
    const resultsEl = root.querySelector("#fides-connector-compat-results");
    const chips = root.querySelector("#fides-connector-compat-chips");
    if (searchEl) searchEl.addEventListener("input", renderCompatResults);
    if (resultsEl) {
      resultsEl.addEventListener("click", (event) => {
        const target = event.target instanceof HTMLElement ? event.target.closest("[data-compat-id]") : null;
        if (!target) return;
        const id = String(target.getAttribute("data-compat-id") || "");
        if (id && !compatSelected.includes(id)) compatSelected.push(id);
        if (searchEl) searchEl.value = "";
        renderCompatList();
      });
    }
    if (chips) {
      chips.addEventListener("click", (event) => {
        const target = event.target;
        if (!(target instanceof HTMLElement)) return;
        const id = target.getAttribute("data-remove-compat");
        if (!id) return;
        compatSelected = compatSelected.filter((entry) => entry !== id);
        renderCompatList();
      });
    }
    renderCompatList();
  }

  async function ensureWalletsLoaded() {
    if (wallets.length || !WALLET_CATALOG_URL) return;
    try {
      const response = await fetch(WALLET_CATALOG_URL);
      if (!response.ok) throw new Error("HTTP " + response.status);
      const data = await response.json();
      wallets = (Array.isArray(data.wallets) ? data.wallets : [])
        .filter((wallet) => wallet && wallet.id && (wallet.type === "personal" || wallet.type === "organizational"))
        .map((wallet) => ({
          id: String(wallet.id),
          name: String(wallet.name || wallet.id),
          type: wallet.type,
          orgId: String(wallet.orgId || ""),
          provider: wallet.provider && wallet.provider.name ? String(wallet.provider.name) : "",
        }))
        .sort((a, b) => a.name.localeCompare(b.name));
      renderWalletRefOptions();
      renderCompatList();
    } catch (_err) {
      /* the server still validates references; pickers stay empty */
    }
  }

  /* -------------------------------------------------- conditional field state */

  function updateProtocolRows() {
    const groups = Rules.protocolGroups(getCheckedValues("connectorFunctions"));
    root.querySelectorAll("[data-protocol-group]").forEach((row) => {
      const key = row.getAttribute("data-protocol-group");
      const applies = key === "issuance" ? groups.issuance : groups.presentation;
      setHidden(row, !applies);
      row.querySelectorAll('input[type="checkbox"]').forEach((el) => {
        el.disabled = !applies;
        if (!applies) el.checked = false;
      });
    });
  }

  /** Re-render the eIDAS role choices; `checkedOverride` applies prefilled roles. */
  function renderEidasRoles(checkedOverride) {
    const container = root.querySelector("#fides-connector-eidas-roles");
    const section = root.querySelector(".fides-connector-eidas-section");
    if (!container) return;
    const state = currentRuleState();
    const availability = Rules.eidasRoleAvailability(state, orgHasQeaa);
    const checked = new Set(Array.isArray(checkedOverride) ? checkedOverride : state.eidasRoles);
    const labels = enumLabelList("eidasRoles");
    const sectionVisible = Rules.eidasSectionVisible(state);
    setHidden(section, !sectionVisible);
    container.innerHTML = enumList("eidasRoles")
      .filter((role) => availability[role] && availability[role].visible)
      .map((role) => {
        const entry = availability[role];
        const isChecked = entry.enabled && checked.has(role);
        const requirement = entry.enabled
          ? ""
          : `<span class="fides-connector-role-requirement"> — requires ${escapeHtml(entry.missing.join(", "))}</span>`;
        return `
        <label class="fides-form-choice${entry.enabled ? "" : " fides-form-choice--disabled"}">
          <input type="checkbox" name="eidasRoles" value="${escapeHtml(role)}" data-field="eidasRoles"${isChecked ? " checked" : ""}${entry.enabled ? "" : " disabled"} />
          <span>${escapeHtml(labels[role] || role)}${requirement}</span>
        </label>`;
      })
      .join("");
  }

  function updateDependentFields() {
    updateLicenseOtherVisibility();
    updateProtocolRows();
    renderEidasRoles();
  }

  /* ------------------------------------------------------------ org context */

  async function refreshOrgContext(orgId) {
    orgHasQeaa = null;
    renderEidasRoles();
    renderWalletRefOptions();
    const id = String(orgId || "").trim();
    if (!id || !apiBase) return;
    const headers = {};
    if (restNonce) headers["X-WP-Nonce"] = restNonce;
    try {
      const response = await fetch(`${apiBase}/wallet-connector/org-context?orgId=${encodeURIComponent(id)}`, {
        credentials: "same-origin",
        headers,
      });
      const json = await response.json().catch(() => ({}));
      if (response.ok && json && typeof json === "object" && id === selectedOrgId) {
        orgHasQeaa = json.hasQeaa === true;
        renderEidasRoles();
      }
    } catch (_err) {
      /* roles needing QEAA stay disabled; the server validates anyway */
    }
  }

  /* --------------------------------------------------------- messages / a11y */

  function setMessage(text, type) {
    if (!messageEl) return;
    messageEl.textContent = text || "";
    messageEl.className = `fides-form-message ${type ? `is-${type}` : ""}`.trim();
    if (type === "error" && text) {
      messageEl.scrollIntoView({ behavior: "smooth", block: "nearest" });
    }
  }

  function fieldLabelForControl(el) {
    if (!(el instanceof HTMLElement)) return "";
    const row = el.closest(".fides-form-row, .fides-linked-field, .fides-consent");
    if (!row) return "";
    const label = row.querySelector(":scope > label, :scope > .fides-form-label");
    return label ? String(label.textContent || "").replace(/\*/g, "").trim() : "";
  }

  function openValidationAncestors(el) {
    let node = el instanceof HTMLElement ? el : null;
    while (node) {
      if (node instanceof HTMLDetailsElement && !node.open) {
        node.open = true;
      }
      if (node.hidden && node.classList) {
        if (
          node.classList.contains("fides-connector-fields") ||
          node.classList.contains("fides-connector-optional-sections")
        ) {
          node.hidden = false;
        }
      }
      node = node.parentElement;
    }
  }

  function clearValidationHighlights() {
    form.querySelectorAll(
      ".fides-form-row--invalid, .fides-form-choices--invalid, .fides-linked-field--invalid, .fides-consent--invalid"
    ).forEach((row) => {
      row.classList.remove(
        "fides-form-row--invalid",
        "fides-form-choices--invalid",
        "fides-linked-field--invalid",
        "fides-consent--invalid"
      );
    });
    form.querySelectorAll(".fides-form-field-invalid").forEach((el) => {
      el.classList.remove("fides-form-field-invalid");
      el.removeAttribute("aria-invalid");
    });
  }

  function highlightInvalidControl(el, message) {
    clearValidationHighlights();
    if (!(el instanceof HTMLElement)) {
      if (message) setMessage(message, "error");
      return;
    }
    openValidationAncestors(el);
    const row = el.closest(".fides-form-row, .fides-linked-field, .fides-consent");
    const choices = el.closest(".fides-form-choices");
    if (choices) {
      choices.classList.add("fides-form-choices--invalid");
      const choicesRow = choices.closest(".fides-form-row, .fides-linked-field");
      if (choicesRow) {
        choicesRow.classList.add(
          choicesRow.classList.contains("fides-linked-field") ? "fides-linked-field--invalid" : "fides-form-row--invalid"
        );
      }
    } else if (row) {
      if (row.classList.contains("fides-consent")) {
        row.classList.add("fides-consent--invalid");
      } else if (row.classList.contains("fides-linked-field")) {
        row.classList.add("fides-linked-field--invalid");
      } else {
        row.classList.add("fides-form-row--invalid");
      }
    }
    if (el.matches("input, select, textarea")) {
      el.classList.add("fides-form-field-invalid");
      el.setAttribute("aria-invalid", "true");
      if (typeof el.focus === "function") {
        el.focus({ preventScroll: true });
      }
    }
    el.scrollIntoView({ behavior: "smooth", block: "center" });
    const label = fieldLabelForControl(el);
    setMessage(message || (label ? `Please complete: ${label}` : "Please complete all required fields."), "error");
  }

  function highlightInvalidRow(row, message) {
    clearValidationHighlights();
    if (!(row instanceof HTMLElement)) {
      setMessage(message || "Please complete required fields.", "error");
      return;
    }
    openValidationAncestors(row);
    row.classList.add(row.classList.contains("fides-linked-field") ? "fides-linked-field--invalid" : "fides-form-row--invalid");
    const choices = row.querySelector(".fides-form-choices");
    if (choices) choices.classList.add("fides-form-choices--invalid");
    const first = row.querySelector("input:not([type=hidden]):not(:disabled), select, textarea");
    if (first) first.focus({ preventScroll: true });
    row.scrollIntoView({ behavior: "smooth", block: "center" });
    setMessage(message || "Please complete required fields.", "error");
  }

  function highlightRuleError(error) {
    const row = root.querySelector(`[data-row="${error.field}"]`);
    if (!row) {
      setMessage(error.message, "error");
      return;
    }
    const control = row.querySelector("select, textarea, input:not([type=hidden])");
    if (row.querySelector(".fides-form-choices") || !control) {
      highlightInvalidRow(row, error.message);
    } else {
      highlightInvalidControl(control, error.message);
    }
  }

  function firstInvalidControl() {
    const controls = form.querySelectorAll("input, select, textarea");
    for (const el of controls) {
      if (!(el instanceof HTMLInputElement || el instanceof HTMLSelectElement || el instanceof HTMLTextAreaElement)) {
        continue;
      }
      if (el.disabled || el.type === "hidden" || el.type === "file") continue;
      if (!el.checkValidity()) return el;
    }
    return null;
  }

  /* ------------------------------------------------------------- fill / build */

  function fillForm(payload) {
    const data = payload && typeof payload === "object" ? payload : {};
    if (nameInput) nameInput.value = data.name || "";
    if (idInput) idInput.value = data.id || "";
    if (orgIdInput) orgIdInput.value = data.orgId || "";
    selectedOrgId = data.orgId || selectedOrgId;
    const setVal = (selector, value) => {
      const el = root.querySelector(selector);
      if (el) el.value = value == null ? "" : String(value);
    };
    setCheckedValues(
      "deploymentModels",
      data.deploymentModel === "hybrid" ? ["saas", "on_premises"] : data.deploymentModel ? [data.deploymentModel] : []
    );
    const managedBox = form.querySelector('input[name="managedService"]');
    if (managedBox) managedBox.checked = data.managedService === true;
    updateManagedServiceVisibility();
    if (descriptionEl) {
      descriptionEl.value = data.description || "";
      updateDescriptionCounter();
    }
    setVal("#fides-connector-logo", data.logo);
    setVal("#fides-connector-website", data.website);
    setVal("#fides-connector-documentation", data.documentation);
    setVal("#fides-connector-repository", data.repository);
    setVal("#fides-connector-pricing", data.pricing);
    setVal("#fides-connector-license", data.license || "");
    setVal("#fides-connector-license-other", data.licenseOther);
    setPlaygroundRows(data.playgroundUrls);
    const mediaData = data.media && typeof data.media === "object" ? data.media : {};
    setMediaRowsFromUrls(mediaData.images, mediaData.videos);

    ["connectorFunctions", "vcFormat", "issuanceProtocols", "presentationProtocols",
      "interoperabilityProfiles", "credentialStatusMethods", "backendIntegrations", "frontendIntegrations"].forEach((name) => {
      setCheckedValues(name, data[name]);
    });
    compatSelected = Array.isArray(data.walletCompatibility) ? data.walletCompatibility.map(String) : [];
    renderCompatList();

    const refId = data.walletRef && typeof data.walletRef === "object" ? data.walletRef.walletCatalogId : data.walletRef;
    renderWalletRefOptions(refId ? String(refId) : "");
    updateLicenseOtherVisibility();
    updateProtocolRows();
    renderEidasRoles(Array.isArray(data.eidasRoles) ? data.eidasRoles : []);
    applyTierFieldState();
  }

  function buildPayload() {
    const state = currentRuleState();
    const groups = Rules.protocolGroups(state.connectorFunctions);
    const payload = {
      orgId: orgIdInput ? String(orgIdInput.value || selectedOrgId || "").trim() : selectedOrgId,
      id: idInput ? String(idInput.value || "").trim() : "",
      name: nameInput ? String(nameInput.value || "").trim() : "",
      description: descriptionEl ? String(descriptionEl.value || "").trim() : "",
      deploymentModel: state.deploymentModel,
      connectorFunctions: state.connectorFunctions,
      managedService: state.managedService,
      license: state.license,
      vcFormat: state.vcFormat,
      backendIntegrations: state.backendIntegrations,
      frontendIntegrations: getCheckedValues("frontendIntegrations"),
      interoperabilityProfiles: state.interoperabilityProfiles,
      credentialStatusMethods: getCheckedValues("credentialStatusMethods"),
      issuanceProtocols: groups.issuance ? state.issuanceProtocols : [],
      presentationProtocols: groups.presentation ? state.presentationProtocols : [],
      eidasRoles: Rules.pruneEidasRoles(state, orgHasQeaa),
      walletCompatibility: compatSelected.slice(),
      playgroundUrls: playgroundRowsState.map((entry) => String(entry.url || "").trim()).filter(Boolean),
    };
    ["logo", "website", "documentation", "repository", "pricing"].forEach((key) => {
      const value = val(`#fides-connector-${key}`);
      if (value) payload[key] = value;
    });
    if (state.license === "other") payload.licenseOther = state.licenseOther.trim();
    const openSource = Rules.deriveOpenSource(state.license, state.licenseOther);
    if (openSource !== undefined) payload.openSource = openSource;
    if (state.walletRef) payload.walletRef = { walletCatalogId: state.walletRef };
    const videos = collectMediaUrls(videoRowsState).slice(0, mediaVideoMax());
    const images = collectMediaUrls(imageRowsState).slice(0, mediaImageMax());
    if (videos.length || images.length) {
      payload.media = {};
      if (videos.length) payload.media.videos = videos;
      if (images.length) payload.media.images = images;
    }
    return payload;
  }

  /* --------------------------------------------------------- selection state */

  function revealFields(show) {
    if (fieldsWrap) fieldsWrap.hidden = !show;
    const optionalSections = root.querySelector(".fides-connector-optional-sections");
    if (optionalSections) optionalSections.hidden = !show;
    root.classList.toggle("fides-cxf--revealed", Boolean(show));
    if (show) updateDependentFields();
  }

  function showUpdateSelectionUi() {
    const hasSelection = Boolean(selectedConnectorId);
    if (updateBanner) updateBanner.hidden = !hasSelection;
    if (searchBlock) searchBlock.hidden = hasSelection;
    if (submitBlock && mode === "update") submitBlock.hidden = !hasSelection;
    if (!hasSelection) {
      if (updateNameEl) updateNameEl.textContent = "";
      if (updateIdEl) updateIdEl.textContent = "";
      if (listingLink) listingLink.hidden = true;
      return;
    }
    if (updateNameEl) updateNameEl.textContent = selectedConnectorLabel || selectedConnectorId;
    if (updateIdEl) updateIdEl.textContent = selectedConnectorId;
    if (listingLink) {
      const href = recordUrl(selectedConnectorId);
      listingLink.hidden = !href;
      if (href) listingLink.href = href;
    }
    updatePlanTierBanner();
  }

  async function selectConnector(item) {
    selectedConnectorId = String(item.id || "").trim();
    selectedConnectorLabel = String(item.label || selectedConnectorId).trim();
    if (lookupResults) lookupResults.innerHTML = "";
    if (lookupHint) lookupHint.hidden = true;
    showUpdateSelectionUi();
    await loadItemPayload(selectedConnectorId);
  }

  function resetUpdateSelection() {
    selectedConnectorId = "";
    selectedConnectorLabel = "";
    selectedOrgId = "";
    orgHasQeaa = null;
    if (searchInput) {
      searchInput.value = "";
      searchInput.focus();
    }
    if (lookupResults) lookupResults.innerHTML = "";
    if (lookupHint) lookupHint.hidden = true;
    showUpdateSelectionUi();
    revealFields(false);
    fillForm({});
    setMessage("", "");
  }

  function showOrgSelectionUi() {
    const banner = root.querySelector("#fides-connector-org-banner");
    const orgSearchBlock = root.querySelector("#fides-connector-org-search-block");
    const hasSelection = Boolean(selectedOrgId);
    if (banner) banner.hidden = !hasSelection;
    if (orgSearchBlock) orgSearchBlock.hidden = hasSelection;
    if (submitBlock && mode === "create") submitBlock.hidden = !hasSelection;
    if (orgIdInput) orgIdInput.value = selectedOrgId;
    const nameEl = root.querySelector("#fides-connector-org-name");
    const idEl = root.querySelector("#fides-connector-org-id-display");
    if (!hasSelection) {
      if (nameEl) nameEl.textContent = "";
      if (idEl) idEl.textContent = "";
      revealFields(false);
      return;
    }
    if (nameEl) nameEl.textContent = selectedOrgLabel || selectedOrgId;
    if (idEl) idEl.textContent = selectedOrgId;
    revealFields(true);
    updatePlanTierBanner();
  }

  async function loadItemPayload(connectorId) {
    const url = submissionItemUrl(connectorId);
    if (!url) {
      setMessage("Invalid connector id.", "error");
      return;
    }
    setMessage("Loading connector details…", "");
    const headers = {};
    if (restNonce) headers["X-WP-Nonce"] = restNonce;
    try {
      const response = await fetch(url, { credentials: "same-origin", headers });
      const json = await response.json().catch(() => ({}));
      if (!response.ok) {
        setMessage(json.message || "Could not load connector details.", "error");
        return;
      }
      selectedOrgId = (json.payload && json.payload.orgId) || selectedOrgId;
      await ensureWalletsLoaded();
      fillForm(json.payload || {});
      if (json.payload && json.payload.name && updateNameEl) {
        selectedConnectorLabel = String(json.payload.name);
        updateNameEl.textContent = selectedConnectorLabel;
      }
      await refreshPlanTier(selectedOrgId);
      revealFields(true);
      refreshOrgContext(selectedOrgId).then(() => {
        renderEidasRoles(Array.isArray(json.payload && json.payload.eidasRoles) ? json.payload.eidasRoles : undefined);
      });
      setMessage("", "");
    } catch {
      setMessage("Could not load connector details due to a network error.", "error");
    }
  }

  /* ------------------------------------------------------------------ lookup */

  async function lookupFetch(type, query) {
    const headers = {};
    if (restNonce) headers["X-WP-Nonce"] = restNonce;
    const response = await fetch(`${apiBase}/lookups/${type}?q=${encodeURIComponent(query)}`, {
      credentials: "same-origin",
      headers,
    });
    const json = await response.json().catch(() => ({}));
    if (!response.ok) throw new Error(json.message || "Lookup failed.");
    return {
      content: Array.isArray(json.content) ? json.content : [],
      totalMatches: Number(json.totalMatches) || 0,
    };
  }

  function renderLookupOption(item, idx) {
    const title = escapeHtml(item.label || item.id || "Unnamed");
    const subtitle = item.subtitle ? escapeHtml(item.subtitle) : "";
    return (
      `<li><button type="button" class="fides-lookup-option" data-idx="${idx}" ` +
      `aria-label="Select ${title}${subtitle ? `, ${subtitle}` : ""}">` +
      `<span class="fides-lookup-option-main">` +
      `<span class="fides-lookup-option-title">${title}</span>` +
      (subtitle ? `<span class="fides-lookup-option-subtitle">${subtitle}</span>` : "") +
      `</span>` +
      `<span class="fides-lookup-option-action">Select</span>` +
      `</button></li>`
    );
  }

  function wireLookup(input, resultsEl, hintEl, type, onSelect) {
    if (!input || !resultsEl) return;
    let debounceTimer = null;
    input.addEventListener("input", () => {
      const query = input.value.trim();
      clearTimeout(debounceTimer);
      debounceTimer = setTimeout(async () => {
        resultsEl.innerHTML = "";
        if (hintEl) {
          hintEl.hidden = true;
          hintEl.textContent = "";
        }
        if (query.length < 2) return;
        try {
          const { content: items, totalMatches } = await lookupFetch(type, query);
          if (!items.length) {
            if (hintEl) {
              hintEl.hidden = false;
              hintEl.textContent =
                type === SUBMISSION_TYPE
                  ? "No matches. Check the spelling or contact us if the connector is missing."
                  : "No matches.";
            }
            return;
          }
          const total = totalMatches || items.length;
          if (hintEl) {
            hintEl.hidden = false;
            hintEl.textContent =
              total === 1 ? "1 match — click to select" : `${total} matches — click to select`;
          }
          resultsEl.innerHTML = items.map((item, idx) => renderLookupOption(item, idx)).join("");
          resultsEl.querySelectorAll("button[data-idx]").forEach((btn) => {
            btn.addEventListener("click", () => {
              const picked = items[Number(btn.getAttribute("data-idx"))];
              if (picked) onSelect(picked);
            });
          });
        } catch (err) {
          if (hintEl) {
            hintEl.hidden = false;
            hintEl.textContent = err.message || "Lookup failed.";
          }
        }
      }, 250);
    });
  }

  /* ------------------------------------------------------------------- init */

  initPlaygroundControls();
  initMediaControls();
  initCompatControls();
  renderWalletRefOptions("");
  updateDependentFields();
  if (descriptionEl) {
    descriptionEl.addEventListener("input", updateDescriptionCounter);
    updateDescriptionCounter();
  }
  applyTierFieldState();
  ensureWalletsLoaded();

  if (mode === "create") {
    showOrgSelectionUi();
    wireLookup(
      root.querySelector("#fides-connector-org-search"),
      root.querySelector("#fides-connector-org-results"),
      root.querySelector("#fides-connector-org-hint"),
      "organization",
      (item) => {
        selectedOrgId = String(item.id || "").trim();
        selectedOrgLabel = String(item.label || selectedOrgId).trim();
        const results = root.querySelector("#fides-connector-org-results");
        if (results) results.innerHTML = "";
        const orgHint = root.querySelector("#fides-connector-org-hint");
        if (orgHint) orgHint.hidden = true;
        refreshPlanTier(selectedOrgId);
        showOrgSelectionUi();
        refreshOrgContext(selectedOrgId);
      }
    );
    const orgChange = root.querySelector("#fides-connector-org-change");
    if (orgChange) {
      orgChange.addEventListener("click", () => {
        selectedOrgId = "";
        selectedOrgLabel = "";
        orgHasQeaa = null;
        const orgSearch = root.querySelector("#fides-connector-org-search");
        if (orgSearch) {
          orgSearch.value = "";
          orgSearch.focus();
        }
        fillForm({});
        showOrgSelectionUi();
        setMessage("", "");
      });
    }
    if (nameInput && idInput) {
      nameInput.addEventListener("input", () => {
        if (!idInput.value || idInput.dataset.autoId === "1") {
          idInput.value = slugify(nameInput.value);
          idInput.dataset.autoId = "1";
        }
      });
      idInput.addEventListener("input", () => {
        idInput.dataset.autoId = "0";
      });
    }
  }

  if (mode === "update") {
    showUpdateSelectionUi();
    revealFields(false);
    wireLookup(searchInput, lookupResults, lookupHint, SUBMISSION_TYPE, (item) => {
      selectConnector(item);
    });
    if (changeBtn) {
      changeBtn.addEventListener("click", (event) => {
        event.preventDefault();
        resetUpdateSelection();
      });
    }
    if (selectedConnectorId) {
      selectedConnectorLabel = selectedConnectorId;
      showUpdateSelectionUi();
      loadItemPayload(selectedConnectorId);
    }
  }

  /* ------------------------------------------------------ section navigation */

  const navLinks = Array.from(root.querySelectorAll("[data-cxf-nav]"));

  let navLockUntil = 0;
  function setCurrentSection(key) {
    navLinks.forEach((link) => {
      if (link.getAttribute("data-cxf-nav") === key) link.setAttribute("aria-current", "true");
      else link.removeAttribute("aria-current");
    });
  }

  navLinks.forEach((link) => {
    link.addEventListener("click", (event) => {
      const key = link.getAttribute("data-cxf-nav");
      const section = root.querySelector(`#fides-cxf-section-${key}`);
      if (!section) return;
      event.preventDefault();
      if (section instanceof HTMLDetailsElement) section.open = true;
      navLockUntil = Date.now() + 1200;
      setCurrentSection(key);
      section.scrollIntoView({ behavior: "smooth", block: "start" });
      const focusTarget = section.querySelector(":scope > summary") || section.querySelector(".fides-cxf-overview__title");
      if (focusTarget) focusTarget.focus({ preventScroll: true });
    });
  });

  if ("IntersectionObserver" in window) {
    const observer = new IntersectionObserver(
      (entries) => {
        if (Date.now() < navLockUntil) return;
        const visible = entries.filter((e) => e.isIntersecting).sort((a, b) => a.boundingClientRect.top - b.boundingClientRect.top);
        if (visible.length) setCurrentSection(visible[0].target.getAttribute("data-cxf-section"));
      },
      { rootMargin: "0px 0px -60% 0px" }
    );
    root.querySelectorAll("[data-cxf-section]").forEach((section) => observer.observe(section));
  }
  setCurrentSection("overview");

  const doneEl = root.querySelector("#fides-cxf-done");
  const introEl = root.querySelector(".fides-cxf-intro");
  function showConfirmation(ref) {
    if (!doneEl) return;
    doneEl.querySelector("#fides-cxf-done-title").textContent = mode === "update" ? "Update received" : "Listing received";
    doneEl.querySelector("#fides-cxf-done-text").textContent =
      mode === "update"
        ? `We have received your proposed changes${ref ? ` for ${ref}` : ""}. They will be reviewed before publication; the current listing stays visible until the update is published.`
        : `We have received your new wallet connector listing${ref ? ` (${ref})` : ""}. It will be reviewed before publication and appears in the catalog once published.`;
    form.hidden = true;
    if (introEl) introEl.hidden = true;
    doneEl.hidden = false;
    doneEl.focus();
    window.scrollTo(0, 0);
  }
  const doneAgain = root.querySelector("#fides-cxf-done-again");
  if (doneAgain) {
    doneAgain.addEventListener("click", () => {
      doneEl.hidden = true;
      form.hidden = false;
      if (introEl) introEl.hidden = false;
    });
  }

  const cancelBtn = root.querySelector("[data-cxf-cancel]");
  if (cancelBtn) {
    cancelBtn.addEventListener("click", (event) => {
      event.preventDefault();
      resetUpdateSelection();
    });
  }

  // Conditional rules: functions, deployment, managed service, interop profiles and license drive dependent fields.
  form.addEventListener("change", (event) => {
    const target = event.target;
    if (!(target instanceof HTMLElement)) return;
    const name = target.getAttribute("name") || "";
    if (name === "license") {
      updateLicenseOtherVisibility();
    } else if (name === "connectorFunctions") {
      updateProtocolRows();
      renderEidasRoles();
    } else if (name === "deploymentModels" || name === "managedService") {
      updateManagedServiceVisibility();
      renderEidasRoles();
    } else if (name === "interoperabilityProfiles") {
      renderEidasRoles();
    }
  });

  form.addEventListener(
    "invalid",
    (event) => {
      event.preventDefault();
      const target = event.target;
      if (target instanceof HTMLElement) {
        highlightInvalidControl(target);
      }
    },
    true
  );

  form.addEventListener(
    "input",
    (event) => {
      const target = event.target;
      if (!(target instanceof HTMLElement)) return;
      target.classList.remove("fides-form-field-invalid");
      const row = target.closest(
        ".fides-form-row--invalid, .fides-form-choices--invalid, .fides-linked-field--invalid, .fides-consent--invalid"
      );
      if (row) {
        row.classList.remove(
          "fides-form-row--invalid",
          "fides-form-choices--invalid",
          "fides-linked-field--invalid",
          "fides-consent--invalid"
        );
      }
      const choices = target.closest(".fides-form-choices--invalid");
      if (choices) choices.classList.remove("fides-form-choices--invalid");
    },
    true
  );

  form.addEventListener("submit", async (event) => {
    event.preventDefault();
    updateLicenseOtherVisibility();
    const invalidControl = firstInvalidControl();
    if (invalidControl) {
      highlightInvalidControl(invalidControl);
      return;
    }
    if (!contactEmail) {
      setMessage("Your WordPress profile must have a valid email address before submitting.", "error");
      return;
    }
    if (mode === "create" && !selectedOrgId) {
      const orgSearch = root.querySelector("#fides-connector-org-search");
      highlightInvalidControl(orgSearch || root.querySelector("#fides-connector-org-search-block"), "Select the organization for this connector.");
      return;
    }
    if (mode === "update" && !selectedConnectorId) {
      const connectorSearch = root.querySelector("#fides-connector-search");
      highlightInvalidControl(connectorSearch || root.querySelector("#fides-connector-search-block"), "Select the connector you want to update.");
      return;
    }

    const payload = buildPayload();
    if (!payload.orgId) {
      highlightInvalidControl(orgIdInput, "Organization is required.");
      return;
    }
    if (!payload.id || !/^[a-z0-9-]+$/.test(payload.id)) {
      highlightInvalidControl(idInput, "Connector id is required (lowercase letters, numbers, hyphens).");
      return;
    }
    if (!payload.name) {
      highlightInvalidControl(nameInput, "Connector name is required.");
      return;
    }
    if (!payload.description) {
      highlightInvalidControl(descriptionEl, "Description is required.");
      return;
    }
    const ruleErrors = Rules.validateState(
      Object.assign(currentRuleState(), { eidasRoles: getCheckedValues("eidasRoles") }),
      { wallets, orgHasQeaa }
    );
    if (ruleErrors.length) {
      highlightRuleError(ruleErrors[0]);
      return;
    }

    const url =
      mode === "update" ? submissionItemUrl(selectedConnectorId) : `${apiBase}/submissions/${SUBMISSION_TYPE}`;
    if (!url) {
      setMessage("Invalid connector id.", "error");
      return;
    }

    setMessage("Submitting…", "");
    const headers = { "Content-Type": "application/json" };
    if (restNonce) headers["X-WP-Nonce"] = restNonce;

    try {
      const response = await fetch(url, {
        method: "POST",
        credentials: "same-origin",
        headers,
        body: JSON.stringify(payload),
      });
      const json = await response.json().catch(() => ({}));
      if (!response.ok) {
        setMessage(json.message || "Submission failed.", "error");
        return;
      }
      const ref = json.itemId || json.id || payload.id;
      setMessage("", "");
      showConfirmation(ref);
      if (mode === "create") {
        form.reset();
        selectedOrgId = "";
        selectedOrgLabel = "";
        orgHasQeaa = null;
        fillForm({});
        showOrgSelectionUi();
      } else {
        selectedConnectorId = "";
        selectedConnectorLabel = "";
        revealFields(false);
        showUpdateSelectionUi();
      }
    } catch {
      setMessage("Submission failed due to a network error.", "error");
    }
  });

  /* -------------------------------------------------- vocabulary [i] popups */

  function isFidesLocalDevHost() {
    try {
      const host = window.location.hostname || "";
      const href = window.location.href || "";
      return host.includes(".local") || href.includes(".local");
    } catch (_err) {
      return false;
    }
  }

  async function loadVocabulary(primaryUrl, fallbackUrl) {
    let first = primaryUrl;
    let second = fallbackUrl;
    if (isFidesLocalDevHost() && primaryUrl && fallbackUrl) {
      first = fallbackUrl;
      second = primaryUrl;
    }
    const tryLoad = async (url) => {
      const res = await fetch(url);
      if (!res.ok) throw new Error("HTTP " + res.status);
      const data = await res.json();
      return data.terms || null;
    };
    if (first) {
      try {
        return await tryLoad(first);
      } catch (e) {
        console.warn("Connector form vocabulary load failed (first):", e.message);
      }
    }
    if (second) {
      try {
        return await tryLoad(second);
      } catch (e) {
        console.warn("Connector form vocabulary load failed (second):", e.message);
      }
    }
    return null;
  }

  function hideVocabularyPopup() {
    const overlay = document.querySelector(".fides-vocab-overlay");
    const popup = document.querySelector(".fides-vocab-popup");
    if (overlay) overlay.remove();
    if (popup) popup.remove();
  }

  function formChoiceLabelText(label) {
    const span = label.querySelector("span");
    return span ? span.textContent.trim() : label.textContent.trim();
  }

  function resolveFormOptionVocabKey(fieldKey, value) {
    const vocabGroup = FORM_FIELD_TO_VOCAB[fieldKey] || fieldKey;
    const groupMap = FORM_OPTION_TO_VOCAB[vocabGroup] || FORM_OPTION_TO_VOCAB[fieldKey];
    if (groupMap && groupMap[value] !== undefined) {
      return groupMap[value];
    }
    return value;
  }

  function showFormVocabularyPopup(button, groupEl, fieldKey, vocabKey) {
    hideVocabularyPopup();
    if (!vocabulary) return;
    const groupTerm = vocabulary[vocabKey];
    const labelEl = groupEl.querySelector(
      ".fides-form-label-with-info .fides-form-label, .fides-form-label-with-info label, :scope > .fides-form-label"
    );
    const categoryName = labelEl ? labelEl.textContent.replace(/\s*\*$/, "").trim() : "";
    let html = "";
    if (categoryName) {
      html += '<p class="fides-vocab-popup-title"><strong>' + escapeHtml(categoryName) + "</strong></p>";
    }
    if (groupTerm && groupTerm.description) {
      html += '<p class="fides-vocab-popup-intro">' + escapeHtml(groupTerm.description) + "</p>";
    }
    const listItems = [];
    const choicesEl = groupEl.querySelector(".fides-form-choices");
    if (choicesEl) {
      choicesEl.querySelectorAll("label.fides-form-choice").forEach((label) => {
        const input = label.querySelector("input");
        const value = input ? String(input.value || "").trim() : "";
        let labelText = formChoiceLabelText(label);
        if (!labelText || labelText === value) {
          labelText = enumDisplayLabel(fieldKey, value);
        }
        const optionVocabKey = resolveFormOptionVocabKey(fieldKey, value);
        const term = optionVocabKey ? vocabulary[optionVocabKey] : null;
        const desc = term && term.description ? escapeHtml(term.description) : "";
        if (desc) listItems.push({ labelText, desc });
      });
    }
    const selectEl = groupEl.querySelector("select");
    if (selectEl && listItems.length === 0) {
      selectEl.querySelectorAll("option").forEach((option) => {
        const value = String(option.value || "").trim();
        if (!value) return;
        const labelText = option.textContent.trim() || enumDisplayLabel(fieldKey, value);
        const optionVocabKey = resolveFormOptionVocabKey(fieldKey, value);
        const term = optionVocabKey ? vocabulary[optionVocabKey] : null;
        const desc = term && term.description ? escapeHtml(term.description) : "";
        if (desc) listItems.push({ labelText, desc });
      });
    }
    if (listItems.length > 0) {
      html += '<ul class="fides-vocab-popup-list">';
      listItems.forEach((item) => {
        html += "<li><strong>" + escapeHtml(item.labelText) + "</strong>: " + item.desc + "</li>";
      });
      html += "</ul>";
    }
    if (!html) html = "<p>No description available.</p>";

    const popup = document.createElement("div");
    popup.className = "fides-vocab-popup";
    popup.setAttribute("role", "dialog");
    popup.setAttribute("aria-label", "Field explanation");
    popup.innerHTML = html;
    const overlay = document.createElement("div");
    overlay.className = "fides-vocab-overlay";
    document.body.appendChild(overlay);
    document.body.appendChild(popup);

    const margin = 20;
    const rect = button.getBoundingClientRect();
    const w = window.innerWidth;
    const h = window.innerHeight;
    const pw = popup.offsetWidth;
    const ph = popup.offsetHeight;
    const left = Math.max(margin, Math.min(rect.right + 40, w - pw - margin));
    const top = Math.max(margin, Math.min((h - ph) / 2, h - ph - margin));
    popup.style.left = left + "px";
    popup.style.top = top + "px";

    setTimeout(() => {
      overlay.classList.add("visible");
      popup.classList.add("visible");
    }, 10);

    const close = (e) => {
      if (e && e.target.closest && e.target.closest(".fides-vocab-popup")) return;
      hideVocabularyPopup();
      document.removeEventListener("click", close, true);
      document.removeEventListener("keydown", onKeydown);
    };
    function onKeydown(e) {
      if (e.key === "Escape") close();
    }
    document.addEventListener("keydown", onKeydown);
    setTimeout(() => document.addEventListener("click", close, true), 0);
  }

  function initFormVocabularyInfo(containerEl) {
    if (!vocabulary) return;
    hideVocabularyPopup();
    containerEl.querySelectorAll(".fides-vocab-info").forEach((btn) => btn.remove());
    containerEl.querySelectorAll(".fides-form-row[data-vocab-field]").forEach((groupEl) => {
      const fieldKey = groupEl.getAttribute("data-vocab-field") || "";
      const vocabKey = FORM_FIELD_TO_VOCAB[fieldKey] || fieldKey;
      if (!vocabulary[vocabKey]) return;
      const labelEl = groupEl.querySelector(":scope > .fides-form-label, :scope > label");
      if (!labelEl) return;

      const infoBtn = document.createElement("button");
      infoBtn.type = "button";
      infoBtn.className = "fides-vocab-info";
      infoBtn.dataset.group = vocabKey;
      infoBtn.setAttribute("aria-label", "Show help for this field");
      infoBtn.setAttribute("title", "Show help");
      infoBtn.textContent = "i";
      infoBtn.addEventListener("click", function (e) {
        e.preventDefault();
        e.stopPropagation();
        showFormVocabularyPopup(e.currentTarget, groupEl, fieldKey, vocabKey);
      });

      const parent = labelEl.parentNode;
      if (parent && parent.classList && parent.classList.contains("fides-form-label-with-info")) {
        parent.appendChild(infoBtn);
        return;
      }
      const wrapper = document.createElement("div");
      wrapper.className = "fides-form-label-with-info";
      parent.insertBefore(wrapper, labelEl);
      wrapper.appendChild(labelEl);
      wrapper.appendChild(infoBtn);
    });
  }

  if (VOCABULARY_URL || VOCABULARY_FALLBACK_URL) {
    loadVocabulary(VOCABULARY_URL, VOCABULARY_FALLBACK_URL)
      .then((terms) => {
        vocabulary = terms;
        if (vocabulary) initFormVocabularyInfo(root);
      })
      .catch(() => {});
  }
})();
