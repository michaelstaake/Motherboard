<?php
$mailSource = $mailSource ?? [];
$mailEditable = !empty($mailEditable);
$mailChecked = !empty($mailSource['delivered_via_mail']);
$mailAddress = (string) ($mailSource['return_address'] ?? '');
$mailTracking = (string) ($mailSource['return_tracking_number'] ?? '');
$mailCompact = !empty($mailCompact);
?>
<?php if ($mailEditable): ?>
<div class="border-t border-gray-200 pt-4">
    <div class="flex items-start">
        <input id="delivered_via_mail"
               name="delivered_via_mail"
               type="checkbox"
               value="1"
               <?= $mailChecked ? 'checked' : '' ?>
               onchange="document.getElementById('mailDeliveryFields')?.classList.toggle('hidden', !this.checked)"
               class="h-4 w-4 mt-0.5 text-primary-600 focus:ring-primary-500 border-gray-300 rounded">
        <div class="ml-2">
            <label for="delivered_via_mail" class="block text-sm font-medium text-gray-700"><?= t('wo.delivered_via_mail') ?></label>
            <p class="mt-1 text-sm text-gray-500"><?= t('wo.delivered_via_mail_help') ?></p>
        </div>
    </div>
    <div id="mailDeliveryFields" class="mt-4 space-y-4 <?= $mailChecked ? '' : 'hidden' ?>">
        <div>
            <label for="return_address" class="block text-sm font-medium text-gray-700"><?= t('wo.return_address') ?></label>
            <textarea id="return_address"
                      name="return_address"
                      rows="3"
                      class="mt-1 block w-full px-4 py-3 border-2 border-gray-300 rounded-md shadow-sm focus:ring-primary-500 focus:border-primary-500 sm:text-sm bg-white"
                      placeholder="<?= htmlspecialchars(t('wo.return_address_ph')) ?>"><?= htmlspecialchars($mailAddress) ?></textarea>
        </div>
        <div>
            <label for="return_tracking_number" class="block text-sm font-medium text-gray-700"><?= t('wo.return_tracking') ?></label>
            <input type="text"
                   id="return_tracking_number"
                   name="return_tracking_number"
                   maxlength="100"
                   value="<?= htmlspecialchars($mailTracking) ?>"
                   class="mt-1 block w-full px-4 py-3 border-2 border-gray-300 rounded-md shadow-sm focus:ring-primary-500 focus:border-primary-500 sm:text-sm bg-white">
        </div>
    </div>
</div>
<?php elseif ($mailChecked): ?>
<div class="<?= $mailCompact ? 'mt-2' : 'mt-4' ?>">
    <p class="<?= $mailCompact ? 'text-xs font-semibold text-gray-900' : 'font-medium text-gray-700' ?>"><?= t('wo.delivered_via_mail') ?></p>
    <?php if ($mailAddress !== ''): ?>
        <p class="<?= $mailCompact ? 'text-xs text-gray-700 mt-1 whitespace-pre-wrap' : 'text-gray-900 mt-1 whitespace-pre-wrap' ?>"><?= nl2br(htmlspecialchars($mailAddress)) ?></p>
    <?php endif; ?>
    <?php if ($mailTracking !== ''): ?>
        <p class="<?= $mailCompact ? 'text-xs text-gray-700 mt-1' : 'text-gray-600 mt-1' ?>"><?= t('wo.return_tracking') ?>: <?= htmlspecialchars($mailTracking) ?></p>
    <?php endif; ?>
</div>
<?php endif; ?>
