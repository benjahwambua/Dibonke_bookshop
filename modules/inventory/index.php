<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/db.php';
requireModuleAccess('products');

$pageTitle = 'Inventory Overview';
$search = trim((string)($_GET['q'] ?? ''));
$stockFilter = (string)($_GET['stock'] ?? 'all');
if (!in_array($stockFilter, ['all', 'low', 'out', 'healthy'], true)) {
    $stockFilter = 'all';
}

$hasStoreStock = (bool)$conn->query("SHOW TABLES LIKE 'store_stock'")->fetchColumn();
$storeStockJoin = $hasStoreStock
    ? " LEFT JOIN (SELECT product_id, SUM(quantity) AS total_quantity FROM store_stock GROUP BY product_id) ss ON ss.product_id = p.id"
    : "";
$availableStockSql = $hasStoreStock ? "(p.stock_quantity + COALESCE(ss.total_quantity, 0))" : "p.stock_quantity";

$summary = $conn->query("
    SELECT
        COUNT(*) AS product_count,
        COUNT(CASE WHEN {$availableStockSql} > 0 THEN 1 END) AS stocked_products,
        COALESCE(SUM({$availableStockSql} * p.buying_price), 0) AS stock_value,
        SUM(CASE WHEN {$availableStockSql} <= 0 THEN 1 ELSE 0 END) AS out_of_stock,
        SUM(CASE WHEN {$availableStockSql} > 0 AND {$availableStockSql} <= p.reorder_level THEN 1 ELSE 0 END) AS low_stock
    FROM products p{$storeStockJoin}
    WHERE p.status = 'Active'
")->fetch(PDO::FETCH_ASSOC);

$where = ["p.status = 'Active'"];
$params = [];
if ($search !== '') {
    $where[] = "(p.product_name LIKE ? OR p.sku LIKE ? OR p.barcode LIKE ? OR p.isbn LIKE ?)";
    $like = '%' . $search . '%';
    array_push($params, $like, $like, $like, $like);
}
if ($stockFilter === 'low') {
    $where[] = "{$availableStockSql} > 0 AND {$availableStockSql} <= p.reorder_level";
} elseif ($stockFilter === 'out') {
    $where[] = "{$availableStockSql} <= 0";
} elseif ($stockFilter === 'healthy') {
    $where[] = "{$availableStockSql} > p.reorder_level";
}

$sql = "SELECT p.id, p.product_name, p.sku, {$availableStockSql} AS stock_quantity, p.reorder_level, p.unit, p.buying_price
        FROM products p{$storeStockJoin} WHERE " . implode(' AND ', $where) . "
        ORDER BY
            CASE WHEN {$availableStockSql} <= 0 THEN 0
                 WHEN {$availableStockSql} <= p.reorder_level THEN 1 ELSE 2 END,
            p.product_name";
$stmt = $conn->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
?>
<main class="content">
    <nav class="breadcrumbs" aria-label="Breadcrumb"><a href="<?= BASE_URL ?>/modules/products/index.php">Catalogue</a><span aria-hidden="true">/</span><span class="current">Inventory Overview</span></nav>

    <div class="page-head">
        <div>
            <h1>Inventory Overview</h1>
            <p>See what is in stock, what is running low and what needs replenishing.</p>
        </div>
        <div class="inventory-actions">
            <a class="btn btn-light" href="<?= BASE_URL ?>/modules/products/index.php"><i class="fas fa-book"></i> Catalogue</a>
            <a class="btn btn-light" href="<?= BASE_URL ?>/modules/inventory/valuation.php"><i class="fas fa-chart-line"></i> Valuation Snapshots</a>
            <?php if (canAccessModule('stock_movements')): ?>
                <a class="btn btn-primary" href="<?= BASE_URL ?>/modules/stock_movements/index.php"><i class="fas fa-exchange-alt"></i> Stock Movements</a>
            <?php endif; ?>
        </div>
    </div>

    <section class="stats-grid inventory-stats" aria-label="Inventory summary">
        <div class="stat inventory-stat"><span>Active products</span><strong><?= number_format((int)$summary['product_count']) ?></strong></div>
        <div class="inventory-stat"><span>Products with stock</span><strong><?= number_format((int)$summary['stocked_products']) ?></strong></div>
        <div class="inventory-stat"><span>Stock cost value</span><strong>KES <?= number_format((float)$summary['stock_value'], 2) ?></strong></div>
        <div class="inventory-stat"><span>Low stock</span><strong><?= number_format((int)$summary['low_stock']) ?></strong></div>
        <div class="inventory-stat"><span>Out of stock</span><strong><?= number_format((int)$summary['out_of_stock']) ?></strong></div>
    </section>

    <form class="toolbar inventory-toolbar" method="get">
        <input type="search" name="q" value="<?= e($search) ?>" placeholder="Search by book, product, SKU, barcode or ISBN">
        <select name="stock" aria-label="Stock status">
            <option value="all" <?= $stockFilter === 'all' ? 'selected' : '' ?>>All stock levels</option>
            <option value="low" <?= $stockFilter === 'low' ? 'selected' : '' ?>>Low stock</option>
            <option value="out" <?= $stockFilter === 'out' ? 'selected' : '' ?>>Out of stock</option>
            <option value="healthy" <?= $stockFilter === 'healthy' ? 'selected' : '' ?>>Healthy stock</option>
        </select>
        <button class="btn btn-primary" type="submit"><i class="fas fa-search"></i> Search</button>
        <a class="inventory-btn light" href="<?= BASE_URL ?>/modules/inventory/index.php">Reset</a>
    </form>

    <div class="table-card">
        <div class="table-wrap">
            <table class="table inventory-table">
                <thead><tr><th>Product / Book</th><th>SKU</th><th>Available stock</th><th>Reorder level</th><th>Stock cost value</th><th>Status</th></tr></thead>
                <tbody>
                <?php if (!$products): ?>
                    <tr><td colspan="6" class="empty-state">No products match this search or stock filter.</td></tr>
                <?php else: foreach ($products as $product):
                    $quantity = (int)$product['stock_quantity'];
                    $reorder = (int)$product['reorder_level'];
                    $statusClass = $quantity <= 0 ? 'out' : ($quantity <= $reorder ? 'low' : 'ok');
                    $statusLabel = $quantity <= 0 ? 'Out of stock' : ($quantity <= $reorder ? 'Low stock' : 'In stock');
                ?>
                    <tr>
                        <td><strong><?= e($product['product_name']) ?></strong></td>
                        <td><?= e($product['sku'] ?: '—') ?></td>
                        <td><strong><?= number_format($quantity) ?></strong> <?= e($product['unit'] ?: 'units') ?></td>
                        <td><?= number_format($reorder) ?> <?= e($product['unit'] ?: 'units') ?></td>
                        <td>KES <?= number_format($quantity * (float)$product['buying_price'], 2) ?></td>
                        <td><span class="inventory-status <?= e($statusClass) ?>"><?= e($statusLabel) ?></span></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <p class="inventory-note">Stock quantities and cost values include Main Store and all selling stores when Store Operations is installed. Values use each product's recorded weighted-average buying cost. Product quantities are shown in their own stock units and are not added together across different units. To receive stock, record a purchase; use a stock adjustment only for counts or corrections.</p>
</main>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
