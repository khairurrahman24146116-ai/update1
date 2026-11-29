<template>
<button type="button" class="back-btn" @click="go">
  <span class="material-symbols-outlined back-btn__icon" aria-hidden="true">arrow_back</span>
  <span>{{ label }}</span>
</button>
</template>
<script setup>
import { useRouter } from 'vue-router'
const props = defineProps({ fallback: { type: String, default: '' }, label: { type: String, default: 'Kembali' } })
const router = useRouter()
function resolveFallback(){
  if(props.fallback) return props.fallback
  try{
    const u=JSON.parse(localStorage.getItem('madani_user')||'null')
    const map={admin_utama:'/app/admin',admin:'/app/admin',pending:'/app/pending',operator:'/app/operator/akun',kepala_sekolah:'/app/kepala/guru',guru:'/app/guru',bendahara:'/app/bendahara',bendahara_lpi:'/app/bendahara',bendahara_sma:'/app/bendahara',wali_murid:'/app/wali-murid'}
    return map[u?.role]||'/'
  }catch{ return '/' }
}
function go(){
  if(window.history.length>1) window.history.back()
  else router.push(resolveFallback())
}
</script>

<style scoped>
.back-btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  align-self: flex-start;
  flex: 0 0 auto;
  width: fit-content;
  max-width: 100%;
  gap: 8px;
  min-height: 44px;
  padding: 0 16px;
  border-radius: 999px;
  border: 1px solid var(--glass-line, var(--color-outline-variant));
  background: var(--glass, var(--color-surface-container-lowest));
  color: var(--color-on-surface);
  font: inherit;
  font-size: 0.875rem;
  font-weight: 600;
  line-height: 1;
  text-decoration: none;
  white-space: nowrap;
  cursor: pointer;
  backdrop-filter: blur(var(--glass-blur, 12px)) saturate(1.1);
  -webkit-backdrop-filter: blur(var(--glass-blur, 12px)) saturate(1.1);
  box-shadow: inset 0 1px 0 var(--glass-edge, rgba(255,255,255,.45));
  transition: border-color 180ms ease, color 180ms ease, background-color 180ms ease;
}
.back-btn:hover {
  border-color: var(--color-primary);
  color: var(--color-primary);
}
.back-btn:focus-visible {
  outline: 3px solid var(--color-focus-ring);
  outline-offset: 2px;
}
.back-btn__icon {
  font-size: 18px;
  width: 18px;
  height: 18px;
  flex-shrink: 0;
}
</style>

