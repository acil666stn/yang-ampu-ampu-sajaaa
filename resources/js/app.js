import './bootstrap';
import * as bootstrap from 'bootstrap';

window.bootstrap = bootstrap;

import Alpine from 'alpinejs';
import Swal from 'sweetalert2';

window.Alpine = Alpine;
window.Swal = Swal;
Alpine.start();

document.addEventListener('DOMContentLoaded', () => {
    const exportMonth = document.querySelector('#export-month');
    const exportYear = document.querySelector('#export-year');
    const exportFilename = document.querySelector('[data-export-filename]');
    const updateExportFilename = () => {
        const monthName = exportMonth?.selectedOptions[0]?.dataset.monthName;
        const year = exportYear?.value;

        if (monthName && year && exportFilename) {
            exportFilename.value = `${monthName}-Sales-Report-${year}.csv`;
        }
    };

    exportMonth?.addEventListener('change', updateExportFilename);
    exportYear?.addEventListener('change', updateExportFilename);

    const checkoutPaymentForm = document.querySelector('[data-shipping-address-form]');
    if (checkoutPaymentForm) {
        const shippingMethod = checkoutPaymentForm.querySelector('[data-shipping-method]');
        const addressOptions = checkoutPaymentForm.querySelector('[data-shipping-address-options]');
        const addressSources = checkoutPaymentForm.querySelectorAll('[data-address-source]');
        const otherAddressContainer = checkoutPaymentForm.querySelector('[data-other-address-container]');
        const otherAddress = checkoutPaymentForm.querySelector('[data-other-address]');

        const updateShippingAddress = () => {
            const needsAddress = ['delivery', 'courier'].includes(shippingMethod.value);
            const selectedSource = checkoutPaymentForm.querySelector('[data-address-source]:checked')?.value;
            const useOtherAddress = selectedSource === 'other' || addressSources.length === 0;

            addressOptions.hidden = !needsAddress;
            otherAddressContainer.hidden = !useOtherAddress;
            otherAddress.disabled = !needsAddress || !useOtherAddress;
            otherAddress.required = needsAddress && useOtherAddress;
        };

        shippingMethod.addEventListener('change', updateShippingAddress);
        addressSources.forEach((source) => source.addEventListener('change', updateShippingAddress));
        updateShippingAddress();
    }

    document.querySelectorAll('[data-contact-source-group]').forEach((group) => {
        const sources = group.querySelectorAll('[data-contact-source]');
        const otherContainer = group.querySelector('[data-contact-other]');
        const otherInput = group.querySelector('[data-contact-input]');
        if (!otherInput) {
            return;
        }

        const updateContactSource = () => {
            const useOther = group.querySelector('[data-contact-source]:checked')?.value === 'other';
            otherContainer.hidden = !useOther;
            otherInput.disabled = !useOther;
            otherInput.required = useOther;
        };

        sources.forEach((source) => source.addEventListener('change', updateContactSource));
        updateContactSource();
    });

    const siteNavbar = document.querySelector('.site-navbar');
    const backToTopButton = document.querySelector('[data-back-to-top]');
    let navbarScrolled = false;
    const updateScrollControls = () => {
        if (!navbarScrolled && window.scrollY > 48) {
            navbarScrolled = true;
        } else if (navbarScrolled && window.scrollY < 12) {
            navbarScrolled = false;
        }

        siteNavbar?.classList.toggle('is-scrolled', navbarScrolled);
        backToTopButton?.classList.toggle('is-visible', window.scrollY > 320);
    };

    updateScrollControls();
    window.addEventListener('scroll', updateScrollControls, { passive: true });

    backToTopButton?.addEventListener('click', () => {
        window.scrollTo({
            top: 0,
            behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth',
        });
    });

    const revealElements = document.querySelectorAll('.reveal');

    if ('IntersectionObserver' in window) {
        const revealObserver = new IntersectionObserver((entries, observer) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.12 });

        revealElements.forEach((element) => revealObserver.observe(element));
    } else {
        revealElements.forEach((element) => element.classList.add('is-visible'));
    }

    document.querySelectorAll('[data-auth-switch]').forEach((button) => {
        button.addEventListener('click', () => {
            const currentModal = button.closest('.modal');
            const nextModal = document.getElementById(button.dataset.authSwitch);

            if (!currentModal || !nextModal) {
                return;
            }

            currentModal.addEventListener('hidden.bs.modal', () => {
                bootstrap.Modal.getOrCreateInstance(nextModal).show();
            }, { once: true });

            bootstrap.Modal.getOrCreateInstance(currentModal).hide();
        });
    });

    const pendingAuthModal = document.querySelector('.auth-modal[data-open-on-load="true"]');

    if (pendingAuthModal) {
        bootstrap.Modal.getOrCreateInstance(pendingAuthModal).show();
    }

    document.querySelectorAll('[data-receipt-print-unavailable]').forEach((button) => {
        button.addEventListener('click', () => {
            Swal.fire({
                icon: 'info',
                title: button.dataset.i18nTitle,
                text: button.dataset.i18nText,
                confirmButtonText: button.dataset.i18nConfirm,
                confirmButtonColor: '#6f4e37',
            });
        });
    });

    const cashierQrNotifications = document.querySelector('[data-cashier-qr-notifications]');
    if (cashierQrNotifications) {
        const notificationList = cashierQrNotifications.querySelector('[data-cashier-qr-notification-list]');
        const errorMessage = cashierQrNotifications.querySelector('[data-cashier-qr-notification-error]');
        const knownOrders = new Map();
        const isPaid = (order) => ['paid', 'success'].includes(order.payment_status)
            || ['paid', 'processing', 'ready', 'completed'].includes(order.status);
        const addNotification = (order, paid) => {
            const item = document.createElement('li');
            const title = document.createElement('strong');
            const message = document.createElement('span');
            const template = cashierQrNotifications.dataset.messageTemplate || '';

            title.textContent = paid
                ? cashierQrNotifications.dataset.titlePaid
                : cashierQrNotifications.dataset.titleNew;
            message.textContent = template
                .replace(':table', order.table_number || '-')
                .replace(':order', order.order_number || '-')
                .replace(':customer', order.customer_name || '-');
            item.append(title, document.createTextNode(' — '), message);
            notificationList.prepend(item);
            while (notificationList.children.length > 5) {
                notificationList.lastElementChild.remove();
            }
            cashierQrNotifications.hidden = false;
        };
        const pollCashierQrOrders = async () => {
            try {
                const response = await fetch(cashierQrNotifications.dataset.pollUrl, {
                    headers: { Accept: 'application/json' },
                    cache: 'no-store',
                });
                if (!response.ok) {
                    throw new Error(cashierQrNotifications.dataset.errorMessage);
                }

                const payload = await response.json();
                if (errorMessage) {
                    errorMessage.hidden = true;
                }
                payload.orders
                    .filter((order) => order.order_type === 'qr_table')
                    .forEach((order) => {
                        const wasKnown = knownOrders.has(order.id);
                        const wasPaid = knownOrders.get(order.id);
                        const paid = isPaid(order);
                        const active = ['pending', 'paid', 'processing', 'ready'].includes(order.status);

                        if (!wasKnown && active) {
                            addNotification(order, paid);
                        } else if (wasKnown && !wasPaid && paid) {
                            addNotification(order, true);
                        }
                        knownOrders.set(order.id, paid);
                    });
            } catch (_) {
                if (errorMessage) {
                    errorMessage.textContent = cashierQrNotifications.dataset.errorMessage;
                    errorMessage.hidden = false;
                    cashierQrNotifications.hidden = false;
                }
            }
        };

        pollCashierQrOrders();
        window.setInterval(pollCashierQrOrders, 5000);
    }

    const posForm = document.querySelector('[data-pos-form]');

    if (posForm) {
        const productSelect = posForm.querySelector('[data-pos-product-select]');
        const addButton = posForm.querySelector('[data-pos-add-item]');
        const itemsContainer = posForm.querySelector('[data-pos-items]');
        const discountInput = posForm.querySelector('[name="discount_amount"]');
        const taxInput = posForm.querySelector('[name="tax_rate"]');
        const methodInputs = posForm.querySelectorAll('[name="payment_method"]');
        const receivedInput = posForm.querySelector('[name="amount_received"]');
        const text = (key) => posForm.dataset[`i18n${key}`];

        const formatRupiah = (amount) => `Rp ${Math.round(amount).toLocaleString('id-ID')}`;

        const updatePosTotals = () => {
            const emptyMessage = itemsContainer.querySelector('[data-pos-empty]');
            if (emptyMessage) {
                emptyMessage.classList.toggle('d-none', Boolean(itemsContainer.querySelector('[data-pos-line]')));
            }

            let subtotal = 0;
            itemsContainer.querySelectorAll('[data-pos-line]').forEach((line) => {
                const quantityInput = line.querySelector('[data-pos-quantity]');
                const quantity = Number(quantityInput.value || 0);
                const price = Number(line.dataset.price || 0);
                subtotal += price * quantity;
                line.querySelector('[data-pos-line-total]').textContent = formatRupiah(price * quantity);
            });

            const discount = Math.min(Number(discountInput.value || 0), subtotal);
            const taxable = Math.max(subtotal - discount, 0);
            const tax = taxable * Number(taxInput.value || 0) / 100;
            const unroundedTotal = taxable + tax;
            const total = Math.ceil(unroundedTotal / 500) * 500;
            const method = posForm.querySelector('[name="payment_method"]:checked')?.value;
            const received = Number(receivedInput.value || 0);
            document.querySelector('[data-pos-subtotal]').textContent = formatRupiah(subtotal);
            document.querySelector('[data-pos-discount]').textContent = `− ${formatRupiah(discount)}`;
            document.querySelector('[data-pos-tax]').textContent = formatRupiah(tax);
            document.querySelector('[data-pos-rounding]').textContent = `+ ${formatRupiah(total - unroundedTotal)}`;
            document.querySelector('[data-pos-total]').textContent = formatRupiah(total);
            document.querySelector('[data-pos-change]').textContent = formatRupiah(
                method === 'cash' ? Math.max(received - total, 0) : 0,
            );
        };

        addButton?.addEventListener('click', () => {
            const option = productSelect.selectedOptions[0];
            if (!option?.value) {
                Swal.fire({
                    icon: 'warning',
                    title: text('ChooseMenuItem'),
                    text: text('SelectStockItem'),
                    confirmButtonColor: '#6f4e37',
                });
                return;
            }

            const existing = [...itemsContainer.querySelectorAll('[data-pos-line]')]
                .find((line) => line.dataset.productId === option.value);
            if (existing) {
                const input = existing.querySelector('[data-pos-quantity]');
                const max = Number(input.max);
                if (Number(input.value) >= max) {
                    Swal.fire({
                        icon: 'warning',
                        title: text('NotEnoughStock'),
                        text: text('OnlyItemsAvailable').replace(':count', max),
                        confirmButtonColor: '#6f4e37',
                    });
                    return;
                }
                input.value = String(Number(input.value) + 1);
                updatePosTotals();
                return;
            }

            const lineIndex = itemsContainer.querySelectorAll('[data-pos-line]').length;
            const line = document.createElement('div');
            line.className = 'pos-line';
            line.dataset.posLine = '';
            line.dataset.productId = option.value;
            line.dataset.price = option.dataset.price;
            line.innerHTML = `
                <input type="hidden" name="items[${lineIndex}][product_id]" value="${option.value}">
                <div class="pos-line-name"><strong></strong><small class="text-muted d-block">${formatRupiah(Number(option.dataset.price))} ${text('Each')}</small></div>
                <input class="form-control pos-line-quantity" type="number" name="items[${lineIndex}][quantity]" value="1" min="1" max="${option.dataset.stock}" data-pos-quantity aria-label="${text('Quantity')}" required>
                <strong data-pos-line-total></strong>
                <button class="btn btn-sm btn-outline-danger" type="button" aria-label="${text('RemoveItem')}">${text('RemoveItem')}</button>
            `;
            line.querySelector('.pos-line-name strong').textContent = option.dataset.name;
            line.querySelector('button').addEventListener('click', () => {
                line.remove();
                itemsContainer.querySelectorAll('[data-pos-line]').forEach((row, index) => {
                    row.querySelector('input[type="hidden"]').name = `items[${index}][product_id]`;
                    row.querySelector('[data-pos-quantity]').name = `items[${index}][quantity]`;
                });
                updatePosTotals();
            });
            line.querySelector('[data-pos-quantity]').addEventListener('input', updatePosTotals);
            itemsContainer.append(line);
            updatePosTotals();
        });

        [discountInput, taxInput, receivedInput].forEach((input) => input.addEventListener('input', updatePosTotals));
        methodInputs.forEach((input) => input.addEventListener('change', () => {
            const isCash = input.value === 'cash' && input.checked;
            receivedInput.required = isCash;
            receivedInput.disabled = !isCash;
            updatePosTotals();
        }));
        const selectedMethod = posForm.querySelector('[name="payment_method"]:checked');
        if (selectedMethod) {
            receivedInput.required = selectedMethod.value === 'cash';
            receivedInput.disabled = selectedMethod.value !== 'cash';
        }
        updatePosTotals();
        posForm.addEventListener('submit', (event) => {
            if (!itemsContainer.querySelector('[data-pos-line]')) {
                event.preventDefault();
                Swal.fire({
                    icon: 'warning',
                    title: text('EmptySale'),
                    text: text('AddProductBeforeSale'),
                    confirmButtonColor: '#6f4e37',
                });
            }
        });
    }

    const qrCsrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const qrPost = async (url, body) => {
        const response = await fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': qrCsrf,
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify(body),
        });
        const payload = await response.json().catch(() => ({}));
        if (!response.ok) {
            const message = Object.values(payload.errors || {}).flat()[0]
                || payload.message
                || 'Request failed';
            throw new Error(message);
        }
        return payload;
    };
    const qrToast = (message) => {
        const toast = document.getElementById('qr-toast');
        if (!toast) {
            Swal.fire({ icon: 'error', text: message, confirmButtonColor: '#6f4e37' });
            return;
        }
        toast.textContent = message;
        toast.classList.add('is-visible');
        window.clearTimeout(toast.dataset.timer);
        toast.dataset.timer = window.setTimeout(() => toast.classList.remove('is-visible'), 3000);
    };
    const qrFormatRupiah = (value) => 'Rp ' + Number(value || 0).toLocaleString('id-ID');
    const qrUpdateBar = (cart, template) => {
        const summary = document.getElementById('qr-cart-summary');
        const link = document.getElementById('qr-cart-link');
        const count = cart?.item_count || 0;
        if (summary) {
            summary.textContent = template
                .replace(':count', count)
                .replace(':total', qrFormatRupiah(cart.total));
        }
        if (link) {
            if (count > 0) {
                link.href = link.dataset.checkoutUrl || link.href;
                link.classList.remove('is-disabled');
                link.removeAttribute('aria-disabled');
                link.removeAttribute('tabindex');
            } else {
                link.dataset.checkoutUrl = link.dataset.checkoutUrl || link.getAttribute('href');
                link.href = '#';
                link.classList.add('is-disabled');
                link.setAttribute('aria-disabled', 'true');
                link.setAttribute('tabindex', '-1');
            }
        }
    };

    document.querySelectorAll('.qr-add-form').forEach((form) => {
        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            const button = form.querySelector('button[type="submit"]');
            button.disabled = true;
            try {
                await qrPost(form.action, Object.fromEntries(new FormData(form)));
                window.location.reload();
            } catch (error) {
                button.disabled = false;
                qrToast(error.message);
            }
        });
    });

    document.querySelectorAll('[data-qr-stepper]').forEach((stepper) => {
        const updateUrlTemplate = document.body.dataset.qrUpdateTemplate || '';
        const noteUrlTemplate = document.body.dataset.qrNoteTemplate || '';
        const summaryTemplate = document.body.dataset.qrSummaryTemplate || ':count · :total';
        const index = stepper.dataset.index;

        stepper.querySelectorAll('[data-qr-qty]').forEach((button) => {
            button.addEventListener('click', async () => {
                const quantity = Number(button.dataset.qrQty);
                if (quantity < 0) {
                    return;
                }
                try {
                    const payload = await qrPost(updateUrlTemplate.replace('__INDEX__', index), { quantity });
                    const cart = payload.cart;
                    const value = stepper.querySelector('.qr-step-value');
                    const item = cart.items.find((line) => String(line.index) === String(index));
                    if (!item) {
                        window.location.reload();
                        return;
                    }
                    value.textContent = item.quantity;
                    const minus = stepper.querySelector('[data-qr-qty]:first-child');
                    const plus = stepper.querySelector('[data-qr-qty]:last-child');
                    minus.dataset.qrQty = Math.max(0, item.quantity - 1);
                    plus.dataset.qrQty = item.quantity + 1;
                    plus.disabled = item.quantity >= item.available_stock;
                    qrUpdateBar(cart, summaryTemplate);
                } catch (error) {
                    qrToast(error.message);
                }
            });
        });

        const noteForm = document.querySelector(`[data-qr-note-form][action="${noteUrlTemplate.replace('__INDEX__', index)}"]`);
        noteForm?.querySelector('.qr-note-input')?.addEventListener('change', async (event) => {
            try {
                const payload = await qrPost(noteForm.action, { note: event.target.value });
                qrUpdateBar(payload.cart, summaryTemplate);
            } catch (error) {
                qrToast(error.message);
            }
        });
    });

    const statusPage = document.querySelector('[data-qr-poll-url]');
    if (statusPage) {
        const pollUrl = statusPage.dataset.qrPollUrl;
        const hints = JSON.parse(statusPage.dataset.qrHints || '{}');
        let currentStep = Number(statusPage.dataset.qrStep || 0);

        const applyStatus = (status) => {
            const step = status === 'paid' ? 1
                : ['processing', 'ready'].includes(status) ? 2
                : status === 'completed' ? 3
                : 0;
            const hint = document.getElementById('qr-status-hint');
            if (hint) {
                hint.textContent = status === 'cancelled' ? (hints.cancelled || '') : (hints[String(step)] || '');
            }
            document.querySelectorAll('#qr-steps .qr-step').forEach((node) => {
                const nodeStep = Number(node.dataset.step);
                node.classList.toggle('is-done', nodeStep <= step);
                node.classList.toggle('is-current', nodeStep === step);
            });
            currentStep = step;
            return step;
        };

        const pollStatus = async () => {
            try {
                const response = await fetch(pollUrl, { headers: { Accept: 'application/json' } });
                if (!response.ok) {
                    return;
                }
                const payload = await response.json();
                if (payload.step !== currentStep || payload.status === 'cancelled') {
                    applyStatus(payload.status);
                }
                if (['completed', 'cancelled'].includes(payload.status)) {
                    window.clearInterval(timer);
                }
            } catch (_) {
                return;
            }
        };
        const timer = window.setInterval(pollStatus, 5000);
    }

    const qrOrdersBoard = document.querySelector('[data-qr-orders-poll-url]');
    if (qrOrdersBoard) {
        const pollUrl = qrOrdersBoard.dataset.qrOrdersPollUrl;
        const list = document.getElementById('qr-orders-list');
        const csrfToken = qrOrdersBoard.dataset.csrfToken || qrCsrf;
        let lastSignature = '';
        const escapeHtml = (value) => String(value ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');

        const renderOrders = (orders) => {
            if (!list) {
                return;
            }
            if (!orders.length) {
                list.innerHTML = `<div class="qr-empty-orders">${qrOrdersBoard.dataset.emptyText || ''}</div>`;
                return;
            }
            list.innerHTML = orders.map((order) => {
                const steps = order.status === 'pending'
                    ? `<form method="POST" action="${order.confirm_url}" class="d-inline qr-order-action">`
                        + `<input type="hidden" name="_token" value="${csrfToken}">`
                        + `<button type="submit" class="btn btn-sm qr-confirm-btn">${qrOrdersBoard.dataset.confirmText || ''}</button></form>`
                    : order.status === 'paid'
                        ? `<form method="POST" action="${order.status_url}" class="d-inline qr-order-action">`
                            + `<input type="hidden" name="_token" value="${csrfToken}">`
                            + `<input type="hidden" name="status" value="processing">`
                            + `<button type="submit" class="btn btn-sm btn-outline-primary">${qrOrdersBoard.dataset.processingText || ''}</button></form>`
                        : ['processing', 'ready'].includes(order.status)
                            ? `<form method="POST" action="${order.status_url}" class="d-inline qr-order-action">`
                                + `<input type="hidden" name="_token" value="${csrfToken}">`
                                + `<input type="hidden" name="status" value="completed">`
                                + `<button type="submit" class="btn btn-sm qr-complete-btn">${qrOrdersBoard.dataset.completedText || ''}</button></form>`
                            : '';
                const items = order.items.map((item) => `${item.quantity}× ${escapeHtml(item.name)}${item.notes ? ' (' + escapeHtml(item.notes) + ')' : ''}`).join(', ');
                const badgeClass = order.status === 'pending' ? 'qr-status-wait'
                    : order.status === 'completed' ? 'qr-status-done'
                    : order.status === 'cancelled' ? 'qr-status-cancel'
                    : 'qr-status-active';
                return `<article class="qr-order-card" data-order-id="${order.id}">
                    <div class="qr-order-card-top">
                        <div>
                            <span class="qr-order-table">${escapeHtml(order.table_number)}</span>
                            <span class="qr-order-type">${escapeHtml(order.type_label)}</span>
                        </div>
                        <span class="qr-order-status ${badgeClass}">${escapeHtml(order.status_label)}</span>
                    </div>
                    <div class="qr-order-number">${escapeHtml(order.order_number)} · ${escapeHtml(order.created_at)}</div>
                    <div class="qr-order-customer">${escapeHtml(order.customer_name)} · ${escapeHtml(order.payment_method)}</div>
                    <div class="qr-order-items">${items}</div>
                    <div class="qr-order-card-bottom">
                        <strong>${escapeHtml(order.total_formatted)}</strong>
                        <div class="qr-order-actions">
                            <a href="${order.receipt_url}" target="_blank" class="btn btn-sm btn-outline-secondary">${qrOrdersBoard.dataset.receiptText || ''}</a>
                            ${steps}
                        </div>
                    </div>
                </article>`;
            }).join('');
        };

        const pollOrders = async () => {
            try {
                const response = await fetch(pollUrl, { headers: { Accept: 'application/json' } });
                if (!response.ok) {
                    return;
                }
                const payload = await response.json();
                const signature = JSON.stringify(payload.orders.map((o) => [o.id, o.status, o.payment_status, o.updated_at]));
                if (signature !== lastSignature) {
                    lastSignature = signature;
                    renderOrders(payload.orders);
                }
            } catch (_) {
                return;
            }
        };

        pollOrders();
        window.setInterval(pollOrders, 5000);
    }
});
