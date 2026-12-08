// Main JavaScript for the customer website.
// This file handles: navbar scroll effect, quantity buttons, live order total,
// copy order ID button, scroll animations, and Bootstrap tooltips.
(function () {
    'use strict';

    // Convert a number into Rs. format, example: 1500 -> "Rs. 1,500"
    const formatMoney = (value) => 'Rs. ' + Number(value || 0).toLocaleString('en-PK', {
        maximumFractionDigits: 0,
    });

    // Sticky navigation shadow on scroll
    const nav = document.querySelector('.site-nav');
    if (nav) {
        const onScroll = () => nav.classList.toggle('scrolled', window.scrollY > 8);
        onScroll();
        window.addEventListener('scroll', onScroll, { passive: true });
    }

    // Quantity steppers (product cards and order forms)
    document.querySelectorAll('.quantity-stepper').forEach((stepper) => {
        const input = stepper.querySelector('input[type="number"]');
        if (!input) return;

        stepper.querySelectorAll('[data-step]').forEach((button) => {
            button.addEventListener('click', () => {
                const direction = button.dataset.step === 'up' ? 1 : -1;
                const min = Number(input.min || 0);
                const max = Number(input.max || 50);
                const next = Math.min(max, Math.max(min, Number(input.value || 0) + direction));
                input.value = next;
                input.dispatchEvent(new Event('input', { bubbles: true }));
            });
        });
    });

    // "Add to Order" on product cards -> pre-fill the order page
    document.querySelectorAll('[data-add-to-order]').forEach((button) => {
        button.addEventListener('click', () => {
            const card = button.closest('.product-card');
            const input = card ? card.querySelector('input[type="number"]') : null;
            const quantity = Math.max(1, Number(input ? input.value : 1));
            const productId = button.dataset.productId;
            const baseUrl = button.dataset.orderUrl;

            const url = new URL(baseUrl, window.location.origin);
            url.searchParams.set('items[' + productId + ']', quantity);
            window.location.href = url.toString();
        });
    });

    // Live order summary
    const orderForm = document.querySelector('[data-order-form]');
    if (orderForm) {
        const delivery = Number(orderForm.dataset.deliveryCharge || 0);
        const itemsWrap = document.getElementById('summaryItems');
        const emptyWrap = document.getElementById('summaryEmpty');
        const subtotalEl = document.getElementById('summarySubtotal');
        const deliveryEl = document.getElementById('summaryDelivery');
        const totalEl = document.getElementById('summaryTotal');
        const submitBtn = document.getElementById('placeOrderBtn');
        const inputs = Array.from(orderForm.querySelectorAll('.qty-input'));

        const updateSummary = () => {
            let subtotal = 0;
            let count = 0;
            const rows = [];

            inputs.forEach((input) => {
                const qty = Math.max(0, Number(input.value || 0));
                const price = Number(input.dataset.price || 0);
                const name = input.dataset.name || 'Water can';
                const lineTotal = qty * price;

                // Update the per-product line total shown next to the stepper.
                const row = input.closest('.order-item');
                const lineEl = row ? row.querySelector('.line-total') : null;
                if (lineEl) lineEl.textContent = formatMoney(lineTotal);

                if (qty > 0) {
                    subtotal += lineTotal;
                    count += qty;
                    rows.push(
                        '<div class="summary-line"><span>' + qty + ' × ' + name + '</span><strong>' +
                        formatMoney(lineTotal) + '</strong></div>'
                    );
                }
            });

            const total = subtotal + delivery;

            if (itemsWrap) itemsWrap.innerHTML = rows.join('');
            if (emptyWrap) emptyWrap.style.display = rows.length ? 'none' : 'block';
            if (subtotalEl) subtotalEl.textContent = formatMoney(subtotal);
            if (deliveryEl) deliveryEl.textContent = delivery > 0 ? formatMoney(delivery) : 'Free';
            if (totalEl) totalEl.textContent = formatMoney(total);

            if (submitBtn) {
                submitBtn.disabled = rows.length === 0;
                const label = submitBtn.querySelector('.btn-label');
                if (label) label.textContent = count > 0 ? 'Place Order · ' + formatMoney(total) : 'Place Order';
            }
        };

        inputs.forEach((input) => input.addEventListener('input', updateSummary));
        updateSummary();

        orderForm.addEventListener('submit', (event) => {
            if (!orderForm.checkValidity()) return;

            const hasItems = inputs.some((input) => Number(input.value || 0) > 0);
            if (!hasItems) {
                event.preventDefault();
                alert('Please choose at least one water can before placing your order.');
                return;
            }

            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span> Placing your order…';
            }
        });
    }

    // Copy order ID
    document.querySelectorAll('[data-copy]').forEach((button) => {
        button.addEventListener('click', async () => {
            const value = button.dataset.copy;
            try {
                await navigator.clipboard.writeText(value);
                const original = button.innerHTML;
                button.innerHTML = '<i class="bi bi-check2"></i>';
                setTimeout(() => { button.innerHTML = original; }, 1600);
            } catch (error) {
                window.prompt('Copy your Order ID:', value);
            }
        });
    });

    // Reveal on scroll
    const revealItems = document.querySelectorAll('.reveal');
    if (revealItems.length && 'IntersectionObserver' in window) {
        const observer = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.12 });

        revealItems.forEach((item) => observer.observe(item));
    } else {
        revealItems.forEach((item) => item.classList.add('is-visible'));
    }

    // Bootstrap tooltips
    if (window.bootstrap) {
        document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach((el) => {
            new bootstrap.Tooltip(el);
        });
    }
})();
