# Excel product import

Dibonke supports bulk product creation from Excel workbooks (.xlsx) in **Products → Import Products**.

## Install the spreadsheet dependency

From the Dibonke project folder, run the following command in PowerShell:

    composer install

This installs PhpSpreadsheet from composer.json. The vendor/ directory is generated locally and is not committed to Git.

## Import workflow

1. Open **Products → Import Products**.
2. Download the Dibonke Excel template.
3. Enter one product per row in the Products worksheet. Keep the first row unchanged.
4. Upload the .xlsx workbook and review the validation preview.
5. Correct errors in Excel and upload again, or confirm the import of the valid rows.

Existing products are never overwritten. Duplicate SKU, barcode and ISBN values are rejected. Rows with validation errors are shown and excluded from the import. All valid rows are saved in one database transaction; if saving any valid row fails, the entire import is rolled back.

## Template columns

| Column | Required | Notes |
|---|---|---|
| Product Name | Yes | Up to 160 characters |
| Product Type | No | Book, Stationery or General; defaults to General |
| ISBN | No | Valid ISBN-10 or ISBN-13; only for Books |
| Author | No | Book author |
| Publisher | No | Publisher name |
| SKU | No | Generated automatically when blank |
| Barcode | No | Must be unique when supplied |
| Category | No | Existing category or create permission required |
| Brand | No | Existing brand or create permission required |
| Supplier | No | Existing supplier or create permission required |
| Sale Unit | No | Defaults to Piece |
| Purchase Unit | No | Defaults to Sale Unit |
| Units per Purchase | No | Defaults to 1; e.g. 12 pieces per dozen |
| Buying Price | Yes | Cost per stock/sale unit, in KES |
| Retail Selling Price | Yes | Retail price per stock/sale unit, in KES |
| Wholesale Price | No | Wholesale price per stock/sale unit, in KES |
| Opening Stock | No | Whole number; defaults to 0 |
| Reorder Level | No | Whole number; defaults to 10 |
| Retail Price per Purchase Unit | No | Optional carton/box retail price |
| Wholesale Price per Purchase Unit | No | Optional carton/box wholesale price |

## Stock and price handling

- Retail prices are linked to the active normal price list.
- Wholesale prices require the active wholesale price list.
- Opening stock is written to the product balance and the stock movement ledger. When Store Operations is installed, opening stock is assigned to Main Store.
- Category, brand and supplier records are created only when the importing user has the relevant create permission.
- Maximum workbook size: 10 MB. Maximum batch: 5,000 product rows.
- The importer currently accepts .xlsx workbooks only.
