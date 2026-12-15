// assets/js/main.js
(function () {
    'use strict';

    window.getCsrfToken = function () {
        return document.body.getAttribute('data-csrf') || '';
    };

    window.showToast = function (message, isError) {
        var toast = document.getElementById('djambuToast');
        var text = document.getElementById('djambuToastText');
        if (!toast || !text) return;
        text.textContent = message;
        toast.classList.remove('hidden', 'bg-text-main', 'bg-status-error');
        toast.classList.add(isError ? 'bg-status-error' : 'bg-text-main');
        clearTimeout(window.__djambuToastTimer);
        window.__djambuToastTimer = setTimeout(function () {
            toast.classList.add('hidden');
        }, 2800);
    };

    window.updateCartBadge = function (count) {
        var badge = document.getElementById('headerCartBadge');
        if (badge) {
            badge.textContent = String(count);
            if (count > 0) {
                badge.classList.remove('hidden');
            } else {
                badge.classList.add('hidden');
            }
        }
        var floatingCart = document.getElementById('floatingCartBar');
        var floatingCount = document.getElementById('floatingCartCount');
        if (floatingCart && floatingCount) {
            floatingCount.textContent = count + ' item';
            if (count > 0) {
                floatingCart.classList.remove('hidden');
            } else {
                floatingCart.classList.add('hidden');
            }
        }
    };

    window.addToCartRequest = async function (payload) {
        try {
            var res = await fetch('api/cart_action.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': window.getCsrfToken()
                },
                body: JSON.stringify(Object.assign({ action: 'add', csrf_token: window.getCsrfToken() }, payload))
            });
            var data = await res.json();
            if (!res.ok || !data.ok) {
                window.showToast(data.message || 'Gagal menambahkan item', true);
                return null;
            }
            window.updateCartBadge(data.cart_count || 0);
            window.showToast(data.message || 'Ditambahkan ke keranjang');
            return data;
        } catch (err) {
            window.showToast('Koneksi bermasalah. Coba lagi.', true);
            return null;
        }
    };

    // Table Modal Controls
    window.openTableModal = function () {
        var m = document.getElementById('tableModal');
        if (m) m.classList.remove('hidden');
    };

    window.closeTableModal = function () {
        var m = document.getElementById('tableModal');
        if (m) m.classList.add('hidden');
    };

    window.selectTableNumber = async function (tableNum) {
        var msg = document.getElementById('tableModalMsg');
        try {
            var res = await fetch('api/table_action.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': window.getCsrfToken()
                },
                body: JSON.stringify({ table_number: tableNum, csrf_token: window.getCsrfToken() })
            });
            var data = await res.json();
            if (!res.ok || !data.ok) {
                if (msg) {
                    msg.textContent = data.message || 'Nomor meja tidak valid';
                    msg.className = 'text-xs mt-2 text-status-error font-medium';
                    msg.classList.remove('hidden');
                }
                return;
            }
            var badge = document.getElementById('headerTableBadge');
            if (badge) badge.textContent = 'Meja ' + data.table.table_number;
            window.closeTableModal();
            window.showToast(data.message);
            setTimeout(function () { window.location.reload(); }, 450);
        } catch (err) {
            window.showToast('Gagal mengganti meja.', true);
        }
    };

    document.addEventListener('DOMContentLoaded', function () {
        var openBtn = document.getElementById('openTableModalBtn');
        if (openBtn) openBtn.addEventListener('click', window.openTableModal);

        var homeBtn = document.getElementById('btnGantiMejaHome');
        if (homeBtn) homeBtn.addEventListener('click', window.openTableModal);

        var manualForm = document.getElementById('manualTableForm');
        if (manualForm) {
            manualForm.addEventListener('submit', function (e) {
                e.preventDefault();
                var input = document.getElementById('manualTableInput');
                if (input && input.value.trim() !== '') {
                    window.selectTableNumber(input.value.trim());
                }
            });
        }
    });
})();
