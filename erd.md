# ERD: Peminjaman Buku

## Relasi

```mermaid
erDiagram
    users ||--o{ peminjaman : meminjam
    bukus ||--o{ peminjaman : dipinjam
```

Satu user bisa punya banyak peminjaman, dan satu buku bisa muncul di banyak
peminjaman. Satu baris peminjaman selalu milik tepat satu user dan satu buku.

## Tabel peminjaman

| Kolom                  | Tipe               | Null  | Keterangan                          |
|------------------------|--------------------|-------|-------------------------------------|
| id                     | bigint unsigned PK | tidak | -                                   |
| user_id                | bigint unsigned FK | tidak | users.id, ON DELETE RESTRICT        |
| buku_id                | bigint unsigned FK | tidak | bukus.id, ON DELETE RESTRICT        |
| dipinjam_pada          | timestamp          | tidak | waktu buku dipinjam                 |
| jatuh_tempo            | date               | tidak | tanggal pinjam + 7 hari             |
| dikembalikan_pada      | timestamp          | ya    | NULL berarti masih dipinjam         |
| created_at, updated_at | timestamp          | ya    | bawaan Laravel                      |

Index: (user_id, dikembalikan_pada), dipakai untuk menghitung pinjaman aktif
milik satu user.

Pinjaman aktif adalah baris yang `dikembalikan_pada`-nya NULL.

## Aturan dan siapa yang menegakkannya

| Aturan | Ditegakkan oleh | Cara | Alasan |
|--------|-----------------|------|--------|
| Pinjaman harus punya user dan buku yang valid | Database | foreign key | Database bisa menjaga ini sendiri. |
| User atau buku tidak bisa dihapus selagi punya riwayat pinjam | Database | ON DELETE RESTRICT | Riwayat pinjam tidak boleh kehilangan induknya. |
| Tanggal pinjam dan jatuh tempo wajib ada | Database | NOT NULL | Data tanpa tanggal tidak berguna. |
| Hanya `dikembalikan_pada` yang boleh kosong | Database | nullable hanya di kolom itu | NULL dipakai sebagai penanda masih dipinjam. |
| Stok tidak boleh negatif | Database | kolom `stok` sudah unsigned | Dijaga juga di aplikasi dengan cek stok >= 1 sebelum dikurangi. |
| Maksimal 3 pinjaman aktif per user | Aplikasi | dicek di dalam transaksi | Aturan ini menghitung jumlah baris milik satu user, dan database tidak punya aturan deklaratif untuk itu (CHECK hanya melihat satu baris). Baris user dikunci (`lockForUpdate`) supaya dua request bersamaan dari user yang sama tidak sama-sama membaca hitungan 2 lalu lolos. |
| Buku yang sama tidak boleh dipinjam dua kali selagi belum dikembalikan | Aplikasi | dicek di dalam transaksi | `unique(user_id, buku_id, dikembalikan_pada)` tidak bisa dipakai karena MySQL menganggap setiap NULL berbeda, jadi dua pinjaman aktif tetap lolos. Generated column bisa menyelesaikannya, tetapi lebih rumit dan harus dipastikan jalan juga di SQLite yang dipakai tes. Untuk fitur sekecil ini, cek di aplikasi dipilih. |
| Stok berkurang 1 saat dipinjam dan bertambah 1 saat dikembalikan | Aplikasi | satu transaksi bersama insert atau update peminjaman | Dua perubahan data itu harus berhasil bersama atau gagal bersama. Baris buku juga dikunci supaya stok terakhir tidak bisa dipinjam dua orang sekaligus. |
| Hanya peminjam yang boleh mengembalikan | Aplikasi | bandingkan `user_id` pinjaman dengan user yang login | Bergantung pada identitas user dari token, yang tidak ada di skema tabel. |