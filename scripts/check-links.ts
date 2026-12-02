/**
 * Linkcheck script for the wallet connector catalog.
 * Reads data/aggregated.json, collects all URLs from connectors and their
 * organizations, checks each unique URL with HEAD→GET fallback and retries,
 * and writes data/linkcheck-report.json + data/linkcheck-summary.md.
 */

import { readFileSync, writeFileSync } from 'node:fs';
import { join } from 'node:path';

const AGGREGATED_PATH = join(process.cwd(), 'data/aggregated.json');
const REPORT_JSON_PATH = join(process.cwd(), 'data/linkcheck-report.json');
const REPORT_MD_PATH = join(process.cwd(), 'data/linkcheck-summary.md');
const REQUEST_TIMEOUT_MS = 12_000;
const DELAY_BETWEEN_REQUESTS_MS = 350;
const MAX_ATTEMPTS = 3;
const USER_AGENT =
  'Mozilla/5.0 (compatible; FIDES-Wallet-Connector-Catalog-Linkcheck/1.0; +https://fides.community)';
const SOFT_OK_STATUSES = new Set([401, 403]);
const RETRY_STATUSES = new Set([408, 425, 429, 500, 502, 503, 504]);

interface LinkContext {
  itemId: string;
  field: string;
  providerName: string;
}

type UrlMap = Map<string, { contexts: LinkContext[] }>;

interface ConnectorItem {
  id: string;
  name?: string;
  website?: string;
  logo?: string;
  documentation?: string;
  repository?: string;
  playgroundUrls?: string[];
  media?: { videos?: string[]; images?: string[] };
  organization?: { name?: string; website?: string; logoUri?: string };
}

interface AggregatedData {
  connectors: ConnectorItem[];
}

interface CheckResult {
  ok: boolean;
  status?: number;
  error?: string;
  via?: string;
  softOk?: boolean;
}

function isHttpUrl(value: unknown): value is string {
  return typeof value === 'string' && (value.startsWith('http://') || value.startsWith('https://'));
}

function addUrl(map: UrlMap, url: unknown, context: LinkContext): void {
  if (!isHttpUrl(url)) return;
  const normalized = url.trim();
  const existing = map.get(normalized);
  if (existing) {
    if (!existing.contexts.some((c) => c.itemId === context.itemId && c.field === context.field)) {
      existing.contexts.push(context);
    }
  } else {
    map.set(normalized, { contexts: [context] });
  }
}

function collectConnectorUrls(connectors: ConnectorItem[], map: UrlMap): void {
  for (const connector of connectors) {
    const providerName = connector.organization?.name ?? 'Unknown';
    const ctx = (field: string): LinkContext => ({ itemId: connector.id, field, providerName });

    addUrl(map, connector.website, ctx('website'));
    addUrl(map, connector.logo, ctx('logo'));
    addUrl(map, connector.documentation, ctx('documentation'));
    addUrl(map, connector.repository, ctx('repository'));
    for (const url of connector.playgroundUrls ?? []) addUrl(map, url, ctx('playgroundUrls'));
    for (const url of connector.media?.videos ?? []) addUrl(map, url, ctx('media.videos'));
    for (const url of connector.media?.images ?? []) addUrl(map, url, ctx('media.images'));
    addUrl(map, connector.organization?.website, ctx('organization.website'));
    addUrl(map, connector.organization?.logoUri, ctx('organization.logoUri'));
  }
}

function shouldSkipUrl(url: string): string | null {
  try {
    const parsed = new URL(url);
    if (
      (parsed.hostname === 'www.google.com' || parsed.hostname === 'google.com') &&
      parsed.pathname === '/s2/favicons'
    ) {
      return 'Google favicon helper URLs are excluded (often flaky for automated checks).';
    }
  } catch {
    return 'Invalid URL.';
  }
  return null;
}

function sleep(ms: number): Promise<void> {
  return new Promise((resolve) => setTimeout(resolve, ms));
}

async function fetchWithMethod(
  url: string,
  method: 'HEAD' | 'GET',
): Promise<{ ok: boolean; status: number; softOk: boolean }> {
  const headers: Record<string, string> = { 'User-Agent': USER_AGENT, Accept: '*/*' };
  if (method === 'GET') headers.Range = 'bytes=0-0';

  const response = await fetch(url, {
    method,
    redirect: 'follow',
    signal: AbortSignal.timeout(REQUEST_TIMEOUT_MS),
    headers,
  });

  const status = response.status;
  if (status >= 200 && status < 400) return { ok: true, status, softOk: false };
  if (SOFT_OK_STATUSES.has(status)) return { ok: true, status, softOk: true };
  return { ok: false, status, softOk: false };
}

function shouldRetryWithGetAfterHead(status: number | undefined): boolean {
  if (status === undefined) return true;
  return [400, 403, 404, 405, 406].includes(status);
}

async function checkOnce(url: string): Promise<CheckResult> {
  try {
    const head = await fetchWithMethod(url, 'HEAD');
    if (head.ok) return { ok: true, status: head.status, via: 'HEAD', softOk: head.softOk };
    if (!shouldRetryWithGetAfterHead(head.status)) {
      return { ok: false, status: head.status, error: `HTTP ${head.status}`, via: 'HEAD' };
    }
    const get = await fetchWithMethod(url, 'GET');
    if (get.ok) return { ok: true, status: get.status, via: 'GET', softOk: get.softOk };
    return {
      ok: false,
      status: get.status,
      error: `HTTP ${get.status} (HEAD was ${head.status})`,
      via: 'GET',
    };
  } catch (error) {
    const headError = error instanceof Error ? error.message : String(error);
    try {
      const get = await fetchWithMethod(url, 'GET');
      if (get.ok) return { ok: true, status: get.status, via: 'GET', softOk: get.softOk };
      return { ok: false, status: get.status, error: `${headError}; GET HTTP ${get.status}`, via: 'GET' };
    } catch (getError) {
      const message = getError instanceof Error ? getError.message : String(getError);
      return { ok: false, error: `${headError}; GET: ${message}` };
    }
  }
}

async function checkUrl(url: string): Promise<CheckResult> {
  let last: CheckResult | undefined;
  for (let attempt = 1; attempt <= MAX_ATTEMPTS; attempt++) {
    last = await checkOnce(url);
    if (last.ok) return last;

    const retryable = last.status === undefined || RETRY_STATUSES.has(last.status);
    if (!retryable || attempt === MAX_ATTEMPTS) {
      if (last.status === 429 || last.status === 503) {
        return { ok: true, status: last.status, via: last.via, softOk: true };
      }
      return last;
    }
    await sleep(800 * attempt);
  }
  return last ?? { ok: false, error: 'Unknown error' };
}

interface BrokenEntry {
  url: string;
  status?: number;
  error: string;
  via?: string;
  contexts: LinkContext[];
}

async function main(): Promise<void> {
  const data = JSON.parse(readFileSync(AGGREGATED_PATH, 'utf8')) as AggregatedData;
  const urlToContexts: UrlMap = new Map();
  collectConnectorUrls(data.connectors ?? [], urlToContexts);

  const skipped: Array<{ url: string; reason: string }> = [];
  const uniqueUrls: string[] = [];
  for (const url of urlToContexts.keys()) {
    const reason = shouldSkipUrl(url);
    if (reason) skipped.push({ url, reason });
    else uniqueUrls.push(url);
  }

  const totalCatalogUrls = urlToContexts.size;
  const totalUrls = uniqueUrls.length;
  console.log(`Checking ${totalUrls} unique URL(s) (${skipped.length} skipped)...`);

  const broken: BrokenEntry[] = [];
  const softOk: Array<{ url: string; status: number }> = [];
  let checked = 0;
  for (const url of uniqueUrls) {
    const result = await checkUrl(url);
    if (result.ok && result.softOk && result.status !== undefined) {
      softOk.push({ url, status: result.status });
    } else if (!result.ok) {
      broken.push({
        url,
        status: result.status,
        error: result.error ?? 'Unknown error',
        via: result.via,
        contexts: urlToContexts.get(url)!.contexts,
      });
    }
    checked++;
    if (checked % 50 === 0) console.log(`  ${checked}/${totalUrls}`);
    await sleep(DELAY_BETWEEN_REQUESTS_MS);
  }

  const byProvider: Record<string, Array<{ url: string; error: string; status?: number }>> = {};
  for (const entry of broken) {
    for (const ctx of entry.contexts) {
      const list = (byProvider[ctx.providerName] ??= []);
      if (!list.some((item) => item.url === entry.url)) {
        list.push({ url: entry.url, error: entry.error, status: entry.status });
      }
    }
  }

  const runAt = new Date().toISOString();
  const report = {
    runAt,
    totalCatalogUrls,
    skippedCount: skipped.length,
    skipped: skipped.length > 0 ? skipped : undefined,
    softOkCount: softOk.length,
    softOk: softOk.length > 0 ? softOk : undefined,
    totalUrls,
    brokenCount: broken.length,
    broken,
    byProvider,
  };
  writeFileSync(REPORT_JSON_PATH, JSON.stringify(report, null, 2), 'utf8');
  console.log(`Report written to ${REPORT_JSON_PATH}`);

  let md = `# Wallet connector catalog linkcheck – ${runAt.slice(0, 10)}\n\n`;
  md += `- **Catalog URLs collected:** ${totalCatalogUrls}\n`;
  if (skipped.length > 0) md += `- **Skipped (excluded):** ${skipped.length}\n`;
  md += `- **URLs checked:** ${totalUrls}\n`;
  if (softOk.length > 0) md += `- **Soft-OK (401/403/429/503 soft):** ${softOk.length}\n`;
  md += `- **Broken:** ${broken.length}\n\n`;
  if (broken.length > 0) {
    md += `## Broken links by provider\n\n`;
    for (const [providerName, urls] of Object.entries(byProvider)) {
      md += `### ${providerName}\n`;
      for (const item of urls) md += `- ${item.url} — ${item.error}\n`;
      md += `\n`;
    }
  }
  writeFileSync(REPORT_MD_PATH, md, 'utf8');
  console.log(`Summary written to ${REPORT_MD_PATH}`);
}

main().catch((error) => {
  console.error(error);
  process.exit(1);
});
