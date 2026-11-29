<template>
  <div class="portal-bg font-body-md text-body-md text-on-surface" :class="{ 'ui-square': squareShell }">

    <div class="portal-shell">
      <button
        type="button"
        class="mobile-nav-btn glass"
        aria-label="Buka menu"
        :aria-expanded="drawerOpen ? 'true' : 'false'"
        @click="drawerOpen = true"
      >
        <span class="material-symbols-outlined">menu</span>
      </button>

      <div v-if="drawerOpen" class="drawer-overlay" @click="drawerOpen = false"></div>

      <aside class="portal-sidebar glass" :class="{ 'is-open': drawerOpen }" aria-label="Navigasi portal">
        <div class="sidebar-brand">
          <router-link :to="homePath" class="sidebar-logo" :aria-label="`Beranda ${brandName}`" @click="drawerOpen = false">
            <AppLogo :src="logo" :size="34" shape="md" :alt="`Logo ${brandName}`" />
          </router-link>
        </div>

        <nav class="sidebar-nav" aria-label="Menu utama">
          <div v-for="item in navItems" :key="item.to" class="sidebar-item-wrap">
            <router-link
              :to="item.to"
              class="sidebar-item"
              :class="{ 'is-active': isActive(item) }"
              :aria-label="item.label"
              :title="item.label"
              @click="drawerOpen = false"
            >
              <span class="sidebar-active-bar" aria-hidden="true"></span>
              <span class="material-symbols-outlined sidebar-icon" aria-hidden="true">{{ item.icon }}</span>
              <span class="sidebar-label">{{ item.label }}</span>
            </router-link>
            <span class="sidebar-tooltip" role="tooltip">{{ item.label }}</span>
          </div>
        </nav>

        <div class="sidebar-bottom">
          <ThemeToggle class="sidebar-theme-toggle" />
          <button type="button" class="sidebar-bottom-btn" aria-label="Keluar" title="Keluar" @click="logout">
            <span class="material-symbols-outlined" aria-hidden="true">logout</span>
          </button>
        </div>
      </aside>

      <div class="portal-main">
        <header class="portal-topbar">
          <div class="topbar-row">
            <div class="topbar-search-wrap">
              <slot name="topbar-search"></slot>
            </div>
            <div class="topbar-right">
              <div class="profile-pill glass" aria-label="Profil akun">
                <span class="profile-avatar">
                  <img v-if="avatarUrl" :src="avatarUrl" :alt="displayName" class="profile-avatar-img" />
                  <span v-else class="profile-initials">{{ initials }}</span>
                  <span class="profile-dot" aria-hidden="true"></span>
                </span>
                <span class="profile-meta">
                  <span class="profile-name">{{ displayName }}</span>
                  <span class="profile-role">{{ roleLabel }}</span>
                </span>
                <span class="material-symbols-outlined profile-chevron" aria-hidden="true">expand_more</span>
              </div>
            </div>
          </div>
          <div v-if="eyebrow || title || $slots['page-actions']" class="page-head">
            <div class="topbar-left">
              <p v-if="eyebrow" class="topbar-eyebrow">{{ eyebrow }}</p>
              <h1 v-if="title" class="topbar-title">{{ title }}</h1>
            </div>
            <div v-if="$slots['page-actions']" class="page-actions">
              <slot name="page-actions"></slot>
            </div>
          </div>
        </header>

        <main class="portal-content">
          <PermissionNoticeBanner
            :notices="notices"
            :denied="denied"
            @dismiss="dismissNotice"
            @dismiss-denied="dismissDenied"
          />
          <slot />
        </main>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch, watchEffect } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useAuth } from '../composables/useAuth.js'
import { usePermissionNotices } from '../composables/usePermissionNotices.js'
import { getPortalNavigation, isNavActive } from '../data/portalNavigation.js'
import { LOGIN_PATH } from '../site-paths.js'
import { brand } from '../data/lpi.js'
import { useSiteSettings } from '../composables/useSiteSettings'
import AppLogo from './AppLogo.vue'
import PermissionNoticeBanner from './PermissionNoticeBanner.vue'
import ThemeToggle from './ThemeToggle.vue'

const props = defineProps({
  title: { type: String, default: '' },
  eyebrow: { type: String, default: '' },
})
const route = useRoute()
const router = useRouter()
const { user, doLogout, refreshUser } = useAuth()
const { notices, dismiss: dismissNotice } = usePermissionNotices(user)
const { get, asset, load } = useSiteSettings()
const denied = computed(() => route.query.denied === '1')
const drawerOpen = ref(false)

const brandName = brand.name
const logo = computed(() => asset(get('logo_path', null)))
const navItems = computed(() => getPortalNavigation(user.value))

watchEffect(() => {
  document.title = props.title ? `${props.title} | ${brandName}` : brandName
})

function onKeydown(e) {
  if (e.key === 'Escape') drawerOpen.value = false
}

onMounted(() => {
  load()
  refreshUser().catch(() => {})
  window.addEventListener('keydown', onKeydown)
})
onBeforeUnmount(() => window.removeEventListener('keydown', onKeydown))
watch(() => route.fullPath, () => { drawerOpen.value = false })

const roleLabel = computed(() => {
  const map = { admin_utama: 'Admin Utama', admin: 'Admin', pending: 'Menunggu Hak Akses', operator: 'Operator', kepala_sekolah: 'Kepala Sekolah', guru: 'Guru', bendahara: 'Bendahara', bendahara_lpi: 'Bendahara LPI', bendahara_sma: 'Bendahara SMA', wali_murid: 'Wali Murid' }
  return map[user.value?.role] || 'Pengguna'
})

const squareShell = computed(() => false)

const homePath = computed(() => {
  const map = { admin_utama: '/app/admin', admin: '/app/admin', pending: '/app/pending', operator: '/app/operator/akun', kepala_sekolah: '/app/kepala/guru', guru: '/app/guru', bendahara: '/app/bendahara', bendahara_lpi: '/app/bendahara', bendahara_sma: '/app/bendahara', wali_murid: '/app/wali-murid' }
  return map[user.value?.role] || '/'
})

const displayName = computed(() => user.value?.name || 'Pengguna')
const avatarUrl = computed(() => user.value?.avatar_url || user.value?.photo_url || null)
const initials = computed(() => {
  const name = displayName.value.trim()
  if (!name) return 'U'
  return name.split(/\s+/).slice(0, 2).map((p) => p[0]?.toUpperCase() || '').join('') || 'U'
})

function isActive(item) {
  return isNavActive(route, item)
}

function logout() {
  doLogout()
  router.push(LOGIN_PATH)
}

function dismissDenied() {
  const query = { ...route.query }
  delete query.denied
  router.replace({ query })
}
</script>

<style scoped>


.portal-shell { position: relative; z-index: 1; min-height: 100vh; padding: 16px; display: flex; gap: 20px; }
.portal-sidebar { position: fixed; top: 16px; bottom: 16px; left: 16px; width: 84px; flex-shrink: 0; display: flex; flex-direction: column; align-items: center; padding: 14px 10px; border-radius: 28px; z-index: 40; }
.sidebar-brand { padding: 2px 0 14px; }
.sidebar-logo { width: 52px; height: 52px; border-radius: 16px; display: inline-flex; align-items: center; justify-content: center; background: linear-gradient(145deg, var(--color-primary-hover), var(--color-primary)); box-shadow: 0 8px 20px rgba(14, 154, 71, 0.28); overflow: hidden; }
.sidebar-nav { flex: 1; width: 100%; display: flex; flex-direction: column; gap: 8px; overflow-y: auto; padding: 4px 0; scrollbar-width: none; }
.sidebar-nav::-webkit-scrollbar { display: none; }
.sidebar-item-wrap { position: relative; width: 100%; display: flex; justify-content: center; }
.sidebar-item { position: relative; width: 52px; height: 52px; border-radius: 16px; display: inline-flex; align-items: center; justify-content: center; color: var(--color-on-surface-variant); transition: background-color 180ms ease, color 180ms ease; border: 0; background: transparent; cursor: pointer; text-decoration: none; }
.sidebar-item:hover, .sidebar-item:focus-visible { background: var(--color-primary-container); color: var(--color-primary); outline: none; }
.sidebar-item:focus-visible { box-shadow: 0 0 0 3px var(--color-focus-ring); }
.sidebar-item.is-active { background: linear-gradient(160deg, var(--color-primary-hover), var(--color-primary)); color: var(--color-on-primary); box-shadow: 0 10px 22px rgba(14, 154, 71, 0.28); }
.sidebar-active-bar { position: absolute; left: -14px; width: 4px; height: 28px; border-radius: 0 999px 999px 0; background: var(--color-primary); opacity: 0; transform: scaleY(0.5); transition: opacity 180ms ease, transform 180ms ease; }
.sidebar-item.is-active .sidebar-active-bar { opacity: 1; transform: scaleY(1); }
.sidebar-icon { font-size: 22px; width: 22px; height: 22px; }
.sidebar-label { display: none; font-size: 0.875rem; font-weight: 600; white-space: nowrap; }
.sidebar-tooltip { position: absolute; left: calc(100% + 12px); top: 50%; transform: translateY(-50%) translateX(-4px); background: var(--color-inverse-surface); color: var(--color-inverse-on-surface); font-size: 0.75rem; font-weight: 600; padding: 6px 10px; border-radius: 10px; white-space: nowrap; pointer-events: none; opacity: 0; transition: opacity 140ms ease, transform 140ms ease; z-index: 60; box-shadow: 0 8px 20px rgba(0,0,0,.18); }
.sidebar-item-wrap:hover .sidebar-tooltip, .sidebar-item-wrap:focus-within .sidebar-tooltip { opacity: 1; transform: translateY(-50%) translateX(0); }
.sidebar-bottom { width: 100%; display: flex; flex-direction: column; gap: 10px; align-items: center; padding-top: 10px; }
.sidebar-theme-toggle, .sidebar-bottom-btn { width: 44px; height: 44px; border-radius: 999px; }
.sidebar-bottom-btn { display: inline-flex; align-items: center; justify-content: center; border: 1px solid var(--glass-line); background: var(--glass); color: var(--color-on-surface-variant); cursor: pointer; }
.sidebar-bottom-btn:hover, .sidebar-bottom-btn:focus-visible { color: var(--color-primary); background: var(--color-primary-container); outline: none; }
.sidebar-bottom-btn:focus-visible { box-shadow: 0 0 0 3px var(--color-focus-ring); }

.portal-main { flex: 1; min-width: 0; margin-left: 116px; display: flex; flex-direction: column; }
.portal-topbar { display: flex; flex-direction: column; gap: 14px; padding: 4px 0 20px; }
.topbar-row { display: flex; align-items: center; gap: 16px; min-height: 52px; }
.topbar-search-wrap { flex: 1; min-width: 0; max-width: 420px; }
.page-head { display: flex; align-items: flex-end; justify-content: space-between; gap: 16px; }
.page-actions { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
.topbar-left { min-width: 0; }
.topbar-eyebrow { font-size: 0.72rem; font-weight: 700; letter-spacing: 0.12em; text-transform: uppercase; color: var(--color-primary); margin: 0 0 4px; }
.topbar-title { margin: 0; font-size: clamp(2rem, 3vw, 2.6rem); line-height: 1.1; font-weight: 800; color: var(--color-on-surface); letter-spacing: -0.03em; font-family: var(--font-headline); }
.topbar-right { display: flex; align-items: center; gap: 10px; margin-left: auto; }
.profile-pill { display: inline-flex; align-items: center; gap: 10px; padding: 6px 14px 6px 6px; border-radius: var(--r-pill); min-height: 52px; }
.profile-avatar { position: relative; width: 40px; height: 40px; flex-shrink: 0; }
.profile-avatar-img, .profile-initials { width: 40px; height: 40px; border-radius: 999px; object-fit: cover; }
.profile-initials { display: inline-flex; align-items: center; justify-content: center; background: linear-gradient(145deg, var(--color-primary-container), var(--color-surface-container-high)); color: var(--color-primary); font-weight: 800; font-size: 0.82rem; }
.profile-dot { position: absolute; right: 0; bottom: 1px; width: 10px; height: 10px; border-radius: 999px; background: var(--color-primary); border: 2px solid var(--color-surface-container-lowest); }
.profile-meta { display: flex; flex-direction: column; min-width: 0; max-width: 180px; }
.profile-name { font-size: 0.82rem; font-weight: 700; color: var(--color-on-surface); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.profile-role { font-size: 0.72rem; color: var(--color-on-surface-variant); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.profile-chevron { font-size: 18px; color: var(--color-on-surface-variant); }
.portal-content { flex: 1; min-width: 0; display: flex; flex-direction: column; gap: 20px; padding-bottom: 20px; }
.mobile-nav-btn { display: none; position: fixed; top: 16px; left: 16px; z-index: 45; width: 44px; height: 44px; border-radius: 14px; border: 0; cursor: pointer; align-items: center; justify-content: center; color: var(--color-on-surface); }
.drawer-overlay { display: none; position: fixed; inset: 0; background: var(--color-overlay, rgba(23,37,29,.35)); z-index: 45; }

@media (max-width: 900px) {
  .portal-shell { padding: 12px; gap: 0; }
  .mobile-nav-btn { display: inline-flex; }
  .drawer-overlay { display: block; }
  .portal-sidebar { position: fixed; top: 12px; left: 12px; bottom: 12px; height: auto; width: 260px; align-items: stretch; padding: 16px; border-radius: 24px; transform: translateX(calc(-100% - 24px)); transition: transform 220ms ease; z-index: 50; }
  .portal-sidebar.is-open { transform: translateX(0); }
  .sidebar-brand { display: flex; justify-content: flex-start; padding-bottom: 16px; }
  .sidebar-item-wrap { justify-content: stretch; }
  .sidebar-item { width: 100%; justify-content: flex-start; gap: 12px; padding: 0 14px; }
  .sidebar-label { display: inline; }
  .sidebar-tooltip { display: none; }
  .sidebar-active-bar { left: -16px; }
  .sidebar-bottom { flex-direction: row; justify-content: flex-start; align-items: center; }
  .portal-main { width: 100%; margin-left: 0; }
  .portal-topbar { padding: 56px 0 16px; }
  .page-head { flex-direction: column; align-items: stretch; }
  .page-actions { width: 100%; }
  .profile-meta, .profile-chevron { display: none; }
  .profile-pill { padding: 6px; min-height: 52px; }
}
@media (max-width: 680px) {
  .portal-shell { padding: 12px; }
  .topbar-title { font-size: 2rem; }
  .topbar-search-wrap { max-width: none; }
  .portal-content { gap: 16px; }
}
</style>