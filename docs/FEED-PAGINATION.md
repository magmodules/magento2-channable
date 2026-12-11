# Feed Pagination: products_limit vs products_output

## Problem

The `products_output` in the feed response can be lower than `products_limit`, even on non-last pages.

For example: limit is set to 500, you're on page 10 of 15, but the output only contains 205 products. This is expected behavior — here's why.

## How It Works

The feed is generated in two steps.

### Step 1: Database Query (products_limit)

The product collection is built with SQL filters (status, type, category, etc.) and paginated at the database level:

```php
$productCollection->setPage($page, $limit);  // e.g. page 10, limit 500
```

The values `products_total` and `products_pages` are based on this SQL collection — the total number of products matching the query.

### Step 2: Post-Processing (products_output)

After loading, each product is validated individually in PHP. Products that don't pass validation are excluded from the output. Two filters cause most of the difference:

| Filter | When it kicks in | Example |
|--------|-----------------|---------|
| **NVI without parent** | Simple product with visibility "Not Visible Individually" that isn't linked to any configurable, grouped, or bundle product | Orphan child product that shouldn't appear standalone |
| **Parent out of stock** | Child product whose parent is out of stock (only when stock filter is enabled) | Configurable is sold out, so its children are skipped |

These checks can't run in SQL because they depend on parent-child relationships that are resolved after loading the collection.

### Visual

```
SQL Collection (page 10)
┌──────────────────────────────┐
│ 500 products loaded          │
│                              │
│  ┌── PHP validation ───────┐ │
│  │ -120 NVI without parent  │ │
│  │  -45 parent out of stock │ │
│  │  -30 other               │ │
│  └──────────────────────────┘ │
│                              │
│ = 205 products in output     │
└──────────────────────────────┘
```

## Why Does It Differ Per Page?

The distribution of NVI orphans and out-of-stock parents across the collection is not uniform. Page 10 might contain many simple products linked to sold-out configurables, while page 5 has almost no filtering and outputs close to 500 products.

## Is This a Bug?

No. The `products_limit` is the **page size of the database query**, not a guarantee for the number of products in the output. Consumers like Channable should use `products_output` as the actual count and `next_page` to determine whether more pages are available.

## What To Use

When consuming the feed, use `products_output` as the actual product count for the current page. Use `next_page` to determine whether there are more pages to fetch. Do not rely on `products_limit` as a guaranteed output count — it controls the database page size, not the final number of products returned.

---

## Need More Help?

**Documentation:**
- [All Help Articles](https://www.magmodules.eu/help/magento2-channable.html) - Complete documentation overview

**Support:**
- [Contact Support](https://www.magmodules.eu/support/) - Get help from our team
