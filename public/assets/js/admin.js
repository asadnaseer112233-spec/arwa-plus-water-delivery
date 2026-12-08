// Main JavaScript for the admin panel.
// This file handles: sidebar open/close, confirm dialogs, show/hide password,
// print button, live order edit totals, and rider edit row toggle.
(function () {
    'use strict';

    var body = document.body;

    /* ---------------- Mobile sidebar ---------------- */
    document.querySelectorAll('[data-sidebar-toggle]').forEach(function (button) {
        button.addEventListener('click', function () {
            body.classList.toggle('sidebar-open');
        });
    });

    document.querySelectorAll('[data-sidebar-close]').forEach(function (element) {
        element.addEventListener('click', function () {
            body.classList.remove('sidebar-open');
        });
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            body.classList.remove('sidebar-open');
        }
    });

    window.addEventListener('resize', function () {
        if (window.innerWidth >= 992) {
            body.classList.remove('sidebar-open');
        }
    });

    /* ---------------- Destructive action confirmation ---------------- */
    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            var message = form.getAttribute('data-confirm') || 'Are you sure you want to continue?';

            if (!window.confirm(message)) {
                event.preventDefault();
            }
        });
    });

    document.querySelectorAll('a[data-confirm], button[data-confirm]').forEach(function (element) {
        if (element.closest('form[data-confirm]')) {
            return;
        }

        element.addEventListener('click', function (event) {
            var message = element.getAttribute('data-confirm') || 'Are you sure you want to continue?';

            if (!window.confirm(message)) {
                event.preventDefault();
            }
        });
    });

    /* ---------------- Password visibility ---------------- */
    document.querySelectorAll('[data-password-toggle]').forEach(function (button) {
        button.addEventListener('click', function () {
            var selector = button.getAttribute('data-password-toggle');
            var input = document.querySelector(selector);

            if (!input) {
                return;
            }

            var showing = input.getAttribute('type') === 'text';
            input.setAttribute('type', showing ? 'password' : 'text');
            button.setAttribute('aria-label', showing ? 'Show password' : 'Hide password');

            var icon = button.querySelector('i');
            if (icon) {
                icon.className = showing ? 'bi bi-eye' : 'bi bi-eye-slash';
            }
        });
    });

    /* ---------------- Print buttons ---------------- */
    document.querySelectorAll('[data-print]').forEach(function (button) {
        button.addEventListener('click', function () {
            window.print();
        });
    });

    /* ---------------- Live order edit totals ---------------- */
    function formatMoney(value) {
        var amount = Number(value) || 0;
        var decimals = Math.abs(amount % 1) > 0.004 ? 2 : 0;

        return 'Rs. ' + amount.toLocaleString('en-US', {
            minimumFractionDigits: decimals,
            maximumFractionDigits: 2
        });
    }

    document.querySelectorAll('[data-order-edit]').forEach(function (form) {
        var quantityInputs = form.querySelectorAll('[data-price]');
        var deliveryInput = form.querySelector('[name="delivery_charge"]');
        var subtotalOutput = form.querySelector('[data-edit-subtotal]');
        var deliveryOutput = form.querySelector('[data-edit-delivery]');
        var totalOutput = form.querySelector('[data-edit-total]');

        function recalculate() {
            var subtotal = 0;

            quantityInputs.forEach(function (input) {
                var quantity = Math.max(0, parseInt(input.value || '0', 10) || 0);
                var price = parseFloat(input.getAttribute('data-price')) || 0;
                var lineTotal = quantity * price;
                var productId = input.getAttribute('data-product-id');
                var lineOutput = form.querySelector('[data-edit-line="' + productId + '"]');

                subtotal += lineTotal;

                if (lineOutput) {
                    lineOutput.textContent = formatMoney(lineTotal);
                }
            });

            var delivery = deliveryInput ? Math.max(0, parseFloat(deliveryInput.value || '0') || 0) : 0;

            if (subtotalOutput) {
                subtotalOutput.textContent = formatMoney(subtotal);
            }

            if (deliveryOutput) {
                deliveryOutput.textContent = delivery > 0 ? formatMoney(delivery) : 'Free';
            }

            if (totalOutput) {
                totalOutput.textContent = formatMoney(subtotal + delivery);
            }
        }

        quantityInputs.forEach(function (input) {
            input.addEventListener('input', recalculate);
            input.addEventListener('change', recalculate);
        });

        if (deliveryInput) {
            deliveryInput.addEventListener('input', recalculate);
            deliveryInput.addEventListener('change', recalculate);
        }

        recalculate();
    });

    /* ---------------- Collapsible rider edit rows ---------------- */
    document.querySelectorAll('[data-rider-edit-toggle]').forEach(function (button) {
        button.addEventListener('click', function () {
            var target = document.querySelector(button.getAttribute('data-rider-edit-toggle'));

            if (!target) {
                return;
            }

            target.classList.toggle('d-none');

            var expanded = !target.classList.contains('d-none');
            button.setAttribute('aria-expanded', expanded ? 'true' : 'false');
        });
    });
})();
