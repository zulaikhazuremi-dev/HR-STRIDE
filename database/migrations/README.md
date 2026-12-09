# Panduan Migrasi Pangkalan Data HR STRIDE

Jalankan fail SQL mengikut urutan nombor dari `001` hingga `006` ke atas pangkalan data `hr_stride`:

1. `001_create_staff_retirement.sql` — Cipta jadual rujukan `ref_jenis_rekod_persaraan` dan jadual `staff_retirement`.
2. `002_create_vacancy_positions.sql` — Versi awal jadual `vacancy_positions` (digantikan oleh migrasi `004` dan `005`).
3. `003_add_vacancy_action_note.sql` — Tambah kolum `tindakan` dan `catatan` pada `vacancy_positions`.
4. `004_add_retirement_and_position_tables.sql` — Cipta jadual rujukan (`jawatan_sspa`, `gred`, `schemes`, `cawangan`, `bahagian`, `unit`, `lokasi_penempatan`), jadual `staff_service`, `staff_placement`, `positions`, dan `position_establishments`, serta pindahkan data lama daripada `vacancy_positions`.
5. `005_remove_legacy_vacancy_positions.sql` — Buang jadual lama `vacancy_positions` selepas data dipindahkan pada langkah `004`.
6. `006_create_bulan_lookup.sql` — Cipta jadual rujukan nama bulan Bahasa Melayu (`bulan`).
