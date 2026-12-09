# Keterangan menu ERP Dekorasi

Menu di sidebar admin tahap 1, diurutkan dari atas ke bawah sesuai alur kerja: dari calon klien, ke acara, lalu ke data dasar. Setiap orang hanya melihat menu yang sesuai perannya. Akun tanpa izin tidak bisa membuka halaman itu, meskipun alamatnya diketik langsung.

## Dasbor

Halaman awal setelah masuk. Menampilkan jumlah proyek yang sedang dikonfirmasi atau berjalan, penawaran yang menunggu keputusan klien, daftar acara mendatang, jumlah lokasi gudang, dan aktivitas terbaru. Setiap kartu hanya tampil bila peran akun punya izin untuk datanya.

## Penjualan & Proyek

Kelompok untuk alur dari calon klien sampai tagihan. Urutannya: Prospek, Pelanggan, Proyek, Produk, Penawaran, Invoice, lalu Vendor. Pembayaran dicatat di dalam invoice.

### Prospek

Calon klien yang belum menjadi pelanggan. Disimpan nama, jenis, telepon, email, alamat, minat acara (pernikahan, gathering, pameran, dan sejenisnya), status (baru, dihubungi, tertarik, atau tidak lanjut), dan catatan. Dari halaman prospek, tombol Jadikan pelanggan menyalin data itu menjadi pelanggan dan menandai prospek sudah menjadi pelanggan. Data yang dihapus masih bisa dipulihkan.

### Pelanggan

Klien dekorasi yang sudah tercatat, untuk wedding, acara perusahaan, atau pameran. Disimpan nama, jenis (perorangan atau perusahaan), telepon, email, alamat, dan catatan. Pelanggan yang berasal dari prospek menampilkan tautan ke prospek asalnya. Data yang dihapus masih bisa dipulihkan.

### Proyek

Satu acara yang dikerjakan untuk satu pelanggan. Disimpan nama acara, pelanggan, jenis acara (pernikahan, gathering, pameran, atau lainnya), tanggal acara, lokasi, alamat, penanggung jawab, status, dan catatan. Kode proyek dibuat otomatis dengan format `PRJ-TAHUNBULAN-NOMOR`, misalnya `PRJ-202612-0001`, dan tidak bisa diubah.

Status proyek:

- **Baru**: acara baru dicatat, belum dipastikan.
- **Dikonfirmasi**: klien sudah setuju dan tanggal sudah dikunci.
- **Berjalan**: persiapan atau pelaksanaan sedang berlangsung.
- **Selesai**: acara sudah lewat dan selesai dikerjakan.
- **Dibatalkan**: acara tidak jadi dilaksanakan.

Dasbor menghitung proyek berstatus Dikonfirmasi atau Berjalan sebagai proyek aktif. Daftar Jadwal Event Mendatang hanya memuat proyek berstatus Baru, Dikonfirmasi, atau Berjalan yang tanggalnya belum lewat. Data yang dihapus masih bisa dipulihkan.

### Produk

Paket yang dijual ke klien. Setiap produk adalah kumpulan harga vendor, misalnya paket pelaminan yang terdiri dari tenda, bunga, dan kursi. Disimpan nama, kategori, harga jual paket, deskripsi, dan catatan internal. Kode dibuat otomatis dengan format `PRD-TAHUNBULAN-NOMOR`.

Komponen dipilih dari harga vendor, lalu diisi jumlahnya masing-masing. Harga modal produk dihitung dari semua komponen. Harga jual paket diisi sendiri dan ditampilkan bersama total harga jual komponen sebagai pembanding. Halaman detail menampilkan daftar komponen beserta vendornya.

### Penawaran

Harga yang ditawarkan kepada klien untuk satu proyek. Nomor dibuat otomatis dengan format `PNW-TAHUNBULAN-NOMOR`, misalnya `PNW-202612-0001`. Setiap baris dipilih dari Produk, sehingga uraian, harga jual, dan harga modal terisi otomatis dari produk itu. Uraian, jumlah, dan harga jual tetap bisa diubah untuk penawaran ini saja, tanpa mengubah produknya. Diskon dihitung sebelum PPN. Ringkasan subtotal, diskon, PPN, dan total ikut berubah saat baris diisi.

Status penawaran: **Draf**, **Dikirim**, **Disetujui**, atau **Ditolak**. Penawaran yang sudah disetujui atau ditolak tidak bisa diubah lagi. Tombol **Buat invoice** hanya muncul untuk penawaran yang sudah disetujui dan belum pernah diinvoice. Tombol **Cetak** membuka tampilan siap cetak untuk klien. Tampilan ini tidak memuat harga modal, laba kotor, atau catatan internal.

Laba kotor internal dihitung dari (harga jual − harga modal) × jumlah, dan hanya tampil di halaman detail penawaran.

### Invoice

Tagihan yang dibuat dari penawaran yang sudah disetujui. Isi, diskon, PPN, dan total disalin dari penawaran. Nomor dibuat otomatis dengan format `INV-TAHUNBULAN-NOMOR`. Jatuh tempo diatur 14 hari setelah tanggal dibuat. Invoice tidak dibuat dari menu ini, dan tidak bisa diubah dari menu ini. Kolom sudah dibayar dan sisa tagihan terisi otomatis dari pembayaran yang dicatat. Tombol Cetak membuka tampilan invoice untuk klien.

### Pembayaran

Pembayaran dicatat dari halaman detail invoice, pada tab Pembayaran. Setiap pembayaran punya nomor otomatis dengan format `BYR-TAHUNBULAN-NOMOR`, jumlah, tanggal bayar, cara bayar (transfer bank, tunai, atau lainnya), nomor referensi, dan catatan. Jumlah tidak boleh nol dan tidak boleh melebihi sisa tagihan.

Status invoice dihitung otomatis dari pembayaran yang tercatat: belum ada pembayaran berarti **Belum dibayar**, sebagian berarti **Dibayar sebagian**, dan sama dengan total berarti **Lunas**. Invoice yang sudah dibatalkan tidak menerima pembayaran. Pembayaran yang dibatalkan dihapus dari riwayat dan sisa tagihan dihitung ulang. Pembayaran ini tidak bisa diedit, hanya bisa dibatalkan lalu dicatat ulang.

Hanya Finance yang bisa mencatat dan membatalkan pembayaran. Director, Sales, dan Project Manager bisa melihat riwayatnya. Angka Pendapatan Bulan Ini di dasbor adalah total pembayaran yang tanggal bayarnya jatuh di bulan berjalan, dan grafik Pendapatan Bulanan menampilkan total per bulan untuk tahun berjalan.

## Master Data

Kelompok data dasar yang dipakai proses penjualan, proyek, dan gudang. Urutannya: Kategori, Satuan, Barang, lalu Gudang.

### Kategori

Pengelompokan barang atau pekerjaan dekorasi, dan bisa punya induk. Contoh: Dekorasi sebagai induk, Backdrop sebagai anak. Di halaman detail, tab Subkategori menampilkan anak langsung. Anak yang dibuat dari tab itu otomatis memakai kategori yang sedang dibuka sebagai induk. Kategori yang masih punya anak tidak bisa dihapus. Slug terisi otomatis dari nama jika dikosongkan.

### Satuan

Satuan hitung barang, misalnya buah (`pcs`), set, atau meter (`m`). Simbol disimpan dalam huruf kecil dan tidak boleh kembar.

### Barang

Barang dekorasi milik perusahaan, misalnya kursi, tenda, atau bunga. Disimpan kode, nama, kategori, satuan, pemasok, dan catatan. Kode disimpan dalam huruf besar. Nominal di halaman barang adalah jumlah nilai barang itu di seluruh gudang.

### Gudang

Lokasi penyimpanan barang. Disimpan nama, kode, alamat, dan status aktif. Kode diubah menjadi huruf besar dan tidak boleh kembar. Di halaman detail, tab Penempatan mencatat rak atau zona di dalam gudang. Tab Isi gudang mencatat barang, jumlah, harga beli awal, kondisi, dan tanggal beli. Nominal baris dihitung dari jumlah × harga beli awal, lalu dijumlahkan menjadi nominal gudang. Penempatan yang masih berisi barang tidak bisa dihapus.

### Vendor

Berada di kelompok Penjualan & Proyek. Pemasok atau rekanan, misalnya sewa, transportasi, percetakan, bunga, atau lainnya. Disimpan nama, kategori, narahubung, telepon, email, dan alamat. Di halaman detail, tab Harga mencatat barang atau jasa beserta harga modal, harga jual, jumlah, dan laba kotor. Laba kotor dihitung dari (harga jual − harga modal) × jumlah, lalu dijumlahkan untuk vendor itu. Tab Dokumen kerja sama dipakai bila ada berkas perjanjian, dan berkas itu tidak dibuka dari internet. Data vendor yang dihapus masih bisa dipulihkan.

## Pengaturan

Kelompok data perusahaan dan akun pemakai.

### Perusahaan

Identitas perusahaan yang memakai ERP ini: nama, nama legal, email, telepon, NPWP, alamat, dan logo. Dipakai sebagai pemilik data pelanggan, vendor, gudang, dan pengguna. Perusahaan tidak dihapus dari menu ini.

### Pengguna

Daftar akun yang boleh masuk ke admin. Setiap akun punya nama, email, kata sandi, peran, dan status aktif. Akun yang dimatikan tidak bisa masuk. Seseorang tidak dapat menghapus akunnya sendiri.

## Akses

Kelompok pengaturan siapa boleh melakukan apa.

### Peran

Daftar peran dan izinnya. Peran yang tersedia: Super Admin, Director, Sales, Project Manager, Warehouse, Finance, dan Staff. Di sini izin tiap peran bisa dilihat dan diubah, misalnya siapa yang boleh menambah pelanggan atau hanya boleh melihat gudang. Super Admin tetap bisa mengakses seluruh panel.

Izin penjualan secara umum: Sales boleh membuat dan mengubah proyek serta penawaran, dan hanya melihat invoice. Project Manager boleh mengubah proyek dan melihat penawaran serta invoice. Finance boleh mengelola invoice dan mencatat pembayaran. Sales, Project Manager, dan Director hanya boleh melihat pembayaran. Director boleh melihat semuanya. Warehouse hanya melihat proyek. Staff tidak punya akses ke proyek, penawaran, atau invoice.

## Audit

Kelompok jejak perubahan data.

### Log aktivitas

Catatan perubahan pada data penting: siapa mengubah, data apa, peristiwa apa (dibuat, diubah, atau dihapus), dan kapan. Isinya hanya untuk dilihat, tidak untuk diedit dari menu ini. Catatan yang sama juga muncul di tab Log aktivitas pada halaman detail prospek, pelanggan, proyek, penawaran, vendor, kategori, satuan, gudang, dan pengguna, khusus untuk data yang sedang dibuka. Tab itu hanya tampil bagi peran yang boleh melihat log aktivitas.
