-- Tambahkan/perbarui anggota Kabinet Satu Arah 2026/2027 tanpa mengubah skema.
-- Aman dijalankan ulang: anggota dicocokkan berdasarkan nama dan periode.
DROP TEMPORARY TABLE IF EXISTS bem_kabinet_2026_2027;
CREATE TEMPORARY TABLE bem_kabinet_2026_2027 (
    nama VARCHAR(120) NOT NULL PRIMARY KEY,
    jabatan VARCHAR(120) NOT NULL,
    divisi VARCHAR(120) NOT NULL,
    urutan INT NOT NULL
) ENGINE=MEMORY DEFAULT CHARSET=utf8mb4;

INSERT INTO bem_kabinet_2026_2027 (nama, jabatan, divisi, urutan) VALUES
    ('Hafid Nurdin', 'Presiden Mahasiswa', 'Pimpinan', 1),
    ('Junita Sari Ismail', 'Wakil Presiden Mahasiswa', 'Pimpinan', 2),
    ('Hanim Latifaturrohmah', 'Sekretaris Jenderal', 'Sekretariat dan Keuangan', 3),
    ('Anisah Rosyadah', 'Wakil Sekretaris Jenderal', 'Sekretariat dan Keuangan', 4),
    ('Nisfi Tia Widyaningsih', 'Menteri Keuangan', 'Sekretariat dan Keuangan', 5),
    ('Almar’atul Luklu’ul Jannah', 'Wakil Menteri Keuangan', 'Sekretariat dan Keuangan', 6),
    ('Yahya Zarkasi Nur', 'Menteri', 'Kementerian Dalam Negeri', 7),
    ('M. Haedar Zulkarnaen', 'Wakil Menteri', 'Kementerian Dalam Negeri', 8),
    ('Ahmad Lathif Aditya', 'Staf', 'Kementerian Dalam Negeri', 9),
    ('Miftahqul Mauliddia Rokhmawati', 'Staf', 'Kementerian Dalam Negeri', 10),
    ('Dinda Ayu Angelica P.', 'Staf', 'Kementerian Dalam Negeri', 11),
    ('Julia Harum S.', 'Staf', 'Kementerian Dalam Negeri', 12),
    ('Heru Febriansa', 'Staf', 'Kementerian Dalam Negeri', 13),
    ('Illiyun', 'Menteri', 'Kementerian Luar Negeri', 14),
    ('Alingga Damar Alam', 'Wakil Menteri', 'Kementerian Luar Negeri', 15),
    ('Ahmad Fathikhul Malik Ibrahim', 'Staf', 'Kementerian Luar Negeri', 16),
    ('Ahmad Rizki Kurniawan', 'Staf', 'Kementerian Luar Negeri', 17),
    ('Silvi Lailatul Nur Janah', 'Menteri', 'Kementerian Pengembangan Sumber Daya Mahasiswa', 18),
    ('Sahara Patricia Caldera', 'Wakil Menteri', 'Kementerian Pengembangan Sumber Daya Mahasiswa', 19),
    ('M. Alief Nashrulloh', 'Staf', 'Kementerian Pengembangan Sumber Daya Mahasiswa', 20),
    ('M. Gilang Najdan Tsalats', 'Staf', 'Kementerian Pengembangan Sumber Daya Mahasiswa', 21),
    ('Hana Naira', 'Staf', 'Kementerian Pengembangan Sumber Daya Mahasiswa', 22),
    ('Yazidatul Fitrotus Zahida', 'Staf', 'Kementerian Pengembangan Sumber Daya Mahasiswa', 23),
    ('Nurika Yulanda Selilya', 'Staf', 'Kementerian Pengembangan Sumber Daya Mahasiswa', 24),
    ('Bintang Aulia Ahmad', 'Menteri', 'Kementerian Keagamaan', 25),
    ('Laksono Dwi Saputra', 'Wakil Menteri', 'Kementerian Keagamaan', 26),
    ('Jussy Alifiana Junaidy', 'Staf', 'Kementerian Keagamaan', 27),
    ('Khariz Mubarok', 'Staf', 'Kementerian Keagamaan', 28),
    ('Choirunnisa Tiberyal', 'Staf', 'Kementerian Keagamaan', 29),
    ('Almas Nurul Jannah', 'Menteri', 'Kementerian Riset dan Keilmuan', 30),
    ('Yasfina Qurrota A''yun', 'Wakil Menteri', 'Kementerian Riset dan Keilmuan', 31),
    ('Fitri Oktavia Rahmadani', 'Staf', 'Kementerian Riset dan Keilmuan', 32),
    ('Yuanda Sri Mulyani', 'Staf', 'Kementerian Riset dan Keilmuan', 33),
    ('Dwy Mei Permatasari', 'Staf', 'Kementerian Riset dan Keilmuan', 34),
    ('Achmad Rryan Dwi Saputra', 'Menteri', 'Kementerian Pemuda dan Olahraga', 35),
    ('Rafi Rahadiantama', 'Wakil Menteri', 'Kementerian Pemuda dan Olahraga', 36),
    ('M. Amiruddin N.', 'Staf', 'Kementerian Pemuda dan Olahraga', 37),
    ('Arinda Dwi Cahyani', 'Staf', 'Kementerian Pemuda dan Olahraga', 38),
    ('Muhammad Sulton Hidayahtullah', 'Staf', 'Kementerian Pemuda dan Olahraga', 39),
    ('Shofi Lafina Mahardini', 'Staf', 'Kementerian Pemuda dan Olahraga', 40),
    ('Nisa Widya Zulistian', 'Menteri', 'Kementerian Komunikasi dan Informasi', 41),
    ('Muhammad Yusril Arifiansyah', 'Wakil Menteri', 'Kementerian Komunikasi dan Informasi', 42),
    ('Rio Ahmad Nugroho', 'Staf', 'Kementerian Komunikasi dan Informasi', 43),
    ('Majlus Ashshof Firdaus Nuzulla', 'Staf', 'Kementerian Komunikasi dan Informasi', 44),
    ('Putri Andina', 'Staf', 'Kementerian Komunikasi dan Informasi', 45),
    ('Habib Ramadhan', 'Staf', 'Kementerian Komunikasi dan Informasi', 46),
    ('Nova ''Aisyatun Najwah', 'Staf', 'Kementerian Komunikasi dan Informasi', 47),
    ('Ammar Al Ghazy', 'Staf', 'Kementerian Komunikasi dan Informasi', 48),
    ('Vina Indriani', 'Menteri', 'Kementerian Sosial dan Politik', 49),
    ('Muhammad Fathur Rozi', 'Wakil Menteri', 'Kementerian Sosial dan Politik', 50),
    ('Muhammad Ilham Yuwaffi', 'Staf', 'Kementerian Sosial dan Politik', 51),
    ('M. Syarifuddin Damar Aditya', 'Staf', 'Kementerian Sosial dan Politik', 52),
    ('Sri Mulyani', 'Staf', 'Kementerian Sosial dan Politik', 53),
    ('Muhammad Daffa Alifiansyah', 'Staf', 'Kementerian Sosial dan Politik', 54),
    ('Richie Sambora Firmansyah', 'Staf', 'Kementerian Sosial dan Politik', 55),
    ('Rahma Putri Kirana', 'Menteri', 'Kementerian Pemberdayaan Perempuan', 56),
    ('Firyal Fasihah', 'Wakil Menteri', 'Kementerian Pemberdayaan Perempuan', 57),
    ('Nungki Latifah Hanum', 'Staf', 'Kementerian Pemberdayaan Perempuan', 58),
    ('Farah Nabilatur Rohmah', 'Staf', 'Kementerian Pemberdayaan Perempuan', 59),
    ('Salwa Salsabilla Rifdatul Habiba', 'Staf', 'Kementerian Pemberdayaan Perempuan', 60);

START TRANSACTION;

UPDATE bem_anggota AS a
INNER JOIN bem_kabinet_2026_2027 AS t
    ON t.nama = a.nama
SET a.jabatan = t.jabatan,
    a.divisi = t.divisi,
    a.urutan = t.urutan,
    a.is_active = 1
WHERE a.periode = '2026/2027';

INSERT INTO bem_anggota (
    nama, jabatan, divisi, periode, foto, instagram, urutan, tampil_beranda, is_active
)
SELECT t.nama, t.jabatan, t.divisi, '2026/2027', NULL, NULL, t.urutan, 0, 1
FROM bem_kabinet_2026_2027 AS t
WHERE NOT EXISTS (
    SELECT 1
    FROM bem_anggota AS a
    WHERE a.nama = t.nama AND a.periode = '2026/2027'
);

COMMIT;
DROP TEMPORARY TABLE bem_kabinet_2026_2027;
