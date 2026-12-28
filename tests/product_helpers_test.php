<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/product_helpers.php';

$passed = 0;
$failed = 0;

function checkProductHelper(bool $condition, string $message): void
{
    global $passed, $failed;
    if ($condition) {
        $passed++;
        echo "PASS: {$message}\n";
        return;
    }
    $failed++;
    echo "FAIL: {$message}\n";
}

function expectProductHelperException(callable $callback, string $message): void
{
    try {
        $callback();
        checkProductHelper(false, $message);
    } catch (RuntimeException $exception) {
        checkProductHelper(true, $message);
    }
}

checkProductHelper(normalizeProductIsbn('0306406152') === '0306406152', 'accepts a valid ISBN-10');
checkProductHelper(normalizeProductIsbn('9780306406157') === '9780306406157', 'accepts a valid ISBN-13');
checkProductHelper(normalizeProductIsbn('978-0-306-40615-7') === '9780306406157', 'normalizes ISBN separators');
checkProductHelper(normalizeProductIsbn('080442957X') === '080442957X', 'accepts a valid ISBN-10 ending in X');
checkProductHelper(normalizeProductIsbn('080442957x') === '080442957X', 'normalizes a lowercase ISBN-10 x check digit');
checkProductHelper(normalizeProductIsbn('9791234567896') === '9791234567896', 'accepts a valid 979-prefix ISBN-13');
expectProductHelperException(
    static function (): void { normalizeProductIsbn('0804429579'); },
    'rejects an ISBN-10 with an invalid check digit'
);
checkProductHelper(normalizeProductIsbn('') === null, 'allows a blank optional ISBN');
checkProductHelper(normalizeProductIsbnForType('', 'Stationery') === null, 'allows stationery without an ISBN');
checkProductHelper(normalizeProductIsbnForType('9780306406157', 'Book') === '9780306406157', 'allows a valid ISBN for a book');
expectProductHelperException(
    static function (): void { normalizeProductIsbn('9780306406158'); },
    'rejects an ISBN-13 with an invalid check digit'
);
expectProductHelperException(
    static function (): void { normalizeProductIsbn('12345'); },
    'rejects a malformed ISBN'
);
expectProductHelperException(
    static function (): void { normalizeProductIsbnForType('9780306406157', 'General'); },
    'rejects ISBN on general merchandise'
);
expectProductHelperException(
    static function (): void { normalizeProductIsbnForType('0306406152', 'Stationery'); },
    'rejects ISBN on stationery'
);
checkProductHelper(normalizeProductType('Book') === 'Book', 'accepts the Book product type');
checkProductHelper(normalizeProductType('Stationery') === 'Stationery', 'accepts the Stationery product type');
checkProductHelper(normalizeProductType('General') === 'General', 'accepts the General product type');
expectProductHelperException(
    static function (): void { normalizeProductType('Alcohol'); },
    'rejects a product type outside the retail catalogue'
);

checkProductHelper(normalizeProductSku('  BOOK-001  ') === 'BOOK-001', 'trims a manually entered SKU');
checkProductHelper(normalizeProductSku('') === null, 'allows automatic SKU generation when SKU is blank');
expectProductHelperException(
    static function (): void { normalizeProductSku(str_repeat('S', 81)); },
    'rejects an SKU longer than the database column'
);
checkProductHelper(normalizeProductBarcode('  0123456789  ') === '0123456789', 'trims a scanned barcode');
checkProductHelper(normalizeProductBarcode('') === null, 'allows products without a barcode');
expectProductHelperException(
    static function (): void { normalizeProductBarcode(str_repeat('B', 101)); },
    'rejects a barcode longer than the database column'
);


checkProductHelper(normalizeOptionalProductPrice('', 'bulk selling price') === null, 'allows an optional bulk price to be blank');
checkProductHelper(normalizeOptionalProductPrice('125.50', 'bulk selling price') === 125.5, 'accepts a valid optional bulk price');
checkProductHelper(normalizeOptionalProductPrice('0', 'bulk wholesale price') === 0.0, 'accepts zero as an explicit optional price');
expectProductHelperException(
    static function (): void { normalizeOptionalProductPrice('not-a-price', 'bulk selling price'); },
    'rejects non-numeric optional bulk prices instead of coercing them to zero'
);
expectProductHelperException(
    static function (): void { normalizeOptionalProductPrice('-1', 'bulk wholesale price'); },
    'rejects negative optional bulk prices'
);
expectProductHelperException(
    static function (): void { normalizeOptionalProductPrice('1e999', 'bulk selling price'); },
    'rejects non-finite optional bulk prices'
);

echo "\nProduct helper tests: {$passed} passed, {$failed} failed.\n";
exit($failed === 0 ? 0 : 1);
