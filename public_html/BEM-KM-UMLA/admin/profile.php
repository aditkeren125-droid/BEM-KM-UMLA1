<?php
$active_page = 'Profile';
$page_title  = 'My Profile';
$breadcrumb  = ['Home' => '#', 'Profile' => 'active'];
include 'header.php';

if (!isset($_SESSION['id_user'])) {
    header("Location: login.php");
    exit;
}

$id_user = $_SESSION['id_user'];

// Ambil data user + nama role sekaligus lewat JOIN
// Asumsi: bem_user punya kolom id_role, dan ada tabel bem_role(id_role, nama_role)
// Sesuaikan nama tabel/kolom kalau struktur databasenya beda
$stmt = $conn->prepare(
    "SELECT u.*, r.nama_role
     FROM bem_user u
     LEFT JOIN bem_role r ON u.id_role = r.id_role
     WHERE u.id_user = ?"
);
$stmt->bind_param("i", $id_user);
$stmt->execute();
$userData = $stmt->get_result()->fetch_assoc();

if (!$userData) {
    header("Location: login.php");
    exit;
}

$nama_role = $userData['nama_role'] ?? 'User';
?>
<div class="main-wrapper" id="mainWrapper">
  <div class="d-flex justify-content-between flex-wrap flex-md flex-md-nowrap align-items-center pt-3 mb-3">
  <h1 class="h3">
    <i class="bi bi-person-circle"></i> Profil Saya
  </h1>
  </div>

  <?php if(isset($_GET['success']) && $_GET['success'] == 'true'): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
      <i class="bi bi-check-circle"></i> Profil berhasil diperbarui!
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>
  <!-- Card Profil -->
    <div class="row">
        <div class="col-md-4">
            <div class="card mb-4">
                <div class="card-body p-4 text-center">
                    <!-- Avatar -->
                    <div class="mb-3">
                        <span class="d-inline-block avatar-circle bg-dark text-white display-4 fw-bold rounded-circle text-center"
                        style="width: 120px; height: 120px; line-height: 120px;"
                        >
                            <?= strtoupper(substr($userData['username'] ?? 'U', 0, 2)); ?>
                        </span>
                    </div>
                    <h5 class="card-title"><?= htmlspecialchars($userData['username']); ?></h5>
                    <p class="text-muted"><?= htmlspecialchars($nama_role); ?></p>
                    <hr>
                    <div class="text-start">
                        <p><strong><i class="bi bi-envelope"></i> Email:</strong> <?= htmlspecialchars($userData['email']); ?></p>
                        <p><strong><i class="bi bi-calendar"></i> Bergabung:</strong> <?= date('d M Y', strtotime($userData['created_at'])); ?></p>
                        <p><strong><i class="bi bi-clock"></i> Status:</strong> <span class="badge bg-success">Active</span></p>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-8">
            <div class="card mb-4">
                <div class="card-header">
                    <i class="bi bi-info-circle"></i> Informasi Akun
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered">
                            <tr>
                                <th style="width: 200px;">ID User</th>
                                <td><?= htmlspecialchars($userData['id_user']); ?></td>
                            </tr>
                            <tr>
                                <th>Username</th>
                                <td><?= htmlspecialchars($userData['username']); ?></td>
                            </tr>
                            <tr>
                                <th>Email</th>
                                <td><?= htmlspecialchars($userData['email']); ?></td>
                            </tr>
                            <tr>
                                <th>Role</th>
                                <td><span class="badge bg-primary"><?= htmlspecialchars($nama_role); ?></span></td>
                            </tr>
                            <tr>
                                <th>Tanggal Bergabung</th>
                                <td><?= date('d F Y H:i:s', strtotime($userData['created_at'])); ?></td>
                            </tr>
                        </table>
                    </div>

                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#editProfileModal">
                            <i class="bi bi-pencil"></i> Edit Profil
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ============================================================ -->
<!-- ==================== MODAL EDIT PROFIL ==================== -->
<!-- ============================================================ -->
<div class="modal fade" id="editProfileModal" tabindex="-1" aria-labelledby="editProfileModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="editProfileModalLabel">
                    <i class="bi bi-pencil-square"></i> Edit Profil
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="editProfileForm" method="POST" action="proses_edit_profile.php">
                <div class="modal-body">
                    <div id="editProfileAlert"></div>

                    <div class="mb-3">
                        <label for="edit_username" class="form-label fw-medium">
                            <i class="bi bi-person"></i> Username <span class="text-danger">*</span>
                        </label>
                        <input type="text" class="form-control" id="edit_username" name="username"
                               value="<?= htmlspecialchars($userData['username']); ?>" required>
                    </div>

                    <div class="mb-3">
                        <label for="edit_email" class="form-label fw-medium">
                            <i class="bi bi-envelope"></i> Email <span class="text-danger">*</span>
                        </label>
                        <input type="email" class="form-control" id="edit_email" name="email"
                               value="<?= htmlspecialchars($userData['email']); ?>" required>
                    </div>

                    <div class="alert alert-info">
                        <i class="bi bi-info-circle"></i>
                        <strong>Catatan:</strong> Kosongkan password jika tidak ingin mengganti.
                    </div>

                    <div class="mb-3">
                        <label for="edit_password" class="form-label fw-medium">
                            <i class="bi bi-key"></i> Password Baru
                            <small class="text-muted">(Opsional)</small>
                        </label>
                        <input type="password" class="form-control" id="edit_password" name="password"
                               placeholder="Masukkan password baru (min 6 karakter)">
                        <div class="form-text">Minimal 6 karakter. Biarkan kosong jika tidak ingin mengubah password.</div>
                    </div>

                    <div class="mb-3">
                        <label for="edit_confirm_password" class="form-label fw-medium">
                            <i class="bi bi-check-circle"></i> Konfirmasi Password Baru
                        </label>
                        <input type="password" class="form-control" id="edit_confirm_password" name="confirm_password"
                               placeholder="Ulangi password baru">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle"></i> Batal
                    </button>
                    <button type="submit" class="btn btn-primary" id="btnEditProfile">
                        <i class="bi bi-save"></i> Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
include 'footer.php';
?>