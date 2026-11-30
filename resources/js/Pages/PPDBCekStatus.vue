<template>
  <LpiLayout>
    <section class="w-full bg-surface-container-low px-gutter py-space-sm">
      <div class="max-w-4xl mx-auto flex flex-wrap items-center justify-between gap-space-xs">
        <div class="flex items-center gap-space-xs font-label-sm text-label-sm text-on-surface-variant">
          <router-link to="/" class="hover:text-primary transition-colors">Beranda</router-link>
          <span class="material-symbols-outlined text-[13px] text-outline">chevron_right</span>
          <router-link to="/ppdb" class="hover:text-primary transition-colors">PPDB</router-link>
          <span class="material-symbols-outlined text-[13px] text-outline">chevron_right</span>
          <span class="text-on-surface font-semibold">Cek Status</span>
        </div>
        <span class="font-code-md text-code-md text-outline">PPDB LPI MADANI AL-AZIZIYAH</span>
      </div>
    </section>

    <section class="w-full max-w-4xl mx-auto px-gutter py-space-xl">
      <div class="bg-surface-container-lowest border border-outline-variant rounded-[28px] shadow-md p-space-lg">
        <div class="flex flex-col gap-2 mb-6">
          <div class="inline-flex items-center gap-space-xs w-fit bg-primary-fixed text-primary px-space-md py-1 rounded-full font-label-sm text-label-sm">
            <span class="material-symbols-outlined text-[15px]">fact_check</span>
            <span>CEK STATUS / LANJUTKAN PEMBAYARAN</span>
          </div>
          <h1 class="font-headline-lg text-headline-lg text-on-surface font-bold">Cek Status Pendaftaran</h1>
          <p class="font-body-md text-body-md text-on-surface-variant">Masukkan <strong>Nomor Pendaftaran</strong> dan <strong>NIK</strong> untuk melihat status pembayaran, berkas, dan kesiapan tes.</p>
        </div>

        <form @submit.prevent="submit" class="flex flex-col gap-4">
          <div>
            <label class="lbl">Nomor Pendaftaran</label>
            <input v-model="registrationNumber" type="text" class="inp" placeholder="Contoh: PPDB-2026-001-0001" required />
          </div>
          <div>
            <label class="lbl">NIK (16 digit)</label>
            <input v-model="nik" type="text" inputmode="numeric" maxlength="16" class="inp" placeholder="16 digit NIK pendaftar" required />
          </div>
          <p v-if="error" class="text-error bg-error-bg border border-error rounded-xl px-3 py-2 text-sm">{{ error }}</p>
          <div class="flex flex-wrap gap-2 pt-2">
            <button type="submit" :disabled="submitting" class="btn-skeu inline-flex items-center gap-2 px-5 py-2 bg-primary text-on-primary rounded-full text-sm font-semibold disabled:opacity-60">
              <span v-if="submitting" class="material-symbols-outlined text-[18px] animate-spin">progress_activity</span>
              {{ submitting ? 'Memeriksa...' : 'Cek Status' }}
            </button>
            <button v-if="result" type="button" @click="reset" class="px-5 py-2 bg-surface-container-low border border-outline-variant rounded-full text-sm font-semibold">Cek Lagi</button>
          </div>
        </form>

        <div v-if="result" class="mt-6 border-t border-outline-variant pt-6 space-y-4">
          <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
              <p class="font-body-sm text-body-sm text-on-surface-variant">Nomor Pendaftaran</p>
              <p class="font-code-md text-code-md text-on-surface font-bold">{{ result.registration_number || '-' }}</p>
            </div>
            <span class="inline-flex items-center gap-1 px-space-sm py-1 rounded-full font-label-sm text-label-sm font-bold" :class="statusClass(result.status)">{{ result.status_label }}</span>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div class="info-card"><p class="info-lbl">Nama Santri</p><p class="info-val">{{ result.name || '-' }}</p></div>
            <div class="info-card"><p class="info-lbl">Jalur / Gelombang</p><p class="info-val">{{ result.jenjang_label || '-' }} / {{ result.wave?.name || '-' }}</p></div>
          </div>

          <div class="rounded-2xl border border-outline-variant p-4 bg-surface-container-low space-y-2">
            <div class="flex flex-wrap items-center justify-between gap-2">
              <h2 class="font-bold text-on-surface">Pembayaran</h2>
              <span class="px-2 py-1 rounded-full text-xs font-bold border" :class="paymentClass(result.payment?.status)">{{ result.payment?.status_label || 'Belum bayar' }}</span>
            </div>
            <p class="text-sm text-on-surface-variant">Nominal: <strong class="text-on-surface">Rp {{ fmtMoney(result.payment?.amount) }}</strong></p>
            <p class="text-sm text-on-surface-variant">Batas bayar: <strong class="text-on-surface">{{ fmtDateTime(result.payment?.deadline_at) }}</strong>
              <span v-if="result.payment?.is_expired" class="ml-2 text-error font-bold">Kedaluwarsa</span>
            </p>
            <p v-if="result.payment?.note" class="text-sm text-error bg-error-bg border border-error rounded-lg px-3 py-2">Catatan panitia: {{ result.payment.note }}</p>
            <div v-if="result.payment?.status !== 'lunas'" class="space-y-2">
              <p class="text-sm font-semibold text-on-surface">Rekening Tujuan</p>
              <div v-for="b in (result.payment?.bank_accounts || [])" :key="b.id" class="text-sm bg-surface-container-lowest border border-outline-variant rounded-lg px-3 py-2">
                <strong>{{ b.bank_name }}</strong> - {{ b.account_number }} <span class="text-on-surface-variant">a.n. {{ b.account_holder }}</span>
              </div>
              <label class="block text-sm font-semibold text-on-surface mt-2">Upload bukti bayar (jpg/png/pdf)</label>
              <input type="file" accept=".jpg,.jpeg,.png,.pdf" @change="e => onFile('bukti_bayar', e)" class="inp" />
              <button type="button" @click="uploadDoc('bukti_bayar')" :disabled="uploading==='bukti_bayar'" class="btn-skeu px-4 py-2 bg-primary text-on-primary rounded-full text-sm font-semibold disabled:opacity-60">{{ uploading==='bukti_bayar' ? 'Mengunggah...' : 'Upload Bukti Bayar' }}</button>
            </div>
          </div>

          <div class="rounded-2xl border border-outline-variant p-4 bg-surface-container-low space-y-3">
            <h2 class="font-bold text-on-surface">Berkas Pendaftaran</h2>
            <div v-for="d in (result.documents || [])" :key="d.type" class="border border-outline-variant rounded-xl p-3 bg-surface-container-lowest space-y-2">
              <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                  <p class="font-semibold text-sm text-on-surface">{{ d.label }}</p>
                  <p v-if="d.note" class="text-xs text-error">Catatan: {{ d.note }}</p>
                </div>
                <span class="px-2 py-1 rounded-full text-xs font-bold border" :class="docClass(d.status)">{{ d.status_label }}</span>
              </div>
              <input v-if="d.status !== 'valid'" type="file" accept=".jpg,.jpeg,.png,.pdf" @change="e => onFile(d.type, e)" class="inp" />
              <button v-if="d.status !== 'valid'" type="button" @click="uploadDoc(d.type)" :disabled="uploading===d.type" class="px-4 py-2 bg-surface-container border border-outline-variant rounded-full text-sm font-semibold disabled:opacity-60">{{ uploading===d.type ? 'Mengunggah...' : 'Upload Berkas' }}</button>
            </div>
          </div>

          <div class="rounded-2xl border px-4 py-3 text-sm font-semibold" :class="result.is_ready_for_test ? 'bg-success-bg text-success border-success-solid' : 'bg-warning-bg text-warning border-warning-solid'">
            <span v-if="result.is_ready_for_test">Siap mengikuti tes.</span>
            <span v-else>Belum siap tes: {{ (result.missing_requirements || []).join(' ') }}</span>
          </div>

          <p v-if="uploadMsg" class="text-sm text-success bg-success-bg border border-success-solid rounded-lg px-3 py-2">{{ uploadMsg }}</p>
          <p v-if="uploadError" class="text-sm text-error bg-error-bg border border-error rounded-lg px-3 py-2">{{ uploadError }}</p>
        </div>
      </div>
    </section>
  </LpiLayout>
</template>

<script setup>
import { onMounted, ref } from 'vue'
import { useRoute } from 'vue-router'
import LpiLayout from '../Components/LpiLayout.vue'

const route = useRoute()
const registrationNumber = ref('')
const nik = ref('')
const submitting = ref(false)
const uploading = ref('')
const error = ref('')
const uploadError = ref('')
const uploadMsg = ref('')
const result = ref(null)
const files = ref({})

onMounted(() => {
  if (route.query.nomor) registrationNumber.value = String(route.query.nomor)
})

function statusClass(status) {
  return { diterima: 'bg-success-bg text-success border border-success-solid', cadangan: 'bg-warning-bg text-warning border border-warning-solid', ditolak: 'bg-error-bg text-error border border-error-solid', pending: 'bg-primary-fixed text-primary border border-primary/20' }[status] || 'bg-surface-container-low text-on-surface-variant border border-outline-variant'
}
function paymentClass(status) {
  return { lunas: 'bg-success-bg text-success border-success-solid', menunggu_verifikasi: 'bg-warning-bg text-warning border-warning-solid', ditolak: 'bg-error-bg text-error border-error-solid', belum_bayar: 'bg-surface-container text-on-surface-variant border-outline-variant' }[status] || 'bg-surface-container text-on-surface-variant border-outline-variant'
}
function docClass(status) {
  return { valid: 'bg-success-bg text-success border-success-solid', diunggah: 'bg-warning-bg text-warning border-warning-solid', ditolak: 'bg-error-bg text-error border-error-solid', belum: 'bg-surface-container text-on-surface-variant border-outline-variant' }[status] || 'bg-surface-container text-on-surface-variant border-outline-variant'
}
function fmtDateTime(d) { try { return d ? new Date(d).toLocaleString('id-ID', { timeZone: 'Asia/Jakarta' }) : '-' } catch { return d || '-' } }
function fmtMoney(v) { const n = Number(v || 0); return n.toLocaleString('id-ID') }

function onFile(type, e) { files.value[type] = e.target.files?.[0] || null }

async function submit() {
  error.value = ''; uploadError.value = ''; uploadMsg.value = ''; result.value = null
  if (!registrationNumber.value.trim() || !nik.value.trim()) { error.value = 'Nomor pendaftaran dan NIK wajib diisi.'; return }
  submitting.value = true
  try {
    const r = await fetch('/api/ppdb-registrations/check-status', {
      method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
      body: JSON.stringify({ registration_number: registrationNumber.value.trim(), nik: nik.value.trim() }),
    })
    const j = await r.json().catch(() => ({}))
    if (!r.ok) throw new Error(j.errors ? Object.values(j.errors).flat()[0] : (j.message || 'Gagal memeriksa status'))
    result.value = j
  } catch (e) { error.value = e.message }
  finally { submitting.value = false }
}

async function uploadDoc(type) {
  uploadError.value = ''; uploadMsg.value = ''
  const file = files.value[type]
  if (!file) { uploadError.value = 'Pilih file terlebih dahulu.'; return }
  if (!result.value) return
  uploading.value = type
  try {
    const fd = new FormData()
    fd.append('registration_number', result.value.registration_number)
    fd.append('nik', nik.value.trim())
    fd.append('type', type)
    fd.append('file', file)
    const r = await fetch('/api/ppdb-registrations/follow-up-document', { method: 'POST', headers: { Accept: 'application/json' }, body: fd })
    const j = await r.json().catch(() => ({}))
    if (!r.ok) throw new Error(j.errors ? Object.values(j.errors).flat()[0] : (j.message || 'Gagal mengunggah berkas'))
    uploadMsg.value = j.message || 'Berkas berhasil diunggah.'
    await submit()
  } catch (e) { uploadError.value = e.message }
  finally { uploading.value = '' }
}

function reset() {
  registrationNumber.value = ''; nik.value = ''; error.value = ''; result.value = null; uploadError.value = ''; uploadMsg.value = ''; files.value = {}
}
</script>

<style scoped>
.lbl { display: block; font-size: 12px; font-weight: 700; margin-bottom: 4px; color: var(--color-on-surface); }
.inp { width: 100%; padding: 10px 14px; border: 1px solid var(--color-outline-variant); border-radius: 10px; background: var(--color-surface-container-lowest); color: var(--color-on-surface); font-size: 14px; outline: none; }
.inp:focus { border-color: var(--color-primary); box-shadow: 0 0 0 3px color-mix(in srgb, var(--color-primary) 25%, transparent); }
.info-card { background: var(--color-surface-container-low); border: 1px solid var(--color-outline-variant); border-radius: 16px; padding: 12px; }
.info-lbl { font-size: 12px; color: var(--color-on-surface-variant); }
.info-val { font-size: 15px; font-weight: 600; color: var(--color-on-surface); }
</style>
