<?php
$title = t('inventory.title') . ' - ' . ($companyName ?? APP_NAME);
ob_start();
$categoryId = $categoryId ?? null;
$uncategorized = $uncategorized ?? false;
// The category query value: a category id, "uncategorized", or '' for all categories.
$categoryParam = $uncategorized ? 'uncategorized' : ($categoryId ? (string) (int) $categoryId : '');
$searchQuery = $search ?? '';
// Product edits and deletes return to the category and search the list was showing.
$returnFields = '';
if ($categoryParam !== '') {
    $returnFields .= '<input type="hidden" name="category" value="' . $categoryParam . '">';
}
if ($searchQuery !== '') {
    $returnFields .= '<input type="hidden" name="search" value="' . htmlspecialchars($searchQuery) . '">';
}
// Products in a single category do not need their category repeated on each row.
$showCategoryColumn = $categoryParam === '';
$listColumnCount = $showCategoryColumn ? 6 : 5;
[$sortColumn, $sortDirection] = $sort ?? ['item_number', 'asc'];
// Clicking a column header sorts by it A to Z, or flips the direction if it is already sorted by it.
$sortHeader = static function (string $column, string $label) use ($sortColumn, $sortDirection, $categoryParam, $searchQuery): string {
    $active = $sortColumn === $column;
    $query = http_build_query(array_filter([
        'category' => $categoryParam,
        'search' => $searchQuery,
        'sort' => $column,
        'dir' => $active && $sortDirection === 'asc' ? 'desc' : 'asc',
    ], fn($value) => $value !== ''));
    $arrow = $active ? ($sortDirection === 'asc' ? '&#x25B2;' : '&#x25BC;') : '';
    return '<th scope="col"' . ($active ? ' aria-sort="' . ($sortDirection === 'asc' ? 'ascending' : 'descending') . '"' : '')
        . ' class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider">'
        . '<a href="' . BASE_URL . '/inventory?' . htmlspecialchars($query) . '" class="inline-flex items-center gap-1 whitespace-nowrap ' . ($active ? 'text-gray-900' : 'text-gray-500 hover:text-gray-700') . '">'
        . htmlspecialchars($label)
        . '<span aria-hidden="true">' . $arrow . '</span>'
        . '</a></th>';
};
?>

<div class="py-8">
    <div class="sm:flex sm:items-center">
        <div class="sm:flex-auto">
            <h1 class="text-2xl font-bold text-gray-900"><?= t('inventory.title') ?></h1>
            <p class="mt-2 text-sm text-gray-700"><?= t('inventory.subtitle') ?></p>
        </div>
        <div class="mt-4 sm:mt-0 sm:ml-16 sm:flex-none">
            <div class="relative inline-flex rounded-md shadow-sm" data-split-menu>
                <button type="button" onclick="openProductModal(null, <?= $categoryId ? (int) $categoryId : 'null' ?>)" class="inline-flex items-center justify-center whitespace-nowrap rounded-l-md border border-transparent bg-primary-600 px-4 py-2 text-sm font-medium text-white hover:bg-primary-700 focus:z-10 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2">
                    <?= t('inventory.add_product') ?>
                </button>
                <button type="button" onclick="toggleSplitMenu(event, this)" class="inline-flex items-center rounded-r-md border border-transparent border-l-primary-700 bg-primary-600 px-2 py-2 text-white hover:bg-primary-700 focus:z-10 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2" aria-haspopup="true" aria-expanded="false" aria-label="<?= htmlspecialchars(t('common.actions')) ?>" title="<?= htmlspecialchars(t('common.actions')) ?>">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                    </svg>
                </button>
                <div class="hidden origin-top-right absolute right-0 top-full mt-1 rounded-md shadow-lg bg-white ring-1 ring-black ring-opacity-5 z-20" onclick="event.stopPropagation()">
                    <div class="py-1">
                        <a href="<?= BASE_URL ?>/inventory/export?type=current" onclick="closeSplitMenus()" title="<?= htmlspecialchars(t('inventory.export_current_help')) ?>" class="block whitespace-nowrap px-4 py-2 text-sm text-gray-700 hover:bg-gray-100"><?= t('inventory.export_current') ?></a>
                        <button type="button" onclick="closeSplitMenus(); openMovementExportModal()" title="<?= htmlspecialchars(t('inventory.export_movement_help')) ?>" class="block w-full whitespace-nowrap text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-100"><?= t('inventory.export_movement') ?></button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="mt-8 grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div class="lg:col-span-1">
            <div class="bg-white shadow rounded-lg">
                <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between">
                    <h2 class="text-lg font-medium text-gray-900"><?= t('inventory.categories') ?></h2>
                    <button type="button" onclick="openCategoryModal()" class="text-sm font-medium text-primary-600 hover:text-primary-500">
                        <?= t('inventory.add_category') ?>
                    </button>
                </div>
                <div class="divide-y divide-gray-200">
                    <a href="<?= BASE_URL ?>/inventory<?= $searchQuery ? '?search=' . urlencode($searchQuery) : '' ?>" class="block px-6 py-3 text-sm <?= $categoryParam === '' ? 'bg-primary-50 text-primary-700 font-medium' : 'text-gray-700 hover:bg-gray-50' ?>">
                        <?= t('inventory.all_categories') ?>
                    </a>
                    <?php if (($uncategorizedCount ?? 0) > 0 || $uncategorized): ?>
                        <a href="<?= BASE_URL ?>/inventory?category=uncategorized<?= $searchQuery ? '&search=' . urlencode($searchQuery) : '' ?>" class="block px-6 py-3 text-sm <?= $uncategorized ? 'bg-primary-50 text-primary-700 font-medium' : 'text-gray-700 hover:bg-gray-50' ?>">
                            <?= t('inventory.uncategorized') ?>
                            <span class="text-gray-400">(<?= (int) ($uncategorizedCount ?? 0) ?>)</span>
                        </a>
                    <?php endif; ?>
                    <?php if (empty($categories)): ?>
                        <p class="px-6 py-4 text-sm text-gray-500"><?= t('inventory.no_categories') ?></p>
                    <?php else: ?>
                        <?php foreach ($categories as $category): ?>
                            <div class="flex items-center <?= (int) $categoryId === (int) $category['id'] ? 'bg-primary-50' : 'hover:bg-gray-50' ?>">
                                <a href="<?= BASE_URL ?>/inventory?category=<?= (int) $category['id'] ?><?= $searchQuery ? '&search=' . urlencode($searchQuery) : '' ?>" class="block flex-1 min-w-0 self-stretch py-3 pr-3 break-words text-sm <?= (int) $categoryId === (int) $category['id'] ? 'text-primary-700 font-medium' : 'text-gray-700 hover:text-gray-900' ?>" style="padding-left: <?= 1.5 + ((int) $category['depth'] - 1) * 1.25 ?>rem;">
                                    <?php if ((int) $category['depth'] > 1): ?><span class="mr-1 text-gray-300" aria-hidden="true">&#x2514;</span><?php endif; ?>
                                    <?= htmlspecialchars($category['name']) ?>
                                    <span class="text-gray-400">(<?= (int) $category['total_count'] ?>)</span>
                                </a>
                                <div class="relative shrink-0 mr-6 inline-flex rounded-md shadow-sm" data-split-menu>
                                    <button type="button" onclick="openProductModal(null, <?= (int) $category['id'] ?>)" class="inline-flex items-center whitespace-nowrap rounded-l-md border border-gray-300 bg-white px-2.5 py-1 text-xs font-medium text-gray-700 hover:bg-gray-50 focus:z-10 focus:outline-none focus:ring-2 focus:ring-primary-500">
                                        <?= t('inventory.add_product') ?>
                                    </button>
                                    <button type="button" onclick="toggleSplitMenu(event, this)" class="-ml-px inline-flex items-center rounded-r-md border border-gray-300 bg-white px-1.5 py-1 text-gray-400 hover:bg-gray-50 focus:z-10 focus:outline-none focus:ring-2 focus:ring-primary-500" aria-haspopup="true" aria-expanded="false" aria-label="<?= htmlspecialchars(t('common.actions')) ?>" title="<?= htmlspecialchars(t('common.actions')) ?>">
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                        </svg>
                                    </button>
                                    <div class="hidden origin-top-right absolute right-0 top-full mt-1 w-52 rounded-md shadow-lg bg-white ring-1 ring-black ring-opacity-5 z-20" onclick="event.stopPropagation()">
                                        <div class="py-1">
                                            <?php if ((int) $category['depth'] < $maxCategoryDepth): ?>
                                                <button type="button" onclick="closeSplitMenus(); openCategoryModal(null, '', <?= (int) $category['id'] ?>)" class="block w-full whitespace-nowrap text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-100"><?= t('inventory.add_subcategory') ?></button>
                                            <?php endif; ?>
                                            <button type="button" onclick="closeSplitMenus(); openCategoryModal(<?= (int) $category['id'] ?>, <?= htmlspecialchars(json_encode($category['name']), ENT_QUOTES) ?>, <?= $category['parent_id'] !== null ? (int) $category['parent_id'] : 'null' ?>)" class="block w-full whitespace-nowrap text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-100"><?= t('common.edit') ?></button>
                                            <button type="button" onclick="closeSplitMenus(); openDeleteCategoryModal(<?= (int) $category['id'] ?>, <?= htmlspecialchars(json_encode($category['name']), ENT_QUOTES) ?>)" class="block w-full whitespace-nowrap text-left px-4 py-2 text-sm text-red-600 hover:bg-gray-100"><?= t('common.delete') ?></button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="lg:col-span-2">
            <form method="GET" action="<?= BASE_URL ?>/inventory" class="flex space-x-4">
                <?php if ($categoryParam !== ''): ?>
                    <input type="hidden" name="category" value="<?= $categoryParam ?>">
                <?php endif; ?>
                <div class="flex-1">
                    <label for="search" class="sr-only"><?= t('common.search') ?></label>
                    <input type="text" name="search" id="search" value="<?= htmlspecialchars($searchQuery) ?>" placeholder="<?= htmlspecialchars(t('inventory.search')) ?>" class="block w-full px-4 py-3 border-2 border-gray-300 rounded-md shadow-sm focus:ring-primary-500 focus:border-primary-500 sm:text-sm bg-white">
                </div>
                <button type="submit" class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-primary-600 hover:bg-primary-700">
                    <?= t('common.search') ?>
                </button>
                <?php if ($searchQuery): ?>
                    <a href="<?= BASE_URL ?>/inventory<?= $categoryParam !== '' ? '?category=' . $categoryParam : '' ?>" class="inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50">
                        <?= t('common.clear') ?>
                    </a>
                <?php endif; ?>
            </form>

            <div class="mt-4 shadow ring-1 ring-black ring-opacity-5 md:rounded-lg">
                <table class="min-w-full divide-y divide-gray-300">
                    <thead class="bg-gray-50">
                        <tr>
                            <?= $sortHeader('item_number', t('inventory.item_number')) ?>
                            <?= $sortHeader('name', t('inventory.product_name')) ?>
                            <?php if ($showCategoryColumn): ?>
                                <?= $sortHeader('category', t('inventory.category')) ?>
                            <?php endif; ?>
                            <?= $sortHeader('price', t('inventory.price')) ?>
                            <?= $sortHeader('stock', t('inventory.stock')) ?>
                            <?= $sortHeader('sold', t('inventory.sold')) ?>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php if (empty($products)): ?>
                            <tr>
                                <td colspan="<?= $listColumnCount ?>" class="px-4 py-4 text-center text-sm text-gray-500">
                                    <?= $searchQuery ? t('inventory.none_search') : t('inventory.none_yet') ?>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($products as $product): ?>
                                <?php // Clicking anywhere on a product row opens it for editing. ?>
                                <tr class="hover:bg-gray-50 cursor-pointer focus:outline-none focus:bg-gray-50" tabindex="0" role="button" aria-label="<?= htmlspecialchars(t('inventory.edit_product') . ': ' . $product['name']) ?>" data-product='<?= json_encode([
                                    'id' => (int) $product['id'],
                                    'name' => $product['name'],
                                    'item_number' => $product['item_number'] ?? '',
                                    'description' => $product['description'] ?? '',
                                    'category_id' => $product['category_id'] !== null ? (int) $product['category_id'] : '',
                                    'price' => $product['price'],
                                    'stock' => (int) $product['stock'],
                                    'taxable' => !empty($product['taxable']),
                                ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>'>
                                    <td class="px-4 py-4 text-sm text-gray-500 break-words"><?= htmlspecialchars($product['item_number'] ?? '') ?></td>
                                    <td class="px-4 py-4 relative group text-sm font-medium text-gray-900 <?= !empty($product['description']) ? 'cursor-help' : '' ?>">
                                        <?= htmlspecialchars($product['name']) ?>
                                        <?php if (!empty($product['description'])): ?>
                                            <div role="tooltip" class="invisible opacity-0 group-hover:visible group-hover:opacity-100 transition-opacity absolute z-30 left-4 top-full mt-1 w-max max-w-xs rounded-md bg-gray-900 px-3 py-2 text-left text-xs font-normal text-white shadow-lg pointer-events-none"><?= nl2br(htmlspecialchars($product['description'])) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <?php if ($showCategoryColumn): ?>
                                        <td class="px-4 py-4 text-sm text-gray-500"><?= htmlspecialchars($categoryPaths[(int) $product['category_id']] ?? t('inventory.uncategorized')) ?></td>
                                    <?php endif; ?>
                                    <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-900">
                                        <?= htmlspecialchars(motherboard_inventory_format_price($product['price'])) ?>
                                        <?php if (!empty($product['taxable'])): ?>
                                            <span class="ml-1 text-xs font-medium text-gray-500" title="<?= htmlspecialchars(t('inventory.taxable')) ?>"><?= t('inventory.taxable_mark') ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-900"><?= htmlspecialchars(motherboard_inventory_format_stock($product['stock'])) ?></td>
                                    <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-900"><?= (int) $product['sold_count'] ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($totalPages > 1): ?>
                <div class="bg-white px-4 py-3 flex items-center justify-between border-t border-gray-200 sm:px-6 mt-4">
                    <p class="text-sm text-gray-700">
                        <?= t('wo.showing_page', ['current' => $currentPage, 'total' => $totalPages]) ?>
                    </p>
                    <nav class="relative z-0 inline-flex rounded-md shadow-sm -space-x-px">
                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <a href="?page=<?= $i ?><?= $searchQuery ? '&search=' . urlencode($searchQuery) : '' ?><?= $categoryParam !== '' ? '&category=' . $categoryParam : '' ?>" class="<?= $i === $currentPage ? 'bg-primary-50 border-primary-500 text-primary-600' : 'bg-white border-gray-300 text-gray-500 hover:bg-gray-50' ?> relative inline-flex items-center px-4 py-2 border text-sm font-medium">
                                <?= $i ?>
                            </a>
                        <?php endfor; ?>
                    </nav>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<div id="movementExportModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden" style="z-index: 1000;">
    <div class="relative top-20 mx-auto p-5 border w-full max-w-md shadow-lg rounded-md bg-white">
        <h3 class="text-lg font-medium text-gray-900"><?= t('inventory.export_movement') ?></h3>
        <p class="mt-1 mb-4 text-sm text-gray-500"><?= t('inventory.export_movement_help') ?></p>
        <form id="movementExportForm" method="GET" action="<?= BASE_URL ?>/inventory/export">
            <input type="hidden" name="type" value="movement">
            <h4 class="text-sm font-semibold text-gray-900 mb-2"><?= t('inventory.export_range') ?></h4>
            <div class="space-y-2">
                <?php foreach (['month', '30', '90', '365', 'all'] as $exportRange): ?>
                    <div class="flex items-start">
                        <input id="export_range_<?= $exportRange ?>" name="range" type="radio" value="<?= $exportRange ?>" <?= $exportRange === 'month' ? 'checked' : '' ?> class="h-4 w-4 mt-0.5 text-primary-600 focus:ring-primary-500 border-gray-300">
                        <label for="export_range_<?= $exportRange ?>" class="ml-2 block text-sm text-gray-700"><?= t('inventory.export_range_' . $exportRange) ?></label>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="mt-5 flex justify-end space-x-3">
                <button type="button" onclick="closeMovementExportModal()" class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-md hover:bg-gray-50"><?= t('common.cancel') ?></button>
                <button type="submit" class="px-4 py-2 text-sm font-medium text-white bg-primary-600 border border-transparent rounded-md hover:bg-primary-700"><?= t('inventory.export_download') ?></button>
            </div>
        </form>
    </div>
</div>

<div id="categoryModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden" style="z-index: 1000;">
    <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
        <h3 id="categoryModalTitle" class="text-lg font-medium text-gray-900 mb-4"><?= t('inventory.add_category') ?></h3>
        <form id="categoryForm" method="POST" action="<?= BASE_URL ?>/inventory/categories">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
            <div class="mb-4">
                <label for="category_name" class="block text-sm font-medium text-gray-700"><?= t('inventory.category_name') ?> *</label>
                <input type="text" id="category_name" name="name" required class="mt-1 block w-full px-4 py-3 border-2 border-gray-300 rounded-md shadow-sm focus:ring-primary-500 focus:border-primary-500 sm:text-sm bg-white">
            </div>
            <div class="mb-4">
                <label for="category_parent_id" class="block text-sm font-medium text-gray-700"><?= t('inventory.category_parent') ?></label>
                <select id="category_parent_id" name="parent_id" class="mt-1 block w-full px-4 py-3 border-2 border-gray-300 rounded-md shadow-sm focus:ring-primary-500 focus:border-primary-500 sm:text-sm bg-white">
                    <option value=""><?= t('inventory.category_parent_none') ?></option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?= (int) $category['id'] ?>"><?= str_repeat('&nbsp;&nbsp;&nbsp;', (int) $category['depth'] - 1) . htmlspecialchars($category['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <p class="mt-1 text-xs text-gray-500"><?= t('inventory.category_parent_help', ['max' => (string) $maxCategoryDepth]) ?></p>
            </div>
            <div class="flex justify-end space-x-3">
                <button type="button" onclick="closeCategoryModal()" class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-md hover:bg-gray-50"><?= t('common.cancel') ?></button>
                <button type="submit" class="px-4 py-2 text-sm font-medium text-white bg-primary-600 border border-transparent rounded-md hover:bg-primary-700"><?= t('common.save') ?></button>
            </div>
        </form>
    </div>
</div>

<div id="deleteCategoryModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden" style="z-index: 1000;">
    <div class="relative top-20 mx-auto p-5 border w-full max-w-md shadow-lg rounded-md bg-white">
        <div class="sm:flex sm:items-start">
            <div class="mx-auto flex-shrink-0 flex items-center justify-center h-12 w-12 rounded-full bg-red-100 sm:mx-0 sm:h-10 sm:w-10">
                <svg class="h-6 w-6 text-red-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L3.732 16.5c-.77.833.192 2.5 1.732 2.5z" />
                </svg>
            </div>
            <div class="mt-3 text-center sm:mt-0 sm:ml-4 sm:text-left min-w-0">
                <h3 class="text-lg leading-6 font-medium text-gray-900"><?= t('inventory.delete_category') ?></h3>
                <p id="deleteCategoryName" class="mt-2 text-sm font-medium text-gray-900 break-words"></p>
                <p class="mt-1 text-sm text-gray-500"><?= t('inventory.confirm_delete_category') ?></p>
            </div>
        </div>
        <form id="deleteCategoryForm" method="POST" action="" class="mt-5 flex justify-end space-x-3">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
            <button type="button" onclick="closeDeleteCategoryModal()" class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-md hover:bg-gray-50"><?= t('common.cancel') ?></button>
            <button type="submit" class="px-4 py-2 text-sm font-medium text-white bg-red-600 border border-transparent rounded-md hover:bg-red-700"><?= t('inventory.delete_category') ?></button>
        </form>
    </div>
</div>

<div id="productModal"class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden" style="z-index: 1000;">
    <div class="relative top-10 mx-auto p-5 border w-full max-w-lg shadow-lg rounded-md bg-white">
        <h3 id="productModalTitle" class="text-lg font-medium text-gray-900 mb-4"><?= t('inventory.add_product') ?></h3>
        <form id="productForm" method="POST" action="<?= BASE_URL ?>/inventory/products">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
            <input type="hidden" name="generate_item_number" id="product_generate_item_number" value="">
            <?= $returnFields ?>
            <div id="productFormError" class="hidden mb-4 rounded-md border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700"></div>
            <div id="productSkuPrompt" class="hidden mb-4 rounded-md border border-amber-200 bg-amber-50 px-3 py-3 text-sm text-amber-900">
                <p><?= t('inventory.item_number_generate_ask') ?></p>
                <div class="mt-3 flex justify-end gap-2">
                    <button type="button" id="productSkuPromptCancel" class="px-3 py-1.5 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-md hover:bg-gray-50"><?= t('common.cancel') ?></button>
                    <button type="button" id="productSkuPromptConfirm" class="px-3 py-1.5 text-sm font-medium text-white bg-primary-600 border border-transparent rounded-md hover:bg-primary-700"><?= t('inventory.item_number_generate_confirm') ?></button>
                </div>
            </div>
            <div class="mb-4">
                <label for="product_category_id" class="block text-sm font-medium text-gray-700"><?= t('inventory.category') ?></label>
                <select id="product_category_id" name="category_id" class="mt-1 block w-full px-4 py-3 border-2 border-gray-300 rounded-md shadow-sm focus:ring-primary-500 focus:border-primary-500 sm:text-sm bg-white">
                    <option value=""><?= t('inventory.uncategorized') ?></option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?= (int) $category['id'] ?>"><?= str_repeat('&nbsp;&nbsp;&nbsp;', (int) $category['depth'] - 1) . htmlspecialchars($category['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="mb-4">
                <label for="product_name" class="block text-sm font-medium text-gray-700"><?= t('inventory.product_name') ?> *</label>
                <input type="text" id="product_name" name="name" required class="mt-1 block w-full px-4 py-3 border-2 border-gray-300 rounded-md shadow-sm focus:ring-primary-500 focus:border-primary-500 sm:text-sm bg-white">
            </div>
            <div class="mb-4">
                <label for="product_item_number" class="block text-sm font-medium text-gray-700"><?= t('inventory.item_number') ?></label>
                <input type="text" id="product_item_number" name="item_number" maxlength="100" pattern="[A-Z0-9]+(-[A-Z0-9]+)*" class="mt-1 block w-full px-4 py-3 border-2 border-gray-300 rounded-md shadow-sm focus:ring-primary-500 focus:border-primary-500 sm:text-sm bg-white">
                <p class="mt-1 text-xs text-gray-500">
                    <?= t('inventory.item_number_help') ?>
                    <button type="button" id="product_item_number_generate" class="font-medium text-primary-600 hover:text-primary-500"><?= t('inventory.item_number_generate') ?></button>
                </p>
            </div>
            <div class="mb-4">
                <label for="product_description" class="block text-sm font-medium text-gray-700"><?= t('inventory.description') ?></label>
                <textarea id="product_description" name="description" rows="3" class="mt-1 block w-full px-4 py-3 border-2 border-gray-300 rounded-md shadow-sm focus:ring-primary-500 focus:border-primary-500 sm:text-sm bg-white"></textarea>
            </div>
            <div class="grid grid-cols-2 gap-4 mb-4">
                <div>
                    <label for="product_price" class="block text-sm font-medium text-gray-700"><?= t('inventory.price') ?> *</label>
                    <input type="number" step="0.01" min="0" id="product_price" name="price" required value="0.00" class="mt-1 block w-full px-4 py-3 border-2 border-gray-300 rounded-md shadow-sm focus:ring-primary-500 focus:border-primary-500 sm:text-sm bg-white">
                </div>
                <div>
                    <label for="product_stock" class="block text-sm font-medium text-gray-700"><?= t('inventory.stock') ?> *</label>
                    <input type="number" step="1" id="product_stock" name="stock" required value="0" class="mt-1 block w-full px-4 py-3 border-2 border-gray-300 rounded-md shadow-sm focus:ring-primary-500 focus:border-primary-500 sm:text-sm bg-white">
                    <p class="mt-1 text-xs text-gray-500"><?= t('inventory.stock_help') ?></p>
                </div>
            </div>
            <div class="mb-4">
                <label class="inline-flex items-center">
                    <input type="checkbox" id="product_taxable" name="taxable" value="1" checked class="rounded border-gray-300 text-primary-600 focus:ring-primary-500">
                    <span class="ml-2 text-sm text-gray-700"><?= t('inventory.taxable') ?></span>
                </label>
            </div>
            <div class="flex items-center justify-between gap-3">
                <div>
                    <button type="button" id="productDeleteButton" onclick="openDeleteProductModal()" class="hidden px-4 py-2 text-sm font-medium text-red-700 bg-white border border-red-300 rounded-md hover:bg-red-50"><?= t('common.delete') ?></button>
                </div>
                <div class="flex space-x-3">
                    <button type="button" onclick="closeProductModal()" class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-md hover:bg-gray-50"><?= t('common.cancel') ?></button>
                    <button type="submit" class="px-4 py-2 text-sm font-medium text-white bg-primary-600 border border-transparent rounded-md hover:bg-primary-700"><?= t('common.save') ?></button>
                </div>
            </div>
        </form>
    </div>
</div>

<div id="deleteProductModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden" style="z-index: 1010;">
    <div class="relative top-20 mx-auto p-5 border w-full max-w-md shadow-lg rounded-md bg-white">
        <div class="sm:flex sm:items-start">
            <div class="mx-auto flex-shrink-0 flex items-center justify-center h-12 w-12 rounded-full bg-red-100 sm:mx-0 sm:h-10 sm:w-10">
                <svg class="h-6 w-6 text-red-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L3.732 16.5c-.77.833.192 2.5 1.732 2.5z" />
                </svg>
            </div>
            <div class="mt-3 text-center sm:mt-0 sm:ml-4 sm:text-left min-w-0">
                <h3 class="text-lg leading-6 font-medium text-gray-900"><?= t('inventory.delete_product') ?></h3>
                <p class="mt-2 text-sm text-gray-500"><?= t('inventory.confirm_delete_product') ?></p>
                <p id="deleteProductName" class="mt-1 text-sm font-medium text-gray-900 break-words"></p>
            </div>
        </div>
        <form id="deleteProductForm" method="POST" action="" class="mt-5 flex justify-end space-x-3">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
            <?= $returnFields ?>
            <button type="button" onclick="closeDeleteProductModal()" class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-md hover:bg-gray-50"><?= t('common.cancel') ?></button>
            <button type="submit" class="px-4 py-2 text-sm font-medium text-white bg-red-600 border border-transparent rounded-md hover:bg-red-700"><?= t('inventory.delete_product') ?></button>
        </form>
    </div>
</div>

<script>
function openMovementExportModal() {
    document.getElementById('movementExportForm').reset();
    document.getElementById('movementExportModal').classList.remove('hidden');
}
function closeMovementExportModal() {
    document.getElementById('movementExportModal').classList.add('hidden');
}
// The form downloads a file rather than leaving the page, so close the modal once it is sent.
document.getElementById('movementExportForm').addEventListener('submit', closeMovementExportModal);
const inventoryCategoryTree = <?= json_encode((object) array_combine(
    array_map(static fn(array $category): int => (int) $category['id'], $categories),
    array_map(static fn(array $category): array => [
        'depth' => (int) $category['depth'],
        'height' => (int) $category['height'],
        'subtree' => array_map('intval', $category['subtree_ids']),
    ], $categories)
)) ?>;
function openCategoryModal(id, name, parentId) {
    const form = document.getElementById('categoryForm');
    const title = document.getElementById('categoryModalTitle');
    const parentSelect = document.getElementById('category_parent_id');
    document.getElementById('category_name').value = name || '';
    // A category cannot move under itself or its own subcategories, or push its branch
    // past the maximum depth.
    const self = id ? inventoryCategoryTree[id] : null;
    Array.from(parentSelect.options).forEach(function (option) {
        const parent = inventoryCategoryTree[option.value];
        if (!parent) {
            option.disabled = false;
            return;
        }
        const ownBranch = self && self.subtree.indexOf(Number(option.value)) !== -1;
        option.disabled = ownBranch || parent.depth + 1 + (self ? self.height : 0) > <?= (int) $maxCategoryDepth ?>;
    });
    parentSelect.value = parentId ? String(parentId) : '';
    form.action = id ? <?= json_encode(BASE_URL . '/inventory/categories/') ?> + id : <?= json_encode(BASE_URL . '/inventory/categories') ?>;
    title.textContent = id
        ? <?= json_encode(t('inventory.edit_category')) ?>
        : (parentId ? <?= json_encode(t('inventory.add_subcategory')) ?> : <?= json_encode(t('inventory.add_category')) ?>);
    document.getElementById('categoryModal').classList.remove('hidden');
}
function closeCategoryModal() {
    document.getElementById('categoryModal').classList.add('hidden');
    document.getElementById('categoryForm').reset();
}
function openDeleteCategoryModal(id, name) {
    document.getElementById('deleteCategoryForm').action = <?= json_encode(BASE_URL . '/inventory/categories/') ?> + id + '/delete';
    document.getElementById('deleteCategoryName').textContent = name;
    document.getElementById('deleteCategoryModal').classList.remove('hidden');
}
function closeDeleteCategoryModal() {
    document.getElementById('deleteCategoryModal').classList.add('hidden');
}
function closeSplitMenus() {
    document.querySelectorAll('[data-split-menu] > div:last-child').forEach(function (menu) {
        menu.classList.add('hidden');
    });
    document.querySelectorAll('[data-split-menu] > button[aria-haspopup]').forEach(function (button) {
        button.setAttribute('aria-expanded', 'false');
    });
}
function toggleSplitMenu(event, button) {
    event.stopPropagation();
    const menu = button.nextElementSibling;
    const wasHidden = menu.classList.contains('hidden');
    closeSplitMenus();
    if (wasHidden) {
        menu.classList.remove('hidden');
        button.setAttribute('aria-expanded', 'true');
    }
}
document.addEventListener('click', closeSplitMenus);
document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape') {
        closeSplitMenus();
    }
});
let editingProduct = null;
document.querySelectorAll('tr[data-product]').forEach(function (row) {
    const product = JSON.parse(row.dataset.product);
    row.addEventListener('click', function () {
        openProductModal(product);
    });
    row.addEventListener('keydown', function (event) {
        if (event.key === 'Enter' || event.key === ' ') {
            event.preventDefault();
            openProductModal(product);
        }
    });
});
function hideProductFormNotices() {
    document.getElementById('productFormError')?.classList.add('hidden');
    document.getElementById('productSkuPrompt')?.classList.add('hidden');
    const generate = document.getElementById('product_generate_item_number');
    if (generate) {
        generate.value = '';
    }
}
function showProductFormError(message) {
    const errorEl = document.getElementById('productFormError');
    if (!errorEl) {
        return;
    }
    errorEl.textContent = message;
    errorEl.classList.remove('hidden');
}
function openProductModal(product, categoryId) {
    const form = document.getElementById('productForm');
    const title = document.getElementById('productModalTitle');
    form.reset();
    hideProductFormNotices();
    editingProduct = product || null;
    // Only an existing product can be deleted.
    document.getElementById('productDeleteButton').classList.toggle('hidden', !editingProduct);
    document.getElementById('product_taxable').checked = <?= json_encode(!empty($defaultTaxable)) ?>;
    if (product) {
        form.action = <?= json_encode(BASE_URL . '/inventory/products/') ?> + product.id;
        title.textContent = <?= json_encode(t('inventory.edit_product')) ?>;
        document.getElementById('product_name').value = product.name || '';
        document.getElementById('product_item_number').value = product.item_number || '';
        document.getElementById('product_description').value = product.description || '';
        document.getElementById('product_category_id').value = product.category_id || '';
        document.getElementById('product_price').value = product.price;
        document.getElementById('product_stock').value = product.stock;
        document.getElementById('product_taxable').checked = !!product.taxable;
    } else {
        form.action = <?= json_encode(BASE_URL . '/inventory/products') ?>;
        title.textContent = <?= json_encode(t('inventory.add_product')) ?>;
        document.getElementById('product_price').value = '0.00';
        document.getElementById('product_stock').value = '0';
        document.getElementById('product_category_id').value = categoryId ? String(categoryId) : '';
    }
    document.getElementById('productModal').classList.remove('hidden');
}
function closeProductModal() {
    document.getElementById('productModal').classList.add('hidden');
    document.getElementById('productForm').reset();
    hideProductFormNotices();
}
function openDeleteProductModal() {
    if (!editingProduct) {
        return;
    }
    document.getElementById('deleteProductForm').action = <?= json_encode(BASE_URL . '/inventory/products/') ?> + editingProduct.id + '/delete';
    document.getElementById('deleteProductName').textContent = editingProduct.name;
    document.getElementById('deleteProductModal').classList.remove('hidden');
}
function closeDeleteProductModal() {
    document.getElementById('deleteProductModal').classList.add('hidden');
}
(function () {
    const field = document.getElementById('product_item_number');
    const nameField = document.getElementById('product_name');
    function slugifyItemNumber(value) {
        return value
            .toUpperCase()
            .trim()
            .replace(/[\s_]+/g, '-')
            .replace(/[^A-Z0-9-]/g, '')
            .replace(/-+/g, '-')
            .replace(/^-+|-+$/g, '')
            .slice(0, 100)
            .replace(/-+$/g, '');
    }
    field.addEventListener('input', function () {
        const slugged = this.value
            .toUpperCase()
            .replace(/[\s_]+/g, '-')
            .replace(/[^A-Z0-9-]/g, '');
        if (this.value !== slugged) {
            this.value = slugged;
        }
    });
    field.addEventListener('blur', function () {
        this.value = slugifyItemNumber(this.value);
    });
    document.getElementById('product_item_number_generate').addEventListener('click', function () {
        const slug = slugifyItemNumber(nameField.value);
        if (!slug) {
            nameField.focus();
            return;
        }
        field.value = slug;
        field.dispatchEvent(new Event('input', { bubbles: true }));
    });
    const skuExistsText = <?= json_encode(t('inventory.item_number_exists')) ?>;
    const skuCheckUrl = <?= json_encode(BASE_URL . '/inventory/products/sku-check') ?>;

    function skuTaken(itemNumber) {
        const ignore = editingProduct && editingProduct.id ? '&ignore_id=' + encodeURIComponent(editingProduct.id) : '';
        return fetch(skuCheckUrl + '?item_number=' + encodeURIComponent(itemNumber) + ignore, { headers: { 'Accept': 'application/json' } })
            .then(function (response) { return response.json(); })
            .then(function (data) { return !!(data && data.taken); });
    }

    field.addEventListener('blur', function () {
        const value = slugifyItemNumber(field.value);
        field.value = value;
        if (value === '') {
            return;
        }
        skuTaken(value).then(function (taken) {
            if (taken && field.value === value) {
                showProductFormError(skuExistsText);
            }
        }).catch(function () {});
    });

    document.getElementById('productSkuPromptCancel').addEventListener('click', function () {
        document.getElementById('productSkuPrompt').classList.add('hidden');
        field.focus();
    });
    document.getElementById('productSkuPromptConfirm').addEventListener('click', function () {
        document.getElementById('product_generate_item_number').value = '1';
        document.getElementById('productForm').submit();
    });

    document.getElementById('productForm').addEventListener('submit', function (event) {
        field.value = slugifyItemNumber(field.value);
        document.getElementById('product_generate_item_number').value = '';
        hideProductFormNotices();
        if (field.value === '') {
            const slug = slugifyItemNumber(nameField.value);
            event.preventDefault();
            if (!slug) {
                showProductFormError(<?= json_encode(t('inventory.product_required')) ?>);
                nameField.focus();
                return;
            }
            document.getElementById('productSkuPrompt').classList.remove('hidden');
            return;
        }
        event.preventDefault();
        const submitted = field.value;
        skuTaken(submitted).then(function (taken) {
            if (taken) {
                showProductFormError(skuExistsText);
                field.focus();
                return;
            }
            document.getElementById('productForm').submit();
        }).catch(function () {
            document.getElementById('productForm').submit();
        });
    });
})();

const productRestore = <?= json_encode($productRestore ?? null, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
if (productRestore) {
    if (productRestore.id) {
        openProductModal(productRestore);
    } else {
        openProductModal(null, productRestore.category_id || null);
        document.getElementById('product_name').value = productRestore.name || '';
        document.getElementById('product_item_number').value = productRestore.item_number || '';
        document.getElementById('product_description').value = productRestore.description || '';
        document.getElementById('product_price').value = productRestore.price || '0.00';
        document.getElementById('product_stock').value = productRestore.stock || '0';
        document.getElementById('product_taxable').checked = !!productRestore.taxable;
        if (productRestore.category_id) {
            document.getElementById('product_category_id').value = String(productRestore.category_id);
        }
    }
    if (productRestore.error) {
        showProductFormError(productRestore.error);
    }
}
</script>

<?php
$content = ob_get_clean();
include ROOT_PATH . '/views/layout.php';
?>
