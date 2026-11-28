import type { VercelRequest, VercelResponse } from '@vercel/node';

const stringArray = {
  type: 'array',
  items: { type: 'string' },
};

const spec = {
  openapi: '3.1.0',
  info: {
    title: 'FIDES Wallet Connector Catalog API',
    version: '1.0.0',
    description:
      'Public API for wallet connector products: issuer and verifier services that connect an application to a digital wallet. Not live on the FIDES gateway until FIDES_WALLET_CONNECTOR_CATALOG_ORIGIN is set.',
  },
  servers: [{ url: '/api/public' }],
  paths: {
    '/connector': {
      get: {
        summary: 'List wallet connectors',
        operationId: 'listConnectors',
        parameters: [
          {
            name: 'search',
            in: 'query',
            schema: { type: 'string' },
            description: 'Search name, id, description, organization, website, or pricing',
          },
          {
            name: 'country',
            in: 'query',
            schema: { type: 'string' },
            description: 'ISO 3166-1 alpha-2 country of the providing organization',
          },
          {
            name: 'orgId',
            in: 'query',
            schema: { type: 'string' },
            description: "Owning organization id, e.g. 'org:affinidi'",
          },
          {
            name: 'connectorFunction',
            in: 'query',
            schema: { type: 'array', items: { type: 'string', enum: ['issuer', 'verifier'] } },
            description: 'Capability. Repeat or comma-separate to match any (OR).',
          },
          {
            name: 'deploymentModel',
            in: 'query',
            schema: {
              type: 'array',
              items: { type: 'string', enum: ['saas', 'on_premises', 'hybrid'] },
            },
            description: 'Exact deployment model. Hybrid is its own value (OR).',
          },
          {
            name: 'openSource',
            in: 'query',
            schema: { type: 'boolean' },
            description: 'true for open source, false for proprietary',
          },
          {
            name: 'status',
            in: 'query',
            schema: {
              type: 'array',
              items: {
                type: 'string',
                enum: ['development', 'beta', 'production', 'deprecated'],
              },
            },
            description: 'Operational status (OR).',
          },
          {
            name: 'vcFormat',
            in: 'query',
            schema: stringArray,
            description: 'Credential format code (OR).',
          },
          {
            name: 'backendIntegration',
            in: 'query',
            schema: stringArray,
            description: 'Backend integration code (OR).',
          },
          {
            name: 'frontendIntegration',
            in: 'query',
            schema: stringArray,
            description: 'Frontend integration code (OR).',
          },
          {
            name: 'serviceModel',
            in: 'query',
            schema: {
              type: 'array',
              items: {
                type: 'string',
                enum: ['software_only', 'managed_verification', 'managed_issuance'],
              },
            },
            description: 'Service model (OR).',
          },
          {
            name: 'interoperabilityProfile',
            in: 'query',
            schema: stringArray,
            description: 'Interoperability profile name (OR), e.g. EUDI Wallet ARF.',
          },
          {
            name: 'eudi',
            in: 'query',
            schema: { type: 'boolean' },
            description: 'true keeps connectors flagged as EUDI Wallet Connectors',
          },
          {
            name: 'rpIntermediary',
            in: 'query',
            schema: { type: 'boolean' },
            description: 'true keeps connectors with the eIDAS rp_intermediary role',
          },
          {
            name: 'sort',
            in: 'query',
            schema: { type: 'string', enum: ['name', 'status', 'country', 'updatedAt'] },
            description: 'Sort field. Default name.',
          },
          {
            name: 'direction',
            in: 'query',
            schema: { type: 'string', enum: ['asc', 'desc'] },
            description: 'Sort direction. Default asc.',
          },
          {
            name: 'page',
            in: 'query',
            schema: { type: 'integer', minimum: 0 },
            description: 'Zero-based page. Default 0.',
          },
          {
            name: 'size',
            in: 'query',
            schema: { type: 'integer', minimum: 1, maximum: 100 },
            description: 'Page size. Default 20, maximum 100.',
          },
        ],
        responses: {
          '200': {
            description: 'One page of wallet connectors',
            content: {
              'application/json': {
                schema: {
                  type: 'object',
                  properties: {
                    content: { type: 'array', items: { $ref: '#/components/schemas/Connector' } },
                    totalElements: { type: 'integer' },
                    totalPages: { type: 'integer' },
                    number: { type: 'integer' },
                    size: { type: 'integer' },
                  },
                },
              },
            },
          },
        },
      },
    },
    '/connector/{id}': {
      get: {
        summary: 'Get one wallet connector',
        operationId: 'getConnector',
        parameters: [
          {
            name: 'id',
            in: 'path',
            required: true,
            schema: { type: 'string' },
            description: "Catalog id, e.g. 'affinidi-portal-connector'",
          },
        ],
        responses: {
          '200': {
            description: 'The connector',
            content: {
              'application/json': { schema: { $ref: '#/components/schemas/Connector' } },
            },
          },
          '404': { description: 'Connector not found' },
        },
      },
    },
  },
  components: {
    schemas: {
      Connector: {
        type: 'object',
        required: ['id', 'name'],
        properties: {
          id: { type: 'string' },
          name: { type: 'string' },
          description: { type: 'string' },
          pricing: { type: 'string' },
          website: { type: 'string' },
          connectorFunctions: stringArray,
          deploymentModel: { type: 'string' },
          openSource: { type: 'boolean' },
          license: { type: 'string' },
          status: { type: 'string' },
          vcFormat: stringArray,
          serviceModels: stringArray,
          eidasRoles: stringArray,
          orgId: { type: 'string' },
          isEudiWalletConnector: { type: 'boolean' },
          organization: { type: 'object' },
          updatedAt: { type: 'string' },
        },
      },
    },
  },
};

export default function handler(req: VercelRequest, res: VercelResponse): void {
  res.setHeader('Access-Control-Allow-Origin', '*');
  res.setHeader('Cache-Control', 's-maxage=3600, stale-while-revalidate=86400');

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

  res.status(200).json(spec);
}
