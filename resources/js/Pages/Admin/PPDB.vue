<template>
  <AppShell title="PPDB" subtitle="Statistik, pendaftar, dan riwayat pendaftaran santri baru">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
      <div class="flex items-center gap-2">
        <router-link to="/app/admin" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-full text-xs font-bold border border-outline-variant bg-surface-container-low text-on-surface-variant hover:text-primary transition-colors">
          <span class="material-symbols-outlined text-[16px]">arrow_back</span> Kembali
        </router-link>
      </div>
      <div class="flex flex-wrap items-center gap-2">
        <button v-for="t in tabs" :key="t.key" @click="tab = t.key" class="px-3 py-1.5 rounded-full text-xs font-bold border" :class="tab === t.key ? 'bg-primary text-on-primary border-primary' : 'bg-surface-container-low border-outline-variant text-on-surface-variant hover:text-primary'">{{ t.label }}</button>
        <router-link to="/app/admin/settings?tab=ppdb" class="text-xs font-semibold text-primary hover:underline ml-1">Kelola Gelombang →</router-link>
      </div>
    </div>

    <div v-if="loading" class="py-10 text-center text-on-surface-variant">Memuat data PPDB…</div>
    <p v-else-if="error" class="text-error bg-error-bg border border-error rounded-xl px-3 py-2 text-sm mb-4">{{ error }}</p>
    <p v-if="notice" class="text-primary bg-surface-container-low border border-primary rounded-xl px-3 py-2 text-sm mb-4">{{ notice }}</p>

    <template v-if="stats">
      <div v-if="tab === 'ringkasan'" class="space-y-4">
        <div class="bg-surface-container-low border border-outline-variant rounded-2xl p-4">
          <h3 class="font-bold text-sm mb-2">Cari Pendaftar</h3>
          <div class="flex flex-wrap gap-2 items-center">
            <input v-model="filters.search" @keyup.enter="searchFromDashboard" class="input max-w-md" placeholder="Cari nama / NISN / no. pendaftaran…" />
            <button @click="searchFromDashboard" class="btn btn--primary btn--sm">Cari</button>
            <button v-if="filters.search" @click="clearDashboardSearch" class="btn btn--sm">Reset</button>
          </div>
        </div>
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
          <div class="bg-surface-container-low border border-outline-variant rounded-2xl p-4"><p class="text-xs text-on-surface-variant font-medium">Total Pendaftar</p><p class="text-3xl font-bold text-on-surface mt-1">{{ stats.total }}</p></div>
          <div class="bg-surface-container-low border border-outline-variant rounded-2xl p-4"><p class="text-xs text-on-surface-variant font-medium">Hari Ini</p><p class="text-3xl font-bold text-primary mt-1">{{ stats.today }}</p></div>
          <div class="bg-surface-container-low border border-outline-variant rounded-2xl p-4"><p class="text-xs text-on-surface-variant font-medium">Pending</p><p class="text-3xl font-bold text-secondary mt-1">{{ stats.by_status?.pending || 0 }}</p></div>
          <div class="bg-surface-container-low border border-outline-variant rounded-2xl p-4"><p class="text-xs text-on-surface-variant font-medium">Diterima</p><p class="text-3xl font-bold text-tertiary mt-1">{{ stats.by_status?.diterima || 0 }}</p></div>
        </div>
        <div class="bg-surface-container-low border border-outline-variant rounded-2xl p-4">
          <h3 class="font-bold text-sm mb-3">Per Jalur</h3>
          <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
            <div v-for="j in jalurKeys" :key="j.key" class="bg-surface-container-lowest border border-outline-variant rounded-xl p-3">
              <p class="text-xs text-on-surface-variant font-medium">{{ j.label }}</p>
              <p class="text-2xl font-bold text-on-surface mt-1">{{ stats.by_jenjang?.[j.key] || 0 }}</p>
            </div>
          </div>
        </div>
        <div class="bg-surface-container-low border border-outline-variant rounded-2xl p-4">
          <div class="flex items-center justify-between gap-2 mb-3"><h3 class="font-bold text-sm">Pendaftar Hari Ini</h3><button @click="loadToday" class="text-xs font-semibold text-primary">Muat ulang</button></div>
          <div v-if="todayRows.length === 0" class="text-sm text-on-surface-variant">Belum ada pendaftar hari ini.</div>
          <div v-else class="space-y-1">
                        <div v-for="r in todayRows" :key="r.id" class="ppdb-row p-3 sm:p-2 bg-surface-container-lowest border border-outline-variant rounded-xl flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-2">
              <div class="ppdb-row__text min-w-0 flex-1">
                <div class="ppdb-row__name font-bold text-sm sm:text-xs">{{ r.name }}</div>
                <div class="ppdb-row__meta text-xs text-on-surface-variant mt-1"><span class="ppdb-row__reg">{{ r.registration_number || ('#'+r.id) }}</span><span aria-hidden="true"> ? </span>{{ jenjangLabel(r.jenjang) }} ? {{ statusLabel(r.status) }} ? {{ fmtDateTime(r.created_at) }}</div>
              </div>
              <div class="ppdb-row__actions flex flex-wrap items-center gap-2 sm:gap-1 sm:shrink-0">
                <button @click="openDetail(r)" class="ppdb-action-btn">Detail</button>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div v-if="tab === 'pendaftar'" class="space-y-4">
        <div class="bg-surface-container-low border border-outline-variant rounded-2xl p-4 space-y-3">
          <div class="grid grid-cols-1 md:grid-cols-3 lg:grid-cols-6 gap-2">
            <select v-model="filters.wave_id" class="input"><option value="">Semua gelombang</option><option v-for="w in stats.by_wave || []" :key="w.id" :value="String(w.id)">{{ w.name }}</option></select>
            <select v-model="filters.jenjang" class="input"><option value="">Semua jalur</option><option v-for="j in jalurKeys" :key="j.key" :value="j.key">{{ j.label }}</option></select>
            <select v-model="filters.status" class="input"><option value="">Semua status</option><option value="pending">Pending</option><option value="diterima">Diterima</option><option value="cadangan">Cadangan</option><option value="ditolak">Ditolak</option></select>
            <input v-model="filters.search" @keyup.enter="applyFilters" class="input" placeholder="Cari nama/NISN/no. daftar" />
            <input v-model="filters.date_from" type="date" class="input" />
            <input v-model="filters.date_to" type="date" class="input" />
          </div>
          <div class="flex flex-wrap gap-2">
            <button @click="applyFilters" class="btn btn--primary btn--sm">Terapkan Filter</button>
            <button @click="resetFilters" class="btn btn--sm">Reset</button>
            <button @click="downloadRecapPdf" class="btn btn--sm">Rekap PDF</button>
          </div>
          <div class="flex flex-wrap items-center gap-2 border-t border-outline-variant pt-3">
            <label class="inline-flex items-center gap-2 text-xs font-bold cursor-pointer">
              <input type="checkbox" :checked="allSelected" :disabled="!rows.length" @change="toggleSelectAll" />
              Pilih semua ({{ rows.length }})
            </label>
            <button @click="downloadSelectedZip" :disabled="zipBusy || !selectedIds.length" class="btn btn--sm btn--primary">
              {{ zipBusy ? 'Menyiapkan…' : `Unduh ZIP Terpilih (${selectedIds.length})` }}
            </button>
            <button @click="downloadFilteredZip" :disabled="zipBusy" class="btn btn--sm">Unduh Semua Hasil Filter</button>
            <span class="text-[11px] text-on-surface-variant">Maks. {{ zipLimit }} pendaftar per ZIP</span>
          </div>
        </div>
        <div class="bg-surface-container-low border border-outline-variant rounded-2xl p-4">
          <div class="flex items-center justify-between gap-2 mb-3"><h3 class="font-bold text-sm">Daftar Pendaftar <span class="text-on-surface-variant font-normal">({{ rows.length }} ditampilkan)</span></h3></div>
          <div v-if="rows.length === 0" class="text-sm text-on-surface-variant">Tidak ada pendaftar pada filter ini.</div>
          <div v-else class="space-y-1">
            <div v-for="r in rows" :key="r.id" class="ppdb-row p-3 sm:p-2 bg-surface-container-lowest border border-outline-variant rounded-xl flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-2">
              <div class="ppdb-row__text min-w-0 flex-1">
                <div class="flex items-start gap-2">
                  <input v-model="selectedIds" type="checkbox" :value="r.id" class="mt-0.5 shrink-0" aria-label="Pilih pendaftar" />
                  <div class="min-w-0">
                    <div class="ppdb-row__name font-bold text-sm sm:text-xs">{{ r.name }} <span class="text-on-surface-variant font-medium">({{ r.nisn || '-' }})</span></div>
                    <div class="ppdb-row__meta text-xs text-on-surface-variant mt-1">
                      <span class="ppdb-row__reg">{{ r.registration_number || ('#'+r.id) }}</span>
                      <span aria-hidden="true"> ? </span>{{ fmtDate(r.created_at) }} ? {{ jenjangLabel(r.jenjang) }} ? {{ r.gender || '-' }} ? {{ statusLabel(r.status) }}
                    </div>
                  </div>
                </div>
              </div>
              <div class="ppdb-row__actions flex flex-wrap items-center gap-2 sm:gap-1 sm:shrink-0">
                <button @click="downloadRegistrationPdf(r)" class="ppdb-action-btn">PDF</button>
                <button @click="openDetail(r)" class="ppdb-action-btn">Detail</button>
                <button @click="openEdit(r)" class="ppdb-action-btn">Edit</button>
                <select :value="r.status" @change="e => updateStatus(r, e.target.value)" class="ppdb-status-select"><option value="pending">pending</option><option value="diterima">diterima</option><option value="ditolak">ditolak</option><option value="cadangan">cadangan</option></select>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div v-if="tab === 'pembayaran'" class="space-y-4">
        <div class="bg-surface-container-low border border-outline-variant rounded-2xl p-4 flex flex-wrap gap-2 items-center">
          <button v-for="t in [{k:'menunggu_verifikasi',l:'Menunggu Verifikasi'},{k:'belum_bayar',l:'Belum Bayar'},{k:'lunas',l:'Lunas'}]" :key="t.k" @click="payTab=t.k;loadPayments()" class="px-3 py-1.5 rounded-full text-xs font-bold border" :class="payTab===t.k ? 'bg-primary text-on-primary border-primary':'bg-surface-container-lowest border-outline-variant'">{{ t.l }}</button>
          <span class="text-xs text-on-surface-variant">Offline: <strong>{{ paySettings.offline_enabled ? 'ON' : 'OFF' }}</strong></span>
        </div>
        <div class="space-y-2">
          <div v-for="r in payRows" :key="r.id" class="bg-surface-container-low border border-outline-variant rounded-xl p-3 flex flex-col md:flex-row md:items-center md:justify-between gap-3">
            <div class="min-w-0">
              <div class="font-bold text-sm">{{ r.name }} <span class="text-on-surface-variant font-medium">({{ r.registration_number || '#'+r.id }})</span></div>
              <div class="text-xs text-on-surface-variant mt-1">{{ jenjangLabel(r.jenjang) }} • {{ r.payment?.status_label || 'Belum bayar' }} • Rp {{ Number(r.payment?.amount || paySettings.payment_amount || 0).toLocaleString('id-ID') }}</div>
              <div v-if="r.payment?.is_expired" class="text-xs text-error font-bold">Kedaluwarsa</div>
            </div>
            <div class="flex flex-wrap gap-2">
              <a v-if="r.phone" :href="waLink(r)" target="_blank" rel="noopener" class="btn btn--sm">WhatsApp</a>
              <button @click="openDetail(r)" class="btn btn--sm btn--primary">Detail & Verifikasi</button>
            </div>
          </div>
          <div v-if="!payRows.length" class="text-sm text-on-surface-variant">Tidak ada data pada tab ini.</div>
        </div>
      </div>

      <div v-if="tab === 'riwayat'" class="space-y-4">
        <div class="bg-surface-container-low border border-outline-variant rounded-2xl p-4 flex flex-wrap gap-2 items-end">
          <div><label class="text-xs font-bold block mb-1">Dari tanggal</label><input v-model="historyDateFrom" type="date" class="input" /></div>
          <div><label class="text-xs font-bold block mb-1">Sampai tanggal</label><input v-model="historyDateTo" type="date" class="input" /></div>
          <button @click="loadHistory" class="btn btn--primary btn--sm">Tampilkan</button>
        </div>
        <div v-for="group in historyGroups" :key="group.date" class="bg-surface-container-low border border-outline-variant rounded-2xl p-4">
          <div class="flex items-center justify-between gap-2 mb-2"><h3 class="font-bold text-sm">{{ group.label }}</h3><span class="text-xs font-semibold text-primary">{{ group.items.length }} pendaftar</span></div>
          <div class="space-y-1">
            <div v-for="r in group.items" :key="r.id" class="ppdb-row p-3 sm:p-2 bg-surface-container-lowest border border-outline-variant rounded-xl flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-2">
              <div class="ppdb-row__text min-w-0 flex-1">
                <div class="ppdb-row__name font-bold text-sm sm:text-xs">{{ r.name }}</div>
                <div class="ppdb-row__meta text-xs text-on-surface-variant mt-1"><span class="ppdb-row__reg">{{ r.registration_number || ('#'+r.id) }}</span><span aria-hidden="true"> ? </span>{{ jenjangLabel(r.jenjang) }} ? {{ statusLabel(r.status) }}</div>
              </div>
              <span class="text-xs text-on-surface-variant sm:shrink-0">{{ fmtTime(r.created_at) }}</span>
            </div>
          </div>
        </div>
        <div v-if="historyGroups.length === 0" class="text-sm text-on-surface-variant">Tidak ada riwayat pada rentang tanggal ini.</div>
      </div>
    </template>

    <div v-if="detail" class="fixed inset-0 bg-black/40 flex items-center justify-center z-50 p-4" @click.self="detail=null">
      <div class="bg-surface-container-lowest rounded-2xl w-full max-w-3xl max-h-[85vh] overflow-y-auto p-5">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-3"><h3 class="font-bold">Detail Pendaftar: {{ detail.name }}</h3><div class="flex items-center gap-2"><button @click="openEdit(detail)" class="btn btn--sm">Edit</button><button @click="detail=null" class="text-sm font-bold">Tutup</button></div></div>
        <div v-if="canDeleteRegistration" class="mb-3 border border-error rounded-xl p-3 bg-error-bg flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
          <div>
            <div class="font-bold text-error">Zona Hapus</div>
            <div class="text-[11px] text-on-surface-variant">Menghapus pendaftar, pembayaran, dan seluruh berkas yang diunggah.</div>
          </div>
          <button @click="openDeleteRegistration(detail)" class="btn btn--sm btn--danger inline-flex items-center justify-center gap-1 self-start sm:self-auto">
            <span class="material-symbols-outlined text-[18px]">delete</span> Hapus Pendaftar
          </button>
        </div>
        <div class="grid md:grid-cols-3 gap-3 text-xs">
          <div class="md:col-span-1">
            <img v-if="photoUrl" :src="photoUrl" class="w-full max-w-[180px] rounded-xl border" alt="Foto" />
            <div v-else class="w-32 h-40 bg-surface-container rounded-xl flex items-center justify-center text-on-surface-variant">Tanpa foto</div>
            <div class="mt-2 space-y-1">
              <label class="text-xs font-bold block">Upload/Ganti Foto (admin)</label>
              <input ref="adminPhotoInput" type="file" accept=".jpg,.jpeg,.png,.webp" class="input" />
              <button @click="uploadAdminPhoto" :disabled="uploadingPhoto" class="btn btn--sm btn--primary">{{ uploadingPhoto ? 'Mengunggah…' : 'Unggah Foto' }}</button>
            </div>
          </div>
          <div class="md:col-span-2 grid grid-cols-2 gap-x-3 gap-y-1">
            <div><b>No. Pendaftaran:</b> {{ detail.registration_number||'-' }}</div><div><b>Status:</b> {{ detail.status }}</div>
            <div><b>Jalur:</b> {{ jenjangLabel(detail.jenjang) }}</div><div><b>Gelombang:</b> {{ detail.wave?.name||'-' }}</div>
            <div><b>NIK:</b> {{ detail.nik }}</div><div><b>NISN:</b> {{ detail.nisn||'-' }}</div>
            <div><b>JK:</b> {{ detail.gender }}</div><div><b>TTL:</b> {{ detail.birth_place }}, {{ detail.birth_date }}</div>
            <div class="col-span-2"><b>Alamat:</b> {{ detail.address }}, {{ detail.village }}, {{ detail.district }}, {{ detail.city }}, {{ detail.province }}</div>
            <div><b>HP:</b> {{ detail.phone||'-' }}</div><div><b>Email:</b> {{ detail.email||'-' }}</div>
            <div class="col-span-2"><b>Sekolah asal:</b> {{ detail.origin_school_name||'-' }}</div>
            <div><b>Ayah:</b> {{ detail.father_name }}</div><div><b>Ibu:</b> {{ detail.mother_name }}</div>
            <div><b>Pembiaya:</b> {{ detail.financier_name }} ({{ detail.financier_relation }})</div><div><b>Darurat:</b> {{ detail.emergency_name }} {{ detail.emergency_phone }}</div>
            <div><b>Gol. Darah:</b> {{ detail.blood_type||'-' }}</div><div><b>Riwayat:</b> {{ (detail.medical_history||[]).join(', ')||'-' }}</div>
            <div class="col-span-2"><b>Pembayaran:</b> {{ detail.payment?.status_label || detail.payment?.status || 'Belum bayar' }} <span v-if="detail.payment?.is_expired" class="text-error font-bold">(kedaluwarsa)</span></div>
            <div class="col-span-2"><b>Siap tes:</b> {{ detail.is_ready_for_test ? 'Ya' : 'Belum' }} <span v-if="!detail.is_ready_for_test" class="text-on-surface-variant">- {{ (detail.missing_requirements || []).join(' ') }}</span></div>
            <div class="col-span-2 border-t border-outline-variant pt-2 space-y-2">
              <div class="font-bold">Pembayaran</div>
              <div class="flex flex-wrap gap-2">
                <input v-model="paymentAction.amount" type="number" class="input max-w-[160px]" placeholder="Nominal" />
                <input v-model="paymentAction.paid_at" type="date" class="input max-w-[160px]" />
                <select v-model="paymentAction.method" class="input max-w-[140px]"><option value="tunai">Tunai</option><option value="transfer">Transfer</option></select>
              </div>
              <textarea v-model="paymentAction.note" class="input" rows="2" placeholder="Catatan (wajib jika ditolak)"></textarea>
              <div class="flex flex-wrap gap-2">
                <button @click="verifyPayment('lunas')" class="btn btn--sm btn--primary">Tandai Lunas</button>
                <button @click="verifyPayment('ditolak')" class="btn btn--sm">Tolak Pembayaran</button>
                <button v-if="detail.payment?.has_proof" @click="downloadProof" class="btn btn--sm">Lihat Bukti</button>
              </div>
            </div>
            <div class="col-span-2 border-t border-outline-variant pt-2 space-y-2">
              <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="font-bold">Berkas Diunggah</div>
                <button @click="downloadRegistrationZip" :disabled="zipBusy" class="btn btn--sm btn--primary">
                  {{ zipBusy ? 'Menyiapkan…' : 'Unduh Semua Berkas (ZIP)' }}
                </button>
              </div>
              <div v-if="(detail.files || []).length" class="space-y-2">
                <div v-for="f in detail.files" :key="f.key" class="border border-outline-variant rounded-lg p-2">
                  <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-2">
                    <div class="min-w-0">
                      <div class="font-semibold">{{ f.label }}</div>
                      <div class="text-on-surface-variant break-words text-xs">{{ f.original_name || (f.exists ? f.file_name : '—') }}</div>
                      <div class="text-[11px] text-on-surface-variant mt-0.5">
                        <span>{{ f.size ? formatBytes(f.size) : '—' }}</span>
                        <span> • {{ f.uploaded_at ? fmtDateTime(f.uploaded_at) : '—' }}</span>
                        <span v-if="f.status_label"> • {{ f.status_label }}</span>
                        <span v-if="!f.exists && f.missing_reason" class="text-error"> • {{ f.missing_reason }}</span>
                      </div>
                      <div v-if="f.note" class="text-[11px] text-error mt-0.5">Catatan: {{ f.note }}</div>
                    </div>
                    <div class="flex flex-wrap gap-1 sm:shrink-0">
                      <template v-if="f.exists">
                        <button @click="previewFile(f)" class="btn btn--sm">Lihat</button>
                        <button @click="downloadFile(f)" class="btn btn--sm">Unduh</button>
                        <template v-if="f.kind === 'document'">
                          <button @click="verifyDoc(f.type, 'valid')" class="btn btn--sm btn--primary">Valid</button>
                          <button @click="verifyDoc(f.type, 'ditolak')" class="btn btn--sm">Tolak</button>
                        </template>
                      </template>
                      <span v-else class="text-xs text-on-surface-variant font-semibold self-center">Belum diunggah</span>
                    </div>
                  </div>
                </div>
              </div>
              <div v-else class="text-sm text-on-surface-variant">Belum ada berkas.</div>
            </div>
            <div class="col-span-2 pt-1"><button @click="downloadRegistrationPdf(detail)" class="btn btn--sm btn--primary">Download PDF Formulir</button></div>
          </div>
        </div>
      </div>
    </div>

    <div v-if="editOpen" class="fixed inset-0 bg-black/50 flex items-center justify-center z-[70] p-4" @click.self="editOpen=false">
      <div class="bg-surface-container-lowest rounded-2xl w-full max-w-4xl max-h-[90vh] overflow-y-auto p-5">
        <div class="flex items-center justify-between mb-3"><h3 class="font-bold">Edit Pendaftar: {{ editForm.name || '-' }}</h3><button @click="editOpen=false" class="text-sm font-bold">Tutup</button></div>
        <p v-if="editError" class="text-error bg-error-bg border border-error rounded-xl px-3 py-2 text-xs mb-3">{{ editError }}</p>
        <form @submit.prevent="saveEdit" class="space-y-4 text-xs">
          <section class="space-y-2">
            <h4 class="font-bold text-sm">Data Calon Santri</h4>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2">
              <label class="block"><span class="font-semibold">No. pendaftaran *</span><input v-model="editForm.registration_number" class="input font-mono" maxlength="40" required /></label>
              <label class="block"><span class="font-semibold">Nama lengkap *</span><input v-model="editForm.name" class="input" required /></label>
              <label class="block"><span class="font-semibold">NIK *</span><input v-model="editForm.nik" class="input" maxlength="16" required /></label>
              <label class="block"><span class="font-semibold">NISN</span><input v-model="editForm.nisn" class="input" maxlength="10" /></label>
              <label class="block"><span class="font-semibold">Jalur *</span><select v-model="editForm.jenjang" class="input" required @change="editForm.jenjang === 'salafiyah' && (editForm.gender = 'P')"><option v-for="j in jalurKeys" :key="j.key" :value="j.key">{{ j.label }}</option></select></label>
              <label class="block"><span class="font-semibold">Gelombang *</span><select v-model="editForm.wave_id" class="input" required><option value="" disabled>Pilih gelombang</option><option v-for="w in stats.by_wave || []" :key="w.id" :value="String(w.id)">{{ w.name }}</option></select></label>
              <label class="block"><span class="font-semibold">Jenis kelamin *</span><select v-model="editForm.gender" class="input" required :disabled="editForm.jenjang === 'salafiyah'"><option value="L">Laki-laki</option><option value="P">Perempuan</option></select></label>
              <label class="block"><span class="font-semibold">Tempat lahir *</span><input v-model="editForm.birth_place" class="input" required /></label>
              <label class="block"><span class="font-semibold">Tanggal lahir *</span><input v-model="editForm.birth_date" type="date" class="input" required /></label>
              <label class="block"><span class="font-semibold">Golongan darah *</span><select v-model="editForm.blood_type" class="input" required><option v-for="b in ['A','B','AB','O','Tidak Diketahui']" :key="b" :value="b">{{ b }}</option></select></label>
              <label class="block"><span class="font-semibold">No. HP</span><input v-model="editForm.phone" class="input" /></label>
              <label class="block"><span class="font-semibold">Email</span><input v-model="editForm.email" type="email" class="input" /></label>
            </div>
          </section>

          <section class="space-y-2">
            <h4 class="font-bold text-sm">Alamat & Sekolah Asal</h4>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2">
              <label class="block lg:col-span-3"><span class="font-semibold">Alamat *</span><textarea v-model="editForm.address" class="input" rows="2" required></textarea></label>
              <label class="block"><span class="font-semibold">Desa/Kelurahan *</span><input v-model="editForm.village" class="input" required /></label>
              <label class="block"><span class="font-semibold">Kecamatan *</span><input v-model="editForm.district" class="input" required /></label>
              <label class="block"><span class="font-semibold">Kabupaten/Kota *</span><input v-model="editForm.city" class="input" required /></label>
              <label class="block"><span class="font-semibold">Provinsi *</span><input v-model="editForm.province" class="input" required /></label>
              <label class="block"><span class="font-semibold">Kode pos</span><input v-model="editForm.postal_code" class="input" /></label>
              <label class="block"><span class="font-semibold">Sekolah asal *</span><input v-model="editForm.origin_school_name" class="input" required /></label>
              <label class="block lg:col-span-3"><span class="font-semibold">Alamat sekolah asal</span><textarea v-model="editForm.origin_school_address" class="input" rows="2"></textarea></label>
            </div>
          </section>

          <section class="space-y-2">
            <h4 class="font-bold text-sm">Orang Tua & Pembiaya</h4>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2">
              <label class="block"><span class="font-semibold">Nama ayah *</span><input v-model="editForm.father_name" class="input" required /></label>
              <label class="block"><span class="font-semibold">NIK ayah</span><input v-model="editForm.father_nik" class="input" /></label>
              <label class="block"><span class="font-semibold">No. KK ayah *</span><input v-model="editForm.father_family_card" class="input" required /></label>
              <label class="block"><span class="font-semibold">HP ayah</span><input v-model="editForm.father_phone" class="input" /></label>
              <label class="block"><span class="font-semibold">Nama ibu *</span><input v-model="editForm.mother_name" class="input" required /></label>
              <label class="block"><span class="font-semibold">NIK ibu</span><input v-model="editForm.mother_nik" class="input" /></label>
              <label class="block"><span class="font-semibold">No. KK ibu *</span><input v-model="editForm.mother_family_card" class="input" required /></label>
              <label class="block"><span class="font-semibold">HP ibu</span><input v-model="editForm.mother_phone" class="input" /></label>
              <label class="block"><span class="font-semibold">Nama pembiaya *</span><input v-model="editForm.financier_name" class="input" required /></label>
              <label class="block"><span class="font-semibold">Hubungan pembiaya *</span><input v-model="editForm.financier_relation" class="input" required /></label>
            </div>
          </section>

          <section class="space-y-2">
            <h4 class="font-bold text-sm">Kontak Darurat & Status</h4>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2">
              <label class="block"><span class="font-semibold">Nama kontak darurat *</span><input v-model="editForm.emergency_name" class="input" required /></label>
              <label class="block"><span class="font-semibold">HP kontak darurat *</span><input v-model="editForm.emergency_phone" class="input" required /></label>
              <label class="block"><span class="font-semibold">Hubungan *</span><input v-model="editForm.emergency_relation" class="input" required /></label>
              <label class="block"><span class="font-semibold">Nama pernyataan *</span><input v-model="editForm.declarant_name" class="input" required /></label>
              <label class="block"><span class="font-semibold">Status</span><select v-model="editForm.status" class="input"><option value="pending">Pending</option><option value="diterima">Diterima</option><option value="cadangan">Cadangan</option><option value="ditolak">Ditolak</option></select></label>
              <label class="block lg:col-span-3"><span class="font-semibold">Catatan</span><textarea v-model="editForm.notes" class="input" rows="2"></textarea></label>
            </div>
          </section>

          <div class="flex flex-wrap gap-2 pt-2 border-t border-outline-variant">
            <button type="submit" :disabled="editBusy" class="btn btn--primary">{{ editBusy ? 'Menyimpan…' : 'Simpan Perubahan' }}</button>
            <button type="button" @click="editOpen=false" class="btn">Batal</button>
          </div>
        </form>
      </div>
    </div>

    <div v-if="deleteOpen" class="fixed inset-0 bg-black/60 flex items-center justify-center z-[80] p-4" @click.self="deleteOpen=false">
      <div class="bg-surface-container-lowest rounded-2xl w-full max-w-lg p-5 space-y-3">
        <div class="flex items-center gap-2 text-error">
          <span class="material-symbols-outlined">warning</span>
          <h3 class="font-bold">Hapus Pendaftar</h3>
        </div>
        <p class="text-sm">Hapus pendaftar <b>{{ deleteTarget?.name }}</b> ({{ deleteTarget?.registration_number }})? Semua data dan berkas yang diunggah akan dihapus dan tidak bisa dikembalikan.</p>
        <p v-if="deleteTarget?.status === 'diterima' || deleteTarget?.payment?.status === 'lunas'" class="text-error bg-error-bg border border-error rounded-xl px-3 py-2 text-xs font-bold">
          <span v-if="deleteTarget?.status === 'diterima'">Pendaftar ini sudah DITERIMA.</span>
          <span v-if="deleteTarget?.payment?.status === 'lunas'"> Pembayaran pendaftar ini sudah LUNAS.</span>
          Pastikan Anda benar-benar ingin menghapusnya.
        </p>
        <label class="block text-xs font-semibold">Ketik nomor pendaftaran <b>{{ deleteTarget?.registration_number }}</b> untuk konfirmasi
          <input v-model="deleteConfirmText" class="input mt-1" :placeholder="deleteTarget?.registration_number || ''" autocomplete="off" />
        </label>
        <p v-if="deleteError" class="text-error text-xs">{{ deleteError }}</p>
        <div class="flex flex-wrap gap-2 justify-end pt-1">
          <button type="button" class="btn" :disabled="deleteBusy" @click="deleteOpen=false">Batal</button>
          <button type="button" class="btn btn--danger" :disabled="deleteBusy || !deleteTarget?.registration_number || deleteConfirmText.trim() !== (deleteTarget?.registration_number || '')" @click="confirmDeleteRegistration">{{ deleteBusy ? 'Menghapus…' : 'Ya, Hapus' }}</button>
        </div>
      </div>
    </div>

    <div v-if="filePreview" class="fixed inset-0 bg-black/70 flex items-center justify-center z-[60] p-4" @click.self="closeFilePreview">
      <div class="bg-surface-container-lowest rounded-2xl w-full max-w-3xl max-h-[90vh] overflow-y-auto p-4">
        <div class="flex items-center justify-between gap-2 mb-3">
          <h3 class="font-bold text-sm">{{ filePreview.name }}</h3>
          <button @click="closeFilePreview" class="text-sm font-bold">Tutup</button>
        </div>
        <img v-if="filePreview.type === 'image'" :src="filePreview.url" :alt="filePreview.name" class="w-full h-auto rounded-xl border border-outline-variant" />
        <p v-else class="text-sm text-on-surface-variant">Berkas dibuka di tab baru.</p>
      </div>
    </div>
  </AppShell>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue'
import AppShell from '../../Components/AppShell.vue'
import { useAuth } from '../../composables/useAuth.js'

const { token, can } = useAuth()
const auth = () => token.value ? { Authorization: `Bearer ${token.value}`, Accept: 'application/json' } : { Accept: 'application/json' }

const tabs = [
  { key: 'ringkasan', label: 'Ringkasan' },
  { key: 'pendaftar', label: 'Pendaftar' },
  { key: 'pembayaran', label: 'Pembayaran' },
  { key: 'riwayat', label: 'Riwayat per Tanggal' },
]
const jalurKeys = [
  { key: 'lanjut', label: 'Jenjang Lanjut' },
  { key: 'sma', label: 'Pendaftaran SMA' },
  { key: 'smp', label: 'Pendaftaran SMP' },
  { key: 'salafiyah', label: 'Salafiyah Santri Putri' },
]
const statusMap = { pending: 'Pending', diterima: 'Diterima', ditolak: 'Ditolak', cadangan: 'Cadangan' }

const tab = ref('ringkasan')
const loading = ref(true)
const error = ref('')
const stats = ref(null)
const rows = ref([])
const todayRows = ref([])
const detail = ref(null)
const photoUrl = ref('')
const adminPhotoInput = ref(null)
const uploadingPhoto = ref(false)
const historyDateFrom = ref(new Date().toISOString().slice(0, 10))
const historyDateTo = ref(new Date().toISOString().slice(0, 10))
const historyRows = ref([])
const payTab = ref('menunggu_verifikasi')
const payRows = ref([])
const paySettings = ref({ bank_accounts: [], payment_amount: 0, payment_deadline_days: 7, offline_enabled: false })
const paymentAction = ref({ method: 'tunai', amount: '', paid_at: new Date().toISOString().slice(0,10), note: '' })

const selectedIds = ref([])
const zipBusy = ref(false)
const zipLimit = 100
const filePreview = ref(null)
const notice = ref('')
let noticeTimer = null
const deleteOpen = ref(false)
const deleteBusy = ref(false)
const deleteTarget = ref(null)
const deleteConfirmText = ref('')
const deleteError = ref('')
const canDeleteRegistration = computed(() => can('ppdb.registrations.delete'))
const editOpen = ref(false)
const editBusy = ref(false)
const editError = ref('')
const editForm = ref({})
const editTargetId = ref(null)
const EDIT_FIELDS = ['registration_number', 'name', 'nik', 'nisn', 'gender', 'birth_place', 'birth_date', 'blood_type', 'jenjang', 'wave_id', 'phone', 'email', 'address', 'village', 'district', 'city', 'province', 'postal_code', 'origin_school_name', 'origin_school_address', 'father_name', 'father_nik', 'father_family_card', 'father_phone', 'mother_name', 'mother_nik', 'mother_family_card', 'mother_phone', 'financier_name', 'financier_relation', 'emergency_name', 'emergency_phone', 'emergency_relation', 'status', 'declarant_name', 'notes']
const allSelected = computed(() => rows.value.length > 0 && rows.value.every((r) => selectedIds.value.includes(r.id)))

const filters = ref({ wave_id: '', jenjang: '', status: '', search: '', date_from: '', date_to: '' })

const jenjangLabel = (v) => jalurKeys.find((j) => j.key === v)?.label || v || '—'
const statusLabel = (v) => statusMap[v] || v || '—'
const fmtDate = (d) => d ? String(d).slice(0, 10) : '—'
const fmtDateTime = (d) => { try { return new Date(d).toLocaleString('id-ID', { timeZone: 'Asia/Jakarta' }) } catch { return d || '—' } }
const fmtTime = (d) => { try { return new Date(d).toLocaleTimeString('id-ID', { timeZone: 'Asia/Jakarta', hour: '2-digit', minute: '2-digit' }) } catch { return '' } }

async function loadStats() {
  const r = await fetch('/api/ppdb-registrations/stats', { headers: auth() })
  if (!r.ok) throw new Error('Gagal memuat statistik PPDB')
  stats.value = await r.json()
}
async function loadRows(params = {}) {
  const q = new URLSearchParams()
  q.set('per_page', '100')
  Object.entries(params).forEach(([k, v]) => { if (v) q.set(k, String(v)) })
  const r = await fetch('/api/ppdb-registrations?' + q.toString(), { headers: auth() })
  if (!r.ok) throw new Error('Gagal memuat pendaftar')
  const j = await r.json()
  rows.value = j.data ?? j
  selectedIds.value = []
}
async function loadToday() {
  const today = new Date().toISOString().slice(0, 10)
  const q = new URLSearchParams({ per_page: '100', date_from: today, date_to: today })
  const r = await fetch('/api/ppdb-registrations?' + q.toString(), { headers: auth() })
  if (r.ok) { const j = await r.json(); todayRows.value = j.data ?? j }
}
async function loadPaymentSettings() {
  try { const r = await fetch('/api/ppdb-settings/public'); if (r.ok) paySettings.value = await r.json() } catch {}
}
async function loadPayments() {
  const q = new URLSearchParams({ per_page: '100', payment_status: payTab.value })
  const r = await fetch('/api/ppdb-registrations?' + q.toString(), { headers: auth() })
  if (r.ok) { const j = await r.json(); payRows.value = j.data ?? j }
}
async function loadAll() {
  loading.value = true
  error.value = ''
  try {
    await Promise.all([loadStats(), loadRows(), loadToday(), loadHistory(), loadPaymentSettings(), loadPayments()])
  } catch (e) {
    error.value = e.message || 'Gagal memuat data'
  } finally {
    loading.value = false
  }
}
function applyFilters() { loadRows(filters.value) }
function resetFilters() { filters.value = { wave_id: '', jenjang: '', status: '', search: '', date_from: '', date_to: '' }; loadRows() }
function searchFromDashboard() { tab.value = 'pendaftar'; loadRows(filters.value) }
function clearDashboardSearch() { filters.search = ''; tab.value = 'pendaftar'; loadRows(filters.value) }
async function loadHistory() {
  const params = {}
  if (historyDateFrom.value) params.date_from = historyDateFrom.value
  if (historyDateTo.value) params.date_to = historyDateTo.value
  const q = new URLSearchParams({ per_page: '100', ...params })
  const r = await fetch('/api/ppdb-registrations?' + q.toString(), { headers: auth() })
  if (r.ok) { const j = await r.json(); historyRows.value = j.data ?? j }
}
const historyGroups = computed(() => {
  const map = new Map()
  for (const row of historyRows.value) {
    const d = fmtDate(row.created_at)
    if (!map.has(d)) map.set(d, [])
    map.get(d).push(row)
  }
  return [...map.entries()].sort((a, b) => b[0].localeCompare(a[0])).map(([date, items]) => ({ date, label: date, items }))
})
async function openDetail(r) {
  const res = await fetch('/api/ppdb-registrations/' + r.id, { headers: auth() })
  if (!res.ok) return
  detail.value = await res.json()
  photoUrl.value = ''
  if (detail.value.photo_path) {
    const pr = await fetch('/api/ppdb-registrations/' + r.id + '/photo', { headers: auth() })
    if (pr.ok) photoUrl.value = URL.createObjectURL(await pr.blob())
  }
}
async function updateStatus(r, status) {
  const res = await fetch('/api/ppdb-registrations/' + r.id, { method: 'PUT', headers: { 'Content-Type': 'application/json', ...auth() }, body: JSON.stringify({ status }) })
  if (!res.ok) { const j = await res.json().catch(()=>({})); alert(j.errors ? Object.values(j.errors).flat()[0] : (j.message || 'Gagal update status')); return }
  await Promise.all([loadStats(), loadRows(filters.value), loadToday(), loadHistory(), loadPayments()]); if (detail.value?.id === r.id) await openDetail(r)
}
const dateInput = (value) => value ? String(value).slice(0, 10) : ''
async function openEdit(r) {
  editError.value = ''
  const res = await fetch('/api/ppdb-registrations/' + r.id, { headers: auth() })
  if (!res.ok) { alert('Gagal memuat detail pendaftar.'); return }
  const d = await res.json()
  const form = {}
  EDIT_FIELDS.forEach((key) => { form[key] = d[key] ?? '' })
  form.birth_date = dateInput(d.birth_date)
  form.wave_id = d.wave_id ? String(d.wave_id) : ''
  form.status = d.status || 'pending'
  editForm.value = form
  editTargetId.value = d.id
  editOpen.value = true
}
async function saveEdit() {
  if (!editTargetId.value) return
  editBusy.value = true
  editError.value = ''
  const payload = { ...editForm.value }
  if (payload.wave_id !== '') payload.wave_id = Number(payload.wave_id)
  if (payload.jenjang === 'salafiyah') payload.gender = 'P'
  try {
    const res = await fetch('/api/ppdb-registrations/' + editTargetId.value, {
      method: 'PUT',
      headers: { 'Content-Type': 'application/json', ...auth() },
      body: JSON.stringify(payload),
    })
    const j = await res.json().catch(() => ({}))
    if (!res.ok) { editError.value = j.errors ? Object.values(j.errors).flat()[0] : (j.message || 'Gagal menyimpan perubahan'); return }
    editOpen.value = false
    if (detail.value?.id === j.id) detail.value = j
    await Promise.all([loadStats(), loadRows(filters.value), loadToday(), loadHistory(), loadPayments()])
  } finally {
    editBusy.value = false
  }
}
function openDeleteRegistration(r) {
  deleteTarget.value = r
  deleteConfirmText.value = ''
  deleteError.value = ''
  deleteOpen.value = true
}
function showNotice(message) {
  notice.value = message
  if (noticeTimer) clearTimeout(noticeTimer)
  noticeTimer = setTimeout(() => { notice.value = '' }, 5000)
}
async function confirmDeleteRegistration() {
  if (!deleteTarget.value) return
  if (!deleteTarget.value.registration_number || deleteConfirmText.value.trim() !== deleteTarget.value.registration_number) return
  const target = deleteTarget.value
  deleteBusy.value = true
  deleteError.value = ''
  try {
    const res = await fetch('/api/ppdb-registrations/' + target.id, { method: 'DELETE', headers: auth() })
    if (!res.ok) {
      const j = await res.json().catch(() => ({}))
      deleteError.value = j.errors ? Object.values(j.errors).flat()[0] : (j.message || 'Gagal menghapus pendaftar')
      return
    }
    deleteOpen.value = false
    deleteTarget.value = null
    selectedIds.value = selectedIds.value.filter((id) => id !== target.id)
    if (detail.value?.id === target.id) detail.value = null
    if (editTargetId.value === target.id) editOpen.value = false
    tab.value = 'pendaftar'
    showNotice('Pendaftar berhasil dihapus')
    await Promise.all([loadStats(), loadRows(filters.value), loadToday(), loadHistory(), loadPayments()])
  } finally {
    deleteBusy.value = false
  }
}
function waPhone(phone) { const p = String(phone || '').replace(/[^0-9]/g, ''); return p.startsWith('0') ? '62' + p.slice(1) : p }
function waLink(r) {
  const msg = encodeURIComponent(`Assalamualaikum, mengingatkan pembayaran PPDB ${r.name} (${r.registration_number || '-' }). Nominal Rp ${Number(r.payment?.amount || paySettings.value.payment_amount || 0).toLocaleString('id-ID')}. Cek status: ${location.origin}/ppdb/cek-status?nomor=${encodeURIComponent(r.registration_number || '')}`)
  return `https://wa.me/${waPhone(r.phone)}?text=${msg}`
}
async function verifyPayment(status) {
  if (!detail.value) return
  const payload = { status, note: paymentAction.value.note || null }
  if (status === 'lunas') { payload.method = paymentAction.value.method; payload.amount = paymentAction.value.amount || detail.value.payment?.amount; payload.paid_at = paymentAction.value.paid_at }
  const r = await fetch('/api/ppdb-registrations/' + detail.value.id + '/payment', { method: 'PUT', headers: { 'Content-Type': 'application/json', ...auth() }, body: JSON.stringify(payload) })
  const j = await r.json().catch(()=>({}))
  if (!r.ok) { alert(j.errors ? Object.values(j.errors).flat()[0] : (j.message || 'Gagal verifikasi pembayaran')); return }
  await openDetail({ id: detail.value.id }); await loadPayments(); await loadStats()
}
async function verifyDoc(type, status) {
  if (!detail.value) return
  const note = status === 'ditolak' ? prompt('Catatan penolakan berkas:') : null
  if (status === 'ditolak' && !note) return
  const r = await fetch(`/api/ppdb-registrations/${detail.value.id}/documents/${type}`, { method: 'PUT', headers: { 'Content-Type': 'application/json', ...auth() }, body: JSON.stringify({ status, note }) })
  const j = await r.json().catch(()=>({}))
  if (!r.ok) { alert(j.errors ? Object.values(j.errors).flat()[0] : (j.message || 'Gagal verifikasi berkas')); return }
  await openDetail({ id: detail.value.id }); await loadPayments()
}
function downloadDoc(type) { if (!detail.value) return; downloadBlob(`/api/ppdb-registrations/${detail.value.id}/documents/${type}/file`, `${type}.bin`) }
function downloadProof() { if (!detail.value) return; downloadBlob(`/api/ppdb-registrations/${detail.value.id}/payment/proof`, 'bukti-bayar') }
function formatBytes(value) {
  const size = Number(value)
  if (!Number.isFinite(size)) return '—'
  if (size < 1024) return `${size} B`
  const units = ['KB', 'MB', 'GB']
  let result = size / 1024
  let index = 0
  while (result >= 1024 && index < units.length - 1) { result /= 1024; index++ }
  return `${result.toFixed(result >= 10 ? 0 : 1)} ${units[index]}`
}
function filenameFromResponse(response) {
  const disposition = response.headers.get('content-disposition') || ''
  const match = disposition.match(/filename\*?=(?:UTF-8'')?"?([^";]+)"?/i)
  return match?.[1] ? decodeURIComponent(match[1]) : ''
}
function saveBlob(blob, filename) {
  const url = URL.createObjectURL(blob)
  const a = document.createElement('a')
  a.href = url
  a.download = filename || 'berkas'
  document.body.appendChild(a)
  a.click()
  a.remove()
  URL.revokeObjectURL(url)
}
async function downloadBlob(path, fallbackName) {
  const r = await fetch(path, { headers: auth() })
  if (!r.ok) { const j = await r.json().catch(() => ({})); alert(j.message || j.report || 'Gagal mengunduh berkas'); return }
  saveBlob(await r.blob(), filenameFromResponse(r) || fallbackName)
}
function fileUrl(file, download = false) {
  if (!detail.value) return ''
  const base = `/api/ppdb-registrations/${detail.value.id}`
  let url = ''
  if (file.kind === 'photo') url = `${base}/files/photo`
  else if (file.kind === 'payment') url = `${base}/files/payment`
  else url = `${base}/files/documents/${file.type}`
  return download ? `${url}?download=1` : url
}
async function previewFile(file) {
  const r = await fetch(fileUrl(file), { headers: auth() })
  if (!r.ok) { alert('Gagal membuka berkas.'); return }
  const blob = await r.blob()
  const url = URL.createObjectURL(blob)
  if ((blob.type || file.mime || '').startsWith('image/')) {
    closeFilePreview()
    filePreview.value = { name: file.label, type: 'image', url }
  } else {
    window.open(url, '_blank', 'noopener')
    setTimeout(() => URL.revokeObjectURL(url), 60_000)
  }
}
function closeFilePreview() {
  if (filePreview.value?.url) URL.revokeObjectURL(filePreview.value.url)
  filePreview.value = null
}
function downloadFile(file) { downloadBlob(fileUrl(file, true), file.file_name) }
function downloadRegistrationZip() {
  if (!detail.value) return
  downloadBlob(`/api/ppdb-registrations/${detail.value.id}/zip`, 'berkas-pendaftar.zip')
}
function toggleSelectAll(event) {
  selectedIds.value = event.target.checked ? rows.value.map((r) => r.id) : []
}
async function downloadSelectedZip() {
  if (!selectedIds.value.length) return
  await downloadZipBlob({ ids: selectedIds.value })
}
async function downloadFilteredZip() {
  const payload = {}
  Object.entries(filters.value).forEach(([key, value]) => { if (value) payload[key] = value })
  await downloadZipBlob(payload)
}
async function downloadZipBlob(payload) {
  zipBusy.value = true
  try {
    const r = await fetch('/api/ppdb-registrations/zip', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', ...auth() },
      body: JSON.stringify(payload),
    })
    if (!r.ok) {
      const j = await r.json().catch(() => ({}))
      const message = j.errors ? Object.values(j.errors).flat()[0] : (j.message || 'Gagal mengunduh ZIP')
      alert(message)
      return
    }
    saveBlob(await r.blob(), filenameFromResponse(r) || 'ppdb-berkas.zip')
  } finally {
    zipBusy.value = false
  }
}
function downloadRegistrationPdf(r) { downloadBlob('/api/ppdb-registrations/' + r.id + '/pdf', 'formulir-ppdb.pdf') }
function downloadRecapPdf() {
  const q = new URLSearchParams()
  Object.entries(filters.value).forEach(([k, v]) => { if (v) q.set(k, String(v)) })
  downloadBlob('/api/ppdb-registrations/pdf?' + q.toString(), 'rekap-ppdb.pdf')
}
async function uploadAdminPhoto() {
  if (!detail.value) return
  const file = adminPhotoInput.value?.files?.[0]
  if (!file) { alert('Pilih file foto terlebih dahulu.'); return }
  uploadingPhoto.value = true
  try {
    const fd = new FormData()
    fd.append('photo', file)
    const r = await fetch('/api/ppdb-registrations/' + detail.value.id + '/photo', { method: 'POST', headers: auth(), body: fd })
    const j = await r.json().catch(() => ({}))
    if (!r.ok) throw new Error(j.message || (j.errors ? Object.values(j.errors).flat()[0] : 'Gagal mengunggah foto'))
    detail.value = j
    const pr = await fetch('/api/ppdb-registrations/' + detail.value.id + '/photo', { headers: auth() })
    if (pr.ok) photoUrl.value = URL.createObjectURL(await pr.blob())
    if (adminPhotoInput.value) adminPhotoInput.value.value = ''
    await loadRows(filters.value)
  } catch (e) {
    alert(e.message)
  } finally {
    uploadingPhoto.value = false
  }
}

onMounted(loadAll)
</script>

<style scoped>
.input { width: 100%; min-height: 44px; padding: 8px 12px; border: 1px solid var(--color-outline-variant); border-radius: 10px; background: var(--color-surface-container-lowest); color: var(--color-on-surface); font-size: 14px; }
.btn { min-height: 44px; padding: 8px 12px; border: 1px solid var(--color-outline-variant); border-radius: 10px; background: var(--color-surface-container-lowest); color: var(--color-on-surface); font-size: 12px; font-weight: 700; }
.btn--sm { min-height: 40px; padding: 6px 10px; font-size: 11px; }
.btn--primary { background: var(--color-primary); color: var(--color-on-primary); border-color: var(--color-primary); }
.btn--danger { background: var(--color-error); color: var(--color-on-error); border-color: var(--color-error); }
.btn:disabled, .btn--danger:disabled { opacity: .55; cursor: not-allowed; }
.ppdb-row__text { min-width: 0; flex: 1 1 0%; }
.ppdb-row__name { overflow-wrap: anywhere; word-break: break-word; line-height: 1.35; }
.ppdb-row__meta { overflow-wrap: anywhere; word-break: break-word; line-height: 1.45; color: var(--color-on-surface-variant); }
.ppdb-row__reg { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 100%; display: inline-block; vertical-align: bottom; }
.ppdb-row__actions { min-width: 0; }
.ppdb-action-btn { min-height: 36px; padding: 0 10px; border: 1px solid var(--color-outline-variant); border-radius: 8px; font-size: 12px; font-weight: 700; background: var(--color-surface-container-lowest); color: var(--color-on-surface); white-space: nowrap; }
.ppdb-status-select { min-height: 36px; padding: 0 10px; border: 1px solid var(--color-outline-variant); border-radius: 8px; font-size: 12px; font-weight: 700; background: var(--color-surface-container-lowest); color: var(--color-on-surface); flex: 1 1 120px; min-width: 120px; max-width: 100%; }
@media (max-width: 680px) {
  .ppdb-row { padding: 12px; }
  .ppdb-status-select { flex-basis: 140px; }
}
</style>
