<?php

require_once ROOT_PATH . '/models/Settings.php';

function motherboard_inventory_path(): string {
    return MODULES_PATH . '/inventory';
}

function motherboard_inventory_format_price($price): string {
    return number_format((float) $price, 2, '.', ',');
}

function motherboard_inventory_currency(?Settings $settings = null): string {
    // Every amount on a page asks for this, and Settings hits the database on each
    // read, so remember the symbol for the request once it has been looked up.
    static $cached = null;
    if ($settings !== null) {
        return trim((string) $settings->getSetting('currency', '$'));
    }
    if ($cached === null) {
        $cached = motherboard_inventory_currency(new Settings());
    }
    return $cached;
}

function motherboard_inventory_format_money($amount, ?Settings $settings = null): string {
    $currency = motherboard_inventory_currency($settings);
    if ($currency === '') {
        return motherboard_inventory_format_price($amount);
    }
    // Word-like currencies ("USD") need the space that symbols ("$", "€") do not.
    $separator = preg_match('/[\p{L}\p{N}]$/u', $currency) ? ' ' : '';
    // Discount lines are negative; show "-$5.00" rather than "$-5.00".
    $sign = round((float) $amount, 2) < 0 ? '-' : '';
    return $sign . $currency . $separator . motherboard_inventory_format_price(abs((float) $amount));
}

function motherboard_inventory_format_tax_rate($rate): string {
    $formatted = rtrim(rtrim(number_format((float) $rate, 4, '.', ''), '0'), '.');
    return $formatted === '' ? '0' : $formatted;
}

function motherboard_inventory_normalize_tax_rate($value): ?float {
    if ($value === null || $value === '') {
        return 0.0;
    }
    if (!is_numeric($value)) {
        return null;
    }
    $rate = (float) $value;
    if ($rate < 0 || $rate > 100) {
        return null;
    }
    return round($rate, 4);
}

function motherboard_inventory_tax_rate(?Settings $settings = null): float {
    $settings = $settings ?: new Settings();
    $normalized = motherboard_inventory_normalize_tax_rate($settings->getSetting('inventory_tax_rate', '0'));
    return $normalized ?? 0.0;
}

function motherboard_inventory_show_on_printout(?Settings $settings = null): bool {
    $settings = $settings ?: new Settings();
    return $settings->getSetting('inventory_show_on_printout', '1') !== '0';
}

function motherboard_inventory_hide_printout_heading(?Settings $settings = null): bool {
    $settings = $settings ?: new Settings();
    return $settings->getSetting('inventory_hide_printout_heading', '0') === '1';
}

function motherboard_inventory_hide_subtotals(?Settings $settings = null): bool {
    $settings = $settings ?: new Settings();
    return $settings->getSetting('inventory_hide_subtotals', '0') === '1';
}

function motherboard_inventory_work_order_totals(array $assigned, ?float $taxRate = null): array {
    $taxRate = $taxRate ?? motherboard_inventory_tax_rate();
    $taxableTotal = 0.0;
    $nontaxableTotal = 0.0;
    foreach ($assigned as $line) {
        if (!empty($line['taxable'])) {
            $taxableTotal += (float) $line['line_total'];
        } else {
            $nontaxableTotal += (float) $line['line_total'];
        }
    }
    $taxAmount = round($taxableTotal * ($taxRate / 100), 2);
    return [
        'taxable' => $taxableTotal,
        'nontaxable' => $nontaxableTotal,
        'tax_rate' => $taxRate,
        'tax' => $taxAmount,
        'grand_total' => $taxableTotal + $nontaxableTotal + $taxAmount,
    ];
}

function motherboard_inventory_format_stock($stock): string {
    if ((int) $stock === -1) {
        return t('inventory.unlimited');
    }
    return (string) (int) $stock;
}

function motherboard_inventory_category_path(array $names): string {
    return implode(' › ', $names);
}

const MOTHERBOARD_INVENTORY_TAXABLE_COOKIE = 'motherboard_inventory_taxable';

/**
 * Whether the Add Product form should start with Taxable checked: it follows the last
 * product added on this computer, so a run of similar products needs no re-checking.
 */
function motherboard_inventory_last_taxable(): bool {
    return ($_COOKIE[MOTHERBOARD_INVENTORY_TAXABLE_COOKIE] ?? '1') !== '0';
}

function motherboard_inventory_remember_taxable(bool $taxable): void {
    motherboard_inventory_set_cookie(MOTHERBOARD_INVENTORY_TAXABLE_COOKIE, $taxable ? '1' : '0');
}

const MOTHERBOARD_INVENTORY_SORT_COOKIE = 'motherboard_inventory_sort';
const MOTHERBOARD_INVENTORY_SORT_COLUMNS = ['item_number', 'name', 'category', 'price', 'stock', 'sold'];

/**
 * The column and direction the inventory list is sorted by, as [column, 'asc'|'desc'].
 * A column picked from the list headers is remembered on this computer; otherwise the
 * last one picked is used, starting from SKU A to Z.
 */
function motherboard_inventory_list_sort(?string $column, ?string $direction): array {
    if ($column !== null && in_array($column, MOTHERBOARD_INVENTORY_SORT_COLUMNS, true)) {
        $sort = [$column, $direction === 'desc' ? 'desc' : 'asc'];
        motherboard_inventory_set_cookie(MOTHERBOARD_INVENTORY_SORT_COOKIE, implode(':', $sort));
        return $sort;
    }
    [$saved, $savedDirection] = array_pad(explode(':', (string) ($_COOKIE[MOTHERBOARD_INVENTORY_SORT_COOKIE] ?? ''), 2), 2, '');
    if (in_array($saved, MOTHERBOARD_INVENTORY_SORT_COLUMNS, true)) {
        return [$saved, $savedDirection === 'desc' ? 'desc' : 'asc'];
    }
    return ['item_number', 'asc'];
}

function motherboard_inventory_set_cookie(string $name, string $value): void {
    $params = session_get_cookie_params();
    setcookie($name, $value, [
        'expires' => time() + 365 * 24 * 60 * 60,
        'path' => '/',
        'domain' => $params['domain'] ?? '',
        'secure' => (bool) ($params['secure'] ?? false),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

/**
 * Spreadsheet apps run cells that start with =, +, -, or @ as formulas, so text that
 * staff typed (names, descriptions) is prefixed with an apostrophe. Plain numbers such as
 * a -3 quantity change are left alone.
 */
function motherboard_inventory_csv_cell($value): string {
    $value = (string) $value;
    if ($value !== '' && !is_numeric($value) && preg_match('/^[=+\-@\t\r]/', $value)) {
        return "'" . $value;
    }
    return $value;
}

function motherboard_inventory_slugify_item_number(string $value): string {
    $value = strtoupper(trim($value));
    $value = preg_replace('/[\s_]+/', '-', $value) ?? '';
    $value = preg_replace('/[^A-Z0-9-]/', '', $value) ?? '';
    $value = preg_replace('/-+/', '-', $value) ?? '';
    return trim($value, '-');
}

function motherboard_inventory_custom_item_number(): string {
    return 'CUSTOM';
}

function motherboard_inventory_is_custom_item(?string $itemNumber): bool {
    return motherboard_inventory_slugify_item_number((string) $itemNumber) === motherboard_inventory_custom_item_number();
}

/**
 * Applies line edits and newly staged products that were posted with the work order
 * itself, so quantity, price, name, and new lines save together with the rest of the order.
 * Each line method commits on its own. A later line that fails leaves the earlier ones saved.
 */
function motherboard_inventory_apply_work_order_extras(int $workOrderId): void {
    motherboard_inventory_load_models();
    require_once ROOT_PATH . '/models/WorkOrder.php';

    $lines = new InventoryWorkOrderProduct();
    $products = new InventoryProduct();
    $workOrders = new WorkOrder();

    $quantities = is_array($_POST['line_quantity'] ?? null) ? $_POST['line_quantity'] : [];
    $prices = is_array($_POST['line_price'] ?? null) ? $_POST['line_price'] : [];
    $names = is_array($_POST['line_name'] ?? null) ? $_POST['line_name'] : [];
    $ids = array_unique(array_map('intval', array_merge(array_keys($quantities), array_keys($prices), array_keys($names))));

    foreach ($ids as $lineId) {
        if ($lineId <= 0) {
            continue;
        }
        $line = $lines->findLine($lineId);
        if (!$line || (int) $line['work_order_id'] !== $workOrderId) {
            throw new Exception(t('inventory.line_not_found'));
        }

        if (array_key_exists($lineId, $quantities) || array_key_exists((string) $lineId, $quantities)) {
            $quantity = (int) ($quantities[$lineId] ?? $quantities[(string) $lineId]);
            if ($quantity !== (int) $line['quantity']) {
                $lines->updateQuantity($lineId, $quantity, $products);
                $workOrders->logWorkOrderAction(
                    $workOrderId,
                    'inventory_quantity_updated',
                    t('inventory.log_qty', [
                        'name' => $line['product_name'],
                        'old' => (string) $line['quantity'],
                        'new' => (string) $quantity,
                    ])
                );
                $line['quantity'] = $quantity;
            }
        }

        if (array_key_exists($lineId, $prices) || array_key_exists((string) $lineId, $prices)) {
            $price = trim((string) ($prices[$lineId] ?? $prices[(string) $lineId]));
            if ($price !== '' && number_format((float) $price, 2, '.', '') !== number_format((float) $line['unit_price'], 2, '.', '')) {
                $lines->updatePrice($lineId, $price);
                $workOrders->logWorkOrderAction(
                    $workOrderId,
                    'inventory_price_updated',
                    t('inventory.log_price', [
                        'name' => $line['product_name'],
                        'old' => motherboard_inventory_format_money($line['unit_price']),
                        'new' => motherboard_inventory_format_money($price),
                    ])
                );
            }
        }

        if (array_key_exists($lineId, $names) || array_key_exists((string) $lineId, $names)) {
            $name = trim((string) ($names[$lineId] ?? $names[(string) $lineId]));
            if ($name !== '' && $name !== (string) $line['product_name']) {
                $lines->updateName($lineId, $name);
                $workOrders->logWorkOrderAction(
                    $workOrderId,
                    'inventory_name_updated',
                    t('inventory.log_name', ['old' => (string) $line['product_name'], 'new' => $name])
                );
                $line['product_name'] = $name;
            }
        }
    }

    $newIds = $_POST['new_line_product_id'] ?? [];
    if (!is_array($newIds) || !$newIds) {
        return;
    }
    if (count($newIds) > 30) {
        throw new Exception(t('inventory.wo_too_many'));
    }

    foreach ($newIds as $index => $productId) {
        $productId = trim((string) $productId);
        $quantity = (int) ($_POST['new_line_quantity'][$index] ?? 1);
        if ($productId === motherboard_inventory_custom_item_number()) {
            $name = trim((string) ($_POST['new_line_name'][$index] ?? ''));
            $lines->addCustomProduct($workOrderId, [
                'name' => $name,
                'description' => trim((string) ($_POST['new_line_description'][$index] ?? '')),
                'price' => trim((string) ($_POST['new_line_price'][$index] ?? '0')),
                'quantity' => $quantity,
                'taxable' => !empty($_POST['new_line_taxable'][$index]) ? 1 : 0,
            ], $products);
            $workOrders->logWorkOrderAction(
                $workOrderId,
                'inventory_product_added',
                t('inventory.log_added', ['name' => $name, 'qty' => (string) $quantity])
            );
            continue;
        }

        $catalogId = (int) $productId;
        if ($catalogId <= 0) {
            throw new Exception(t('inventory.select_product'));
        }
        $product = $products->findById($catalogId);
        if (!$product || $products->isCustomProduct($product)) {
            throw new Exception(t('inventory.product_not_found'));
        }
        $lineId = $lines->addProduct($workOrderId, $catalogId, $quantity, $products);
        $workOrders->logWorkOrderAction(
            $workOrderId,
            'inventory_product_added',
            t('inventory.log_added', ['name' => $product['name'], 'qty' => (string) $quantity])
        );

        $postedName = trim((string) ($_POST['new_line_name'][$index] ?? ''));
        if ($postedName !== '' && $postedName !== (string) $product['name']) {
            $lines->updateName($lineId, $postedName);
        }
        $postedPrice = trim((string) ($_POST['new_line_price'][$index] ?? ''));
        if ($postedPrice !== '' && number_format((float) $postedPrice, 2, '.', '') !== number_format((float) $product['price'], 2, '.', '')) {
            $lines->updatePrice($lineId, $postedPrice);
        }
    }
}

function motherboard_inventory_load_models(): void {
    require_once ROOT_PATH . '/core/Model.php';
    require_once motherboard_inventory_path() . '/models/InventoryCategory.php';
    require_once motherboard_inventory_path() . '/models/InventoryProduct.php';
    require_once motherboard_inventory_path() . '/models/InventoryWorkOrderProduct.php';
    require_once motherboard_inventory_path() . '/models/InventoryMovement.php';
}
