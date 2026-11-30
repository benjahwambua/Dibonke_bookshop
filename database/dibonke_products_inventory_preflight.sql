-- Dibonke Bookshop: Products, POS and Inventory schema preflight
-- READ ONLY: this script contains SELECT statements only.
-- Run it with the target Dibonke database selected in phpMyAdmin.
-- It reports dependencies used by the current catalogue, POS, purchase and
-- stock-ledger workflows. It is not a base-schema installer.

SELECT DATABASE() AS selected_database;

-- 1) Required tables used by the product catalogue and its dependent workflows.
SELECT req.table_name,
       CASE WHEN t.TABLE_NAME IS NULL THEN 'MISSING' ELSE 'PRESENT' END AS table_status
FROM (
    SELECT 'products' AS table_name UNION ALL
    SELECT 'categories' UNION ALL
    SELECT 'brands' UNION ALL
    SELECT 'suppliers' UNION ALL
    SELECT 'users' UNION ALL
    SELECT 'price_lists' UNION ALL
    SELECT 'product_prices' UNION ALL
    SELECT 'stock_movements' UNION ALL
    SELECT 'customers' UNION ALL
    SELECT 'customer_payments' UNION ALL
    SELECT 'sales' UNION ALL
    SELECT 'sale_items' UNION ALL
    SELECT 'purchases' UNION ALL
    SELECT 'purchase_items' UNION ALL
    SELECT 'supplier_payments' UNION ALL
    SELECT 'settings' UNION ALL
    SELECT 'activity_logs' UNION ALL
    SELECT 'mpesa_transactions' UNION ALL
    SELECT 'roles' UNION ALL
    SELECT 'role_permissions' UNION ALL
    SELECT 'purchase_orders' UNION ALL
    SELECT 'purchase_order_items' UNION ALL
    SELECT 'goods_receipts' UNION ALL
    SELECT 'goods_receipt_items'
) AS req
LEFT JOIN information_schema.TABLES t
       ON t.TABLE_SCHEMA = DATABASE()
      AND t.TABLE_NAME = req.table_name
ORDER BY req.table_name;

-- 1b) Optional multi-store tables. These are used only when Store Operations
--     is installed; their absence does not block the single-store catalogue.
SELECT req.table_name,
       CASE WHEN t.TABLE_NAME IS NULL THEN 'NOT INSTALLED' ELSE 'PRESENT' END AS table_status
FROM (
    SELECT 'stores' AS table_name UNION ALL
    SELECT 'store_stock' UNION ALL
    SELECT 'store_transfers' UNION ALL
    SELECT 'store_transfer_items' UNION ALL
    SELECT 'store_daily_sessions' UNION ALL
    SELECT 'store_daily_items'
) AS req
LEFT JOIN information_schema.TABLES t
       ON t.TABLE_SCHEMA = DATABASE()
      AND t.TABLE_NAME = req.table_name
ORDER BY req.table_name;

-- 2) Required columns. A MISSING result must be reconciled before the
--    corresponding module is used; do not apply ad-hoc ALTER statements.
SELECT req.table_name,
       req.column_name,
       CASE WHEN c.COLUMN_NAME IS NULL THEN 'MISSING' ELSE 'PRESENT' END AS column_status,
       c.COLUMN_TYPE,
       c.IS_NULLABLE,
       c.COLUMN_DEFAULT
FROM (
    SELECT 'products' AS table_name, 'id' AS column_name UNION ALL
    SELECT 'products', 'product_name' UNION ALL
    SELECT 'products', 'author' UNION ALL
    SELECT 'products', 'publisher' UNION ALL
    SELECT 'products', 'product_type' UNION ALL
    SELECT 'products', 'isbn' UNION ALL
    SELECT 'products', 'category' UNION ALL
    SELECT 'products', 'category_id' UNION ALL
    SELECT 'products', 'brand_id' UNION ALL
    SELECT 'products', 'supplier_id' UNION ALL
    SELECT 'products', 'sku' UNION ALL
    SELECT 'products', 'barcode' UNION ALL
    SELECT 'products', 'unit' UNION ALL
    SELECT 'products', 'purchase_unit' UNION ALL
    SELECT 'products', 'units_per_purchase' UNION ALL
    SELECT 'products', 'bulk_selling_price' UNION ALL
    SELECT 'products', 'bulk_wholesale_price' UNION ALL
    SELECT 'products', 'image_path' UNION ALL
    SELECT 'products', 'buying_price' UNION ALL
    SELECT 'products', 'selling_price' UNION ALL
    SELECT 'products', 'wholesale_price' UNION ALL
    SELECT 'products', 'stock_quantity' UNION ALL
    SELECT 'products', 'reorder_level' UNION ALL
    SELECT 'products', 'icon' UNION ALL
    SELECT 'products', 'status' UNION ALL
    SELECT 'categories', 'id' UNION ALL
    SELECT 'categories', 'category_name' UNION ALL
    SELECT 'categories', 'description' UNION ALL
    SELECT 'categories', 'status' UNION ALL
    SELECT 'brands', 'id' UNION ALL
    SELECT 'brands', 'brand_name' UNION ALL
    SELECT 'brands', 'status' UNION ALL
    SELECT 'suppliers', 'id' UNION ALL
    SELECT 'suppliers', 'supplier_name' UNION ALL
    SELECT 'suppliers', 'credit_limit' UNION ALL
    SELECT 'suppliers', 'balance' UNION ALL
    SELECT 'suppliers', 'status' UNION ALL
    SELECT 'users', 'id' UNION ALL
    SELECT 'users', 'full_name' UNION ALL
    SELECT 'roles', 'id' UNION ALL
    SELECT 'roles', 'role_code' UNION ALL
    SELECT 'roles', 'role_name' UNION ALL
    SELECT 'role_permissions', 'role_id' UNION ALL
    SELECT 'role_permissions', 'module_key' UNION ALL
    SELECT 'role_permissions', 'can_view' UNION ALL
    SELECT 'role_permissions', 'can_create' UNION ALL
    SELECT 'role_permissions', 'can_edit' UNION ALL
    SELECT 'role_permissions', 'can_delete' UNION ALL
    SELECT 'price_lists', 'id' UNION ALL
    SELECT 'price_lists', 'code' UNION ALL
    SELECT 'price_lists', 'status' UNION ALL
    SELECT 'price_lists', 'is_default' UNION ALL
    SELECT 'product_prices', 'price_list_id' UNION ALL
    SELECT 'product_prices', 'product_id' UNION ALL
    SELECT 'product_prices', 'min_quantity' UNION ALL
    SELECT 'product_prices', 'price' UNION ALL
    SELECT 'stock_movements', 'product_id' UNION ALL
    SELECT 'stock_movements', 'user_id' UNION ALL
    SELECT 'stock_movements', 'movement_type' UNION ALL
    SELECT 'stock_movements', 'quantity' UNION ALL
    SELECT 'stock_movements', 'stock_before' UNION ALL
    SELECT 'stock_movements', 'stock_after' UNION ALL
    SELECT 'stock_movements', 'reference_type' UNION ALL
    SELECT 'stock_movements', 'reference_id' UNION ALL
    SELECT 'stock_movements', 'notes' UNION ALL
    SELECT 'stock_movements', 'movement_date' UNION ALL
    SELECT 'customers', 'id' UNION ALL
    SELECT 'customers', 'customer_name' UNION ALL
    SELECT 'customers', 'credit_limit' UNION ALL
    SELECT 'customers', 'balance' UNION ALL
    SELECT 'customers', 'price_list_id' UNION ALL
    SELECT 'customers', 'status' UNION ALL
    SELECT 'sales', 'id' UNION ALL
    SELECT 'sales', 'invoice_number' UNION ALL
    SELECT 'sales', 'customer_id' UNION ALL
    SELECT 'sales', 'price_list_id' UNION ALL
    SELECT 'sales', 'user_id' UNION ALL
    SELECT 'sales', 'sale_date' UNION ALL
    SELECT 'sales', 'subtotal' UNION ALL
    SELECT 'sales', 'discount' UNION ALL
    SELECT 'sales', 'tax' UNION ALL
    SELECT 'sales', 'total_amount' UNION ALL
    SELECT 'sales', 'paid_amount' UNION ALL
    SELECT 'sales', 'amount_tendered' UNION ALL
    SELECT 'sales', 'balance' UNION ALL
    SELECT 'sales', 'payment_method' UNION ALL
    SELECT 'sales', 'sale_status' UNION ALL
    SELECT 'sales', 'notes' UNION ALL
    SELECT 'sale_items', 'sale_id' UNION ALL
    SELECT 'sale_items', 'product_id' UNION ALL
    SELECT 'sale_items', 'quantity' UNION ALL
    SELECT 'sale_items', 'price' UNION ALL
    SELECT 'sale_items', 'discount' UNION ALL
    SELECT 'sale_items', 'subtotal' UNION ALL
    SELECT 'sale_items', 'buying_price' UNION ALL
    SELECT 'purchases', 'id' UNION ALL
    SELECT 'purchases', 'purchase_number' UNION ALL
    SELECT 'purchases', 'supplier_id' UNION ALL
    SELECT 'purchases', 'user_id' UNION ALL
    SELECT 'purchases', 'purchase_date' UNION ALL
    SELECT 'purchases', 'subtotal' UNION ALL
    SELECT 'purchases', 'discount' UNION ALL
    SELECT 'purchases', 'tax' UNION ALL
    SELECT 'purchases', 'total_amount' UNION ALL
    SELECT 'purchases', 'paid_amount' UNION ALL
    SELECT 'purchases', 'balance' UNION ALL
    SELECT 'purchases', 'payment_method' UNION ALL
    SELECT 'purchases', 'status' UNION ALL
    SELECT 'purchases', 'notes' UNION ALL
    SELECT 'purchase_items', 'purchase_id' UNION ALL
    SELECT 'purchase_items', 'product_id' UNION ALL
    SELECT 'purchase_items', 'quantity' UNION ALL
    SELECT 'purchase_items', 'buying_price' UNION ALL
    SELECT 'purchase_items', 'subtotal' UNION ALL
    SELECT 'purchase_items', 'entered_quantity' UNION ALL
    SELECT 'purchase_items', 'purchase_unit' UNION ALL
    SELECT 'purchase_items', 'conversion_factor' UNION ALL
    SELECT 'purchase_items', 'entered_unit_price' UNION ALL
    SELECT 'sale_items', 'entered_quantity' UNION ALL
    SELECT 'sale_items', 'sale_unit' UNION ALL
    SELECT 'sale_items', 'conversion_factor' UNION ALL
    SELECT 'sale_items', 'entered_unit_price' UNION ALL
    SELECT 'purchase_order_items', 'entered_quantity' UNION ALL
    SELECT 'purchase_order_items', 'purchase_unit' UNION ALL
    SELECT 'purchase_order_items', 'conversion_factor' UNION ALL
    SELECT 'purchase_order_items', 'entered_unit_cost' UNION ALL
    SELECT 'customer_payments', 'receipt_number' UNION ALL
    SELECT 'customer_payments', 'customer_id' UNION ALL
    SELECT 'customer_payments', 'sale_id' UNION ALL
    SELECT 'customer_payments', 'user_id' UNION ALL
    SELECT 'customer_payments', 'amount' UNION ALL
    SELECT 'customer_payments', 'payment_method' UNION ALL
    SELECT 'customer_payments', 'payment_date' UNION ALL
    SELECT 'supplier_payments', 'receipt_number' UNION ALL
    SELECT 'supplier_payments', 'supplier_id' UNION ALL
    SELECT 'supplier_payments', 'goods_receipt_id' UNION ALL
    SELECT 'supplier_payments', 'user_id' UNION ALL
    SELECT 'supplier_payments', 'amount' UNION ALL
    SELECT 'supplier_payments', 'payment_method' UNION ALL
    SELECT 'supplier_payments', 'payment_date' UNION ALL
    SELECT 'settings', 'setting_key' UNION ALL
    SELECT 'settings', 'setting_value' UNION ALL
    SELECT 'activity_logs', 'user_id' UNION ALL
    SELECT 'activity_logs', 'action' UNION ALL
    SELECT 'activity_logs', 'module' UNION ALL
    SELECT 'activity_logs', 'description' UNION ALL
    SELECT 'activity_logs', 'ip_address' UNION ALL
    SELECT 'mpesa_transactions', 'transaction_type' UNION ALL
    SELECT 'mpesa_transactions', 'direction' UNION ALL
    SELECT 'mpesa_transactions', 'phone_number' UNION ALL
    SELECT 'mpesa_transactions', 'amount' UNION ALL
    SELECT 'mpesa_transactions', 'account_reference' UNION ALL
    SELECT 'mpesa_transactions', 'merchant_request_id' UNION ALL
    SELECT 'mpesa_transactions', 'checkout_request_id' UNION ALL
    SELECT 'mpesa_transactions', 'result_code' UNION ALL
    SELECT 'mpesa_transactions', 'result_description' UNION ALL
    SELECT 'mpesa_transactions', 'result_status' UNION ALL
    SELECT 'mpesa_transactions', 'reference_type' UNION ALL
    SELECT 'mpesa_transactions', 'reference_id' UNION ALL
    SELECT 'mpesa_transactions', 'raw_response'
) AS req
LEFT JOIN information_schema.COLUMNS c
       ON c.TABLE_SCHEMA = DATABASE()
      AND c.TABLE_NAME = req.table_name
      AND c.COLUMN_NAME = req.column_name
ORDER BY req.table_name, req.column_name;

-- 3) Inspect quantity precision. Current PHP purchase/POS handlers cast
--    quantities to integers, so the present workflow is whole-unit only.
SELECT TABLE_NAME, COLUMN_NAME, COLUMN_TYPE
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = DATABASE()
  AND (
       (TABLE_NAME = 'products' AND COLUMN_NAME IN ('stock_quantity', 'reorder_level'))
    OR (TABLE_NAME = 'stock_movements' AND COLUMN_NAME IN ('quantity', 'stock_before', 'stock_after'))
    OR (TABLE_NAME = 'sale_items' AND COLUMN_NAME = 'quantity')
    OR (TABLE_NAME = 'purchase_items' AND COLUMN_NAME = 'quantity')
  )
ORDER BY TABLE_NAME, ORDINAL_POSITION;

-- Once price_lists is confirmed present, verify that code='normal' is active
-- and code='wholesale' is present when wholesale prices are configured:
-- SELECT code, status, is_default FROM price_lists WHERE code IN ('normal', 'wholesale');

-- 4) Inspect unique/index definitions, including the ISBN and price-tier keys.
SELECT TABLE_NAME,
       INDEX_NAME,
       NON_UNIQUE,
       GROUP_CONCAT(COLUMN_NAME ORDER BY SEQ_IN_INDEX) AS indexed_columns
FROM information_schema.STATISTICS
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME IN ('products', 'product_prices', 'price_lists', 'sale_items', 'purchase_items')
GROUP BY TABLE_NAME, INDEX_NAME, NON_UNIQUE
ORDER BY TABLE_NAME, INDEX_NAME;

-- 4b) Report duplicate identifiers before relying on scanner lookup or
--     applying unique-key migrations. This query does not modify any rows.
SELECT identifier_type, identifier_value, duplicate_count
FROM (
    SELECT 'SKU' AS identifier_type, sku AS identifier_value, COUNT(*) AS duplicate_count
    FROM products
    WHERE sku IS NOT NULL AND TRIM(sku) <> ''
    GROUP BY sku
    HAVING COUNT(*) > 1
    UNION ALL
    SELECT 'Barcode', barcode, COUNT(*)
    FROM products
    WHERE barcode IS NOT NULL AND TRIM(barcode) <> ''
    GROUP BY barcode
    HAVING COUNT(*) > 1
    UNION ALL
    SELECT 'ISBN', isbn, COUNT(*)
    FROM products
    WHERE isbn IS NOT NULL AND TRIM(isbn) <> ''
    GROUP BY isbn
    HAVING COUNT(*) > 1
) AS duplicate_identifiers
ORDER BY identifier_type, identifier_value;

-- 5) Inspect catalogue, price, transaction and stock foreign keys.
SELECT k.TABLE_NAME,
       k.COLUMN_NAME,
       k.CONSTRAINT_NAME,
       k.REFERENCED_TABLE_NAME,
       k.REFERENCED_COLUMN_NAME,
       rc.DELETE_RULE,
       rc.UPDATE_RULE
FROM information_schema.KEY_COLUMN_USAGE k
LEFT JOIN information_schema.REFERENTIAL_CONSTRAINTS rc
       ON rc.CONSTRAINT_SCHEMA = k.CONSTRAINT_SCHEMA
      AND rc.CONSTRAINT_NAME = k.CONSTRAINT_NAME
      AND rc.TABLE_NAME = k.TABLE_NAME
WHERE k.TABLE_SCHEMA = DATABASE()
  AND k.REFERENCED_TABLE_NAME IS NOT NULL
  AND k.TABLE_NAME IN (
      'products', 'product_prices', 'stock_movements',
      'sale_items', 'purchase_items', 'customer_payments',
      'supplier_payments'
  )
ORDER BY k.TABLE_NAME, k.CONSTRAINT_NAME;
