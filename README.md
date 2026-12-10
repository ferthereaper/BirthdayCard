# Birthday Card (PHP + Supabase + Vercel)

Alur:

```
kartu → riddle 1 (Hu Tao) → riddle 2 (Wriothesley) → riddle 3 (huruf depan, SATU kali tebak)
                                                        ├─ benar → reveal + stiker ─┐
                                                        └─ salah → "Still a mystery" ┤
                                                                                     ▼
                                       ucapan → catatan untuk pengirim → foto berbingkai → terima kasih
```

## Struktur

```
birthday-card/
├── vercel.json          # runtime PHP untuk Vercel + header privasi
├── schema.sql           # jalankan sekali di Supabase
├── public/
│   ├── index.html       # seluruh tampilan (HTML/CSS/JS)
│   └── img/
│       ├── frames/      # BINGKAI PNG (ganti dengan buatanmu)
│       └── sticker-*.png
├── api/
│   ├── check.php        # cek jawaban teka-teki + simpan ke database
│   ├── note.php         # simpan catatan kecil dari penerima (hanya saat tombol Send ditekan)
│   ├── photo.php        # simpan foto berframe (hanya saat tombol Share ditekan)
│   └── admin.php        # halaman rahasia untuk melihat jawaban & foto
└── lib/
    ├── db.php           # koneksi ke Supabase
    └── config.php       # kunci jawaban teka-teki
```

## Langkah deploy

### 1. Siapkan database
Buka **Supabase → SQL Editor**, tempel isi `schema.sql`, lalu **Run**.
Ini menambah kolom `id`, `created_at`, `updated_at`, `foto_dikirim`, `catatan`, dan mengaktifkan
Row Level Security supaya data tidak bisa dibaca lewat API publik Supabase.
(Backend PHP tetap bisa mengakses karena terhubung langsung sebagai user `postgres`.)

> Kalau sebelumnya sudah menjalankan `schema.sql`, cukup jalankan satu baris baru ini:
> `alter table input_ultah add column if not exists catatan text;`

### 2. Upload ke GitHub
Taruh seluruh isi folder ini di satu repository (private lebih baik).
**Jangan pernah menulis password database di dalam kode.**

### 3. Import ke Vercel
**Vercel → Add New → Project →** pilih repository-nya.
- Framework Preset: **Other**
- Build Command: kosongkan
- Output Directory: `public`

### 4. Isi Environment Variables (Project Settings → Environment Variables)

| Nama | Isi |
|---|---|
| `DB_PASSWORD` | password database Supabase (Supabase → Project Settings → Database → *Reset database password* jika lupa) |
| `ADMIN_KEY` | kata sandi panjang buatanmu sendiri untuk membuka halaman admin |
| `DB_HOST` | *(opsional)* `aws-0-ap-south-1.pooler.supabase.com` |
| `DB_PORT` | *(opsional)* `5432` |
| `DB_NAME` | *(opsional)* `postgres` |
| `DB_USER` | *(opsional)* `postgres.tgvrtslypkscehvkacwp` |

Nilai opsional sudah menjadi default di `lib/db.php`. Setelah mengisi variabel, lakukan **Redeploy**.

### 5. Tes
- Buka alamat Vercel-nya di HP, jalankan seluruh alur sampai selesai.
- Lihat hasilnya di: `https://ALAMAT-KAMU.vercel.app/api/admin.php?key=ADMIN_KEY_KAMU`
- Setelah tes, hapus baris tes di tabel `input_ultah` lewat Supabase supaya data awalnya bersih.

### 6. Buat QR
Buat QR dari alamat final (lebih baik memakai domain/alamat Vercel yang pendek), cetak di kartu kecil,
dan **scan dulu dengan 2 HP berbeda** sebelum kue dikirim.

## Membuat bingkai foto sendiri (PNG)

Bingkai adalah file PNG **dengan bagian tengah transparan**. Foto penerima otomatis ditaruh di tengah,
di belakang bingkaimu, lalu hasilnya bisa diunduh lengkap dengan bingkai.

**Cara membuatnya (Figma / Canva / Photoshop):**
1. Buat kanvas **1080 × 1350 px** (rasio 4:5). Ukuran lain boleh, tetapi tetap pakai satu ukuran untuk semua bingkai.
2. Gambar bingkainya. Bagian tempat foto harus **benar-benar transparan** (bukan putih, bukan abu-abu).
   Bentuk jendelanya bebas: kotak, lengkung, bulat, hati, dan sebagainya.
3. Ekspor sebagai **PNG** dengan latar transparan. Di Figma: pilih frame → Export → PNG (jangan beri latar).
4. Taruh file di `public/img/frames/`, mis. `frame-3.png`.
5. Daftarkan di `public/index.html`, bagian `FRAMES`:

```js
const FRAMES = [
  { id: 'frame1', name: 'Arch',  src: '/img/frames/frame-1.png', caption: { y: 0.88 } },
  { id: 'frame2', name: 'Round', src: '/img/frames/frame-2.png', caption: { y: 0.88 } },
  { id: 'frame3', name: 'Hearts', src: '/img/frames/frame-3.png' }   // tanpa caption
];
```

**Cara kerjanya:** area transparan di tengah **dideteksi otomatis**, jadi kamu tidak perlu mengukur apa pun.
Foto diperbesar agar memenuhi jendela itu, bisa digeser dan di-zoom oleh penerima, lalu bingkaimu digambar di atasnya.
Karena itu bingkai sebaiknya punya tepi yang menutup (opaque) di sekeliling jendela.

**Opsi tambahan per bingkai:**
- `caption: { y: 0.88 }` menampilkan kotak caption; `y` adalah posisi vertikal (0 = atas, 1 = bawah). Hapus jika tidak perlu caption.
  Bisa ditambah `color` (mis. `'#5C4D42'`) dan `maxWidth` (0-1).
- `window: { x, y, w, h }` (pecahan 0-1 dari ukuran PNG) hanya jika ingin menentukan area foto secara manual.
- Kalau hanya ada **satu** bingkai di daftar, pilihan bingkai otomatis disembunyikan.

Dua file `frame-1.png` dan `frame-2.png` hanyalah contoh. Ganti atau hapus sesuka hati.

## Yang perlu kamu sesuaikan

- **Nama penerima:** di `public/index.html`, cari `RECIPIENT` dan ganti `full` serta `first`.
- **Jawaban yang diterima:** di `lib/config.php` (`ANSWERS`). Huruf besar/kecil, spasi, dan tanda baca diabaikan;
  salah satu huruf pada nama panjang (mis. "wriothesly") masih dianggap benar.
- **Petunjuk (hint) tiap riddle:** di `public/index.html`, array `RIDDLES`.
- **Ucapan:** teks di bagian `data-s="wish"` pada `public/index.html`.
- **Satu kali tebak (riddle 3):** dikunci juga di server (`api/check.php`). Tebakan pertama yang tersimpan di `teka_teki3`
  tidak bisa ditimpa. **Saat tes**, hapus baris tes di tabel `input_ultah` (atau hapus data situs di browser)
  supaya riddle 3 bisa dicoba lagi.

## Catatan teknis

- Vercel tidak mendukung PHP secara bawaan. Proyek ini memakai runtime komunitas `vercel-php@0.7.3` (PHP 8.3),
  yang sudah menyertakan `pdo_pgsql`. Runtime ini dikelola komunitas, bukan oleh Vercel.
- Jawaban teka-teki dicek di server, jadi tidak terlihat jika orang membuka source halaman.
- Catatan kecil dikirim hanya jika penerima menekan **Send my note** (maksimal 300 karakter) dan tampil di halaman admin.
- Foto dikecilkan dan diberi frame di HP penerima, lalu dikirim hanya jika ia menekan **Share with the sender**.
  Tombol **Download my photo** menyimpan hasil (PNG, dengan bingkai) ke HP tanpa menyentuh server.
  Batas ukuran di server 3 MB (batas body Vercel sekitar 4,5 MB).
- Koneksi Supabase memakai pooler port 5432 (session mode) dengan `sslmode=require`.
- Halaman ditandai `noindex` supaya tidak muncul di mesin pencari.
