import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import {
  clearConnectorCache,
  findConnector,
  loadConnectors,
  queryConnectors,
  toPublicConnector,
} from './connectorPublicApi.js';

describe('connector public API', () => {
  clearConnectorCache();
  const connectors = loadConnectors();

  it('loads the local aggregate without source paths', () => {
    assert.ok(connectors.length >= 30);
    assert.equal(
      connectors.some((connector) => connector.id === 'authologic-eudi-wallet-playground'),
      true,
    );
    for (const connector of connectors) {
      assert.equal(connector.sourcePath, undefined);
      assert.equal(typeof connector.id, 'string');
      assert.equal(typeof connector.name, 'string');
    }
  });

  it('applies the country and EUDI filters together', () => {
    const poland = queryConnectors(connectors, { country: 'PL', size: '100' });
    const polandEudi = queryConnectors(connectors, { country: 'PL', eudi: 'true', size: '100' });
    const polandOther = queryConnectors(connectors, { country: 'PL', eudi: 'false', size: '100' });

    assert.ok(poland.totalElements > 0);
    assert.ok(poland.content.every((c) => c.organization?.country === 'PL'));
    assert.ok(polandEudi.content.every((c) => c.isEudiWalletConnector === true));
    assert.ok(polandOther.content.every((c) => c.isEudiWalletConnector === false));
    assert.equal(polandEudi.totalElements + polandOther.totalElements, poland.totalElements);
    assert.ok(poland.content.some((c) => c.id === 'authologic-eudi-wallet-playground'));
  });

  it('filters by text, function and deployment model', () => {
    const sphereon = queryConnectors(connectors, { search: 'Sphereon', size: '50' });
    assert.ok(sphereon.totalElements >= 1);
    assert.ok(sphereon.content.every((connector) => /sphereon/i.test(connector.name)));

    const issuers = queryConnectors(connectors, { connectorFunction: 'issuer', size: '100' });
    assert.ok(issuers.totalElements > 0);
    assert.ok(
      issuers.content.every((connector) => connector.connectorFunctions?.includes('issuer')),
    );

    const hybrid = queryConnectors(connectors, { deploymentModel: 'hybrid', size: '100' });
    assert.ok(
      hybrid.content.every((connector) => connector.deploymentModel === 'hybrid'),
    );
  });

  it('paginates and finds one connector by id', () => {
    const page = queryConnectors(connectors, { page: '0', size: '2' });
    assert.equal(page.content.length, 2);
    assert.equal(page.size, 2);
    assert.equal(page.number, 0);
    assert.equal(page.totalElements, connectors.length);

    const found = findConnector(connectors, 'affinidi-portal-connector');
    assert.equal(found?.name, 'Affinidi Portal');
    assert.equal(findConnector(connectors, 'missing-connector'), undefined);
  });

  it('strips sourcePath from a raw record', () => {
    const published = toPublicConnector({
      id: 'example',
      name: 'Example',
      sourcePath: 'community-catalogs/example/wallet-connector-catalog.json',
    });
    assert.equal(published.sourcePath, undefined);
    assert.equal(published.name, 'Example');
  });
});
