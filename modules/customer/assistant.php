<?php
// modules/customer/assistant.php (SCR-07: Asisten AI Rekomendasi Menu)
declare(strict_types=1);
?>
<div class="max-w-2xl mx-auto flex flex-col gap-4">
    <!-- Personality Header Badge -->
    <section class="bg-surface-container-low rounded-2xl p-4 border border-border-subtle shadow-sm flex items-start gap-3">
        <div class="relative shrink-0 w-11 h-11 rounded-full bg-primary text-white flex items-center justify-center shadow-sm">
            <span class="material-symbols-outlined text-[22px]">coffee</span>
            <span class="material-symbols-outlined absolute -top-1 -right-1 text-tertiary-fixed text-[16px]">auto_awesome</span>
        </div>
        <div class="flex-1">
            <div class="flex items-center gap-2">
                <h2 class="text-base font-bold text-text-main">Djambu AI</h2>
                <span class="bg-status-success-bg text-status-success text-[11px] px-2 py-0.5 rounded-full font-semibold flex items-center gap-1">
                    <span class="w-1.5 h-1.5 rounded-full bg-status-success animate-ping"></span> Gemini AI • Terkurasi DB
                </span>
            </div>
            <p class="text-xs text-text-muted mt-1 leading-relaxed">
                Tanyakan rekomendasi kopi sesuai budget, menu non-kopi, camilan nugas, jam buka, atau fasilitas WiFi &amp; colokan. Semua harga diambil langsung dari katalog resmi.
            </p>
        </div>
    </section>

    <!-- Quick Prompt Pills -->
    <section class="flex items-center gap-2 overflow-x-auto no-scrollbar pb-1">
        <button type="button" onclick="askQuickPrompt(this)" data-prompt="Kopi segar di bawah 18rb" class="shrink-0 bg-surface-card hover:bg-surface-subtle border border-border-subtle px-3.5 py-2 rounded-full text-xs font-semibold text-text-main shadow-xs">
            ☕ Kopi segar di bawah 18rb
        </button>
        <button type="button" onclick="askQuickPrompt(this)" data-prompt="Rekomendasi menu manis buat nugas" class="shrink-0 bg-surface-card hover:bg-surface-subtle border border-border-subtle px-3.5 py-2 rounded-full text-xs font-semibold text-text-main shadow-xs">
            💻 Menu manis buat nugas
        </button>
        <button type="button" onclick="askQuickPrompt(this)" data-prompt="Minuman non-kopi yang tersedia" class="shrink-0 bg-surface-card hover:bg-surface-subtle border border-border-subtle px-3.5 py-2 rounded-full text-xs font-semibold text-text-main shadow-xs">
            🍵 Minuman non-kopi
        </button>
        <button type="button" onclick="askQuickPrompt(this)" data-prompt="Makanan murah di bawah 15rb" class="shrink-0 bg-surface-card hover:bg-surface-subtle border border-border-subtle px-3.5 py-2 rounded-full text-xs font-semibold text-text-main shadow-xs">
            🍜 Makanan &lt; 15rb
        </button>
        <button type="button" onclick="askQuickPrompt(this)" data-prompt="Ada WiFi dan colokan?" class="shrink-0 bg-surface-card hover:bg-surface-subtle border border-border-subtle px-3.5 py-2 rounded-full text-xs font-semibold text-text-main shadow-xs">
            ⚡ WiFi &amp; Colokan
        </button>
    </section>

    <!-- Chat Stream -->
    <div id="chatStream" class="flex flex-col gap-3 min-h-[280px]">
        <div class="flex items-start gap-2.5 max-w-[95%]">
            <div class="w-8 h-8 rounded-full bg-surface-subtle text-primary shrink-0 flex items-center justify-center mt-1 border border-border-subtle">
                <span class="material-symbols-outlined text-[17px]">smart_toy</span>
            </div>
            <div class="bg-surface-card rounded-2xl rounded-tl-xs p-4 shadow-sm border border-border-subtle/80 text-sm leading-relaxed">
                Halo Meja <strong><?= e($tableNumber) ?></strong>! Saya Djambu AI. Lagi cari kopi susu yang creamy, mocktail segar di bawah Rp18.000, atau camilan buat nugas? Silakan ketik pertanyaanmu di bawah ya.
            </div>
        </div>
    </div>

    <!-- Input Bar -->
    <form id="aiChatForm" class="sticky bottom-16 bg-surface-card p-2 rounded-2xl border border-border-subtle shadow-md flex items-center gap-2">
        <button type="button" id="aiVoiceBtn" title="Input Suara (jika didukung browser)" class="w-10 h-10 rounded-xl bg-surface-subtle text-primary flex items-center justify-center shrink-0 hover:bg-surface-container">
            <span class="material-symbols-outlined text-[20px]">mic</span>
        </button>
        <input id="aiQueryInput" type="text" autocomplete="off" placeholder="Tanya menu, budget, jam buka, WiFi..." class="flex-1 h-10 px-2 bg-transparent text-sm focus:outline-none">
        <button type="submit" class="h-10 px-4 rounded-xl bg-primary hover:bg-brand-primary-hover text-white text-xs font-bold flex items-center gap-1 shrink-0">
            <span>Kirim</span>
            <span class="material-symbols-outlined text-[16px]">send</span>
        </button>
    </form>
</div>

<script src="assets/js/ai_assistant.js"></script>
