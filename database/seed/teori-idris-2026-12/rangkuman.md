# Teori Idris I — rangkuman program dan neraca v38

Lampiran entri `teori-idris-i`. Disalin mekanis dari `draf-pemilik/Unifisika_Paket_2_Teori_Idris.json` (paket 2, 2026-12-12); skema
UNIFISIKA tidak punya tabel untuk rangkuman dan neraca, jadi isi ini **tidak** masuk basis data.

> Dokumen sumber S-TI-* internal dan belum terbit. Papan skor sembilan pilar lama tidak diturunkan dari neraca dan
> tidak boleh dikutip sebagai bukti. Sesuai STATUS_KLAIM v38: belum ada entri hidup yang sekaligus berhadapan dengan data eksternal, memberi angka tanpa parameter bebas, dan belum gugur. D13 berhadapan dengan data tetapi memuat satu parameter bebas (ℓ). Jangan memberi komponen 'P' (prediksi teruji) nilai positif atas dasar entri lolos lama; ke-24 entri lolos semuanya tercatat sebelum pra-registrasi pertama dan tak satu pun ramalan baru yang dikonfirmasi pengamatan.

## Gagasan awal

Alam semesta — ruang, waktu, materi, energi — lahir dari informasi. Prinsip bibit disebut 'informasi minimal' (bukan 'nol informasi').

## Metode

- Deduktif terpandu uji komputasi: pernyataan dan titik gagal dirumuskan lebih dulu; komputasi sebagai pemandu dan uji jatuh, bukan pengganti bukti.
- Pra-registrasi dengan ambang tetap dan hash sha256; uji ulang yang dirancang sesudah melihat hasil diberi label 'tidak buta'; gerbang kalibrasi wajib.
- Penanda tersalip: klaim gugur tidak dihapus.
- Neraca falsifikasi empat kelas (A lolos, B difalsifikasi, C aktif-berisiko, D belum diuji) dan register lima golongan bukti.

## Kronologi

| Tanggal | Peristiwa |
|---|---|
| 2026-07-19 | Neraca pertama; sebagian besar entri A dan B tercatat (fase SIG lama di Claude Science). |
| 2026-07-30 | Pra-registrasi pertama (20.22 WITA). Sejak itu tak ada entri baru yang lolos. |
| 2026-09-08 | Obstruksi-ekuivarians: K_skew tak dapat lahir dari graf tak berlabel; sektor CP dipersempit ke kategori-B. B21, B22 gugur. |
| 2026-10-27 | Tinjauan menyeluruh: A8 (𝔻 = 0,035) gugur 7,9σ; A7 dicabut; C1 menjadi dilema. |
| 2026-11-19 | Makalah PSI v1.0 (postulat PSI I–VI); KJ1 menggugurkan panah waktu difusif (B23). |
| 2026-12-02 | Neraca v37; ramalan D13 (pelanggaran Lorentz kristal K4) masuk. |
| 2026-12-10 | Arah baru: lapisan perantara teori penutup graf; teorema kiralitas K_n; no-go dimensi 4 dari grup (B27); H-RW v1 gugur (B26), v2 sebagian (C10); usulan PSI v1.1; neraca v38. |

## Hitungan neraca v38

79 entri: 24 lolos, 29 difalsifikasi, 2 dicabut, 10 aktif-berisiko, 12 belum diuji, 2 sebagian diuji.

Lolos menurut jenis bukti: 14 teorema atau konstruksi, 8 numerik internal, 2 dibandingkan dengan data.

Sesudah pra-registrasi pertama: 18 entri baru, 14 gugur, 2 aktif, 1 belum, 1 sebagian, 0 lolos.

## Arah kerja yang diusulkan

Status: usulan telaah 10 Des 2026; keputusan ada pada Pak Syams.

Rantai tunggal: kristal K4 → jalan kuantum (H-RW) → persamaan Weyl (U-Weyl-BCC) → D13 dengan ℓ diturunkan.

Jalur yang diusulkan dibekukan:

- CDT L=20 dan tangga FSS (tujuannya n_s = 5 − d_s tertolak data)
- seleksi 4D lewat aksi dan mesin kun (enam keluarga tertutup)
- arc spektrum massa: garis tunneling, D9, D10
- tujuh utang kosmologi
- papan skor sembilan pilar (diganti keluaran papan_skor_neraca_gen.py)
- label lolos sektor K_skew → 'bersyarat kategori-B'

## Penilaian jujur

Stagnasi bukan karena kurang kerja: hasil positif lama adalah penurunan ulang struktur yang dikenal dengan masukan terpilih; angka 4 dikejar berulang lewat mekanisme sekeluarga; klaim turunan tidak ikut turun status saat fondasinya gugur; sasaran terlalu lebar. Kekuatan program: neraca terbuka dan disiplin pra-registrasi membuat kegagalan terbaca. Enam keluarga yang gagal bukan bukti 4D dari graf mustahil, tetapi alasan berhenti sampai ada mekanisme berjenis lain.

## Neraca v38 (79 entri)

Entri gugur dan dicabut ditampilkan tersalip, tidak dihapus.

| Kode | Entri | Status | Golongan | Tanggal | Alasan atau catatan |
|---|---|---|---|---|---|
| A1 | Batas Tsirelson S ≤ 2√2 | A lolos | teorema |  | uji konsistensi implementasi, bukan derivasi QM |
| A2 | Dispersi foton GRB linear-Planck | A lolos | dibandingkan dengan data |  |  |
| A3 | V² + D² = 1 (komplementaritas) | A lolos | teorema |  |  |
| A4 | Jacobson δU = TδS pada satu aliran Ricci | A lolos | numerik internal |  | bukan derivasi persamaan Einstein |
| A5 | c universal (Lieb–Robinson) | A lolos | numerik internal |  |  |
| A6 | Dispersi mode Dirac linear dan isotrop di IR | A lolos | numerik internal |  |  |
| A7 | ~~Energi gelap w = −1 + 𝔻/3~~ | ditarik karena masukan gugur atau target terpasang |  | 2026-10-27 | masukan 𝔻 gugur; dengan 𝔻 = 0 hasilnya ΛCDM |
| A8 | ~~𝔻 dua saksi (langit ↔ substrat)~~ | difalsifikasi |  | 2026-10-27 | substrat ≈ 0 vs langit 0,0349 ± 0,0044 → 7,9σ |
| A9 | Struktur gauge Model Standar (holonomi) | A lolos | teorema |  |  |
| A10 | Heisenberg ΔXΔP → ħ/2 di IR | A lolos | teorema |  |  |
| A11 | Struktur-δ kanonik 4D | A lolos | teorema |  |  |
| A12 | Keharusan tiga syarat Sakharov | A lolos | teorema |  |  |
| A13 | Relasi Koide Q = 2/3 dari Z3 | A lolos | dibandingkan dengan data |  | identitas parametrisasi; δ difit |
| A14 | Keajaiban-√2 Koide = equipartisi | A lolos | teorema |  |  |
| A15 | Fase antar-generasi 2π/3 | A lolos | teorema |  |  |
| A16 | J = 0 eksak iff g = 0 | A lolos | teorema |  | hidup di kategori-B (K_skew) |
| A17 | 16 fermion per generasi | A lolos | teorema (konstruksi) |  |  |
| A18 | Pembatalan anomali dari dualitas Hodge | A lolos | teorema |  |  |
| A19 | Satu cacat = satu kiralitas | A lolos | numerik internal |  |  |
| A20 | Weyl kiral 4D dari domain wall | A lolos | numerik internal |  |  |
| A21 | Kiral netto dari cacat tak setara | A lolos | numerik internal |  |  |
| A22 | ΣY tahan proyeksi kiral | A lolos | teorema |  |  |
| A23 | Spinor SO(10), sin²θ_W = 3/8 | A lolos | teorema |  |  |
| A24 | Cacat = keadaan terikat spektral | A lolos | numerik internal |  |  |
| A25 | No-go fungsional statik dari momen spektral rendah | A lolos | teorema |  |  |
| A26 | Aksi BD menekan fase Kleitman–Rothschild | A lolos | numerik internal |  |  |
| A27 | ~~Aksi lokal BD − γ0 r_AB^α: seleksi 4D size-invariant~~ | difalsifikasi |  |  | γ0* drift −28% |
| A28 | ~~Aksi non-lokal BD + d_MM: seleksi 4D~~ | ditarik karena masukan gugur atau target terpasang |  | 2026-11-02 | dimensi 4 tertulis di aksinya (target terpasang) |
| B1 | ~~Aturan tumbuh sambung-tetangga-spektral melahirkan manifold~~ | difalsifikasi |  |  |  |
| B2 | ~~Aliran Forman–Ricci memilih d = 4~~ | difalsifikasi |  |  |  |
| B3 | ~~KPM + aliran non-konservatif memilih d = 4~~ | difalsifikasi |  |  |  |
| B4 | ~~Aksi variasional dua suku memilih d* = 4~~ | difalsifikasi |  |  | fine-tuned |
| B5 | ~~Enam fungsional menutup penyetelan~~ | difalsifikasi |  |  |  |
| B6 | ~~Seleksi dimensi entropik (Erdős–Rényi)~~ | difalsifikasi |  |  |  |
| B7 | ~~d'Alembertian Benincasa–Dowker konvergen pada SIG~~ | difalsifikasi |  |  |  |
| B8 | ~~Flip Pachner-4D menekan lantai hub ke O(1)~~ | difalsifikasi |  |  |  |
| B9 | ~~Penguncian Planck μ/κ menurunkan 3 generasi~~ | difalsifikasi |  |  |  |
| B10 | ~~Aksi R²/Gauss–Bonnet menurunkan 3 generasi~~ | difalsifikasi |  |  |  |
| B11 | ~~Isolasi satu spinor Dirac kiral lokal~~ | difalsifikasi |  |  | no-go Nielsen–Ninomiya |
| B12 | ~~Keadaan Clifford native pada L_sym~~ | difalsifikasi |  |  |  |
| B13 | ~~Plateau IR d_s ≈ 4 pada L = 20~~ | difalsifikasi |  |  | artefak saturasi |
| B14 | ~~Tiga generasi berspasi sama (tunneling)~~ | difalsifikasi |  | 2026-07-30 |  |
| B15 | ~~Celah-R antargenerasi universal~~ | difalsifikasi |  | 2026-07-30 |  |
| B16 | ~~H-KASKADE: konsentrasi d_s O(1/N)~~ | difalsifikasi |  | 2026-07-31 |  |
| B17 | ~~Delokalisasi penuh elemen K_skew~~ | difalsifikasi |  | 2026-07-31 |  |
| B18 | ~~Kun generatif bebas kembar makro~~ | difalsifikasi |  | 2026-07-31 |  |
| B19 | ~~spectral_grow melahirkan manifold 4D~~ | difalsifikasi |  | 2026-07-31 |  |
| B20 | ~~DAG urutan lahir kun = causal set manifold~~ | difalsifikasi |  | 2026-07-31 |  |
| B21 | ~~Lokalitas HC-M struktural~~ | difalsifikasi |  | 2026-09-08 |  |
| B22 | ~~Cutoff derajat kovarian tanpa merusak kausal~~ | difalsifikasi |  | 2026-09-08 |  |
| B23 | ~~Pembawa difusif memberi urutan kausal manifold (panah waktu PSI VI)~~ | difalsifikasi |  | 2026-11-19 |  |
| B24 | ~~Spektrum H melupakan kemiringan ε (KMR1 P-a)~~ | difalsifikasi |  | 2026-11-01 |  |
| B25 | ~~Panah waktu dari pertumbuhan~~ | difalsifikasi |  | 2026-10-28 | tautologis |
| B26 | ~~H-RW v1: dimensi 1+3 dari jalan Grover kristal K4~~ | difalsifikasi |  | 2026-12-10 | U2 d = 3,678 < 3,70 |
| B27 | ~~Dimensi 4 dari grup penutup di atas K4 dengan PSI V~~ | difalsifikasi |  | 2026-12-10 | no-go Bass–Guivarc'h |
| C1 | Prediksi CMB n_s = 5 − d_s | aktif-berisiko |  |  | dilema; kedua cabang tertolak data; diusulkan dibekukan |
| C2 | Gerbang dinamik Δ(N) → 0 | aktif-berisiko |  |  |  |
| C3 | Tiga generasi dari panah waktu (Jarlskog) | aktif-berisiko |  |  | kategori-B |
| C4 | d_s → 4 intrinsik (pilar #1) | aktif-berisiko |  |  | dasar statik dicabut v37 |
| C5 | Masalah pengukuran kuantum | aktif-berisiko |  |  |  |
| C6 | Penyatuan GR–QM penuh | aktif-berisiko |  |  | graviton merambat dicabut v37 |
| C7 | Koreksi normalisasi Burnside R5 | aktif-berisiko |  |  |  |
| C8 | Problem horizon dari benih tunggal | aktif-berisiko |  |  |  |
| C9 | J menyimpan kemiringan ε (KMR1 P-b) | aktif-berisiko |  |  | tak terputuskan |
| C10 | H-RW v2 / kandidat PSI VI′ | aktif-berisiko |  |  | sebagian; tidak buta; d = 3,805 |
| D1 | a1/a0 ~ N^(−2/d) | belum diuji |  |  |  |
| D2 | σ(a1) ∝ N4^(−1/2) | belum diuji |  |  |  |
| D3 | Butir waktu universal (π/2) t_P | belum diuji |  |  |  |
| D4 | Cacah kuantum materi aditif | belum diuji |  |  |  |
| D5 | Menara momentum sudut = irrep B4 | belum diuji |  |  |  |
| D6 | Statistik pertukaran {0, π} | belum diuji |  |  |  |
| D7 | Panah waktu dE/dτ ≥ 0 | belum diuji |  |  |  |
| D8 | Rasio tensor r = 2/b | belum diuji |  |  | n_t = −𝔻 kehilangan masukan |
| D9 | Garis tunneling spektrum massa | belum diuji |  |  |  |
| D10 | Kuantisasi massa via indeks aksi n | belum diuji |  |  |  |
| D11 | K_skew mati → tiga lepton degenerat | belum diuji |  |  | kategori-B |
| D12 | Aturan tumbuh kausal ber-atraktor 4D | sebagian diuji |  |  |  |
| D13 | Pelanggaran Lorentz kristal K4 (birefringen) | belum diuji |  |  | satu-satunya entri hidup yang berhadapan dengan data; ℓ bebas |
| D14 | Keunikan bibit K4 | sebagian diuji |  |  |  |

Hitungan dari tabel ini: 79 baris, lolos 24, dicabut 2, gugur 29, aktif 10, belum 12, sebagian 2.
