<?php
$assigned = $assigned ?? [];
$available = $available ?? [];
$canEdit = $canEdit ?? false;
$csrf_token = $csrf_token ?? '';
$workOrderId = (int) ($workOrder['id'] ?? 0);
$totals = motherboard_inventory_work_order_totals($assigned);
?>

<div class="grid grid-cols-1 gap-6">
    <div class="mt-6 bg-white shadow rounded-lg">
        <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between">
            <h2 class="text-lg font-medium text-gray-900"><?= t('inventory.wo_section') ?></h2>
            <?php if ($canEdit): ?>
                <button type="button" onclick="openAddInventoryProductModal()" class="inline-flex items-center px-3 py-1.5 border border-transparent text-sm font-medium rounded-md text-white bg-primary-600 hover:bg-primary-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary-500">
                    <?= t('inventory.wo_add') ?>
                </button>
            <?php endif; ?>
        </div>
        <div class="px-6 py-4">
            <p id="inventoryEmpty" class="text-sm text-gray-500 <?= empty($assigned) ? '' : 'hidden' ?>"><?= t('inventory.wo_none') ?></p>
            <div id="inventoryLinesWrap" class="<?= empty($assigned) ? 'hidden' : '' ?>">
                <div class="overflow-visible">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead>
                            <tr>
                                <th class="px-2 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"><?= t('inventory.product_name') ?></th>
                                <th class="px-2 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"><?= t('inventory.quantity') ?></th>
                                <th class="px-2 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"><?= t('inventory.price') ?></th>
                                <th class="px-2 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"><?= t('inventory.line_total') ?></th>
                                <?php if ($canEdit): ?>
                                    <th class="px-2 py-2"></th>
                                <?php endif; ?>
                            </tr>
                        </thead>
                        <tbody id="inventoryLinesBody" class="divide-y divide-gray-100">
                            <?php foreach ($assigned as $line): ?>
                                <tr>
                                    <td class="px-2 py-3 relative group <?= !empty($line['description']) ? 'cursor-help' : '' ?>">
                                        <?php if ($canEdit): ?>
                                            <input type="text" class="hidden" form="workOrderContentsForm" id="line_name_<?= (int) $line['id'] ?>" name="line_name[<?= (int) $line['id'] ?>]" value="<?= htmlspecialchars($line['product_name']) ?>">
                                            <button type="button"
                                                    class="text-left text-sm font-medium text-primary-600 hover:text-primary-500 hover:underline"
                                                    title="<?= htmlspecialchars(t('inventory.wo_edit_name')) ?>"
                                                    data-line-id="<?= (int) $line['id'] ?>"
                                                    data-name="<?= htmlspecialchars($line['product_name']) ?>"
                                                    onclick="openEditInventoryNameModal(this)"><?= htmlspecialchars($line['product_name']) ?></button>
                                        <?php else: ?>
                                            <div class="text-sm font-medium text-gray-900"><?= htmlspecialchars($line['product_name']) ?></div>
                                        <?php endif; ?>
                                        <?php if (!empty($line['item_number'])): ?>
                                            <div class="text-sm text-gray-500"><?= htmlspecialchars($line['item_number']) ?></div>
                                        <?php endif; ?>
                                        <?php if (!empty($line['description'])): ?>
                                            <div role="tooltip" class="invisible opacity-0 group-hover:visible group-hover:opacity-100 transition-opacity absolute z-30 left-2 top-full mt-1 w-max max-w-xs rounded-md bg-gray-900 px-3 py-2 text-left text-xs font-normal text-white shadow-lg pointer-events-none"><?= nl2br(htmlspecialchars($line['description'])) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-2 py-3 text-sm text-gray-900">
                                        <?php if ($canEdit): ?>
                                            <input type="number" form="workOrderContentsForm" name="line_quantity[<?= (int) $line['id'] ?>]" min="1" step="1" value="<?= (int) $line['quantity'] ?>" class="w-20 px-2 py-1 border-2 border-gray-300 rounded-md text-sm">
                                        <?php else: ?>
                                            <?= (int) $line['quantity'] ?>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-2 py-3 text-sm text-gray-900">
                                        <?php if ($canEdit): ?>
                                            <input type="number" class="hidden" form="workOrderContentsForm" id="line_price_<?= (int) $line['id'] ?>" name="line_price[<?= (int) $line['id'] ?>]" step="0.01" value="<?= htmlspecialchars(number_format((float) $line['stored_unit_price'], 2, '.', '')) ?>">
                                            <button type="button"
                                                    id="line_price_label_<?= (int) $line['id'] ?>"
                                                    class="text-primary-600 hover:text-primary-500 hover:underline"
                                                    title="<?= htmlspecialchars(t('inventory.wo_edit_price')) ?>"
                                                    data-line-id="<?= (int) $line['id'] ?>"
                                                    data-name="<?= htmlspecialchars($line['product_name']) ?>"
                                                    data-price="<?= htmlspecialchars(number_format((float) $line['stored_unit_price'], 2, '.', '')) ?>"
                                                    data-product-price="<?= empty($line['is_custom']) && $line['product_price'] !== null ? htmlspecialchars(motherboard_inventory_format_money($line['product_price'])) : '' ?>"
                                                    onclick="openEditInventoryPriceModal(this)"><?= htmlspecialchars(motherboard_inventory_format_money($line['unit_price'])) ?></button>
                                        <?php else: ?>
                                            <?= htmlspecialchars(motherboard_inventory_format_money($line['unit_price'])) ?>
                                        <?php endif; ?>
                                        <?php if (!empty($line['taxable'])): ?>
                                            <span class="ml-1 text-xs font-medium text-gray-500" title="<?= htmlspecialchars(t('inventory.taxable')) ?>"><?= t('inventory.taxable_mark') ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-2 py-3 text-sm text-gray-900"><?= htmlspecialchars(motherboard_inventory_format_money($line['line_total'])) ?></td>
                                    <?php if ($canEdit): ?>
                                        <td class="px-2 py-3 text-right">
                                            <button type="button"
                                                    class="text-sm text-red-600 hover:text-red-500"
                                                    data-action="<?= htmlspecialchars(BASE_URL . '/work-orders/view/' . $workOrderId . '/products/' . (int) $line['id'] . '/delete') ?>"
                                                    data-name="<?= htmlspecialchars($line['product_name']) ?>"
                                                    onclick="openRemoveInventoryProductModal(this)"><?= t('common.delete') ?></button>
                                        </td>
                                    <?php endif; ?>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div class="mt-4 text-sm text-gray-700 space-y-1 text-right">
                    <?php $hideSubtotals = motherboard_inventory_hide_subtotals(); ?>
                    <?php if (!$hideSubtotals): ?>
                        <div><?= t('inventory.taxable_total') ?>: <?= htmlspecialchars(motherboard_inventory_format_money($totals['taxable'])) ?></div>
                        <div><?= t('inventory.nontaxable_total') ?>: <?= htmlspecialchars(motherboard_inventory_format_money($totals['nontaxable'])) ?></div>
                    <?php endif; ?>
                    <?php // Tax charged has to stay visible even when the subtotals are hidden. ?>
                    <?php if (!$hideSubtotals || (float) $totals['tax'] != 0.0): ?>
                        <div><?= t('inventory.tax_amount', ['rate' => motherboard_inventory_format_tax_rate($totals['tax_rate'])]) ?>: <?= htmlspecialchars(motherboard_inventory_format_money($totals['tax'])) ?></div>
                    <?php endif; ?>
                    <div class="font-medium text-gray-900"><?= t('inventory.grand_total') ?>: <?= htmlspecialchars(motherboard_inventory_format_money($totals['grand_total'])) ?></div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if ($canEdit): ?>
<div id="addInventoryProductModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden z-50">
    <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
        <div class="fixed inset-0 transition-opacity" aria-hidden="true">
            <div class="absolute inset-0 bg-gray-500 opacity-75"></div>
        </div>
        <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
        <div class="inline-block align-bottom bg-white rounded-lg px-4 pt-5 pb-4 text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full sm:p-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-medium text-gray-900"><?= t('inventory.wo_add') ?></h3>
                <button type="button" onclick="closeAddInventoryProductModal()" class="text-gray-400 hover:text-gray-600">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
            <form method="POST" action="<?= BASE_URL ?>/work-orders/view/<?= $workOrderId ?>/products" data-unsaved-ignore onsubmit="return stageInventoryProduct(event)">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
                <div class="space-y-4">
                    <div>
                        <label for="inventory_product_search" class="block text-sm font-medium text-gray-700"><?= t('inventory.wo_search') ?></label>
                        <div class="relative">
                            <input type="text"
                                   id="inventory_product_search"
                                   autocomplete="off"
                                   placeholder="<?= htmlspecialchars(t('inventory.wo_search_ph')) ?>"
                                   class="mt-1 block w-full px-4 py-3 border-2 border-gray-300 rounded-md shadow-sm focus:ring-primary-500 focus:border-primary-500 sm:text-sm bg-white">
                            <div id="inventory_product_results" class="absolute z-10 w-full bg-white border border-gray-300 rounded-md mt-1 hidden max-h-60 overflow-auto"></div>
                        </div>
                        <p class="mt-1 text-xs text-gray-500"><?= t('inventory.wo_search_help') ?></p>
                    </div>
                    <div>
                        <label for="inventory_product_id" class="block text-sm font-medium text-gray-700"><?= t('inventory.product') ?></label>
                        <select id="inventory_product_id" name="product_id" required class="mt-1 block w-full px-4 py-3 border-2 border-gray-300 rounded-md shadow-sm focus:ring-primary-500 focus:border-primary-500 sm:text-sm bg-white" onchange="toggleInventoryCustomFields()">
                            <option value=""><?= t('inventory.select_product') ?></option>
                            <option value="<?= htmlspecialchars(motherboard_inventory_custom_item_number()) ?>"><?= t('inventory.custom_product') ?></option>
                            <?php foreach ($available as $product): ?>
                                <option value="<?= (int) $product['id'] ?>">
                                    <?= htmlspecialchars($product['item_number']) ?>
                                    — <?= htmlspecialchars($product['name']) ?>
                                    — <?= htmlspecialchars(motherboard_inventory_format_money($product['price'])) ?>
                                    — <?= t('inventory.stock') ?>: <?= htmlspecialchars(motherboard_inventory_format_stock($product['stock'])) ?>
                                    <?php if (!empty($product['on_work_order'])): ?>
                                        — <?= t('inventory.wo_already_added') ?>
                                    <?php endif; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div id="inventoryCustomFields" class="space-y-4 hidden">
                        <div>
                            <label for="inventory_custom_name" class="block text-sm font-medium text-gray-700"><?= t('inventory.product_name') ?></label>
                            <input type="text" id="inventory_custom_name" name="name" maxlength="255" class="mt-1 block w-full px-4 py-3 border-2 border-gray-300 rounded-md shadow-sm focus:ring-primary-500 focus:border-primary-500 sm:text-sm bg-white">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700"><?= t('inventory.item_number') ?></label>
                            <input type="text" value="<?= htmlspecialchars(motherboard_inventory_custom_item_number()) ?>" disabled class="mt-1 block w-full px-4 py-3 border-2 border-gray-200 rounded-md shadow-sm sm:text-sm bg-gray-50 text-gray-500">
                        </div>
                        <div>
                            <label for="inventory_custom_description" class="block text-sm font-medium text-gray-700"><?= t('inventory.description') ?></label>
                            <textarea id="inventory_custom_description" name="description" rows="3" class="mt-1 block w-full px-4 py-3 border-2 border-gray-300 rounded-md shadow-sm focus:ring-primary-500 focus:border-primary-500 sm:text-sm bg-white"></textarea>
                        </div>
                        <div>
                            <label for="inventory_custom_price" class="block text-sm font-medium text-gray-700"><?= t('inventory.price') ?></label>
                            <input type="number" id="inventory_custom_price" name="price" step="0.01" value="0.00" class="mt-1 block w-full px-4 py-3 border-2 border-gray-300 rounded-md shadow-sm focus:ring-primary-500 focus:border-primary-500 sm:text-sm bg-white">
                        </div>
                        <div>
                            <label class="inline-flex items-center">
                                <input type="checkbox" id="inventory_custom_taxable" name="taxable" value="1" checked class="rounded border-gray-300 text-primary-600 focus:ring-primary-500">
                                <span class="ml-2 text-sm text-gray-700"><?= t('inventory.taxable') ?></span>
                            </label>
                        </div>
                    </div>
                    <div>
                        <label for="inventory_quantity" class="block text-sm font-medium text-gray-700"><?= t('inventory.quantity') ?></label>
                        <input type="number" id="inventory_quantity" name="quantity" min="1" step="1" value="1" required class="mt-1 block w-full px-4 py-3 border-2 border-gray-300 rounded-md shadow-sm focus:ring-primary-500 focus:border-primary-500 sm:text-sm bg-white">
                    </div>
                </div>
                <div class="mt-5 sm:mt-4 sm:flex sm:flex-row-reverse">
                    <button type="submit" class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-primary-600 text-base font-medium text-white hover:bg-primary-700 sm:ml-3 sm:w-auto sm:text-sm">
                        <?= t('inventory.wo_add') ?>
                    </button>
                    <button type="button" onclick="closeAddInventoryProductModal()" class="mt-3 w-full inline-flex justify-center rounded-md border border-gray-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 sm:mt-0 sm:w-auto sm:text-sm">
                        <?= t('common.cancel') ?>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<div id="editInventoryPriceModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden z-50">
    <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
        <div class="fixed inset-0 transition-opacity" aria-hidden="true">
            <div class="absolute inset-0 bg-gray-500 opacity-75"></div>
        </div>
        <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
        <div class="inline-block align-bottom bg-white rounded-lg px-4 pt-5 pb-4 text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full sm:p-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-medium text-gray-900"><?= t('inventory.wo_edit_price') ?></h3>
                <button type="button" onclick="closeEditInventoryPriceModal()" class="text-gray-400 hover:text-gray-600">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
            <form id="editInventoryPriceForm" method="GET" action="#" data-unsaved-ignore onsubmit="return applyInventoryPriceEdit(event)">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
                <div class="space-y-4">
                    <p id="editInventoryPriceName" class="text-sm font-medium text-gray-900"></p>
                    <div>
                        <label for="inventory_line_price" class="block text-sm font-medium text-gray-700"><?= t('inventory.price') ?></label>
                        <input type="number" id="inventory_line_price" name="price" step="0.01" required class="mt-1 block w-full px-4 py-3 border-2 border-gray-300 rounded-md shadow-sm focus:ring-primary-500 focus:border-primary-500 sm:text-sm bg-white">
                        <p id="editInventoryPriceProductPrice" class="mt-1 text-xs text-gray-500 hidden"></p>
                    </div>
                </div>
                <div class="mt-5 sm:mt-4 sm:flex sm:flex-row-reverse">
                    <button type="submit" class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-primary-600 text-base font-medium text-white hover:bg-primary-700 sm:ml-3 sm:w-auto sm:text-sm">
                        <?= t('common.save') ?>
                    </button>
                    <button type="button" onclick="closeEditInventoryPriceModal()" class="mt-3 w-full inline-flex justify-center rounded-md border border-gray-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 sm:mt-0 sm:w-auto sm:text-sm">
                        <?= t('common.cancel') ?>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<div id="editInventoryNameModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden z-50">
    <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
        <div class="fixed inset-0 transition-opacity" aria-hidden="true">
            <div class="absolute inset-0 bg-gray-500 opacity-75"></div>
        </div>
        <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
        <div class="inline-block align-bottom bg-white rounded-lg px-4 pt-5 pb-4 text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full sm:p-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-medium text-gray-900"><?= t('inventory.wo_edit_name') ?></h3>
                <button type="button" onclick="closeEditInventoryNameModal()" class="text-gray-400 hover:text-gray-600">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
            <form id="editInventoryNameForm" method="GET" action="#" data-unsaved-ignore onsubmit="return applyInventoryNameEdit(event)">
                <div class="space-y-4">
                    <div>
                        <label for="inventory_line_name" class="block text-sm font-medium text-gray-700"><?= t('inventory.product_name') ?></label>
                        <input type="text" id="inventory_line_name" maxlength="255" required class="mt-1 block w-full px-4 py-3 border-2 border-gray-300 rounded-md shadow-sm focus:ring-primary-500 focus:border-primary-500 sm:text-sm bg-white">
                        <p class="mt-1 text-xs text-gray-500"><?= t('inventory.wo_edit_name_help') ?></p>
                    </div>
                </div>
                <div class="mt-5 sm:mt-4 sm:flex sm:flex-row-reverse">
                    <button type="submit" class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-primary-600 text-base font-medium text-white hover:bg-primary-700 sm:ml-3 sm:w-auto sm:text-sm">
                        <?= t('common.save') ?>
                    </button>
                    <button type="button" onclick="closeEditInventoryNameModal()" class="mt-3 w-full inline-flex justify-center rounded-md border border-gray-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 sm:mt-0 sm:w-auto sm:text-sm">
                        <?= t('common.cancel') ?>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<div id="removeInventoryProductModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden z-50">
    <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
        <div class="fixed inset-0 transition-opacity" aria-hidden="true">
            <div class="absolute inset-0 bg-gray-500 opacity-75"></div>
        </div>
        <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
        <div class="inline-block align-bottom bg-white rounded-lg px-4 pt-5 pb-4 text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full sm:p-6">
            <div class="sm:flex sm:items-start">
                <div class="mx-auto flex-shrink-0 flex items-center justify-center h-12 w-12 rounded-full bg-red-100 sm:mx-0 sm:h-10 sm:w-10">
                    <svg class="h-6 w-6 text-red-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L3.732 16.5c-.77.833.192 2.5 1.732 2.5z" />
                    </svg>
                </div>
                <div class="mt-3 text-center sm:mt-0 sm:ml-4 sm:text-left min-w-0">
                    <h3 class="text-lg leading-6 font-medium text-gray-900"><?= t('inventory.wo_remove') ?></h3>
                    <p class="mt-2 text-sm text-gray-500"><?= t('inventory.wo_confirm_remove') ?></p>
                    <p id="removeInventoryProductName" class="mt-1 text-sm font-medium text-gray-900 break-words"></p>
                </div>
            </div>
            <form id="removeInventoryProductForm" method="POST" action="" class="mt-5 sm:mt-4 sm:flex sm:flex-row-reverse">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
                <button type="submit" class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-red-600 text-base font-medium text-white hover:bg-red-700 sm:ml-3 sm:w-auto sm:text-sm">
                    <?= t('inventory.wo_remove') ?>
                </button>
                <button type="button" onclick="closeRemoveInventoryProductModal()" class="mt-3 w-full inline-flex justify-center rounded-md border border-gray-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 sm:mt-0 sm:w-auto sm:text-sm">
                    <?= t('common.cancel') ?>
                </button>
            </form>
        </div>
    </div>
</div>
<script>
function openRemoveInventoryProductModal(button) {
    document.getElementById('removeInventoryProductForm').action = button.dataset.action;
    document.getElementById('removeInventoryProductName').textContent = button.dataset.name;
    document.getElementById('removeInventoryProductModal').classList.remove('hidden');
}
function closeRemoveInventoryProductModal() {
    document.getElementById('removeInventoryProductModal').classList.add('hidden');
}
function openEditInventoryPriceModal(button) {
    inventoryPriceLineId = button.dataset.lineId;
    const current = document.getElementById('line_price_' + inventoryPriceLineId);
    const price = current && current.value !== '' ? current.value : button.dataset.price;
    document.getElementById('editInventoryPriceName').textContent = button.dataset.name;
    const priceField = document.getElementById('inventory_line_price');
    priceField.defaultValue = price;
    priceField.value = price;
    // Custom lines have no inventory price to compare against.
    const productPrice = document.getElementById('editInventoryPriceProductPrice');
    const template = <?= json_encode(t('inventory.wo_edit_price_inventory')) ?>;
    productPrice.textContent = button.dataset.productPrice ? template.replace('{price}', button.dataset.productPrice) : '';
    productPrice.classList.toggle('hidden', !button.dataset.productPrice);
    document.getElementById('editInventoryPriceModal').classList.remove('hidden');
    priceField.focus();
    priceField.select();
}
function closeEditInventoryPriceModal() {
    document.getElementById('editInventoryPriceModal').classList.add('hidden');
}

let inventoryPriceLineId = null;
let inventoryNameLineId = null;
const inventoryCurrency = <?= json_encode(motherboard_inventory_currency()) ?>;
const inventoryCustomItem = <?= json_encode(motherboard_inventory_custom_item_number()) ?>;

function formatInventoryMoney(amount) {
    const value = Math.round((Number(amount) || 0) * 100) / 100;
    const sign = value < 0 ? '-' : '';
    const abs = Math.abs(value).toFixed(2);
    if (!inventoryCurrency) {
        return sign + abs;
    }
    const separator = /[\p{L}\p{N}]$/u.test(inventoryCurrency) ? ' ' : '';
    return sign + inventoryCurrency + separator + abs;
}

function applyInventoryPriceEdit(event) {
    event.preventDefault();
    const priceField = document.getElementById('inventory_line_price');
    const target = document.getElementById('line_price_' + inventoryPriceLineId);
    const label = document.getElementById('line_price_label_' + inventoryPriceLineId);
    const formatted = Number(priceField.value).toFixed(2);
    if (target) {
        target.value = formatted;
    }
    if (label) {
        label.textContent = formatInventoryMoney(formatted);
    }
    closeEditInventoryPriceModal();
    return false;
}

function openEditInventoryNameModal(button) {
    inventoryNameLineId = button.dataset.lineId;
    const current = document.getElementById('line_name_' + inventoryNameLineId);
    const field = document.getElementById('inventory_line_name');
    field.value = current && current.value !== '' ? current.value : (button.dataset.name || '');
    document.getElementById('editInventoryNameModal').classList.remove('hidden');
    field.focus();
    field.select();
}

function closeEditInventoryNameModal() {
    document.getElementById('editInventoryNameModal').classList.add('hidden');
}

function applyInventoryNameEdit(event) {
    event.preventDefault();
    const field = document.getElementById('inventory_line_name');
    const name = field.value.trim();
    if (name === '') {
        field.focus();
        return false;
    }
    const target = document.getElementById('line_name_' + inventoryNameLineId);
    const label = document.querySelector('[data-line-id="' + inventoryNameLineId + '"]');
    if (target) {
        target.value = name;
    }
    if (label) {
        label.textContent = name;
        label.dataset.name = name;
    }
    const priceButton = document.getElementById('line_price_label_' + inventoryNameLineId);
    if (priceButton) {
        priceButton.dataset.name = name;
    }
    closeEditInventoryNameModal();
    return false;
}

function inventoryField(name, value) {
    const input = document.createElement('input');
    input.type = 'text';
    input.className = 'hidden';
    input.name = name;
    input.value = value;
    input.setAttribute('form', 'workOrderContentsForm');
    return input;
}

function stageInventoryProduct(event) {
    event.preventDefault();
    const select = document.getElementById('inventory_product_id');
    const quantityField = document.getElementById('inventory_quantity');
    const quantity = parseInt(quantityField.value, 10);
    if (!select.value || !quantity || quantity < 1) {
        return false;
    }
    const isCustom = select.value === inventoryCustomItem;
    const option = select.options[select.selectedIndex];
    let name = isCustom ? document.getElementById('inventory_custom_name').value.trim() : option.textContent.trim();
    let price = isCustom ? document.getElementById('inventory_custom_price').value : '';
    let description = isCustom ? document.getElementById('inventory_custom_description').value.trim() : '';
    let taxable = isCustom && document.getElementById('inventory_custom_taxable').checked ? '1' : '0';
    if (isCustom && name === '') {
        document.getElementById('inventory_custom_name').focus();
        return false;
    }
    if (!isCustom) {
        const parts = option.textContent.split('—').map(function (part) { return part.trim(); });
        name = parts[1] || parts[0] || name;
        price = '';
        description = '';
        taxable = '0';
    }

    const row = document.createElement('tr');
    const nameCell = document.createElement('td');
    nameCell.className = 'px-2 py-3';
    const nameText = document.createElement('div');
    nameText.className = 'text-sm font-medium text-gray-900';
    nameText.textContent = name;
    const pending = document.createElement('div');
    pending.className = 'text-xs text-primary-700';
    pending.textContent = <?= json_encode(t('inventory.wo_pending')) ?>;
    nameCell.appendChild(inventoryField('new_line_product_id[]', select.value));
    nameCell.appendChild(inventoryField('new_line_name[]', name));
    nameCell.appendChild(inventoryField('new_line_price[]', price));
    nameCell.appendChild(inventoryField('new_line_description[]', description));
    nameCell.appendChild(inventoryField('new_line_taxable[]', taxable));
    nameCell.appendChild(inventoryField('new_line_quantity[]', String(quantity)));
    nameCell.appendChild(nameText);
    nameCell.appendChild(pending);

    const qtyCell = document.createElement('td');
    qtyCell.className = 'px-2 py-3 text-sm text-gray-900';
    qtyCell.textContent = String(quantity);
    const priceCell = document.createElement('td');
    priceCell.className = 'px-2 py-3 text-sm text-gray-900';
    priceCell.textContent = isCustom ? formatInventoryMoney(price) : '';
    const totalCell = document.createElement('td');
    totalCell.className = 'px-2 py-3 text-sm text-gray-900';
    totalCell.textContent = isCustom ? formatInventoryMoney((Number(price) || 0) * quantity) : '';
    const removeCell = document.createElement('td');
    removeCell.className = 'px-2 py-3 text-right';
    const remove = document.createElement('button');
    remove.type = 'button';
    remove.className = 'text-sm text-red-600 hover:text-red-500';
    remove.textContent = <?= json_encode(t('common.delete')) ?>;
    remove.addEventListener('click', function () {
        row.remove();
        const body = document.getElementById('inventoryLinesBody');
        if (body && body.children.length === 0) {
            document.getElementById('inventoryLinesWrap')?.classList.add('hidden');
            document.getElementById('inventoryEmpty')?.classList.remove('hidden');
        }
    });
    removeCell.appendChild(remove);

    row.appendChild(nameCell);
    row.appendChild(qtyCell);
    row.appendChild(priceCell);
    row.appendChild(totalCell);
    row.appendChild(removeCell);
    document.getElementById('inventoryLinesBody').appendChild(row);
    document.getElementById('inventoryEmpty')?.classList.add('hidden');
    document.getElementById('inventoryLinesWrap')?.classList.remove('hidden');

    select.value = '';
    quantityField.value = '1';
    document.getElementById('inventory_custom_name').value = '';
    document.getElementById('inventory_custom_description').value = '';
    document.getElementById('inventory_custom_price').value = '0.00';
    toggleInventoryCustomFields();
    closeAddInventoryProductModal();
    return false;
}

function toggleInventoryCustomFields() {
    const select = document.getElementById('inventory_product_id');
    const customFields = document.getElementById('inventoryCustomFields');
    const nameField = document.getElementById('inventory_custom_name');
    const priceField = document.getElementById('inventory_custom_price');
    const isCustom = select && select.value === <?= json_encode(motherboard_inventory_custom_item_number()) ?>;
    if (customFields) {
        customFields.classList.toggle('hidden', !isCustom);
    }
    if (nameField) {
        nameField.required = !!isCustom;
    }
    if (priceField) {
        priceField.required = !!isCustom;
    }
}

// Typeahead over the same products the select offers. Selecting a result just drives
// the select, so the form submits identically whichever way the product was picked.
let inventorySearchSequence = 0;

function hideInventoryProductResults() {
    const results = document.getElementById('inventory_product_results');
    if (results) {
        results.classList.add('hidden');
    }
}

function clearInventoryProductSearch() {
    const search = document.getElementById('inventory_product_search');
    if (search) {
        search.value = '';
    }
    hideInventoryProductResults();
}

function inventoryProductTextLine(text, className = '') {
    const line = document.createElement('div');
    line.className = className;
    line.textContent = text || '';
    return line;
}

function buildInventoryProductOption(product) {
    const option = document.createElement('div');
    option.className = 'p-2 hover:bg-gray-100 cursor-pointer';
    option.appendChild(inventoryProductTextLine(product.item_number + ' — ' + product.name, 'font-medium'));
    option.appendChild(inventoryProductTextLine(
        product.price + ' — ' + <?= json_encode(t('inventory.stock')) ?> + ': ' + product.stock,
        'text-sm text-gray-600'
    ));
    option.addEventListener('click', () => selectInventoryProduct(product));
    return option;
}

function selectInventoryProduct(product) {
    const select = document.getElementById('inventory_product_id');
    const search = document.getElementById('inventory_product_search');
    if (select) {
        select.value = String(product.id);
    }
    if (search) {
        search.value = product.item_number + ' — ' + product.name;
    }
    hideInventoryProductResults();
    toggleInventoryCustomFields();
}

document.getElementById('inventory_product_search')?.addEventListener('input', function () {
    const query = this.value.trim();
    const results = document.getElementById('inventory_product_results');
    if (!results) {
        return;
    }

    // A typed query replaces any earlier pick, so the select cannot keep a stale product.
    const select = document.getElementById('inventory_product_id');
    if (select) {
        select.value = '';
    }
    toggleInventoryCustomFields();

    if (query.length === 0) {
        results.classList.add('hidden');
        return;
    }

    const sequence = ++inventorySearchSequence;
    fetch(`<?= BASE_URL ?>/work-orders/view/<?= $workOrderId ?>/products/search?q=${encodeURIComponent(query)}`)
        .then(response => response.json())
        .then(products => {
            // Ignore responses that a newer keystroke has already superseded.
            if (sequence !== inventorySearchSequence) {
                return;
            }
            if (products.length === 0) {
                const empty = document.createElement('div');
                empty.className = 'p-2 text-gray-500';
                empty.textContent = <?= json_encode(t('inventory.none_search')) ?>;
                results.replaceChildren(empty);
            } else {
                results.replaceChildren(...products.map(buildInventoryProductOption));
            }
            results.classList.remove('hidden');
        })
        .catch(error => {
            console.error('Error searching products:', error);
        });
});

// Picking straight from the list wins over whatever is left in the search box.
document.getElementById('inventory_product_id')?.addEventListener('change', clearInventoryProductSearch);

document.addEventListener('click', function (e) {
    const search = document.getElementById('inventory_product_search');
    const results = document.getElementById('inventory_product_results');
    if (search && results && !search.contains(e.target) && !results.contains(e.target)) {
        results.classList.add('hidden');
    }
});

function openAddInventoryProductModal() {
    document.getElementById('addInventoryProductModal').classList.remove('hidden');
    clearInventoryProductSearch();
    toggleInventoryCustomFields();
}
function closeAddInventoryProductModal() {
    document.getElementById('addInventoryProductModal').classList.add('hidden');
    clearInventoryProductSearch();
}
toggleInventoryCustomFields();
</script>
<?php endif; ?>
