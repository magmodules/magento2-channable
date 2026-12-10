/*
 * Copyright Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */

import { expect, test } from '@playwright/test';
import ChannableApi from 'Services/ChannableApi';

const channableApi = new ChannableApi();

const PRODUCT_ID = parseInt(process.env.PRODUCT_ID || '1', 10);
const CONFIG_BASE = 'magmodules_channable_marketplace/order';

/**
 * An FBB/LVB order is shipped by the marketplace, so the stock it consumes was never in this
 * warehouse. "Disregard stock for FBB/LVB Orders" exists to keep the import from deducting it
 * anyway, and it does that through plugins on the inventory services. A plugin declared on a class
 * name that does not exist is never matched and simply never runs, which is how that setting
 * quietly stopped working for several releases.
 */
test.describe('LVB orders and stock movement', () => {
  const importLvbOrder = async (baseURL: string) => {
    const orderData = channableApi.buildOrderData({
      productId: PRODUCT_ID,
      orderStatus: 'shipped',
      channableId: String(Date.now()).slice(-9),
    });

    const response = await channableApi.postOrder(baseURL, orderData);
    expect(response.validated, `import failed: ${JSON.stringify(response)}`).toBe('true');

    return response;
  };

  test.beforeEach(async ({}, testInfo) => {
    const baseURL = testInfo.project.use.baseURL!;
    await channableApi.setMagentoConfig(baseURL, {
      'magmodules_channable_marketplace/general/enable': '1',
      [`${CONFIG_BASE}/lvb`]: '1',
      // MSI deducts a source quantity when a shipment is created, not when the order is placed,
      // so the order has to be shipped for the plugin to have anything to skip.
      [`${CONFIG_BASE}/lvb_ship`]: '1',
    });
  });

  test('stock stays put when stock is disregarded for LVB orders', async ({}, testInfo) => {
    const baseURL = testInfo.project.use.baseURL!;

    const before = channableApi.getSourceQty(PRODUCT_ID);
    test.skip(before === null, 'Needs database access to read the source quantity');

    await channableApi.setMagentoConfig(baseURL, { [`${CONFIG_BASE}/lvb_stock`]: '1' });
    await importLvbOrder(baseURL);

    expect(channableApi.getSourceQty(PRODUCT_ID)).toBe(before);
  });

  test('stock is deducted when the setting is off', async ({}, testInfo) => {
    const baseURL = testInfo.project.use.baseURL!;

    const before = channableApi.getSourceQty(PRODUCT_ID);
    test.skip(before === null, 'Needs database access to read the source quantity');

    // The counterpart: without the setting the import behaves like any other order, so a quantity
    // that never moves would mean the test cannot tell the two apart.
    await channableApi.setMagentoConfig(baseURL, { [`${CONFIG_BASE}/lvb_stock`]: '0' });
    await importLvbOrder(baseURL);

    expect(channableApi.getSourceQty(PRODUCT_ID)).toBeLessThan(before!);
  });

  test.afterAll(async ({}, testInfo) => {
    const baseURL = testInfo.project.use.baseURL!;
    await channableApi.setMagentoConfig(baseURL, {
      [`${CONFIG_BASE}/lvb`]: '0',
      [`${CONFIG_BASE}/lvb_ship`]: '0',
      [`${CONFIG_BASE}/lvb_stock`]: '0',
    });
  });
});
