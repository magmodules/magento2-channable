/*
 * Copyright Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */

import {expect, test} from '@playwright/test';
import ChannableApi from 'Services/ChannableApi';

const channableApi = new ChannableApi();

const PRODUCT_ID = parseInt(process.env.PRODUCT_ID || '1', 10);
const CONFIG_BASE = 'magmodules_channable_marketplace/order';

// The module writes one of these order comments for every e-mail it hands to Magento, so they
// show whether an e-mail went out without needing a mail server in the test environment.
const ORDER_EMAIL_COMMENT = 'The order confirmation email was sent';
const INVOICE_EMAIL_COMMENT = 'Notified customer about invoice';

/**
 * Helper: import an order for the given channel and return the Magento order.
 */
async function importOrder(baseURL: string, channelName: string): Promise<any> {
  const orderData = channableApi.buildOrderData({ productId: PRODUCT_ID, channelName });
  const response = await channableApi.postOrder(baseURL, orderData);
  if (!response.order_id) {
    throw new Error(`Order creation failed: ${JSON.stringify(response)}`);
  }

  return channableApi.getOrder(baseURL, String(response.order_id));
}

/**
 * Helper: all order comments of an order.
 */
function comments(order: any): string[] {
  return (order.status_histories ?? []).map((history: any) => String(history.comment ?? ''));
}

function hasComment(order: any, text: string): boolean {
  return comments(order).some((comment) => comment.includes(text));
}

const testCases = [
  {
    title: 'No channels selected — order and invoice e-mail are both sent',
    orderExclude: '',
    invoiceExclude: '',
    channelName: 'bol',
    expectOrderEmail: true,
    expectInvoiceEmail: true,
  },
  {
    title: 'Channel selected for the invoice e-mail — invoice is created but not e-mailed, order e-mail is sent',
    orderExclude: '',
    invoiceExclude: 'amazon,mirakl_conrad',
    channelName: 'mirakl_conrad',
    expectOrderEmail: true,
    expectInvoiceEmail: false,
  },
  {
    title: 'Other channel than the selected ones — invoice e-mail is still sent',
    orderExclude: 'mirakl_conrad',
    invoiceExclude: 'amazon,mirakl_conrad',
    channelName: 'bol',
    expectOrderEmail: true,
    expectInvoiceEmail: true,
  },
  {
    title: 'Channel selected for the order e-mail — order e-mail is not sent, invoice e-mail is',
    orderExclude: 'mirakl_conrad',
    invoiceExclude: '',
    channelName: 'mirakl_conrad',
    expectOrderEmail: false,
    expectInvoiceEmail: true,
  },
  {
    title: 'Channel selected for both, name in different casing — neither e-mail is sent',
    orderExclude: 'mirakl_conrad',
    invoiceExclude: 'mirakl_conrad',
    channelName: 'Mirakl_Conrad',
    expectOrderEmail: false,
    expectInvoiceEmail: false,
  },
];

test.describe('Order import: e-mails per channel', () => {
  test.afterAll(async ({ baseURL }) => {
    await channableApi.setMagentoConfig(baseURL!, {
      [`${CONFIG_BASE}/order_email`]: '',
      [`${CONFIG_BASE}/order_email_exclude_channels`]: '',
      [`${CONFIG_BASE}/invoice_order`]: '0',
      [`${CONFIG_BASE}/invoice_order_email`]: '',
      [`${CONFIG_BASE}/invoice_order_email_exclude_channels`]: '',
    });
  });

  for (const testCase of testCases) {
    test(testCase.title, async ({ baseURL }) => {
      await channableApi.setMagentoConfig(baseURL!, {
        [`${CONFIG_BASE}/order_email`]: '1',
        [`${CONFIG_BASE}/order_email_exclude_channels`]: testCase.orderExclude,
        [`${CONFIG_BASE}/invoice_order`]: '1',
        [`${CONFIG_BASE}/invoice_order_email`]: '1',
        [`${CONFIG_BASE}/invoice_order_email_exclude_channels`]: testCase.invoiceExclude,
      });

      const order = await importOrder(baseURL!, testCase.channelName);
      const context = `comments: ${JSON.stringify(comments(order))}`;

      // The exclusion only holds the e-mail back: the invoice itself is always created.
      expect(await channableApi.getInvoiceId(baseURL!, order.increment_id), context).not.toBe('');
      expect(hasComment(order, ORDER_EMAIL_COMMENT), context).toBe(testCase.expectOrderEmail);
      expect(hasComment(order, INVOICE_EMAIL_COMMENT), context).toBe(testCase.expectInvoiceEmail);
    });
  }
});
