# Panduan Migrasi Pangkalan Data HR STRIDE

Jalankan fail SQL mengikut urutan nombor dari `001` hingga `017` ke atas pangkalan data `hr_stride`:

1. `001_create_staff_retirement.sql` — Cipta jadual rujukan `ref_jenis_rekod_persaraan` dan jadual `staff_retirement`.
2. `002_create_vacancy_positions.sql` — Versi awal jadual `vacancy_positions` (digantikan oleh migrasi `004` dan `005`).
3. `003_add_vacancy_action_note.sql` — Tambah kolum `tindakan` dan `catatan` pada `vacancy_positions`.
4. `004_add_retirement_and_position_tables.sql` — Cipta jadual rujukan (`jawatan_sspa`, `gred`, `schemes`, `cawangan`, `bahagian`, `unit`, `lokasi_penempatan`), jadual `staff_service`, `staff_placement`, `positions`, dan `position_establishments`, serta pindahkan data lama daripada `vacancy_positions`.
5. `005_remove_legacy_vacancy_positions.sql` — Buang jadual lama `vacancy_positions` selepas data dipindahkan pada langkah `004`.
6. `006_create_bulan_lookup.sql` — Cipta jadual rujukan nama bulan Bahasa Melayu (`bulan`).
7. `007_create_report_filter_options.sql` — Cipta dan isi pilihan jenis laporan yang digunakan oleh dropdown modul Laporan.
8. `008_add_vacancy_location.sql` — Tambah hubungan lokasi penempatan pada rekod perjawatan supaya jumlah boleh ditapis mengikut lokasi.
9. `009_seed_vacancy_locations.sql` — Aktifkan tiga lokasi STRIDE yang digunakan dalam dropdown kekosongan jawatan.
10. `010_create_staff_service_changes.sql` — Cipta jenis dan jadual sejarah perubahan perkhidmatan pekerja.
11. `011_update_retirement_record_types.sql` — Tambah Persaraan Wajib dan Persaraan Pilihan, kemas kini rekod yang sepadan, dan nyahaktifkan jenis umum Persaraan.
12. `012_add_retirement_date.sql` — Tambah tarikh persaraan khusus tanpa mengelirukannya dengan tarikh tamat kontrak.
13. `013_create_kategori_pegawai.sql` — Cipta jadual rujukan kategori pegawai (`kategori_pegawai`).
14. `014_create_staff_basic_lookups.sql` — Cipta jadual rujukan asas pekerja (`gelaran`, `bangsa`, `agama`, `jantina`, `status_perkahwinan`).
15. `015_seed_default_permissions.sql` — Isi senarai kebenaran asas modul dan berikan kepada peranan Admin (`role_id = 1`).
16. `016_complete_reports_promotion.sql` — Cipta jadual `kategori_perjawatan` dan `staff_promotion_history` serta kemas kini label pilihan penapis kenaikan pangkat pada modul Laporan.
17. `017_create_settings_and_audit_tables.sql` — Cipta jadual `audit_logs` untuk Sejarah Audit Trail dan jadual `system_settings` berserta nilai lalai Tetapan Sistem.
