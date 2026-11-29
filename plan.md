# Plan: Peminjaman Buku

Tiap langkah adalah satu commit. Pesan commit diawali "plan n/5".
Tiap langkah bisa dinyatakan selesai atau gagal tanpa membuka langkah lain.

## Langkah 1: Migrasi dan model
Membuat tabel `peminjaman` sesuai erd.md, model `Peminjaman` (relasi dan
scope aktif), dan factory.
Selesai jika: `php artisan migrate:fresh` sukses dan
`php artisan db:table peminjaman` menampilkan foreign key ke users dan bukus.
Gagal jika: migrasi error, atau kolom/foreign key tidak sesuai erd.md.

## Langkah 2: Tes merah untuk AC3
Menulis satu tes: user dengan 3 pinjaman aktif meminjam yang ke-4, 
diharapkan 422. Belum ada kode fiturnya.
Selesai jika: `php artisan test --filter=PeminjamanTest` GAGAL dengan pesan
"Expected response status code [422] but received 404".
Gagal jika: tes merah karena error lain (salah ketik, class tidak ditemukan),
atau tes langsung hijau.

## Langkah 3: Endpoint POST /api/peminjaman
Route, controller, dan aturan bisnis (stok, maksimal 3, buku yang sama),
dalam satu transaksi dengan row lock. Di langkah ini ditambahkan juga tes
untuk AC1, AC2, dan AC4. Tes AC3 dari langkah 2 tidak diubah.
Selesai jika: tes AC1 sampai AC4 hijau dan seluruh tes lama
(`php artisan test`) tetap hijau.
Gagal jika: ada tes yang merah, atau isi tes AC3 berubah dibanding langkah 2.

## Langkah 4: Endpoint kembalikan dan daftar pinjaman
`PATCH /api/peminjaman/{id}/kembali` dan `GET /api/peminjaman`, beserta tes
untuk AC5, AC6, dan AC7.
Selesai jika: tes AC5 sampai AC7 hijau.
Gagal jika: stok tidak bertambah, atau pinjaman milik user lain bisa dikembalikan.

## Langkah 5: Halaman Vue
Halaman peminjaman: pilih buku, pinjam, lihat daftar, kembalikan, dan
tampilkan pesan 422 dari API.
Selesai jika: `npm run build` sukses, dan lewat `docker compose up -d --build`
fitur jalan di localhost:8080 (pinjaman ke-4 ditolak dengan pesan terlihat).
Gagal jika: build error, atau pesan penolakan tidak tampil di layar.