<?php
include_once __DIR__ . '/../baseurl.php';
include_once __DIR__ . '/../config.php';
include_once __DIR__ . '/../helpers.php';
if (session_status() === PHP_SESSION_NONE) { session_name('bem_sid'); session_start(); }

// Kalau sudah login, tidak perlu buka halaman daftar lagi
if (isset($_SESSION['id_user'])) {
    header("Location: index.php");
    exit();
}

$error   = '';
$sukses  = false;
$pendaftaranDibuka = setting('pendaftaran_dibuka', '1') === '1';

// Ambil pilihan role yang boleh didaftar sendiri (kontributor & editor saja,
// admin TIDAK boleh dipilih lewat form pendaftaran publik)
$sqlRole    = "SELECT id_role, nama_role FROM bem_role WHERE LOWER(nama_role) IN ('kontributor') ORDER BY nama_role ASC";
$resultRole = $conn->query($sqlRole);
$daftarRole = [];
if ($resultRole) {
    while ($r = $resultRole->fetch_assoc()) {
        $daftarRole[] = $r;
    }
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $username         = trim($_POST['username'] ?? '');
    $email            = trim($_POST['email'] ?? '');
    $password         = $_POST['password'] ?? '';
    $konfirmasiPass   = $_POST['confirm_password'] ?? '';
    $id_role          = isset($_POST['id_role']) ? (int) $_POST['id_role'] : 0;

    // ---------- Validasi ----------
    if (!$pendaftaranDibuka) {
        $error = "Pendaftaran akun sedang ditutup oleh Admin.";
    } elseif ($username === '' || $email === '' || $password === '' || $konfirmasiPass === '') {
        $error = "Semua kolom wajib diisi.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Format email tidak valid.";
    } elseif (strlen($password) < 6) {
        $error = "Password minimal 6 karakter.";
    } elseif ($password !== $konfirmasiPass) {
        $error = "Konfirmasi password tidak cocok.";
    } elseif ($id_role <= 0) {
        $error = "Silakan pilih peran (role) pendaftaran.";
    } else {

        // Pastikan id_role yang dikirim benar-benar salah satu opsi yang diizinkan
        // (bukan hasil manipulasi manual, misal mencoba kirim id_role admin)
        $roleValid = false;
        foreach ($daftarRole as $r) {
            if ((int) $r['id_role'] === $id_role) {
                $roleValid = true;
                break;
            }
        }

        if (!$roleValid) {
            $error = "Peran (role) yang dipilih tidak valid.";
        } else {

            // Cek username & email belum dipakai
            $stmtCek = $conn->prepare("SELECT id_user FROM bem_user WHERE username = ? OR email = ? LIMIT 1");
            $stmtCek->bind_param("ss", $username, $email);
            $stmtCek->execute();
            $userAda = $stmtCek->get_result()->fetch_assoc();

            if ($userAda) {
                $error = "Username atau email sudah terdaftar.";
            } else {
                // is_approved default 0 -> menunggu persetujuan admin (sesuai alur yang sudah disepakati)
                $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                $stmtInsert = $conn->prepare(
                    "INSERT INTO bem_user (username, email, password, id_role, is_approved) VALUES (?, ?, ?, ?, 0)"
                );
                $stmtInsert->bind_param("sssi", $username, $email, $passwordHash, $id_role);

                if ($stmtInsert->execute()) {
                    $sukses = true;
                } else {
                    $error = "Gagal mendaftar. Silakan coba lagi.";
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, shrink-to-fit=no">
  <title>BEM-KM-UMLA - Daftar Akun</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">
  <style>
    :root {
      --primary: #0D6EFD;
      --dark: #212529;
      --gray: #6C757D;
      --border: #E5E7EB;
      --bg: #F5F6F8;
      --white: #FFFFFF;
      --footer-h: 45px;
    }
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body {
      font-family: 'Inter', system-ui, -apple-system, sans-serif;
      background: var(--bg);
      color: var(--dark);
      font-size: 0.875rem;
    }
    .login-container {
      min-height: calc(100vh - var(--footer-h));
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 1.5rem;
    }
    .login-card {
      background: var(--white);
      border: 1px solid var(--border);
      border-radius: 8px;
      padding: 2.5rem;
      width: 100%;
      max-width: 440px;
      box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
      position: relative;
    }
    .footer-bar {
      height: var(--footer-h);
      background: var(--white);
      border-top: 1px solid var(--border);
      display: flex;
      align-items: center;
      padding: 0 1.5rem;
      font-size: 0.75rem;
      color: var(--gray);
    }
    .role-option {
      border: 1px solid var(--border);
      border-radius: 6px;
      padding: 0.6rem 0.75rem;
      cursor: pointer;
      transition: border-color .15s ease, background .15s ease;
    }
    .role-option:hover {
      border-color: var(--primary);
    }
    .role-option input:checked ~ .role-label {
      color: var(--primary);
      font-weight: 600;
    }
    .role-option:has(input:checked) {
      border-color: var(--primary);
      background: #eef5ff;
    }
  </style>
  <link rel="stylesheet" href="<?php echo $baseurl; ?>/admin/style.css?v=<?php echo time(); ?>"/>
  <link rel="stylesheet" href="<?php echo $baseurl; ?>/admin/interactions.css?v=2"/>
</head>
<body>

    <!-- ==================== REGISTER PAGE ==================== -->
    <div class="login-container">
        <div class="login-card">
            <div class="text-center mb-4">
                <div class="login-logo"><img src="<?php echo $baseurl; ?>/logo.png" alt="Logo BEM-KM-UMLA"></div>
                <h4 class="fw-bold">BEM-KM-UMLA</h4>
                <p class="text-muted small">Daftar akun untuk mulai berkontribusi</p>
            </div>

            <?php if (!$pendaftaranDibuka): ?>
                <div class="alert alert-secondary p-3 small" role="alert">
                    <i class="bi bi-lock-fill me-1"></i> Pendaftaran akun baru sedang ditutup. Hubungi Admin BEM jika Anda perlu akses.
                </div>
                <a href="login.php" class="btn btn-primary w-100">Kembali ke Halaman Login</a>
            <?php elseif ($sukses): ?>
                <div class="alert alert-success p-3 small" role="alert">
                    <i class="bi bi-check-circle-fill me-1"></i>
                    Pendaftaran berhasil! Akun Anda akan aktif setelah disetujui oleh Admin.
                </div>
                <a href="login.php" class="btn btn-primary w-100">Kembali ke Halaman Login</a>
            <?php else: ?>

                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger p-2 small text-center" role="alert">
                        <i class="bi bi-exclamation-triangle-fill me-1"></i>
                        <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="">
                    <div class="mb-3">
                        <label class="form-label small fw-medium">Username</label>
                        <input type="text" name="username" class="form-control" placeholder="username"
                               value="<?= isset($username) ? htmlspecialchars($username) : '' ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-medium">Email</label>
                        <input type="email" name="email" class="form-control" placeholder="email"
                               value="<?= isset($email) ? htmlspecialchars($email) : '' ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-medium">Password</label>
                        <input type="password" name="password" class="form-control" placeholder="••••••••" required>
                        <div class="form-text">Minimal 6 karakter.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-medium">Konfirmasi Password</label>
                        <input type="password" name="confirm_password" class="form-control" placeholder="••••••••" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-medium d-block mb-2">Daftar sebagai</label>
                        <?php if (!empty($daftarRole)): ?>
                            <?php foreach ($daftarRole as $r): ?>
                                <label class="role-option d-flex align-items-center gap-2 mb-2">
                                    <input type="radio" name="id_role" value="<?= (int) $r['id_role'] ?>"
                                           <?= (isset($id_role) && $id_role === (int) $r['id_role']) ? 'checked' : '' ?> required>
                                    <span class="role-label small"><?= htmlspecialchars(ucfirst($r['nama_role'])) ?></span>
                                </label>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p class="text-muted small">Belum ada role yang bisa dipilih. Hubungi admin.</p>
                        <?php endif; ?>
                    </div>

                    <div class="alert alert-info p-2 small mb-3">
                        <i class="bi bi-info-circle me-1"></i>
                        Akun baru perlu disetujui Admin sebelum bisa digunakan untuk login.
                    </div>

                    <button type="submit" class="btn btn-primary w-100">Daftar</button>
                </form>

                <p class="text-center small text-muted mt-3 mb-0">
                    Sudah punya akun? <a href="login.php">Masuk di sini</a>
                </p>
            <?php endif; ?>
        </div>
    </div>

    <!-- FOOTER -->
    <div class="footer-bar">
        <span>© 2025 Bulban Parts Admin. All rights reserved.</span>
        <span class="ms-auto">v2.1.0</span>
    </div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>