# PRD: Peminjaman Buku

## Masalah
Stok buku hanya angka yang bisa diubah siapa saja. Tidak ada catatan siapa
meminjam apa, jadi stok tidak bisa dipercaya.

## Penggunanya siapa
Anggota perpustakaan (user yang sudah login). Meminjam dan mengembalikan
buku miliknya sendiri.

## Out of scope
Denda, perpanjangan, reservasi, peran admin, notifikasi.

## Acceptance criteria

Pinjaman aktif adalah pinjaman yang belum dikembalikan.

1. Pinjam buku yang stoknya >= 1: 201, stok buku berkurang 1,
   `jatuh_tempo` = tanggal hari ini + 7 hari.
2. Pinjam buku yang stoknya 0: 422, tidak ada baris peminjaman baru.
3. User sudah punya 3 pinjaman aktif, lalu meminjam yang ke-4: 422,
   stok buku tidak berubah.
4. User meminjam buku yang masih ia pinjam (belum dikembalikan): 422.
5. Mengembalikan pinjaman milik user lain: 403, stok tidak berubah.
6. Mengembalikan pinjaman yang sudah dikembalikan: 422.
7. Mengembalikan pinjaman milik sendiri untuk pertama kali: 200,
   stok buku bertambah 1, `dikembalikan_pada` terisi.
