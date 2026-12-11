/*
 * Copyright Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */

import {expect, Page, test} from '@playwright/test';
import ChannableApi from 'Services/ChannableApi';
import BackendLogin from 'Pages/backend/BackendLogin';
import {adminUrl} from 'Helpers/AdminUrl';

const channableApi = new ChannableApi();
const backendLogin = new BackendLogin();

const PRODUCT_ID = parseInt(process.env.PRODUCT_ID || '1', 10);
const CONFIG_BASE = 'magmodules_channable_marketplace/order';
const CONFIG_SECTION = 'channable_order';
const TABLE_ROW = `#row_${CONFIG_SECTION}_order_orderid_prefix_channel`;

const GENERIC_PREFIX = 'CHAN-';
const PREFIX_TABLE = JSON.stringify({
  _1: {channel: 'spartoo', prefix: 'SPT-'},
  _2: {channel: 'mirakl_decathlon', prefix: 'DEC-'},
});

/**
 * Import one order for the given channel and return the increment ID Magento gave it.
 */
async function importOrder(baseURL: string, channelName: string): Promise<string> {
  const orderData = channableApi.buildOrderData({productId: PRODUCT_ID, channelName});
  const response = await channableApi.postOrder(baseURL, orderData);

  if (!response.order_id) {
    throw new Error(`Order creation failed: ${JSON.stringify(response)}`);
  }

  console.log(`Order created: ${response.order_id} (${channelName})`);
  return String(response.order_id);
}

/**
 * Admin URLs carry a secret key, so a hand-built link to the section lands on the dashboard.
 * Follow the links the admin renders instead: menu > Configuration > the Channable order section.
 */
async function openOrderConfig(page: Page): Promise<void> {
  await page.goto(adminUrl('/admin'));
  if (await page.getByText('Forgot your password?').count() === 1) {
    await backendLogin.login(page);
  }

  await followLink(page, 'a[href*="/system_config/"]');
  await followLink(page, `a[href*="/system_config/edit/section/${CONFIG_SECTION}/"]`);

  const table = page.locator(TABLE_ROW);
  await expect(table).toBeAttached({timeout: 15000});
  if (!await table.isVisible()) {
    await page.locator(`#${CONFIG_SECTION}_order-head`).click({timeout: 10000});
  }
  await expect(table).toBeVisible({timeout: 15000});
}

async function followLink(page: Page, selector: string): Promise<void> {
  const href = await page.locator(selector).first().getAttribute('href', {timeout: 15000});
  await page.goto(href);
}

/**
 * The prefix per channel only has a meaning next to the generic prefix: a channel with a row gets
 * its own, every other channel keeps the generic one. All cases run against the same store view,
 * which is the point of the setting.
 */
test.describe('Order ID prefix per channel', () => {
  test.describe.configure({mode: 'serial'});

  test.afterAll(async ({}, testInfo) => {
    await channableApi.setMagentoConfig(testInfo.project.use.baseURL!, {
      [`${CONFIG_BASE}/channel_orderid`]: '0',
      [`${CONFIG_BASE}/orderid_prefix`]: '',
      [`${CONFIG_BASE}/orderid_prefix_channel`]: '',
    });
  });

  test.describe('configured table', () => {
    test.beforeAll(async ({}, testInfo) => {
      await channableApi.setMagentoConfig(testInfo.project.use.baseURL!, {
        [`${CONFIG_BASE}/channel_orderid`]: '1',
        [`${CONFIG_BASE}/orderid_prefix`]: GENERIC_PREFIX,
        [`${CONFIG_BASE}/orderid_alphanumeric`]: '0',
        [`${CONFIG_BASE}/orderid_prefix_channel`]: PREFIX_TABLE,
      });
    });

    test('channel with a row gets its own prefix', async ({baseURL}) => {
      expect(await importOrder(baseURL, 'spartoo')).toMatch(/^SPT-E2E-\d+$/);
    });

    test('second channel in the same store view gets its own prefix', async ({baseURL}) => {
      expect(await importOrder(baseURL, 'mirakl_decathlon')).toMatch(/^DEC-E2E-\d+$/);
    });

    test('channel name is matched case-insensitively', async ({baseURL}) => {
      expect(await importOrder(baseURL, 'Spartoo')).toMatch(/^SPT-E2E-\d+$/);
    });

    test('channel without a row keeps the generic prefix', async ({baseURL}) => {
      expect(await importOrder(baseURL, 'bol')).toMatch(/^CHAN-E2E-\d+$/);
    });
  });

  test('empty table keeps the generic prefix for every channel', async ({baseURL}) => {
    await channableApi.setMagentoConfig(baseURL, {
      [`${CONFIG_BASE}/channel_orderid`]: '1',
      [`${CONFIG_BASE}/orderid_prefix`]: GENERIC_PREFIX,
      [`${CONFIG_BASE}/orderid_prefix_channel`]: '',
    });

    expect(await importOrder(baseURL, 'spartoo')).toMatch(/^CHAN-E2E-\d+$/);
  });

  /**
   * The cases above write the table straight into the config. This one goes the way a merchant
   * does: add a row in the admin, save, and only then import - so a table that renders or saves
   * wrong cannot hide behind a hand-written config value.
   */
  test('row added in the admin is saved, shown again and applied on import', async ({page, baseURL}) => {
    await channableApi.setMagentoConfig(baseURL, {
      [`${CONFIG_BASE}/channel_orderid`]: '1',
      [`${CONFIG_BASE}/orderid_prefix`]: GENERIC_PREFIX,
      [`${CONFIG_BASE}/orderid_prefix_channel`]: '',
    });

    await openOrderConfig(page);
    const table = page.locator(TABLE_ROW);
    await expect(table.locator('tbody tr')).toHaveCount(0);

    await table.locator('button.action-add').click();
    await table.locator('select[name$="[channel]"]').selectOption('spartoo', {timeout: 10000});
    await table.locator('input[name$="[prefix]"]').fill('ADM-', {timeout: 10000});

    await page.locator('#save').click();
    await expect(page.locator('.message-success')).toBeVisible({timeout: 60000});

    await openOrderConfig(page);
    await expect(table.locator('tbody tr')).toHaveCount(1);
    await expect(table.locator('select[name$="[channel]"]')).toHaveValue('spartoo');
    await expect(table.locator('input[name$="[prefix]"]')).toHaveValue('ADM-');

    expect(await importOrder(baseURL, 'spartoo')).toMatch(/^ADM-E2E-\d+$/);
    expect(await importOrder(baseURL, 'bol')).toMatch(/^CHAN-E2E-\d+$/);
  });
});
