<?php
declare(strict_types=1);

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/product_helpers.php';
require_once __DIR__ . '/../../includes/audit.php';

requireModulePermission('products', 'create');

$autoload = __DIR__ . '/../../vendor/autoload.php';
if (!is_file($autoload)) {
    http_response_code(500);
    exit('Excel import requires PhpSpreadsheet. Run composer install in the Dibonke project folder, then reload this page.');
}
require_once $autoload;

$pageTitle = 'Import Products';
$flash = '';
$preview = $_SESSION['product_import_preview'] ?? null;

$columns = [
    'Product Name', 'Product Type', 'ISBN', 'Author', 'Publisher',
    'SKU', 'Barcode', 'Category', 'Brand', 'Supplier',
    'Sale Unit', 'Purchase Unit', 'Units per Purchase',
    'Buying Price', 'Retail Selling Price', 'Wholesale Price',
    'Opening Stock', 'Reorder Level',
    'Retail Price per Purchase Unit', 'Wholesale Price per Purchase Unit'
];

$allowedUnits = ['Piece','Pack','Box','Carton','Dozen','Ream','Set','Pair','Bottle','Roll','Bundle','Packet','Kilogram','Gram','Litre','Millilitre','Metre','Centimetre','Unit'];

function importNumber(mixed $value, string $label, bool $integer = false, bool $allowBlank = false): float|int|null
{
    if ($value === null || trim((string)$value) === '') {
        if ($allowBlank) return null;
        throw new RuntimeException($label . ' is required.');
    }
    if (!is_numeric($value)) throw new RuntimeException($label . ' must be numeric.');
    $number = (float)$value;
    if ($number < 0) throw new RuntimeException($label . ' cannot be negative.');
    if ($integer && floor($number) !== $number) throw new RuntimeException($label . ' must be a whole number.');
    return $integer ? (int)$number : $number;
}

function importResolveMaster(PDO $db, string $table, string $column, string $value, string $permission, string $label): int
{
    if ($value === '') return 0;
    $lookup = $db->prepare("SELECT id, status FROM " . $table . " WHERE LOWER(" . $column . ") = LOWER(?) LIMIT 1");
    $lookup->execute([$value]);
    $found = $lookup->fetch(PDO::FETCH_ASSOC);
    if ($found) {
        if ($found['status'] !== 'Active') throw new RuntimeException($label . ' "' . $value . '" is inactive.');
        return (int)$found['id'];
    }
    if (!hasModulePermission($permission, 'create')) {
        throw new RuntimeException('You do not have permission to create the ' . strtolower($label) . ' "' . $value . '".');
    }
    if ($table === 'categories') {
        $stmt = $db->prepare("INSERT INTO categories (category_name, description, status) VALUES (?, NULL, 'Active')");
    } elseif ($table === 'brands') {
        $stmt = $db->prepare("INSERT INTO brands (brand_name, description, status) VALUES (?, NULL, 'Active')");
    } else {
        $stmt = $db->prepare("INSERT INTO suppliers (supplier_name, contact_person, phone, email, address, tax_pin, credit_limit, balance, status, notes) VALUES (?, NULL, NULL, NULL, NULL, NULL, 0, 0, 'Active', NULL)");
    }
    $stmt->execute([$value]);
    return (int)$db->lastInsertId();
}

function importCheckIdentifier(PDO $db, string $column, ?string $value, string $label): void
{
    if ($value === null || $value === '') return;
    if (!in_array($column, ['sku','barcode','isbn'], true)) throw new LogicException('Invalid identifier field.');
    $stmt = $db->prepare("SELECT id FROM products WHERE " . $column . " = ? LIMIT 1");
    $stmt->execute([$value]);
    if ($stmt->fetchColumn()) throw new RuntimeException($label . ' "' . $value . '" already exists.');
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['template'])) {
    $book = new Spreadsheet();
    $sheet = $book->getActiveSheet();
    $sheet->setTitle('Products');
    foreach ($columns as $index => $heading) {
        $sheet->setCellValueByColumnAndRow($index + 1, 1, $heading);
        $sheet->getColumnDimensionByColumn($index + 1)->setAutoSize(true);
    }
    $sheet->freezePane('A2');
    $sheet->getStyle('A1:T1')->getFont()->setBold(true);
    // Keep the Products sheet empty so sample data can never be imported by accident.
    if (ob_get_length()) ob_end_clean();
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="dibonke_products_template.xlsx"');
    header('Cache-Control: max-age=0');
    (new Xlsx($book))->save('php://output');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'clear') {
        unset($_SESSION['product_import_preview']);
        header('Location: import.php');
        exit;
    }

    if ($action === 'preview') {
        unset($_SESSION['product_import_preview']);
        $preview = null;
        try {
            if (!isset($_FILES['excel_file']) || $_FILES['excel_file']['error'] !== UPLOAD_ERR_OK) {
                throw new RuntimeException('Choose an Excel file to upload.');
            }
            if ((int)$_FILES['excel_file']['size'] > 10 * 1024 * 1024) {
                throw new RuntimeException('The Excel file must not exceed 10 MB.');
            }
            $extension = strtolower(pathinfo((string)$_FILES['excel_file']['name'], PATHINFO_EXTENSION));
            if ($extension !== 'xlsx') throw new RuntimeException('Please upload an .xlsx Excel workbook.');
            $reader = IOFactory::createReader('Xlsx');
            $reader->setReadDataOnly(true);
            $workbook = $reader->load($_FILES['excel_file']['tmp_name']);
            $sheet = $workbook->getActiveSheet();
            $data = $sheet->toArray(null, true, true, true);
            if (count($data) < 2) throw new RuntimeException('The workbook has no product rows.');

            $headerMap = [];
            foreach (($data[1] ?? []) as $letter => $heading) {
                $key = strtolower(trim((string)$heading));
                if ($key !== '') $headerMap[$key] = $letter;
            }
            $required = ['product name','buying price','retail selling price'];
            foreach ($required as $heading) {
                if (!isset($headerMap[$heading])) throw new RuntimeException('The Excel file is missing the required column: ' . $heading . '. Download and use the Dibonke template.');
            }

            $normalId = (int)$conn->query("SELECT id FROM price_lists WHERE code='normal' AND status='Active' LIMIT 1")->fetchColumn();
            if ($normalId <= 0) throw new RuntimeException('The active Standard price list is missing. Complete the price-list setup before importing.');
            $wholesaleId = (int)$conn->query("SELECT id FROM price_lists WHERE code='wholesale' AND status='Active' LIMIT 1")->fetchColumn();

            $rows = [];
            $seen = ['sku'=>[], 'barcode'=>[], 'isbn'=>[]];
            $rowNumber = 1;
            foreach ($data as $line => $cells) {
                if ($line === 1) continue;
                $values = [];
                foreach ($headerMap as $heading => $letter) $values[$heading] = trim((string)($cells[$letter] ?? ''));
                if (implode('', $values) === '') continue;
                $rowNumber++;
                $row = ['source_row'=>(int)$line, 'errors'=>[]];
                try {
                    $name = $values['product name'] ?? '';
                    if ($name === '' || strlen($name) > 160) throw new RuntimeException('Product Name is required (maximum 160 characters).');
                    $type = normalizeProductType(($values['product type'] ?? '') ?: 'General');
                    $isbn = normalizeProductIsbnForType($values['isbn'] ?? '', $type);
                    $sku = normalizeProductSku($values['sku'] ?? '');
                    $barcode = normalizeProductBarcode($values['barcode'] ?? '');
                    foreach (['sku'=>$sku,'barcode'=>$barcode,'isbn'=>$isbn] as $field=>$identifier) {
                        if ($identifier !== null) {
                            $seenKey = strtolower($identifier);
                            if (isset($seen[$field][$seenKey])) throw new RuntimeException(strtoupper($field) . ' is repeated in this spreadsheet.');
                            $seen[$field][$seenKey] = true;
                            importCheckIdentifier($conn, $field, $identifier, strtoupper($field));
                        }
                    }
                    $saleUnit = ($values['sale unit'] ?? '') ?: 'Piece';
                    $purchaseUnit = ($values['purchase unit'] ?? '') ?: $saleUnit;
                    if (!in_array($saleUnit, $allowedUnits, true) || !in_array($purchaseUnit, $allowedUnits, true)) throw new RuntimeException('Sale Unit or Purchase Unit is not in the supported unit list.');
                    $units = importNumber((($values['units per purchase'] ?? '') ?: '1'), 'Units per Purchase', true);
                    if ($units < 1) throw new RuntimeException('Units per Purchase must be at least 1.');
                    $buy = importNumber($values['buying price'] ?? null, 'Buying Price');
                    $sell = importNumber($values['retail selling price'] ?? null, 'Retail Selling Price');
                    $wholesale = importNumber($values['wholesale price'] ?? '0', 'Wholesale Price', false, true) ?? 0;
                    $stock = importNumber($values['opening stock'] ?? '0', 'Opening Stock', true, true) ?? 0;
                    $reorder = importNumber($values['reorder level'] ?? '10', 'Reorder Level', true, true) ?? 10;
                    $bulkSell = importNumber($values['retail price per purchase unit'] ?? null, 'Retail Price per Purchase Unit', false, true);
                    $bulkWholesale = importNumber($values['wholesale price per purchase unit'] ?? null, 'Wholesale Price per Purchase Unit', false, true);
                    if ($wholesale > 0 && $wholesaleId <= 0) throw new RuntimeException('Wholesale price list is not configured.');
                    $author = $values['author'] ?? '';
                    $publisher = $values['publisher'] ?? '';
                    $category = $values['category'] ?? '';
                    $brand = $values['brand'] ?? '';
                    $supplier = $values['supplier'] ?? '';
                    if (strlen($author)>160 || strlen($publisher)>160 || strlen($category)>100 || strlen($brand)>100 || strlen($supplier)>150) throw new RuntimeException('One or more text fields exceed the database field limit.');
                    foreach ([['categories','category_name',$category,'categories','Category'],['brands','brand_name',$brand,'brands','Brand'],['suppliers','supplier_name',$supplier,'suppliers','Supplier']] as $master) {
                        if ($master[2] === '') continue;
                        $masterCheck = $conn->prepare("SELECT status FROM " . $master[0] . " WHERE LOWER(" . $master[1] . ") = LOWER(?) LIMIT 1");
                        $masterCheck->execute([$master[2]]);
                        $masterStatus = $masterCheck->fetchColumn();
                        if ($masterStatus !== false && $masterStatus !== 'Active') throw new RuntimeException($master[4] . ' "' . $master[2] . '" is inactive.');
                        if ($masterStatus === false && !hasModulePermission($master[3], 'create')) throw new RuntimeException('You do not have permission to create ' . strtolower($master[4]) . ' "' . $master[2] . '".');
                    }
                    $row += [
                        'product_name'=>$name,'product_type'=>$type,'isbn'=>$isbn,'author'=>$author,'publisher'=>$publisher,
                        'sku'=>$sku,'barcode'=>$barcode,'category'=>$category,'brand'=>$brand,'supplier'=>$supplier,
                        'unit'=>$saleUnit,'purchase_unit'=>$purchaseUnit,'units_per_purchase'=>$units,
                        'buying_price'=>$buy,'selling_price'=>$sell,'wholesale_price'=>$wholesale,
                        'stock_quantity'=>$stock,'reorder_level'=>$reorder,'bulk_selling_price'=>$bulkSell,
                        'bulk_wholesale_price'=>$bulkWholesale
                    ];
                    $row['valid'] = true;
                } catch (Throwable $e) {
                    $row['valid'] = false;
                    $row['errors'][] = $e->getMessage();
                }
                $rows[] = $row;
                if (count($rows) > 5000) throw new RuntimeException('A maximum of 5,000 product rows can be imported at a time.');
            }
            if (!$rows) throw new RuntimeException('No product rows were found below the heading row.');
            $_SESSION['product_import_preview'] = ['rows'=>$rows, 'created_at'=>time()];
            $preview = $_SESSION['product_import_preview'];
            $validCount = count(array_filter($rows, fn($r)=>!empty($r['valid'])));
            $errorCount = count($rows) - $validCount;
            $flash = 'Preview ready: ' . $validCount . ' valid product(s), ' . $errorCount . ' row(s) with errors.';
        } catch (Throwable $e) {
            $flash = $e->getMessage();
        }
    } elseif ($action === 'import') {
        $saved = 0;
        try {
            $pending = $_SESSION['product_import_preview']['rows'] ?? [];
            if (!$pending) throw new RuntimeException('Your preview has expired. Upload the workbook again.');
            $validRows = array_values(array_filter($pending, fn($r)=>!empty($r['valid'])));
            if (!$validRows) throw new RuntimeException('There are no valid rows to import.');
            $normalId = (int)$conn->query("SELECT id FROM price_lists WHERE code='normal' AND status='Active' LIMIT 1")->fetchColumn();
            $wholesaleId = (int)$conn->query("SELECT id FROM price_lists WHERE code='wholesale' AND status='Active' LIMIT 1")->fetchColumn();
            if ($normalId <= 0) throw new RuntimeException('The active Standard price list is missing.');
            if (array_sum(array_column($validRows,'wholesale_price')) > 0 && $wholesaleId <= 0) throw new RuntimeException('The active Wholesale price list is missing.');
            $hasStoreId = (bool)$conn->query("SHOW COLUMNS FROM stock_movements LIKE 'store_id'")->fetchColumn();
            $mainStoreId = $hasStoreId ? (int)$conn->query("SELECT id FROM stores WHERE store_code='MAIN' LIMIT 1")->fetchColumn() : 0;
            if ($hasStoreId && $mainStoreId <= 0 && array_sum(array_column($validRows,'stock_quantity')) > 0) throw new RuntimeException('Main Store is missing. Complete the Store Operations setup before importing opening stock.');

            $conn->beginTransaction();
            $productInsert = $conn->prepare("INSERT INTO products (product_name,product_type,isbn,author,publisher,category,category_id,brand_id,supplier_id,sku,barcode,unit,purchase_unit,units_per_purchase,buying_price,selling_price,wholesale_price,bulk_selling_price,bulk_wholesale_price,stock_quantity,reorder_level,icon,image_path,status) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,'📦',NULL,'Active')");
            $priceInsert = $conn->prepare("INSERT INTO product_prices (price_list_id,product_id,min_quantity,price) VALUES (?,?,1,?) ON DUPLICATE KEY UPDATE price=VALUES(price)");
            $movement = $hasStoreId
                ? $conn->prepare("INSERT INTO stock_movements (product_id,store_id,user_id,movement_type,quantity,stock_before,stock_after,reference_type,reference_id,notes,movement_date) VALUES (?,?,?,'Opening Stock',?,0,?,'product',?,?,?)")
                : $conn->prepare("INSERT INTO stock_movements (product_id,user_id,movement_type,quantity,stock_before,stock_after,reference_type,reference_id,notes,movement_date) VALUES (?,?,'Opening Stock',?,0,?,'product',?,?,?)");

            foreach ($validRows as $row) {
                $categoryId = importResolveMaster($conn,'categories','category_name',$row['category'],'categories','Category');
                $brandId = importResolveMaster($conn,'brands','brand_name',$row['brand'],'brands','Brand');
                $supplierId = importResolveMaster($conn,'suppliers','supplier_name',$row['supplier'],'suppliers','Supplier');
                $sku = $row['sku'] ?: generateProductSku($conn,$row['product_type'],$row['product_name']);
                assertProductIdentifierAvailable($conn,'sku',$sku);
                assertProductIdentifierAvailable($conn,'barcode',$row['barcode']);
                if ($row['isbn'] !== null) importCheckIdentifier($conn,'isbn',$row['isbn'],'ISBN');
                $categoryName = $row['category'] !== '' ? $row['category'] : null;
                $productInsert->execute([
                    $row['product_name'],$row['product_type'],$row['isbn'],$row['author'] ?: null,$row['publisher'] ?: null,
                    $categoryName,$categoryId ?: null,$brandId ?: null,$supplierId ?: null,$sku,$row['barcode'],
                    $row['unit'],$row['purchase_unit'],$row['units_per_purchase'],$row['buying_price'],$row['selling_price'],
                    $row['wholesale_price'],$row['bulk_selling_price'],$row['bulk_wholesale_price'],$row['stock_quantity'],$row['reorder_level']
                ]);
                $productId = (int)$conn->lastInsertId();
                $priceInsert->execute([$normalId,$productId,$row['selling_price']]);
                if ($row['wholesale_price'] > 0) $priceInsert->execute([$wholesaleId,$productId,$row['wholesale_price']]);
                if ($row['stock_quantity'] > 0) {
                    $now = date('Y-m-d H:i:s');
                    if ($hasStoreId) {
                        $movement->execute([$productId,$mainStoreId,(int)$_SESSION['user_id'],$row['stock_quantity'],$row['stock_quantity'],$productId,'Opening stock imported from Excel',$now]);
                    } else {
                        $movement->execute([$productId,(int)$_SESSION['user_id'],$row['stock_quantity'],$row['stock_quantity'],$productId,'Opening stock imported from Excel',$now]);
                    }
                }
                recordAuditEvent($conn,'Create','products','Imported product ' . $row['product_name'],'product',$productId,null,['sku'=>$sku,'barcode'=>$row['barcode'],'opening_stock'=>$row['stock_quantity'],'source'=>'Excel import']);
                $saved++;
            }
            $conn->commit();
            unset($_SESSION['product_import_preview']);
            $flash = 'Successfully imported ' . $saved . ' product(s).';
            $preview = null;
        } catch (Throwable $e) {
            if ($conn->inTransaction()) $conn->rollBack();
            $saved = 0;
            $flash = 'Import was cancelled and no products were saved: ' . $e->getMessage();
        }
    }
}

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
?>
<main class="content">
<style>
.import-wrap{max-width:1180px;margin:0 auto}.import-head{display:flex;justify-content:space-between;align-items:center;gap:14px;flex-wrap:wrap;margin-bottom:20px}.import-head h1{margin:0}.muted{color:#64748b}.panel{background:#fff;border:1px solid #e2e8f0;border-radius:13px;padding:20px;margin-bottom:18px;box-shadow:0 2px 8px #0f172a08}.steps{display:grid;grid-template-columns:repeat(3,1fr);gap:12px}.step{background:#f8fafc;border-radius:10px;padding:14px}.step strong{display:block;margin-bottom:5px}.upload-form{display:flex;gap:12px;align-items:center;flex-wrap:wrap}.upload-form input{max-width:100%;padding:10px;border:1px solid #cbd5e1;border-radius:8px}.btn{display:inline-flex;align-items:center;gap:7px;padding:10px 15px;border-radius:8px;text-decoration:none;border:0;cursor:pointer;font-weight:700;font-size:13px}.btn-primary{background:#004a99;color:white}.btn-light{background:#eef2f7;color:#334155}.alert{padding:12px 15px;border-radius:9px;margin-bottom:16px;background:#eff6ff;color:#1e40af}.table-wrap{overflow:auto}.preview-table{border-collapse:collapse;width:100%;min-width:850px}.preview-table th{background:#004a99;color:white;text-align:left;padding:10px;font-size:12px}.preview-table td{padding:10px;border-bottom:1px solid #e2e8f0;font-size:12px;vertical-align:top}.row-error{background:#fff7f7}.error-text{color:#b91c1c}.good{color:#047857;font-weight:700}.bad{color:#b91c1c;font-weight:700}@media(max-width:700px){.steps{grid-template-columns:1fr}.panel{padding:15px}}
</style>
<div class="import-wrap">
 <div class="import-head"><div><h1>Import Products from Excel</h1><p class="muted">Upload a workbook to add products in bulk without replacing existing records.</p></div><a class="btn btn-light" href="<?=BASE_URL?>/modules/products/index.php">Back to Products</a></div>
 <?php if($flash!==''): ?><div class="alert"><?=e($flash)?></div><?php endif; ?>
 <section class="panel">
  <h3>Step 1 — Download the template</h3>
  <p class="muted">Use the Dibonke template so column names are recognised. Keep the first row as the headings. Product Type must be Book, Stationery or General.</p>
  <a class="btn btn-primary" href="import.php?template=1"><i class="fas fa-file-excel"></i> Download Excel Template</a>
 </section>
 <section class="panel">
  <h3>Step 2 — Upload your completed workbook</h3>
  <div class="steps"><div class="step"><strong>Required</strong><span>Product Name, Buying Price and Retail Selling Price.</span></div><div class="step"><strong>Units</strong><span>Sale Unit defaults to Piece; Purchase Unit defaults to Sale Unit; units per purchase defaults to 1.</span></div><div class="step"><strong>Optional</strong><span>ISBN, author, publisher, SKU, barcode, category, brand, supplier, wholesale pricing and opening stock.</span></div></div>
  <form class="upload-form" method="post" enctype="multipart/form-data" style="margin-top:18px">
   <input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="preview">
   <input type="file" name="excel_file" accept=".xlsx" required>
   <button class="btn btn-primary" type="submit">Upload &amp; Preview</button>
  </form>
  <p class="muted" style="font-size:12px;margin-top:10px">Excel .xlsx only · Maximum 10 MB · Maximum 5,000 products per import.</p>
 </section>
 <?php if(is_array($preview) && !empty($preview['rows'])): $validCount=count(array_filter($preview['rows'],fn($r)=>!empty($r['valid']))); $errorCount=count($preview['rows'])-$validCount; ?>
 <section class="panel">
  <h3>Step 3 — Review before importing</h3>
  <p><strong><?=number_format($validCount)?></strong> valid product(s) · <strong class="error-text"><?=number_format($errorCount)?></strong> row(s) with errors.</p>
  <p class="muted">Rows with errors will not be imported. Existing products will never be overwritten. All valid rows are saved together; if a database error occurs, the entire import is rolled back.</p>
  <div class="table-wrap"><table class="preview-table"><thead><tr><th>Excel Row</th><th>Product</th><th>SKU / Barcode / ISBN</th><th>Category</th><th>Prices (KES)</th><th>Opening Stock</th><th>Validation</th></tr></thead><tbody>
  <?php foreach($preview['rows'] as $row): ?><tr class="<?=empty($row['valid'])?'row-error':''?>"><td><?= (int)$row['source_row'] ?></td><td><strong><?=e($row['product_name']??'—')?></strong><br><?=e($row['product_type']??'')?></td><td><?=e($row['sku']??'Auto SKU')?> <br><?=e($row['barcode']??'')?> <br><?=e($row['isbn']??'')?></td><td><?=e($row['category']??'—')?></td><td>Buy: <?=isset($row['buying_price'])?number_format((float)$row['buying_price'],2):'—'?><br>Retail: <?=isset($row['selling_price'])?number_format((float)$row['selling_price'],2):'—'?><br>Wholesale: <?=isset($row['wholesale_price'])?number_format((float)$row['wholesale_price'],2):'—'?></td><td><?=e($row['stock_quantity']??'—')?></td><td><?php if(!empty($row['valid'])): ?><span class="good">Ready</span><?php else: ?><span class="bad"><?=e(implode(' ', $row['errors']??[]))?></span><?php endif;?></td></tr><?php endforeach;?>
  </tbody></table></div>
  <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:18px">
   <?php if($validCount>0): ?><form method="post"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="import"><button class="btn btn-primary" type="submit">Import <?=number_format($validCount)?> Valid Product(s)</button></form><?php endif;?>
   <form method="post"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="clear"><button class="btn btn-light" type="submit">Discard Preview</button></form>
  </div>
 </section>
 <?php endif;?>
</div>
</main>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
