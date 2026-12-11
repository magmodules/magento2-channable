/*
 * Copyright Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */

import {expect, Page, test} from '@playwright/test';
import ChannableApi from 'Services/ChannableApi';

const api = new ChannableApi();

const PRODUCT_ID = parseInt(process.env.PRODUCT_ID || '1', 10);
const RETURNS_ENABLE = 'magmodules_channable_marketplace/returns/enable';

/**
 * Markup that leaves a trace when it is rendered as HTML: the broken image fires onerror, which
 * sets a flag on the window. The marker makes the grid row findable.
 */
function payload(marker: string): string {
  return `<img src=x onerror="window.__channableXss=1">${marker}`;
}

async function expectRowShowsMarkupAsText(page: Page, marker: string): Promise<void> {
  const row = page.locator('tr.data-row', { hasText: marker }).first();
  await expect(row).toBeAttached({ timeout: 30000 });

  expect(await row.locator('img, script, [onerror]').count()).toBe(0);
  expect(await row.textContent()).toContain('<img src=x');
  expect(await page.evaluate(() => (window as any).__channableXss)).toBeUndefined();
}

test.describe('Grid escaping: marketplace data is shown as text', () => {
  test.beforeAll(async ({}, testInfo) => {
    // Without this a direct admin URL lands on the dashboard instead of the grid.
    await api.setMagentoConfig(testInfo.project.use.baseURL!, {
      [RETURNS_ENABLE]: '1',
      'admin/security/use_form_key': '0',
    });
  });

  test('Returns grid — markup in reason, comment, item and order number', async ({ page, baseURL }) => {
    const id = String(Math.floor(Math.random() * 900000) + 100000);
    const marker = `E2E-RETURN-${id}`;
    const response = await api.postReturn(baseURL, {
      status: 'new',
      channel_name: 'Channable',
      channel_id: `E2E-${id}`,
      channable_id: id,
      item: {
        id: PRODUCT_ID,
        order_id: payload(marker),
        gtin: payload(marker),
        title: payload(marker),
        quantity: 1,
        reason: payload(marker),
        comment: payload(marker),
      },
      customer: { gender: 'male', first_name: 'E2E', last_name: 'Test', email: 'contact+e2etest@magmodules.eu' },
      address: { first_name: 'E2E', last_name: 'Test', street: 'Ramstraat', house_number: '31', city: 'Utrecht', country_code: 'NL', zip_code: '3581 HD' },
      meta: { channel_return_id: `${id}-return`, channel_order_id: `${id}-order` },
    });
    expect(String(response.validated), JSON.stringify(response)).toBe('true');

    await page.goto('/admin/channable/returns/index');
    await expectRowShowsMarkupAsText(page, marker);

    const row = page.locator('tr.data-row', { hasText: marker }).first();
    // reason + comment, item title + GTIN, order number
    expect((await row.textContent()).split('<img src=x').length - 1).toBeGreaterThanOrEqual(5);
  });

  test('Orders grid — markup in customer, address and product data', async ({ page, baseURL }) => {
    const id = String(Math.floor(Math.random() * 900000) + 100000);
    const marker = `E2E-ORDER-${id}`;
    const orderData = api.buildOrderData({ productId: PRODUCT_ID, channableId: id });

    for (const section of ['customer', 'billing', 'shipping']) {
      orderData[section].first_name = payload(marker);
      orderData[section].last_name = payload(marker);
      orderData[section].company = payload(marker);
    }
    orderData.billing.street = payload(marker);
    orderData.shipping.street = payload(marker);
    orderData.products[0].title = payload(marker);

    // Magento may refuse to place an order with markup in the name. The Channable order row is
    // stored either way, and that row is what the grid renders.
    await api.postOrder(baseURL, orderData);

    await page.goto('/admin/channable/order/index');
    await expectRowShowsMarkupAsText(page, marker);
  });
});
