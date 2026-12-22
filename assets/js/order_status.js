// assets/js/order_status.js
(function () {
    'use strict';

    var container = document.getElementById('orderTrackerRoot');
    if (!container) return;

    var orderCode = container.getAttribute('data-order-code');
    if (!orderCode) return;

    var pollTimer = null;

    function applyStepState(step) {
        for (var i = 1; i <= 3; i++) {
            var row = document.getElementById('stepRow' + i);
            var iconWrap = document.getElementById('stepIcon' + i);
            var timeBadge = document.getElementById('stepBadge' + i);
            if (!row || !iconWrap) continue;

            if (i < step || (step === 3 && i === 3)) {
                row.classList.remove('opacity-50');
                iconWrap.className = 'w-7 h-7 rounded-full bg-status-success text-white flex items-center justify-center shrink-0 shadow-xs';
                if (timeBadge) timeBadge.textContent = (i === 3 && step === 3) ? 'Siap!' : 'Selesai';
            } else if (i === step) {
                row.classList.remove('opacity-50');
                iconWrap.className = 'w-7 h-7 rounded-full bg-primary text-white flex items-center justify-center shrink-0 shadow-sm ring-4 ring-primary-fixed animate-pulse';
                if (timeBadge) timeBadge.textContent = 'Aktif';
            } else {
                row.classList.add('opacity-50');
                iconWrap.className = 'w-7 h-7 rounded-full bg-surface-container-high text-text-muted flex items-center justify-center shrink-0';
                if (timeBadge) timeBadge.textContent = 'Menunggu';
            }
        }
    }

    async function fetchOrderStatus() {
        try {
            var res = await fetch('api/order_poll.php?code=' + encodeURIComponent(orderCode), {
                cache: 'no-store',
                credentials: 'same-origin'
            });
            var data = await res.json();
            if (!res.ok || !data.ok) return;

            var statusLabel = document.getElementById('liveStatusLabel');
            var statusDesc = document.getElementById('liveStatusDesc');
            var estEl = document.getElementById('liveEstimatedMinutes');
            var queueEl = document.getElementById('liveQueueAhead');
            var progressEl = document.getElementById('liveProgressBar');

            if (statusLabel) statusLabel.textContent = data.status_label;
            if (statusDesc) statusDesc.textContent = data.status_desc;
            if (estEl) {
                estEl.textContent = data.order_status === 'ready' || data.order_status === 'completed'
                    ? 'Siap!'
                    : '~ ' + data.estimated_minutes + ' Menit';
            }
            if (queueEl) {
                queueEl.textContent = data.ahead_count > 0
                    ? data.ahead_count + ' pesanan sebelum kamu'
                    : 'Pesananmu urutan terdepan!';
            }
            if (progressEl) {
                var pct = data.step === 1 ? '33%' : (data.step === 2 ? '66%' : (data.step >= 3 ? '100%' : '10%'));
                progressEl.style.width = pct;
            }

            applyStepState(data.step || 0);

            if (data.order_status === 'completed' || data.order_status === 'cancelled') {
                clearInterval(pollTimer);
            }
        } catch (err) {
            // Abaikan error sementara saat polling
        }
    }

    var refreshBtn = document.getElementById('btnRefreshOrder');
    if (refreshBtn) {
        refreshBtn.addEventListener('click', function () {
            fetchOrderStatus();
            if (window.showToast) window.showToast('Status pesanan diperbarui');
        });
    }

    fetchOrderStatus();
    pollTimer = setInterval(fetchOrderStatus, 5000);
})();
