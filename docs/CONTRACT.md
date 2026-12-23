# Wallet Connector Catalog contract

The Wallet Connector Catalog describes products that integrate relying-party and issuer backends with wallets. It is a role/integration projection, not a replacement for the Wallet Catalog.

## Product boundary

- Keep products with Holder functionality in Wallet Catalog.
- Put products without Holder functionality that issue or verify through wallet protocols in this catalog.
- Represent one hybrid product in both catalogs and set `walletRef.walletCatalogId` on its connector record.
- Model separate products from one provider independently; sharing an `orgId` does not imply that they are the same product.
- Never migrate solely because an organizational wallet lacks the `holder` capability. Treat that as an audit candidate.

## References

- `orgId` must exist in Organization Catalog.
- `walletRef.walletCatalogId` must identify an organizational wallet with the same `orgId`.
- `walletCompatibility` may contain only IDs of personal wallets.
- Connector IDs are globally unique.
- `qeaa_provider` requires Organization Catalog QTSP evidence containing the `QEAA` trust-service code.

The crawler enforces these rules before writing `data/aggregated.json`.

## Required fields

The source schema only requires `id`, `name` and `description` per connector, so listings can be prepared with partial information. The WordPress submit/update forms (and the PHP normalizer) still require connector functions, deployment model, license, VC formats, backend integrations and the protocols that match the selected functions, so organizations complete them when they update their listing. Conditional rules remain: `licenseOther` only with license `other`, and the eIDAS role requirements.

## Taxonomies

Shared wallet taxonomies retain their canonical field names and values: `vcFormat`, `issuanceProtocols`, `presentationProtocols`, `interoperabilityProfiles`, `credentialStatusMethods`, `deploymentModel`, `openSource`, and `license`. `status` is optional and no longer shown in the UI. `deploymentModel` keeps the wallet catalog values (`saas`, `on_premises`, `hybrid`); the forms present it as two checkboxes, where both checked means `hybrid`.

Connector-specific fields are:

- `connectorFunctions`: `issuer`, `verifier`
- `backendIntegrations`: `oidc_oauth2`, `saml2`, `rest_api`, `webhooks`, `server_sdk`, `other`
- `frontendIntegrations`: `hosted_ui_redirect`, `headless_api`, `frontend_sdk`, `web_component`, `other`
- `managedService`: boolean retained on existing records and no longer collected or filtered. An eIDAS role requires `deploymentModel` `saas` or `hybrid` instead. Still `false` or absent for `on_premises`. Replaces the former `serviceModels` array; `certificateManagement` was removed.
- `eidasRoles`: `rp_intermediary`, `eaa_provider`, `qeaa_provider`

## Media (Pro)

`media` is optional and mirrors the Wallet Catalog `WalletMedia`: `media.videos` (max 3 YouTube/Vimeo URLs) and `media.images` (max 10 screenshot/product image URLs); at least one of them when present. It is a Pro-only field: the WordPress export strips it for Community listings and the connector modal only shows it for Pro/full listings.

“EUDI Wallet Connector” is derived from `interoperabilityProfiles` containing `EUDI Wallet ARF`; it is not stored as a source boolean.
