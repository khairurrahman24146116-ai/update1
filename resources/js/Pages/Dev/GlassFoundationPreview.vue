<template>
  <AppShell title="Preview Glass Foundation">
    <section class="glass glass--strong p-6 md:p-8 relative overflow-hidden">
      <div class="bubble" style="width:120px;height:120px;top:-24px;right:8%;" aria-hidden="true"></div>
      <div class="bubble" style="width:72px;height:72px;bottom:-18px;right:24%;opacity:.55" aria-hidden="true"></div>
      <p class="text-xs font-bold tracking-[0.12em] uppercase text-on-surface-variant">Fondasi Prompt 2</p>
      <h2 class="text-[clamp(30px,4vw,44px)] font-extrabold leading-tight mt-2">Halo, Preview Glass! 👋</h2>
      <p class="text-on-surface-variant mt-2 max-w-2xl">Contoh permukaan kaca mint di atas latar portal. Kartu ini memakai <code>.glass--strong</code>, kartu di bawah memakai <code>.glass</code>.</p>
      <button type="button" class="mt-5 inline-flex items-center gap-2 px-5 py-3 rounded-full text-white font-bold" style="background:linear-gradient(135deg,var(--color-primary-hover),var(--color-primary));box-shadow:0 10px 24px rgba(14,154,71,.22)">
        Tombol Contoh
        <span class="material-symbols-outlined !w-4 !h-4">arrow_forward</span>
      </button>
    </section>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
      <article class="glass p-5">
        <div class="w-14 h-14 rounded-[16px] flex items-center justify-center" style="background:linear-gradient(145deg,rgba(143,217,139,.35),rgba(14,154,71,.12));color:var(--color-primary)">
          <span class="material-symbols-outlined">groups</span>
        </div>
        <div class="text-3xl font-extrabold mt-4" style="font-variant-numeric:tabular-nums">128</div>
        <div class="text-sm text-on-surface-variant">Contoh kartu statistik</div>
      </article>
      <article class="glass p-5">
        <div class="w-14 h-14 rounded-[16px] flex items-center justify-center" style="background:linear-gradient(145deg,rgba(253,182,43,.28),rgba(253,182,43,.10));color:var(--color-secondary)">
          <span class="material-symbols-outlined">payments</span>
        </div>
        <div class="text-3xl font-extrabold mt-4" style="font-variant-numeric:tabular-nums">Rp 12.500.000</div>
        <div class="text-sm text-on-surface-variant">Contoh kartu uang</div>
      </article>
      <article class="glass p-5">
        <p class="font-bold mb-2">Cek kontras</p>
        <p class="text-sm text-on-surface">Teks utama di atas kaca.</p>
        <p class="text-sm text-on-surface-variant mt-1">Teks muted di atas kaca.</p>
      </article>
    </div>
  </AppShell>
</template>

<script setup>
import AppShell from '../../Components/AppShell.vue'
</script>