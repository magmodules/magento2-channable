/*
 * Copyright Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */

import * as fs from 'fs';
import * as path from 'path';
import { execSync } from 'child_process';
import BaseApi from './BaseApi';

export default class ChannableApi extends BaseApi {
  private orderTemplate: any;

  constructor() {
    super();
    this.orderTemplate = JSON.parse(
      fs.readFileSync(path.join(__dirname, '../fixtures/order-template.json'), 'utf-8')
    );
  }

  /**
   * POST an order to the Channable webhook endpoint.
   */
  async postOrder(baseURL: string, orderData: any, storeId: number = 1): Promise<any> {
    const token = process.env.CHANNABLE_TOKEN;
    const url = `${baseURL}channable/order/hook?store=${storeId}&code=${token}`;

    const response = await fetch(url, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(orderData),
    });

    return response.json();
  }

  /**
   * POST a return to the Channable returns webhook endpoint.
   */
  async postReturn(baseURL: string, returnData: any, storeId: number = 1): Promise<any> {
    const token = process.env.CHANNABLE_TOKEN;
    const url = `${baseURL}channable/returns/hook?store=${storeId}&code=${token}`;

    const response = await fetch(url, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(returnData),
    });

    return response.json();
  }

  /**
   * GET order status from the Channable webhook endpoint.
   */
  async getOrderStatus(baseURL: string, incrementId: string): Promise<any> {
    const token = process.env.CHANNABLE_TOKEN;
    const url = `${baseURL}channable/order/status?code=${token}&id=${incrementId}`;

    const response = await fetch(url, {
      method: 'GET',
      headers: { 'Accept': 'application/json' },
    });

    return response.json();
  }

  /**
   * GET recent shipments from the Channable webhook endpoint.
   */
  async getShipments(baseURL: string, timespan: number = 1): Promise<any> {
    const token = process.env.CHANNABLE_TOKEN;
    const url = `${baseURL}channable/order/shipments?code=${token}&timespan=${timespan}`;

    const response = await fetch(url, {
      method: 'GET',
      headers: { 'Accept': 'application/json' },
    });

    return response.json();
  }

  /**
   * GET a customer by email via the Magento REST API.
   */
  async getCustomerByEmail(baseURL: string, email: string): Promise<any> {
    const token = process.env.admin_token;
    const searchUrl = `${baseURL}rest/V1/customers/search?` +
      `searchCriteria[filterGroups][0][filters][0][field]=email&` +
      `searchCriteria[filterGroups][0][filters][0][value]=${encodeURIComponent(email)}`;

    const response = await fetch(searchUrl, {
      method: 'GET',
      headers: {
        'Authorization': `Bearer ${token}`,
        'Accept': 'application/json',
      },
    });

    const result = await response.json();
    if (result.items && result.items.length > 0) {
      return result.items[0];
    }

    throw new Error(`Customer not found for email: ${email}`);
  }

  /**
   * Build order data by merging overrides into the base template.
   */
  buildOrderData(overrides: {
    country?: string;
    state?: string;
    stateCode?: string;
    price?: number;
    priceTax?: number;
    productId?: number;
    quantity?: number;
    currency?: string;
    channableId?: string;
    channelId?: string;
    orderStatus?: string;
    businessOrder?: boolean;
    shipping?: number;
    discount?: number;
    itemDiscount?: number;
    companyName?: string;
    channelName?: string;
    shipmentMethod?: string;
    email?: string;
    extraProducts?: Array<{ id: number; price: number; quantity?: number; discount?: number }>;
    street?: string;
    houseNumber?: string;
    houseNumberExt?: string;
  } = {}): any {
    const channableId = overrides.channableId || String(Math.floor(Math.random() * 900000) + 100000);
    const country = overrides.country || 'NL';
    const price = overrides.price ?? this.orderTemplate.products[0].price;
    const priceTax = overrides.priceTax;
    const productId = overrides.productId;
    const quantity = overrides.quantity ?? 1;
    const currency = overrides.currency ?? 'EUR';

    const data = JSON.parse(JSON.stringify(this.orderTemplate));

    data.channable_id = channableId;
    data.channel_id = overrides.channelId ?? ('E2E-' + channableId);

    data.billing.country_code = country;
    data.shipping.country_code = country;

    const zipCodes: Record<string, string> = {
      'NL': '1000 AA',
      'DE': '10115',
      'AT': '1010',
      'BE': '1000',
      'FR': '75001',
      'LV': 'LV-3101',
      'PL': '00-001',
    };
    if (zipCodes[country]) {
      data.billing.zip_code = zipCodes[country];
      data.shipping.zip_code = zipCodes[country];
    }

    if (overrides.state !== undefined) {
      data.billing.state = overrides.state;
      data.shipping.state = overrides.state;
    }
    if (overrides.stateCode !== undefined) {
      data.billing.state_code = overrides.stateCode;
      data.shipping.state_code = overrides.stateCode;
    }

    if (productId) {
      data.products[0].id = productId;
    }
    data.products[0].quantity = quantity;
    data.products[0].price = price;

    if (priceTax !== undefined) {
      data.products[0].price_tax = priceTax;
    }

    if (overrides.itemDiscount !== undefined) {
      data.products[0].discount = overrides.itemDiscount;
    }

    if (overrides.orderStatus) {
      data.order_status = overrides.orderStatus;
    }

    if (overrides.businessOrder !== undefined) {
      data.customer.business_order = overrides.businessOrder;
    }

    if (overrides.companyName) {
      data.customer.company = overrides.companyName;
      data.billing.company = overrides.companyName;
      data.shipping.company = overrides.companyName;
    }

    if (overrides.email) {
      data.customer.email = overrides.email;
      data.billing.email = overrides.email;
      data.shipping.email = overrides.email;
    }

    if (overrides.street !== undefined) {
      data.billing.street = overrides.street;
      data.shipping.street = overrides.street;
    }

    if (overrides.houseNumber !== undefined) {
      data.billing.house_number = overrides.houseNumber;
      data.shipping.house_number = overrides.houseNumber;
    }

    if (overrides.houseNumberExt !== undefined) {
      data.billing.house_number_ext = overrides.houseNumberExt;
      data.shipping.house_number_ext = overrides.houseNumberExt;
    }

    if (overrides.channelName) {
      data.channel_name = overrides.channelName;
    }

    if (overrides.shipmentMethod) {
      data.shipment_method = overrides.shipmentMethod;
    }

    if (overrides.extraProducts) {
      for (const extra of overrides.extraProducts) {
        const extraItem = JSON.parse(JSON.stringify(data.products[0]));
        extraItem.id = String(extra.id);
        extraItem.price = extra.price;
        extraItem.quantity = extra.quantity ?? 1;
        extraItem.discount = extra.discount ?? 0;
        extraItem.title = `Extra product ${extra.id}`;
        data.products.push(extraItem);
      }
    }

    let subtotal = 0;
    let totalDiscount = 0;
    for (const p of data.products) {
      subtotal += p.price * p.quantity;
      totalDiscount += (p.discount ?? 0) * p.quantity;
    }

    const shipping = overrides.shipping ?? 0;
    const discount = overrides.discount ?? totalDiscount;
    data.price.currency = currency;
    data.price.shipping = shipping;
    data.price.discount = discount;
    data.price.subtotal = subtotal;
    data.price.total = subtotal + shipping - discount;
    data.price.commission = Math.round(subtotal * 0.10 * 100) / 100;
    data.products[0].commission = data.price.commission;

    return data;
  }

  /**
   * Ensure a second store view exists for multi-store tests.
   * Uses Magento bootstrap to create the store properly (triggers all observers/indexers).
   * Returns the store ID, or null if no container is available.
   */
  ensureSecondStoreView(storeCode: string): number | null {
    if (!this.container) return null;

    const phpScript = [
      '<?php',
      'error_reporting(0);',
      "require 'app/bootstrap.php';",
      '$bootstrap = \\Magento\\Framework\\App\\Bootstrap::create(BP, $_SERVER);',
      '$om = $bootstrap->getObjectManager();',
      '$repo = $om->get(\\Magento\\Store\\Api\\StoreRepositoryInterface::class);',
      'try {',
      `    $store = $repo->get('${storeCode}');`,
      '} catch (\\Magento\\Framework\\Exception\\NoSuchEntityException $e) {',
      '    $store = $om->get(\\Magento\\Store\\Model\\StoreFactory::class)->create();',
      `    $store->setCode('${storeCode}');`,
      "    $store->setName('Second Store');",
      '    $store->setWebsiteId(1);',
      '    $store->setGroupId(1);',
      '    $store->setIsActive(1);',
      '    $store->setSortOrder(10);',
      '    $store->save();',
      '}',
      'echo $store->getId();',
    ].join('\n');

    const tmpFile = '/tmp/e2e-create-store.php';
    execSync(`docker exec -i ${this.container} tee ${tmpFile}`, {
      input: phpScript,
      stdio: ['pipe', 'pipe', 'pipe'],
    });

    const result = execSync(
      `docker exec ${this.container} php ${tmpFile}`,
      { encoding: 'utf-8', stdio: ['pipe', 'pipe', 'pipe'], timeout: 120000 }
    ).trim();

    const storeId = parseInt(result, 10);

    execSync(`docker exec ${this.container} bin/magento config:set --scope=stores --scope-code=${storeCode} magmodules_channable/general/enable 1`, { stdio: 'pipe' });
    execSync(`docker exec ${this.container} bin/magento config:set --scope=stores --scope-code=${storeCode} magmodules_channable_marketplace/general/enable 1`, { stdio: 'pipe' });
    execSync(`docker exec ${this.container} bin/magento indexer:reindex`, { stdio: 'pipe', timeout: 120000 });
    this.flushAllCaches();
    console.log(`Second store view '${storeCode}' ensured (ID: ${storeId}).`);

    return storeId;
  }

  /**
   * Get the invoice entity ID for an order by its increment ID (via REST API).
   */
  async getInvoiceId(baseURL: string, orderIncrementId: string): Promise<string> {
    const token = process.env.admin_token;
    const filter = encodeURIComponent(`searchCriteria[filterGroups][0][filters][0][field]=order_id&searchCriteria[filterGroups][0][filters][0][value]=${orderIncrementId}&searchCriteria[filterGroups][0][filters][0][conditionType]=eq&searchCriteria[pageSize]=1`);

    // First get order entity ID
    const orderUrl = `${baseURL}rest/all/V1/orders?searchCriteria[filterGroups][0][filters][0][field]=increment_id&searchCriteria[filterGroups][0][filters][0][value]=${orderIncrementId}&searchCriteria[pageSize]=1`;
    const orderRes = await fetch(orderUrl, {
      headers: { 'Authorization': `Bearer ${token}`, 'Accept': 'application/json' },
    });
    const orderData = await orderRes.json() as any;
    const orderId = orderData.items?.[0]?.entity_id;
    if (!orderId) throw new Error(`Order not found: ${orderIncrementId}`);

    // Then get invoice for that order
    const invoiceUrl = `${baseURL}rest/all/V1/invoices?searchCriteria[filterGroups][0][filters][0][field]=order_id&searchCriteria[filterGroups][0][filters][0][value]=${orderId}&searchCriteria[pageSize]=1`;
    const invoiceRes = await fetch(invoiceUrl, {
      headers: { 'Authorization': `Bearer ${token}`, 'Accept': 'application/json' },
    });
    const invoiceData = await invoiceRes.json() as any;
    return String(invoiceData.items?.[0]?.entity_id || '');
  }

  /**
   * Get order item info for an order by its increment ID (via REST API).
   */
  async getOrderItemInfo(baseURL: string, orderIncrementId: string): Promise<{ orderId: string; orderItemId: string; qty: number }> {
    const token = process.env.admin_token;
    const url = `${baseURL}rest/all/V1/orders?searchCriteria[filterGroups][0][filters][0][field]=increment_id&searchCriteria[filterGroups][0][filters][0][value]=${orderIncrementId}&searchCriteria[pageSize]=1`;

    const res = await fetch(url, {
      headers: { 'Authorization': `Bearer ${token}`, 'Accept': 'application/json' },
    });
    const data = await res.json() as any;
    const order = data.items?.[0];
    if (!order) throw new Error(`Order not found: ${orderIncrementId}`);

    const item = order.items?.find((i: any) => i.product_type === 'simple') || order.items?.[0];
    return {
      orderId: String(order.entity_id),
      orderItemId: String(item.item_id),
      qty: item.qty_invoiced || item.qty_ordered,
    };
  }

  /**
   * Refund an invoice via the Magento REST API.
   */
  async refundInvoiceViaApi(baseURL: string, invoiceId: string, orderItemId: string, qty: number): Promise<{ status: number; body: any }> {
    const token = process.env.admin_token;
    const url = `${baseURL}rest/all/V1/invoice/${invoiceId}/refund`;

    const response = await fetch(url, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Authorization': `Bearer ${token}`,
      },
      body: JSON.stringify({
        items: [{ order_item_id: parseInt(orderItemId, 10), qty }],
        notify: false,
        isOnline: false,
        arguments: { adjustment_positive: 0, adjustment_negative: 0, shipping_amount: 0 },
      }),
    });

    // A core TypeError comes back as JSON on some PHP versions and as a bare string on others,
    // so the body is read as text and only then parsed.
    const text = await response.text();
    let body: any;
    try {
      body = JSON.parse(text);
    } catch {
      body = text;
    }

    return { status: response.status, body };
  }

  /**
   * Check if a credit memo exists for an order by increment ID (via REST API).
   */
  async hasCreditMemo(baseURL: string, orderIncrementId: string): Promise<boolean> {
    const token = process.env.admin_token;

    // Get order entity ID first
    const orderUrl = `${baseURL}rest/all/V1/orders?searchCriteria[filterGroups][0][filters][0][field]=increment_id&searchCriteria[filterGroups][0][filters][0][value]=${orderIncrementId}&searchCriteria[pageSize]=1`;
    const orderRes = await fetch(orderUrl, {
      headers: { 'Authorization': `Bearer ${token}`, 'Accept': 'application/json' },
    });
    const orderData = await orderRes.json() as any;
    const orderId = orderData.items?.[0]?.entity_id;
    if (!orderId) return false;

    // Search for credit memos on that order
    const cmUrl = `${baseURL}rest/all/V1/creditmemos?searchCriteria[filterGroups][0][filters][0][field]=order_id&searchCriteria[filterGroups][0][filters][0][value]=${orderId}&searchCriteria[pageSize]=1`;
    const cmRes = await fetch(cmUrl, {
      headers: { 'Authorization': `Bearer ${token}`, 'Accept': 'application/json' },
    });
    const cmData = await cmRes.json() as any;
    return (cmData.total_count || 0) > 0;
  }

  /**
   * Ensure a currency rate exists in Magento (needed for multi-currency orders).
   */
  async setupCurrencyRate(from: string, to: string, rate: number): Promise<void> {
    if (!this.db) {
      console.log('No MAGENTO_CONTAINER set, skipping currency rate setup');
      return;
    }

    try {
      this.db.query(`
        $stmt = $pdo->prepare("INSERT INTO directory_currency_rate (currency_from, currency_to, rate) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE rate = ?");
        $stmt->execute(['${from}', '${to}', ${rate}, ${rate}]);
        echo "OK";
      `);
      console.log(`Currency rate set: ${from} → ${to} = ${rate}`);
    } catch {
      console.log(`Warning: Could not set currency rate ${from} → ${to}`);
    }

    this.flushAllCaches();
  }

  /**
   * Create a product via the Magento REST API.
   */
  async createProduct(baseURL: string, payload: any): Promise<any> {
    const token = process.env.admin_token;
    const url = `${baseURL}rest/all/V1/products`;

    const response = await fetch(url, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Authorization': `Bearer ${token}`,
      },
      body: JSON.stringify({ product: payload }),
    });

    if (!response.ok) {
      const text = await response.text();
      throw new Error(`Failed to create product ${payload.sku}: ${response.status} - ${text}`);
    }

    return response.json();
  }

  /**
   * Delete a product by SKU via the Magento REST API.
   */
  async deleteProduct(baseURL: string, sku: string): Promise<void> {
    const token = process.env.admin_token;
    const url = `${baseURL}rest/all/V1/products/${encodeURIComponent(sku)}`;

    const response = await fetch(url, {
      method: 'DELETE',
      headers: { 'Authorization': `Bearer ${token}` },
    });

    if (!response.ok && response.status !== 404) {
      const text = await response.text();
      throw new Error(`Failed to delete product ${sku}: ${response.status} - ${text}`);
    }
  }

  /**
   * Source quantity MSI holds for a product, or null when there is no database access.
   */
  getSourceQty(productId: number): number | null {
    return this.db ? this.db.getSourceQty(productId) : null;
  }

  /**
   * Set stock status and quantity for a product by SKU.
   */
  async setStockStatus(baseURL: string, sku: string, qty: number, inStock: boolean): Promise<void> {
    const token = process.env.admin_token;
    const url = `${baseURL}rest/all/V1/products/${encodeURIComponent(sku)}`;

    const response = await fetch(url, {
      method: 'PUT',
      headers: {
        'Content-Type': 'application/json',
        'Authorization': `Bearer ${token}`,
      },
      body: JSON.stringify({
        product: {
          sku,
          extension_attributes: {
            stock_item: {
              qty,
              is_in_stock: inStock,
            },
          },
        },
      }),
    });

    if (!response.ok) {
      const text = await response.text();
      throw new Error(`Failed to set stock for ${sku}: ${response.status} - ${text}`);
    }
  }

  /**
   * Reindex catalog prices via docker exec.
   */
  reindexPrices(): void {
    if (!this.container) {
      throw new Error('MAGENTO_CONTAINER env var is required for reindexing');
    }

    execSync(
      `docker exec ${this.container} bin/magento indexer:reindex catalog_product_price cataloginventory_stock`,
      { stdio: 'pipe', timeout: 120000 }
    );
    console.log('Price index rebuilt.');
  }

  /**
   * Full reindex of all indexers + cache flush via docker exec.
   */
  reindexAll(): void {
    if (!this.container) {
      throw new Error('MAGENTO_CONTAINER env var is required for reindexing');
    }

    execSync(
      `docker exec ${this.container} bin/magento indexer:reindex`,
      { stdio: 'pipe', timeout: 120000 }
    );
    this.flushAllCaches();
    console.log('Full reindex + cache flush done.');
  }

  /**
   * Fetch a single product from the Channable feed by product ID.
   */
  async getFeedProduct(baseURL: string, pid: number, storeId: number = 1): Promise<any> {
    const token = process.env.CHANNABLE_TOKEN || 'e2e-test-token';
    const url = `${baseURL}channable/feed/json?id=${storeId}&token=${token}&pid=${pid}`;

    const response = await fetch(url, {
      headers: { 'Accept': 'application/json' },
    });

    if (!response.ok) {
      throw new Error(`Feed request failed: ${response.status}`);
    }

    const body = await response.json() as any;

    // ?pid= returns {"products": {"product": {...}, "feed": {...}}}
    // ?page= returns {"products": [...]}
    const productsNode = body.products;

    if (!productsNode) {
      throw new Error(`Product ${pid} not found in feed (no products key)`);
    }

    // Single product via ?pid= — return the processed feed object
    if (productsNode.feed) {
      return productsNode.feed;
    }

    // Array from ?page=
    if (Array.isArray(productsNode) && productsNode.length > 0) {
      return productsNode[0];
    }

    throw new Error(`Product ${pid} not found in feed`);
  }

  /**
   * Get the Magento entity ID for a product by SKU (via REST API).
   */
  async getProductId(baseURL: string, sku: string): Promise<number> {
    const token = process.env.admin_token;
    const url = `${baseURL}rest/all/V1/products/${encodeURIComponent(sku)}`;

    const response = await fetch(url, {
      headers: {
        'Authorization': `Bearer ${token}`,
        'Accept': 'application/json',
      },
    });

    if (!response.ok) {
      throw new Error(`Product ${sku} not found: ${response.status}`);
    }

    const data = await response.json() as any;
    return data.id;
  }

  /**
   * Get the Magento order entity ID by increment ID (via REST API).
   */
  async getOrderEntityId(baseURL: string, orderIncrementId: string): Promise<string> {
    const token = process.env.admin_token;
    const url = `${baseURL}rest/all/V1/orders?searchCriteria[filterGroups][0][filters][0][field]=increment_id` +
      `&searchCriteria[filterGroups][0][filters][0][value]=${orderIncrementId}&searchCriteria[pageSize]=1`;

    const response = await fetch(url, {
      headers: { 'Authorization': `Bearer ${token}`, 'Accept': 'application/json' },
    });

    const data = await response.json() as any;
    const orderId = data.items?.[0]?.entity_id;
    if (!orderId) throw new Error(`Order not found: ${orderIncrementId}`);

    return String(orderId);
  }

  /**
   * Get the full Magento order (including its status histories) by increment ID (via REST API).
   */
  async getOrder(baseURL: string, orderIncrementId: string): Promise<any> {
    const token = process.env.admin_token;
    const orderId = await this.getOrderEntityId(baseURL, orderIncrementId);

    const response = await fetch(`${baseURL}rest/all/V1/orders/${orderId}`, {
      headers: { 'Authorization': `Bearer ${token}`, 'Accept': 'application/json' },
    });

    if (!response.ok) {
      throw new Error(`Order ${orderIncrementId} not found: ${response.status}`);
    }

    return response.json();
  }

  /**
   * Ship an order through the Magento REST API (POST /V1/order/:id/ship).
   *
   * An ERP supplies its own delivery note number through the channable_delivery_bill_id
   * extension attribute on the shipment creation arguments.
   */
  async shipOrder(baseURL: string, orderIncrementId: string, options: {
    deliveryBillId?: string;
    trackNumber?: string;
    carrierCode?: string;
    title?: string;
    items?: Array<{ orderItemId: string | number; qty: number }>;
  } = {}): Promise<{ status: number; shipmentId: string; body: any }> {
    const token = process.env.admin_token;
    const orderId = await this.getOrderEntityId(baseURL, orderIncrementId);

    const payload: any = { notify: false };

    if (options.items) {
      payload.items = options.items.map((item) => ({
        order_item_id: parseInt(String(item.orderItemId), 10),
        qty: item.qty,
      }));
    }

    if (options.trackNumber) {
      payload.tracks = [{
        track_number: options.trackNumber,
        carrier_code: options.carrierCode ?? 'custom',
        title: options.title ?? 'E2E Carrier',
      }];
    }

    if (options.deliveryBillId !== undefined) {
      payload.arguments = {
        extension_attributes: { channable_delivery_bill_id: options.deliveryBillId },
      };
    }

    const response = await fetch(`${baseURL}rest/all/V1/order/${orderId}/ship`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Authorization': `Bearer ${token}`,
      },
      body: JSON.stringify(payload),
    });

    const body = await response.json();

    return { status: response.status, shipmentId: String(body), body };
  }

  /**
   * Get a shipment by entity ID (via REST API).
   */
  async getShipment(baseURL: string, shipmentId: string): Promise<any> {
    const token = process.env.admin_token;

    const response = await fetch(`${baseURL}rest/all/V1/shipment/${shipmentId}`, {
      headers: { 'Authorization': `Bearer ${token}`, 'Accept': 'application/json' },
    });

    if (!response.ok) {
      throw new Error(`Shipment ${shipmentId} not found: ${response.status}`);
    }

    return response.json();
  }

  /**
   * Update an existing shipment through the Magento REST API (POST /V1/shipment).
   * Used to verify ERP systems can set the delivery bill ID after shipment creation.
   */
  async saveShipment(baseURL: string, shipment: any): Promise<{ status: number; body: any }> {
    const token = process.env.admin_token;

    const response = await fetch(`${baseURL}rest/all/V1/shipment`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Authorization': `Bearer ${token}`,
      },
      body: JSON.stringify({ entity: shipment }),
    });

    return { status: response.status, body: await response.json() };
  }
}
