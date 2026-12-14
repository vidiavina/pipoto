# Pipoto [¯◉°]

Pipoto adalah aplikasi **photobooth web** sederhana: ambil 3 foto dari kamera,
pilih frame lucu, lalu hasilnya jadi satu strip photobooth (600 × 1800 px)
yang bisa didownload atau disimpan ke History.

Dibangun dengan **Laravel 12 + Blade (HTML) + PHP + JavaScript biasa**
(tanpa framework frontend), mengikuti desain UI/UX di Figma:
halaman *Welcome*, halaman kamera dengan tombol *Choose Frame* dan
*Settings* (Mirror, Flash, Square), serta halaman *History*.

## Fitur

- **Home** — halaman sambutan dengan menu Photo dan History.
- **Camera** — preview kamera langsung dari browser (`getUserMedia`).
- **Choose Frame** — 3 pilihan frame:
  1. *Mint Polka* (polkadot cokelat + mint)
  2. *Pink Gingham* (kotak-kotak pink, slot foto oval)
  3. *Frutiger Sky* (langit biru + rumput hijau)
- **Settings** — Mirror (cermin), Flash (efek kilat + foto lebih terang),
  Square (preview & foto kotak), dan pilihan timer countdown 3/5/10 detik.
  Pengaturan dan frame terakhir diingat di browser (`localStorage`).
- **Foto 3 kali otomatis** — countdown, jepret, ulangi sampai 3 foto,
  lalu foto digabungkan ke frame memakai Canvas.
- **Upload 3 foto** — alternatif kalau kamera tidak bisa diakses.
- **Download PNG** — hasil strip langsung terdownload.
- **History** — hasil foto bisa disimpan ke server sebagai file gambar di
  `storage/app/private/photos`, dilihat lagi, didownload, atau dihapus.
  Tidak perlu database, migrasi, atau `storage:link`.

## Cara Menjalankan

Butuh PHP 8.2+ dan Composer.

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan serve
```

Lalu buka <http://localhost:8000>.

> Kamera browser hanya bisa diakses dari `localhost` atau situs HTTPS.
> Kalau dibuka dari alamat lain, gunakan fitur **Upload 3 foto**.

## Deploy ke Vercel

Repo ini sudah dilengkapi `api/index.php`, `vercel.json`, dan `.vercelignore`
untuk menjalankan Laravel di Vercel memakai runtime komunitas
`vercel-php@0.7.4` (PHP 8.3).

1. Push repo ini ke GitHub.
2. Buka <https://vercel.com/new>, login, lalu import repository `pipoto`.
3. Di bagian *Environment Variables*, tambahkan `APP_KEY` dengan nilai dari
   perintah `php artisan key:generate --show` di laptopmu.
4. Klik **Deploy**.

Catatan: filesystem Vercel bersifat sementara, jadi foto History yang
tersimpan di server bisa hilang saat instance berganti/deploy ulang.
Fitur kamera dan Download PNG tetap berjalan penuh karena diproses di
browser. Untuk History permanen, jalankan Pipoto di hosting PHP biasa
(mis. XAMPP/VPS) atau sambungkan object storage.

## Cara Kerja Frame

Aset frame ada di `public/frames/`:

| File | Keterangan |
| --- | --- |
| `frame-1.svg` … `frame-3.svg` | Gambar frame asli (600 × 1800), dipakai untuk thumbnail pilihan frame. |
| `frame-1-overlay.svg` … `frame-3-overlay.svg` | Versi transparan dari frame yang sama: area slot foto dibuat transparan, dekorasi tetap utuh. |

File SVG di atas berisi gambar PNG frame yang ditanam sebagai data URI,
jadi tampilannya sama persis dengan PNG aslinya dan bisa langsung dipakai
browser untuk thumbnail maupun digambar ke Canvas.

Saat hasil dibuat, JavaScript menggambar 3 foto ke posisi slot
(koordinatnya ada di `config/photobooth.php`), lalu menumpuk gambar
*overlay* di atasnya. Dengan begitu dekorasi frame (pita, bintang,
kucing, ikan, dll.) tetap terlihat di atas foto, persis seperti desainnya.

## Struktur Penting

```
app/Http/Controllers/PhotoController.php   # simpan, tampilkan, download, hapus foto History
config/photobooth.php                      # daftar frame + koordinat slot foto
public/css/pipoto.css                      # styling responsif (polkadot, pink, cokelat)
public/js/photobooth.js                    # kamera, countdown, gabung foto + frame
public/frames/                             # aset frame + overlay transparan
resources/views/home.blade.php             # halaman Welcome
resources/views/camera.blade.php           # halaman kamera
resources/views/history.blade.php          # halaman History
routes/web.php                             # route /, /camera, /history, /photos
tests/Feature/PhotoTest.php                # test halaman + simpan/hapus foto
```

## Test

```bash
php artisan test
```
