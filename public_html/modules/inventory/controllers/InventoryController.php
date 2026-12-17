<?php
require_once ROOT_PATH . '/core/Controller.php';
require_once ROOT_PATH . '/models/WorkOrder.php';
require_once dirname(__DIR__) . '/lib.php';
motherboard_inventory_load_models();

class InventoryController extends Controller {
    private InventoryCategory $categoryModel;
    private InventoryProduct $productModel;
    private InventoryWorkOrderProduct $lineModel;
    private WorkOrder $workOrderModel;

    public function __construct() {
        parent::__construct();
        $this->categoryModel = new InventoryCategory($this->db);
        $this->productModel = new InventoryProduct($this->db);
        $this->lineModel = new InventoryWorkOrderProduct($this->db);
        $this->workOrderModel = new WorkOrder($this->db);
    }

    public function index() {
        $this->requireTechnician();

        $search = $_GET['search'] ?? '';
        $uncategorized = ($_GET['category'] ?? '') === 'uncategorized';
        $categoryId = !$uncategorized && isset($_GET['category']) && $_GET['category'] !== '' ? (int) $_GET['category'] : null;
        $page = max(1, intval($_GET['page'] ?? 1));
        $limit = PAGINATION_LIMIT;

        // A category also shows the products filed in its subcategories.
        $categories = $this->categoryModel->getTree();
        $categoryIds = null;
        if ($uncategorized) {
            $categoryIds = [null];
        } elseif ($categoryId) {
            $categoryIds = [$categoryId];
            foreach ($categories as $category) {
                if ((int) $category['id'] === $categoryId) {
                    $categoryIds = $category['subtree_ids'];
                    break;
                }
            }
        }

        $totalCount = $this->productModel->getCount($search ?: null, $categoryIds);
        $totalPages = $totalCount > 0 ? (int) ceil($totalCount / $limit) : 1;
        if ($page > $totalPages && $totalCount > 0) {
            $this->redirect('/404');
        }
        $offset = ($page - 1) * $limit;

        $sort = motherboard_inventory_list_sort(
            isset($_GET['sort']) ? (string) $_GET['sort'] : null,
            isset($_GET['dir']) ? (string) $_GET['dir'] : null
        );
        // The category column only shows under All categories, so a saved category sort
        // falls back to SKU inside a single category.
        if (($categoryId || $uncategorized) && $sort[0] === 'category') {
            $sort = ['item_number', 'asc'];
        }
        $categoryPaths = $this->categoryModel->getPaths($categories);
        $categoryOrder = array_keys($categoryPaths);
        usort($categoryOrder, static fn($a, $b): int => strnatcasecmp($categoryPaths[$a], $categoryPaths[$b]));

        $this->viewPath(motherboard_inventory_path() . '/views/index.php', [
            'categories' => $categories,
            'categoryPaths' => $categoryPaths,
            'maxCategoryDepth' => InventoryCategory::MAX_DEPTH,
            'defaultTaxable' => motherboard_inventory_last_taxable(),
            'products' => $this->productModel->getAll($search ?: null, $categoryIds, $limit, $offset, $sort, $categoryOrder),
            'sort' => $sort,
            'search' => $search,
            'categoryId' => $categoryId,
            'uncategorized' => $uncategorized,
            'uncategorizedCount' => $this->productModel->getCount(null, [null]),
            'currentPage' => $page,
            'totalPages' => $totalPages,
            'totalCount' => $totalCount,
            'error' => '',
            'message' => '',
            'csrf_token' => $this->generateCSRF(),
            'productRestore' => $this->takeProductRestore(),
        ], 'inventory/index');
    }

    public function export() {
        $this->requireTechnician();

        $type = (string) ($_GET['type'] ?? '');
        $logDetail = $type;
        $categoryPaths = $this->categoryModel->getPaths();
        if ($type === 'current') {
            $filename = 'inventory-' . date('Y-m-d') . '.csv';
            $header = [
                t('inventory.item_number'),
                t('inventory.product_name'),
                t('inventory.category'),
                t('inventory.description'),
                t('inventory.price'),
                t('inventory.taxable'),
                t('inventory.stock'),
                t('inventory.sold'),
            ];
            $rows = array_map(static fn(array $product): array => [
                $product['item_number'],
                $product['name'],
                $categoryPaths[(int) $product['category_id']] ?? t('inventory.uncategorized'),
                $product['description'] ?? '',
                number_format((float) $product['price'], 2, '.', ''),
                !empty($product['taxable']) ? t('common.yes') : t('common.no'),
                motherboard_inventory_format_stock($product['stock']),
                (int) $product['sold_count'],
            ], $this->productModel->getAll());
        } elseif ($type === 'movement') {
            // Day ranges count today as their last day, so "last 30 days" starts 29 days ago.
            $ranges = [
                'month' => date('Y-m-01 00:00:00'),
                '30' => date('Y-m-d 00:00:00', strtotime('-29 days')),
                '90' => date('Y-m-d 00:00:00', strtotime('-89 days')),
                '365' => date('Y-m-d 00:00:00', strtotime('-364 days')),
                'all' => null,
            ];
            $range = (string) ($_GET['range'] ?? 'month');
            if (!array_key_exists($range, $ranges)) {
                $range = 'month';
            }
            $since = $ranges[$range];
            $logDetail .= ", {$range}";
            $filename = 'inventory-movement-' . date('Y-m-d') . '.csv';
            $header = [
                t('inventory.export_date'),
                t('inventory.item_number'),
                t('inventory.product_name'),
                t('inventory.category'),
                t('inventory.export_type'),
                t('inventory.export_quantity_change'),
                t('inventory.export_stock_before'),
                t('inventory.export_stock_after'),
                t('inventory.export_work_order'),
                t('inventory.export_user'),
            ];
            $movementModel = new InventoryMovement($this->db);
            $rows = array_map(static fn(array $movement): array => [
                $movement['created_at'],
                $movement['current_item_number'],
                $movement['current_name'],
                $categoryPaths[(int) $movement['category_id']] ?? '',
                t('inventory.movement_' . $movement['movement_type']),
                $movement['quantity'] === null ? '' : sprintf('%+d', (int) $movement['quantity']),
                $movement['stock_before'] === null ? '' : motherboard_inventory_format_stock($movement['stock_before']),
                $movement['stock_after'] === null ? '' : motherboard_inventory_format_stock($movement['stock_after']),
                $movement['work_order_id'] ? '#' . (int) $movement['work_order_id'] : '',
                $movement['user_name'] ?? '',
            ], $movementModel->getAllForExport($since));
        } else {
            $this->redirect('/404');
        }

        $this->logger->log('inventory_exported', "Exported inventory ({$logDetail})", $_SESSION['user_id']);

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: no-store');
        $out = fopen('php://output', 'w');
        // Byte order mark so Excel opens the file as UTF-8 rather than the system code page.
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, $header, ',', '"', '');
        foreach ($rows as $row) {
            fputcsv($out, array_map('motherboard_inventory_csv_cell', $row), ',', '"', '');
        }
        fclose($out);
        exit;
    }

    public function createCategory() {
        $this->requireTechnician();
        $this->requirePost();
        try {
            $this->validateCSRF();
            $name = $this->sanitizeInput($_POST['name'] ?? '');
            $this->categoryModel->createCategory($name, (int) ($_POST['parent_id'] ?? 0));
            $this->logger->log('inventory_category_created', "Category '{$name}' created", $_SESSION['user_id']);
            $this->redirectInventory('message', t('inventory.category_created'));
        } catch (Exception $e) {
            $this->redirectInventory('error', $e->getMessage());
        }
    }

    public function updateCategory($id) {
        $this->requireTechnician();
        $this->requirePost();
        try {
            $this->validateCSRF();
            $id = (int) $id;
            $category = $this->categoryModel->findById($id);
            if (!$category) {
                throw new Exception(t('inventory.category_not_found'));
            }
            $name = $this->sanitizeInput($_POST['name'] ?? '');
            $this->categoryModel->updateCategory($id, $name, (int) ($_POST['parent_id'] ?? 0));
            $this->logger->log('inventory_category_updated', "Category '{$name}' updated", $_SESSION['user_id']);
            $this->redirectInventory('message', t('inventory.category_updated'));
        } catch (Exception $e) {
            $this->redirectInventory('error', $e->getMessage());
        }
    }

    public function deleteCategory($id) {
        $this->requireTechnician();
        $this->requirePost();
        try {
            $this->validateCSRF();
            $id = (int) $id;
            $category = $this->categoryModel->findById($id);
            if (!$category) {
                throw new Exception(t('inventory.category_not_found'));
            }
            $this->categoryModel->deleteCategory($id);
            $this->logger->log('inventory_category_deleted', "Category '{$category['name']}' deleted", $_SESSION['user_id']);
            $this->redirectInventory('message', t('inventory.category_deleted'));
        } catch (Exception $e) {
            $this->redirectInventory('error', $e->getMessage());
        }
    }

    public function createProduct() {
        $this->requireTechnician();
        $this->requirePost();
        try {
            $this->validateCSRF();
            $data = $this->postedProduct();
            $this->productModel->createProduct($data);
            motherboard_inventory_remember_taxable(!empty($data['taxable']));
            $this->logger->log('inventory_product_created', "Product '{$data['name']}' created", $_SESSION['user_id']);
            $this->redirectInventory('message', t('inventory.product_created'));
        } catch (Exception $e) {
            $this->rememberProductForm($e);
            $this->redirectInventory('error', $e->getMessage());
        }
    }

    public function updateProduct($id) {
        $this->requireTechnician();
        $this->requirePost();
        try {
            $this->validateCSRF();
            $id = (int) $id;
            $product = $this->productModel->findById($id);
            if (!$product) {
                throw new Exception(t('inventory.product_not_found'));
            }
            $data = $this->postedProduct();
            $this->productModel->updateProduct($id, $data);
            $this->logger->log('inventory_product_updated', "Product '{$data['name']}' updated", $_SESSION['user_id']);
            $this->redirectInventory('message', t('inventory.product_updated'));
        } catch (Exception $e) {
            $this->rememberProductForm($e, (int) $id);
            $this->redirectInventory('error', $e->getMessage());
        }
    }

    public function deleteProduct($id) {
        $this->requireTechnician();
        $this->requirePost();
        try {
            $this->validateCSRF();
            $id = (int) $id;
            $product = $this->productModel->findById($id);
            if (!$product) {
                throw new Exception(t('inventory.product_not_found'));
            }
            $this->productModel->deleteProduct($id);
            $this->logger->log('inventory_product_deleted', "Product '{$product['name']}' deleted", $_SESSION['user_id']);
            $this->redirectInventory('message', t('inventory.product_deleted'));
        } catch (Exception $e) {
            $this->redirectInventory('error', $e->getMessage());
        }
    }

    /**
     * Typeahead backing the Add Product modal. Matches on product name and item
     * number only, and is limited to the same set the modal's select offers.
     */
    public function checkItemNumber() {
        $this->requireTechnician();
        $raw = (string) ($_GET['item_number'] ?? '');
        $slug = motherboard_inventory_slugify_item_number($raw);
        $ignoreId = (int) ($_GET['ignore_id'] ?? 0);
        $this->json([
            'item_number' => $slug,
            'taken' => $slug !== '' && $this->productModel->isItemNumberTaken($slug, $ignoreId > 0 ? $ignoreId : null),
        ]);
    }

    public function searchWorkOrderProducts($id) {
        header('Content-Type: application/json');
        $this->requireWorkOrderEditor();
        $workOrder = $this->requireWorkOrder($id);

        $query = trim((string) ($_GET['q'] ?? ''));
        if ($query === '') {
            echo json_encode([]);
            return;
        }

        $products = $this->productModel->getAvailableForWorkOrder((int) $workOrder['id'], $query, 20);
        echo json_encode(array_map(static fn(array $product): array => [
            'id' => (int) $product['id'],
            'name' => $product['name'],
            'item_number' => $product['item_number'],
            'price' => motherboard_inventory_format_money($product['price']),
            'stock' => motherboard_inventory_format_stock($product['stock']),
        ], $products));
    }

    public function addWorkOrderProduct($id) {
        $this->requireWorkOrderEditor();
        $this->requirePost();
        $workOrder = $this->requireWorkOrder($id);
        try {
            $this->validateCSRF();
            $productId = trim((string) ($_POST['product_id'] ?? ''));
            $quantity = (int) ($_POST['quantity'] ?? 1);
            if ($productId === motherboard_inventory_custom_item_number()) {
                $name = $this->sanitizeInput($_POST['name'] ?? '');
                $this->lineModel->addCustomProduct((int) $workOrder['id'], [
                    'name' => $name,
                    'description' => $this->sanitizeInput($_POST['description'] ?? ''),
                    'price' => trim((string) ($_POST['price'] ?? '0')),
                    'quantity' => $quantity,
                    'taxable' => isset($_POST['taxable']) ? 1 : 0,
                ], $this->productModel);
                $this->workOrderModel->logWorkOrderAction(
                    (int) $workOrder['id'],
                    'inventory_product_added',
                    t('inventory.log_added', ['name' => $name, 'qty' => (string) $quantity])
                );
                $this->logger->log('inventory_product_added', "Added {$quantity} x {$name} to work order #{$workOrder['id']}", $_SESSION['user_id']);
                $this->redirectWorkOrder($workOrder['id'], 'message', t('inventory.wo_added'));
            }

            $productId = (int) $productId;
            if ($productId <= 0) {
                throw new Exception(t('inventory.select_product'));
            }
            $product = $this->productModel->findById($productId);
            if (!$product) {
                throw new Exception(t('inventory.product_not_found'));
            }
            if ($this->productModel->isCustomProduct($product)) {
                throw new Exception(t('inventory.select_product'));
            }
            $this->lineModel->addProduct((int) $workOrder['id'], $productId, $quantity, $this->productModel);
            $this->workOrderModel->logWorkOrderAction(
                (int) $workOrder['id'],
                'inventory_product_added',
                t('inventory.log_added', ['name' => $product['name'], 'qty' => (string) $quantity])
            );
            $this->logger->log('inventory_product_added', "Added {$quantity} x {$product['name']} to work order #{$workOrder['id']}", $_SESSION['user_id']);
            $this->redirectWorkOrder($workOrder['id'], 'message', t('inventory.wo_added'));
        } catch (Exception $e) {
            $this->redirectWorkOrder($workOrder['id'], 'error', $e->getMessage());
        }
    }

    public function updateWorkOrderProduct($id, $lineId) {
        $this->requireWorkOrderEditor();
        $this->requirePost();
        $workOrder = $this->requireWorkOrder($id);
        try {
            $this->validateCSRF();
            $line = $this->requireLine((int) $lineId, (int) $workOrder['id']);
            $quantity = (int) ($_POST['quantity'] ?? 0);
            $this->lineModel->updateQuantity((int) $line['id'], $quantity, $this->productModel);
            $this->workOrderModel->logWorkOrderAction(
                (int) $workOrder['id'],
                'inventory_quantity_updated',
                t('inventory.log_qty', [
                    'name' => $line['product_name'],
                    'old' => (string) $line['quantity'],
                    'new' => (string) $quantity,
                ])
            );
            $this->logger->log('inventory_quantity_updated', "Updated quantity of {$line['product_name']} on work order #{$workOrder['id']}", $_SESSION['user_id']);
            $this->redirectWorkOrder($workOrder['id'], 'message', t('inventory.wo_quantity_updated'));
        } catch (Exception $e) {
            $this->redirectWorkOrder($workOrder['id'], 'error', $e->getMessage());
        }
    }

    public function updateWorkOrderProductPrice($id, $lineId) {
        $this->requireWorkOrderEditor();
        $this->requirePost();
        $workOrder = $this->requireWorkOrder($id);
        try {
            $this->validateCSRF();
            $line = $this->requireLine((int) $lineId, (int) $workOrder['id']);
            $price = trim((string) ($_POST['price'] ?? ''));
            $this->lineModel->updatePrice((int) $line['id'], $price);
            $this->workOrderModel->logWorkOrderAction(
                (int) $workOrder['id'],
                'inventory_price_updated',
                t('inventory.log_price', [
                    'name' => $line['product_name'],
                    'old' => motherboard_inventory_format_money($line['unit_price']),
                    'new' => motherboard_inventory_format_money($price),
                ])
            );
            $this->logger->log('inventory_price_updated', "Updated price of {$line['product_name']} on work order #{$workOrder['id']}", $_SESSION['user_id']);
            $this->redirectWorkOrder($workOrder['id'], 'message', t('inventory.wo_price_updated'));
        } catch (Exception $e) {
            $this->redirectWorkOrder($workOrder['id'], 'error', $e->getMessage());
        }
    }

    public function removeWorkOrderProduct($id, $lineId) {
        $this->requireWorkOrderEditor();
        $this->requirePost();
        $workOrder = $this->requireWorkOrder($id);
        try {
            $this->validateCSRF();
            $line = $this->requireLine((int) $lineId, (int) $workOrder['id']);
            $this->lineModel->removeProduct((int) $line['id'], $this->productModel);
            $this->workOrderModel->logWorkOrderAction(
                (int) $workOrder['id'],
                'inventory_product_removed',
                t('inventory.log_removed', ['name' => $line['product_name'], 'qty' => (string) $line['quantity']])
            );
            $this->logger->log('inventory_product_removed', "Removed {$line['product_name']} from work order #{$workOrder['id']}", $_SESSION['user_id']);
            $this->redirectWorkOrder($workOrder['id'], 'message', t('inventory.wo_removed'));
        } catch (Exception $e) {
            $this->redirectWorkOrder($workOrder['id'], 'error', $e->getMessage());
        }
    }

    private function postedProduct(): array {
        return [
            'name' => $this->sanitizeInput($_POST['name'] ?? ''),
            'item_number' => $this->sanitizeInput($_POST['item_number'] ?? ''),
            'description' => $this->sanitizeInput($_POST['description'] ?? ''),
            'category_id' => $_POST['category_id'] ?? null,
            'price' => trim((string) ($_POST['price'] ?? '0')),
            'stock' => trim((string) ($_POST['stock'] ?? '0')),
            'taxable' => isset($_POST['taxable']) ? 1 : 0,
            'generate_item_number' => ($_POST['generate_item_number'] ?? '') === '1' ? 1 : 0,
        ];
    }

    private function rememberProductForm(Exception $e, ?int $id = null): void {
        $_SESSION['inventory_product_restore'] = [
            'id' => $id,
            'name' => (string) ($_POST['name'] ?? ''),
            'item_number' => (string) ($_POST['item_number'] ?? ''),
            'description' => (string) ($_POST['description'] ?? ''),
            'category_id' => (string) ($_POST['category_id'] ?? ''),
            'price' => (string) ($_POST['price'] ?? ''),
            'stock' => (string) ($_POST['stock'] ?? ''),
            'taxable' => isset($_POST['taxable']),
            'error' => $e->getMessage(),
        ];
    }

    private function takeProductRestore(): ?array {
        $restore = $_SESSION['inventory_product_restore'] ?? null;
        unset($_SESSION['inventory_product_restore']);
        return is_array($restore) ? $restore : null;
    }

    private function requirePost(): void {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/404');
        }
    }

    private function requireWorkOrderEditor(): void {
        $this->requireAuth();
        if ($_SESSION['user_group'] === 'Limited') {
            $this->redirect('/403');
        }
    }

    private function requireWorkOrder($id): array {
        $workOrder = $this->workOrderModel->getWorkOrderById($id);
        if (!$workOrder) {
            $this->redirect('/404');
        }
        return $workOrder;
    }

    private function requireLine(int $lineId, int $workOrderId): array {
        $line = $this->lineModel->findLine($lineId);
        if (!$line || (int) $line['work_order_id'] !== $workOrderId) {
            throw new Exception(t('inventory.line_not_found'));
        }
        return $line;
    }

    private function redirectInventory(string $type, string $text): void {
        $this->setFlash($text, $type);
        $query = http_build_query(array_filter([
            'search' => $_GET['search'] ?? ($_POST['search'] ?? ''),
            'category' => $_GET['category'] ?? ($_POST['category'] ?? ''),
            'page' => $_GET['page'] ?? ($_POST['page'] ?? ''),
        ], fn($value) => $value !== '' && $value !== null));
        $this->redirect('/inventory' . ($query ? '?' . $query : ''));
    }

    private function redirectWorkOrder($id, string $type, string $text): void {
        $this->redirectWithFlash('/work-orders/view/' . (int) $id, $text, $type);
    }
}
