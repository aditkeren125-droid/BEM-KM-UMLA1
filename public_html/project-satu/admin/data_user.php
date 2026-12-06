<?php
session_start();
include '../config.php';
include '../function.php';
include '../baseurl.php';

// ==========================================
// PROTEKSI HALAMAN: hanya user yang login boleh akses
// ==========================================
if (!isset($_SESSION['id_user'])) {
    header('Location: login.php');
    exit;
}

$id_user_login = (int) $_SESSION['id_user'];

// ==========================================
// PROTEKSI ROLE: halaman ini KHUSUS admin
// ==========================================
$stmtRole = $conn->prepare(
    "SELECT r.nama_role
     FROM tb_user u
     LEFT JOIN tb_role r ON u.id_role = r.id_role
     WHERE u.id_user = ?"
);
$stmtRole->bind_param('i', $id_user_login);
$stmtRole->execute();
$dataRole  = $stmtRole->get_result()->fetch_assoc();
$nama_role = strtolower($dataRole['nama_role'] ?? '');

if ($nama_role !== 'admin') {
    header('Location: dashboard.php');
    exit;
}

$errors = [];
$sukses = '';

// ==========================================
// PROSES AKSI (approve / ubah role / hapus)
// Semua ini WAJIB selesai & redirect SEBELUM include header.php,
// supaya header('Location: ...') bisa jalan normal.
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $aksi        = $_POST['aksi'] ?? '';
    $id_target   = isset($_POST['id_user']) ? (int) $_POST['id_user'] : 0;

    if ($id_target <= 0) {
        $errors[] = 'User tidak valid.';
    } elseif ($id_target === $id_user_login && in_array($aksi, ['ubah_role', 'hapus'], true)) {
        // Admin tidak boleh mengubah role atau menghapus akunnya sendiri lewat halaman ini
        $errors[] = 'Tidak bisa mengubah role atau menghapus akun sendiri.';
    } else {

        if ($aksi === 'approve') {
            $stmt = $conn->prepare("UPDATE tb_user SET is_approved = 1 WHERE id_user = ?");
            $stmt->bind_param('i', $id_target);
            $stmt->execute();
            $sukses = 'approve';

        } elseif ($aksi === 'ubah_role') {
            $id_role_baru = isset($_POST['id_role']) ? (int) $_POST['id_role'] : 0;
            if ($id_role_baru <= 0) {
                $errors[] = 'Role tujuan tidak valid.';
            } else {
                $stmt = $conn->prepare("UPDATE tb_user SET id_role = ? WHERE id_user = ?");
                $stmt->bind_param('ii', $id_role_baru, $id_target);
                $stmt->execute();
                $sukses = 'ubah_role';
            }

        } elseif ($aksi === 'hapus') {
            // Hapus akun (dipakai untuk user aktif yang mau dihapus permanen,
            // BUKAN untuk menolak pendaftaran pending -- itu cukup dibiarkan is_approved = 0)
            $stmt = $conn->prepare("DELETE FROM tb_user WHERE id_user = ?");
            $stmt->bind_param('i', $id_target);
            $stmt->execute();
            $sukses = 'hapus';
        }

        if (empty($errors)) {
            header('Location: data_user.php?sukses=' . $sukses);
            exit;
        }
    }
}

// ==========================================
// AMBIL DATA: user menunggu persetujuan (is_approved = 0)
// ==========================================
$sqlPending = "SELECT u.id_user, u.username, u.email, u.created_at, r.nama_role
               FROM tb_user u
               LEFT JOIN tb_role r ON u.id_role = r.id_role
               WHERE u.is_approved = 0
               ORDER BY u.created_at ASC";
$resultPending = $conn->query($sqlPending);

// ==========================================
// AMBIL DATA: user aktif (is_approved = 1)
// ==========================================
$sqlAktif = "SELECT u.id_user, u.username, u.email, u.id_role, u.created_at, r.nama_role
             FROM tb_user u
             LEFT JOIN tb_role r ON u.id_role = r.id_role
             WHERE u.is_approved = 1
             ORDER BY u.username ASC";
$resultAktif = $conn->query($sqlAktif);

// Daftar role untuk dropdown ubah role
$sqlRole    = "SELECT id_role, nama_role FROM tb_role ORDER BY id_role ASC";
$resultRole = $conn->query($sqlRole);
$daftarRole = [];
if ($resultRole) {
    while ($r = $resultRole->fetch_assoc()) {
        $daftarRole[] = $r;
    }
}

$active_page = 'data_user';
$page_title  = 'Data Pengguna';
$breadcrumb  = ['Home' => '#', 'Data Pengguna' => 'active'];
include 'header.php';
?>

<div class="content-area container-fluid">

    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 mb-3">
        <h1 class="h3">
            <i class="bi bi-people"></i> <?php echo $page_title; ?>
        </h1>
    </div>

    <?php if (isset($_GET['sukses'])): ?>
        <?php
        $pesanSukses = [
            'approve'   => 'Pendaftaran user berhasil disetujui.',
            'ubah_role' => 'Role user berhasil diperbarui.',
            'hapus'     => 'User berhasil dihapus.',
        ];
        $teks = $pesanSukses[$_GET['sukses']] ?? 'Berhasil.';
        ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle"></i> <?php echo htmlspecialchars($teks); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <ul class="mb-0">
                <?php foreach ($errors as $e): ?>
                    <li><?php echo htmlspecialchars($e); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <!-- ==========================================
    MENUNGGU PERSETUJUAN
    ========================================== -->
    <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span><i class="bi bi-hourglass-split"></i> Menunggu Persetujuan</span>
            <?php if ($resultPending && $resultPending->num_rows > 0): ?>
                <span class="badge bg-warning text-dark"><?php echo $resultPending->num_rows; ?> pendaftaran baru</span>
            <?php endif; ?>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Role yang Diajukan</th>
                            <th>Tanggal Daftar</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($resultPending && $resultPending->num_rows > 0): ?>
                            <?php while ($u = $resultPending->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($u['username']); ?></td>
                                    <td><?php echo htmlspecialchars($u['email']); ?></td>
                                    <td><span class="badge bg-secondary"><?php echo htmlspecialchars($u['nama_role'] ?? '-'); ?></span></td>
                                    <td><?php echo date('d M Y H:i', strtotime($u['created_at'])); ?></td>
                                    <td>
                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="aksi" value="approve">
                                            <input type="hidden" name="id_user" value="<?php echo (int) $u['id_user']; ?>">
                                            <button type="submit" class="btn btn-sm btn-success">
                                                <i class="bi bi-check-lg"></i> Setujui
                                            </button>
                                        </form>
                                        <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#tolakModal<?php echo (int) $u['id_user']; ?>">
                                            <i class="bi bi-x-lg"></i> Tolak
                                        </button>

                                        <!-- Modal konfirmasi tolak -->
                                        <div class="modal fade" id="tolakModal<?php echo (int) $u['id_user']; ?>" tabindex="-1" aria-hidden="true">
                                            <div class="modal-dialog">
                                                <div class="modal-content">
                                                    <div class="modal-header">
                                                        <h5 class="modal-title">Tolak Pendaftaran</h5>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                    </div>
                                                    <div class="modal-body">
                                                        Pendaftaran <strong><?php echo htmlspecialchars($u['username']); ?></strong> tidak akan diaktifkan sekarang.
                                                        Data tetap tersimpan dan bisa disetujui kapan saja nanti — tidak dihapus permanen.
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="text-center text-muted py-3">Tidak ada pendaftaran yang menunggu persetujuan.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- ==========================================
    PENGGUNA AKTIF
    ========================================== -->
    <div class="card mb-4">
        <div class="card-header">
            <i class="bi bi-person-check"></i> Pengguna Aktif
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Bergabung</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($resultAktif && $resultAktif->num_rows > 0): ?>
                            <?php while ($u = $resultAktif->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($u['username']); ?></td>
                                    <td><?php echo htmlspecialchars($u['email']); ?></td>
                                    <td>
                                        <?php if ((int) $u['id_user'] === $id_user_login): ?>
                                            <span class="badge bg-primary"><?php echo htmlspecialchars($u['nama_role'] ?? '-'); ?></span>
                                            <small class="text-muted d-block">Akun Anda</small>
                                        <?php else: ?>
                                            <form method="POST" class="d-flex gap-2 align-items-center">
                                                <input type="hidden" name="aksi" value="ubah_role">
                                                <input type="hidden" name="id_user" value="<?php echo (int) $u['id_user']; ?>">
                                                <select name="id_role" class="form-select form-select-sm" style="width:auto;" onchange="this.form.submit()">
                                                    <?php foreach ($daftarRole as $r): ?>
                                                        <option value="<?php echo (int) $r['id_role']; ?>" <?php echo ((int) $u['id_role'] === (int) $r['id_role']) ? 'selected' : ''; ?>>
                                                            <?php echo htmlspecialchars(ucfirst($r['nama_role'])); ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </form>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo date('d M Y', strtotime($u['created_at'])); ?></td>
                                    <td>
                                        <?php if ((int) $u['id_user'] !== $id_user_login): ?>
                                            <button type="button" class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#hapusModal<?php echo (int) $u['id_user']; ?>">
                                                <i class="bi bi-trash"></i> Hapus
                                            </button>

                                            <!-- Modal konfirmasi hapus -->
                                            <div class="modal fade" id="hapusModal<?php echo (int) $u['id_user']; ?>" tabindex="-1" aria-hidden="true">
                                                <div class="modal-dialog">
                                                    <div class="modal-content">
                                                        <div class="modal-header">
                                                            <h5 class="modal-title">Hapus Pengguna</h5>
                                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                        </div>
                                                        <div class="modal-body">
                                                            Yakin ingin menghapus akun <strong><?php echo htmlspecialchars($u['username']); ?></strong> secara permanen?
                                                            Tindakan ini tidak bisa dibatalkan.
                                                        </div>
                                                        <div class="modal-footer">
                                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                                            <form method="POST">
                                                                <input type="hidden" name="aksi" value="hapus">
                                                                <input type="hidden" name="id_user" value="<?php echo (int) $u['id_user']; ?>">
                                                                <button type="submit" class="btn btn-danger">Ya, Hapus</button>
                                                            </form>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="text-center text-muted py-3">Belum ada pengguna aktif.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>

<?php
include 'footer.php';
?>