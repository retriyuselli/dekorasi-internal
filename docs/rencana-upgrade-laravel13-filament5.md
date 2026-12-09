# Rencana upgrade Laravel 13 dan Filament 5

Status saat ini: Laravel 12.76.0, Filament 4.17.5, Livewire 3.8.14, Shield 4.3.1, activitylog 4.12.3, PHP 8.4.17.

## Sumber

- Laravel 13 upgrade guide: https://laravel.com/docs/13.x/upgrade
- Filament 5 upgrade guide: https://filamentphp.com/docs/5.x/upgrade-guide
- Issue Filament: https://github.com/filamentphp/filament/issues/19246 (plugin tanpa rilis v5 bisa menghalangi script upgrade)

## Dampak yang sudah terpeta dari kode

| Area | Temuan | Tindakan |
|---|---|---|
| CSRF | `app/Providers/Filament/AdminPanelProvider.php` memakai `Illuminate\Foundation\Http\Middleware\VerifyCsrfToken` | Ganti ke nama class baru di Laravel 13 (guide menyebut `PreventRequestForgery`). Verifikasi nama persis di guide. |
| Nama cache prefix & cookie session | Default berubah dari underscore ke hyphen | Cek `.env` dan `config/session.php`, `config/cache.php`. Pastikan tidak ada kode yang bergantung nama lama. |
| Collection serialization | Relasi eager-load ikut dipulihkan | Cek penggunaan `toJson`/`serialize` pada koleksi model di controller dan view. |
| Join delete dengan ORDER BY/LIMIT | Klausa sekarang ikut di SQL | Cek query delete yang memakai join. Kemungkinan tidak ada. |
| Livewire | `CompanySettings.php` dan halaman Filament memakai Livewire | Filament 5 wajib Livewire 4. Periksa komponen custom dan event/hook Livewire. |
| Filament API | Upgrade script v5 menangani banyak perubahan kecil. Panduan v4 mencatat perubahan file private default, deferred table filters, `unique()` mengabaikan record saat ini | Jalankan script upgrade, lalu cek semua Resource, Page, dan RelationManager secara manual. |
| Shield | Terpasang 4.3.1, constraint `^4.0`. Belum diverifikasi ada rilis untuk Filament 5 | **Blokir potensial.** Cek rilis Shield yang mendukung Filament 5 sebelum upgrade. |
| activitylog | Terpasang 4.12.3. Versi terbaru 5.1.7 | Cek kompatibilitas dengan Laravel 13 sebelum menaikkan. |
| Vite & Tailwind | `vite ^7`, Tailwind v4 | Cek apakah Laravel 13 memerlukan `laravel-vite-plugin` versi baru. Tidak ada blokir yang sudah diketahui. |
| PHP | Laravel 13 minimal PHP 8.3, Filament 5 minimal PHP 8.2 | PHP 8.4 sudah memenuhi. |

## Langkah

1. **Cabang baru.** Buat cabang `upgrade/laravel-13-filament-5` dari kondisi sekarang. Backup database dev dulu (`mysqldump` atau salinan file SQLite).
2. **Cek blokir Shield dan plugin.** Pastikan Shield punya rilis untuk Filament 5. Jika belum, tahan upgrade Filament 5 dan tetap di 4.x.
3. **Upgrade Laravel 13 dulu** (tanpa Filament 5):
   - Ubah `laravel/framework` ke `^13.0` dan paket terkait di `composer.json`.
   - Ikuti daftar di guide Laravel 13: CSRF, cache, session, dan lainnya.
   - Jalankan `php artisan test`. Harus tetap 54 test lolos.
4. **Upgrade Filament 5 + Livewire 4:**
   - `composer require filament/upgrade:"^5.0" -W --dev`, lalu `vendor/bin/filament-v5`.
   - Ikuti panduan upgrade Filament 5 untuk perubahan manual.
   - Jalankan `php artisan test`.
5. **Verifikasi manual di browser** untuk setiap modul: Prospek, Pelanggan, Proyek, Penawaran (termasuk cetak), Invoice dan Pembayaran, Master Data, Pengaturan, dan Akses. Cek juga dasbor dan halaman login.
6. **Build dan audit.** `npm run build` dan `composer audit`.
7. **Pembaruan Vite 8** dikerjakan terpisah setelah langkah 5 lolos.

## Kriteria selesai

- Semua test lolos, minimal 54.
- Tidak ada error di log saat membuka setiap halaman admin.
- Tampilan form dan dasbor sama dengan sebelum upgrade, termasuk tema yang sudah dibuat.
- `composer audit` bersih.

## Risiko

- Shield belum tentu tersedia untuk Filament 5. Ini risiko terbesar dan harus dicek pertama.
- Tema `resources/css/filament/admin/theme.css` bergantung pada nama kelas Filament. Kelas bisa berubah di v5, sehingga tampilan form bisa kembali biasa.
- Data demo di seeder tidak perlu diubah, tetapi jalankan ulang `migrate:fresh --seed` di database dev hanya setelah backup.

## Hasil pengecekan ulang (2026-12-09)

- **Shield:** rilis 4.3.1 (versi yang terpasang) menyatakan `filament/filament: ^4.0|^5.0`. Jadi Shield mendukung Filament 5. Constraint `^4.0` di `composer.json` hanya perlu dilebarkan. Kesimpulan awal bahwa Shield adalah blokir **tidak benar**.
- **Filament 5 requirements (panduan resmi):** PHP 8.2+, Laravel 11.28+, Livewire 4.0+, Tailwind CSS 4.1+ untuk tema custom. Tailwind lokal kita 4.3.5, jadi sudah memenuhi.
- **Perubahan manual Filament 5:** panduan resmi hanya menyebut script `filament-v5` dan Livewire 4. Tidak ada daftar perubahan API manual di panduan. Artinya, pemeriksaan harus dilakukan lewat test dan browser.
- **Urutan yang lebih aman:** Filament 5 hanya butuh Laravel 11.28+, jadi bisa dikerjakan **sebelum** Laravel 13. Urutan baru: (1) Filament 5 + Livewire 4 di Laravel 12, test lolos, (2) Laravel 13 terpisah.
- **laravel-vite-plugin:** versi 2.1.0 (terpasang) bekerja dengan Vite 7. Versi 3.x membutuhkan `vite ^8.0.0` dan Node `^20.19.0 || >=22.12.0`. Node lokal v24.18.1 sudah memenuhi. Upgrade Vite 8 + plugin 3 adalah langkah terpisah dan belum saya verifikasi apakah Laravel 13 mewajibkannya.

## Yang masih belum diketahui

- Apakah Laravel 13 mewajibkan `laravel-vite-plugin` 3.x. Dokumen panduan Laravel 13 perlu dibaca penuh sebelum langkah itu.
- Perubahan Filament 5 yang tidak tercakup script (misalnya custom column atau komponen Livewire buatan sendiri). Proyek ini punya beberapa komponen Livewire di `app/Filament/Pages/CompanySettings.php` dan halaman lain yang perlu diuji.
