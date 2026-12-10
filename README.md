# Birthday Card (PHP + Supabase + Vercel)

Alur: **kartu → riddle 1 (Hu Tao) → riddle 2 (Wriothesley) → riddle 3 (huruf F) → reveal + stiker → ucapan → foto berframe → terima kasih**

## Struktur

```
birthday-card/
├── vercel.json          # runtime PHP untuk Vercel + header privasi
├── schema.sql           # jalankan sekali di Supabase
├── public/
│   ├── index.html       # seluruh tampilan (HTML/CSS/JS)
│   └── img/             # dua stiker meme
├── api/
│   ├── check.php        # cek jawaban teka-teki + simpan ke database
│   ├── photo.php        # simpan foto berframe (hanya saat tombol Share ditekan)
│   └── admin.php        # halaman rahasia untuk melihat jawaban & foto
└── lib/
    ├── db.php           # koneksi ke Supabase
    └── config.php       # kunci jawaban teka-teki
```

## Langkah deploy

### 1. Siapkan database
Buka **Supabase → SQL Editor**, tempel isi `schema.sql`, lalu **Run**.
Ini menambah kolom `id`, `created_at`, `updated_at`, `foto_dikirim`, dan mengaktifkan
Row Level Security supaya data tidak bisa dibaca lewat API publik Supabase.
(Backend PHP tetap bisa mengakses karena terhubung langsung sebagai user `postgres`.)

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

## Yang perlu kamu sesuaikan

- **Nama penerima:** di `public/index.html`, cari `RECIPIENT` dan ganti `full` serta `first`.
- **Jawaban yang diterima:** di `lib/config.php` (`ANSWERS`). Huruf besar/kecil, spasi, dan tanda baca diabaikan;
  salah satu huruf pada nama panjang (mis. "wriothesly") masih dianggap benar.
- **Petunjuk (hint) tiap riddle:** di `public/index.html`, array `RIDDLES`.
- **Ucapan:** teks di bagian `data-s="wish"` pada `public/index.html`.

## Catatan teknis

- Vercel tidak mendukung PHP secara bawaan. Proyek ini memakai runtime komunitas `vercel-php@0.7.3` (PHP 8.3),
  yang sudah menyertakan `pdo_pgsql`. Runtime ini dikelola komunitas, bukan oleh Vercel.
- Jawaban teka-teki dicek di server, jadi tidak terlihat jika orang membuka source halaman.
- Foto dikecilkan dan diberi frame di HP penerima, lalu dikirim hanya jika ia menekan **Share with the sender**.
  Batas ukuran di server 3 MB (batas body Vercel sekitar 4,5 MB).
- Koneksi Supabase memakai pooler port 5432 (session mode) dengan `sslmode=require`.
- Halaman ditandai `noindex` supaya tidak muncul di mesin pencari.
