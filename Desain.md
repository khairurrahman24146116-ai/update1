# design.md — LPI Dayah Madani Al-Aziziyah (madaniv2)

Panduan desain website. Palet mengikuti poster **Penerimaan Santri Baru 2027-2028**: hijau sebagai warna utama, kuning emas sebagai aksen, putih bersih sebagai latar.
Dokumen ini menggantikan design.md sebelumnya (palet hijau sage + emas lama).

## 1. Prinsip

- **Cerah, lembut, bersih.** Suasana sekolah dan ponpes, bukan galeri seni.
- **Tidak pekat.** Hindari blok hijau tua yang luas. Hijau utama dipakai untuk header, tombol, dan aksen.
- **Tanpa shadow berat.** Tidak ada shadow blur besar atau tampilan "lukisan". Pemisah antar elemen memakai border tipis dan warna latar.
- **Mobile-first.** Banyak pengunjung masuk dari scan QR poster lewat HP. Rancang untuk 360px dulu.
- **Konsisten dengan poster.** Judul seksi berupa label blok kuning emas, dekorasi berupa lingkaran hijau muda.
- Cursor glow dan animasi halus gaya Apple tetap dipertahankan (lihat bagian Motion).

## 2. Warna

### Token mode terang (default)

```css
:root {
  --hijau-utama: #0E9A47;  /* header, tombol, aksen utama */
  --hijau-tua:   #0A7A37;  /* hover, teks judul, teks hijau di latar terang */
  --hijau-muda:  #8FD98B;  /* lingkaran dekoratif, badge lembut */
  --hijau-latar: #F1FAF3;  /* latar halaman/seksi sangat terang */
  --emas:        #FDB62B;  /* label seksi, tombol CTA utama */
  --putih:       #FFFFFF;
  --teks:        #1F2A24;  /* teks utama */

  /* turunan */
  --teks-sekunder: #4A5A51;
  --garis:         #D5E8DA;  /* border, pemisah */
  --latar:         var(--putih);
  --kartu:         var(--putih);
  --input:         var(--putih);
  --error:         #D64545;
  --error-latar:   #FDECEC;
  --sukses:        var(--hijau-utama);
}
```

### Token mode gelap

Gelap kehijauan lembut, bukan hitam pekat.

```css
:root.dark, :root[data-theme="dark"] {
  --hijau-utama: #3ED98A;  /* sedikit lebih cerah agar terbaca di latar gelap */
  --hijau-tua:   #2FB872;
  --hijau-muda:  #1F4A33;  /* lingkaran dekoratif versi gelap */
  --hijau-latar: #12201A;
  --emas:        #FDB62B;  /* tetap emas */
  --putih:       #FFFFFF;
  --teks:        #E8F3EC;

  --teks-sekunder: #A9BDB0;
  --garis:         #2A3D31;
  --latar:         #0F1A14;
  --kartu:         #16241C;
  --input:         #1B2B22;
  --error:         #FF8A8A;
  --error-latar:   #3A1E1E;
  --sukses:        var(--hijau-utama);
}
```

> Sesuaikan selector mode gelap dengan mekanisme tema yang sudah dipakai navbar (class `dark` atau atribut `data-theme`).

### Aturan pemakaian

| Elemen | Terang | Gelap |
|---|---|---|
| Latar halaman | `--latar` atau `--hijau-latar` | `--latar` |
| Kartu | `--kartu` + border `--garis` | `--kartu` + border `--garis` |
| Navbar | `--latar` / putih, teks `--teks` | `--latar`, teks `--teks` |
| Hero | `--hijau-utama`, teks putih | `--hijau-latar` dengan aksen `--hijau-utama` |
| Tombol utama (CTA) | latar `--emas`, teks `--teks` | latar `--emas`, teks `#1F2A24` |
| Tombol sekunder | latar `--hijau-utama`, teks putih | latar `--hijau-utama`, teks `#0F1A14` |
| Label seksi | latar `--emas`, teks `--hijau-tua` atau `--teks` | latar `--emas`, teks `#1F2A24` |
| Link / teks hijau | `--hijau-tua` | `--hijau-utama` |

**Kontras:** teks putih di atas `--hijau-utama` (#0E9A47) cukup untuk teks tebal atau besar (18px+ / 14px bold). Untuk teks kecil di latar putih, pakai `--hijau-tua` (#0A7A37) sebagai warna teks, bukan `--hijau-utama`.

## 3. Tipografi

- **Font:** Plus Jakarta Sans (400, 500, 600, 700, 800). Fallback: `system-ui, sans-serif`.
- Judul besar (hero): 700-800, huruf besar-kecil biasa, tanpa all-caps panjang.
- Label seksi dan badge: 700, boleh huruf kapital pendek.
- Teks isi: 16px, tinggi baris 1.6. **Input form minimal 16px** agar iOS tidak auto-zoom.
- Skala: 14 / 16 / 18 / 22 / 28 / 36 / 48.

## 4. Bentuk dan jarak

- Radius: kartu 16px, input 12px, tombol 999px (pil) atau 12px (pilih satu dan konsisten), badge 999px.
- Border: 1.5px `--garis`. Border tegas tipis boleh dipakai untuk kesan neobrutalism ringan.
- **Shadow:** tidak ada blur besar. Maksimal shadow sangat tipis (`0 1px 2px rgba(0,0,0,.06)`) atau tanpa shadow.
- Jarak: skala 4 / 8 / 12 / 16 / 24 / 32 / 48 / 64. Gutter samping di HP minimal 16px.
- Gambar dan logo selalu berada di dalam wadah kotak (tidak keluar dari kotak), `object-fit: cover` atau `contain`.

## 5. Dekorasi (gaya poster)

- Lingkaran hijau muda (`--hijau-muda`) berukuran sedang/kecil di pojok hero dan kartu, sebagai aksen. Boleh ada gradasi hijau lembut pada satu-dua lingkaran.
- Label seksi: blok kuning emas dengan sudut sedikit membulat, teks tebal, mirip label "Tahun Ajaran" dan "Tanggal Pendaftaran" di poster.
- Jangan menumpuk dekorasi. Maksimal 2-3 lingkaran per layar.

## 6. Komponen

### Navbar
- Latar `--latar`, tinggi nyaman, logo LPI di kiri, menu: Beranda, Profil, Program, Akademik, Layanan, PPDB.
- Submenu: teks saja (tanpa ikon), daftar rapi.
- Tombol tema terang/gelap di kanan, lalu tombol **Pendaftaran PPDB** (emas atau hijau utama).
- Tampilan HP: menu lipat, tidak boleh terpotong.
- Website publik tidak punya tombol login.

### Tombol
- **CTA utama** (Daftar Sekarang): emas, teks tebal, tinggi minimal 48px, lebar penuh di HP.
- **Sekunder:** hijau utama, teks putih.
- **Outline:** border `--hijau-utama`, teks `--hijau-tua`.
- Hover: warna sedikit lebih tua (emas `#EBA415`, hijau `--hijau-tua`). Fokus: ring 2px `--hijau-utama`.
- Disabled: opasitas 50%, kursor tidak aktif.

### Kartu
- Latar `--kartu`, border 1.5px `--garis`, radius 16px, padding 16-24px.
- Judul kartu boleh berupa label emas.

### Form
- Label di atas kolom, tebal 600.
- Input tinggi minimal 48px, border `--garis`, fokus border dan ring `--hijau-utama`.
- Pesan error di bawah kolom: warna `--error`, latar `--error-latar`, teks jelas.
- Kelompokkan per bagian (Data Santri, Data Orang Tua, Dokumen) dengan judul seksi.
- Tombol kirim lebar penuh di HP.

### Badge dan status
- Badge lembut: latar `--hijau-muda` (terang) dengan teks `--hijau-tua`.
- Status: sukses hijau, peringatan emas, error merah lembut.

## 7. Halaman PPDB (prioritas)

Dibuka dari QR poster, jadi mayoritas dari HP.

1. **Hero:** logo LPI, judul "Penerimaan Santri Baru", subjudul tahun ajaran 2027-2028 M / 1448-1449 H, tombol CTA emas "Daftar Sekarang" (terlihat tanpa scroll).
2. **Info pendaftaran:** kartu terang dengan label emas.
   - Gelombang 1: 1 Desember 2026 s/d 31 Januari 2027.
   - Gelombang 2: 25 Maret 2027 s/d 25 Mei 2027 (via online selama Bulan Ramadhan).
   - Jadwal: Sabtu s/d Kamis, 09.00-12.00 dan 14.00-17.00 WIB.
3. **Pilihan jenjang:** SMP, SMA, Salafiyah Putri.
4. **Form pendaftaran:** sesuai bagian Form di atas.
5. **Bukti pembayaran:** area tampil setelah file diupload, berisi ringkasan file dan nama; nomor rekening dan keterangan ditampilkan jelas.
6. **Mode terang/gelap:** seluruh halaman, bukan hanya navbar, mengikuti tema.

## 8. Motion

- Cursor glow lembut dan animasi gaya Apple tetap dipakai: transisi 200-300ms, easing `cubic-bezier(.2,.8,.2,1)`, fade dan slide pendek.
- Hormati `prefers-reduced-motion`: matikan animasi besar dan parallax bila aktif.
- Mode terang/gelap berpindah dengan transisi warna singkat (maks 200ms).

## 9. Aksesibilitas dan responsif

- Cek tampilan 360px, 768px, dan desktop. Tidak boleh ada scroll horizontal atau elemen terpotong.
- Area sentuh minimal 44x44px.
- Kontras teks terbaca di kedua mode (lihat catatan kontras).
- Gambar punya `alt`, form punya label terhubung ke input.

## 10. Yang dihindari

- Shadow blur besar, efek "lukisan", gradasi berlebihan.
- Warna gelap pekat sebagai latar utama di mode terang.
- Warna yang ditulis langsung (hex atau `bg-white`) di komponen; selalu pakai variabel di atas.
- Menambah font atau library baru tanpa kebutuhan jelas.
- Tombol login di halaman publik.