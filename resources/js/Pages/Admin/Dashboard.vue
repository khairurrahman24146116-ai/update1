<template>
<AppShell title="Dashboard Admin">
  <template #topbar-search>
    <label class="dashboard-search glass" aria-label="Cari modul manajemen">
      <span class="material-symbols-outlined dashboard-search__icon" aria-hidden="true">search</span>
      <input v-model="query" type="search" placeholder="Cari modul manajemen..." class="dashboard-search__input" />
    </label>
  </template>

  <template #page-actions>
    <router-link to="/app/admin/settings" class="portal-btn portal-btn--primary">
      <span class="material-symbols-outlined !w-4 !h-4" aria-hidden="true">settings</span>
      Pengaturan
    </router-link>
  </template>

  <section class="hero-card glass--strong">
    <div class="hero-copy">
      <p class="hero-eyebrow">Ringkasan sistem</p>
      <h2 class="hero-greeting">Halo, {{ displayName }}! <span aria-hidden="true">👋</span></h2>
      <p class="hero-desc">Ringkasan data sistem yang diambil langsung dari basis data sekolah.</p>
      <router-link to="/app/admin/settings" class="portal-btn portal-btn--primary hero-cta">
        Buka Pengaturan
        <span class="material-symbols-outlined !w-4 !h-4" aria-hidden="true">arrow_forward</span>
      </router-link>
    </div>
    <div class="hero-art" aria-hidden="true">
      <svg viewBox="0 0 360 240" fill="none" xmlns="http://www.w3.org/2000/svg" class="hero-art__svg">
        <defs>
          <linearGradient id="hg1" x1="40" y1="20" x2="320" y2="220" gradientUnits="userSpaceOnUse">
            <stop stop-color="var(--color-primary)" stop-opacity="0.28"/>
            <stop offset="1" stop-color="var(--color-primary)" stop-opacity="0.04"/>
          </linearGradient>
          <linearGradient id="hg2" x1="120" y1="40" x2="280" y2="220" gradientUnits="userSpaceOnUse">
            <stop stop-color="var(--color-on-primary)" stop-opacity="0.55"/>
            <stop offset="1" stop-color="var(--color-primary-container)" stop-opacity="0.15"/>
          </linearGradient>
        </defs>
        <ellipse cx="220" cy="190" rx="150" ry="44" fill="url(#hg1)"/>
        <path d="M70 170C110 120 150 195 190 145C230 95 270 160 320 110" stroke="var(--color-primary)" stroke-opacity="0.25" stroke-width="28" stroke-linecap="round"/>
        <path d="M70 170C110 120 150 195 190 145C230 95 270 160 320 110" stroke="url(#hg2)" stroke-width="2.5" stroke-linecap="round"/>
        <circle cx="268" cy="72" r="34" fill="var(--color-on-primary)" fill-opacity="0.28" stroke="var(--color-on-primary)" stroke-opacity="0.45"/>
        <circle cx="92" cy="92" r="20" fill="var(--color-primary-container)" fill-opacity="0.35" stroke="var(--color-on-primary)" stroke-opacity="0.35"/>
        <circle cx="304" cy="148" r="14" fill="var(--color-on-primary)" fill-opacity="0.22"/>
      </svg>
    </div>
  </section>

  <div class="stats-grid">
    <article v-for="s in stats" :key="s.label" class="stat-card glass">
      <div class="stat-icon" :class="statIconClass(s.label)">
        <span class="material-symbols-outlined" aria-hidden="true">{{ statIcon(s.label) }}</span>
      </div>
      <div class="stat-body">
        <div class="stat-value" style="font-variant-numeric: tabular-nums">{{ s.value }}</div>
        <div class="stat-label">{{ s.label }}</div>
        <div class="stat-desc">{{ s.desc }}</div>
      </div>
    </article>
  </div>

  <section class="dashboard-section">
    <h2 class="section-title"><span class="material-symbols-outlined section-title__icon" aria-hidden="true">folder_special</span> Kelola Data Manajemen</h2>
    <div class="module-grid">
      <router-link v-for="m in filteredManajemen" :key="m.to" :to="m.to" class="module-card glass">
        <span class="module-card__icon"><span class="material-symbols-outlined" aria-hidden="true">{{ m.icon }}</span></span>
        <div class="module-card__title">{{ m.label }}</div>
        <div class="module-card__desc">{{ m.desc }}</div>
        <div class="module-card__cta">Kelola <span class="material-symbols-outlined !w-4 !h-4" aria-hidden="true">arrow_forward</span></div>
      </router-link>
    </div>
  </section>

  <section class="dashboard-section">
    <h2 class="section-title"><span class="material-symbols-outlined section-title__icon" aria-hidden="true">public</span> Pengaturan & Konten Publik</h2>
    <div class="module-grid">
      <router-link v-for="m in filteredKonten" :key="m.to" :to="m.to" class="module-card glass">
        <span class="module-card__icon"><span class="material-symbols-outlined" aria-hidden="true">{{ m.icon }}</span></span>
        <div class="module-card__title">{{ m.label }}</div>
        <div class="module-card__desc">{{ m.desc }}</div>
        <div class="module-card__cta">Buka <span class="material-symbols-outlined !w-4 !h-4" aria-hidden="true">arrow_forward</span></div>
      </router-link>
    </div>
  </section>

  <section class="access-card glass">
    <div class="access-card__info">
      <span class="access-card__icon"><span class="material-symbols-outlined" aria-hidden="true">lock</span></span>
      <div>
        <span class="access-card__title">Akses Admin</span>
        <span class="access-card__desc">Modul terlindungi oleh peran admin</span>
      </div>
    </div>
    <router-link to="/app/admin/settings" class="portal-btn portal-btn--primary">Buka Pengaturan Sistem</router-link>
  </section>
</AppShell>
</template>
<script setup>
import { ref, computed, onMounted } from 'vue'
import AppShell from '../../Components/AppShell.vue'
import { useAuth } from '../../composables/useAuth.js'
import { canAccessAdminModule } from '../../permissions.js'
const { user, can } = useAuth()
const query = ref('')
const displayName = computed(() => user.value?.name || 'Admin')
const stats = ref([
  { code:'SANTRI TERDAFTAR', value:'—', label:'Santri', desc:'Terdaftar di SIA' },
  { code:'GURU AKTIF', value:'—', label:'Guru', desc:'Asatidz & Tendik' },
  { code:'AKUN PORTAL', value:'—', label:'Akun Portal', desc:'Semua peran aktif' },
  { code:'JADWAL MAPEL', value:'—', label:'Jadwal Mapel', desc:'Pertemuan terjadwal' },
])

function statIcon(label) {
  return { Santri: 'school', Guru: 'person', 'Akun Portal': 'group', 'Jadwal Mapel': 'calendar_month' }[label] || 'insights'
}
function statIconClass(label) {
  return label === 'SPP' || label === 'Pemasukan' ? 'stat-icon--gold' : 'stat-icon--green'
}

onMounted(async () => {
  if (can('students.view')) {
    try {
      const st = await fetch('/api/students?per_page=1').then((r) => (r.ok ? r.json() : null))
      if (st && typeof st.total === 'number') stats.value[0].value = st.total.toLocaleString('id-ID')
    } catch {}
  }
  if (can('schedules.view')) {
    try {
      const jd = await fetch('/api/schedules?per_page=1').then((r) => (r.ok ? r.json() : null))
      if (jd && typeof jd.total === 'number') stats.value[3].value = jd.total.toLocaleString('id-ID')
    } catch {}
  }
  if (can('users.view')) {
    try {
      const acc = await fetch('/api/users/stats').then((r) => (r.ok ? r.json() : null))
      if (acc) {
        stats.value[2].value = Number(acc.total).toLocaleString('id-ID')
        stats.value[1].value = Number(acc.guru).toLocaleString('id-ID')
      }
    } catch {}
  }
})
const manajemen = [
  { to:'/app/admin/students?status=aktif', label:'Data Santri', desc:'Kelola santri aktif & detail', icon:'school', bg:'bg-primary-fixed', permission:'students.update' },
  { to:'/app/admin/kelas', label:'Kelas', desc:'Master kelas & tahun ajaran', icon:'meeting_room', bg:'bg-surface-container', permission:'classrooms.update' },
  { to:'/app/admin/mapel', label:'Mata Pelajaran', desc:'Master mapel & kode', icon:'menu_book', bg:'bg-surface-container-low', permission:'subjects.update' },
  { to:'/app/admin/teachers', label:'Data Guru', desc:'Kelola Asatidz & status akun', icon:'person', bg:'bg-secondary-container', permission:'teachers.update' },
  { to:'/app/operator/akun', label:'Akun & Hak Akses', desc:'Peran, unit, jabatan & status akun', icon:'manage_accounts', bg:'bg-tertiary-fixed', permission:'users.update' },
  { to:'/app/bendahara', label:'Keuangan & SPP', desc:'Pemasukan, pengeluaran, tagihan & laporan', icon:'account_balance_wallet', bg:'bg-primary-fixed', permission:'finance.view' },
  { to:'/app/admin/import-siswa', label:'Import Siswa', desc:'Template, preview & import XLSX', icon:'upload_file', bg:'bg-secondary-container', permission:'students.import' },
  { to:'/app/admin/schedules', label:'Jadwal Pelajaran', desc:'Kelola jadwal mengajar harian', icon:'calendar_month', bg:'bg-primary-fixed', permission:'schedules.update' },
  { to:'/app/admin/kesejahteraan', label:'Kesejahteraan Santri', desc:'Akhlak, izin & kelayakan santri LPI', icon:'diversity_3', bg:'bg-secondary-container', permission:'welfare.view' },
  { to:'/app/admin/activity-logs', label:'Log Aktivitas', desc:'Audit tindakan pengguna & ekspor', icon:'history', bg:'bg-tertiary-fixed', permission:'logs.view' },
]
const konten = [
  { to:'/app/admin/homepage', label:'Pengaturan Beranda', desc:'Hero, logo, media & waktu salat', icon:'home', bg:'bg-secondary-container', permission:'settings.homepage.manage' },
  { to:'/app/admin/structure', label:'Kelola Struktur', desc:'Susun struktur LPI, SMA & SMP per unit', icon:'account_tree', bg:'bg-tertiary-fixed', permission:'content.structure.update' },
  { to:'/app/admin/settings?tab=landing', label:'Landing Page Content', desc:'Hero, sambutan & section', icon:'language', bg:'bg-surface-container-low', permission:'settings.landing.manage' },
  { to:'/app/admin/settings?tab=berita', label:'Berita & Kategori', desc:'Artikel publish/draft', icon:'newspaper', bg:'bg-primary-fixed', permission:'content.news.update' },
  { to:'/app/admin/settings?tab=galeri', label:'Galeri & Album', desc:'Foto & video per album', icon:'photo_library', bg:'bg-tertiary-fixed', permission:'content.gallery.update' },
  { to:'/app/admin/ppdb', label:'Dashboard PPDB', desc:'Statistik, pendaftar & riwayat', icon:'groups', bg:'bg-primary-fixed', permission:'ppdb.registrations.view' },
  { to:'/app/admin/settings?tab=ppdb', label:'PPDB & Gelombang', desc:'Kelola gelombang pendaftaran', icon:'edit_note', bg:'bg-primary-fixed', permission:'ppdb.waves.update' },
  { to:'/app/admin/settings?tab=keamanan', label:'Keamanan', desc:'Audit log & keamanan akses', icon:'security', bg:'bg-primary-fixed', permission:'logs.view', adminOnly:true },
]
const filteredManajemen = computed(() => filterModules(manajemen))
const filteredKonten = computed(() => filterModules(konten))
function filterModules(list) {
  const q = query.value.trim().toLowerCase()
  return list
    .filter((m) => canAccessAdminModule(user.value, m))
    .filter((m) => !q || m.label.toLowerCase().includes(q) || m.desc.toLowerCase().includes(q))
}
</script>

<style scoped>
.dashboard-search { display: flex; align-items: center; gap: 10px; height: 44px; padding: 0 16px; border-radius: var(--r-pill); max-width: 100%; }
.dashboard-search__icon { font-size: 20px; color: var(--color-on-surface-variant); }
.dashboard-search__input { flex: 1; min-width: 0; border: 0; background: transparent; color: var(--color-on-surface); font: inherit; font-size: 0.875rem; outline: none; }
.dashboard-search__input::placeholder { color: var(--color-on-surface-variant); }
.portal-btn { display: inline-flex; align-items: center; justify-content: center; gap: 8px; min-height: 44px; padding: 0 20px; border-radius: var(--r-pill); font-size: 0.875rem; font-weight: 700; text-decoration: none; border: 1px solid transparent; transition: transform 180ms ease, box-shadow 180ms ease; }
.portal-btn:hover { transform: translateY(-1px); }
.portal-btn--primary { background: linear-gradient(135deg, var(--color-primary-hover), var(--color-primary)); color: var(--color-on-primary); box-shadow: 0 10px 24px rgba(14,154,71,.22); }

.hero-card { display: grid; grid-template-columns: minmax(0,1fr) minmax(220px,360px); gap: 24px; padding: 28px; border-radius: 28px; overflow: hidden; align-items: center; }
.hero-eyebrow { font-size: 0.72rem; font-weight: 700; letter-spacing: .12em; text-transform: uppercase; color: var(--color-primary); margin: 0 0 8px; }
.hero-greeting { margin: 0; font-size: clamp(30px,4vw,44px); line-height: 1.1; font-weight: 800; letter-spacing: -0.03em; color: var(--color-on-surface); }
.hero-desc { margin: 12px 0 0; max-width: 42rem; color: var(--color-on-surface-variant); font-size: 0.95rem; line-height: 1.6; }
.hero-cta { margin-top: 20px; }
.hero-art { min-height: 180px; display: flex; align-items: center; justify-content: center; }
.hero-art__svg { width: 100%; max-width: 360px; height: auto; }

.stats-grid { display: grid; grid-template-columns: repeat(4, minmax(0,1fr)); gap: 16px; }
.stat-card { padding: 20px; border-radius: 24px; display: flex; gap: 14px; align-items: flex-start; }
.stat-icon { width: 56px; height: 56px; border-radius: 16px; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; }
.stat-icon .material-symbols-outlined { font-size: 26px; width: 26px; height: 26px; }
.stat-icon--green { background: linear-gradient(145deg, rgba(143,217,139,.35), rgba(14,154,71,.12)); color: var(--color-primary); }
.stat-icon--gold { background: linear-gradient(145deg, rgba(253,182,43,.28), rgba(253,182,43,.10)); color: var(--color-secondary); }
.stat-body { min-width: 0; }
.stat-value { font-size: 1.75rem; line-height: 1.1; font-weight: 800; color: var(--color-on-surface); }
.stat-label { margin-top: 4px; font-size: 0.875rem; font-weight: 700; color: var(--color-on-surface); }
.stat-desc { margin-top: 2px; font-size: 0.75rem; color: var(--color-on-surface-variant); }

.dashboard-section { display: flex; flex-direction: column; gap: 14px; }
.section-title { margin: 0; display: flex; align-items: center; gap: 8px; font-size: 1.2rem; font-weight: 800; color: var(--color-on-surface); }
.section-title__icon { color: var(--color-primary); font-size: 20px; }
.module-grid { display: grid; grid-template-columns: repeat(4, minmax(0,1fr)); gap: 16px; }
.module-card { padding: 20px; border-radius: 24px; text-decoration: none; color: inherit; display: flex; flex-direction: column; transition: transform 180ms ease, border-color 180ms ease; }
.module-card:hover { transform: translateY(-2px); border-color: var(--color-primary); }
.module-card__icon { width: 48px; height: 48px; border-radius: 14px; display: inline-flex; align-items: center; justify-content: center; background: var(--color-primary-container); color: var(--color-primary); }
.module-card__title { margin-top: 14px; font-size: 0.95rem; font-weight: 700; color: var(--color-on-surface); }
.module-card__desc { margin-top: 4px; font-size: 0.78rem; line-height: 1.5; color: var(--color-on-surface-variant); }
.module-card__cta { margin-top: 14px; display: inline-flex; align-items: center; gap: 4px; font-size: 0.78rem; font-weight: 700; color: var(--color-primary); }

.access-card { padding: 20px 24px; border-radius: 24px; display: flex; align-items: center; justify-content: space-between; gap: 16px; }
.access-card__info { display: flex; align-items: center; gap: 14px; }
.access-card__icon { width: 44px; height: 44px; border-radius: 14px; display: inline-flex; align-items: center; justify-content: center; background: var(--color-primary-container); color: var(--color-primary); flex-shrink: 0; }
.access-card__title { display: block; font-size: 0.9rem; font-weight: 700; color: var(--color-on-surface); }
.access-card__desc { display: block; font-size: 0.78rem; color: var(--color-on-surface-variant); }

@media (max-width: 1100px) {
  .stats-grid, .module-grid { grid-template-columns: repeat(2, minmax(0,1fr)); }
  .hero-card { grid-template-columns: 1fr; }
  .hero-art { display: none; }
}
@media (max-width: 680px) {
  .stats-grid, .module-grid { grid-template-columns: 1fr; }
  .hero-card { padding: 22px; }
  .access-card { flex-direction: column; align-items: stretch; }
  .access-card .portal-btn { width: 100%; }
}
</style>
