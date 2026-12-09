-- Import ke database yang SAMA dengan project-satu (phpMyAdmin > Import).
-- Tabel memakai awalan bem_ agar TIDAK bentrok dengan tabel tb_ milik PojokLogika.

CREATE TABLE IF NOT EXISTS bem_role (
    id_role INT AUTO_INCREMENT PRIMARY KEY,
    nama_role VARCHAR(50) NOT NULL UNIQUE
);

CREATE TABLE IF NOT EXISTS bem_user (
    id_user INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(80) NOT NULL UNIQUE,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    id_role INT NOT NULL DEFAULT 3,
    is_approved TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY(id_role) REFERENCES bem_role(id_role)
);

CREATE TABLE IF NOT EXISTS bem_term (
    id_term INT AUTO_INCREMENT PRIMARY KEY,
    nama_term VARCHAR(120) NOT NULL,
    slug VARCHAR(140) NOT NULL UNIQUE,
    tipe ENUM('kategori','tag') NOT NULL DEFAULT 'kategori',
    deskripsi TEXT NULL,
    gambar VARCHAR(255) NULL,
    parent_id INT NULL,
    urutan INT NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS bem_post (
    id_post INT AUTO_INCREMENT PRIMARY KEY,
    judul VARCHAR(220) NOT NULL,
    slug VARCHAR(240) NOT NULL UNIQUE,
    konten LONGTEXT NOT NULL,
    excerpt TEXT NULL,
    gambar VARCHAR(255) NULL,
    type_post VARCHAR(30) NOT NULL DEFAULT 'berita',
    status ENUM('draft','pending','published') NOT NULL DEFAULT 'draft',
    views INT NOT NULL DEFAULT 0,
    id_user INT NULL,
    published_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY(id_user) REFERENCES bem_user(id_user) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS bem_term_relation (
    id_post INT NOT NULL,
    id_term INT NOT NULL,
    PRIMARY KEY(id_post,id_term),
    FOREIGN KEY(id_post) REFERENCES bem_post(id_post) ON DELETE CASCADE,
    FOREIGN KEY(id_term) REFERENCES bem_term(id_term) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS bem_media (
    id_media INT AUTO_INCREMENT PRIMARY KEY,
    id_user INT NULL,
    nama_file VARCHAR(255) NOT NULL,
    nama_asli VARCHAR(255) NULL,
    path VARCHAR(255) NULL,
    tipe_file VARCHAR(100) NULL,
    ukuran INT NULL,
    dimensi VARCHAR(50) NULL,
    alt_text VARCHAR(255) NULL,
    deskripsi TEXT NULL,
    digunakan_di VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY(id_user) REFERENCES bem_user(id_user) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS bem_komentar (
    id_komentar INT AUTO_INCREMENT PRIMARY KEY,
    id_post INT NOT NULL,
    id_user INT NULL,
    nama VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL,
    website VARCHAR(255) NULL,
    konten TEXT NOT NULL,
    parent_id INT NULL,
    status ENUM('pending','approved','spam') NOT NULL DEFAULT 'pending',
    ip_address VARCHAR(45) NULL,
    user_agent TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY(id_post) REFERENCES bem_post(id_post) ON DELETE CASCADE,
    FOREIGN KEY(id_user) REFERENCES bem_user(id_user) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS bem_post_statistik (
    id_statistik INT AUTO_INCREMENT PRIMARY KEY,
    id_post INT NOT NULL,
    tanggal DATE NOT NULL,
    views INT NOT NULL DEFAULT 0,
    UNIQUE KEY uniq_post_date(id_post,tanggal),
    FOREIGN KEY(id_post) REFERENCES bem_post(id_post) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS bem_agenda (
    id_agenda INT AUTO_INCREMENT PRIMARY KEY,
    judul VARCHAR(200) NOT NULL,
    jenis VARCHAR(40) NOT NULL DEFAULT 'Kegiatan',
    tanggal_mulai DATE NOT NULL,
    tanggal_selesai DATE NULL,
    waktu VARCHAR(60) NULL,
    lokasi VARCHAR(200) NULL,
    deskripsi TEXT NULL,
    tujuan TEXT NULL,
    poster VARCHAR(255) NULL,
    status ENUM('draft','tayang') NOT NULL DEFAULT 'tayang',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_agenda_status_tanggal (status, tanggal_mulai),
    INDEX idx_agenda_jenis (jenis)
);

INSERT IGNORE INTO bem_role (id_role, nama_role) VALUES
    (1, 'admin'),
    (2, 'editor'),
    (3, 'kontributor');

INSERT IGNORE INTO bem_term (nama_term, slug, tipe, urutan) VALUES
    ('Berita', 'berita', 'kategori', 1),
    ('Artikel & Opini', 'artikel', 'kategori', 2),
    ('Advokasi', 'advokasi', 'kategori', 3),
    ('Kegiatan', 'kegiatan', 'kategori', 4);

-- Buat akun admin melalui admin/register.php atau masukkan password_hash() hasil PHP, jangan gunakan password plaintext.
