/**
 * GET /api/public/connector
 * Paginated wallet connector list. Filters use OR within a repeated parameter.
 */

import type { VercelRequest, VercelResponse } from '@vercel/node';
import { loadConnectors, queryConnectors } from '../../lib/connectorPublicApi.js';

export default function handler(req: VercelRequest, res: VercelResponse): void {
  res.setHeader('Access-Control-Allow-Origin', '*');
  res.setHeader('Cache-Control', 's-maxage=300, stale-while-revalidate=600');

  if (req.method === 'OPTIONS') {
    res.setHeader('Access-Control-Allow-Methods', 'GET,OPTIONS');
    res.setHeader('Access-Control-Allow-Headers', 'Content-Type');
    res.status(204).end();
    return;
  }

  if (req.method !== 'GET') {
    res.setHeader('Allow', 'GET, OPTIONS');
    res.status(405).json({
      message: 'Method not allowed',
      timestamp: new Date().toISOString(),
    });
    return;
  }

  res.status(200).json(queryConnectors(loadConnectors(), req.query));
}
