<?php
$isWarranty = !empty($isWarranty);
?>
<div class="mt-6 border-t border-gray-200 pt-4">
    <div class="flex items-start">
        <input id="warranty_is_warranty"
               name="warranty_is_warranty"
               type="checkbox"
               value="1"
               <?= $isWarranty ? 'checked' : '' ?>
               onchange="warrantyToggleReference()"
               class="h-4 w-4 mt-0.5 text-primary-600 focus:ring-primary-500 border-gray-300 rounded">
        <div class="ml-2">
            <label for="warranty_is_warranty" class="block text-sm font-medium text-gray-700"><?= t('warranty.checkbox') ?></label>
            <p class="mt-1 text-sm text-gray-500"><?= t('warranty.checkbox_help') ?></p>
        </div>
    </div>

    <div id="warrantyReferenceWrap" class="mt-4 <?= $isWarranty ? '' : 'hidden' ?>">
        <?php include __DIR__ . '/reference-picker.php'; ?>
    </div>
</div>

<script>
function warrantyToggleReference() {
    var checkbox = document.getElementById('warranty_is_warranty');
    var wrap = document.getElementById('warrantyReferenceWrap');
    if (!checkbox || !wrap) {
        return;
    }
    wrap.classList.toggle('hidden', !checkbox.checked);
}
</script>
