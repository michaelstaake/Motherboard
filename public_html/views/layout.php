<!DOCTYPE html>
<html lang="<?= htmlspecialchars($locale ?? I18n::getInstance()->getLocale()) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php
        // Ensures a CSRF token is always available for page-level AJAX calls, even on pages
        // whose controller doesn't render a form (mirrors Controller::generateCSRF()).
        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
    ?>
    <meta name="csrf-token" content="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
    <title><?= htmlspecialchars($title ?? ($companyName ?? APP_NAME), ENT_QUOTES, 'UTF-8') ?></title>
    <?php
        // Default favicon: first letter of the company name, white on the primary button blue.
        $faviconLetter = mb_strtoupper(mb_substr(trim($companyName ?? APP_NAME), 0, 1, 'UTF-8'), 'UTF-8');
        $faviconSvg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64">'
            . '<rect width="64" height="64" rx="12" fill="#2563eb"/>'
            . '<text x="32" y="33" text-anchor="middle" dominant-baseline="central" fill="#fff" '
            . 'font-family="Arial, Helvetica, sans-serif" font-size="40" font-weight="700">'
            . htmlspecialchars($faviconLetter, ENT_XML1, 'UTF-8') . '</text></svg>';
    ?>
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<?= htmlspecialchars(rawurlencode($faviconSvg), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="stylesheet" href="<?= htmlspecialchars(BASE_URL) ?>/assets/app.css">
    <script>
        /**
         * Phone Number Validation and Formatting
         * Handles different phone number formats based on system settings
         */
        class PhoneValidator {
            constructor() {
                this.format = 'default'; // Will be set by the application
                this.patterns = {
                    default: /^\d{7,}$/, // At least 7 digits
                    usa_format_a: /^\(\d{3}\) \d{3}-\d{4}$/, // (555) 555-5555
                    usa_format_b: /^\d{3}-\d{3}-\d{4}$/ // 555-555-5555
                };
                this.formatters = {
                    usa_format_a: this.formatUSAA.bind(this),
                    usa_format_b: this.formatUSAB.bind(this)
                };
            }

            setFormat(format) {
                this.format = format;
            }

            /**
             * Format phone number for USA Format A: (555) 555-5555
             */
            formatUSAA(value) {
                // Remove all non-digit characters
                const digits = value.replace(/\D/g, '');
                
                if (digits.length === 0) return '';
                if (digits.length <= 3) return `(${digits}`;
                if (digits.length <= 6) return `(${digits.slice(0, 3)}) ${digits.slice(3)}`;
                return `(${digits.slice(0, 3)}) ${digits.slice(3, 6)}-${digits.slice(6, 10)}`;
            }

            /**
             * Format phone number for USA Format B: 555-555-5555
             */
            formatUSAB(value) {
                // Remove all non-digit characters
                const digits = value.replace(/\D/g, '');
                
                if (digits.length === 0) return '';
                if (digits.length <= 3) return digits;
                if (digits.length <= 6) return `${digits.slice(0, 3)}-${digits.slice(3)}`;
                return `${digits.slice(0, 3)}-${digits.slice(3, 6)}-${digits.slice(6, 10)}`;
            }

            /**
             * Format input as user types
             */
            formatInput(value) {
                if (this.format === 'default') {
                    return value; // No formatting for default
                }
                
                if (this.formatters[this.format]) {
                    return this.formatters[this.format](value);
                }
                
                return value;
            }

            /**
             * Format existing phone number to current format
             * This is used to reformat existing data when the page loads
             */
            formatExistingNumber(value) {
                if (!value || this.format === 'default') {
                    return value; // No formatting for default or empty values
                }
                
                // Extract digits only
                const digits = value.replace(/\D/g, '');
                
                // Only format if we have exactly 10 digits (US phone number)
                if (digits.length === 10) {
                    if (this.formatters[this.format]) {
                        return this.formatters[this.format](digits);
                    }
                }
                
                // Return original value if we can't format it properly
                return value;
            }

            /**
             * Validate phone number against current format
             */
            validate(value) {
                if (!value) return { valid: false, message: <?= json_encode(t('js.phone_required')) ?> };
                
                const pattern = this.patterns[this.format];
                if (!pattern) return { valid: false, message: <?= json_encode(t('js.phone_required')) ?> };

                if (this.format === 'default') {
                    // For default format, just check if there are at least 7 digits
                    const digits = value.replace(/\D/g, '');
                    if (digits.length < 7) {
                        return { valid: false, message: <?= json_encode(t('js.phone_digits')) ?> };
                    }
                    return { valid: true };
                }

                if (!pattern.test(value)) {
                    const formatMessages = {
                        usa_format_a: <?= json_encode(t('js.phone_a')) ?>,
                        usa_format_b: <?= json_encode(t('js.phone_b')) ?>
                    };
                    return { 
                        valid: false, 
                        message: formatMessages[this.format] || <?= json_encode(t('js.phone_required')) ?> 
                    };
                }

                return { valid: true };
            }

            /**
             * Validate phone number with optional requirement check
             */
            validateOptional(value, isRequired = true) {
                // If not required and empty, it's valid
                if (!isRequired && (!value || value.trim() === '')) {
                    return { valid: true };
                }
                
                // Use regular validation if required or has value
                return this.validate(value);
            }

            /**
             * Get placeholder text for input field
             */
            getPlaceholder() {
                const placeholders = {
                    default: <?= json_encode(t('js.phone_ph_default')) ?>,
                    usa_format_a: '(555) 555-5555',
                    usa_format_b: '555-555-5555'
                };
                return placeholders[this.format] || '';
            }

            /**
             * Add real-time validation to a phone input field
             */
            attachToInput(inputElement, errorElement = null) {
                if (!inputElement) return;

                // Check if this field should be treated as optional
                const isOptional = inputElement.hasAttribute('data-no-auto-format');

                // Set placeholder
                inputElement.placeholder = this.getPlaceholder();

                // Format as user types (for USA formats, but not for optional fields)
                if (!isOptional) {
                    inputElement.addEventListener('input', (e) => {
                        const cursorPosition = e.target.selectionStart;
                        const oldValue = e.target.value;
                        const newValue = this.formatInput(oldValue);
                        
                        if (newValue !== oldValue) {
                            e.target.value = newValue;
                            // Adjust cursor position to handle formatting
                            const offset = newValue.length - oldValue.length;
                            e.target.setSelectionRange(cursorPosition + offset, cursorPosition + offset);
                        }
                    });
                }

                // Validate on blur
                inputElement.addEventListener('blur', (e) => {
                    const result = isOptional ? 
                        this.validateOptional(e.target.value, false) : 
                        this.validate(e.target.value);
                    this.showValidationResult(inputElement, errorElement, result);
                });

                // Clear validation on focus
                inputElement.addEventListener('focus', (e) => {
                    this.clearValidationResult(inputElement, errorElement);
                });
            }

            /**
             * Show validation result
             */
            showValidationResult(inputElement, errorElement, result) {
                if (result.valid) {
                    inputElement.classList.remove('border-red-300', 'focus:ring-red-500', 'focus:border-red-500');
                    inputElement.classList.add('border-green-300', 'focus:ring-green-500', 'focus:border-green-500');
                    if (errorElement) {
                        errorElement.textContent = '';
                        errorElement.style.display = 'none';
                    }
                } else {
                    inputElement.classList.remove('border-green-300', 'focus:ring-green-500', 'focus:border-green-500');
                    inputElement.classList.add('border-red-300', 'focus:ring-red-500', 'focus:border-red-500');
                    if (errorElement) {
                        errorElement.textContent = result.message;
                        errorElement.style.display = 'block';
                    }
                }
            }

            /**
             * Clear validation styling
             */
            clearValidationResult(inputElement, errorElement) {
                inputElement.classList.remove(
                    'border-red-300', 'focus:ring-red-500', 'focus:border-red-500',
                    'border-green-300', 'focus:ring-green-500', 'focus:border-green-500'
                );
                if (errorElement) {
                    errorElement.style.display = 'none';
                }
            }
        }

        // Global phone validator instance
        window.phoneValidator = new PhoneValidator();

        /**
         * Initialize phone validation for all phone inputs on the page
         */
        function initializePhoneValidation(format = 'default') {
            window.phoneValidator.setFormat(format);
            
            // Find all phone inputs and attach validation
            const phoneInputs = document.querySelectorAll('input[type="tel"], input[name*="phone"]');
            phoneInputs.forEach(input => {
                // Skip auto-formatting for excluded fields (like settings)
                const shouldAutoFormat = !input.hasAttribute('data-no-auto-format');
                
                // Format existing value to current format (only if not excluded)
                if (shouldAutoFormat) {
                    const currentValue = input.value;
                    if (currentValue) {
                        const formattedValue = window.phoneValidator.formatExistingNumber(currentValue);
                        if (formattedValue !== currentValue) {
                            input.value = formattedValue;
                        }
                    }
                }
                
                // Create or find error element
                let errorElement = input.parentElement.querySelector('.phone-error');
                if (!errorElement) {
                    errorElement = document.createElement('div');
                    errorElement.className = 'phone-error text-sm text-red-600 mt-1';
                    errorElement.style.display = 'none';
                    input.parentElement.appendChild(errorElement);
                }
                
                window.phoneValidator.attachToInput(input, errorElement);
            });
        }

        /**
         * Validate all phone fields on form submission
         */
        function validateAllPhoneFields() {
            const phoneInputs = document.querySelectorAll('input[type="tel"], input[name*="phone"]');
            let allValid = true;
            
            phoneInputs.forEach(input => {
                const isOptional = input.hasAttribute('data-no-auto-format');
                const result = isOptional ? 
                    window.phoneValidator.validateOptional(input.value, false) : 
                    window.phoneValidator.validate(input.value);
                const errorElement = input.parentElement.querySelector('.phone-error');
                window.phoneValidator.showValidationResult(input, errorElement, result);
                
                if (!result.valid) {
                    allValid = false;
                }
            });
            
            return allValid;
        }
    </script>
</head>
<body class="bg-gray-50 min-h-screen">
    <?php
        $showAppChrome = isset($_SESSION['user_id']) && !isset($hideNavigation);
        $appContainerClass = 'max-w-7xl mx-auto px-4 sm:px-6 lg:px-8';
    ?>
    <?php if ($showAppChrome): ?>
        <nav class="bg-white shadow-lg">
            <div class="<?= $appContainerClass ?>">
                <div class="flex justify-between items-center py-4">
                    <div class="flex items-center">
                        <a href="<?= BASE_URL ?>/" class="flex items-center">
                            <?php if (!empty($companyLogoUrl)): ?>
                                <img src="<?= htmlspecialchars($companyLogoUrl) ?>" alt="<?= htmlspecialchars($companyName ?? APP_NAME) ?>" class="h-10 w-auto">
                            <?php else: ?>
                                <span class="text-xl font-bold text-gray-900"><?= htmlspecialchars($companyName ?? APP_NAME) ?></span>
                            <?php endif; ?>
                        </a>
                    </div>
                    <button id="mobile-menu-button" type="button" class="text-gray-600 hover:text-gray-900 focus:outline-none focus:text-gray-900" aria-expanded="false" aria-controls="mobile-menu">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>
                </div>
                <div
                    id="mobile-menu"
                    class="hidden flex w-full flex-col items-center gap-1 pb-4 md:flex-row md:flex-wrap md:items-center md:justify-center md:gap-x-6 md:gap-y-2 md:pb-0"
                >
                    <?php Hooks::doAction('layout.nav.before'); ?>
                    <a href="<?= BASE_URL ?>/" class="block py-2 text-gray-600 hover:text-gray-900 md:inline-flex md:py-2 md:px-4"><?= t('nav.home') ?></a>
                    <a href="<?= BASE_URL ?>/work-orders" class="block py-2 text-gray-600 hover:text-gray-900 md:inline-flex md:py-2 md:px-4"><?= t('nav.work_orders') ?></a>
                    <?php if ($_SESSION['user_group'] === 'Admin'): ?>
                        <a href="<?= BASE_URL ?>/customers" class="block py-2 text-gray-600 hover:text-gray-900 md:inline-flex md:py-2 md:px-4"><?= t('nav.customers') ?></a>
                    <?php endif; ?>
                    <?php // Placement anchor only: each module decides which groups see its link. ?>
                    <?php Hooks::doAction('layout.nav.after_customers'); ?>
                    <?php if ($_SESSION['user_group'] === 'Admin'): ?>
                        <a href="<?= BASE_URL ?>/settings" class="block py-2 text-gray-600 hover:text-gray-900 md:inline-flex md:py-2 md:px-4"><?= t('nav.settings') ?></a>
                    <?php endif; ?>
                    <?php Hooks::doAction('layout.nav'); ?>
                    <a href="<?= BASE_URL ?>/logout" class="block py-2 text-gray-600 hover:text-gray-900 md:inline-flex md:py-2 md:px-4"><?= t('nav.logout') ?></a>
                </div>
            </div>
        </nav>
        <?php if (!empty($navAlwaysExpanded)): ?>
            <script>
                // Operators who don't use the keyboard shortcuts can have the nav start open on
                // desktop. Mobile keeps the collapsed default, and the toggle button still works
                // either way. Runs inline, right after the nav, so it never flashes closed first.
                (function () {
                    var menu = document.getElementById('mobile-menu');
                    if (!menu || !window.matchMedia('(min-width: 768px)').matches) {
                        return;
                    }
                    menu.classList.remove('hidden');
                    var button = document.getElementById('mobile-menu-button');
                    if (button) {
                        button.setAttribute('aria-expanded', 'true');
                    }
                })();
            </script>
        <?php endif; ?>
    <?php endif; ?>

    <main class="<?= $showAppChrome ? 'pt-6' : '' ?>">
        <?php if ($showAppChrome): ?>
            <div class="<?= $appContainerClass ?>">
                <?= $content ?? '' ?>
            </div>
        <?php else: ?>
            <?= $content ?? '' ?>
        <?php endif; ?>
    </main>

    <?php if ($showAppChrome): ?>
        <footer class="bg-white border-t mt-12">
            <div class="<?= $appContainerClass ?> py-6">
                <div class="flex justify-between items-center">
                    <div class="text-gray-600">
                        <span><?= htmlspecialchars(!empty($_SESSION['user_name']) ? $_SESSION['user_name'] : $_SESSION['username']) ?></span>
                    </div>
                    <div class="text-gray-600 flex items-center">
                        <?php Hooks::doAction('layout.footer'); ?>
                        <p><?= t('layout.powered_by') ?> <a href="https://motherboard.cx" target="_blank" class="text-primary-600 hover:text-primary-700" title="v<?php require ROOT_PATH . '/version.php'; echo htmlspecialchars($version); ?>"><?= t('app.name') ?></a></p>
                    </div>
                </div>
            </div>
        </footer>
        <?php
            $navShortcuts = [
                ['key' => 'H', 'label' => t('nav.home'), 'url' => BASE_URL . '/'],
                ['key' => 'W', 'label' => t('nav.work_orders'), 'url' => BASE_URL . '/work-orders'],
                ['key' => 'O', 'label' => t('nav.open_work_orders'), 'url' => BASE_URL . '/work-orders?status=Open'],
                ['key' => 'A', 'label' => 'Work Orders Assigned to Me', 'url' => BASE_URL . '/work-orders?assigned_to=' . (int) $_SESSION['user_id']],
            ];
            if ($_SESSION['user_group'] !== 'Limited') {
                $navShortcuts[] = ['key' => 'N', 'label' => t('nav.new_work_order'), 'url' => BASE_URL . '/work-orders/create'];
            }
            if ($_SESSION['user_group'] === 'Admin') {
                $navShortcuts[] = ['key' => 'C', 'label' => t('nav.customers'), 'url' => BASE_URL . '/customers'];
            }
            if ($_SESSION['user_group'] !== 'Limited' && ModuleLoader::instance()?->isEnabled('inventory')) {
                $navShortcuts[] = ['key' => 'I', 'label' => t('nav.inventory'), 'url' => BASE_URL . '/inventory'];
            }
            if ($_SESSION['user_group'] === 'Admin') {
                $navShortcuts[] = ['key' => 'S', 'label' => t('nav.settings'), 'url' => BASE_URL . '/settings'];
            }
            $navShortcuts[] = ['key' => 'L', 'label' => t('nav.logout'), 'url' => BASE_URL . '/logout'];
        ?>
        <div id="command-palette" class="hidden fixed inset-0 z-50" role="dialog" aria-modal="true" aria-labelledby="command-palette-title">
            <div id="command-palette-backdrop" class="absolute inset-0 bg-gray-900/50"></div>
            <div class="relative flex min-h-full items-start justify-center px-4 pt-[15vh]">
                <div class="w-full max-w-md rounded-lg bg-white shadow-xl ring-1 ring-black/5">
                    <div class="border-b border-gray-200 px-4 py-3">
                        <h2 id="command-palette-title" class="text-sm font-semibold text-gray-900"><?= t('command_palette.title') ?></h2>
                        <p class="mt-1 text-xs text-gray-500"><?= t('command_palette.hint') ?></p>
                    </div>
                    <ul class="py-2">
                        <?php foreach ($navShortcuts as $shortcut): ?>
                            <li>
                                <button
                                    type="button"
                                    class="command-palette-item flex w-full items-center px-4 py-2 text-left text-sm text-gray-700 hover:bg-gray-100"
                                    data-key="<?= htmlspecialchars($shortcut['key']) ?>"
                                    data-url="<?= htmlspecialchars($shortcut['url']) ?>"
                                >
                                    <kbd class="mr-3 inline-flex min-w-[1.75rem] justify-center rounded border border-gray-300 bg-gray-50 px-1.5 py-0.5 text-xs font-medium text-gray-600"><?= htmlspecialchars($shortcut['key']) ?></kbd>
                                    <span><?= htmlspecialchars($shortcut['label']) ?></span>
                                </button>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <div class="border-t border-gray-200 px-4 py-3 flex items-center justify-between">
                        <span class="text-xs text-gray-500"><?= t('command_palette.trigger_key_label') ?></span>
                        <div id="command-palette-key-picker" class="flex items-center gap-1">
                            <button type="button" class="command-palette-key-option rounded border border-gray-300 bg-gray-50 px-2 py-1 text-xs font-medium text-gray-600 hover:bg-gray-100" data-trigger-key="/">/</button>
                            <button type="button" class="command-palette-key-option rounded border border-gray-300 bg-gray-50 px-2 py-1 text-xs font-medium text-gray-600 hover:bg-gray-100" data-trigger-key=".">.</button>
                            <button type="button" class="command-palette-key-option rounded border border-gray-300 bg-gray-50 px-2 py-1 text-xs font-medium text-gray-600 hover:bg-gray-100" data-trigger-key="-">-</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php
            $updateNoticeVersion = $_SESSION['update_notice_version'] ?? null;
            unset($_SESSION['update_notice_version']);
        ?>
        <?php if ($updateNoticeVersion !== null): ?>
            <div id="update-notice" class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="update-notice-title" data-modal-dismissable>
                <div class="flex min-h-full items-center justify-center p-4">
                    <div class="fixed inset-0 bg-gray-500 bg-opacity-75" data-update-notice-close aria-hidden="true"></div>
                    <div class="relative w-full max-w-lg overflow-hidden rounded-lg bg-white text-left shadow-xl">
                        <div class="px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                            <div class="sm:flex sm:items-start">
                                <div class="mx-auto flex h-12 w-12 flex-shrink-0 items-center justify-center rounded-full bg-blue-100 sm:mx-0 sm:h-10 sm:w-10">
                                    <svg class="h-6 w-6 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                    </svg>
                                </div>
                                <div class="mt-3 text-center sm:mt-0 sm:ml-4 sm:text-left">
                                    <h3 id="update-notice-title" class="text-lg font-medium leading-6 text-gray-900"><?= t('update_notice.title', ['name' => t('app.name')]) ?></h3>
                                    <p class="mt-2 text-sm text-gray-600"><?= t('update_notice.version', ['version' => '<span class="font-semibold text-gray-900">' . htmlspecialchars($updateNoticeVersion) . '</span>']) ?></p>
                                    <p class="mt-3 text-sm text-gray-600">
                                        <?= t('update_notice.refresh_hint') ?>
                                        <span id="update-notice-shortcut" class="mt-2 block font-medium text-gray-900"><?= t('update_notice.refresh_generic') ?></span>
                                    </p>
                                </div>
                            </div>
                        </div>
                        <div class="bg-gray-50 px-4 py-3 sm:flex sm:flex-row-reverse sm:px-6">
                            <button type="button" data-update-notice-close class="inline-flex w-full justify-center rounded-md border border-transparent bg-primary-600 px-4 py-2 text-base font-medium text-white shadow-sm hover:bg-primary-700 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2 sm:ml-3 sm:w-auto sm:text-sm"><?= t('common.close') ?></button>
                            <a href="https://github.com/michaelstaake/Motherboard/releases" target="_blank" rel="noopener noreferrer" class="mt-3 inline-flex w-full justify-center rounded-md border border-gray-300 bg-white px-4 py-2 text-base font-medium text-gray-700 shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2 sm:mt-0 sm:w-auto sm:text-sm"><?= t('update_notice.release_notes') ?></a>
                        </div>
                    </div>
                </div>
            </div>
            <script>
                (function () {
                    var notice = document.getElementById('update-notice');
                    var platform = ((navigator.userAgentData && navigator.userAgentData.platform) || navigator.platform || navigator.userAgent || '').toLowerCase();
                    var isMobile = /android|iphone|ipad|ipod/.test(navigator.userAgent.toLowerCase())
                        || (platform.indexOf('mac') !== -1 && navigator.maxTouchPoints > 1);
                    var shortcuts = {
                        mac: <?= json_encode(t('update_notice.refresh_mac')) ?>,
                        windows: <?= json_encode(t('update_notice.refresh_windows')) ?>,
                        linux: <?= json_encode(t('update_notice.refresh_linux')) ?>
                    };
                    var shortcut = null;
                    if (!isMobile) {
                        if (platform.indexOf('mac') !== -1) {
                            shortcut = shortcuts.mac;
                        } else if (platform.indexOf('win') !== -1) {
                            shortcut = shortcuts.windows;
                        } else if (platform.indexOf('linux') !== -1 || platform.indexOf('cros') !== -1 || platform.indexOf('chrome os') !== -1) {
                            shortcut = shortcuts.linux;
                        }
                    }
                    if (shortcut) {
                        document.getElementById('update-notice-shortcut').textContent = shortcut;
                    }

                    function close() {
                        notice.remove();
                        document.removeEventListener('keydown', onKeydown);
                    }
                    function onKeydown(e) {
                        if (e.key === 'Escape') {
                            close();
                        }
                    }
                    notice.querySelectorAll('[data-update-notice-close]').forEach(function (el) {
                        el.addEventListener('click', close);
                    });
                    document.addEventListener('keydown', onKeydown);
                    notice.querySelector('button[data-update-notice-close]').focus();
                })();
            </script>
        <?php endif; ?>
    <?php endif; ?>

    <div class="pointer-events-none fixed inset-x-0 top-4 z-[60]" aria-live="polite">
        <div id="toast-stack" class="<?= $appContainerClass ?> flex flex-col items-end gap-2"></div>
    </div>

    <script>
        // Modals close only through their own buttons, so a stray click outside or an Escape
        // never throws away what was typed. This runs in the capture phase, ahead of any
        // per-modal handler. A modal that is safe to dismiss casually can opt out with
        // data-modal-dismissable.
        (function () {
            const MODAL = '.fixed.inset-0:is(.bg-gray-600, [role="dialog"]):not(#command-palette):not([data-modal-dismissable])';

            document.addEventListener('click', function (e) {
                const target = e.target;
                const isBackdrop = target.matches(MODAL)
                    || (target.matches('.fixed.inset-0') && target.parentElement && target.parentElement.closest(MODAL));
                if (isBackdrop) {
                    e.stopImmediatePropagation();
                }
            }, true);

            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && document.querySelector(MODAL + ':not(.hidden)')) {
                    e.stopImmediatePropagation();
                }
            }, true);
        })();
    </script>

    <script>
        function isEditableField(element) {
            if (!element) {
                return false;
            }
            const tag = element.tagName;
            if (tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT') {
                return true;
            }
            return element.isContentEditable;
        }

        function openCommandPalette() {
            const palette = document.getElementById('command-palette');
            if (!palette) {
                return;
            }
            palette.classList.remove('hidden');
        }

        function closeCommandPalette() {
            const palette = document.getElementById('command-palette');
            if (!palette) {
                return;
            }
            palette.classList.add('hidden');
        }

        const QUICK_NAV_ALLOWED_KEYS = ['/', '.', '-'];
        <?php
            $initialQuickNavTriggerKey = $_SESSION['quick_nav_trigger_key'] ?? '/';
            if (!in_array($initialQuickNavTriggerKey, ['/', '.', '-'], true)) {
                $initialQuickNavTriggerKey = '/';
            }
        ?>
        let quickNavTriggerKey = <?= json_encode($initialQuickNavTriggerKey) ?>;

        function saveQuickNavTriggerKey(key) {
            if (!QUICK_NAV_ALLOWED_KEYS.includes(key) || key === quickNavTriggerKey) {
                return;
            }
            const csrfMeta = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const body = new URLSearchParams();
            body.set('trigger_key', key);
            body.set('csrf_token', csrfMeta);
            fetch('<?= BASE_URL ?>/api/quick-nav-key', {
                method: 'POST',
                body: body
            })
                .then(function(response) {
                    return response.json().then(function(data) {
                        if (!response.ok) {
                            throw new Error(data.error || 'Failed to save shortcut key');
                        }
                        return data;
                    });
                })
                .then(function() {
                    quickNavTriggerKey = key;
                    updateQuickNavKeyPicker();
                })
                .catch(function() {
                    showAlert('Could not save your shortcut key preference. Please try again.', 'error');
                });
        }

        function updateQuickNavKeyPicker() {
            const picker = document.getElementById('command-palette-key-picker');
            if (!picker) {
                return;
            }
            picker.querySelectorAll('.command-palette-key-option').forEach(function(button) {
                const isActive = button.getAttribute('data-trigger-key') === quickNavTriggerKey;
                button.classList.toggle('bg-primary-600', isActive);
                button.classList.toggle('text-white', isActive);
                button.classList.toggle('border-primary-600', isActive);
                button.classList.toggle('bg-gray-50', !isActive);
                button.classList.toggle('text-gray-600', !isActive);
                button.classList.toggle('border-gray-300', !isActive);
            });
        }

        document.addEventListener('keydown', function(e) {
            const palette = document.getElementById('command-palette');
            const paletteOpen = palette && !palette.classList.contains('hidden');

            if (e.altKey && e.key === quickNavTriggerKey) {
                if (isEditableField(document.activeElement)) {
                    return;
                }
                e.preventDefault();
                if (paletteOpen) {
                    closeCommandPalette();
                } else {
                    openCommandPalette();
                }
                return;
            }

            if (!paletteOpen) {
                return;
            }

            if (e.key === 'Escape') {
                e.preventDefault();
                closeCommandPalette();
                return;
            }

            if (e.key.length === 1) {
                const item = palette.querySelector('.command-palette-item[data-key="' + e.key.toUpperCase() + '"]');
                if (item) {
                    e.preventDefault();
                    window.location.href = item.getAttribute('data-url');
                }
            }
        });

        // Mobile menu toggle
        document.addEventListener('DOMContentLoaded', function() {
            const mobileMenuButton = document.getElementById('mobile-menu-button');
            const mobileMenu = document.getElementById('mobile-menu');
            
            if (mobileMenuButton && mobileMenu) {
                mobileMenuButton.addEventListener('click', function() {
                    const isHidden = mobileMenu.classList.toggle('hidden');
                    mobileMenuButton.setAttribute('aria-expanded', isHidden ? 'false' : 'true');
                });
            }

            const commandPalette = document.getElementById('command-palette');
            const commandPaletteBackdrop = document.getElementById('command-palette-backdrop');
            if (commandPalette) {
                commandPalette.querySelectorAll('.command-palette-item').forEach(function(item) {
                    item.addEventListener('click', function() {
                        window.location.href = item.getAttribute('data-url');
                    });
                });
            }
            if (commandPaletteBackdrop) {
                commandPaletteBackdrop.addEventListener('click', closeCommandPalette);
            }
            const commandPaletteKeyPicker = document.getElementById('command-palette-key-picker');
            if (commandPaletteKeyPicker) {
                commandPaletteKeyPicker.querySelectorAll('.command-palette-key-option').forEach(function(button) {
                    button.addEventListener('click', function() {
                        saveQuickNavTriggerKey(button.getAttribute('data-trigger-key'));
                    });
                });
                updateQuickNavKeyPicker();
            }

            // Initialize phone validation
            <?php 
            // Get phone format setting
            if (isset($_SESSION['user_id'])) {
                require_once ROOT_PATH . '/models/Settings.php';
                $settingsModel = new Settings();
                $phoneFormat = $settingsModel->getSetting('phone_number_format', 'default');
                echo "initializePhoneValidation('" . htmlspecialchars($phoneFormat) . "');";
            }
            ?>
        });

        // Remember the scroll position across a save so the page does not jump to the top.
        (function () {
            var key = 'motherboard-scroll';
            document.addEventListener('submit', function (event) {
                var form = event.target;
                if (!form || event.defaultPrevented) {
                    return;
                }
                if ((form.getAttribute('method') || '').toUpperCase() !== 'POST') {
                    return;
                }
                try {
                    sessionStorage.setItem(key, JSON.stringify({
                        path: location.pathname + location.search,
                        y: window.scrollY
                    }));
                } catch (err) {}
            });
            var raw = null;
            try {
                raw = sessionStorage.getItem(key);
            } catch (err) {
                raw = null;
            }
            if (!raw) {
                return;
            }
            try {
                sessionStorage.removeItem(key);
            } catch (err) {}
            var saved = null;
            try {
                saved = JSON.parse(raw);
            } catch (err) {
                saved = null;
            }
            if (!saved || saved.path !== location.pathname + location.search) {
                return;
            }
            var y = Number(saved.y) || 0;
            requestAnimationFrame(function () {
                window.scrollTo(0, y);
            });
        })();

        // Add form validation before submission
        document.addEventListener('submit', function(e) {
            const form = e.target;
            if (form && form.hasAttribute('data-attachment-upload')) {
                const attachmentError = validateAttachmentUpload(form);
                if (attachmentError) {
                    e.preventDefault();
                    showAttachmentUploadError(form, attachmentError);
                    return false;
                }
            }

            const phoneInputs = form.querySelectorAll('input[type="tel"], input[name*="phone"]');
            
            if (phoneInputs.length > 0) {
                if (!validateAllPhoneFields()) {
                    e.preventDefault();
                    showAlert(<?= json_encode(t('js.fix_phone')) ?>, 'error');
                    return false;
                }
            }
        });

        document.addEventListener('change', function(e) {
            const input = e.target;
            if (!input || input.type !== 'file' || !input.form || !input.form.hasAttribute('data-attachment-upload')) {
                return;
            }
            if (!input.files || !input.files[0]) {
                showAttachmentUploadError(input.form, '');
                return;
            }
            const attachmentError = validateAttachmentUpload(input.form);
            showAttachmentUploadError(input.form, attachmentError);
        });

        function validateAttachmentUpload(form) {
            const input = form.querySelector('input[type="file"][name="attachment"]');
            if (!input) {
                return <?= json_encode(t('wo.attachment_required')) ?>;
            }
            const file = input.files && input.files[0];
            if (!file) {
                return <?= json_encode(t('wo.attachment_required')) ?>;
            }
            const maxBytes = parseInt(input.getAttribute('data-max-bytes') || '0', 10);
            if (maxBytes > 0 && file.size > maxBytes) {
                return <?= json_encode(t('wo.attachment_too_large')) ?>.replace('{size}', formatAttachmentSize(maxBytes));
            }
            const allowed = (input.getAttribute('data-allowed') || '').split(',').map(function(item) {
                return item.trim().toLowerCase();
            }).filter(Boolean);
            if (allowed.length && allowed.indexOf('%') === -1) {
                const name = file.name || '';
                const dot = name.lastIndexOf('.');
                const ext = dot === -1 ? '' : name.slice(dot + 1).toLowerCase();
                if (!ext || allowed.indexOf(ext) === -1) {
                    return <?= json_encode(t('wo.attachment_type_denied')) ?>.replace('{types}', allowed.join(', '));
                }
            }
            return '';
        }

        function formatAttachmentSize(bytes) {
            bytes = parseInt(bytes, 10) || 0;
            if (bytes < 1024) {
                return bytes + ' B';
            }
            if (bytes < 1048576) {
                return (Math.round(bytes / 102.4) / 10) + ' KB';
            }
            return (Math.round(bytes / 104857.6) / 10) + ' MB';
        }

        function showAttachmentUploadError(form, message) {
            const errorEl = form.querySelector('[data-attachment-error]');
            if (!errorEl) {
                if (message) {
                    showAlert(message, 'error');
                }
                return;
            }
            if (message) {
                errorEl.textContent = message;
                errorEl.classList.remove('hidden');
            } else {
                errorEl.textContent = '';
                errorEl.classList.add('hidden');
            }
        }

        // Global functions
        const TOAST_STYLES = {
            success: { header: <?= json_encode(t('toast.success')) ?>, className: 'bg-green-600 border-green-700' },
            error: { header: <?= json_encode(t('toast.error')) ?>, className: 'bg-red-600 border-red-700' },
            info: { header: <?= json_encode(t('toast.message')) ?>, className: 'bg-blue-600 border-blue-700' }
        };

        // All page notifications go through here. Toasts stack in the top right of the same
        // max-width container the page content uses, so they line up with the page instead
        // of hugging the browser edge on wide screens.
        // options.icon: an element shown beside the message.
        // options.duration: milliseconds before it goes away; 0 keeps it until clicked or removed.
        // Returns the toast element so the caller can remove it or listen for clicks.
        function showAlert(message, type = 'info', options = {}) {
            const style = TOAST_STYLES[type] || TOAST_STYLES.info;
            const stack = document.getElementById('toast-stack');
            if (!stack) {
                return null;
            }

            const toast = document.createElement('div');
            toast.className = `pointer-events-auto w-full max-w-sm rounded-md border p-4 text-white shadow-lg cursor-pointer ${style.className}`;
            toast.setAttribute('role', type === 'error' ? 'alert' : 'status');

            const header = document.createElement('p');
            header.className = 'text-base font-semibold';
            header.textContent = style.header;
            const body = document.createElement('p');
            body.className = 'mt-1 text-sm break-words';
            body.textContent = message;
            if (options.icon) {
                const row = document.createElement('div');
                row.className = 'mt-1 flex items-center gap-3';
                body.classList.remove('mt-1');
                row.append(options.icon, body);
                toast.append(header, row);
            } else {
                toast.append(header, body);
            }

            // Let the user click or tap the toast away if it's in the way
            toast.addEventListener('click', () => toast.remove());
            stack.appendChild(toast);

            // Errors stay up longer so there's time to read what went wrong
            const duration = options.duration ?? (type === 'error' ? 8000 : 5000);
            if (duration > 0) {
                setTimeout(() => {
                    toast.remove();
                }, duration);
            }
            return toast;
        }

        // Flash results from the controller ($message / $error) show as toasts on every page.
        // A view whose whole purpose is explaining the error can opt out with $skipFlashToasts.
        <?php if (empty($skipFlashToasts)): ?>
        <?php if (!empty($message)): ?>
        showAlert(<?= json_encode((string) $message, JSON_HEX_TAG | JSON_HEX_AMP) ?>, 'success');
        <?php endif; ?>
        <?php if (!empty($error)): ?>
        showAlert(<?= json_encode((string) $error, JSON_HEX_TAG | JSON_HEX_AMP) ?>, 'error');
        <?php endif; ?>
        <?php endif; ?>

        function copyToClipboard(text) {
            if (!text) {
                return;
            }
            const done = () => showAlert(<?= json_encode(t('js.copied')) ?>, 'success');
            const fail = () => showAlert(<?= json_encode(t('js.copy_failed')) ?>, 'error');
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(text).then(done, fail);
                return;
            }
            const textarea = document.createElement('textarea');
            textarea.value = text;
            textarea.style.position = 'fixed';
            textarea.style.opacity = '0';
            document.body.appendChild(textarea);
            textarea.select();
            try {
                document.execCommand('copy') ? done() : fail();
            } catch (e) {
                fail();
            }
            textarea.remove();
        }

        // CSRF token for AJAX requests
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || 
                          document.querySelector('input[name="csrf_token"]')?.value;
    </script>
</body>
</html>
