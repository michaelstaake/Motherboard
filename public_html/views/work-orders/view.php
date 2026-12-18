<?php 
$title = t('wo.work_order_label', ['id' => $workOrder['id']]) . ' - ' . ($companyName ?? APP_NAME);
ob_start(); 
?>

<div class="py-8">
    <div class="mb-6">
        <div class="flex items-center justify-between">
            <div>
                <div class="flex items-center space-x-3 mb-2">
                    <h1 class="text-2xl font-bold text-gray-900"><?= t('wo.work_order_label', ['id' => $workOrder['id']]) ?></h1>
                    
                    <!-- Status Badge -->
                    <span id="workOrderStatusBadge" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium
                        <?php
                        switch($workOrder['status']) {
                            case 'Open': echo 'bg-orange-100 text-orange-800'; break;
                            case 'In Progress': echo 'bg-yellow-100 text-yellow-800'; break;
                            case 'Awaiting Parts': echo 'bg-purple-100 text-purple-800'; break;
                            case 'Closed': echo 'bg-green-100 text-green-800'; break;
                            case 'Picked Up': echo 'bg-gray-100 text-gray-800'; break;
                            default: echo 'bg-gray-100 text-gray-800';
                        }
                        ?>">
                        <?= htmlspecialchars(tlabel('status', $workOrder['status'])) ?>
                    </span>
                    
                    <!-- Priority Badge (only show if Priority) -->
                    <span id="workOrderPriorityBadge" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800<?= $workOrder['priority'] === 'Priority' ? '' : ' hidden' ?>">
                        <?= t('priority.Priority') ?>
                    </span>
                </div>
            </div>
            <div class="flex space-x-3">
                <button type="button" onclick="openPrintOptionsModal()" class="inline-flex items-center px-4 py-2 border border-gray-300 shadow-sm text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50">
                    <svg class="-ml-1 mr-2 h-5 w-5 text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                    </svg>
                    <?= t('common.print') ?>
                </button>
                <?php if ($_SESSION['user_group'] === 'Admin'): ?>
                <button type="button" onclick="openDeleteModal()" class="inline-flex items-center px-4 py-2 border border-red-300 shadow-sm text-sm font-medium rounded-md text-red-700 bg-white hover:bg-red-50">
                    <svg class="-ml-1 mr-2 h-5 w-5 text-red-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                    </svg>
                    <?= t('common.delete') ?>
                </button>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php
    $presetAccessories = ['Power Adapter', 'External Storage', 'Keyboard', 'Mouse', 'Monitor', 'Printer'];
    $storedAccessories = json_decode($workOrder['accessories'] ?? '[]', true);
    if (!is_array($storedAccessories)) {
        $storedAccessories = [];
    }
    $storedAccessories = array_values(array_filter(array_map('trim', $storedAccessories)));
    $selectedAccessories = array_values(array_filter($storedAccessories, function ($item) use ($presetAccessories) {
        return in_array($item, $presetAccessories, true);
    }));
    $customAccessory = '';
    foreach ($storedAccessories as $accessory) {
        if (!in_array($accessory, $presetAccessories, true)) {
            $customAccessory = $accessory;
            break;
        }
    }
    $hasAccessories = !empty($storedAccessories);
    $showDeviceEdit = !empty($editDevice);
    ?>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Work Order Details -->
        <div class="lg:col-span-2">
            <div class="bg-white shadow rounded-lg">
                <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between">
                    <h2 class="text-lg font-medium text-gray-900"><?= t('wo.details') ?></h2>
                    <?php if ($canEdit): ?>
                    <button type="button"
                            id="deviceEditButton"
                            onclick="openDeviceEdit()"
                            class="<?= $showDeviceEdit ? 'hidden ' : '' ?>inline-flex items-center px-3 py-1.5 border border-gray-300 shadow-sm text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary-500">
                        <svg class="-ml-0.5 mr-2 h-4 w-4 text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                        </svg>
                        <?= t('wo.edit_device') ?>
                    </button>
                    <?php endif; ?>
                </div>
                <div class="px-6 py-4">
                    <dl class="grid grid-cols-1 gap-x-4 gap-y-4 sm:grid-cols-2">
                        <div>
                            <dt class="text-sm font-medium text-gray-500"><?= t('wo.date_opened') ?></dt>
                            <dd class="mt-1 text-sm text-gray-900"><?= ldate($workOrder['created_at'], 'M j, Y g:i A') ?></dd>
                        </div>
                        <?php if (($workOrder['status'] === 'Closed' || $workOrder['status'] === 'Picked Up') && !empty($workOrder['closed_at'])): ?>
                        <div>
                            <dt class="text-sm font-medium text-gray-500"><?= t('wo.date_closed') ?></dt>
                            <dd class="mt-1 text-sm text-gray-900"><?= ldate($workOrder['closed_at'], 'M j, Y g:i A') ?></dd>
                        </div>
                        <?php endif; ?>
                    </dl>

                    <div id="deviceDetailsView" class="<?= $showDeviceEdit ? 'hidden ' : '' ?>mt-4 border-t border-gray-100 pt-4">
                        <dl class="grid grid-cols-1 gap-x-4 gap-y-4 sm:grid-cols-2">
                            <div>
                                <dt class="text-sm font-medium text-gray-500"><?= t('wo.computer') ?></dt>
                                <dd class="mt-1 text-sm text-gray-900"><?= htmlspecialchars($workOrder['computer'] ?? '') ?></dd>
                            </div>
                            <div>
                                <dt class="text-sm font-medium text-gray-500"><?= t('wo.device_model') ?></dt>
                                <dd class="mt-1 text-sm text-gray-900"><?= $workOrder['model'] ? htmlspecialchars($workOrder['model']) : '—' ?></dd>
                            </div>
                            <?php if (!empty($workOrder['serial_number'])): ?>
                            <div>
                                <dt class="text-sm font-medium text-gray-500"><?= t('wo.serial') ?></dt>
                                <dd class="mt-1 text-sm text-gray-900"><?= htmlspecialchars($workOrder['serial_number']) ?></dd>
                            </div>
                            <?php endif; ?>
                            <?php if (!empty($workOrder['imei'])): ?>
                            <div>
                                <dt class="text-sm font-medium text-gray-500"><?= t('wo.imei') ?></dt>
                                <dd class="mt-1 text-sm text-gray-900"><?= htmlspecialchars($workOrder['imei']) ?></dd>
                            </div>
                            <?php endif; ?>
                            <?php if (!empty($workOrder['remarks'])): ?>
                            <div class="sm:col-span-2">
                                <dt class="text-sm font-medium text-gray-500"><?= t('wo.remarks') ?></dt>
                                <dd class="mt-1 text-sm text-gray-900 whitespace-pre-wrap"><?= nl2br(htmlspecialchars($workOrder['remarks'])) ?></dd>
                            </div>
                            <?php endif; ?>
                            <?php if ($hasAccessories): ?>
                            <div class="sm:col-span-2">
                                <dt class="text-sm font-medium text-gray-500"><?= t('wo.accessories') ?></dt>
                                <dd class="mt-1 text-sm text-gray-900">
                                    <div class="flex flex-wrap gap-2">
                                    <?php foreach ($storedAccessories as $accessory): ?>
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-800"><?= htmlspecialchars(tlabel('accessory', trim($accessory))) ?></span>
                                    <?php endforeach; ?>
                                    </div>
                                </dd>
                            </div>
                            <?php endif; ?>
                        </dl>
                    </div>

                    <?php if ($canEdit): ?>
                    <div id="deviceDetailsEdit" class="<?= $showDeviceEdit ? '' : 'hidden ' ?>mt-4 border-t border-gray-100 pt-4">
                        <form method="POST" class="space-y-4">
                            <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                            <input type="hidden" name="update_section" value="device">

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label for="device_computer" class="block text-sm font-medium text-gray-700"><?= t('wo.computer') ?> *</label>
                                    <input type="text"
                                           name="computer"
                                           id="device_computer"
                                           required
                                           value="<?= htmlspecialchars($workOrder['computer'] ?? '') ?>"
                                           class="mt-1 block w-full px-4 py-3 border-2 border-gray-300 rounded-md shadow-sm focus:ring-primary-500 focus:border-primary-500 sm:text-sm bg-white"
                                           placeholder="<?= htmlspecialchars(t('wo.computer_ph')) ?>">
                                </div>
                                <div>
                                    <label for="device_model" class="block text-sm font-medium text-gray-700"><?= t('wo.model') ?></label>
                                    <input type="text"
                                           name="model"
                                           id="device_model"
                                           value="<?= htmlspecialchars($workOrder['model'] ?? '') ?>"
                                           class="mt-1 block w-full px-4 py-3 border-2 border-gray-300 rounded-md shadow-sm focus:ring-primary-500 focus:border-primary-500 sm:text-sm bg-white">
                                </div>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label for="device_serial_number" class="block text-sm font-medium text-gray-700"><?= t('wo.serial') ?></label>
                                    <input type="text"
                                           name="serial_number"
                                           id="device_serial_number"
                                           value="<?= htmlspecialchars($workOrder['serial_number'] ?? '') ?>"
                                           class="mt-1 block w-full px-4 py-3 border-2 border-gray-300 rounded-md shadow-sm focus:ring-primary-500 focus:border-primary-500 sm:text-sm bg-white">
                                </div>
                                <div>
                                    <label for="device_imei" class="block text-sm font-medium text-gray-700"><?= t('wo.imei') ?></label>
                                    <input type="text"
                                           name="imei"
                                           id="device_imei"
                                           value="<?= htmlspecialchars($workOrder['imei'] ?? '') ?>"
                                           class="mt-1 block w-full px-4 py-3 border-2 border-gray-300 rounded-md shadow-sm focus:ring-primary-500 focus:border-primary-500 sm:text-sm bg-white">
                                </div>
                            </div>

                            <div>
                                <label for="device_remarks" class="block text-sm font-medium text-gray-700"><?= t('wo.remarks') ?></label>
                                <textarea name="remarks"
                                          id="device_remarks"
                                          rows="3"
                                          class="mt-1 block w-full px-4 py-3 border-2 border-gray-300 rounded-md shadow-sm focus:ring-primary-500 focus:border-primary-500 sm:text-sm bg-white"
                                          placeholder="<?= htmlspecialchars(t('wo.remarks_ph')) ?>"><?= htmlspecialchars($workOrder['remarks'] ?? '') ?></textarea>
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2"><?= t('wo.accessories') ?></label>
                                <div class="grid grid-cols-2 md:grid-cols-3 gap-2">
                                    <?php foreach ($presetAccessories as $accessory): ?>
                                    <label class="flex items-center">
                                        <input type="checkbox"
                                               name="accessories[]"
                                               value="<?= $accessory ?>"
                                               <?= in_array($accessory, $selectedAccessories, true) ? 'checked' : '' ?>
                                               class="rounded border-gray-300 text-primary-600 focus:ring-primary-500">
                                        <span class="ml-2 text-sm text-gray-700"><?= tlabel('accessory', $accessory) ?></span>
                                    </label>
                                    <?php endforeach; ?>
                                </div>
                                <div class="mt-2">
                                    <input type="text"
                                           name="accessories[]"
                                           value="<?= htmlspecialchars($customAccessory) ?>"
                                           placeholder="<?= htmlspecialchars(t('wo.other')) ?>"
                                           class="block w-full px-4 py-3 border-2 border-gray-300 rounded-md shadow-sm focus:ring-primary-500 focus:border-primary-500 sm:text-sm bg-white">
                                </div>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label for="device_username" class="block text-sm font-medium text-gray-700"><?= t('wo.username') ?></label>
                                    <input type="text"
                                           name="username"
                                           id="device_username"
                                           value="<?= htmlspecialchars($workOrder['username'] ?? '') ?>"
                                           class="mt-1 block w-full px-4 py-3 border-2 border-gray-300 rounded-md shadow-sm focus:ring-primary-500 focus:border-primary-500 sm:text-sm bg-white">
                                </div>
                                <div>
                                    <label for="device_password" class="block text-sm font-medium text-gray-700"><?= t('wo.password') ?></label>
                                    <input type="text"
                                           name="password"
                                           id="device_password"
                                           value="<?= htmlspecialchars($workOrder['password'] ?? '') ?>"
                                           class="mt-1 block w-full px-4 py-3 border-2 border-gray-300 rounded-md shadow-sm focus:ring-primary-500 focus:border-primary-500 sm:text-sm bg-white">
                                </div>
                            </div>

                            <div class="flex items-center gap-3 pt-2">
                                <button type="submit" class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-primary-600 hover:bg-primary-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary-500">
                                    <?= t('wo.save_device') ?>
                                </button>
                                <button type="button" onclick="closeDeviceEdit()" class="inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50">
                                    <?= t('common.cancel') ?>
                                </button>
                            </div>
                        </form>
                    </div>
                    <?php else: ?>
                    <div class="mt-4 border-t border-gray-100 pt-4">
                        <dl class="grid grid-cols-1 gap-x-4 gap-y-4 sm:grid-cols-2">
                            <div>
                                <dt class="text-sm font-medium text-gray-500"><?= t('wo.computer') ?></dt>
                                <dd class="mt-1 text-sm text-gray-900"><?= htmlspecialchars($workOrder['computer'] ?? '') ?></dd>
                            </div>
                            <?php if (!empty($workOrder['model'])): ?>
                            <div>
                                <dt class="text-sm font-medium text-gray-500"><?= t('wo.device_model') ?></dt>
                                <dd class="mt-1 text-sm text-gray-900"><?= htmlspecialchars($workOrder['model']) ?></dd>
                            </div>
                            <?php endif; ?>
                            <?php if ($workOrder['serial_number']): ?>
                            <div>
                                <dt class="text-sm font-medium text-gray-500"><?= t('wo.serial') ?></dt>
                                <dd class="mt-1 text-sm text-gray-900"><?= htmlspecialchars($workOrder['serial_number']) ?></dd>
                            </div>
                            <?php endif; ?>
                            <?php if (!empty($workOrder['imei'])): ?>
                            <div>
                                <dt class="text-sm font-medium text-gray-500"><?= t('wo.imei') ?></dt>
                                <dd class="mt-1 text-sm text-gray-900"><?= htmlspecialchars($workOrder['imei']) ?></dd>
                            </div>
                            <?php endif; ?>
                            <?php if (!empty($workOrder['remarks'])): ?>
                            <div class="sm:col-span-2">
                                <dt class="text-sm font-medium text-gray-500"><?= t('wo.remarks') ?></dt>
                                <dd class="mt-1 text-sm text-gray-900 whitespace-pre-wrap"><?= nl2br(htmlspecialchars($workOrder['remarks'])) ?></dd>
                            </div>
                            <?php endif; ?>
                            <?php if ($hasAccessories): ?>
                            <div class="sm:col-span-2">
                                <dt class="text-sm font-medium text-gray-500"><?= t('wo.accessories') ?></dt>
                                <dd class="mt-1 text-sm text-gray-900">
                                    <div class="flex flex-wrap gap-2">
                                    <?php foreach ($storedAccessories as $accessory): ?>
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-800"><?= htmlspecialchars(tlabel('accessory', trim($accessory))) ?></span>
                                    <?php endforeach; ?>
                                    </div>
                                </dd>
                            </div>
                            <?php endif; ?>
                        </dl>
                    </div>
                    <?php endif; ?>

                    <dl class="grid grid-cols-1 gap-x-4 gap-y-4 sm:grid-cols-2 mt-4 border-t border-gray-100 pt-4">
                        <div id="workOrderAssignedTo"<?= $workOrder['technician_display_name'] ? '' : ' class="hidden"' ?>>
                            <dt class="text-sm font-medium text-gray-500"><?= t('wo.assigned_to') ?></dt>
                            <dd class="mt-1 text-sm text-gray-900"><?= htmlspecialchars($workOrder['technician_display_name'] ?? '') ?></dd>
                        </div>
                        <?php if (($_SESSION['user_group'] !== 'Limited') && ($workOrder['username'] || $workOrder['password'])): ?>
                        <div>
                            <dt class="text-sm font-medium text-gray-500"><?= t('wo.login_info') ?></dt>
                            <dd class="mt-1">
                                <button type="button" onclick="openLoginModal()" class="inline-flex items-center px-3 py-1 border border-gray-300 shadow-sm text-xs font-medium rounded text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary-500">
                                    <svg class="-ml-0.5 mr-2 h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                    </svg>
                                    <?= t('wo.view_login') ?>
                                </button>
                            </dd>
                        </div>
                        <?php endif; ?>
                    </dl>
                </div>
            </div>
        </div>
        <!-- Customer Information -->
        <div>
            <div class="bg-white shadow rounded-lg">
                <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between">
                    <h2 class="text-lg font-medium text-gray-900"><?= t('wo.customer_info') ?></h2>
                    <a href="<?= BASE_URL ?>/customers/view/<?= $workOrder['customer_id'] ?>" class="text-sm font-medium text-primary-600 hover:text-primary-500"><?= t('wo.view_customer') ?></a>
                </div>
                <div class="px-6 py-4">
                    <?php
                    $customerCopyRows = [
                        ['value' => $workOrder['customer_name'] ?? '', 'class' => 'text-lg font-semibold text-gray-900', 'label' => t('js.copy_name')],
                    ];
                    if (!empty($workOrder['customer_company'])) {
                        $customerCopyRows[] = ['value' => $workOrder['customer_company'], 'class' => 'text-sm text-gray-600', 'label' => t('js.copy_company')];
                    }
                    if (!empty($workOrder['customer_phone'])) {
                        $customerCopyRows[] = ['value' => $workOrder['customer_phone'], 'class' => 'text-base font-medium text-gray-900', 'label' => t('js.copy_phone')];
                    }
                    if (!empty($workOrder['customer_email'])) {
                        $customerCopyRows[] = ['value' => $workOrder['customer_email'], 'class' => 'text-sm text-gray-600 break-words', 'label' => t('js.copy_email')];
                    }
                    ?>
                    <div class="space-y-2">
                        <?php foreach ($customerCopyRows as $row): ?>
                        <div class="flex items-center gap-1 min-w-0">
                            <div class="<?= $row['class'] ?> select-text min-w-0"><?= htmlspecialchars($row['value']) ?></div>
                            <button type="button" onclick="copyCustomerDetail(this, <?= htmlspecialchars(json_encode($row['value']), ENT_QUOTES) ?>)" title="<?= htmlspecialchars($row['label']) ?>" aria-label="<?= htmlspecialchars($row['label']) ?>" class="shrink-0 inline-flex items-center justify-center h-6 w-6 rounded-md text-gray-400 hover:text-primary-600 hover:bg-gray-100 focus:outline-none focus:ring-2 focus:ring-primary-500">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" />
                                </svg>
                            </button>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <?php Hooks::doAction('work_order.view.after_customer_info', $workOrder ?? [], [
                'canEdit' => $canEdit ?? false,
                'csrf_token' => $csrf_token ?? '',
            ]); ?>
        </div>
    </div>
        
            
    <!-- Work Order Contents -->
    <?php if ($_SESSION['user_group'] !== 'Limited'): ?>
        <div class="grid grid-cols-1 gap-6">
            <div class="mt-6 bg-white shadow rounded-lg">
                <div class="px-4 py-5">
                    <h3 class="text-lg font-medium text-gray-900 mb-4"><?= t('wo.contents') ?></h3>
                    <form method="POST" id="workOrderContentsForm" enctype="multipart/form-data">
                        <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                        <input type="hidden" name="MAX_FILE_SIZE" value="<?= (int) $attachmentMaxBytes ?>">
                        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-4">
                            <div>
                                <label for="status" class="block text-sm font-medium text-gray-700"><?= t('common.status') ?></label>
                                <select id="status" name="status" class="mt-1 block w-full px-4 py-3 border-2 border-gray-300 rounded-md shadow-sm focus:ring-primary-500 focus:border-primary-500 sm:text-sm bg-white">
                                    <option value="Open" <?= $workOrder['status'] === 'Open' ? 'selected' : '' ?>><?= t('status.Open') ?></option>
                                    <option value="In Progress" <?= $workOrder['status'] === 'In Progress' ? 'selected' : '' ?>><?= t('status.In Progress') ?></option>
                                    <option value="Awaiting Parts" <?= $workOrder['status'] === 'Awaiting Parts' ? 'selected' : '' ?>><?= t('status.Awaiting Parts') ?></option>
                                    <option value="Closed" <?= $workOrder['status'] === 'Closed' ? 'selected' : '' ?>><?= t('status.Closed') ?></option>
                                    <option value="Picked Up" <?= $workOrder['status'] === 'Picked Up' ? 'selected' : '' ?>><?= t('status.Picked Up') ?></option>
                                </select>
                            </div>

                            <div>
                                <label for="priority" class="block text-sm font-medium text-gray-700"><?= t('common.priority') ?></label>
                                <select id="priority" name="priority" class="mt-1 block w-full px-4 py-3 border-2 border-gray-300 rounded-md shadow-sm focus:ring-primary-500 focus:border-primary-500 sm:text-sm bg-white">
                                    <option value="Standard" <?= $workOrder['priority'] === 'Standard' ? 'selected' : '' ?>><?= t('priority.Standard') ?></option>
                                    <option value="Priority" <?= $workOrder['priority'] === 'Priority' ? 'selected' : '' ?>><?= t('priority.Priority') ?></option>
                                </select>
                            </div>

                            <div>
                                <label for="assigned_to" class="block text-sm font-medium text-gray-700"><?= t('wo.assigned_to') ?></label>
                                <select id="assigned_to" name="assigned_to" class="mt-1 block w-full px-4 py-3 border-2 border-gray-300 rounded-md shadow-sm focus:ring-primary-500 focus:border-primary-500 sm:text-sm bg-white">
                                    <option value=""><?= t('common.unassigned') ?></option>
                                    <?php foreach ($technicians as $tech): ?>
                                        <option value="<?= $tech['id'] ?>" <?= $workOrder['assigned_to'] == $tech['id'] ? 'selected' : '' ?>>
                                            <?= !empty($tech['name']) ? htmlspecialchars($tech['name']) : htmlspecialchars($tech['username']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="space-y-4">
                            <div>
                                <label for="description" class="block text-sm font-medium text-gray-700"><?= t('wo.description') ?></label>
                                <textarea id="description" name="description" rows="5" class="mt-1 block w-full px-4 py-3 border-2 border-gray-300 rounded-md shadow-sm focus:ring-primary-500 focus:border-primary-500 sm:text-sm bg-white"><?= htmlspecialchars($workOrder['description']) ?></textarea>
                                <?php Hooks::doAction('work_order.description.after', $workOrder ?? [], 'view'); ?>
                            </div>

                            <div>
                                <label for="resolution" class="block text-sm font-medium text-gray-700"><?= t('wo.resolution') ?></label>
                                <textarea id="resolution" name="resolution" rows="5" class="mt-1 block w-full px-4 py-3 border-2 border-gray-300 rounded-md shadow-sm focus:ring-primary-500 focus:border-primary-500 sm:text-sm bg-white"><?= htmlspecialchars($workOrder['resolution'] ?? '') ?></textarea>
                            </div>

                            <div>
                                <label for="notes" class="block text-sm font-medium text-gray-700"><?= t('wo.notes') ?></label>
                                <textarea id="notes" name="notes" rows="5" class="mt-1 block w-full px-4 py-3 border-2 border-gray-300 rounded-md shadow-sm focus:ring-primary-500 focus:border-primary-500 sm:text-sm bg-white"><?= htmlspecialchars($workOrder['notes'] ?? '') ?></textarea>
                            </div>

                            <?php $mailSource = $workOrder; $mailEditable = true; include __DIR__ . '/_mail_delivery.php'; ?>

                            <div class="pt-4 flex flex-wrap items-center gap-3">
                                <button type="submit" class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-primary-600 hover:bg-primary-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary-500">
                                    <?= t('wo.update') ?>
                                </button>
                                <p class="text-sm text-gray-500"><?= t('wo.update_also') ?></p>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    <?php else: ?>
        <div class="grid grid-cols-1 gap-6">
            <div class="mt-6 bg-white shadow rounded-lg">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h2 class="text-lg font-medium text-gray-900"><?= t('wo.contents') ?></h2>
                </div>
                <div class="px-6 py-4">
                    <div class="sm:col-span-2 mb-4">
                        <dt class="text-sm font-medium text-gray-500"><?= t('wo.description') ?></dt>
                        <dd class="mt-1 text-sm text-gray-900"><?= nl2br(htmlspecialchars($workOrder['description'])) ?></dd>
                        <?php Hooks::doAction('work_order.description.after', $workOrder ?? [], 'view'); ?>
                    </div>
                    <?php if ($workOrder['resolution']): ?>
                    <div class="sm:col-span-2 mb-4">
                        <dt class="text-sm font-medium text-gray-500"><?= t('wo.resolution') ?></dt>
                        <dd class="mt-1 text-sm text-gray-900"><?= nl2br(htmlspecialchars($workOrder['resolution'])) ?></dd>
                    </div>
                    <?php endif; ?>
                    <?php if ($workOrder['notes']): ?>
                    <div class="sm:col-span-2">
                        <dt class="text-sm font-medium text-gray-500"><?= t('wo.notes') ?></dt>
                        <dd class="mt-1 text-sm text-gray-900"><?= nl2br(htmlspecialchars($workOrder['notes'])) ?></dd>
                    </div>
                    <?php endif; ?>
                    <?php $mailSource = $workOrder; $mailEditable = false; include __DIR__ . '/_mail_delivery.php'; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>
    
    <?php Hooks::doAction('work_order.view.before_attachments', $workOrder ?? [], [
        'canEdit' => $canEdit ?? false,
        'csrf_token' => $csrf_token ?? '',
    ]); ?>

    <!-- Attachments -->
    <div class="grid grid-cols-1 gap-6">
        <div class="mt-6 bg-white shadow rounded-lg">
            <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between">
                <h2 class="text-lg font-medium text-gray-900"><?= t('wo.attachments') ?></h2>
                <?php if ($canEdit): ?>
                    <button type="button" onclick="openAddAttachmentModal()" class="inline-flex items-center px-3 py-1.5 border border-transparent text-sm font-medium rounded-md text-white bg-primary-600 hover:bg-primary-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary-500">
                        <?= t('wo.add_attachment') ?>
                    </button>
                <?php endif; ?>
            </div>
            <?php if ($canEdit): ?>
                <p id="pendingAttachmentNote" class="hidden px-6 pt-4 text-sm text-primary-700"></p>
            <?php endif; ?>
            <div class="px-6 py-4">
                <?php if (!empty($attachments)): ?>
                    <div class="space-y-4">
                        <?php foreach ($attachments as $attachment): ?>
                            <div class="border border-gray-200 rounded-md p-4">
                                <div class="flex items-start gap-4">
                                    <?php
                                        $previewType = $attachmentModel->previewType($attachment);
                                        $attachmentUrl = BASE_URL . '/work-orders/attachments/' . $attachment['id'] . '/download';
                                        $attachmentNameJson = htmlspecialchars(json_encode($attachment['original_filename']), ENT_QUOTES);
                                    ?>
                                    <?php if ($previewType === 'image'): ?>
                                        <button type="button" onclick="openAttachmentLightbox('<?= $attachmentUrl ?>', <?= $attachmentNameJson ?>, 'image')" class="flex-shrink-0">
                                            <img src="<?= $attachmentUrl ?>" alt="<?= htmlspecialchars($attachment['original_filename']) ?>" class="h-16 w-16 object-cover rounded border border-gray-200">
                                        </button>
                                    <?php elseif ($previewType !== ''): ?>
                                        <button type="button" onclick="openAttachmentLightbox('<?= $attachmentUrl ?>', <?= $attachmentNameJson ?>, '<?= $previewType ?>')" class="flex-shrink-0 h-16 w-16 rounded border border-gray-200 bg-gray-50 flex items-center justify-center text-gray-400 hover:bg-gray-100">
                                            <svg class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
                                            </svg>
                                        </button>
                                    <?php else: ?>
                                        <div class="flex-shrink-0 h-16 w-16 rounded border border-gray-200 bg-gray-50 flex items-center justify-center text-gray-400">
                                            <svg class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
                                            </svg>
                                        </div>
                                    <?php endif; ?>
                                    <div class="flex-1 min-w-0">
                                        <p class="text-sm font-medium text-gray-900"><?= htmlspecialchars($attachment['original_filename']) ?></p>
                                        <p class="text-xs text-gray-500 mt-1"><span class="cursor-default" title="<?= htmlspecialchars($attachmentModel->locationLabel($attachment)) ?>"><?= htmlspecialchars($attachmentModel->formatSize($attachment['file_size'] ?? 0)) ?></span></p>
                                        <?php if (!empty($attachment['description'])): ?>
                                            <p class="text-sm text-gray-700 mt-2 whitespace-pre-wrap"><?= nl2br(htmlspecialchars($attachment['description'])) ?></p>
                                        <?php endif; ?>
                                    </div>
                                    <div class="relative flex-shrink-0" data-attachment-menu>
                                        <button type="button" onclick="toggleAttachmentMenu(event, this)" class="inline-flex items-center px-3 py-1.5 border border-gray-300 shadow-sm text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary-500" aria-haspopup="true" aria-expanded="false">
                                            <?= t('common.actions') ?>
                                            <svg class="-mr-1 ml-2 h-4 w-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                            </svg>
                                        </button>
                                        <div class="hidden origin-top-right absolute right-0 mt-2 w-52 rounded-md shadow-lg bg-white ring-1 ring-black ring-opacity-5 z-20" onclick="event.stopPropagation()">
                                            <div class="py-1">
                                                <a href="<?= BASE_URL ?>/work-orders/attachments/<?= $attachment['id'] ?>/download" download="<?= htmlspecialchars($attachment['original_filename']) ?>" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                                                    <?= t('wo.download_attachment') ?>
                                                </a>
                                                <?php if ($canEdit): ?>
                                                    <button type="button" onclick="openEditAttachmentModal(<?= (int) $attachment['id'] ?>, <?= htmlspecialchars(json_encode($attachment['original_filename']), ENT_QUOTES) ?>, <?= htmlspecialchars(json_encode($attachment['description'] ?? ''), ENT_QUOTES) ?>)" class="block w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                                                        <?= t('wo.edit_description') ?>
                                                    </button>
                                                    <button type="button" onclick="openRemoveAttachmentModal(<?= (int) $attachment['id'] ?>, <?= htmlspecialchars(json_encode($attachment['original_filename']), ENT_QUOTES) ?>)" class="block w-full text-left px-4 py-2 text-sm text-red-700 hover:bg-red-50">
                                                        <?= t('wo.delete_attachment') ?>
                                                    </button>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="text-sm text-gray-500"><?= t('wo.no_attachments') ?></p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-6">
        <!-- Activity Log -->
        <?php if (!empty($workOrderLogs)): ?>
        <div class="mt-6 bg-white shadow rounded-lg">
            <button type="button" onclick="toggleActivityLog()" class="w-full flex items-center justify-between px-6 py-4 border-b border-gray-200 focus:outline-none">
                <h2 class="text-lg font-medium text-gray-900"><?= t('wo.activity') ?></h2>
                <svg id="activityLogChevron" class="h-5 w-5 text-gray-400 transition-transform" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                </svg>
            </button>
            <div id="activityLogBody" class="px-6 py-4 hidden">
                <div class="space-y-3">
                    <?php foreach ($workOrderLogs as $log): ?>
                    <div class="flex items-start space-x-3 py-2 border-b border-gray-100 last:border-b-0">
                        <div class="flex-shrink-0">
                            <span class="h-6 w-6 rounded-full bg-gray-400 flex items-center justify-center">
                                <svg class="h-3 w-3 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </span>
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="flex items-start justify-between">
                                <div class="flex-1">
                                    <?php 
                                    $details = $log['details'] ?? '';
                                    $hasExtraData = strpos($details, '|||OLD:') !== false;
                                    
                                    if ($hasExtraData) {
                                        // Extract the main message (everything before |||OLD:)
                                        $mainDetails = explode('|||OLD:', $details)[0];
                                        echo '<p class="text-sm text-gray-900">' . htmlspecialchars($mainDetails) . '</p>';
                                        
                                        // Add "View Details" button for description/resolution/notes changes
                                        echo '<button type="button" data-change-details="' . htmlspecialchars(base64_encode($details), ENT_QUOTES, 'UTF-8') . '" class="mt-1 text-xs text-primary-600 hover:text-primary-500">' . htmlspecialchars(t('wo.view_details')) . '</button>';
                                    } else {
                                        echo '<p class="text-sm text-gray-900">' . htmlspecialchars($details) . '</p>';
                                    }
                                    ?>
                                    <p class="text-xs text-gray-500 mt-1"><?= t('common.by', ['name' => htmlspecialchars(!empty($log['by_system']) ? t('logs.system') : ($log['user_display_name'] ?? $log['username'] ?? t('common.unknown')))]) ?></p>
                                </div>
                                <div class="flex-shrink-0 ml-4">
                                    <span class="text-xs text-gray-500"><?= ldate($log['created_at'], 'M j, g:i A') ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>

<!-- Change Details Modal -->
<div id="changeModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden z-50">
    <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
        <div class="fixed inset-0 transition-opacity" aria-hidden="true">
            <div class="absolute inset-0 bg-gray-500 opacity-75"></div>
        </div>
        
        <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
        
        <div class="inline-block align-bottom bg-white rounded-lg px-4 pt-5 pb-4 text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-4xl sm:w-full sm:p-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-medium text-gray-900"><?= t('wo.change_details') ?></h3>
                <button type="button" onclick="closeChangeModal()" class="text-gray-400 hover:text-gray-600">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <h4 class="text-sm font-medium text-gray-700 mb-2"><?= t('wo.before') ?></h4>
                    <div class="bg-red-50 border border-red-200 rounded-md p-3">
                        <pre id="beforeContent" class="text-sm text-gray-900 whitespace-pre-wrap font-mono"></pre>
                    </div>
                </div>
                <div>
                    <h4 class="text-sm font-medium text-gray-700 mb-2"><?= t('wo.after') ?></h4>
                    <div class="bg-green-50 border border-green-200 rounded-md p-3">
                        <pre id="afterContent" class="text-sm text-gray-900 whitespace-pre-wrap font-mono"></pre>
                    </div>
                </div>
            </div>
            
            <div class="mt-6 flex justify-end">
                <button type="button" onclick="closeChangeModal()" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-md text-sm font-medium">
                    <?= t('common.close') ?>
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Login Information Modal -->
<div id="loginModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden z-50">
    <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
        <div class="mt-3">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-medium text-gray-900"><?= t('wo.login_info') ?></h3>
                <button type="button" onclick="closeLoginModal()" class="text-gray-400 hover:text-gray-600">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
            <div class="space-y-4">
                <?php if ($_SESSION['user_group'] !== 'Limited' && $workOrder['username']): ?>
                <div>
                    <label class="block text-sm font-medium text-gray-700"><?= t('wo.username') ?></label>
                    <div class="mt-1 flex items-center space-x-2">
                        <input type="text" id="usernameField" value="<?= htmlspecialchars($workOrder['username']) ?>" readonly class="block w-full px-4 py-3 border-2 border-gray-300 rounded-md shadow-sm bg-gray-50 text-sm">
                        <button type="button" onclick="copyToClipboard('usernameField')" class="inline-flex items-center px-2 py-1 border border-gray-300 shadow-sm text-xs font-medium rounded text-gray-700 bg-white hover:bg-gray-50">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" />
                            </svg>
                        </button>
                    </div>
                </div>
                <?php endif; ?>
                <?php if ($_SESSION['user_group'] !== 'Limited' && $workOrder['password']): ?>
                <div>
                    <label class="block text-sm font-medium text-gray-700"><?= t('wo.password') ?></label>
                    <div class="mt-1 flex items-center space-x-2">
                        <input type="password" id="passwordField" value="<?= htmlspecialchars($workOrder['password']) ?>" readonly class="block w-full px-4 py-3 border-2 border-gray-300 rounded-md shadow-sm bg-gray-50 text-sm">
                        <button type="button" onclick="togglePasswordVisibility()" class="inline-flex items-center px-2 py-1 border border-gray-300 shadow-sm text-xs font-medium rounded text-gray-700 bg-white hover:bg-gray-50">
                            <svg id="eyeIcon" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                            </svg>
                        </button>
                        <button type="button" onclick="copyToClipboard('passwordField')" class="inline-flex items-center px-2 py-1 border border-gray-300 shadow-sm text-xs font-medium rounded text-gray-700 bg-white hover:bg-gray-50">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" />
                            </svg>
                        </button>
                    </div>
                </div>
                <?php endif; ?>
                <?php if (($_SESSION['user_group'] === 'Limited') || (!$workOrder['username'] && !$workOrder['password'])): ?>
                <div class="text-center text-gray-500 py-4">
                    <?php if ($_SESSION['user_group'] === 'Limited'): ?>
                        <?= t('wo.login_no_permission') ?>
                    <?php else: ?>
                        <?= t('wo.login_none') ?>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </div>
            <div class="mt-6 flex justify-end">
                <button type="button" onclick="closeLoginModal()" class="bg-primary-600 hover:bg-primary-700 text-white px-4 py-2 rounded-md text-sm font-medium">
                    <?= t('common.close') ?>
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Print Options Modal -->
<?php
$printOptions = $printOptions ?? ['has_disclaimer' => true, 'customer_signature' => true, 'technician_signature' => true];
?>
<div id="printOptionsModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden z-50">
    <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
        <div class="fixed inset-0 transition-opacity" aria-hidden="true">
            <div class="absolute inset-0 bg-gray-500 opacity-75"></div>
        </div>
        <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
        <div class="inline-block align-bottom bg-white rounded-lg px-4 pt-5 pb-4 text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full sm:p-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-medium text-gray-900"><?= t('wo.print_options_title') ?></h3>
                <button type="button" onclick="closePrintOptionsModal()" class="text-gray-400 hover:text-gray-600">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <?php if ($printOptions['has_disclaimer']): ?>
            <div class="mb-5">
                <h4 class="text-sm font-semibold text-gray-900 mb-2"><?= t('wo.print_options_disclaimer') ?></h4>
                <div class="space-y-2">
                    <div class="flex items-start">
                        <input id="print_with_disclaimer" name="print_disclaimer" type="radio" value="1" class="h-4 w-4 mt-0.5 text-primary-600 focus:ring-primary-500 border-gray-300">
                        <label for="print_with_disclaimer" class="ml-2 block text-sm text-gray-700"><?= t('wo.print_options_with_disclaimer') ?></label>
                    </div>
                    <div class="flex items-start">
                        <input id="print_without_disclaimer" name="print_disclaimer" type="radio" value="0" checked class="h-4 w-4 mt-0.5 text-primary-600 focus:ring-primary-500 border-gray-300">
                        <label for="print_without_disclaimer" class="ml-2 block text-sm text-gray-700"><?= t('wo.print_options_without_disclaimer') ?></label>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <div class="mb-5">
                <h4 class="text-sm font-semibold text-gray-900 mb-2"><?= t('wo.print_options_signatures') ?></h4>
                <div class="space-y-2">
                    <div class="flex items-start">
                        <input id="print_customer_signature_option" type="checkbox" value="1" <?= $printOptions['customer_signature'] ? 'checked' : '' ?> class="h-4 w-4 mt-0.5 text-primary-600 focus:ring-primary-500 border-gray-300 rounded">
                        <label for="print_customer_signature_option" class="ml-2 block text-sm text-gray-700"><?= t('wo.print_options_customer_signature') ?></label>
                    </div>
                    <div class="flex items-start">
                        <input id="print_technician_signature_option" type="checkbox" value="1" <?= $printOptions['technician_signature'] ? 'checked' : '' ?> class="h-4 w-4 mt-0.5 text-primary-600 focus:ring-primary-500 border-gray-300 rounded">
                        <label for="print_technician_signature_option" class="ml-2 block text-sm text-gray-700"><?= t('wo.print_options_technician_signature') ?></label>
                    </div>
                </div>
                <p class="mt-2 text-xs text-gray-500"><?= t('wo.print_options_signatures_help') ?></p>
            </div>

            <div class="mt-5 sm:mt-4 sm:flex sm:flex-row-reverse">
                <button type="button" onclick="submitPrintOptions()" class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-primary-600 text-base font-medium text-white hover:bg-primary-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary-500 sm:ml-3 sm:w-auto sm:text-sm">
                    <?= t('common.print') ?>
                </button>
                <button type="button" onclick="closePrintOptionsModal()" class="mt-3 w-full inline-flex justify-center rounded-md border border-gray-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary-500 sm:mt-0 sm:w-auto sm:text-sm">
                    <?= t('common.cancel') ?>
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<?php if ($_SESSION['user_group'] === 'Admin'): ?>
<div id="deleteModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden z-50">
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
                <div class="mt-3 text-center sm:mt-0 sm:ml-4 sm:text-left">
                    <h3 class="text-lg leading-6 font-medium text-gray-900" id="modal-title">
                        <?= t('wo.delete_title') ?>
                    </h3>
                    <div class="mt-2">
                        <p class="text-sm text-gray-500">
                            <?= t('wo.delete_confirm', ['id' => $workOrder['id']]) ?>
                        </p>
                    </div>
                </div>
            </div>
            <div class="mt-5 sm:mt-4 sm:flex sm:flex-row-reverse">
                <form method="POST" action="<?= BASE_URL ?>/work-orders/delete/<?= $workOrder['id'] ?>" class="inline">
                    <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                    <button type="submit" class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-red-600 text-base font-medium text-white hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-red-500 sm:ml-3 sm:w-auto sm:text-sm">
                        <?= t('wo.delete_title') ?>
                    </button>
                </form>
                <button type="button" onclick="closeDeleteModal()" class="mt-3 w-full inline-flex justify-center rounded-md border border-gray-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 sm:mt-0 sm:w-auto sm:text-sm">
                    <?= t('common.cancel') ?>
                </button>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Add Attachment Modal -->
<?php if ($canEdit): ?>
<div id="addAttachmentModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden z-50">
    <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
        <div class="fixed inset-0 transition-opacity" aria-hidden="true">
            <div class="absolute inset-0 bg-gray-500 opacity-75"></div>
        </div>
        <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
        <div class="inline-block align-bottom bg-white rounded-lg px-4 pt-5 pb-4 text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full sm:p-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-medium text-gray-900"><?= t('wo.add_attachment') ?></h3>
                <button type="button" onclick="closeAddAttachmentModal(true)" class="text-gray-400 hover:text-gray-600">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
            <form method="GET" action="#" data-attachment-upload data-unsaved-ignore onsubmit="return false;">
                <?php if (!($attachmentStorageWritable ?? true)): ?>
                    <p class="mb-4 text-sm text-red-700 bg-red-50 border border-red-200 rounded-md px-3 py-2"><?= t('wo.attachment_storage_not_writable') ?></p>
                <?php endif; ?>
                <div class="space-y-4">
                    <div>
                        <label for="attachment" class="block text-sm font-medium text-gray-700"><?= t('wo.attachment_file') ?></label>
                        <input type="file" name="attachment" id="attachment" form="workOrderContentsForm"<?= ($attachmentStorageWritable ?? true) ? '' : ' disabled' ?> class="mt-1 block w-full text-sm text-gray-700" data-max-bytes="<?= (int) $attachmentMaxBytes ?>" data-allowed="<?= htmlspecialchars(implode(',', $attachmentModel->allowedExtensions())) ?>"<?php if (!$attachmentModel->allowsAllTypes()): ?> accept="<?= htmlspecialchars(implode(',', array_map(function ($ext) { return '.' . $ext; }, $attachmentModel->allowedExtensions()))) ?>"<?php endif; ?>>
                        <p class="mt-1 text-xs text-gray-500">
                            <?= t('wo.attachment_limits', ['size' => htmlspecialchars($attachmentModel->formatSize($attachmentMaxBytes)), 'types' => htmlspecialchars($attachmentAllowedLabel)]) ?>
                        </p>
                        <p class="mt-2 text-sm text-red-600 hidden" data-attachment-error></p>
                    </div>
                    <div>
                        <label for="attachment_description" class="block text-sm font-medium text-gray-700"><?= t('wo.attachment_description') ?></label>
                        <textarea id="attachment_description" name="attachment_description" form="workOrderContentsForm" rows="3"<?= ($attachmentStorageWritable ?? true) ? '' : ' disabled' ?> placeholder="<?= htmlspecialchars(t('wo.attachment_description_ph')) ?>" class="mt-1 block w-full px-4 py-3 border-2 border-gray-300 rounded-md shadow-sm focus:ring-primary-500 focus:border-primary-500 sm:text-sm bg-white"></textarea>
                    </div>
                </div>
                <div class="mt-5 sm:mt-4 sm:flex sm:flex-row-reverse">
                    <button type="button" onclick="confirmPendingAttachment()" class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-primary-600 text-base font-medium text-white hover:bg-primary-700 disabled:opacity-50 disabled:cursor-not-allowed sm:ml-3 sm:w-auto sm:text-sm"<?= ($attachmentStorageWritable ?? true) ? '' : ' disabled' ?>>
                        <?= t('wo.add_attachment') ?>
                    </button>
                    <button type="button" onclick="closeAddAttachmentModal(true)" class="mt-3 w-full inline-flex justify-center rounded-md border border-gray-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 sm:mt-0 sm:w-auto sm:text-sm">
                        <?= t('common.cancel') ?>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Edit Attachment Description Modal -->
<?php if ($canEdit): ?>
<div id="editAttachmentModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden z-50">
    <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
        <div class="fixed inset-0 transition-opacity" aria-hidden="true">
            <div class="absolute inset-0 bg-gray-500 opacity-75"></div>
        </div>
        <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
        <div class="inline-block align-bottom bg-white rounded-lg px-4 pt-5 pb-4 text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full sm:p-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-medium text-gray-900"><?= t('wo.edit_description') ?></h3>
                <button type="button" onclick="closeEditAttachmentModal()" class="text-gray-400 hover:text-gray-600">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
            <p id="editAttachmentFilename" class="text-sm text-gray-500 mb-4"></p>
            <form id="editAttachmentForm" method="POST">
                <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                <label for="edit_attachment_description" class="block text-sm font-medium text-gray-700"><?= t('wo.attachment_description') ?></label>
                <textarea id="edit_attachment_description" name="attachment_description" rows="4" placeholder="<?= htmlspecialchars(t('wo.attachment_description_ph')) ?>" class="mt-1 block w-full px-4 py-3 border-2 border-gray-300 rounded-md shadow-sm focus:ring-primary-500 focus:border-primary-500 sm:text-sm bg-white"></textarea>
                <div class="mt-5 sm:mt-4 sm:flex sm:flex-row-reverse">
                    <button type="submit" class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-primary-600 text-base font-medium text-white hover:bg-primary-700 sm:ml-3 sm:w-auto sm:text-sm">
                        <?= t('wo.save_description') ?>
                    </button>
                    <button type="button" onclick="closeEditAttachmentModal()" class="mt-3 w-full inline-flex justify-center rounded-md border border-gray-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 sm:mt-0 sm:w-auto sm:text-sm">
                        <?= t('common.cancel') ?>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Delete Attachment Modal -->
<?php if ($canEdit): ?>
<div id="removeAttachmentModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden z-50">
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
                <div class="mt-3 text-center sm:mt-0 sm:ml-4 sm:text-left">
                    <h3 class="text-lg leading-6 font-medium text-gray-900"><?= t('wo.delete_attachment') ?></h3>
                    <p class="mt-2 text-sm text-gray-500" id="removeAttachmentMessage"></p>
                </div>
            </div>
            <div class="mt-5 sm:mt-4 sm:flex sm:flex-row-reverse">
                <form id="removeAttachmentForm" method="POST" class="inline">
                    <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                    <button type="submit" class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-red-600 text-base font-medium text-white hover:bg-red-700 sm:ml-3 sm:w-auto sm:text-sm">
                        <?= t('wo.delete_attachment') ?>
                    </button>
                </form>
                <button type="button" onclick="closeRemoveAttachmentModal()" class="mt-3 w-full inline-flex justify-center rounded-md border border-gray-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 sm:mt-0 sm:w-auto sm:text-sm">
                    <?= t('common.cancel') ?>
                </button>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Attachment Preview Lightbox -->
<div id="attachmentLightbox" class="fixed inset-0 bg-black bg-opacity-80 hidden z-50 flex items-center justify-center p-4" onclick="closeAttachmentLightbox()">
    <button type="button" onclick="closeAttachmentLightbox()" class="absolute top-4 right-4 text-white hover:text-gray-300">
        <svg class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
        </svg>
    </button>
    <img id="attachmentLightboxImage" src="" alt="" class="hidden max-h-[calc(100vh-200px)] max-w-full object-contain" onclick="event.stopPropagation()">
    <iframe id="attachmentLightboxPdf" src="" class="hidden w-full h-[calc(100vh-200px)] max-w-4xl bg-white rounded-lg" onclick="event.stopPropagation()"></iframe>
    <pre id="attachmentLightboxText" class="hidden w-full max-w-3xl max-h-[calc(100vh-200px)] overflow-auto bg-white text-gray-900 text-sm p-6 rounded-lg whitespace-pre-wrap" onclick="event.stopPropagation()"></pre>
</div>

<style>
    /* Fields the unsaved changes modal was warning about, until the user goes back to them */
    .unsaved-field {
        border-color: #f97316 !important;
        box-shadow: 0 0 0 1px #f97316;
    }
</style>

<!-- Unsaved changes modal. Last in the page so it stacks above any modal it interrupts. -->
<div id="unsavedChangesModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden z-50">
    <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
        <div class="fixed inset-0 transition-opacity" aria-hidden="true">
            <div class="absolute inset-0 bg-gray-500 opacity-75"></div>
        </div>
        <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
        <div class="inline-block align-bottom bg-white rounded-lg px-4 pt-5 pb-4 text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full sm:p-6">
            <div class="sm:flex sm:items-start">
                <div class="mx-auto flex-shrink-0 flex items-center justify-center h-12 w-12 rounded-full bg-yellow-100 sm:mx-0 sm:h-10 sm:w-10">
                    <svg class="h-6 w-6 text-yellow-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L3.732 16.5c-.77.833.192 2.5 1.732 2.5z" />
                    </svg>
                </div>
                <div class="mt-3 text-center sm:mt-0 sm:ml-4 sm:text-left">
                    <h3 class="text-lg leading-6 font-medium text-gray-900"><?= t('wo.unsaved_title') ?></h3>
                    <p id="unsavedChangesBody" class="mt-2 text-sm text-gray-500"></p>
                </div>
            </div>
            <div class="mt-5 sm:mt-4 sm:flex sm:flex-row-reverse gap-2">
                <button type="button" id="unsavedSaveBtn" class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-primary-600 text-base font-medium text-white hover:bg-primary-700 sm:w-auto sm:text-sm">
                    <?= t('wo.unsaved_save') ?>
                </button>
                <button type="button" id="unsavedDiscardBtn" class="mt-3 sm:mt-0 w-full inline-flex justify-center rounded-md border border-gray-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 sm:w-auto sm:text-sm">
                    <?= t('wo.unsaved_discard') ?>
                </button>
                <button type="button" id="unsavedCancelBtn" class="mt-3 sm:mt-0 w-full inline-flex justify-center rounded-md border border-gray-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 sm:w-auto sm:text-sm">
                    <?= t('common.cancel') ?>
                </button>
            </div>
        </div>
    </div>
</div>

<script>
// Unsaved changes: every POST form on the page (including the ones module sections add) is
// compared against the values it was loaded with. Leaving the page, or submitting one form
// while another has unsaved edits, asks first. Forms that aren't shown, like a closed modal
// or the collapsed device editor, don't count.
const navigateWithUnsavedCheck = (function() {
    const modal = document.getElementById('unsavedChangesModal');
    const body = document.getElementById('unsavedChangesBody');
    const saveButton = document.getElementById('unsavedSaveBtn');
    const BODY_SAVE = <?= json_encode(t('wo.unsaved_body')) ?>;
    const BODY_DISCARD = <?= json_encode(t('wo.unsaved_body_discard')) ?>;
    const UNSAVED_CLASS = 'unsaved-field';

    let pending = null;
    let allowUnload = false;
    let bypassSubmitGuard = false;
    let lastSubmitEvent = null;

    function isFieldDirty(field) {
        if (!field.name || field.disabled) {
            return false;
        }
        switch (field.type) {
            case 'hidden':
            case 'submit':
            case 'button':
            case 'reset':
                return false;
            case 'checkbox':
            case 'radio':
                return field.checked !== field.defaultChecked;
            case 'select-one': {
                // With no selected attribute the first option is the loaded value
                let loaded = field.options.length ? 0 : -1;
                Array.from(field.options).forEach((option, index) => {
                    if (option.defaultSelected) {
                        loaded = index;
                    }
                });
                return field.selectedIndex !== loaded;
            }
            case 'select-multiple':
                return Array.from(field.options).some(option => option.selected !== option.defaultSelected);
            default:
                return field.value !== field.defaultValue;
        }
    }

    function dirtyForms(except) {
        return Array.from(document.querySelectorAll('form')).filter(form =>
            form !== except
            && !form.hasAttribute('data-unsaved-ignore')
            && (form.getAttribute('method') || '').toUpperCase() === 'POST'
            && form.getClientRects().length > 0
            && Array.from(form.elements).some(isFieldDirty)
        );
    }

    function open(action, dirty) {
        // Save only makes sense for one form, and only when leaving; for a submit it would
        // save a different form than the one the user just asked to submit.
        const canSave = action.url && dirty.length === 1;
        pending = { action: action, saveForm: canSave ? dirty[0] : null };
        body.textContent = canSave ? BODY_SAVE : BODY_DISCARD;
        saveButton.classList.toggle('hidden', !canSave);
        // Outline the unsaved fields so they're easy to find after cancelling
        dirty.forEach(form => {
            Array.from(form.elements).filter(isFieldDirty).forEach(field => field.classList.add(UNSAVED_CLASS));
        });
        modal.classList.remove('hidden');
    }

    function close() {
        pending = null;
        modal.classList.add('hidden');
    }

    function navigate(url) {
        allowUnload = true;
        window.location.href = url;
    }

    function proceed(action) {
        if (action.url) {
            navigate(action.url);
            return;
        }
        bypassSubmitGuard = true;
        try {
            action.form.requestSubmit(action.submitter || undefined);
        } finally {
            bypassSubmitGuard = false;
        }
    }

    function navigateWithUnsavedCheck(url) {
        const dirty = dirtyForms(null);
        if (dirty.length === 0) {
            navigate(url);
            return;
        }
        open({ url: url }, dirty);
    }

    saveButton.addEventListener('click', function() {
        const form = pending && pending.saveForm;
        close();
        form?.requestSubmit();
    });

    document.getElementById('unsavedDiscardBtn').addEventListener('click', function() {
        const action = pending && pending.action;
        close();
        if (action) {
            proceed(action);
        }
    });

    document.getElementById('unsavedCancelBtn').addEventListener('click', close);

    // The outline goes away once the user clicks into or changes the field. Saving reloads
    // the page, except auto-save, which clears it itself.
    ['focusin', 'input', 'change'].forEach(type => {
        document.addEventListener(type, function(e) {
            e.target.classList?.remove(UNSAVED_CLASS);
        });
    });

    document.addEventListener('click', function(e) {
        const link = e.target.closest('a[href]');
        if (!link || e.defaultPrevented || e.button !== 0 || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) {
            return;
        }
        if (link.hasAttribute('download') || (link.target && link.target !== '_self')) {
            return;
        }
        const url = new URL(link.href, window.location.href);
        if (url.protocol !== 'http:' && url.protocol !== 'https:') {
            return;
        }
        // A jump within this page doesn't unload it
        if (url.hash && url.href.split('#')[0] === window.location.href.split('#')[0]) {
            return;
        }
        const dirty = dirtyForms(null);
        if (dirty.length === 0) {
            return;
        }
        e.preventDefault();
        open({ url: link.href }, dirty);
    }, true);

    // Capture phase, so the question comes before the form's own checks and confirmations,
    // which run again when the user chooses to continue.
    document.addEventListener('submit', function(e) {
        const form = e.target;
        if (form && form.hasAttribute('data-unsaved-ignore')) {
            return;
        }
        if (!bypassSubmitGuard) {
            const dirty = dirtyForms(form);
            if (dirty.length > 0) {
                e.preventDefault();
                open({ form: form, submitter: e.submitter }, dirty);
                return;
            }
        }
        // Checked in beforeunload, once every handler has had its chance to cancel the submit
        lastSubmitEvent = e;
    }, true);

    window.addEventListener('beforeunload', function(e) {
        if (allowUnload || (lastSubmitEvent && !lastSubmitEvent.defaultPrevented)) {
            return;
        }
        if (dirtyForms(null).length > 0) {
            e.preventDefault();
            e.returnValue = '';
        }
    });

    return navigateWithUnsavedCheck;
})();


<?php if (!empty($autosaveEnabled) && $_SESSION['user_group'] !== 'Limited'): ?>
// Auto-save: when only status, priority, or assigned to changed (description, resolution,
// and notes still match what was loaded), count down and save those three fields in the
// background unless the user clicks the countdown toast to cancel.
(function() {
    const form = document.getElementById('workOrderContentsForm');
    if (!form) {
        return;
    }

    const DURATION_MS = 5000;
    const CIRCUMFERENCE = 2 * Math.PI * 10;
    const SELECT_FIELDS = ['status', 'priority', 'assigned_to'];
    const TEXT_FIELDS = ['description', 'resolution', 'notes'];
    const AUTOSAVING_MESSAGE = <?= json_encode(t('wo.autosaving')) ?>;
    const FAILED_MESSAGE = <?= json_encode(t('wo.autosave_failed')) ?>;

    // Countdown ring shown in the toast beside the message
    const icon = document.createElement('span');
    icon.className = 'relative inline-flex h-6 w-6 shrink-0 items-center justify-center';
    icon.innerHTML = `
        <svg class="absolute inset-0 h-6 w-6 -rotate-90" viewBox="0 0 24 24" aria-hidden="true">
            <circle cx="12" cy="12" r="10" fill="none" stroke="currentColor" stroke-width="2.5" class="text-blue-400"></circle>
            <circle data-autosave-ring cx="12" cy="12" r="10" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" class="text-white"></circle>
        </svg>
        <span data-autosave-seconds class="relative text-[10px] font-semibold tabular-nums"></span>`;
    const ring = icon.querySelector('[data-autosave-ring]');
    const secondsLabel = icon.querySelector('[data-autosave-seconds]');
    const STATUS_BADGE_CLASSES = {
        'Open': 'bg-orange-100 text-orange-800',
        'In Progress': 'bg-yellow-100 text-yellow-800',
        'Awaiting Parts': 'bg-purple-100 text-purple-800',
        'Closed': 'bg-green-100 text-green-800',
        'Picked Up': 'bg-gray-100 text-gray-800'
    };
    const ALL_BADGE_CLASSES = Object.values(STATUS_BADGE_CLASSES).join(' ').split(' ');

    const field = name => form.elements.namedItem(name);
    const baseline = {};
    [...SELECT_FIELDS, ...TEXT_FIELDS].forEach(name => {
        baseline[name] = field(name) ? field(name).value : '';
    });

    ring.style.strokeDasharray = CIRCUMFERENCE;

    // Timers rather than requestAnimationFrame, which pauses in background tabs and would
    // hold the save until the user came back. The ring itself animates with a CSS transition.
    let saveTimer = null;
    let labelTimer = null;
    let startedAt = 0;
    let cancelled = false;
    let saving = false;
    let toast = null;

    const selectsChanged = () => SELECT_FIELDS.some(name => field(name) && field(name).value !== baseline[name]);
    const textChanged = () => TEXT_FIELDS.some(name => field(name) && field(name).value !== baseline[name]);

    function stop() {
        clearTimeout(saveTimer);
        clearInterval(labelTimer);
        saveTimer = null;
        labelTimer = null;
        toast?.remove();
        toast = null;
    }

    function updateLabel() {
        const remaining = Math.max(0, DURATION_MS - (Date.now() - startedAt));
        secondsLabel.textContent = Math.ceil(remaining / 1000);
    }

    function start() {
        stop();
        startedAt = Date.now();
        // Clicking the toast dismisses it (showAlert's own handler) and cancels the save
        toast = showAlert(AUTOSAVING_MESSAGE, 'info', { icon: icon, duration: 0 });
        toast?.addEventListener('click', function() {
            cancelled = true;
            stop();
        });

        ring.style.transition = 'none';
        ring.style.strokeDashoffset = 0;
        ring.getBoundingClientRect();
        ring.style.transition = `stroke-dashoffset ${DURATION_MS}ms linear`;
        ring.style.strokeDashoffset = CIRCUMFERENCE;

        updateLabel();
        labelTimer = setInterval(updateLabel, 200);
        saveTimer = setTimeout(save, DURATION_MS);
    }

    // restart: a select was just changed, so the full countdown starts over
    function evaluate(restart) {
        if (saving) {
            return;
        }
        if (cancelled || textChanged() || !selectsChanged()) {
            stop();
            return;
        }
        if (restart || !saveTimer) {
            start();
        }
    }

    function updatePageDetails(data) {
        const statusBadge = document.getElementById('workOrderStatusBadge');
        if (statusBadge) {
            statusBadge.classList.remove(...ALL_BADGE_CLASSES);
            statusBadge.classList.add(...(STATUS_BADGE_CLASSES[data.status] || 'bg-gray-100 text-gray-800').split(' '));
            statusBadge.textContent = data.status_label;
        }
        document.getElementById('workOrderPriorityBadge')?.classList.toggle('hidden', data.priority !== 'Priority');
        const assigned = document.getElementById('workOrderAssignedTo');
        if (assigned) {
            assigned.querySelector('dd').textContent = data.technician_display_name;
            assigned.classList.toggle('hidden', !data.technician_display_name);
        }
    }

    async function save() {
        stop();
        saving = true;
        const sent = {};
        const body = new FormData();
        body.append('csrf_token', field('csrf_token').value);
        body.append('update_section', 'autosave');
        SELECT_FIELDS.forEach(name => {
            sent[name] = field(name).value;
            body.append(name, sent[name]);
        });

        try {
            const response = await fetch(window.location.href, {
                method: 'POST',
                body: body,
                headers: { 'Accept': 'application/json' },
                credentials: 'same-origin'
            });
            const data = await response.json().catch(() => null);
            if (!response.ok || !data || !data.success) {
                throw new Error((data && data.error) || FAILED_MESSAGE);
            }
            SELECT_FIELDS.forEach(name => {
                baseline[name] = sent[name];
                // The saved choice is now the loaded one, so leaving the page won't warn about it
                Array.from(field(name).options).forEach(option => {
                    option.defaultSelected = option.value === sent[name];
                });
                field(name).classList.remove('unsaved-field');
            });
            updatePageDetails(data);
            showAlert(data.message, 'success');
        } catch (e) {
            // Leave the edited values in place so the user can still save with Update Work Order
            cancelled = true;
            showAlert(e.message || FAILED_MESSAGE, 'error');
        } finally {
            saving = false;
            evaluate(false);
        }
    }

    SELECT_FIELDS.forEach(name => {
        field(name)?.addEventListener('change', function() {
            // A new choice after cancelling starts a fresh countdown
            cancelled = false;
            evaluate(true);
        });
    });

    TEXT_FIELDS.forEach(name => {
        field(name)?.addEventListener('input', () => evaluate(false));
    });

    form.addEventListener('submit', function() {
        cancelled = true;
        stop();
    });
})();
<?php endif; ?>

function openDeviceEdit() {
    document.getElementById('deviceDetailsView')?.classList.add('hidden');
    document.getElementById('deviceDetailsEdit')?.classList.remove('hidden');
    document.getElementById('deviceEditButton')?.classList.add('hidden');
}

function closeDeviceEdit() {
    document.querySelector('#deviceDetailsEdit form')?.reset();
    document.getElementById('deviceDetailsEdit')?.classList.add('hidden');
    document.getElementById('deviceDetailsView')?.classList.remove('hidden');
    document.getElementById('deviceEditButton')?.classList.remove('hidden');
}

function toggleActivityLog() {
    const body = document.getElementById('activityLogBody');
    const chevron = document.getElementById('activityLogChevron');
    body.classList.toggle('hidden');
    chevron.classList.toggle('rotate-180');
}

function openLoginModal() {
    document.getElementById('loginModal').classList.remove('hidden');
}

function closeLoginModal() {
    document.getElementById('loginModal').classList.add('hidden');
}

function togglePasswordVisibility() {
    const passwordField = document.getElementById('passwordField');
    const eyeIcon = document.getElementById('eyeIcon');
    
    if (passwordField.type === 'password') {
        passwordField.type = 'text';
        eyeIcon.innerHTML = `
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.878 9.878L3 3m6.878 6.878L21 21" />
        `;
    } else {
        passwordField.type = 'password';
        eyeIcon.innerHTML = `
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
        `;
    }
}

function copyCustomerDetail(button, text) {
    copyToClipboard(text);
    const icon = button.querySelector('svg');
    if (!icon) {
        return;
    }
    if (!button.dataset.originalIcon) {
        button.dataset.originalIcon = icon.innerHTML;
        button.dataset.originalLabel = button.getAttribute('aria-label') || '';
    }
    button.classList.remove('text-gray-400', 'hover:text-primary-600');
    button.classList.add('text-green-600');
    button.setAttribute('aria-label', <?= json_encode(t('js.copied')) ?>);
    icon.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />';
    window.clearTimeout(button._copyTimer);
    button._copyTimer = window.setTimeout(function () {
        icon.innerHTML = button.dataset.originalIcon;
        button.classList.remove('text-green-600');
        button.classList.add('text-gray-400', 'hover:text-primary-600');
        button.setAttribute('aria-label', button.dataset.originalLabel);
    }, 1500);
}

function copyToClipboard(fieldId) {
    const field = document.getElementById(fieldId);
    field.select();
    field.setSelectionRange(0, 99999); // For mobile devices
    
    try {
        document.execCommand('copy');
        // Show temporary success message
        const button = event.target.closest('button');
        const originalHTML = button.innerHTML;
        button.innerHTML = '<svg class="h-4 w-4 text-green-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>';
        setTimeout(() => {
            button.innerHTML = originalHTML;
        }, 1000);
    } catch (err) {
        console.error('Failed to copy: ', err);
    }
}

// Change modal functions
function openChangeModal(detailsData) {
    try {
        const details = atob(detailsData);
        const parts = details.split('|||');
        
        if (parts.length >= 3) {
            const oldData = parts[1].replace('OLD:', '');
            const newData = parts[2].replace('NEW:', '');
            
            // Decode base64 content
            const beforeContent = atob(oldData);
            const afterContent = atob(newData);
            
            document.getElementById('beforeContent').textContent = beforeContent || <?= json_encode(t('common.empty')) ?>;
            document.getElementById('afterContent').textContent = afterContent || <?= json_encode(t('common.empty')) ?>;
            
            document.getElementById('changeModal').classList.remove('hidden');
        }
    } catch (error) {
        console.error('Error parsing change details:', error);
        showAlert(<?= json_encode(t('js.change_details_error')) ?>, 'error');
    }
}

document.querySelectorAll('[data-change-details]').forEach(function(button) {
    button.addEventListener('click', function() {
        openChangeModal(this.dataset.changeDetails);
    });
});

function closeChangeModal() {
    document.getElementById('changeModal').classList.add('hidden');
}

// Escape closes the attachment menus and lightbox; modals are handled in layout.php
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeAttachmentMenus();
        closeAttachmentLightbox();
    }
});

let attachmentLightboxObjectUrl = null;

async function openAttachmentLightbox(url, filename, type) {
    const modal = document.getElementById('attachmentLightbox');
    const imageEl = document.getElementById('attachmentLightboxImage');
    const pdfEl = document.getElementById('attachmentLightboxPdf');
    const textEl = document.getElementById('attachmentLightboxText');

    imageEl.classList.add('hidden');
    pdfEl.classList.add('hidden');
    textEl.classList.add('hidden');
    imageEl.src = '';
    pdfEl.src = '';
    textEl.textContent = '';
    releaseAttachmentLightboxObjectUrl();

    modal.classList.remove('hidden');

    if (type === 'image') {
        imageEl.src = url;
        imageEl.alt = filename;
        imageEl.classList.remove('hidden');
        return;
    }

    // PDF and text previews are fetched into a blob rather than pointed at the
    // download URL directly: the server sends Content-Disposition: attachment for
    // these mime types, which would make an <iframe src> or fetch-less approach
    // trigger a download instead of rendering inline.
    if (type === 'pdf') {
        pdfEl.classList.remove('hidden');
        try {
            const response = await fetch(url);
            const blob = await response.blob();
            attachmentLightboxObjectUrl = URL.createObjectURL(blob);
            pdfEl.src = attachmentLightboxObjectUrl;
        } catch (e) {
            pdfEl.classList.add('hidden');
        }
        return;
    }

    if (type === 'text') {
        textEl.classList.remove('hidden');
        try {
            const response = await fetch(url);
            textEl.textContent = await response.text();
        } catch (e) {
            textEl.textContent = '';
        }
    }
}

function releaseAttachmentLightboxObjectUrl() {
    if (attachmentLightboxObjectUrl) {
        URL.revokeObjectURL(attachmentLightboxObjectUrl);
        attachmentLightboxObjectUrl = null;
    }
}

function closeAttachmentLightbox() {
    const modal = document.getElementById('attachmentLightbox');
    modal.classList.add('hidden');
    document.getElementById('attachmentLightboxImage').src = '';
    document.getElementById('attachmentLightboxPdf').src = '';
    document.getElementById('attachmentLightboxText').textContent = '';
    releaseAttachmentLightboxObjectUrl();
}

function closeAttachmentMenus() {
    document.querySelectorAll('[data-attachment-menu] > div:last-child').forEach(function(menu) {
        menu.classList.add('hidden');
    });
    document.querySelectorAll('[data-attachment-menu] > button').forEach(function(button) {
        button.setAttribute('aria-expanded', 'false');
    });
}

function toggleAttachmentMenu(event, button) {
    event.stopPropagation();
    const menu = button.nextElementSibling;
    const wasHidden = menu.classList.contains('hidden');
    closeAttachmentMenus();
    if (wasHidden) {
        menu.classList.remove('hidden');
        button.setAttribute('aria-expanded', 'true');
    }
}

document.addEventListener('click', function() {
    closeAttachmentMenus();
});

function openAddAttachmentModal() {
    const modal = document.getElementById('addAttachmentModal');
    if (!modal) {
        return;
    }
    modal.classList.remove('hidden');
}

function closeAddAttachmentModal(discard) {
    const modal = document.getElementById('addAttachmentModal');
    if (discard) {
        const input = document.getElementById('attachment');
        const description = document.getElementById('attachment_description');
        const note = document.getElementById('pendingAttachmentNote');
        if (input) {
            input.value = '';
        }
        if (description) {
            description.value = '';
        }
        if (note) {
            note.textContent = '';
            note.classList.add('hidden');
        }
    }
    if (modal) {
        modal.classList.add('hidden');
    }
}

function confirmPendingAttachment() {
    const modalForm = document.querySelector('#addAttachmentModal form');
    const error = typeof validateAttachmentUpload === 'function' ? validateAttachmentUpload(modalForm) : '';
    if (error) {
        if (typeof showAttachmentUploadError === 'function') {
            showAttachmentUploadError(modalForm, error);
        }
        return;
    }
    const input = document.getElementById('attachment');
    const note = document.getElementById('pendingAttachmentNote');
    if (note && input && input.files && input.files[0]) {
        const template = <?= json_encode(t('wo.attachment_pending')) ?>;
        note.textContent = template.replace('{name}', input.files[0].name);
        note.classList.remove('hidden');
    }
    const modal = document.getElementById('addAttachmentModal');
    if (modal) {
        modal.classList.add('hidden');
    }
}

function openEditAttachmentModal(id, name, description) {
    closeAttachmentMenus();
    const modal = document.getElementById('editAttachmentModal');
    const form = document.getElementById('editAttachmentForm');
    const filename = document.getElementById('editAttachmentFilename');
    const field = document.getElementById('edit_attachment_description');
    if (!modal || !form) {
        return;
    }
    form.action = <?= json_encode(BASE_URL . '/work-orders/attachments/') ?> + id + '/update';
    filename.textContent = name;
    field.defaultValue = description || '';
    field.value = description || '';
    modal.classList.remove('hidden');
    field.focus();
}

function closeEditAttachmentModal() {
    const modal = document.getElementById('editAttachmentModal');
    if (modal) {
        modal.classList.add('hidden');
    }
}

function openRemoveAttachmentModal(id, name) {
    closeAttachmentMenus();

    const modal = document.getElementById('removeAttachmentModal');
    const form = document.getElementById('removeAttachmentForm');
    const message = document.getElementById('removeAttachmentMessage');
    if (!modal || !form) {
        return;
    }
    form.action = <?= json_encode(BASE_URL . '/work-orders/attachments/') ?> + id + '/delete';
    message.textContent = <?= json_encode(t('wo.delete_attachment_confirm')) ?>.replace('{name}', name);
    modal.classList.remove('hidden');
}

function closeRemoveAttachmentModal() {
    const modal = document.getElementById('removeAttachmentModal');
    if (modal) {
        modal.classList.add('hidden');
    }
}

// Print options modal functions
function openPrintOptionsModal() {
    const modal = document.getElementById('printOptionsModal');
    if (modal) {
        modal.classList.remove('hidden');
    }
}

function closePrintOptionsModal() {
    const modal = document.getElementById('printOptionsModal');
    if (modal) {
        modal.classList.add('hidden');
    }
}

function submitPrintOptions() {
    const withDisclaimer = document.getElementById('print_without_disclaimer');
    const params = new URLSearchParams();
    params.set('disclaimer', withDisclaimer && withDisclaimer.checked ? '0' : '1');
    params.set('customer_signature', document.getElementById('print_customer_signature_option').checked ? '1' : '0');
    params.set('technician_signature', document.getElementById('print_technician_signature_option').checked ? '1' : '0');

    closePrintOptionsModal();
    navigateWithUnsavedCheck(<?= json_encode(BASE_URL . '/work-orders/print/' . $workOrder['id']) ?> + '?' + params.toString());
}

// Delete modal functions
function openDeleteModal() {
    document.getElementById('deleteModal').classList.remove('hidden');
}

function closeDeleteModal() {
    document.getElementById('deleteModal').classList.add('hidden');
}

</script>

<?php 
$content = ob_get_clean();
include ROOT_PATH . '/views/layout.php';
?>