/*
 * Copyright Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */

import {expect, test} from '@playwright/test';
import ChannableApi from 'Services/ChannableApi';
import OrderViewPage from 'Pages/backend/OrderViewPage';
import CustomerViewPage from 'Pages/backend/CustomerViewPage';

const channableApi = new ChannableApi();
const orderViewPage = new OrderViewPage();
const customerViewPage = new CustomerViewPage();

const PRODUCT_ID = parseInt(process.env.PRODUCT_ID || '1', 10);
const SECOND_PRODUCT_ID = parseInt(process.env.SECOND_PRODUCT_ID || '2', 10);
const SECOND_STORE_CODE = 'second_store';

let secondStoreId: number | null = null;

const CONFIG_BASE = 'magmodules_channable_marketplace/order';

/**
 * Helper: extract numeric price from a formatted string like "€12.10" or "$12.10".
 */
function parsePrice(priceStr: string): number {
  return parseFloat(priceStr.replace(/[^0-9.,\-]/g, '').replace(',', '.'));
}

/**
 * Helper: extract order increment ID from the Channable webhook response.
 */
function getOrderIncrementId(response: any): string {
  if (response.order_id) {
    return String(response.order_id);
  }
  throw new Error(`Order creation failed: ${JSON.stringify(response)}`);
}

/**
 * Reset order import config to defaults before each test.
 */
async function resetOrderConfig(baseURL: string): Promise<void> {
  await channableApi.setMagentoConfig(baseURL, {
    [`${CONFIG_BASE}/import_customer`]: '0',
    [`${CONFIG_BASE}/customers_group`]: '1',
    [`${CONFIG_BASE}/invoice_order`]: '0',
    [`${CONFIG_BASE}/channel_orderid`]: '0',
    [`${CONFIG_BASE}/orderid_prefix`]: '',
    [`${CONFIG_BASE}/orderid_prefix_channel`]: '',
    [`${CONFIG_BASE}/orderid_alphanumeric`]: '0',
    [`${CONFIG_BASE}/lvb`]: '0',
    [`${CONFIG_BASE}/lvb_ship`]: '0',
    [`${CONFIG_BASE}/business_order`]: '0',
  });
}

const testCases = [
  {
    title: 'Guest checkout (default)',
    config: {},
    orderOverrides: {},
    assert: async (page, incrementId) => {
      const isGuest = await orderViewPage.isGuestOrder(page);
      expect(isGuest).toBe(true);
    },
  },
  {
    title: 'Customer creation',
    config: {
      [`${CONFIG_BASE}/import_customer`]: '1',
      [`${CONFIG_BASE}/customers_group`]: '1',
    },
    orderOverrides: {},
    assert: async (page, incrementId) => {
      const isGuest = await orderViewPage.isGuestOrder(page);
      expect(isGuest).toBe(false);
    },
  },
  {
    title: 'Business order (VAT exempt)',
    config: {
      [`${CONFIG_BASE}/business_order`]: '1',
    },
    orderOverrides: { businessOrder: true, priceTax: 0 },
    assert: async (page, incrementId) => {
      const taxAmount = await orderViewPage.getTaxAmount(page);
      const tax = parsePrice(taxAmount);
      expect(tax).toBe(0);
    },
  },
  {
    title: 'LVB order (auto-shipped)',
    config: {
      [`${CONFIG_BASE}/lvb`]: '1',
      [`${CONFIG_BASE}/lvb_ship`]: '1',
    },
    orderOverrides: { orderStatus: 'shipped' },
    assert: async (page, incrementId) => {
      const hasShip = await orderViewPage.hasShipment(page);
      expect(hasShip).toBe(true);
    },
  },
  {
    title: 'Auto-invoice',
    config: {
      [`${CONFIG_BASE}/invoice_order`]: '1',
    },
    orderOverrides: {},
    assert: async (page, incrementId) => {
      const hasInv = await orderViewPage.hasInvoice(page);
      expect(hasInv).toBe(true);
    },
  },
  {
    title: 'Custom increment ID with prefix',
    config: {
      [`${CONFIG_BASE}/channel_orderid`]: '1',
      [`${CONFIG_BASE}/orderid_prefix`]: 'CHAN-',
    },
    orderOverrides: { channelId: `E2E-${Date.now()}` },
    assert: async (page, incrementId) => {
      const displayedId = await orderViewPage.getOrderIncrementId(page);
      // Increment ID should start with CHAN- prefix and contain the channel ID
      expect(displayedId).toMatch(/^CHAN-E2E-\d+/);
    },
  },
  {
    title: 'Custom increment ID (alphanumeric strip)',
    config: {
      [`${CONFIG_BASE}/channel_orderid`]: '1',
      [`${CONFIG_BASE}/orderid_prefix`]: 'TEST-',
      [`${CONFIG_BASE}/orderid_alphanumeric`]: '1',
    },
    orderOverrides: { channelId: `X${Date.now()}!Y` },
    assert: async (page, incrementId) => {
      const displayedId = await orderViewPage.getOrderIncrementId(page);
      // Alphanumeric strip removes special chars, prefix is prepended
      expect(displayedId).toMatch(/^TEST-X\d+Y$/);
    },
  },
  {
    title: 'Shipping cost in order',
    config: {},
    orderOverrides: { shipping: 5.00 },
    assert: async (page, incrementId) => {
      const shippingStr = await orderViewPage.getShippingAmount(page);
      const shipping = parsePrice(shippingStr);
      expect(shipping).toBeCloseTo(5.00, 1);
    },
  },
  {
    title: 'Discount in order',
    config: {},
    orderOverrides: { discount: 2.00 },
    assert: async (page, incrementId) => {
      const discountStr = await orderViewPage.getDiscountAmount(page);
      const discount = Math.abs(parsePrice(discountStr));
      expect(discount).toBeCloseTo(2.00, 1);
    },
  },
  {
    title: 'Multiple quantities',
    config: {},
    orderOverrides: { quantity: 3 },
    assert: async (page, incrementId) => {
      const grandTotalStr = await orderViewPage.getGrandTotal(page);
      const grandTotal = parsePrice(grandTotalStr);
      // Default price is 12.10, qty 3 = 36.30
      expect(grandTotal).toBeCloseTo(12.10 * 3, 1);
    },
  },
  {
    title: 'LV order with pycountry region code',
    config: {
      'general/region/state_required': 'LV',
    },
    orderOverrides: { country: 'LV', stateCode: '099', state: 'Tukuma novads' },
    assert: async (page, incrementId) => {
      const displayedId = await orderViewPage.getOrderIncrementId(page);
      expect(displayedId).toBeTruthy();
    },
  },
  {
    title: 'PL order without region',
    config: {},
    orderOverrides: { country: 'PL', stateCode: '', state: '' },
    assert: async (page, incrementId) => {
      const displayedId = await orderViewPage.getOrderIncrementId(page);
      expect(displayedId).toBeTruthy();
    },
  },
  {
    title: 'Item-level discount: original price vs discounted price',
    config: {},
    orderOverrides: { price: 24.99, itemDiscount: 2.50, discount: 2.50 },
    assert: async (page, incrementId) => {
      // Original price should be the full Channable price (24.99)
      const originalPriceStr = await orderViewPage.getOriginalPrice(page);
      const originalPrice = parsePrice(originalPriceStr);
      expect(originalPrice).toBeCloseTo(24.99, 1);

      // Item price should be lower than original (discount applied)
      const itemPriceStr = await orderViewPage.getItemPrice(page);
      const itemPrice = parsePrice(itemPriceStr);
      expect(itemPrice).toBeLessThan(originalPrice);

      // Grand total must equal discounted price (22.49), not full price (24.99)
      const grandTotalStr = await orderViewPage.getGrandTotal(page);
      const grandTotal = parsePrice(grandTotalStr);
      expect(grandTotal).toBeCloseTo(22.49, 1);
    },
  },
  {
    title: 'Item-level discount: multi-qty grand total',
    config: {},
    orderOverrides: { price: 24.99, quantity: 3, itemDiscount: 2.50, discount: 7.50 },
    assert: async (page, incrementId) => {
      // Grand total should be 3 * (24.99 - 2.50) = 67.47
      const grandTotalStr = await orderViewPage.getGrandTotal(page);
      const grandTotal = parsePrice(grandTotalStr);
      expect(grandTotal).toBeCloseTo(67.47, 1);

      // Row total must be less than undiscounted (3 * 24.99 = 74.97)
      const rowTotalStr = await orderViewPage.getRowTotal(page);
      const rowTotal = parsePrice(rowTotalStr);
      expect(rowTotal).toBeLessThan(74.97);
    },
  },
  {
    title: 'Item-level discount: price excl tax config',
    config: {
      'tax/calculation/price_includes_tax': '0',
    },
    orderOverrides: { price: 49.99, itemDiscount: 5.00, discount: 5.00 },
    assert: async (page, incrementId) => {
      const grandTotalStr = await orderViewPage.getGrandTotal(page);
      const grandTotal = parsePrice(grandTotalStr);
      expect(grandTotal).toBeCloseTo(44.99, 1);
    },
  },
  {
    title: 'Item-level discount: price incl tax config',
    config: {
      'tax/calculation/price_includes_tax': '1',
    },
    orderOverrides: { price: 49.99, itemDiscount: 5.00, discount: 5.00 },
    assert: async (page, incrementId) => {
      const grandTotalStr = await orderViewPage.getGrandTotal(page);
      const grandTotal = parsePrice(grandTotalStr);
      expect(grandTotal).toBeCloseTo(44.99, 1);
    },
  },
  {
    title: 'Item-level discount: multi-product (Sam payload)',
    config: {},
    orderOverrides: {
      price: 49.99,
      itemDiscount: 5.00,
      discount: 10.00,
      extraProducts: [{ id: SECOND_PRODUCT_ID, price: 49.99, discount: 5.00 }],
    },
    assert: async (page, incrementId) => {
      const grandTotalStr = await orderViewPage.getGrandTotal(page);
      const grandTotal = parsePrice(grandTotalStr);
      expect(grandTotal).toBeCloseTo(89.98, 1);
    },
  },
  {
    title: 'Item-level discount: no order-level discount applied',
    config: {},
    orderOverrides: { price: 49.99, itemDiscount: 5.00, discount: 5.00 },
    assert: async (page, incrementId) => {
      const discountRow = page.locator('.order-subtotal-table tr', { hasText: 'Discount' }).first();
      const visible = await discountRow.isVisible({ timeout: 2000 }).catch(() => false);
      if (visible) {
        const discountStr = await discountRow.locator('td').last().textContent();
        const discount = Math.abs(parsePrice(discountStr.trim()));
        expect(discount).toBeCloseTo(0, 1);
      }
      // If discount row doesn't exist, that's correct — no order-level discount applied
    },
  },
  {
    title: 'Multi-currency order (PLN)',
    config: {
      'currency/options/allow': 'EUR,PLN',
    },
    setup: async () => {
      // Ensure PLN currency rate exists (needed for clean environments)
      await channableApi.setupCurrencyRate('EUR', 'PLN', 4.35);
    },
    orderOverrides: { currency: 'PLN', price: 50.00, priceTax: 9.35 },
    assert: async (page, incrementId) => {
      // Magento displays: "€11.49[PLN 50.00]" — base EUR + order currency in brackets
      // getGrandTotal reads <strong> which only has EUR, so read the full cell
      const row = page.locator('tr', { hasText: 'Grand Total' }).last();
      const cellText = (await row.locator('td').last().textContent()).trim();

      // Full cell should contain PLN amount in brackets
      expect(cellText).toContain('PLN');
      expect(cellText).toContain('50.00');

      // Base currency (EUR) conversion should be > 0
      const baseCurrencyTotal = parsePrice(cellText);
      expect(baseCurrencyTotal).toBeGreaterThan(0);
    },
  },
  {
    // The unit suite pins the sanitizing itself; this case proves the other half of the claim -
    // that addressRepository->save() accepts these characters, so the order really is created and
    // the house number survives all the way into the stored address.
    title: 'House number with a separator survives the import',
    config: {},
    orderOverrides: { street: 'Examplestreet', houseNumber: '55/3' },
    assert: async (page, incrementId) => {
      const shipping = await orderViewPage.getShippingAddress(page);
      const billing = await orderViewPage.getBillingAddress(page);

      // customer/address/street_lines decides whether the house number lands on its own line, so
      // compare on collapsed whitespace - what matters here is the separator, not the line break.
      const collapse = (address: string) => address.replace(/\s+/g, ' ');

      expect(collapse(shipping)).toContain('Examplestreet 55/3');
      expect(collapse(billing)).toContain('Examplestreet 55/3');
      // "553" is the failure this guards against: a different, undeliverable house number.
      expect(shipping).not.toContain('553');
      expect(billing).not.toContain('553');
    },
  },
  {
    title: 'Customer created in correct store view',
    config: {
      [`${CONFIG_BASE}/import_customer`]: '1',
    },
    orderOverrides: {
      email: `e2e-storeview-${Date.now()}@magmodules.eu`,
    },
    secondStore: true,
    skipOrderView: true,
    setup: async () => {
      secondStoreId = channableApi.ensureSecondStoreView(SECOND_STORE_CODE);
    },
    assert: async (page, incrementId, orderData, baseURL) => {
      const customer = await channableApi.getCustomerByEmail(baseURL, orderData.customer.email);
      expect(customer.store_id).toBe(secondStoreId);
    },
  },
];

for (const testCase of testCases) {
  test(`Order import: ${testCase.title}`, async ({ page, baseURL }) => {
    // 0. Run optional setup (e.g. currency rates, store views)
    if (testCase.setup) {
      await testCase.setup();
    }

    // 1. Reset config to defaults then apply test-specific config
    await resetOrderConfig(baseURL);
    if (Object.keys(testCase.config).length > 0) {
      await channableApi.setMagentoConfig(baseURL, testCase.config);
    }

    // 2. Build and POST order
    const orderData = channableApi.buildOrderData({
      productId: PRODUCT_ID,
      ...testCase.orderOverrides,
    });

    let storeId = 1;
    if (testCase.secondStore && secondStoreId) {
      storeId = secondStoreId;
    }
    const response = await channableApi.postOrder(baseURL, orderData, storeId);
    const incrementId = getOrderIncrementId(response);
    console.log(`Order created: ${incrementId} (${testCase.title})`);

    // 3. Open order in admin (skip for tests that only need API assertions)
    if (!testCase.skipOrderView) {
      await orderViewPage.openByIncrementId(page, incrementId);
    }

    // 4. Run test-specific assertions
    await testCase.assert(page, incrementId, orderData, baseURL);
  });
}
