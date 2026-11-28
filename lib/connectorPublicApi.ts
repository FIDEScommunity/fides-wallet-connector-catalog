/**
 * Public read API for the wallet connector catalog.
 *
 * Vercel treats every TypeScript file under `api/` as a route, so the loader
 * and query logic live here. Deploy this project only after
 * /ecosystem-explorer/wallet-connectors/ exists. Until
 * FIDES_WALLET_CONNECTOR_CATALOG_ORIGIN is set on the gateway, nothing here
 * is advertised.
 */

import fs from 'node:fs';
import path from 'node:path';

export interface PublicOrganization {
  id?: string;
  name?: string;
  country?: string;
  website?: string;
  logoUri?: string;
  catalogTier?: string;
  catalogListingDepth?: string;
}

export interface PublicConnector {
  id: string;
  name: string;
  description?: string;
  pricing?: string;
  website?: string;
  documentation?: string;
  repository?: string;
  playgroundUrls?: string[];
  connectorFunctions?: string[];
  deploymentModel?: string;
  openSource?: boolean;
  license?: string;
  status?: string;
  vcFormat?: string[];
  issuanceProtocols?: string[];
  presentationProtocols?: string[];
  interoperabilityProfiles?: string[];
  backendIntegrations?: string[];
  frontendIntegrations?: string[];
  serviceModels?: string[];
  eidasRoles?: string[];
  orgId?: string;
  organization?: PublicOrganization;
  isEudiWalletConnector?: boolean;
  catalogTier?: string;
  updatedAt?: string;
  [key: string]: unknown;
}

export interface ConnectorListQuery {
  [key: string]: string | string[] | undefined;
}

export interface ConnectorListPage {
  content: PublicConnector[];
  totalElements: number;
  totalPages: number;
  number: number;
  size: number;
}

const CACHE_TTL_MS = 60_000;
const DEFAULT_PAGE_SIZE = 20;
const MAX_PAGE_SIZE = 100;

let dataCache: PublicConnector[] | null = null;
let lastLoad = 0;

function readAggregateFile(): string {
  const staged = path.join(process.cwd(), 'lib', 'aggregated.deploy.json');
  const source = path.join(process.cwd(), 'data', 'aggregated.json');
  const file = fs.existsSync(staged) ? staged : source;
  return fs.readFileSync(file, 'utf8');
}

/** Drop the local source path. Crawl timestamps stay, matching the other catalogs. */
export function toPublicConnector(raw: PublicConnector): PublicConnector {
  const copy: PublicConnector = { ...raw };
  delete copy.sourcePath;
  return copy;
}

export function loadConnectors(): PublicConnector[] {
  const now = Date.now();
  if (dataCache && now - lastLoad < CACHE_TTL_MS) return dataCache;
  const parsed = JSON.parse(readAggregateFile()) as { connectors?: PublicConnector[] };
  dataCache = (parsed.connectors ?? []).map(toPublicConnector);
  lastLoad = now;
  return dataCache;
}

/** Test hook. Production handlers rely on the short TTL instead. */
export function clearConnectorCache(): void {
  dataCache = null;
  lastLoad = 0;
}

function toNumber(val: unknown, fallback: number): number {
  const n = Number(Array.isArray(val) ? val[0] : val);
  return Number.isFinite(n) && n >= 0 ? Math.floor(n) : fallback;
}

function parseQueryArray(val: unknown): string[] {
  if (val == null) return [];
  const parts = Array.isArray(val) ? val : [val];
  return parts
    .flatMap((item) => String(item).split(','))
    .map((item) => item.trim())
    .filter((item) => item.length > 0);
}

function parseBool(val: unknown): boolean | undefined {
  const raw = Array.isArray(val) ? val[0] : val;
  if (raw === 'true') return true;
  if (raw === 'false') return false;
  return undefined;
}

function includesAny(values: string[] | undefined, selected: Set<string>): boolean {
  return (values ?? []).some((value) => selected.has(value));
}

function haystack(connector: PublicConnector): string {
  return [
    connector.name,
    connector.id,
    connector.description,
    connector.organization?.name,
    connector.website,
    connector.pricing,
  ]
    .filter((part): part is string => typeof part === 'string' && part.length > 0)
    .join(' ')
    .toLowerCase();
}

const STATUS_RANK: Record<string, number> = {
  development: 0,
  beta: 1,
  production: 2,
  deprecated: 3,
};

export function queryConnectors(
  connectors: PublicConnector[],
  query: ConnectorListQuery,
): ConnectorListPage {
  let list = connectors.slice();

  const search = typeof query.search === 'string' ? query.search.trim().toLowerCase() : '';
  const country = typeof query.country === 'string' ? query.country.trim().toUpperCase() : '';
  const orgId = typeof query.orgId === 'string' ? query.orgId.trim() : '';
  const functions = parseQueryArray(query.connectorFunction);
  const deploymentModels = parseQueryArray(query.deploymentModel);
  const statuses = parseQueryArray(query.status);
  const vcFormats = parseQueryArray(query.vcFormat);
  const backendIntegrations = parseQueryArray(query.backendIntegration);
  const frontendIntegrations = parseQueryArray(query.frontendIntegration);
  const serviceModels = parseQueryArray(query.serviceModel);
  const profiles = parseQueryArray(query.interoperabilityProfile);
  const openSource = parseBool(query.openSource);
  const eudi = parseBool(query.eudi);
  const rpIntermediary = parseBool(query.rpIntermediary);

  if (country) {
    list = list.filter(
      (connector) => (connector.organization?.country ?? '').toUpperCase() === country,
    );
  }
  if (orgId) list = list.filter((connector) => connector.orgId === orgId);
  if (functions.length > 0) {
    const selected = new Set(functions);
    list = list.filter((connector) => includesAny(connector.connectorFunctions, selected));
  }
  if (deploymentModels.length > 0) {
    const selected = new Set(deploymentModels);
    list = list.filter(
      (connector) =>
        typeof connector.deploymentModel === 'string' && selected.has(connector.deploymentModel),
    );
  }
  if (statuses.length > 0) {
    const selected = new Set(statuses);
    list = list.filter(
      (connector) => typeof connector.status === 'string' && selected.has(connector.status),
    );
  }
  if (vcFormats.length > 0) {
    const selected = new Set(vcFormats);
    list = list.filter((connector) => includesAny(connector.vcFormat, selected));
  }
  if (backendIntegrations.length > 0) {
    const selected = new Set(backendIntegrations);
    list = list.filter((connector) => includesAny(connector.backendIntegrations, selected));
  }
  if (frontendIntegrations.length > 0) {
    const selected = new Set(frontendIntegrations);
    list = list.filter((connector) => includesAny(connector.frontendIntegrations, selected));
  }
  if (serviceModels.length > 0) {
    const selected = new Set(serviceModels);
    list = list.filter((connector) => includesAny(connector.serviceModels, selected));
  }
  if (profiles.length > 0) {
    const selected = new Set(profiles);
    list = list.filter((connector) => includesAny(connector.interoperabilityProfiles, selected));
  }
  if (openSource !== undefined) {
    list = list.filter((connector) => connector.openSource === openSource);
  }
  if (eudi !== undefined) {
    list = list.filter((connector) => connector.isEudiWalletConnector === eudi);
  }
  if (rpIntermediary === true) {
    list = list.filter((connector) => (connector.eidasRoles ?? []).includes('rp_intermediary'));
  } else if (rpIntermediary === false) {
    list = list.filter((connector) => !(connector.eidasRoles ?? []).includes('rp_intermediary'));
  }
  if (search) {
    list = list.filter((connector) => haystack(connector).includes(search));
  }

  const sortField = typeof query.sort === 'string' ? query.sort : 'name';
  const sortDir = query.direction === 'desc' ? -1 : 1;
  list.sort((a, b) => {
    let cmp = 0;
    switch (sortField) {
      case 'status':
        cmp = (STATUS_RANK[a.status ?? ''] ?? 0) - (STATUS_RANK[b.status ?? ''] ?? 0);
        break;
      case 'country':
        cmp = (a.organization?.country ?? '').localeCompare(b.organization?.country ?? '');
        break;
      case 'updatedAt':
        cmp = (a.updatedAt ?? '').localeCompare(b.updatedAt ?? '');
        break;
      default:
        cmp = a.name.localeCompare(b.name);
    }
    if (cmp === 0) cmp = a.id.localeCompare(b.id);
    return cmp * sortDir;
  });

  const page = toNumber(query.page, 0);
  const size = Math.min(Math.max(toNumber(query.size, DEFAULT_PAGE_SIZE), 1), MAX_PAGE_SIZE);
  const start = page * size;

  return {
    content: list.slice(start, start + size),
    totalElements: list.length,
    totalPages: Math.ceil(list.length / size),
    number: page,
    size,
  };
}

export function findConnector(connectors: PublicConnector[], id: string): PublicConnector | undefined {
  return connectors.find((connector) => connector.id === id);
}
