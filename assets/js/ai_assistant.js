// assets/js/ai_assistant.js
(function () {
    'use strict';

    var stream = document.getElementById('chatStream');
    var form = document.getElementById('aiChatForm');
    var input = document.getElementById('aiQueryInput');
    var voiceBtn = document.getElementById('aiVoiceBtn');
    if (!stream || !form || !input) return;

    function escapeHtml(str) {
        return String(str || '').replace(/[&<>"']/g, function (m) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m];
        });
    }

    function formatSimpleMarkdown(str) {
        return escapeHtml(str)
            .replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>')
            .replace(/`(.+?)`/g, '<code class="px-1.5 py-0.5 rounded bg-surface-subtle text-primary font-semibold">$1</code>')
            .replace(/\n/g, '<br>');
    }

    function scrollToBottom() {
        stream.scrollTop = stream.scrollHeight;
        window.scrollTo({ top: document.body.scrollHeight, behavior: 'smooth' });
    }

    function appendUserBubble(text) {
        var now = new Date();
        var hhmm = String(now.getHours()).padStart(2, '0') + ':' + String(now.getMinutes()).padStart(2, '0');
        var wrap = document.createElement('div');
        wrap.className = 'flex justify-end';
        wrap.innerHTML =
            '<div class="max-w-[85%] bg-primary text-on-primary rounded-2xl rounded-tr-xs px-4 py-3 shadow-sm">' +
            '<p class="text-sm leading-relaxed">' + escapeHtml(text) + '</p>' +
            '<span class="block text-right text-[10px] opacity-80 mt-1">' + hhmm + '</span>' +
            '</div>';
        stream.appendChild(wrap);
        scrollToBottom();
    }

    function appendBotBubble(data) {
        var now = new Date();
        var hhmm = String(now.getHours()).padStart(2, '0') + ':' + String(now.getMinutes()).padStart(2, '0');
        var cardsHtml = '';

        if (Array.isArray(data.items) && data.items.length > 0) {
            cardsHtml += '<div class="flex flex-col gap-2.5 mt-3">';
            data.items.forEach(function (item) {
                var img = item.image_url ? escapeHtml(item.image_url) : 'public/assets/images/djambu-fresca.jpg';
                cardsHtml +=
                    '<div class="bg-surface-container-low p-2.5 rounded-xl flex gap-3 items-center border border-border-subtle/70">' +
                    '<img src="' + img + '" alt="' + escapeHtml(item.name) + '" class="w-16 h-16 rounded-lg object-cover shrink-0 bg-surface-variant">' +
                    '<div class="flex-1 min-w-0">' +
                    '<div class="flex items-center justify-between gap-1">' +
                    '<h4 class="text-sm font-bold text-text-main truncate">' + escapeHtml(item.name) + '</h4>' +
                    '<span class="text-[10px] px-1.5 py-0.5 rounded bg-surface-subtle text-text-muted shrink-0">' + escapeHtml(item.category_name) + '</span>' +
                    '</div>' +
                    '<p class="text-xs text-text-muted line-clamp-1 mt-0.5">' + escapeHtml(item.description || '') + '</p>' +
                    '<div class="flex items-center justify-between mt-2">' +
                    '<span class="text-sm font-bold text-primary">' + escapeHtml(item.formatted_price) + '</span>' +
                    '<button type="button" onclick="window.addToCartRequest({menu_item_id:' + Number(item.id) + ', quantity:1})" class="h-8 px-3 rounded-lg bg-primary hover:bg-brand-primary-hover text-white text-xs font-semibold flex items-center gap-1 active:scale-95 transition-transform">' +
                    '<span class="material-symbols-outlined text-[15px]">add</span> Tambah' +
                    '</button>' +
                    '</div>' +
                    '</div>' +
                    '</div>';
            });
            cardsHtml += '</div>';
        }

        var linksHtml = '';
        if (Array.isArray(data.fallback_links) && data.fallback_links.length > 0) {
            linksHtml += '<div class="flex flex-wrap gap-2 mt-3">';
            data.fallback_links.forEach(function (lnk) {
                var target = lnk.external ? ' target="_blank" rel="noopener noreferrer"' : '';
                linksHtml += '<a href="' + escapeHtml(lnk.url) + '"' + target + ' class="inline-flex items-center gap-1 px-3 py-1.5 rounded-full bg-surface-subtle hover:bg-surface-container-high text-primary text-xs font-semibold border border-border-subtle">' +
                    escapeHtml(lnk.label) + ' <span class="material-symbols-outlined text-[14px]">arrow_forward</span></a>';
            });
            linksHtml += '</div>';
        }

        var providerLabel = data.provider === 'gemini' ? ' • Gemini AI' : (data.provider === 'fallback' ? ' • Mode Lokal' : '');
        var wrap = document.createElement('div');
        wrap.className = 'flex items-start gap-2.5 max-w-[95%]';
        wrap.innerHTML =
            '<div class="w-8 h-8 rounded-full bg-surface-subtle text-primary shrink-0 flex items-center justify-center mt-1 border border-border-subtle">' +
            '<span class="material-symbols-outlined text-[17px]">smart_toy</span>' +
            '</div>' +
            '<div class="flex-1 min-w-0">' +
            '<div class="bg-surface-card rounded-2xl rounded-tl-xs p-4 shadow-sm border border-border-subtle/80 text-text-main">' +
            '<p class="text-sm leading-relaxed">' + formatSimpleMarkdown(data.reply || '') + '</p>' +
            cardsHtml +
            linksHtml +
            '</div>' +
            '<span class="block text-[10px] text-text-muted mt-1 ml-2">' + hhmm + providerLabel + '</span>' +
            '</div>';
        stream.appendChild(wrap);
        scrollToBottom();
    }

    async function sendQuery(text) {
        var trimmed = text.trim();
        if (!trimmed) return;
        appendUserBubble(trimmed);
        input.value = '';

        var typingEl = document.createElement('div');
        typingEl.className = 'flex items-start gap-2.5 max-w-[95%]';
        typingEl.innerHTML =
            '<div class="w-8 h-8 rounded-full bg-surface-subtle text-primary shrink-0 flex items-center justify-center mt-1 border border-border-subtle">' +
            '<span class="material-symbols-outlined text-[17px]">smart_toy</span></div>' +
            '<div class="bg-surface-card rounded-2xl rounded-tl-xs px-4 py-3 shadow-sm border border-border-subtle/80 text-xs text-text-muted italic">Djambu AI sedang mencari rekomendasi...</div>';
        stream.appendChild(typingEl);
        scrollToBottom();

        try {
            var data = await window.apiPost('api/ai_query.php', { query: trimmed });
            if (typingEl.parentNode) typingEl.parentNode.removeChild(typingEl);
            if (!data || !data.ok) {
                appendBotBubble({
                    reply: (data && data.message) || 'Maaf, asisten sedang sibuk. Silakan cek katalog menu langsung.',
                    fallback_links: [{ label: 'Buka Menu', url: 'index.php?page=menu' }]
                });
                return;
            }
            appendBotBubble(data);
        } catch (err) {
            if (typingEl.parentNode) typingEl.parentNode.removeChild(typingEl);
            appendBotBubble({
                reply: 'Maaf, koneksi ke Djambu AI terputus. Kamu tetap bisa memesan langsung dari katalog menu ya!',
                fallback_links: [{ label: 'Buka Menu', url: 'index.php?page=menu' }]
            });
        }
    }

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        sendQuery(input.value);
    });

    window.askQuickPrompt = function (btn) {
        var text = btn.getAttribute('data-prompt') || btn.textContent;
        sendQuery(text);
    };

    // Voice input support with clean fallback (US-10 / E-13)
    if (voiceBtn) {
        var SpeechRec = window.SpeechRecognition || window.webkitSpeechRecognition;
        if (!SpeechRec) {
            voiceBtn.title = 'Input suara tidak didukung browser ini, silakan ketik.';
            voiceBtn.addEventListener('click', function () {
                if (window.showToast) window.showToast('Browser tidak mendukung suara. Gunakan ketik manual.', true);
                input.focus();
            });
        } else {
            voiceBtn.addEventListener('click', function () {
                try {
                    var rec = new SpeechRec();
                    rec.lang = 'id-ID';
                    rec.interimResults = false;
                    rec.maxAlternatives = 1;
                    voiceBtn.classList.add('animate-pulse', 'bg-primary', 'text-white');
                    rec.onresult = function (evt) {
                        var transcript = evt.results[0][0].transcript;
                        input.value = transcript;
                        input.focus();
                        if (window.showToast) window.showToast('Suara terdeteksi: "' + transcript + '". Tekan kirim.');
                    };
                    rec.onerror = function () {
                        if (window.showToast) window.showToast('Izin mikrofon ditolak atau tidak tersedia. Ketik manual ya.', true);
                    };
                    rec.onend = function () {
                        voiceBtn.classList.remove('animate-pulse', 'bg-primary', 'text-white');
                    };
                    rec.start();
                } catch (e) {
                    if (window.showToast) window.showToast('Input suara gagal dimulai.', true);
                }
            });
        }
    }
})();
