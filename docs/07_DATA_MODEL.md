# 07 — DATA_MODEL

Sumber kebenaran skema. Dokumen lain merujuk, tidak menyalin. Engine: MySQL 8, InnoDB, utf8mb4. `json {id,en}` = kolom dwibahasa: objek dengan kunci `id` (wajib terisi) dan `en` (boleh kosong).

Tabel bawaan Laravel (`jobs`, `failed_jobs`, `sessions`, `cache`, `password_reset_tokens`, `migrations`) tidak didaftar di sini.

## users  (F-19)
| Kolom | Tipe | Constraint | Catatan |
|---|---|---|---|
| id | bigint | PK |  |
| name | varchar(120) | NOT NULL |  |
| email | varchar(190) | UNIQUE NOT NULL | PII |
| email_verified_at | timestamp | NULL |  |
| password | varchar(255) | NULL | hash; NULL bila hanya Google |
| role | enum('user','curator','admin') | DEFAULT 'user' |  |
| locale | enum('id','en') | DEFAULT 'id' |  |
| remember_token | varchar(100) | NULL |  |
| timestamps |  |  |  |

## social_accounts  (F-19)
| Kolom | Tipe | Constraint | Catatan |
|---|---|---|---|
| id | bigint | PK |  |
| user_id | bigint | FK users CASCADE |  |
| provider | varchar(30) | NOT NULL | google |
| provider_id | varchar(190) | NOT NULL | PII |
| timestamps |  |  | UNIQUE(provider, provider_id) |

## branches  (F-01)
| Kolom | Tipe | Constraint | Catatan |
|---|---|---|---|
| id | bigint | PK |  |
| slug | varchar(80) | UNIQUE |  |
| name | json {id,en} | NOT NULL |  |
| weight | decimal(4,2) | DEFAULT 1 | bobot rumpun di komponen R Indeks ToE; 0 = tidak dihitung |
| sort_order | smallint | DEFAULT 0 |  |

## theories  (F-01)
| Kolom | Tipe | Constraint | Catatan |
|---|---|---|---|
| id | bigint | PK |  |
| branch_id | bigint | FK branches RESTRICT |  |
| slug | varchar(120) | UNIQUE |  |
| name | json {id,en} | NOT NULL |  |
| summary | json {id,en} | NOT NULL |  |
| problem | json {id,en} | NULL | masalah yang dipecahkan |
| idea | json {id,en} | NULL | ide inti |
| postulates | json {id,en} | NULL |  |
| gap | json {id,en} | NULL | lubang tersisa |
| year_label | varchar(60) | NULL | teks tampil, mis. "1907–1915" |
| year_sort | smallint | NULL, INDEX | tahun untuk garis waktu; negatif = SM |
| category | enum('math','classical','old_quantum','core','extension') | NOT NULL | warna simpul |
| pillar | enum('gr','qm','shared') | NULL, INDEX | lajur head to head |
| evidence_status | enum('established','partial','speculative','refuted') | DEFAULT 'established' |  |
| is_candidate | boolean | DEFAULT false | true ⇒ evidence_status=speculative |
| is_framework_root | boolean | DEFAULT false | kerangka mandiri yang disengaja (mis. RU, Model Standar); dipakai indikator keterhubungan |
| map_col | smallint | NULL | tata letak preset peta |
| map_row | smallint | NULL |  |
| image_media_id | bigint | FK media SET NULL, NULL | gambar teori berlisensi (Mode Pembaruan, keputusan pemilik 2026-12-17); NULL ⇒ kartu tanpa gambar. Dipilih admin di form teori atau dipasang `unifisika:theory-images` (`--timpa` hanya mengganti gambar asal paket; media lama yang tak lagi dipakai dihapus); tidak lewat impor/usulan. Pasang/lepas menulis revisi saja (klaim isi tetap) |
| timestamps, deleted_at |  |  | soft delete |

## relations  (F-02)
| Kolom | Tipe | Constraint | Catatan |
|---|---|---|---|
| id | bigint | PK |  |
| from_theory_id | bigint | FK theories CASCADE |  |
| to_theory_id | bigint | FK theories CASCADE |  |
| type | enum('inherits','math_prerequisite','challenges','limit_of','unifies','conflicts_with') | NOT NULL | limit_of: to = limit dari from; unifies: from disatukan ke to |
| label | json {id,en} | NULL | apa yang diwariskan |
| basis | enum('author_claim','independent','experimental') | NULL | hanya untuk limit_of; NULL diperlakukan author_claim |
| timestamps |  |  | UNIQUE(from, to, type); CHECK from≠to |

## people  (F-04; profil diperluas 2026-12-13, Mode Pembaruan)
| Kolom | Tipe | Constraint | Catatan |
|---|---|---|---|
| id | bigint | PK |  |
| slug | varchar(120) | UNIQUE |  |
| name | varchar(160) | NOT NULL | tidak diterjemahkan |
| full_name | varchar(200) | NULL | nama lengkap; tidak diterjemahkan |
| born_year | smallint | NULL | = tahun `birth_date` bila keduanya terisi |
| died_year | smallint | NULL | = tahun `death_date` bila keduanya terisi |
| birth_date | date | NULL | wafat tidak boleh sebelum lahir |
| death_date | date | NULL |  |
| birth_place | varchar(160) | NULL | tidak diterjemahkan |
| country | varchar(80) | NULL |  |
| bio | json {id,en} | NULL |  |
| fields | json {id,en} | NULL | bidang riset |
| contributions | json {id,en} | NULL | kontribusi utama |
| affiliations | json [string] | NULL | institusi; ≤30 butir, butir ≤300 karakter (sama untuk tiga kolom daftar berikut) |
| education | json [string] | NULL | mis. "PhD, <institusi>, <tahun>" |
| doctoral_advisors | json [string] | NULL |  |
| awards | json [string] | NULL | nama penghargaan (tahun) |
| website_url | varchar(500) | NULL | http/https |
| wikidata_qid | varchar(20) | NULL | `Q` + angka |
| photo_media_id | bigint | FK media SET NULL | NULL ⇒ tampil inisial |
| timestamps |  |  |  |

## theory_person  (F-04)
| Kolom | Tipe | Constraint | Catatan |
|---|---|---|---|
| theory_id | bigint | FK CASCADE |  |
| person_id | bigint | FK CASCADE |  |
| role | enum('founder','contributor','tester','critic') | DEFAULT 'founder' |  |
| sort_order | smallint | DEFAULT 0 | PK(theory_id, person_id) |

## media  (F-04)
Dipakai foto tokoh (`people.photo_media_id`) dan gambar teori (`theories.image_media_id`); hapus media melepas keduanya dengan satu revisi per baris.

| Kolom | Tipe | Constraint | Catatan |
|---|---|---|---|
| id | bigint | PK |  |
| path | varchar(255) | NOT NULL | disk public |
| mime | varchar(60) | NOT NULL | jpeg/png/webp |
| width | int |  |  |
| height | int |  |  |
| license | varchar(80) | NOT NULL | mis. Public domain, CC BY-SA 4.0 |
| attribution | varchar(255) | NOT NULL |  |
| source_url | varchar(500) | NOT NULL |  |
| uploaded_by | bigint | FK users SET NULL |  |
| timestamps |  |  |  |

## equations  (F-01)
| Kolom | Tipe | Constraint | Catatan |
|---|---|---|---|
| id | bigint | PK |  |
| theory_id | bigint | FK CASCADE |  |
| name | json {id,en} | NULL |  |
| latex | text | NOT NULL | dirender KaTeX |
| note | json {id,en} | NULL |  |
| sort_order | smallint | DEFAULT 0 |  |

## variables  (F-07)
| Kolom | Tipe | Constraint | Catatan |
|---|---|---|---|
| id | bigint | PK |  |
| slug | varchar(60) | UNIQUE, collation utf8mb4_bin | identitas variabel; peka huruf besar-kecil (`G` ≠ `g`, 10 pasang di seed) |
| symbol | varchar(40) | NOT NULL | boleh sama antar variabel |
| name | json {id,en} | NOT NULL |  |
| unit | varchar(80) | NOT NULL | satuan SI |
| dimension | varchar(60) | NOT NULL |  |
| value | varchar(120) | NULL | untuk konstanta |
| kind | enum('constant','quantity','tensor','operator','dimensionless') | NOT NULL |  |
| is_generic | boolean | DEFAULT false |  |
| evolution | json {id,en} | NULL | perubahan makna antarteori |
| timestamps |  |  |  |

## theory_variable  (F-07)
| Kolom | Tipe | Constraint | Catatan |
|---|---|---|---|
| theory_id | bigint | FK CASCADE |  |
| variable_id | bigint | FK CASCADE |  |
| note | json {id,en} | NULL | peran di teori ini |
| sort_order | smallint | DEFAULT 0 | PK(theory_id, variable_id) |

## experiments  (F-01)
| Kolom | Tipe | Constraint | Catatan |
|---|---|---|---|
| id | bigint | PK |  |
| slug | varchar(120) | UNIQUE |  |
| name | json {id,en} | NOT NULL |  |
| summary | json {id,en} | NULL |  |
| result | json {id,en} | NULL |  |
| precision | varchar(120) | NULL |  |
| year_label | varchar(60) | NULL |  |
| year_sort | smallint | NULL, INDEX |  |
| pillar | enum('gr','qm','shared') | NULL |  |
| map_col | smallint | NULL |  |
| map_row | smallint | NULL |  |
| timestamps |  |  |  |

## experiment_theory  (F-01)
| Kolom | Tipe | Constraint | Catatan |
|---|---|---|---|
| experiment_id | bigint | FK CASCADE |  |
| theory_id | bigint | FK CASCADE |  |
| outcome | enum('tests','refutes','motivates','enabled_by') | NOT NULL | tests: menguji teori; motivates: memicu lahirnya teori |
| label | json {id,en} | NULL | PK(experiment_id, theory_id, outcome) |

## regimes  (F-10)
| Kolom | Tipe | Constraint | Catatan |
|---|---|---|---|
| id | bigint | PK |  |
| theory_id | bigint | FK CASCADE |  |
| axis | enum('length_m','energy_ev','speed_c','gravity_phi') | NOT NULL |  |
| min_exp | decimal(6,2) | NOT NULL | log10 batas bawah |
| max_exp | decimal(6,2) | NOT NULL | log10 batas atas; CHECK max≥min |
| tested | boolean | NOT NULL | false = ekstrapolasi |
| fuzzy | boolean | DEFAULT true | batas digambar kabur |
| note | json {id,en} | NULL |  |

## open_problems  (F-11)
| Kolom | Tipe | Constraint | Catatan |
|---|---|---|---|
| id | bigint | PK |  |
| slug | varchar(120) | UNIQUE |  |
| name | json {id,en} | NOT NULL |  |
| description | json {id,en} | NOT NULL |  |
| severity | enum('low','medium','high') | DEFAULT 'medium' |  |
| status | enum('open','partly_resolved','resolved') | DEFAULT 'open' |  |
| map_col | smallint | NULL |  |
| map_row | smallint | NULL |  |
| timestamps |  |  |  |

## problem_theory  (F-11)
| Kolom | Tipe | Constraint | Catatan |
|---|---|---|---|
| problem_id | bigint | FK open_problems CASCADE |  |
| theory_id | bigint | FK CASCADE |  |
| role | enum('involves','addresses') | DEFAULT 'involves' | addresses: kandidat mengklaim menjawab |
| label | json {id,en} | NULL | PK(problem_id, theory_id, role) |

## criteria  (F-13)
| Kolom | Tipe | Constraint | Catatan |
|---|---|---|---|
| id | bigint | PK |  |
| code | varchar(10) | UNIQUE | S01…S13 |
| name | json {id,en} | NOT NULL |  |
| layer | tinyint | NOT NULL | 2 atau 3 |
| scale | enum('evidence','fraction','binary') | DEFAULT 'evidence' | fraction: achievement boleh pecahan |
| open_problem_id | bigint | FK open_problems SET NULL | tautan ke masalah terbuka terkait |
| sort_order | smallint |  |  |

## candidate_scores  (F-13)
| Kolom | Tipe | Constraint | Catatan |
|---|---|---|---|
| id | bigint | PK |  |
| theory_id | bigint | FK CASCADE | teori apa pun (kandidat maupun mapan) |
| criterion_id | bigint | FK CASCADE |  |
| achievement | decimal(3,2) | DEFAULT 1, CHECK 0–1 | skala fraction: pecahan; lainnya 0 atau 1 |
| basis | enum('author_claim','independent','experimental') | DEFAULT 'author_claim' | independent dan experimental wajib source_id |
| source_id | bigint | FK sources SET NULL |  |
| note | json {id,en} | NULL |  |
| timestamps |  |  | UNIQUE(theory_id, criterion_id) |

## sources  (F-21)
| Kolom | Tipe | Constraint | Catatan |
|---|---|---|---|
| id | bigint | PK |  |
| title | varchar(300) | NOT NULL |  |
| authors | varchar(300) | NULL |  |
| year | smallint | NULL |  |
| url | varchar(500) | NULL |  |
| kind | enum('paper','book','web','other') | DEFAULT 'web' |  |
| timestamps |  |  |  |

## claims  (F-21)
| Kolom | Tipe | Constraint | Catatan |
|---|---|---|---|
| id | bigint | PK |  |
| subject_type | varchar(40) | NOT NULL | morph: theory, person, variable, experiment, open_problem, relation, candidate_score, regime |
| subject_id | bigint | NOT NULL |  |
| field | varchar(60) | NOT NULL | nama kolom; `*` = seluruh baris |
| locale | enum('id','en') | NULL | NULL untuk kolom tak-terjemah |
| origin | enum('ai','web','admin','user') | NOT NULL |  |
| confidence | enum('low','medium','high') | DEFAULT 'medium' |  |
| review_status | enum('unverified','sourced','verified') | DEFAULT 'unverified' | verified wajib source_id |
| source_id | bigint | FK sources SET NULL |  |
| reviewed_by | bigint | FK users SET NULL |  |
| reviewed_at | timestamp | NULL |  |
| timestamps |  |  | UNIQUE(subject_type, subject_id, field, locale) |

## revisions  (F-21)
| Kolom | Tipe | Constraint | Catatan |
|---|---|---|---|
| id | bigint | PK |  |
| subject_type | varchar(40) | NOT NULL |  |
| subject_id | bigint | NOT NULL | INDEX(subject_type, subject_id) |
| user_id | bigint | FK users SET NULL |  |
| proposal_id | bigint | FK proposals SET NULL |  |
| before | json | NULL | NULL = create |
| after | json | NULL | NULL = delete |
| created_at | timestamp |  |  |

## proposals  (F-17)
| Kolom | Tipe | Constraint | Catatan |
|---|---|---|---|
| id | bigint | PK |  |
| batch_id | bigint | FK intake_batches SET NULL |  |
| user_id | bigint | FK users SET NULL | pengusul |
| action | enum('create','update','delete') | NOT NULL |  |
| subject_type | varchar(40) | NOT NULL |  |
| subject_id | bigint | NULL | NULL untuk create |
| payload | json | NOT NULL | bentuk sesuai unifisika.import.v1 |
| source_refs | json | NULL | daftar {title,url}; impor JSON F-16 mengisinya dari `source_url` + `source_urls_extra` baris (title = host; ditambahkan 2026-12-12), batch AI tidak |
| status | enum('pending','approved','rejected') | DEFAULT 'pending', INDEX |  |
| reviewer_id | bigint | FK users SET NULL |  |
| review_note | varchar(500) | NULL | wajib saat rejected |
| reviewed_at | timestamp | NULL |  |
| timestamps |  |  |  |

## intake_batches  (F-15)
| Kolom | Tipe | Constraint | Catatan |
|---|---|---|---|
| id | bigint | PK |  |
| type | enum('ai','json') | NOT NULL |  |
| user_id | bigint | FK users SET NULL | admin pemicu |
| provider | varchar(40) | NULL | driver LLM |
| model | varchar(80) | NULL |  |
| scope | json | NULL | rumpun/target yang diminta |
| status | enum('queued','running','done','failed') | DEFAULT 'queued' |  |
| stats | json | NULL | jumlah diterima/ditolak validator |
| error | text | NULL |  |
| timestamps |  |  |  |

## Aturan integritas di luar constraint DB (ditegakkan Service + tes)
1. `claims.review_status='verified'` ⇒ `source_id` NOT NULL.
2. `candidate_scores.basis` ∈ {independent, experimental} ⇒ `source_id` NOT NULL. `relations.basis` ∈ {independent, experimental} ⇒ relasi itu punya klaim `verified`.
3. `theories.is_candidate=true` ⇒ `evidence_status='speculative'`.
4. Kolom `json {id,en}`: kunci `id` tidak boleh kosong; kunci lain selain `id`,`en` ditolak.
5. `proposals.status='rejected'` ⇒ `review_note` terisi.
6. Hapus teori = soft delete; relasi dan pivot tidak ikut terhapus fisik sampai `forceDelete` (gerbang manusia, docs/22_CHANGE_POLICY.md).
7. `relations.basis` hanya boleh terisi bila `type='limit_of'`.
8. `candidate_scores.achievement` pecahan hanya bila `criteria.scale='fraction'`.

## Seed tetap
- `branches` (13): relativitas-umum, mekanika-kuantum, mekanika-klasik, termodinamika-statistik, elektromagnetik-optik, relativitas-khusus, medan-kuantum-model-standar, atom-nuklir-partikel, zat-mampat, kosmologi-astrofisika, kandidat-penyatuan, matematika-penopang, teori-terbantah.
- `branches.weight`: 0 untuk matematika-penopang, kandidat-penyatuan, teori-terbantah; 1 untuk sepuluh rumpun lain.
- `criteria` (13). Lapis 2: S01 singularitas · S02 entropi lubang hitam dan paradoks informasi · S03 ruang-waktu skala Planck dan masalah waktu · S04 nilai konstanta kosmologi · S05 materi gelap · S06 asimetri materi–antimateri · S07 massa neutrino. Lapis 3: S08 tanpa parameter bebas (scale fraction: bagian konstanta yang dihitung) · S09 unik · S10 kondisi awal alam semesta · S11 masalah pengukuran · S12 jumlah dimensi ruang · S13 gravitasi dikuantisasi (scale binary). Bobot tiap syarat bukan kolom: lihat profil di docs/06_BUSINESS_PROCESS.md.
- Reproduksi RU dan Model Standar tidak menjadi baris `criteria`: ia dicatat sebagai relasi `limit_of` ber-`basis` dari kandidat ke teori mapan.
- Isi awal: `database/seed/peta-awal.json` (format `unifisika.import.v1`).

## Format `unifisika.import.v1`
Objek dengan kunci: `schema`, `theories[]`, `experiments[]`, `open_problems[]`, `people[]`, `variables[]`, `theory_variables[]`, `relations[]`, `experiment_theory[]`, `problem_theory[]`, `theory_person[]`, `regimes[]`, `sources[]`. Rujukan antarbaris memakai `slug`, bukan id. Kolom tiap baris = nama kolom tabelnya. Contoh hidup: berkas seed.

`people[]` (didukung sejak 2026-12-13, Mode Pembaruan): kolom = kolom tabel `people` kecuali `photo_media_id`; kunci baris = `slug`. Foto tidak lewat impor (dipilih di form tokoh dari Admin › Media dengan lisensi dan atribusi). Sahkan usulan tokoh menulis klaim tokoh (`subject_type='person'`). Ekspor menyertakan tokoh tanpa foto. Kunci `sources[]` tetap ditolak.

`theory_person[]` (didukung sejak 2026-12-16, Mode Pembaruan): kolom `theory` (slug teori), `person` (slug tokoh), `role` (DEFAULT `founder`), `sort_order`. Kunci baris = (`theory`, `person`), sama dengan PK tabelnya: baris berkunci sama dengan isi basis data menjadi koreksi peran/urutan. Tautan tidak punya klaim (seperti pivot lain); sahkan menulis baris pivot dan revisi tokohnya (snapshot tokoh memuat tautan teorinya) yang merujuk usulan. Tokoh atau teori yang dirujuk boleh berada di berkas yang sama; usulan tautannya baru bisa disahkan setelah keduanya ada. Ekspor menyertakan tautan tokoh ke teori yang tidak terhapus.

`regimes[]` (F-10, ditambahkan 2026-12-11): kolom `theory` (slug teori), `axis`, `min_exp`, `max_exp`, `tested`, `fuzzy`, `note`. Kunci baris = (`theory`, `axis`, `tested`): lewat format ini satu teori punya paling banyak satu wilayah teruji dan satu wilayah ekstrapolasi per sumbu; baris berkunci sama dengan isi basis data menjadi koreksi. Tiap rezim punya klaim seluruh baris sendiri (`claims.subject_type='regime'`, ditambahkan 2026-12-12): sahkan usulan rezim menulis klaim rezim itu, bukan klaim teorinya; form teori admin memberi status tinjauan dan sumber per baris rezim. Rezim tanpa klaim dibaca `unverified`. Riwayat rezim dicatat sebagai revisi teorinya (snapshot teori memuat rezim beserta klaimnya).

## Data sensitif
`users.email`, `users.password`, `social_accounts.provider_id`. Aturan: docs/21_SECURITY_RULES.md.
