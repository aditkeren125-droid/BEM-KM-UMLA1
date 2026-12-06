<?php
// admin/data_user.php  -- KHUSUS admin
require_once '_lib.php';
$me            = admin_gate(['admin']);
$id_user_login = $me['id'];

$punyaKolomBaru = kolom_ada('bem_user', 'is_active');
$errors = [];

// ==========================================
// PROSES AKSI (selesai & redirect SEBELUM include header.php)
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $aksi      = $_POST['aksi'] ?? '';
    $id_target = isset($_POST['id_user']) ? (int) $_POST['id_user'] : 0;

    // Aksi pengaturan umum (bukan per user)
    if ($aksi === 'toggle_pendaftaran') {
        if (!csrf_cek()) {
            $errors[] = 'Sesi form kedaluwarsa. Muat ulang halaman lalu coba lagi.';
        } else {
            $buka = (isset($_POST['buka']) && $_POST['buka'] === '1') ? '1' : '0';
            setting_simpan('pendaftaran_dibuka', $buka);
            catat_log('pengaturan', 'pendaftaran', null, $buka === '1' ? 'Pendaftaran akun dibuka' : 'Pendaftaran akun ditutup');
            header('Location: data_user.php?sukses=' . ($buka === '1' ? 'daftar_buka' : 'daftar_tutup'));
            exit;
        }
    } elseif (!csrf_cek()) {
        $errors[] = 'Sesi form kedaluwarsa. Muat ulang halaman lalu coba lagi.';
    } elseif ($id_target <= 0) {
        $errors[] = 'User tidak valid.';
    } elseif ($id_target === $id_user_login && in_array($aksi, ['ubah_role', 'hapus', 'nonaktif'], true)) {
        $errors[] = 'Tidak bisa mengubah role, menonaktifkan, atau menghapus akun sendiri.';
    } else {
        $target = db_one("SELECT username FROM bem_user WHERE id_user = ?", [$id_target]);
        $namaTarget = $target['username'] ?? ('#' . $id_target);
        $sukses = '';

        if ($aksi === 'approve') {
            $stmt = $conn->prepare("UPDATE bem_user SET is_approved = 1 WHERE id_user = ?");
            $stmt->bind_param('i', $id_target);
            $stmt->execute();
            catat_log('setujui_user', 'user', $id_target, 'Menyetujui pendaftaran ' . $namaTarget);
            $sukses = 'approve';

        } elseif ($aksi === 'ubah_role') {
            $id_role_baru = isset($_POST['id_role']) ? (int) $_POST['id_role'] : 0;
            $role = db_one("SELECT nama_role FROM bem_role WHERE id_role = ?", [$id_role_baru]);
            if (!$role) {
                $errors[] = 'Role tujuan tidak valid.';
            } else {
                $stmt = $conn->prepare("UPDATE bem_user SET id_role = ? WHERE id_user = ?");
                $stmt->bind_param('ii', $id_role_baru, $id_target);
                $stmt->execute();
                catat_log('ubah_role', 'user', $id_target, $namaTarget . ' menjadi ' . $role['nama_role']);
                $sukses = 'ubah_role';
            }

        } elseif (($aksi === 'nonaktif' || $aksi === 'aktif') && $punyaKolomBaru) {
            $nilai = $aksi === 'aktif' ? 1 : 0;
            $stmt = $conn->prepare("UPDATE bem_user SET is_active = ? WHERE id_user = ?");
            $stmt->bind_param('ii', $nilai, $id_target);
            $stmt->execute();
            catat_log($aksi === 'aktif' ? 'aktifkan_user' : 'nonaktifkan_user', 'user', $id_target, $namaTarget);
            $sukses = $aksi;

        } elseif ($aksi === 'hapus') {
            $stmt = $conn->prepare("DELETE FROM bem_user WHERE id_user = ?");
            $stmt->bind_param('i', $id_target);
            if ($stmt->execute()) {
                catat_log('hapus_user', 'user', $id_target, 'Menghapus akun ' . $namaTarget);
                $sukses = 'hapus';
            } else {
                $errors[] = 'Akun tidak bisa dihapus karena masih terhubung dengan artikel atau data lain. Gunakan "Nonaktifkan" agar akun tidak bisa login.';
            }
        }

        if (empty($errors) && $sukses !== '') {
            header('Location: data_user.php?sukses=' . $sukses);
            exit;
        }
    }
}

// ==========================================
// AMBIL DATA
// ==========================================
$resultPending = $conn->query(
    "SELECT u.id_user, u.username, u.email, u.created_at, r.nama_role
     FROM bem_user u LEFT JOIN bem_role r ON u.id_role = r.id_role
     WHERE u.is_approved = 0 ORDER BY u.created_at ASC"
);

$kolomTambahan = $punyaKolomBaru ? 'u.is_active, u.last_login' : '1 AS is_active, NULL AS last_login';
$resultAktif = $conn->query(
    "SELECT u.id_user, u.username, u.email, u.id_role, u.created_at, $kolomTambahan, r.nama_role
     FROM bem_user u LEFT JOIN bem_role r ON u.id_role = r.id_role
     WHERE u.is_approved = 1 ORDER BY u.username ASC"
);

$daftarRole = db_all("SELECT id_role, nama_role FROM bem_role ORDER BY id_role ASC");
$pendaftaranDibuka = setting('pendaftaran_dibuka', '1') === '1';

$active_page = 'data_user';
$page_title  = 'Data Pengguna';
$breadcrumb  = ['Home' => '#', 'Data Pengguna' => 'active'];
include 'header.php';
?>

<div class="content-area container-fluid">

    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 mb-3">
        <h1 class="h3"><i class="bi bi-people"></i> <?php echo e($page_title); ?></h1>
        <a href="export.php?jenis=user" class="btn btn-outline-success">
            <i class="bi bi-file-earmark-excel"></i> Ekspor Excel
        </a>
    </div>

    <?php echo flash_tampil(); ?>

    <?php if (isset($_GET['sukses'])): ?>
        <?php
        $pesanSukses = [
            'approve'      => 'Pendaftaran user berhasil disetujui.',
            'ubah_role'    => 'Role user berhasil diperbarui.',
            'hapus'        => 'User berhasil dihapus.',
            'nonaktif'     => 'Akun dinonaktifkan. User tidak bisa login lagi.',
            'aktif'        => 'Akun diaktifkan kembali.',
            'daftar_buka'  => 'Pendaftaran akun baru DIBUKA.',
            'daftar_tutup' => 'Pendaftaran akun baru DITUTUP.',
        ];
        $teks = $pesanSukses[$_GET['sukses']] ?? 'Berhasil.';
        ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle"></i> <?php echo e($teks); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <ul class="mb-0">
                <?php foreach ($errors as $pesan): ?>
                    <li><?php echo e($pesan); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <?php if (!$punyaKolomBaru): ?>
        <div class="alert alert-warning">
            Fitur nonaktifkan akun belum aktif. Jalankan <code>database/migrasi_fitur_admin.sql</code> di phpMyAdmin terlebih dahulu.
        </div>
    <?php endif; ?>

    <!-- KONTROL PENDAFTARAN -->
    <div class="card mb-4">
        <div class="card-body d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <strong>Pendaftaran akun baru:</strong>
                <?php if ($pendaftaranDibuka): ?>
                    <span class="badge bg-success">Dibuka</span>
                <?php else: ?>
                    <span class="badge bg-secondary">Ditutup</span>
                <?php endif; ?>
                <div class="text-muted small">Saat ditutup, halaman register tidak menerima pendaftar baru.</div>
            </div>
            <form method="POST">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="aksi" value="toggle_pendaftaran">
                <input type="hidden" name="buka" value="<?php echo $pendaftaranDibuka ? '0' : '1'; ?>">
                <button type="submit" class="btn btn-sm <?php echo $pendaftaranDibuka ? 'btn-outline-danger' : 'btn-success'; ?>">
                    <?php echo $pendaftaranDibuka ? 'Tutup pendaftaran' : 'Buka pendaftaran'; ?>
                </button>
            </form>
        </div>
    </div>

    <!-- MENUNGGU PERSETUJUAN -->
    <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span><i class="bi bi-hourglass-split"></i> Menunggu Persetujuan</span>
            <?php if ($resultPending && $resultPending->num_rows > 0): ?>
                <span class="badge bg-warning text-dark"><?php echo (int) $resultPending->num_rows; ?> pendaftaran baru</span>
            <?php endif; ?>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr><th>Username</th><th>Email</th><th>Role yang Diajukan</th><th>Tanggal Daftar</th><th>Aksi</th></tr>
                    </thead>
                    <tbody>
                        <?php if ($resultPending && $resultPending->num_rows > 0): ?>
                            <?php while ($u = $resultPending->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo e($u['username']); ?></td>
                                    <td><?php echo e($u['email']); ?></td>
                                    <td><span class="badge bg-secondary"><?php echo e($u['nama_role'] ?? '-'); ?></span></td>
                                    <td><?php echo e(date('d M Y H:i', strtotime($u['created_at']))); ?></td>
                                    <td>
                                        <form method="POST" class="d-inline">
                                            <?php echo csrf_field(); ?>
                                            <input type="hidden" name="aksi" value="approve">
                                            <input type="hidden" name="id_user" value="<?php echo (int) $u['id_user']; ?>">
                                            <button type="submit" class="btn btn-sm btn-success"><i class="bi bi-check-lg"></i> Setujui</button>
                                        </form>
                                        <form method="POST" class="d-inline" onsubmit="return confirm('Hapus pendaftaran ini secara permanen?');">
                                            <?php echo csrf_field(); ?>
                                            <input type="hidden" name="aksi" value="hapus">
                                            <input type="hidden" name="id_user" value="<?php echo (int) $u['id_user']; ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-x-lg"></i> Tolak &amp; Hapus</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="5" class="text-center text-muted py-3">Tidak ada pendaftaran yang menunggu persetujuan.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- PENGGUNA AKTIF -->
    <div class="card mb-4">
        <div class="card-header"><i class="bi bi-person-check"></i> Pengguna Terdaftar</div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr><th>Username</th><th>Email</th><th>Role</th><th>Status</th><th>Login Terakhir</th><th>Aksi</th></tr>
                    </thead>
                    <tbody>
                        <?php if ($resultAktif && $resultAktif->num_rows > 0): ?>
                            <?php while ($u = $resultAktif->fetch_assoc()): ?>
                                <?php $sendiri = (int) $u['id_user'] === $id_user_login; $aktif = (int) $u['is_active'] === 1; ?>
                                <tr class="<?php echo $aktif ? '' : 'table-secondary'; ?>">
                                    <td><?php echo e($u['username']); ?></td>
                                    <td><?php echo e($u['email']); ?></td>
                                    <td>
                                        <?php if ($sendiri): ?>
                                            <span class="badge bg-primary"><?php echo e($u['nama_role'] ?? '-'); ?></span>
                                            <small class="text-muted d-block">Akun Anda</small>
                                        <?php else: ?>
                                            <form method="POST" class="d-flex gap-2 align-items-center">
                                                <?php echo csrf_field(); ?>
                                                <input type="hidden" name="aksi" value="ubah_role">
                                                <input type="hidden" name="id_user" value="<?php echo (int) $u['id_user']; ?>">
                                                <select name="id_role" class="form-select form-select-sm" style="width:auto;" onchange="this.form.submit()">
                                                    <?php foreach ($daftarRole as $r): ?>
                                                        <option value="<?php echo (int) $r['id_role']; ?>" <?php echo ((int) $u['id_role'] === (int) $r['id_role']) ? 'selected' : ''; ?>>
                                                            <?php echo e(ucfirst($r['nama_role'])); ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </form>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($aktif): ?>
                                            <span class="badge bg-success">Aktif</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">Nonaktif</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="small text-muted">
                                        <?php echo $u['last_login'] ? e(date('d M Y H:i', strtotime($u['last_login']))) : '-'; ?>
                                    </td>
                                    <td>
                                        <?php if (!$sendiri): ?>
                                            <?php if ($punyaKolomBaru): ?>
                                                <form method="POST" class="d-inline">
                                                    <?php echo csrf_field(); ?>
                                                    <input type="hidden" name="aksi" value="<?php echo $aktif ? 'nonaktif' : 'aktif'; ?>">
                                                    <input type="hidden" name="id_user" value="<?php echo (int) $u['id_user']; ?>">
                                                    <button type="submit" class="btn btn-sm <?php echo $aktif ? 'btn-outline-warning' : 'btn-outline-success'; ?>">
                                                        <?php echo $aktif ? 'Nonaktifkan' : 'Aktifkan'; ?>
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                            <button type="button" class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#hapusModal<?php echo (int) $u['id_user']; ?>">
                                                <i class="bi bi-trash"></i>
                                            </button>

                                            <div class="modal fade" id="hapusModal<?php echo (int) $u['id_user']; ?>" tabindex="-1" aria-hidden="true">
                                                <div class="modal-dialog"><div class="modal-content">
                                                    <div class="modal-header">
                                                        <h5 class="modal-title">Hapus Pengguna</h5>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                    </div>
                                                    <div class="modal-body">
                                                        Yakin ingin menghapus akun <strong><?php echo e($u['username']); ?></strong> secara permanen?
                                                        Jika akun pernah menulis artikel, penghapusan bisa ditolak sistem. Gunakan "Nonaktifkan" untuk pengurus yang sudah lengser.
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                                        <form method="POST">
                                                            <?php echo csrf_field(); ?>
                                                            <input type="hidden" name="aksi" value="hapus">
                                                            <input type="hidden" name="id_user" value="<?php echo (int) $u['id_user']; ?>">
                                                            <button type="submit" class="btn btn-danger">Ya, Hapus</button>
                                                        </form>
                                                    </div>
                                                </div></div>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="6" class="text-center text-muted py-3">Belum ada pengguna.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>

<?php include 'footer.php'; ?>
