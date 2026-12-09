-- Jalankan satu kali pada database lama yang sudah memiliki bem_agenda.
-- Abaikan migrasi ini bila kolom tujuan sudah tersedia atau schema.sql baru telah diimpor.
ALTER TABLE bem_agenda ADD COLUMN tujuan TEXT NULL AFTER deskripsi;
