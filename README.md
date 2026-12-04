# FIDES Wallet Connector Catalog

Catalog of issuer and verifier connector products that integrate applications with digital wallets.

## Contribute with your AI agent

You can add or edit a wallet connector yourself, or let your AI coding agent (Cursor, Claude Code, Codex, Copilot) do it and open a pull request.

1. Fork this repository and open it in your agent.
2. Ask it, for example: *"Read `AGENTS.md` and add or edit a wallet connector for Acme Identity (use your own organization name). Validate it and prepare a pull request."*
3. The agent follows [`AGENTS.md`](AGENTS.md): it edits only `community-catalogs/<slug>/wallet-connector-catalog.json`, validates against the schema, and writes the PR description with sources.
4. A maintainer reviews every pull request before it is merged.

Review what the agent wrote before you submit. You are responsible for the accuracy of the data.

> The organization must already exist in the [Organization Catalog](https://github.com/FIDEScommunity/fides-organization-catalog). Items managed through the FIDES WordPress forms are overwritten on sync, so change those through the form instead.

## Commands

```bash
npm install
npm run validate
npm test
npm run crawl
npm run migration-report
npm run build
```

The crawler validates source JSON against the v1 schema and checks Organization Catalog and Wallet Catalog references before writing the aggregate and WordPress snapshot.

See [the contract](docs/CONTRACT.md) for product-boundary and reference rules.

## Public API

Prepared, not deployed. `GET /api/public/connector` and `GET /api/public/connector/{id}` read `data/aggregated.json` (Vercel copies it to `lib/aggregated.deploy.json` at build time). OpenAPI is `GET /api/public/api-docs`.

Leave this project undeployed, and leave `FIDES_WALLET_CONNECTOR_CATALOG_ORIGIN` unset on the API gateway, until `https://fides.community/ecosystem-explorer/wallet-connectors/` and `/connector/{id}/` exist. The gateway then proxies the same paths and registers `search_connectors` / `get_connector`.

## GitHub Actions configuration

The `wp-submissions-sync` workflow needs this repository configuration (not stored in the repo):

- Actions variable `WP_EXPORT_URL`: WordPress export endpoint URL.
- Actions secret `WP_INVALIDATE_SECRET`: shared secret for the WordPress export/invalidate endpoints.
