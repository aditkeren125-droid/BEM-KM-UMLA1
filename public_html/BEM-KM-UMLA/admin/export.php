<?php
// admin/export.php
// Ekspor data ke Excel (.xlsx).
// Contoh: export.php?jenis=aspirasi&status=baru&dari=2026-01-01
// Jenis yang tersedia: aspirasi, artikel, komentar, agenda, anggota, user, log

require_once '_lib.php';
require_once __DIR__ . '/../xlsx_writer.php';

const EXPORT_MAKS_BARIS = 20000;

// jenis => role yang boleh mengunduh
$izin = [
    'aspirasi' => ['admin', 'editor'],
    'artikel'  => ['admin', 'editor'],
    'komentar' => ['admin', 'editor'],
    'agenda'   => ['admin', 'editor'],
    'anggota'  => ['admin'],
    'user'     => ['admin'],
    'log'      => ['admin'],
];

$jenis = (string) ($_GET['jenis'] ?? '');
if (!isset($izin[$jenis])) {
    http_response_code(404);
    exit('Jenis ekspor tidak dikenal.');
}

$me   = admin_gate($izin[$jenis]);
$xlsx = new SimpleXlsx();
$stamp = date('Ymd_His');
$jumlahBaris = 0;

// Format tanggal-waktu ISO ringkas supaya mudah diurutkan di Excel
$dt = function ($v): string {
    return $v ? date('Y-m-d H:i', strtotime((string) $v)) : '';
};

// ==========================================
// ASPIRASI MAHASISWA (+ sheet Rekap)
// ==========================================
if ($jenis === 'aspirasi') {
    [$where, $params] = aspirasi_filter($_GET);

    $data = db_all(
        "SELECT a.*, u.username AS pj,
                (SELECT COUNT(*) FROM bem_aspirasi_tanggapan t
                  WHERE t.id_aspirasi = a.id_aspirasi AND t.tipe IN ('publik','internal')) AS jml_tanggapan,
                (SELECT t.isi FROM bem_aspirasi_tanggapan t
                  WHERE t.id_aspirasi = a.id_aspirasi AND t.tipe = 'publik'
                  ORDER BY t.id_tanggapan DESC LIMIT 1) AS tanggapan_terakhir
         FROM bem_aspirasi a
         LEFT JOIN bem_user u ON a.id_penanggung_jawab = u.id_user
         WHERE $where
         ORDER BY a.created_at DESC
         LIMIT " . EXPORT_MAKS_BARIS,
        $params
    );

    $statusLabel = aspirasi_status();
    $katLabel    = aspirasi_kategori();
    $prioLabel   = aspirasi_prioritas();

    $rows = [[
        'Kode Tiket', 'Tanggal Masuk', 'Status', 'Prioritas', 'Kategori', 'Judul', 'Isi Aspirasi',
        'Anonim', 'Nama', 'NIM', 'Program Studi', 'Email', 'No. HP',
        'Penanggung Jawab', 'Jumlah Tanggapan', 'Tanggapan Publik Terakhir', 'Tanggal Selesai',
    ]];

    $hitStatus = $hitKategori = $hitPrioritas = $hitBulan = [];
    $totalHari = 0.0;
    $nSelesai  = 0;

    foreach ($data as $r) {
        $anonim = (int) $r['is_anonim'] === 1;
        $rows[] = [
            $r['kode_tiket'],
            $dt($r['created_at']),
            $statusLabel[$r['status']][0] ?? $r['status'],
            $prioLabel[$r['prioritas']][0] ?? $r['prioritas'],
            $katLabel[$r['kategori']] ?? $r['kategori'],
            $r['judul'],
            $r['isi'],
            $anonim ? 'Ya' : 'Tidak',
            $anonim ? 'Anonim' : (string) $r['nama'],
            $anonim ? '' : (string) $r['nim'],
            $anonim ? '' : (string) $r['prodi'],
            $anonim ? '' : (string) $r['email'],
            $anonim ? '' : (string) $r['no_hp'],
            (string) ($r['pj'] ?? ''),
            (int) $r['jml_tanggapan'],
            (string) ($r['tanggapan_terakhir'] ?? ''),
            $dt($r['selesai_at']),
        ];

        $sl = $statusLabel[$r['status']][0] ?? $r['status'];
        $kl = $katLabel[$r['kategori']] ?? $r['kategori'];
        $pl = $prioLabel[$r['prioritas']][0] ?? $r['prioritas'];
        $bl = date('Y-m', strtotime($r['created_at']));
        $hitStatus[$sl]    = ($hitStatus[$sl] ?? 0) + 1;
        $hitKategori[$kl]  = ($hitKategori[$kl] ?? 0) + 1;
        $hitPrioritas[$pl] = ($hitPrioritas[$pl] ?? 0) + 1;
        $hitBulan[$bl]     = ($hitBulan[$bl] ?? 0) + 1;

        if ($r['status'] === 'selesai' && $r['selesai_at']) {
            $totalHari += (strtotime($r['selesai_at']) - strtotime($r['created_at'])) / 86400;
            $nSelesai++;
        }
    }

    $xlsx->addSheet('Aspirasi', $rows, [18, 17, 12, 11, 18, 36, 60, 9, 22, 14, 22, 26, 16, 18, 11, 45, 17]);

    // ----- Sheet Rekap -----
    ksort($hitBulan);
    $rekap = [['Kelompok', 'Nilai', 'Jumlah']];
    $rekap[] = ['Total', 'Seluruh aspirasi pada filter ini', count($data)];
    foreach ($hitStatus as $k => $v)    { $rekap[] = ['Status', $k, $v]; }
    foreach ($hitKategori as $k => $v)  { $rekap[] = ['Kategori', $k, $v]; }
    foreach ($hitPrioritas as $k => $v) { $rekap[] = ['Prioritas', $k, $v]; }
    foreach ($hitBulan as $k => $v)     { $rekap[] = ['Bulan masuk', $k, $v]; }
    if ($nSelesai > 0) {
        $rekap[] = ['Waktu penyelesaian', 'Rata-rata (hari) hingga selesai', round($totalHari / $nSelesai, 1)];
    }
    $xlsx->addSheet('Rekap', $rekap, [22, 38, 12]);

    $jumlahBaris = count($data);
    $namaFile    = 'aspirasi_mahasiswa_' . $stamp . '.xlsx';
}

// ==========================================
// ARTIKEL
// ==========================================
elseif ($jenis === 'artikel') {
    $data = db_all(
        "SELECT p.id_post, p.judul, p.status, p.views, p.type_post, p.published_at, p.created_at, u.username
         FROM bem_post p LEFT JOIN bem_user u ON p.id_user = u.id_user
         ORDER BY p.created_at DESC LIMIT " . EXPORT_MAKS_BARIS
    );
    $rows = [['ID', 'Judul', 'Penulis', 'Jenis', 'Status', 'Views', 'Tanggal Terbit', 'Tanggal Dibuat']];
    foreach ($data as $r) {
        $rows[] = [(int) $r['id_post'], $r['judul'], (string) $r['username'], $r['type_post'], $r['status'],
                   (int) $r['views'], $dt($r['published_at']), $dt($r['created_at'])];
    }
    $xlsx->addSheet('Artikel', $rows, [8, 50, 18, 12, 12, 9, 17, 17]);
    $jumlahBaris = count($data);
    $namaFile    = 'artikel_' . $stamp . '.xlsx';
}

// ==========================================
// KOMENTAR
// ==========================================
elseif ($jenis === 'komentar') {
    $data = db_all(
        "SELECT k.created_at, p.judul, k.nama, k.email, k.konten, k.status
         FROM bem_komentar k JOIN bem_post p ON k.id_post = p.id_post
         ORDER BY k.created_at DESC LIMIT " . EXPORT_MAKS_BARIS
    );
    $rows = [['Tanggal', 'Artikel', 'Nama', 'Email', 'Komentar', 'Status']];
    foreach ($data as $r) {
        $rows[] = [$dt($r['created_at']), $r['judul'], $r['nama'], $r['email'], $r['konten'], $r['status']];
    }
    $xlsx->addSheet('Komentar', $rows, [17, 36, 20, 26, 60, 11]);
    $jumlahBaris = count($data);
    $namaFile    = 'komentar_' . $stamp . '.xlsx';
}

// ==========================================
// AGENDA
// ==========================================
elseif ($jenis === 'agenda') {
    $data = db_all("SELECT * FROM bem_agenda ORDER BY tanggal_mulai DESC LIMIT " . EXPORT_MAKS_BARIS);
    $rows = [['Judul', 'Jenis', 'Tanggal Mulai', 'Tanggal Selesai', 'Waktu', 'Lokasi', 'Status', 'Deskripsi']];
    foreach ($data as $r) {
        $rows[] = [$r['judul'], $r['jenis'], $r['tanggal_mulai'], (string) $r['tanggal_selesai'],
                   (string) $r['waktu'], (string) $r['lokasi'], $r['status'], (string) $r['deskripsi']];
    }
    $xlsx->addSheet('Agenda', $rows, [36, 15, 14, 14, 16, 26, 10, 60]);
    $jumlahBaris = count($data);
    $namaFile    = 'agenda_' . $stamp . '.xlsx';
}

// ==========================================
// ANGGOTA / STRUKTUR KABINET
// ==========================================
elseif ($jenis === 'anggota') {
    $data = db_all("SELECT * FROM bem_anggota ORDER BY periode DESC, urutan ASC LIMIT " . EXPORT_MAKS_BARIS);
    $rows = [['Periode', 'Urutan', 'Nama', 'Jabatan', 'Divisi', 'Instagram', 'Tampil di Beranda', 'Aktif']];
    foreach ($data as $r) {
        $rows[] = [$r['periode'], (int) $r['urutan'], $r['nama'], $r['jabatan'], (string) $r['divisi'],
                   (string) $r['instagram'], $r['tampil_beranda'] ? 'Ya' : 'Tidak', $r['is_active'] ? 'Ya' : 'Tidak'];
    }
    $xlsx->addSheet('Struktur Kabinet', $rows, [12, 8, 28, 26, 20, 18, 16, 8]);
    $jumlahBaris = count($data);
    $namaFile    = 'struktur_kabinet_' . $stamp . '.xlsx';
}

// ==========================================
// USER (tanpa password)
// ==========================================
elseif ($jenis === 'user') {
    $adaBaru = kolom_ada('bem_user', 'is_active');
    $data = db_all(
        "SELECT u.username, u.email, r.nama_role, u.is_approved, " .
        ($adaBaru ? "u.is_active, u.last_login" : "1 AS is_active, NULL AS last_login") . ", u.created_at
         FROM bem_user u LEFT JOIN bem_role r ON u.id_role = r.id_role
         ORDER BY u.created_at DESC LIMIT " . EXPORT_MAKS_BARIS
    );
    $rows = [['Username', 'Email', 'Role', 'Disetujui', 'Aktif', 'Terdaftar', 'Login Terakhir']];
    foreach ($data as $r) {
        $rows[] = [$r['username'], $r['email'], (string) $r['nama_role'], $r['is_approved'] ? 'Ya' : 'Belum',
                   $r['is_active'] ? 'Ya' : 'Nonaktif', $dt($r['created_at']), $dt($r['last_login'])];
    }
    $xlsx->addSheet('User', $rows, [20, 30, 14, 11, 10, 17, 17]);
    $jumlahBaris = count($data);
    $namaFile    = 'data_user_' . $stamp . '.xlsx';
}

// ==========================================
// LOG AKTIVITAS
// ==========================================
else {
    $data = db_all("SELECT * FROM bem_log_aktivitas ORDER BY created_at DESC, id_log DESC LIMIT " . EXPORT_MAKS_BARIS);
    $rows = [['Waktu', 'User', 'Aksi', 'Objek', 'ID Objek', 'Keterangan', 'IP']];
    foreach ($data as $r) {
        $rows[] = [$dt($r['created_at']), (string) $r['username'], $r['aksi'], (string) $r['objek'],
                   $r['id_objek'] !== null ? (int) $r['id_objek'] : '', (string) $r['keterangan'], (string) $r['ip_address']];
    }
    $xlsx->addSheet('Log Aktivitas', $rows, [17, 18, 16, 20, 9, 60, 16]);
    $jumlahBaris = count($data);
    $namaFile    = 'log_aktivitas_' . $stamp . '.xlsx';
}

catat_log('ekspor', 'export_' . $jenis, null, 'Ekspor Excel ' . $jenis . ' (' . $jumlahBaris . ' baris)');
$xlsx->download($namaFile);
