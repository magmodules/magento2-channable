/*
 * Copyright Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */

import { expect, test } from '@playwright/test';
import ChannableApi from 'Services/ChannableApi';

const channableApi = new ChannableApi();

const PRODUCT_ID = parseInt(process.env.PRODUCT_ID || '1', 10);
const SECOND_STORE_CODE = 'second_store';

/**
 * Channable reoffers an order whenever it receives an error, and it cannot know that the import
 * failed only after the order had already been placed. Without a guard that second attempt creates
 * a second Magento order for the same marketplace order.
 */
test.describe('Order import: the same Channable order imports once', () => {
  test('a repeated push returns the existing order instead of creating a second one', async ({}, testInfo) => {
    const baseURL = testInfo.project.use.baseURL!;
    const channableId = String(Date.now()).slice(-9);

    const orderData = channableApi.buildOrderData({
      productId: PRODUCT_ID,
      channableId,
      channelId: `DUP-${channableId}`,
    });

    const first = await channableApi.postOrder(baseURL, orderData);
    expect(first.validated, `first push failed: ${JSON.stringify(first)}`).toBe('true');
    expect(first.order_id).toBeTruthy();

    const second = await channableApi.postOrder(baseURL, orderData);

    // Channable must be told the order exists, not handed an error that makes it try again.
    expect(second.validated, `second push failed: ${JSON.stringify(second)}`).toBe('true');
    expect(second.order_id).toBe(first.order_id);
  });

  test('the same Channable order can still import into a second store', async ({}, testInfo) => {
    const baseURL = testInfo.project.use.baseURL!;
    const secondStoreId = channableApi.ensureSecondStoreView(SECOND_STORE_CODE);
    test.skip(!secondStoreId, 'Needs a second store view to import the same order into two stores');

    const channableId = String(Date.now()).slice(-9);

    const orderData = channableApi.buildOrderData({
      productId: PRODUCT_ID,
      channableId,
      channelId: `SPLIT-${channableId}`,
    });

    const first = await channableApi.postOrder(baseURL, orderData, 1);
    expect(first.validated, `first store push failed: ${JSON.stringify(first)}`).toBe('true');

    // An order split over two stores - say a helmet from one and gloves from the other - arrives
    // twice under one Channable id, so the guard must be per store and not per Channable order.
    const second = await channableApi.postOrder(baseURL, orderData, secondStoreId!);
    expect(second.validated, `second store push failed: ${JSON.stringify(second)}`).toBe('true');
    expect(second.order_id).not.toBe(first.order_id);
  });
});
