# Prompt Dashboard Per Akun, Gaya Glass Mint (madaniv2)

Dipakai bersama `redesign-frontend-madaniv2.md` dan `design.md`. Berkas ini hanya menambah lapisan gaya khusus **dashboard tiap akun** (admin utama, operator, kepala sekolah bila ada, guru, bendahara per unit, wali murid). Yang ditiru dari gambar referensi adalah **gayanya saja**: kaca buram (glass) berwarna mint, kartu bulat lembut, sidebar melayang, grafik halus. Isi, data, angka, nama, dan fitur tidak ditiru.

Cara pakai: kirim satu prompt per giliran, urut dari Prompt 1. Setelah tiap prompt agent berhenti dan melapor. Tempel **Aturan Tetap** di awal setiap prompt.

---

## Aturan Tetap (tempel di awal setiap prompt)

````text
ATURAN TETAP
- Gaya ini berlaku untuk dashboard SEMUA akun (admin utama, operator, guru, bendahara per unit, wali murid, dan role lain yang ada), bukan hanya admin. Ikuti sistem yang sudah ada: struktur halaman, widget, menu, isi, dan hak akses tiap role tetap seperti sekarang. Yang berubah hanya desainnya, dan desain itu sama untuk semua role.
- Hanya ubah tampilan dashboard portal. Jangan ubah logika, route, controller, query, data, nama menu, teks isi, hak akses per role, dan template PDF atau cetak.
- Jangan membuat fitur baru. Kalau gambar referensi punya elemen yang fiturnya belum ada di sistem (misalnya notifikasi, pintasan pencarian, produk terlaris), jangan ditambahkan. Pakai gayanya hanya pada elemen yang sudah ada.
- Warna tetap mengikuti design.md (hijau #0E9A47, hijau tua #0A7A37, hijau muda #8FD98B, emas #FDB62B, latar #F1FAF3, teks #1F2A24) dan token di redesign-frontend-madaniv2.md. Jangan hex atau kelas warna literal di komponen, semua lewat token.
- Lanjutkan repo yang ada. Jangan install dependency baru (Composer atau npm) tanpa konfirmasi saya. Frontend memakai Vue: ubah komponen yang ada, jangan buat duplikat.
- Mode terang dan gelap harus sama baiknya. Tidak boleh ada teks yang sulit dibaca di salah satu mode.
- Setelah selesai, berhenti. Laporkan file yang diubah, apa yang berubah, dan hal yang butuh keputusan saya.
````

---

## Prompt 1: Audit dashboard

````text
[tempel ATURAN TETAP]

Tugas: audit saja, belum ada perubahan kode.

1. Temukan semua halaman dashboard per akun dan komponen yang dipakainya (admin utama, operator, kepala sekolah bila ada, guru, bendahara LPI, SMA, SMP, wali murid, dan role lain yang ada).
2. Untuk tiap dashboard, tulis daftar widget yang sudah ada (kartu statistik, grafik, daftar aktivitas, tabel ringkas, tombol aksi) beserta file komponennya.
3. Petakan widget yang bentuknya sama antar role supaya bisa dijadikan satu komponen bersama: sapaan di atas, kartu statistik, kartu grafik, kartu daftar aktivitas, kartu daftar teratas, kartu ringkasan hari ini.
4. Catat layout shell yang dipakai (sidebar, topbar, wadah halaman), library grafik yang sudah terpasang, dan cara tema terang atau gelap bekerja sekarang.
5. Catat warna literal dan bayangan keras di area dashboard.

Hasilkan tabel: role, widget yang ada, komponen sumber, bisa dipakai ulang atau tidak. Jangan ubah file apa pun.
````

---

## Prompt 2: Fondasi glass dan latar

````text
[tempel ATURAN TETAP]

Tugas: buat fondasi gaya glass untuk area portal. Belum menyentuh isi dashboard.

Gaya yang dituju: latar mint lembut dengan gelombang gradasi hijau yang tidak tajam, kartu transparan buram (frosted glass) berpinggir tipis putih, gelembung kaca dekoratif samar, sudut sangat bulat.

Tambahkan token di bawah ke CSS global portal (di samping token lama, jangan menghapusnya):

```css
:root{
  --glass:rgba(255,255,255,.62);
  --glass-strong:rgba(255,255,255,.80);
  --glass-edge:rgba(255,255,255,.85);       /* pinggir atas, kesan kilap */
  --glass-line:rgba(14,154,71,.12);         /* garis luar tipis */
  --glass-blur:18px;
  --glass-shadow:0 10px 30px rgba(14,154,71,.08);  /* sangat tipis dan menyebar */
  --page-wash:
    radial-gradient(60% 50% at 88% 8%, rgba(143,217,139,.55), transparent 62%),
    radial-gradient(45% 40% at 0% 62%, rgba(14,154,71,.16), transparent 62%),
    linear-gradient(160deg,#F1FAF3 0%,#E3F6E8 100%);
  --r-card:26px; --r-pill:999px; --r-tile:16px;
}
@media (prefers-color-scheme: dark){
  :root:not([data-theme="light"]){
    --glass:rgba(21,36,27,.62); --glass-strong:rgba(27,46,35,.82);
    --glass-edge:rgba(143,217,139,.16); --glass-line:rgba(143,217,139,.12);
    --glass-shadow:0 10px 30px rgba(0,0,0,.35);
    --page-wash:
      radial-gradient(60% 50% at 88% 8%, rgba(14,154,71,.30), transparent 62%),
      radial-gradient(45% 40% at 0% 62%, rgba(143,217,139,.10), transparent 62%),
      linear-gradient(160deg,#0E1A13 0%,#0B1510 100%);
  }
}
:root[data-theme="dark"]{ /* nilai sama persis dengan blok gelap di atas */ }

.portal-bg{background:var(--page-wash);min-height:100vh}
.glass{
  background:var(--glass);
  -webkit-backdrop-filter:blur(var(--glass-blur)) saturate(1.2);
  backdrop-filter:blur(var(--glass-blur)) saturate(1.2);
  border:1px solid var(--glass-line);
  box-shadow:inset 0 1px 0 var(--glass-edge), var(--glass-shadow);
  border-radius:var(--r-card);
}
.glass--strong{background:var(--glass-strong)}
@supports not ((backdrop-filter:blur(1px)) or (-webkit-backdrop-filter:blur(1px))){
  .glass{background:var(--surface)}
}
@media (prefers-reduced-transparency:reduce){
  .glass{background:var(--surface);backdrop-filter:none;-webkit-backdrop-filter:none}
}
@media (max-width:680px){ :root{--glass-blur:10px} }

/* gelembung dekoratif: maksimal 4 per halaman, tidak menangkap klik */
.bubble{position:absolute;border-radius:50%;pointer-events:none;
  background:radial-gradient(circle at 30% 30%,rgba(255,255,255,.9),rgba(143,217,139,.25) 60%,transparent 72%);
  border:1px solid rgba(255,255,255,.6)}
@media (max-width:680px){ .bubble{display:none} }
```

Syarat:
- Bungkus layout portal dengan `.portal-bg`. Letakkan gelembung di lapisan latar (posisi absolut, `aria-hidden="true"`), bukan di dalam kartu.
- Kartu dashboard memakai `.glass`. Hanya hero dan modal yang boleh memakai `.glass--strong`.
- Bayangan harus tipis seperti di token. Dilarang bayangan keras atau bergeser.
- Teks di atas kaca harus tetap lolos kontras 4,5 pada titik latar paling gelap di belakang kartu. Cek di mode terang dan gelap, perbaiki alpha kalau gagal.
- Untuk dashboard, font judul memakai sans tebal (Plus Jakarta Sans bila sudah dimuat, kalau tidak DM Sans) bobot 700 sampai 800. Jangan pakai serif Fraunces di area portal.

Keluaran: token, kelas `.glass`, `.portal-bg`, `.bubble`, dan satu halaman contoh yang membuktikan semuanya tampil benar di terang dan gelap.
````

---

## Prompt 3: Sidebar melayang dan topbar

````text
[tempel ATURAN TETAP]

Tugas: ubah shell portal (sidebar dan topbar) mengikuti gaya referensi. Menu, urutan, dan tujuan tautan tidak berubah.

Sidebar:
- Melayang: jarak 16px dari tepi layar, tinggi penuh dikurangi jarak itu, lebar sekitar 84px, memakai `.glass`, sudut 28px, ikon saja.
- Atas: logo kotak 52px, sudut 16px, gradasi hijau, huruf atau lambang putih.
- Item menu: tombol 52px, sudut 16px, ikon garis Lucide 22px, warna `--muted`. Hover: latar `--pale`.
- Item aktif: kotak hijau penuh (gradasi `--brand-dark` ke `--brand`), ikon putih, dan batang hijau vertikal 4px di tepi kiri sidebar sebagai penanda.
- Tooltip gelap kecil di sebelah kanan saat hover atau fokus keyboard (latar `--ink`, teks `--bg`), berisi nama menu. Nama menu juga ada sebagai `aria-label`.
- Bawah: tombol toggle terang atau gelap berbentuk bulat kaca.
- HP: sidebar menjadi drawer yang bergeser masuk dengan lapisan `--overlay`, bisa ditutup dengan tap di luar dan tombol Esc.
- Bila satu role punya banyak menu sehingga tidak muat ikon saja, boleh melebar dengan label di samping, tetapi bentuk, warna, dan penanda aktifnya sama.

Topbar:
- Kolom pencarian berbentuk pil kaca (ikon kaca pembesar di kiri). Hanya tampilkan badge pintasan di kanannya kalau pintasan itu memang sudah ada.
- Lonceng bulat kaca dengan lencana merah angka hanya kalau fitur notifikasi sudah ada.
- Pil profil kaca: foto bulat (atau inisial bila tidak ada foto), nama, chevron, titik hijau kecil di pojok foto. Isinya data akun yang sudah ada.
- Judul halaman dan eyebrow kecil di kiri bila sebelumnya sudah ada.

Pastikan semua elemen dapat difokus keyboard dengan ring `--focus`, area sentuh minimal 44px.
````

---

## Prompt 4: Komponen dashboard bersama

````text
[tempel ATURAN TETAP]

Tugas: bangun komponen Vue bersama dari hasil audit, lalu pasang di satu role dulu (admin utama) hanya sebagai percobaan agar saya bisa menilai gayanya. Ini bukan batas pekerjaan: Prompt 5 memasang komponen yang sama ke semua role lain, dan semuanya harus tampil seragam.

Komponen dan gayanya:

1. HeroGreeting (kartu `.glass--strong`, sudut 28px):
   - Sapaan "Halo, {nama}!" besar (clamp 30 sampai 44px, tebal 800), satu emoji 👋 hanya di sini, kalimat sambutan di bawahnya dengan warna `--muted`.
   - Satu tombol pil hijau tua (gradasi `--brand-dark` ke `--brand`, teks putih, ikon panah di kanan, glow hijau lembut). Teks dan tujuan tombol memakai yang sudah ada di dashboard itu.
   - Sisi kanan: ilustrasi dekoratif dari bentuk gelombang hijau kaca dan gelembung memakai SVG inline atau aset yang sudah ada. Jangan meniru ilustrasi mesin kasir dari referensi.
   - HP: satu kolom, ilustrasi diperkecil atau disembunyikan.

2. StatCard (kartu `.glass`, sudut 24px):
   - Kiri: ikon tile 56px, sudut 16px, gradasi hijau muda lembut, ikon Lucide hijau. Untuk angka uang (SPP, pemasukan, pengeluaran) tile berwarna emas lembut dengan ikon `--accent-ink`.
   - Tengah: angka besar 28px tebal dengan `tabular-nums`, label di bawahnya `--muted`.
   - Kanan bawah: pil perubahan kecil (`↑ 12%`) memakai `--ok-bg` dan `--ok-ink`, atau `--danger-bg` untuk turun. Tampilkan hanya jika datanya memang ada.
   - Grid 4 kolom di desktop, 2 di tablet, 1 di HP.

3. ChartCard:
   - Judul dengan ikon kecil hijau di kiri, dropdown pil kaca di kanan (misalnya "7 Hari Terakhir") hanya kalau filter periode sudah ada.
   - Garis halus (tension sekitar 0.4), tebal 3px, warna `--link`, titik penuh hijau, area di bawah garis berisi gradasi dari hijau 25% ke transparan.
   - Garis grid sangat samar, label sumbu `--muted`, garis tegak putus-putus di titik yang disorot, tooltip pil putih dengan titik hijau dan nilai.
   - Pakai library grafik yang sudah terpasang. Kalau belum ada, gambar dengan SVG biasa. Warna dibaca dari token dan grafik digambar ulang saat tema berganti.

4. ActivityCard:
   - Judul dengan ikon lonceng kecil, tautan "Lihat Semua" dengan panah di kanan (warna `--link`).
   - Baris: lingkaran ikon 44px berlatar `--pale`, judul tebal, keterangan `--muted` kecil, titik hijau kecil di ujung kanan.

5. TopListCard (untuk "daftar teratas" bila role punya data setara):
   - Baris kapsul kaca kecil berisi thumbnail 48px sudut 14px di dalam `.image-box`, nama, dan keterangan. Jangan membuat data baru. Bila tidak ada data setara di role itu, komponen ini tidak dipakai.

6. SummaryCard ("Ringkasan Hari Ini" atau setara):
   - Ikon kalender kecil, judul, angka besar, pil perubahan, dan mini bar vertikal naik di kanan (batang bulat hijau, yang terakhir paling tebal). Hanya bila data ringkasan harian sudah ada.

Layout halaman, mengikuti referensi dan menyesuaikan widget yang ada:
- Baris 1: HeroGreeting penuh lebar.
- Baris 2: StatCard satu baris.
- Baris 3: ChartCard (sekitar 1.65 bagian) dan ActivityCard (1 bagian).
- Baris 4: TopListCard dan SummaryCard.
- Widget yang tidak ada datanya dilewati, baris lain mengisi ruangnya. Jangan membiarkan kartu kosong.

Tiap kartu berjarak 16 sampai 20px (pakai `gap`), isi kartu padding 20 sampai 24px. Semua teks panjang harus membungkus, tidak terpotong.
````

---

## Prompt 5: Terapkan ke semua dashboard per akun

````text
[tempel ATURAN TETAP]

Tugas: pasang komponen dari Prompt 4 ke dashboard semua role. Data dan isi tiap role tetap yang sudah ada, hanya bungkusnya yang berganti.

Panduan isi (jangan menambah selain yang sudah ada di dashboard tiap role):
- Admin utama dan operator: statistik total guru, siswa, kelas, aktivitas hari ini. Operator tidak melihat data keuangan.
- Kepala sekolah (bila role-nya ada): kehadiran guru, guru aktif, log aktivitas.
- Guru: kelas hari ini, siswa diampu, absensi yang belum diisi.
- Bendahara (LPI, SMA, SMP, data terpisah per unit): SPP terbayar, tunggakan, pengeluaran. Kartu uang memakai tile emas.
- Wali murid: kehadiran anak, nilai rata-rata, status tagihan SPP. Tampilan paling ramah HP, karena dibuka dari ponsel.

Aturan:
- Tiap role memakai komponen yang sama, hanya isinya berbeda. Tidak boleh ada dashboard yang masih bergaya lama.
- Nama unit (LPI, SMA, SMP) tampil sebagai pil kecil di topbar atau hero bila sebelumnya sudah tampil.
- Daftar role yang saya sebut hanya contoh. Pakai hasil audit Prompt 1 sebagai daftar lengkap.
- Halaman portal lain (tabel data, form, detail) tidak diubah di tahap ini, kecuali wadah dan latarnya sudah mengikuti `.portal-bg` agar tidak terlihat terputus.
````

---

## Prompt 6: Mode gelap, responsif, dan QA

````text
[tempel ATURAN TETAP]

Tugas: rapikan dan uji, jangan menambah fitur.

1. Mode terang dan gelap: buka dashboard tiap role di kedua mode. Perbaiki teks yang kurang kontras (teks biasa minimal 4,5, teks besar minimal 3, hitung rasionya, jangan menebak). Pastikan kaca di mode gelap tetap terbaca dan gelembung tidak menimbulkan bercak terang yang mengganggu.
2. Ganti tema harus mengubah seluruh halaman termasuk grafik, tooltip, badge, dan sidebar.
3. Responsif: uji di 360, 768, dan 1280px. Tidak ada scroll ke samping, tidak ada teks terpotong. Sidebar jadi drawer di HP. Kartu statistik turun ke 2 lalu 1 kolom. Blur dikurangi di HP.
4. Kinerja: hitung jumlah elemen berbahan `backdrop-filter` per halaman. Kalau lebih dari sekitar 12, kurangi (misalnya kartu kecil memakai `--surface` biasa). Perangkat sekolah dan HP wali murid bisa lemah.
5. Aksesibilitas: fokus keyboard terlihat, `prefers-reduced-motion` dan `prefers-reduced-transparency` dihormati, ilustrasi dekoratif bertanda `aria-hidden`.
6. Cari sisa hex, `rgb()`, dan kelas warna literal di area dashboard. Satu-satunya tempat hex adalah berkas token.
7. Pastikan tidak ada perubahan pada route, logika, data, hak akses, dan template PDF atau cetak.

Laporkan temuan per role dalam tabel: role, mode terang lolos atau tidak, mode gelap lolos atau tidak, HP lolos atau tidak, catatan.
````