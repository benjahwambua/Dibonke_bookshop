-- Dibonke Bookshop: duplicate product identifier audit
-- READ ONLY. Run only after the products table exists in the selected database.
-- Review and resolve any returned rows manually before applying unique indexes.
-- This script never changes or deletes product records.

SELECT identifier_type, identifier_value, duplicate_count
FROM (
    SELECT 'SKU' AS identifier_type,
           sku AS identifier_value,
           COUNT(*) AS duplicate_count
    FROM products
    WHERE sku IS NOT NULL AND TRIM(sku) <> ''
    GROUP BY sku
    HAVING COUNT(*) > 1

    UNION ALL

    SELECT 'Barcode',
           barcode,
           COUNT(*)
    FROM products
    WHERE barcode IS NOT NULL AND TRIM(barcode) <> ''
    GROUP BY barcode
    HAVING COUNT(*) > 1

    UNION ALL

    SELECT 'ISBN (normalized)',
           UPPER(REPLACE(REPLACE(TRIM(isbn), '-', ''), ' ', '')),
           COUNT(*)
    FROM products
    WHERE isbn IS NOT NULL AND TRIM(isbn) <> ''
    GROUP BY UPPER(REPLACE(REPLACE(TRIM(isbn), '-', ''), ' ', ''))
    HAVING COUNT(*) > 1
) AS duplicate_identifiers
ORDER BY identifier_type, identifier_value;

-- Show current product identifier indexes so missing uniqueness controls
-- can be planned after the duplicate report has been reviewed.
SELECT INDEX_NAME,
       NON_UNIQUE,
       GROUP_CONCAT(COLUMN_NAME ORDER BY SEQ_IN_INDEX) AS indexed_columns
FROM information_schema.STATISTICS
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME = 'products'
  AND COLUMN_NAME IN ('sku', 'barcode', 'isbn')
GROUP BY INDEX_NAME, NON_UNIQUE
ORDER BY INDEX_NAME;
