<template>
<div class="ppdb-settings space-y-4">
  <div v-if="canViewSettings" class="bg-surface-container-lowest border border-outline-variant rounded-xl p-4 space-y-4">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
      <div>
        <h3 class="font-bold text-sm text-on-surface">Pengaturan PPDB</h3>
        <p class="text-xs text-on-surface-variant">Toggle offline, nominal, batas bayar, dan rekening tujuan.</p>
      </div>
      <span class="px-2 py-1 rounded-full text-[11px] font-bold border" :class="settings.offline_enabled ? 'bg-success-bg text-success border-success-solid' : 'bg-surface-container text-on-surface-variant border-outline-variant'">
        Input Offline: {{ settings.offline_enabled ? 'ON' : 'OFF' }}
      </span>
    </div>
    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
      <label class="flex items-center gap-2 text-sm font-semibold text-on-surface">
        <input type="checkbox" v-model="settings.offline_enabled" :disabled="!canManageSettings" />
        Izinkan input offline panitia
      </label>
      <label class="text-sm">
        <span class="block text-xs font-semibold text-on-surface-variant mb-1">Nominal pendaftaran (Rp)</span>
        <input v-model.number="settings.payment_amount" type="number" min="0" class="input" :disabled="!canManageSettings" />
      </label>
      <label class="text-sm">
        <span class="block text-xs font-semibold text-on-surface-variant mb-1">Batas bayar (hari)</span>
        <input v-model.number="settings.payment_deadline_days" type="number" min="1" max="365" class="input" :disabled="!canManageSettings" />
      </label>
    </div>
    <div class="flex gap-2">
      <button v-if="canManageSettings" @click="saveSettings" :disabled="savingSettings" class="btn btn--primary btn--sm">{{ savingSettings ? 'Menyimpan...' : 'Simpan Pengaturan' }}</button>
      <span v-if="!canManageSettings" class="text-xs text-on-surface-variant">Hanya admin utama yang dapat mengubah pengaturan ini.</span>
    </div>

    <div class="border-t border-outline-variant pt-4 space-y-3">
      <div class="flex items-center justify-between gap-2">
        <h4 class="font-bold text-sm text-on-surface">Rekening Tujuan</h4>
        <button v-if="canManageSettings" @click="resetBankForm" class="btn btn--ghost btn--sm">+ Rekening</button>
      </div>
      <div v-if="canManageSettings" class="grid grid-cols-1 md:grid-cols-4 gap-2">
        <input v-model="bankForm.bank_name" class="input" placeholder="Bank" />
        <input v-model="bankForm.account_number" class="input" placeholder="Nomor rekening" />
        <input v-model="bankForm.account_holder" class="input" placeholder="Atas nama" />
        <div class="flex gap-2">
          <label class="flex items-center gap-1 text-xs font-semibold"><input type="checkbox" v-model="bankForm.is_active" /> Aktif</label>
          <button @click="saveBank" class="btn btn--primary btn--sm">{{ bankForm.id ? 'Update' : 'Tambah' }}</button>
        </div>
      </div>
      <div class="space-y-1">
        <div v-for="b in bankAccounts" :key="b.id" class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 p-2 rounded-lg border border-outline-variant bg-surface-container-low">
          <div class="text-sm">
            <span class="font-bold">{{ b.bank_name }}</span> - {{ b.account_number }} <span class="text-on-surface-variant">a.n. {{ b.account_holder }}</span>
            <span v-if="!b.is_active" class="ml-2 text-xs text-warning">(nonaktif)</span>
          </div>
          <div v-if="canManageSettings" class="flex gap-1">
            <button @click="editBank(b)" class="btn btn--ghost btn--sm">Edit</button>
            <button @click="removeBank(b)" class="btn btn--destructive btn--sm">Hapus</button>
          </div>
        </div>
        <div v-if="!bankAccounts.length" class="text-xs text-on-surface-variant">Belum ada rekening.</div>
      </div>
    </div>
  </div>

  <div class="flex gap-2"><button @click="openCreate" class="btn btn--primary btn--sm">+ Gelombang</button></div>

  <Transition name="fade">
    <div v-if="showForm" class="bg-surface-container-low border border-outline-variant rounded-xl p-4 space-y-3">
      <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
        <input v-model="form.name" placeholder="Nama gelombang *" class="input" />
        <input v-model="form.slug" placeholder="Slug (auto)" class="input" />
        <textarea v-model="form.description" placeholder="Deskripsi" rows="2" class="md:col-span-2 input"></textarea>
        <input v-model="form.start_date" type="date" class="input" />
        <input v-model="form.end_date" type="date" class="input" />
        <input v-model="form.schedule_days" placeholder="Hari pendaftaran (cth: Setiap hari Sabtu s/d Kamis)" class="input" />
        <input v-model="form.schedule_hours" placeholder="Jam pendaftaran (cth: Pukul 09.00-12.00 WIB dan 14.00-17.00 WIB)" class="input" />
        <select v-model="form.status" class="input"><option value="buka">buka</option><option value="tutup">tutup</option><option value="archived">archived</option></select>
        <label class="flex items-center gap-2 text-xs font-bold"><input type="checkbox" v-model="form.is_public" /> Public</label>
      </div>
      <p v-if="formError" class="text-xs text-error bg-error-bg border border-error rounded-xl px-3 py-2">{{ formError }}</p>
      <div class="flex gap-2"><button @click="submit" class="btn btn--primary btn--sm">Simpan</button><button @click="showForm=false" class="btn btn--ghost btn--sm">Batal</button></div>
    </div>
  </Transition>

  <div v-if="loading" class="text-center py-6 text-sm text-on-surface-variant">Memuat...</div>
  <div v-else class="space-y-2">
        <div v-for="w in waves" :key="w.id" class="p-3 sm:p-4 bg-surface-container-lowest border border-outline-variant rounded-xl flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
      <div class="min-w-0 flex-1">
        <div class="font-bold text-sm ppdb-break">{{ w.name }}</div>
        <div class="text-xs text-on-surface-variant ppdb-break mt-1">{{ (w.start_date||'').slice(0,10) }} ? {{ (w.end_date||'').slice(0,10) }} ? {{ w.status }} ? {{ w.is_public?'public':'private' }}</div>
      </div>
      <div class="flex flex-wrap gap-2 sm:gap-1 sm:shrink-0"><button @click="selectedWave=w.id;loadRegs()" class="btn btn--ghost btn--sm">Pendaftar</button><button @click="openEdit(w)" class="btn btn--ghost btn--sm">Edit</button><button @click="remove(w)" class="btn btn--destructive btn--sm">Hapus</button></div>
    </div>
    <div v-if="!waves.length" class="text-center py-6 text-sm text-on-surface-variant">Belum ada gelombang.</div>
  </div>

  <Transition name="fade">
    <div v-if="selectedWave" class="bg-surface-container-lowest border border-outline-variant rounded-xl p-4 space-y-3">
      <h3 class="font-bold text-sm">Pendaftar — Gelombang #{{ selectedWave }}</h3>
      <div class="flex flex-wrap gap-2">
        <input v-model="regSearch" @input="onRegSearch" placeholder="Cari nama/NISN" class="input sm:max-w-xs" />
        <select v-model="regStatus" @change="loadRegs" class="input sm:max-w-[180px]"><option value="">Semua status</option><option value="pending">pending</option><option value="diterima">diterima</option><option value="ditolak">ditolak</option><option value="cadangan">cadangan</option></select>
        <select v-model="regJenjang" @change="loadRegs" class="input sm:max-w-[220px]"><option value="">Semua jalur</option><option value="lanjut">Jenjang Lanjut</option><option value="sma">Pendaftaran SMA</option><option value="smp">Pendaftaran SMP</option><option value="salafiyah">Salafiyah Santri Putri</option></select>
        <button @click="downloadRecapPdf" class="btn btn--primary btn--sm">Rekap PDF</button>
      </div>
      <div class="space-y-1">
                <div v-for="r in regs" :key="r.id" class="ppdb-reg-row p-3 sm:p-2 bg-surface-container-low border border-outline-variant rounded-xl flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-2">
          <div class="min-w-0 flex-1">
            <div class="font-bold text-sm sm:text-xs ppdb-break">{{ r.name }} <span class="text-on-surface-variant font-medium">({{ r.nisn||'-' }})</span></div>
            <div class="text-xs text-on-surface-variant ppdb-break mt-1"><span class="ppdb-reg-num">{{ r.registration_number || ('#'+r.id) }}</span><span aria-hidden="true"> ? </span>{{ jenjangLabel(r.jenjang) }} ? {{ r.phone||'-' }}</div>
          </div>
          <div class="flex flex-wrap items-center gap-2 sm:gap-1 sm:shrink-0">
            <button @click="downloadRegistrationPdf(r)" class="ppdb-action-btn">PDF</button>
            <button @click="openDetail(r)" class="ppdb-action-btn">Detail</button>
            <select :value="r.status" @change="e=>updateStatus(r,e.target.value)" class="ppdb-status-select"><option value="pending">pending</option><option value="diterima">diterima</option><option value="ditolak">ditolak</option><option value="cadangan">cadangan</option></select>
          </div>
        </div>
        <div v-if="!regs.length" class="text-center py-4 text-xs text-on-surface-variant">Belum ada pendaftar.</div>
      </div>
    </div>
  </Transition>

  <Transition name="modal-fade">
    <div v-if="detail" class="ppdb-modal-root fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm" @click.self="closeDetail">
      <div class="modal-shell w-full max-w-[960px] max-h-[90vh] flex flex-col rounded-2xl border border-outline-variant bg-surface-container-lowest text-on-surface shadow-2xl overflow-hidden" role="dialog" aria-modal="true">
        <div class="modal-header sticky top-0 z-20 flex items-center justify-between gap-4 border-b border-outline-variant bg-surface-container-lowest/95 backdrop-blur" style="padding:24px 32px;">
          <div>
            <div class="header-kicker">Form Biodata Pendaftar</div>
            <div class="header-reg">{{ detail.registration_number || ('#'+detail.id) }}</div>
          </div>
          <button @click="closeDetail" class="icon-close" aria-label="Tutup"><span class="material-symbols-outlined">close</span></button>
        </div>

        <div class="modal-body flex-1 overflow-y-auto" style="padding:32px;">
          <p v-if="saveError" class="mb-6 text-sm text-error bg-error-bg border border-error rounded-xl px-4 py-3">{{ saveError }}</p>

          <div class="profile-card rounded-2xl border border-outline-variant bg-surface-container-low/60 flex flex-col sm:flex-row gap-6 items-start" style="padding:24px;">
            <div class="photo-wrap shrink-0">
              <img v-if="photoUrl" :src="photoUrl" alt="Foto pendaftar" class="w-[140px] aspect-[3/4] object-cover rounded-xl border border-outline-variant bg-surface-container" />
              <div v-else class="w-[140px] aspect-[3/4] rounded-xl border border-outline-variant bg-primary/10 text-primary flex items-center justify-center text-4xl font-bold select-none">{{ initials(detail.name) }}</div>
            </div>
            <div class="min-w-0 flex-1">
              <h2 class="profile-name">{{ detail.name || '—' }}</h2>
              <p class="profile-reg">{{ detail.registration_number || ('#'+detail.id) }}</p>
              <div class="flex flex-wrap gap-2 mt-4">
                <span class="badge" :class="jenjangBadgeClass(detail.jenjang)">{{ jenjangLabel(detail.jenjang) }}</span>
                <span class="badge bg-surface-container-high text-on-surface border-outline-variant">{{ detail.wave?.name || '—' }}</span>
                <span class="badge capitalize" :class="statusBadgeClass(detail.status)">{{ detail.status || 'pending' }}</span>
              </div>
              <p v-if="detail.last_edited_by" class="text-xs text-on-surface-variant mt-4">Terakhir diubah oleh <b class="text-on-surface">{{ detail.last_edited_by }}</b> pada {{ fmtDateTime(detail.last_edited_at) }}</p>
            </div>
          </div>

          <div v-if="!editMode" class="mt-6 space-y-6">
            <section class="form-section">
              <h3 class="section-title"><span class="material-symbols-outlined">person</span>Data Pribadi</h3>
              <div class="section-grid">
                <RField label="NIK" :value="detail.nik" mono />
                <RField label="Jenis Kelamin" :value="genderLabel(detail.gender)" />
                <RField label="Tempat & Tanggal Lahir" :value="ttl(detail)" class="md:col-span-2" />
                <RField label="Golongan Darah" :value="detail.blood_type" />
                <RField label="NISN" :value="detail.nisn" mono />
              </div>
            </section>

            <section class="form-section">
              <h3 class="section-title"><span class="material-symbols-outlined">school</span>Data Pendaftaran</h3>
              <div class="section-grid">
                <RField label="Jalur" :value="jenjangLabel(detail.jenjang)" />
                <RField label="Gelombang" :value="detail.wave?.name" />
                <RField label="Sekolah Asal" :value="detail.origin_school_name" class="md:col-span-2" />
              </div>
            </section>

            <section class="form-section">
              <h3 class="section-title"><span class="material-symbols-outlined">home</span>Alamat Lengkap</h3>
              <div class="section-grid">
                <RField label="Alamat" :value="detail.address" class="md:col-span-2" />
                <RField label="Desa/Kelurahan" :value="detail.village" />
                <RField label="Kecamatan" :value="detail.district" />
                <RField label="Kabupaten/Kota" :value="detail.city" />
                <RField label="Provinsi" :value="detail.province" />
              </div>
            </section>

            <section class="form-section">
              <h3 class="section-title"><span class="material-symbols-outlined">family_restroom</span>Data Orang Tua & Wali</h3>
              <div class="section-grid">
                <RField label="Ayah" :value="detail.father_name" />
                <RField label="Ibu" :value="detail.mother_name" />
                <RField label="Wali" :value="detail.guardian_not_required ? 'Tidak diperlukan' : detail.guardian_name" />
                <RField label="Pembiaya" :value="detail.financier_name" />
                <RField label="Hubungan Wali" :value="detail.guardian_not_required ? '—' : detail.guardian_relation" />
                <RField label="Hubungan Pembiaya" :value="detail.financier_relation" />
              </div>
            </section>

            <section class="form-section">
              <h3 class="section-title"><span class="material-symbols-outlined">contact_phone</span>Kontak Darurat & Mahram</h3>
              <div class="section-grid">
                <RField label="Nama Kontak Darurat" :value="detail.emergency_name" />
                <RField label="No. HP Darurat" :value="detail.emergency_phone" />
                <RField label="Hubungan Darurat" :value="detail.emergency_relation" />
                <RField label="Mahram" :value="detail.mahram_name" />
              </div>
            </section>

            <section class="form-section">
              <h3 class="section-title"><span class="material-symbols-outlined">history</span>Riwayat</h3>
              <div class="section-grid">
                <RField label="Riwayat Kesehatan" :value="(detail.medical_history||[]).join(', ') || detail.medical_history_note" class="md:col-span-2" />
                <RField label="Catatan" :value="detail.notes" class="md:col-span-2" />
              </div>
            </section>
          </div>

          <div v-else class="mt-6 space-y-6">
            <section class="form-section">
              <h3 class="section-title"><span class="material-symbols-outlined">confirmation_number</span>Data Pendaftaran</h3>
              <div class="section-grid">
                <EField label="Nomor Pendaftaran *" v-model="formEdit.registration_number" :error="fieldErrors.registration_number" mono />
                <EField label="NISN" v-model="formEdit.nisn" :error="fieldErrors.nisn" mono />
                <ESelect label="Jalur *" v-model="formEdit.jenjang" :error="fieldErrors.jenjang" :options="jenjangOptions" @change="onEditJenjang" />
                <ESelect label="Gelombang *" v-model="formEdit.wave_id" :error="fieldErrors.wave_id" :options="waveOptions" />
              </div>
            </section>

            <section class="form-section">
              <h3 class="section-title"><span class="material-symbols-outlined">person</span>Data Pribadi Santri</h3>
              <div class="section-grid">
                <EField label="Nama Lengkap *" v-model="formEdit.name" :error="fieldErrors.name" class="md:col-span-2" />
                <EField label="NIK (16 digit) *" v-model="formEdit.nik" :error="fieldErrors.nik" mono />
                <ESelect label="Jenis Kelamin *" v-model="formEdit.gender" :error="fieldErrors.gender" :options="genderOptions" :disabled="formEdit.jenjang==='salafiyah'" />
                <EField label="Tempat Lahir *" v-model="formEdit.birth_place" :error="fieldErrors.birth_place" />
                <EField label="Tanggal Lahir *" v-model="formEdit.birth_date" type="date" :error="fieldErrors.birth_date" />
                <ESelect label="Kewarganegaraan *" v-model="formEdit.nationality" :error="fieldErrors.nationality" :options="nationalityOptions" />
                <EField v-if="formEdit.nationality === 'Lainnya'" label="Sebutkan Kewarganegaraan *" v-model="formEdit.nationality_other" :error="fieldErrors.nationality_other" />
                <EField label="Anak Ke-" v-model="formEdit.child_order" type="number" :error="fieldErrors.child_order" />
                <EField label="Jumlah Saudara" v-model="formEdit.sibling_count" type="number" :error="fieldErrors.sibling_count" />
                <ESelect label="Status Anak" v-model="formEdit.orphan_status" :error="fieldErrors.orphan_status" :options="orphanOptions" />
                <ESelect label="Bahasa Sehari-hari" v-model="formEdit.daily_language" :error="fieldErrors.daily_language" :options="dailyLanguageOptions" />
                <EField v-if="formEdit.daily_language === 'Lainnya'" label="Sebutkan Bahasa *" v-model="formEdit.daily_language_other" :error="fieldErrors.daily_language_other" />
                <ESelect label="Golongan Darah *" v-model="formEdit.blood_type" :error="fieldErrors.blood_type" :options="bloodOptions" />
                <EField label="No. HP" v-model="formEdit.phone" :error="fieldErrors.phone" />
                <EField label="Email" v-model="formEdit.email" type="email" :error="fieldErrors.email" />
              </div>
            </section>

            <section class="form-section">
              <h3 class="section-title"><span class="material-symbols-outlined">home</span>Alamat & Sekolah Asal</h3>
              <div class="section-grid">
                <EArea label="Alamat Lengkap *" v-model="formEdit.address" :error="fieldErrors.address" class="md:col-span-2" />
                <EField label="Desa/Kelurahan *" v-model="formEdit.village" :error="fieldErrors.village" />
                <EField label="Kecamatan *" v-model="formEdit.district" :error="fieldErrors.district" />
                <EField label="Kabupaten/Kota *" v-model="formEdit.city" :error="fieldErrors.city" />
                <EField label="Provinsi *" v-model="formEdit.province" :error="fieldErrors.province" />
                <EField label="Kode Pos" v-model="formEdit.postal_code" :error="fieldErrors.postal_code" />
                <EField label="Sekolah Asal *" v-model="formEdit.origin_school_name" :error="fieldErrors.origin_school_name" class="md:col-span-2" />
                <EArea label="Alamat Sekolah Asal" v-model="formEdit.origin_school_address" :error="fieldErrors.origin_school_address" class="md:col-span-2" />
              </div>
            </section>

            <section class="form-section">
              <h3 class="section-title"><span class="material-symbols-outlined">man</span>Data Ayah</h3>
              <div class="section-grid">
                <EField label="No. Kartu Keluarga *" v-model="formEdit.father_family_card" :error="fieldErrors.father_family_card" />
                <EField label="Nama Ayah *" v-model="formEdit.father_name" :error="fieldErrors.father_name" />
                <EField label="NIK Ayah" v-model="formEdit.father_nik" :error="fieldErrors.father_nik" mono />
                <EField label="Tempat Lahir" v-model="formEdit.father_birth_place" :error="fieldErrors.father_birth_place" />
                <EField label="Tanggal Lahir" v-model="formEdit.father_birth_date" type="date" :error="fieldErrors.father_birth_date" />
                <ESelect label="Kewarganegaraan" v-model="formEdit.father_nationality" :error="fieldErrors.father_nationality" :options="nationalityOptions" />
                <EField v-if="formEdit.father_nationality === 'Lainnya'" label="Sebutkan *" v-model="formEdit.father_nationality_other" :error="fieldErrors.father_nationality_other" />
                <EField label="Pendidikan Terakhir" v-model="formEdit.father_education" :error="fieldErrors.father_education" />
                <EField label="Pekerjaan" v-model="formEdit.father_occupation" :error="fieldErrors.father_occupation" />
                <EField label="No. Telepon/HP" v-model="formEdit.father_phone" :error="fieldErrors.father_phone" />
                <EArea label="Alamat Lengkap" v-model="formEdit.father_address" :error="fieldErrors.father_address" class="md:col-span-2" />
                <EField label="Desa/Kelurahan" v-model="formEdit.father_village" :error="fieldErrors.father_village" />
                <EField label="Kecamatan" v-model="formEdit.father_district" :error="fieldErrors.father_district" />
                <EField label="Kabupaten/Kota" v-model="formEdit.father_city" :error="fieldErrors.father_city" />
                <EField label="Provinsi" v-model="formEdit.father_province" :error="fieldErrors.father_province" />
                <EField label="Kode Pos" v-model="formEdit.father_postal_code" :error="fieldErrors.father_postal_code" />
                <label class="flex items-center gap-2 text-sm font-medium md:col-span-2"><input type="checkbox" v-model="formEdit.father_is_deceased" /> Sudah meninggal dunia</label>
                <template v-if="formEdit.father_is_deceased">
                  <EField label="Tanggal Meninggal *" v-model="formEdit.father_death_date" type="date" :error="fieldErrors.father_death_date" />
                  <EField label="Tempat Meninggal *" v-model="formEdit.father_death_place" :error="fieldErrors.father_death_place" />
                  <EField label="Sebab Meninggal *" v-model="formEdit.father_death_cause" :error="fieldErrors.father_death_cause" class="md:col-span-2" />
                </template>
              </div>
            </section>

            <section class="form-section">
              <h3 class="section-title"><span class="material-symbols-outlined">woman</span>Data Ibu</h3>
              <div class="section-grid">
                <EField label="No. Kartu Keluarga *" v-model="formEdit.mother_family_card" :error="fieldErrors.mother_family_card" />
                <EField label="Nama Ibu *" v-model="formEdit.mother_name" :error="fieldErrors.mother_name" />
                <EField label="NIK Ibu" v-model="formEdit.mother_nik" :error="fieldErrors.mother_nik" mono />
                <EField label="Tempat Lahir" v-model="formEdit.mother_birth_place" :error="fieldErrors.mother_birth_place" />
                <EField label="Tanggal Lahir" v-model="formEdit.mother_birth_date" type="date" :error="fieldErrors.mother_birth_date" />
                <ESelect label="Kewarganegaraan" v-model="formEdit.mother_nationality" :error="fieldErrors.mother_nationality" :options="nationalityOptions" />
                <EField v-if="formEdit.mother_nationality === 'Lainnya'" label="Sebutkan *" v-model="formEdit.mother_nationality_other" :error="fieldErrors.mother_nationality_other" />
                <EField label="Pendidikan Terakhir" v-model="formEdit.mother_education" :error="fieldErrors.mother_education" />
                <EField label="Pekerjaan" v-model="formEdit.mother_occupation" :error="fieldErrors.mother_occupation" />
                <EField label="No. Telepon/HP" v-model="formEdit.mother_phone" :error="fieldErrors.mother_phone" />
                <EArea label="Alamat Lengkap" v-model="formEdit.mother_address" :error="fieldErrors.mother_address" class="md:col-span-2" />
                <EField label="Desa/Kelurahan" v-model="formEdit.mother_village" :error="fieldErrors.mother_village" />
                <EField label="Kecamatan" v-model="formEdit.mother_district" :error="fieldErrors.mother_district" />
                <EField label="Kabupaten/Kota" v-model="formEdit.mother_city" :error="fieldErrors.mother_city" />
                <EField label="Provinsi" v-model="formEdit.mother_province" :error="fieldErrors.mother_province" />
                <EField label="Kode Pos" v-model="formEdit.mother_postal_code" :error="fieldErrors.mother_postal_code" />
                <label class="flex items-center gap-2 text-sm font-medium md:col-span-2"><input type="checkbox" v-model="formEdit.mother_is_deceased" /> Sudah meninggal dunia</label>
                <template v-if="formEdit.mother_is_deceased">
                  <EField label="Tanggal Meninggal *" v-model="formEdit.mother_death_date" type="date" :error="fieldErrors.mother_death_date" />
                  <EField label="Tempat Meninggal *" v-model="formEdit.mother_death_place" :error="fieldErrors.mother_death_place" />
                  <EField label="Sebab Meninggal *" v-model="formEdit.mother_death_cause" :error="fieldErrors.mother_death_cause" class="md:col-span-2" />
                </template>
              </div>
            </section>

            <section class="form-section">
              <h3 class="section-title"><span class="material-symbols-outlined">payments</span>Data Pembiaya</h3>
              <div class="section-grid">
                <ESelect label="Sumber Pembiayaan" v-model="formEdit.financier_source" :error="fieldErrors.financier_source" :options="financierSourceOptions" />
                <EField label="Nama Pembiaya *" v-model="formEdit.financier_name" :error="fieldErrors.financier_name" />
                <EField label="Hubungan Dengan Santri *" v-model="formEdit.financier_relation" :error="fieldErrors.financier_relation" />
                <EField label="No. Telepon/HP" v-model="formEdit.financier_phone" :error="fieldErrors.financier_phone" />
                <EField label="Tempat Lahir" v-model="formEdit.financier_birth_place" :error="fieldErrors.financier_birth_place" />
                <EField label="Tanggal Lahir" v-model="formEdit.financier_birth_date" type="date" :error="fieldErrors.financier_birth_date" />
                <ESelect label="Kewarganegaraan" v-model="formEdit.financier_nationality" :error="fieldErrors.financier_nationality" :options="nationalityOptions" />
                <EField v-if="formEdit.financier_nationality === 'Lainnya'" label="Sebutkan *" v-model="formEdit.financier_nationality_other" :error="fieldErrors.financier_nationality_other" />
                <EField label="Pendidikan" v-model="formEdit.financier_education" :error="fieldErrors.financier_education" />
                <EField label="Pekerjaan" v-model="formEdit.financier_occupation" :error="fieldErrors.financier_occupation" />
                <EArea label="Alamat Lengkap" v-model="formEdit.financier_address" :error="fieldErrors.financier_address" class="md:col-span-2" />
                <EField label="Desa/Kelurahan" v-model="formEdit.financier_village" :error="fieldErrors.financier_village" />
                <EField label="Kecamatan" v-model="formEdit.financier_district" :error="fieldErrors.financier_district" />
                <EField label="Kabupaten/Kota" v-model="formEdit.financier_city" :error="fieldErrors.financier_city" />
                <EField label="Provinsi" v-model="formEdit.financier_province" :error="fieldErrors.financier_province" />
                <EField label="Kode Pos" v-model="formEdit.financier_postal_code" :error="fieldErrors.financier_postal_code" />
              </div>
            </section>

            <section class="form-section">
              <h3 class="section-title"><span class="material-symbols-outlined">contact_phone</span>Kontak Darurat</h3>
              <div class="section-grid">
                <EField label="Nama Kontak Darurat *" v-model="formEdit.emergency_name" :error="fieldErrors.emergency_name" />
                <EField label="Hubungan *" v-model="formEdit.emergency_relation" :error="fieldErrors.emergency_relation" />
                <EField label="No. Telepon/HP *" v-model="formEdit.emergency_phone" :error="fieldErrors.emergency_phone" />
                <EField label="Tempat Lahir" v-model="formEdit.emergency_birth_place" :error="fieldErrors.emergency_birth_place" />
                <EField label="Tanggal Lahir" v-model="formEdit.emergency_birth_date" type="date" :error="fieldErrors.emergency_birth_date" />
                <ESelect label="Kewarganegaraan" v-model="formEdit.emergency_nationality" :error="fieldErrors.emergency_nationality" :options="nationalityOptions" />
                <EField v-if="formEdit.emergency_nationality === 'Lainnya'" label="Sebutkan *" v-model="formEdit.emergency_nationality_other" :error="fieldErrors.emergency_nationality_other" />
                <EField label="Pendidikan" v-model="formEdit.emergency_education" :error="fieldErrors.emergency_education" />
                <EField label="Pekerjaan" v-model="formEdit.emergency_occupation" :error="fieldErrors.emergency_occupation" />
                <EArea label="Alamat Lengkap" v-model="formEdit.emergency_address" :error="fieldErrors.emergency_address" class="md:col-span-2" />
              </div>
            </section>

            <section class="form-section">
              <h3 class="section-title"><span class="material-symbols-outlined">supervisor_account</span>Data Wali</h3>
              <div class="section-grid">
                <label class="flex items-center gap-2 text-sm font-medium md:col-span-2"><input type="checkbox" v-model="formEdit.guardian_not_required" /> Tidak ada wali / tidak diperlukan</label>
                <template v-if="!formEdit.guardian_not_required">
                  <EField label="Nama Wali *" v-model="formEdit.guardian_name" :error="fieldErrors.guardian_name" />
                  <EField label="Hubungan Wali *" v-model="formEdit.guardian_relation" :error="fieldErrors.guardian_relation" />
                  <EField label="No. Telepon/HP" v-model="formEdit.guardian_phone" :error="fieldErrors.guardian_phone" />
                  <EField label="Tempat Lahir" v-model="formEdit.guardian_birth_place" :error="fieldErrors.guardian_birth_place" />
                  <EField label="Tanggal Lahir" v-model="formEdit.guardian_birth_date" type="date" :error="fieldErrors.guardian_birth_date" />
                  <ESelect label="Kewarganegaraan" v-model="formEdit.guardian_nationality" :error="fieldErrors.guardian_nationality" :options="nationalityOptions" />
                  <EField v-if="formEdit.guardian_nationality === 'Lainnya'" label="Sebutkan *" v-model="formEdit.guardian_nationality_other" :error="fieldErrors.guardian_nationality_other" />
                  <EField label="Pendidikan" v-model="formEdit.guardian_education" :error="fieldErrors.guardian_education" />
                  <EField label="Pekerjaan" v-model="formEdit.guardian_occupation" :error="fieldErrors.guardian_occupation" />
                  <EArea label="Alamat Lengkap" v-model="formEdit.guardian_address" :error="fieldErrors.guardian_address" class="md:col-span-2" />
                </template>
              </div>
            </section>

            <section class="form-section">
              <h3 class="section-title"><span class="material-symbols-outlined">diversity_3</span>Data Mahram</h3>
              <div class="section-grid">
                <EField label="Nama Mahram" v-model="formEdit.mahram_name" :error="fieldErrors.mahram_name" />
                <EField label="Hubungan" v-model="formEdit.mahram_relation" :error="fieldErrors.mahram_relation" />
                <EField label="No. Telepon/HP" v-model="formEdit.mahram_phone" :error="fieldErrors.mahram_phone" />
                <EField label="Tempat Lahir" v-model="formEdit.mahram_birth_place" :error="fieldErrors.mahram_birth_place" />
                <EField label="Tanggal Lahir" v-model="formEdit.mahram_birth_date" type="date" :error="fieldErrors.mahram_birth_date" />
                <ESelect label="Kewarganegaraan" v-model="formEdit.mahram_nationality" :error="fieldErrors.mahram_nationality" :options="nationalityOptions" />
                <EField v-if="formEdit.mahram_nationality === 'Lainnya'" label="Sebutkan *" v-model="formEdit.mahram_nationality_other" :error="fieldErrors.mahram_nationality_other" />
                <EField label="Pendidikan" v-model="formEdit.mahram_education" :error="fieldErrors.mahram_education" />
                <EField label="Pekerjaan" v-model="formEdit.mahram_occupation" :error="fieldErrors.mahram_occupation" />
                <EArea label="Alamat Lengkap" v-model="formEdit.mahram_address" :error="fieldErrors.mahram_address" class="md:col-span-2" />
              </div>
            </section>

            <section class="form-section">
              <h3 class="section-title"><span class="material-symbols-outlined">health_and_safety</span>Kesehatan & Riwayat</h3>
              <div class="section-grid">
                <div class="field md:col-span-2">
                  <div class="field-label">Riwayat Kesehatan</div>
                  <div class="flex flex-wrap gap-x-5 gap-y-2 pt-1">
                    <label v-for="d in medicalOptions" :key="d" class="flex items-center gap-2 text-sm">
                      <input type="checkbox" :value="d" v-model="formEdit.medical_history" /> {{ d }}
                    </label>
                  </div>
                  <p v-if="fieldErrors.medical_history" class="field-error">{{ fieldErrors.medical_history }}</p>
                </div>
                <EField v-if="(formEdit.medical_history || []).includes('Lainnya')" label="Sebutkan Penyakit Lainnya *" v-model="formEdit.medical_history_other" :error="fieldErrors.medical_history_other" class="md:col-span-2" />
                <EArea label="Keterangan Kesehatan" v-model="formEdit.medical_history_note" :error="fieldErrors.medical_history_note" class="md:col-span-2" />
              </div>
            </section>

            <section class="form-section">
              <h3 class="section-title"><span class="material-symbols-outlined">verified</span>Verifikasi & Catatan</h3>
              <div class="section-grid">
                <EField label="Nama Pernyataan *" v-model="formEdit.declarant_name" :error="fieldErrors.declarant_name" class="md:col-span-2" />
                <ESelect label="Status" v-model="formEdit.status" :error="fieldErrors.status" :options="statusOptions" />
                <EArea label="Catatan Admin" v-model="formEdit.notes" :error="fieldErrors.notes" class="md:col-span-2" />
              </div>
            </section>
          </div>
        </div>

        <div class="modal-footer sticky bottom-0 z-20 flex flex-col sm:flex-row items-stretch sm:items-center justify-end gap-3 border-t border-outline-variant bg-surface-container-lowest/95 backdrop-blur" style="padding:20px 32px;">
          <template v-if="!editMode">
            <button v-if="can('ppdb.registrations.delete')" @click="openDelete" class="fbtn fbtn-danger sm:mr-auto"><span class="material-symbols-outlined text-[18px]">delete</span>Hapus Pendaftar</button>
            <button @click="startEdit" class="fbtn fbtn-primary"><span class="material-symbols-outlined text-[18px]">edit</span>Edit Data</button>
            <button @click="downloadRegistrationPdf(detail)" class="fbtn fbtn-outline"><span class="material-symbols-outlined text-[18px]">picture_as_pdf</span>Cetak PDF</button>
            <button @click="closeDetail" class="fbtn fbtn-ghost">Tutup</button>
          </template>
          <template v-else>
            <button @click="cancelEdit" class="fbtn fbtn-ghost">Batal</button>
            <button @click="saveEdit" :disabled="saving" class="fbtn fbtn-primary"><span v-if="saving" class="material-symbols-outlined text-[18px] animate-spin">progress_activity</span>{{ saving ? 'Menyimpan…' : 'Simpan Perubahan' }}</button>
          </template>
        </div>
      </div>
    </div>
  </Transition>

  <Transition name="modal-fade">
    <div v-if="deleteOpen" class="ppdb-modal-root fixed inset-0 z-[70] flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm" @click.self="closeDelete">
      <div class="w-full max-w-lg rounded-2xl border border-error bg-surface-container-lowest text-on-surface shadow-2xl p-5 space-y-3" role="dialog" aria-modal="true">
        <div class="flex items-center gap-2 text-error">
          <span class="material-symbols-outlined">warning</span>
          <h3 class="font-bold">Hapus Pendaftar</h3>
        </div>
        <p class="text-sm">Hapus pendaftar <b>{{ detail?.name }}</b> ({{ detail?.registration_number }})? Semua data dan berkas yang diunggah akan dihapus dan tidak bisa dikembalikan.</p>
        <p v-if="detail?.status === 'diterima' || detail?.payment?.status === 'lunas'" class="text-error bg-error-bg border border-error rounded-xl px-3 py-2 text-xs font-bold">
          <span v-if="detail?.status === 'diterima'">Pendaftar ini sudah DITERIMA.</span>
          <span v-if="detail?.payment?.status === 'lunas'"> Pembayaran pendaftar ini sudah LUNAS.</span>
          Pastikan Anda benar-benar ingin menghapusnya.
        </p>
        <label class="block text-xs font-semibold">Ketik nomor pendaftaran <b>{{ detail?.registration_number }}</b> untuk konfirmasi
          <input v-model="deleteConfirmText" class="input mt-1" :placeholder="detail?.registration_number || ''" autocomplete="off" />
        </label>
        <p v-if="deleteError" class="text-error text-xs">{{ deleteError }}</p>
        <div class="flex flex-wrap gap-2 justify-end pt-1">
          <button type="button" class="fbtn fbtn-ghost" :disabled="deleteBusy" @click="closeDelete">Batal</button>
          <button type="button" class="fbtn fbtn-danger" :disabled="deleteBusy || !detail?.registration_number || deleteConfirmText.trim() !== (detail?.registration_number || '')" @click="confirmDelete">{{ deleteBusy ? 'Menghapus…' : 'Ya, Hapus' }}</button>
        </div>
      </div>
    </div>
  </Transition>

  <Transition name="fade">
    <div v-if="toast" class="fixed bottom-5 right-5 z-[60] px-4 py-3 rounded-xl shadow-lg border text-sm font-semibold" :class="toastType==='error' ? 'bg-error-bg text-error border-error' : 'bg-success-solid text-white border-success-solid'">{{ toast }}</div>
  </Transition>
</div>
</template>

<script setup>
import { ref, computed, onMounted, onUnmounted, defineComponent, h } from 'vue'
import { useAuth } from '../../composables/useAuth'

const { can, user } = useAuth()
const token = () => localStorage.getItem('madani_token')
const auth = () => ({ Authorization: `Bearer ${token()}`, Accept: 'application/json' })
const waves = ref([]), loading = ref(false), showForm = ref(false), formError = ref('')
const toast = ref(''), toastType = ref('success')
const form = ref({ name: '', slug: '', description: '', start_date: '', end_date: '', schedule_days: '', schedule_hours: '', status: 'buka', is_public: true })
const selectedWave = ref(null), regs = ref([]), regSearch = ref(''), regStatus = ref(''), regJenjang = ref('')
const detail = ref(null), photoUrl = ref('')
const editMode = ref(false), saving = ref(false), saveError = ref(''), fieldErrors = ref({})
const formEdit = ref({})
const deleteOpen = ref(false), deleteBusy = ref(false), deleteConfirmText = ref(''), deleteError = ref('')
const settings = ref({ offline_enabled: false, payment_deadline_days: 7, payment_amount: 0 })
const bankAccounts = ref([])
const savingSettings = ref(false)
const bankForm = ref({ id: null, bank_name: '', account_number: '', account_holder: '', is_active: true, sort_order: 0 })
const canViewSettings = computed(() => can('ppdb.settings.view') || can('ppdb.settings.manage'))
const canManageSettings = computed(() => can('ppdb.settings.manage') && user.value?.role === 'admin_utama')

const jenjangLabels = { lanjut: 'Jenjang Lanjut', sma: 'Pendaftaran SMA', smp: 'Pendaftaran SMP', salafiyah: 'Salafiyah Santri Putri' }
const jenjangLabel = (v) => jenjangLabels[v] || '—'
const jenjangOptions = Object.entries(jenjangLabels).map(([v, t]) => ({ v, t }))
const waveOptions = computed(() => waves.value.map(w => ({ v: String(w.id), t: w.name })))
const bloodOptions = ['A','B','AB','O','Tidak Diketahui'].map(v => ({ v, t: v }))
const statusOptions = [{v:'pending',t:'Pending'},{v:'diterima',t:'Diterima'},{v:'ditolak',t:'Ditolak'},{v:'cadangan',t:'Cadangan'}]
const genderOptions = [{ v: 'L', t: 'Laki-laki' }, { v: 'P', t: 'Perempuan' }]
const nationalityOptions = [{ v: 'Indonesia', t: 'Indonesia' }, { v: 'Lainnya', t: 'Lainnya' }]
const orphanOptions = ['Yatim', 'Yatim Piatu', 'Piatu', 'Bukan Yatim'].map(v => ({ v, t: v }))
const dailyLanguageOptions = ['Bahasa Aceh/Daerah', 'Bahasa Indonesia', 'Lainnya'].map(v => ({ v, t: v }))
const financierSourceOptions = [{ v: 'ayah', t: 'Ayah' }, { v: 'ibu', t: 'Ibu' }, { v: 'lainnya', t: 'Lainnya' }]
const medicalOptions = ['TBC', 'Hepatitis', 'Asthma/Sesak', 'Epilepsi/Ayan', 'Kanker', 'Tipes', 'Tidak Ada', 'Lainnya']

function initials(name) { if (!name) return '?'; return String(name).trim().split(/\s+/).slice(0,2).map(s=>s[0]?.toUpperCase()||'').join('') || '?' }
function genderLabel(g) { return g === 'L' ? 'Laki-laki' : g === 'P' ? 'Perempuan' : (g || '—') }
function showToast(m, t = 'success') { toast.value = m; toastType.value = t; setTimeout(() => toast.value = '', 3500) }
function clearPhoto() { if (photoUrl.value) URL.revokeObjectURL(photoUrl.value); photoUrl.value = '' }
async function loadPhoto(reg) { clearPhoto(); if (!reg?.photo_path) return; try { const res = await fetch('/api/ppdb-registrations/' + reg.id + '/photo', { headers: auth() }); if (res.ok) photoUrl.value = URL.createObjectURL(await res.blob()) } catch {} }
function fmtDateTime(d) { if (!d) return '—'; try { return new Date(d).toLocaleString('id-ID', { dateStyle: 'medium', timeStyle: 'short' }) } catch { return d } }
function ttl(r) { const p = r.birth_place || ''; const d = r.birth_date ? String(r.birth_date).slice(0,10) : ''; return (p || d) ? `${p}${p && d ? ', ' : ''}${d}` : '—' }

function jenjangBadgeClass(j) { return { lanjut:'bg-primary-container text-on-primary-container border-primary-container', sma:'bg-tertiary-container text-on-tertiary-container border-tertiary-container', smp:'bg-secondary-container text-on-secondary-container border-secondary-container', salafiyah:'bg-warning-bg text-warning border-warning-solid' }[j] || 'bg-surface-container text-on-surface-variant border-outline-variant' }
function statusBadgeClass(s) { return { pending:'bg-warning-bg text-warning border-warning-solid', diterima:'bg-success-bg text-success border-success-solid', ditolak:'bg-error-bg text-error border-error-solid', cadangan:'bg-info-bg text-info border-info-solid' }[s] || 'bg-surface-container text-on-surface-variant border-outline-variant' }

async function openDetail(r) {
  try {
    const res = await fetch('/api/ppdb-registrations/' + r.id, { headers: auth() })
    if (res.ok) { detail.value = await res.json(); await loadPhoto(detail.value); editMode.value = false; fieldErrors.value = {}; saveError.value = ''; return }
  } catch {}
  detail.value = r; await loadPhoto(r); editMode.value = false
}
function closeDetail() { if (editMode.value && !confirm('Batalkan perubahan yang belum disimpan?')) return; editMode.value = false; detail.value = null; clearPhoto(); fieldErrors.value = {}; saveError.value = '' }
function openDelete() { deleteConfirmText.value = ''; deleteError.value = ''; deleteOpen.value = true }
function closeDelete() { if (deleteBusy.value) return; deleteOpen.value = false }
async function confirmDelete() {
  if (!detail.value) return
  const reg = detail.value
  if (!reg.registration_number || deleteConfirmText.value.trim() !== reg.registration_number) return
  deleteBusy.value = true
  deleteError.value = ''
  try {
    const res = await fetch('/api/ppdb-registrations/' + reg.id, { method: 'DELETE', headers: auth() })
    if (!res.ok) {
      const j = await res.json().catch(() => ({}))
      deleteError.value = j.errors ? Object.values(j.errors).flat()[0] : (j.message || 'Gagal menghapus pendaftar')
      return
    }
    deleteOpen.value = false
    deleteConfirmText.value = ''
    detail.value = null
    editMode.value = false
    clearPhoto()
    showToast('Pendaftar berhasil dihapus')
    await loadRegs()
  } finally {
    deleteBusy.value = false
  }
}

const EDIT_KEYS = ['registration_number','wave_id','jenjang','name','nik','gender','birth_place','birth_date','nationality','nationality_other','child_order','sibling_count','orphan_status','daily_language','daily_language_other','nisn','phone','email','address','village','district','city','province','postal_code','origin_school_name','origin_school_address','blood_type','father_family_card','father_name','father_nik','father_birth_place','father_birth_date','father_nationality','father_nationality_other','father_education','father_occupation','father_phone','father_address','father_village','father_district','father_city','father_province','father_postal_code','father_is_deceased','father_death_date','father_death_place','father_death_cause','mother_family_card','mother_name','mother_nik','mother_birth_place','mother_birth_date','mother_nationality','mother_nationality_other','mother_education','mother_occupation','mother_phone','mother_address','mother_village','mother_district','mother_city','mother_province','mother_postal_code','mother_is_deceased','mother_death_date','mother_death_place','mother_death_cause','financier_source','financier_name','financier_relation','financier_phone','financier_birth_place','financier_birth_date','financier_nationality','financier_nationality_other','financier_education','financier_occupation','financier_address','financier_village','financier_district','financier_city','financier_province','financier_postal_code','emergency_name','emergency_relation','emergency_phone','emergency_birth_place','emergency_birth_date','emergency_nationality','emergency_nationality_other','emergency_education','emergency_occupation','emergency_address','guardian_not_required','guardian_name','guardian_relation','guardian_phone','guardian_birth_place','guardian_birth_date','guardian_nationality','guardian_nationality_other','guardian_education','guardian_occupation','guardian_address','mahram_name','mahram_relation','mahram_phone','mahram_birth_place','mahram_birth_date','mahram_nationality','mahram_nationality_other','mahram_education','mahram_occupation','mahram_address','medical_history','medical_history_other','medical_history_note','notes','declarant_name','status']
const DATE_KEYS = ['birth_date','father_birth_date','father_death_date','mother_birth_date','mother_death_date','financier_birth_date','emergency_birth_date','guardian_birth_date','mahram_birth_date']
const BOOL_KEYS = ['father_is_deceased','mother_is_deceased','guardian_not_required']

function editablePayload(d) {
  const out = {}
  EDIT_KEYS.forEach(k => {
    let v = d[k]
    if (DATE_KEYS.includes(k)) v = v ? String(v).slice(0, 10) : ''
    else if (k === 'medical_history') v = Array.isArray(v) ? [...v] : []
    else if (BOOL_KEYS.includes(k)) v = !!v
    if (v === null || v === undefined) v = ''
    out[k] = v
  })
  out.wave_id = String(d.wave_id || d.wave?.id || '')
  if (!out.nationality) out.nationality = 'Indonesia'
  return out
}
function startEdit() { formEdit.value = editablePayload(detail.value); editMode.value = true; fieldErrors.value = {}; saveError.value = '' }
function cancelEdit() { editMode.value = false; fieldErrors.value = {}; saveError.value = '' }
function onEditJenjang() { if (formEdit.value.jenjang === 'salafiyah') formEdit.value.gender = 'P' }

async function saveEdit() {
  saving.value = true; fieldErrors.value = {}; saveError.value = ''
  try {
    const payload = { ...formEdit.value }
    DATE_KEYS.forEach(k => { if (payload[k]) payload[k] = String(payload[k]).slice(0, 10) })
    if (payload.registration_number) payload.registration_number = String(payload.registration_number).trim().toUpperCase()
    if (payload.wave_id) payload.wave_id = Number(payload.wave_id)
    ;['child_order', 'sibling_count'].forEach(k => { if (payload[k] !== '' && payload[k] !== null && payload[k] !== undefined) payload[k] = Number(payload[k]) })
    if (!Array.isArray(payload.medical_history)) payload.medical_history = []
    BOOL_KEYS.forEach(k => { payload[k] = !!payload[k] })
    Object.keys(payload).forEach(k => {
      if (payload[k] === '' || payload[k] === null || payload[k] === undefined) {
        delete payload[k]
      }
    })
    BOOL_KEYS.forEach(k => { payload[k] = !!formEdit.value[k] })
    const res = await fetch('/api/ppdb-registrations/' + detail.value.id, { method: 'PATCH', headers: { 'Content-Type': 'application/json', ...auth() }, body: JSON.stringify(payload) })
    const j = await res.json().catch(() => ({}))
    if (!res.ok) {
      if (j.errors) fieldErrors.value = Object.fromEntries(Object.entries(j.errors).map(([k,v]) => [k, Array.isArray(v)?v[0]:v]))
      saveError.value = j.message || 'Gagal menyimpan perubahan.'
      return
    }
    detail.value = j
    editMode.value = false
    showToast('Data berhasil diperbarui')
    await loadRegs()
  } catch (e) { saveError.value = e.message || 'Gagal menyimpan perubahan.' }
  finally { saving.value = false }
}

let timer = null
function onRegSearch() { clearTimeout(timer); timer = setTimeout(loadRegs, 350) }
async function loadSettings() {
  if (!canViewSettings.value) return
  try {
    const r = await fetch('/api/ppdb-settings', { headers: auth() })
    if (!r.ok) return
    const j = await r.json()
    settings.value = j.settings || settings.value
    bankAccounts.value = j.bank_accounts || []
  } catch {}
}
async function saveSettings() {
  savingSettings.value = true
  try {
    const r = await fetch('/api/ppdb-settings', { method: 'PUT', headers: { 'Content-Type': 'application/json', ...auth() }, body: JSON.stringify(settings.value) })
    const j = await r.json().catch(() => ({}))
    if (!r.ok) { showToast(j.message || 'Gagal menyimpan pengaturan', 'error'); return }
    settings.value = j.settings || settings.value
    bankAccounts.value = j.bank_accounts || bankAccounts.value
    showToast('Pengaturan PPDB disimpan')
  } finally { savingSettings.value = false }
}
function resetBankForm() { bankForm.value = { id: null, bank_name: '', account_number: '', account_holder: '', is_active: true, sort_order: 0 } }
function editBank(b) { bankForm.value = { ...b } }
async function saveBank() {
  const payload = { ...bankForm.value }
  const isEdit = !!payload.id
  const url = isEdit ? '/api/ppdb-bank-accounts/' + payload.id : '/api/ppdb-bank-accounts'
  const method = isEdit ? 'PUT' : 'POST'
  delete payload.id
  const r = await fetch(url, { method, headers: { 'Content-Type': 'application/json', ...auth() }, body: JSON.stringify(payload) })
  const j = await r.json().catch(() => ({}))
  if (!r.ok) { showToast(j.message || 'Gagal menyimpan rekening', 'error'); return }
  resetBankForm(); await loadSettings(); showToast(isEdit ? 'Rekening diperbarui' : 'Rekening ditambahkan')
}
async function removeBank(b) {
  if (!confirm('Hapus rekening ' + b.bank_name + '?')) return
  const r = await fetch('/api/ppdb-bank-accounts/' + b.id, { method: 'DELETE', headers: auth() })
  if (!r.ok) { showToast('Gagal menghapus rekening', 'error'); return }
  await loadSettings(); showToast('Rekening dihapus')
}
function openCreate() { form.value = { name: '', slug: '', description: '', start_date: '', end_date: '', schedule_days: '', schedule_hours: '', status: 'buka', is_public: true }; formError.value = ''; showForm.value = true }
function openEdit(w) { form.value = { id: w.id, name: w.name, slug: w.slug, description: w.description || '', start_date: (w.start_date||'').slice(0,10) || '', end_date: (w.end_date||'').slice(0,10) || '', schedule_days: w.schedule_days || '', schedule_hours: w.schedule_hours || '', status: w.status, is_public: !!w.is_public }; formError.value = ''; showForm.value = true }
async function loadWaves() { loading.value = true; try { const r = await fetch('/api/ppdb-waves', { headers: auth() }); if (!r.ok) throw new Error('Gagal memuat daftar gelombang'); const j = await r.json(); waves.value = j.data ?? j; return true } catch (e) { showToast(e.message, 'error'); return false } finally { loading.value = false } }
async function submit() { formError.value = ''; if (!form.value.name) { formError.value = 'Nama wajib'; return } const payload = { ...form.value }; if (!payload.slug) delete payload.slug; if (!payload.start_date) delete payload.start_date; if (!payload.end_date) delete payload.end_date; const isEdit = !!form.value.id; const url = isEdit ? '/api/ppdb-waves/' + form.value.id : '/api/ppdb-waves'; const method = isEdit ? 'PUT' : 'POST'; const r = await fetch(url, { method, headers: { 'Content-Type': 'application/json', ...auth() }, body: JSON.stringify(payload) }); if (!r.ok) { const j = await r.json().catch(()=>({})); formError.value = j.message || Object.values(j.errors || {}).flat().join(', '); return } showForm.value = false; await loadWaves(); showToast(isEdit ? 'Gelombang diperbarui' : 'Gelombang dibuat') }
async function remove(w) { if (!confirm('Hapus gelombang ' + w.name + '?')) return; const r = await fetch('/api/ppdb-waves/' + w.id, { method: 'DELETE', headers: auth() }); if (!r.ok) { const j = await r.json().catch(() => ({})); showToast(j.message || 'Gagal menghapus gelombang', 'error'); return } await loadWaves(); showToast('Gelombang dihapus') }
async function loadRegs() { if (!selectedWave.value) return; try { const q = new URLSearchParams(); q.set('wave_id', String(selectedWave.value)); if (regSearch.value) q.set('search', regSearch.value); if (regStatus.value) q.set('status', regStatus.value); if (regJenjang.value) q.set('jenjang', regJenjang.value); const r = await fetch('/api/ppdb-registrations?' + q, { headers: auth() }); if (!r.ok) { const j = await r.json().catch(()=>({})); throw new Error(j.message || 'Gagal memuat pendaftar') } const j = await r.json(); regs.value = j.data ?? j } catch (e) { showToast(e.message, 'error') } }
async function updateStatus(r, status) { const res = await fetch('/api/ppdb-registrations/' + r.id, { method: 'PUT', headers: { 'Content-Type': 'application/json', ...auth() }, body: JSON.stringify({ status }) }); if (!res.ok) { const j = await res.json().catch(() => ({})); showToast(j.errors ? Object.values(j.errors).flat()[0] : (j.message || 'Gagal update'), 'error'); return } r.status = status; if (detail.value?.id === r.id) detail.value.status = status; showToast('Status diperbarui') }
async function downloadBlob(url, filename) { try { const res = await fetch(url, { headers: auth() }); if (!res.ok) { const j = await res.json().catch(()=>({})); showToast(j.message || j.report || 'Gagal mengunduh PDF', 'error'); return } const href = URL.createObjectURL(await res.blob()); const a = document.createElement('a'); a.href = href; a.download = filename; document.body.appendChild(a); a.click(); a.remove(); setTimeout(() => URL.revokeObjectURL(href), 1500); showToast('PDF berhasil diunduh') } catch (e) { showToast(e.message || 'Gagal mengunduh PDF', 'error') } }
function downloadRegistrationPdf(r) { downloadBlob('/api/ppdb-registrations/' + r.id + '/pdf', 'formulir-ppdb-' + (r.registration_number || r.id) + '.pdf') }
function downloadRecapPdf() { const q = new URLSearchParams(); if (selectedWave.value) q.set('wave_id', String(selectedWave.value)); if (regStatus.value) q.set('status', regStatus.value); if (regJenjang.value) q.set('jenjang', regJenjang.value); if (regSearch.value) q.set('search', regSearch.value); downloadBlob('/api/ppdb-registrations/pdf?' + q, 'rekap-ppdb.pdf') }

function onKey(e) { if (e.key === 'Escape' && deleteOpen.value) { closeDelete(); return } if (e.key === 'Escape' && detail.value) closeDetail() }
onMounted(() => { loadSettings(); loadWaves(); window.addEventListener('keydown', onKey) })
onUnmounted(() => { window.removeEventListener('keydown', onKey); clearPhoto() })

const RField = defineComponent({
  props: { label: String, value: [String, Number], mono: Boolean },
  setup(props, { attrs }) {
    return () => h('div', { class: ['field', attrs.class] }, [
      h('div', { class: 'field-label' }, props.label),
      h('div', { class: ['field-box', props.mono ? 'mono' : '', (!props.value && props.value !== 0) ? 'is-empty' : ''] }, (props.value || props.value === 0) ? String(props.value) : '—')
    ])
  }
})
const EField = defineComponent({
  props: { label: String, modelValue: [String, Number], type: { default: 'text' }, error: String, mono: Boolean, disabled: Boolean },
  emits: ['update:modelValue'],
  setup(props, { emit, attrs }) {
    return () => h('div', { class: ['field', attrs.class] }, [
      h('label', { class: 'field-label' }, props.label),
      h('input', { class: ['field-input', props.mono ? 'mono' : '', props.error ? 'has-error' : ''], type: props.type, value: props.modelValue ?? '', disabled: props.disabled, onInput: e => emit('update:modelValue', e.target.value) }),
      props.error ? h('p', { class: 'field-error' }, props.error) : null
    ])
  }
})
const EArea = defineComponent({
  props: { label: String, modelValue: [String, Number], error: String },
  emits: ['update:modelValue'],
  setup(props, { emit, attrs }) {
    return () => h('div', { class: ['field', attrs.class] }, [
      h('label', { class: 'field-label' }, props.label),
      h('textarea', { class: ['field-input field-textarea', props.error ? 'has-error' : ''], value: props.modelValue ?? '', onInput: e => emit('update:modelValue', e.target.value) }),
      props.error ? h('p', { class: 'field-error' }, props.error) : null
    ])
  }
})
const ESelect = defineComponent({
  props: { label: String, modelValue: [String, Number], options: Array, error: String, disabled: Boolean },
  emits: ['update:modelValue', 'change'],
  setup(props, { emit, attrs }) {
    return () => h('div', { class: ['field', attrs.class] }, [
      h('label', { class: 'field-label' }, props.label),
      h('select', { class: ['field-input', props.error ? 'has-error' : ''], value: props.modelValue ?? '', disabled: props.disabled, onChange: e => { emit('update:modelValue', e.target.value); emit('change', e.target.value) } },
        [h('option', { value: '' }, '— Pilih —'), ...(props.options||[]).map(o => h('option', { value: o.v }, o.t))]
      ),
      props.error ? h('p', { class: 'field-error' }, props.error) : null
    ])
  }
})
</script>

<style scoped>
@import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap');

.ppdb-modal-root { font-family: 'Plus Jakarta Sans', Inter, system-ui, -apple-system, sans-serif; line-height: 1.6; }
.input { width: 100%; padding: 8px 10px; border: 1px solid var(--color-outline-variant); border-radius: 10px; background: var(--color-surface-container-lowest); font-size: 13px; color: var(--color-on-surface); }
.btn { padding: 8px 12px; border: 1px solid var(--color-outline-variant); border-radius: 10px; background: var(--color-surface-container-lowest); font-size: 12px; font-weight: 700; color: var(--color-on-surface); }
.btn--sm { padding: 6px 10px; font-size: 11px; }
.btn--primary { background: var(--color-primary); color: var(--color-on-primary); border-color: var(--color-primary); }
.btn--ghost { background: transparent; }
.btn--destructive { background: var(--color-error-bg); color: var(--color-error); border-color: var(--color-error); }

.header-kicker { font-size: 12px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.08em; color: var(--color-on-surface-variant); }
.header-reg { font-size: 14px; font-weight: 600; color: var(--color-on-surface); margin-top: 2px; }
.icon-close { width: 40px; height: 40px; border-radius: 999px; border: 1px solid var(--color-outline-variant); display: inline-flex; align-items: center; justify-content: center; color: var(--color-on-surface-variant); background: transparent; cursor: pointer; }
.icon-close:hover { background: var(--color-surface-container-high); color: var(--color-on-surface); }

.profile-name { font-size: 24px; font-weight: 700; line-height: 1.3; margin: 0; color: var(--color-on-surface); }
.profile-reg { font-size: 13px; color: var(--color-on-surface-variant); margin-top: 4px; font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", monospace; }
.badge { display: inline-flex; align-items: center; padding: 4px 10px; border-radius: 999px; border: 1px solid; font-size: 12px; font-weight: 600; }

.form-section { background: var(--color-surface-container-low, rgba(255,255,255,0.03)); border: 1px solid var(--color-outline-variant); border-radius: 16px; padding: 24px 28px; }
.section-title { display: flex; align-items: center; gap: 10px; font-size: 16px; font-weight: 600; color: var(--color-on-surface); margin: 0 0 16px; padding-bottom: 12px; border-bottom: 1px solid var(--color-outline-variant); }
.section-title .material-symbols-outlined { font-size: 20px; color: var(--color-primary); }
.section-grid { display: grid; grid-template-columns: 1fr; gap: 20px 24px; }
@media (min-width: 768px) { .section-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }

.field { min-width: 0; }
.field-label { font-size: 12px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.04em; color: var(--color-on-surface-variant); margin-bottom: 6px; display: block; }
.field-box { min-height: 46px; padding: 12px 16px; border-radius: 8px; border: 1px solid var(--color-outline-variant); background: color-mix(in srgb, var(--color-surface-container-lowest) 70%, black 6%); font-size: 15px; font-weight: 500; color: var(--color-on-surface); display: flex; align-items: center; word-break: break-word; }
.field-box.is-empty { color: var(--color-on-surface-variant); opacity: 0.7; font-weight: 400; }
.field-input { width: 100%; min-height: 46px; padding: 12px 16px; border-radius: 8px; border: 1px solid var(--color-outline-variant); background: color-mix(in srgb, var(--color-surface-container-lowest) 70%, black 6%); font-size: 15px; font-weight: 500; color: var(--color-on-surface); font-family: inherit; outline: none; transition: border-color .15s, box-shadow .15s; }
.field-input:focus { border-color: var(--color-primary); box-shadow: 0 0 0 3px color-mix(in srgb, var(--color-primary) 20%, transparent); }
.field-input.has-error { border-color: var(--color-error); }
.field-input:disabled { opacity: 0.7; cursor: not-allowed; }
.field-textarea { min-height: 96px; resize: vertical; }
.mono { font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", monospace; font-variant-numeric: tabular-nums; letter-spacing: 0.02em; }
.field-error { font-size: 12px; color: var(--color-error); margin-top: 6px; }

.fbtn { height: 42px; padding: 0 18px; border-radius: 8px; font-size: 14px; font-weight: 600; display: inline-flex; align-items: center; justify-content: center; gap: 8px; border: 1px solid transparent; cursor: pointer; transition: all .15s ease; }
.fbtn-primary { background: var(--color-primary); color: var(--color-on-primary); border-color: var(--color-primary); }
.fbtn-primary:hover { filter: brightness(1.05); }
.fbtn-outline { background: transparent; color: var(--color-primary); border-color: var(--color-primary); }
.fbtn-outline:hover { background: color-mix(in srgb, var(--color-primary) 10%, transparent); }
.fbtn-ghost { background: transparent; color: var(--color-on-surface-variant); border-color: var(--color-outline-variant); }
.fbtn-ghost:hover { background: var(--color-surface-container-high); color: var(--color-on-surface); }
.fbtn-danger { background: var(--color-error); color: var(--color-on-error); border-color: var(--color-error); }
.fbtn-danger:hover { filter: brightness(1.05); }
.fbtn:disabled { opacity: 0.6; cursor: not-allowed; }

.ppdb-break { overflow-wrap: anywhere; word-break: break-word; }
.ppdb-reg-num { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 100%; display: inline-block; vertical-align: bottom; }
.ppdb-action-btn { min-height: 36px; padding: 0 10px; border: 1px solid var(--color-outline-variant); border-radius: 8px; font-size: 12px; font-weight: 700; background: var(--color-surface-container-lowest); color: var(--color-on-surface); white-space: nowrap; }
.ppdb-status-select { min-height: 36px; padding: 0 10px; border: 1px solid var(--color-outline-variant); border-radius: 8px; font-size: 12px; font-weight: 700; background: var(--color-surface-container-lowest); color: var(--color-on-surface); flex: 1 1 120px; min-width: 120px; max-width: 100%; }
@media (max-width: 680px) {
  .form-section { padding: 16px; }
  .modal-header, .modal-footer { padding: 16px !important; }
  .modal-body { padding: 16px !important; }
  .ppdb-status-select { flex-basis: 140px; }
}

@media (max-width: 640px) { .fbtn { width: 100%; } .profile-card { flex-direction: column; } }

.modal-fade-enter-active,.modal-fade-leave-active{ transition: opacity .2s ease; }
.modal-fade-enter-from,.modal-fade-leave-to{ opacity: 0; }
.fade-enter-active,.fade-leave-active{ transition: opacity .2s ease; }
.fade-enter-from,.fade-leave-to{ opacity: 0; }
</style>
