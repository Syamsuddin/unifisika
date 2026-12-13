# 05 — USER_ROLE

## Peran
Nilai `users.role`: `user`, `curator`, `admin`. Pengunjung = tanpa sesi. Agen AI bukan akun: ia hanya menghasilkan `proposals` lewat batch yang dijalankan admin.

## Matriks akses
| Kapabilitas | Pengunjung | Pengguna | Kurator | Admin |
|---|---|---|---|---|
| Lihat view publik, kartu, graf.json | ✓ | ✓ | ✓ | ✓ |
| Pelacak jalur, tanya graf | ✓ | ✓ | ✓ | ✓ |
| Ganti bahasa | ✓ | ✓ | ✓ | ✓ |
| Pilih profil syarat, ukur himpunan (Indeks ToE) | ✓ | ✓ | ✓ | ✓ |
| API baca v1 (tanpa kunci) | ✓ | ✓ | ✓ | ✓ |
| Usul koreksi / teori / kandidat | ✗ | ✓ | ✓ | ✓ |
| Kelola profil sendiri | ✗ | ✓ | ✓ | ✓ |
| Lihat antrean tinjauan | ✗ | ✗ | ✓ | ✓ |
| Sahkan / tolak usulan | ✗ | ✗ | ✓ | ✓ |
| Catat sumber dari rujukan usulan yang ditinjau (Mode Pembaruan 2026-12-13) | ✗ | ✗ | ✓ | ✓ |
| CRUD entitas langsung | ✗ | ✗ | ✗ | ✓ |
| Kelola media, sumber (ubah, hapus, tambah bebas) | ✗ | ✗ | ✗ | ✓ |
| Jalankan batch AI | ✗ | ✗ | ✗ | ✓ |
| Impor / ekspor JSON | ✗ | ✗ | ✗ | ✓ |
| Ubah peran pengguna | ✗ | ✗ | ✗ | ✓ |
| Lihat riwayat, kembalikan revisi | ✗ | ✗ | ✗ | ✓ |

## Menu per peran
| Peran | Menu yang terlihat |
|---|---|
| Pengunjung | Beranda, Jelajah, Variabel, Analisis, Masuk / Daftar |
| Pengguna terdaftar | Semua menu publik + Akun |
| Kurator | Semua menu pengguna + Kurasi |
| Admin | Semua menu + Admin |

Aturan: kurator meninjau semua rumpun (pembatasan per rumpun [TERBUKA] pasca-MVP). Pengguna yang mengesahkan tidak boleh sama dengan pengusul (`proposals.user_id ≠ reviewer_id`), kecuali admin. Penegakan teknis: docs/21_SECURITY_RULES.md.
