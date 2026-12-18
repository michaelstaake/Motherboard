<?php
$warrantyPicker = $warrantyPicker ?? [];
$pickerId = preg_replace('/[^A-Za-z0-9_-]/', '', (string) ($warrantyPicker['id'] ?? 'warrantyPicker'));
$searchUrl = (string) ($warrantyPicker['search_url'] ?? '');
$selectedId = isset($warrantyPicker['selected_id']) && $warrantyPicker['selected_id'] ? (int) $warrantyPicker['selected_id'] : 0;
$selectedLabel = (string) ($warrantyPicker['selected_label'] ?? '');
$hasHistory = !empty($warrantyPicker['has_history']);
?>
<div class="warranty-picker" id="<?= htmlspecialchars($pickerId) ?>" data-search-url="<?= htmlspecialchars($searchUrl) ?>">
    <?php if (!$hasHistory): ?>
        <p class="text-sm text-gray-500"><?= t('warranty.no_previous') ?></p>
    <?php else: ?>
        <label for="<?= htmlspecialchars($pickerId) ?>_search" class="block text-sm font-medium text-gray-700"><?= t('warranty.reference') ?></label>
        <input type="hidden" name="warranty_reference_work_order_id" value="<?= $selectedId > 0 ? $selectedId : '' ?>">
        <div class="relative">
            <input type="text"
                   id="<?= htmlspecialchars($pickerId) ?>_search"
                   autocomplete="off"
                   value="<?= htmlspecialchars($selectedLabel) ?>"
                   placeholder="<?= htmlspecialchars(t('warranty.reference_search_ph')) ?>"
                   class="warranty-picker-search mt-1 block w-full px-4 py-3 border-2 border-gray-300 rounded-md shadow-sm focus:ring-primary-500 focus:border-primary-500 sm:text-sm bg-white">
            <div class="warranty-picker-results absolute z-20 w-full bg-white border border-gray-300 rounded-md mt-1 hidden max-h-60 overflow-auto"></div>
        </div>
        <div class="mt-2 flex items-center justify-between gap-3">
            <p class="text-sm text-gray-500"><?= t('warranty.reference_help') ?></p>
            <button type="button" class="warranty-picker-clear shrink-0 text-sm text-gray-600 hover:text-gray-900"><?= t('warranty.reference_none') ?></button>
        </div>
    <?php endif; ?>
</div>
<?php if (!defined('MOTHERBOARD_WARRANTY_PICKER_SCRIPT')): ?>
<?php define('MOTHERBOARD_WARRANTY_PICKER_SCRIPT', true); ?>
<script>
(function () {
    var emptyText = <?= json_encode(t('warranty.reference_none_results')) ?>;

    function hideResults(root) {
        var results = root.querySelector('.warranty-picker-results');
        if (results) {
            results.classList.add('hidden');
        }
    }

    function bindPicker(root) {
        if (!root || root.dataset.bound === '1' || !root.dataset.searchUrl) {
            return;
        }
        root.dataset.bound = '1';
        var search = root.querySelector('.warranty-picker-search');
        var results = root.querySelector('.warranty-picker-results');
        var hidden = root.querySelector('input[name="warranty_reference_work_order_id"]');
        var clear = root.querySelector('.warranty-picker-clear');
        if (!search || !results || !hidden) {
            return;
        }
        var sequence = 0;
        var timer = null;

        function choose(item) {
            hidden.value = String(item.id);
            search.value = item.label;
            hideResults(root);
        }

        function runSearch() {
            var query = search.value.trim();
            var current = ++sequence;
            fetch(root.dataset.searchUrl + '?q=' + encodeURIComponent(query), { headers: { 'Accept': 'application/json' } })
                .then(function (response) { return response.json(); })
                .then(function (items) {
                    if (current !== sequence) {
                        return;
                    }
                    results.replaceChildren();
                    if (!items || !items.length) {
                        var empty = document.createElement('div');
                        empty.className = 'p-2 text-sm text-gray-500';
                        empty.textContent = emptyText;
                        results.appendChild(empty);
                    } else {
                        items.forEach(function (item) {
                            var option = document.createElement('button');
                            option.type = 'button';
                            option.className = 'block w-full text-left p-2 text-sm text-gray-900 hover:bg-gray-100';
                            option.textContent = item.label;
                            option.addEventListener('click', function () { choose(item); });
                            results.appendChild(option);
                        });
                    }
                    results.classList.remove('hidden');
                })
                .catch(function () {
                    hideResults(root);
                });
        }

        search.addEventListener('input', function () {
            hidden.value = '';
            window.clearTimeout(timer);
            timer = window.setTimeout(runSearch, 200);
        });
        search.addEventListener('focus', function () {
            runSearch();
        });
        if (clear) {
            clear.addEventListener('click', function () {
                hidden.value = '';
                search.value = '';
                hideResults(root);
                search.focus();
            });
        }
        document.addEventListener('click', function (event) {
            if (!root.contains(event.target)) {
                hideResults(root);
            }
        });
    }

    document.querySelectorAll('.warranty-picker').forEach(bindPicker);
})();
</script>
<?php endif; ?>
