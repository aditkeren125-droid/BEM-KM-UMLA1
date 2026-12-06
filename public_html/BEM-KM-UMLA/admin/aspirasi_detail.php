<?php
// admin/aspirasi_detail.php -- detail, tindak lanjut, dan tanggapan aspirasi
require_once '_lib.php';
$me = admin_gate(['admin', 'editor']);

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$a  = db_one(
    "SELECT a.*, u.username AS pj FROM bem_aspirasi a
     LEFT JOIN bem_user u ON a.id_penanggung_jawab = u.id_user
     WHERE a.id_aspirasi = ?",
    [$id]
);
if (!$a) {
    flash_set('danger', 'Aspirasi tidak ditemukan.');
    header('Location: aspirasi.php');
    exit;
}

$statusLabel = aspirasi_status();
$katLabel    = aspirasi_kategori();
$prioLabel   = aspirasi_prioritas();

// Calon penanggung jawab: admin & editor yang aktif
$kolomAktif = kolom_ada('bem_user', 'is_active') ? ' AND u.is_active = 1' : '';
$calonPj = db_all(
    "SELECT u.id_user, u.username FROM bem_user u
     JOIN bem_role r ON u.id_role = r.id_role
     WHERE u.is_approved = 1 $kolomAktif AND LOWER(r.nama_role) IN ('admin','editor')
     ORDER BY u.username"
);

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    if (!csrf_cek()) {
        $errors[] = 'Sesi form kedaluwarsa. Muat ulang halaman lalu coba lagi.';

    } elseif ($aksi === 'hapus') {
        if (!$me['isAdmin']) {
            $errors[] = 'Hanya admin yang boleh menghapus aspirasi.';
        } else {
            $stmt = $conn->prepare("DELETE FROM bem_aspirasi WHERE id_aspirasi = ?");
            $stmt->bind_param('i', $id);
            $stmt->execute();
            catat_log('hapus_aspirasi', 'aspirasi', $id, 'Menghapus ' . $a['kode_tiket']);
            flash_set('success', 'Aspirasi ' . $a['kode_tiket'] . ' dihapus.');
            header('Location: aspirasi.php');
            exit;
        }

    } elseif ($aksi === 'update') {
        $statusBaru = (string) ($_POST['status'] ?? '');
        $prioBaru   = (string) ($_POST['prioritas'] ?? '');
        $pjBaru     = (int) ($_POST['pj'] ?? 0);
        $tanggapan  = trim((string) ($_POST['tanggapan'] ?? ''));
        $tipe       = (($_POST['tipe'] ?? '') === 'publik') ? 'publik' : 'internal';

        if (!isset($statusLabel[$statusBaru]) || !isset($prioLabel[$prioBaru])) {
            $errors[] = 'Status atau prioritas tidak valid.';
        } elseif (teks_panjang($tanggapan) > 3000) {
            $errors[] = 'Tanggapan maksimal 3000 karakter.';
        } else {
            // PJ harus salah satu calon yang valid (atau kosong)
            $pjValid = null;
            foreach ($calonPj as $c) {
                if ((int) $c['id_user'] === $pjBaru) {
                    $pjValid = $pjBaru;
                }
            }

            $selesaiAt = $a['selesai_at'];
            if (in_array($statusBaru, ['selesai', 'ditolak'], true)) {
                $selesaiAt = $a['selesai_at'] ?: date('Y-m-d H:i:s');
            } else {
                $selesaiAt = null;
            }

            $stmt = $conn->prepare(
                "UPDATE bem_aspirasi SET status = ?, prioritas = ?, id_penanggung_jawab = ?, selesai_at = ? WHERE id_aspirasi = ?"
            );
            $stmt->bind_param('ssisi', $statusBaru, $prioBaru, $pjValid, $selesaiAt, $id);
            $stmt->execute();

            $tambah = $conn->prepare(
                "INSERT INTO bem_aspirasi_tanggapan (id_aspirasi, id_user, tipe, isi) VALUES (?, ?, ?, ?)"
            );

            if ($statusBaru !== $a['status']) {
                $isi  = 'Status diubah dari ' . $statusLabel[$a['status']][0] . ' menjadi ' . $statusLabel[$statusBaru][0];
                $tipeS = 'status';
                $tambah->bind_param('iiss', $id, $me['id'], $tipeS, $isi);
                $tambah->execute();
            }

            if ($tanggapan !== '') {
                $tambah->bind_param('iiss', $id, $me['id'], $tipe, $tanggapan);
                $tambah->execute();
            }

            catat_log('tindak_lanjut_aspirasi', 'aspirasi', $id,
                $a['kode_tiket'] . ': status ' . $statusBaru . ($tanggapan !== '' ? ' + tanggapan ' . $tipe : ''));
            flash_set('success', 'Perubahan aspirasi disimpan.');
            header('Location: aspirasi_detail.php?id=' . $id);
            exit;
        }
    }
}

$riwayat = db_all(
    "SELECT t.*, u.username FROM bem_aspirasi_tanggapan t
     LEFT JOIN bem_user u ON t.id_user = u.id_user
     WHERE t.id_aspirasi = ? ORDER BY t.id_tanggapan DESC",
    [$id]
);

$anonim = (int) $a['is_anonim'] === 1;

$active_page = 'aspirasi';
$page_title  = 'Detail Aspirasi';
$breadcrumb  = ['Home' => 'dashboard.php', 'Aspirasi' => 'aspirasi.php', $a['kode_tiket'] => 'active'];
include 'header.php';
?>

<div class="content-area container-fluid">

    <div class="d-flex justify-content-between flex-wrap align-items-center pt-3 mb-3 gap-2">
        <h1 class="h4 mb-0"><i class="bi bi-megaphone"></i> <code><?php echo e($a['kode_tiket']); ?></code></h1>
        <a href="aspirasi.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left"></i> Kembali</a>
    </div>

    <?php echo flash_tampil(); ?>
    <?php if ($errors): ?>
        <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $m): ?><li><?php echo e($m); ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>

    <div class="row g-4">
        <!-- ISI LAPORAN -->
        <div class="col-lg-7">
            <div class="card mb-4">
                <div class="card-header d-flex justify-content-between">
                    <span><?php echo e($katLabel[$a['kategori']] ?? $a['kategori']); ?></span>
                    <span class="badge <?php echo e($statusLabel[$a['status']][1]); ?>"><?php echo e($statusLabel[$a['status']][0]); ?></span>
                </div>
                <div class="card-body">
                    <h2 class="h5"><?php echo e($a['judul']); ?></h2>
                    <p class="text-muted small">Masuk <?php echo e(format_waktu_id($a['created_at'])); ?></p>
                    <div style="white-space: pre-wrap;"><?php echo e($a['isi']); ?></div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">Pelapor</div>
                <div class="card-body">
                    <?php if ($anonim): ?>
                        <span class="badge bg-dark">Anonim</span>
                        <span class="text-muted small ms-2">Identitas tidak disimpan. Balasan hanya bisa dilihat pelapor lewat kode tiket.</span>
                    <?php else: ?>
                        <dl class="row mb-0 small">
                            <dt class="col-sm-3">Nama</dt><dd class="col-sm-9"><?php echo e($a['nama']); ?></dd>
                            <dt class="col-sm-3">NIM</dt><dd class="col-sm-9"><?php echo e($a['nim'] ?: '-'); ?></dd>
                            <dt class="col-sm-3">Prodi</dt><dd class="col-sm-9"><?php echo e($a['prodi'] ?: '-'); ?></dd>
                            <dt class="col-sm-3">Email</dt><dd class="col-sm-9"><?php echo e($a['email'] ?: '-'); ?></dd>
                            <dt class="col-sm-3">No. HP</dt><dd class="col-sm-9"><?php echo e($a['no_hp'] ?: '-'); ?></dd>
                        </dl>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- TINDAK LANJUT -->
        <div class="col-lg-5">
            <form method="POST" class="card mb-4">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="aksi" value="update">
                <div class="card-header">Tindak Lanjut</div>
                <div class="card-body">
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small">Status</label>
                            <select name="status" class="form-select form-select-sm">
                                <?php foreach ($statusLabel as $k => $v): ?>
                                    <option value="<?php echo e($k); ?>" <?php echo $a['status'] === $k ? 'selected' : ''; ?>><?php echo e($v[0]); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label small">Prioritas</label>
                            <select name="prioritas" class="form-select form-select-sm">
                                <?php foreach ($prioLabel as $k => $v): ?>
                                    <option value="<?php echo e($k); ?>" <?php echo $a['prioritas'] === $k ? 'selected' : ''; ?>><?php echo e($v[0]); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small">Penanggung jawab</label>
                        <select name="pj" class="form-select form-select-sm">
                            <option value="0">- Belum ditentukan -</option>
                            <?php foreach ($calonPj as $c): ?>
                                <option value="<?php echo (int) $c['id_user']; ?>" <?php echo ((int) $a['id_penanggung_jawab'] === (int) $c['id_user']) ? 'selected' : ''; ?>><?php echo e($c['username']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small">Tambah tanggapan (opsional)</label>
                        <textarea name="tanggapan" rows="4" class="form-control form-control-sm" maxlength="3000"></textarea>
                    </div>
                    <div class="mb-3">
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="tipe" id="tipeInternal" value="internal" checked>
                            <label class="form-check-label small" for="tipeInternal">Catatan internal</label>
                        </div>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="tipe" id="tipePublik" value="publik">
                            <label class="form-check-label small" for="tipePublik">Balasan ke pelapor</label>
                        </div>
                        <div class="form-text">Balasan ke pelapor tampil di halaman cek tiket. Catatan internal hanya terlihat pengurus.</div>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Simpan</button>
                </div>
            </form>

            <div class="card mb-4">
                <div class="card-header">Riwayat</div>
                <ul class="list-group list-group-flush">
                    <?php if ($riwayat): ?>
                        <?php foreach ($riwayat as $t): ?>
                            <li class="list-group-item small">
                                <div class="d-flex justify-content-between">
                                    <span>
                                        <?php if ($t['tipe'] === 'publik'): ?>
                                            <span class="badge bg-success">Balasan ke pelapor</span>
                                        <?php elseif ($t['tipe'] === 'internal'): ?>
                                            <span class="badge bg-warning text-dark">Internal</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">Status</span>
                                        <?php endif; ?>
                                        <?php echo e($t['username'] ?? 'Sistem'); ?>
                                    </span>
                                    <span class="text-muted"><?php echo e(format_waktu_id($t['created_at'])); ?></span>
                                </div>
                                <div class="mt-1" style="white-space: pre-wrap;"><?php echo e($t['isi']); ?></div>
                            </li>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <li class="list-group-item text-muted small">Belum ada riwayat.</li>
                    <?php endif; ?>
                </ul>
            </div>

            <?php if ($me['isAdmin']): ?>
                <form method="POST" onsubmit="return confirm('Hapus aspirasi ini beserta seluruh riwayatnya secara permanen?');">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="aksi" value="hapus">
                    <button type="submit" class="btn btn-outline-danger btn-sm"><i class="bi bi-trash"></i> Hapus aspirasi</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>
