<?php
include_once __DIR__ . '/../baseurl.php';
include_once __DIR__ . '/../config.php';
include_once __DIR__ . '/../helpers.php';
if (session_status() === PHP_SESSION_NONE) { session_name('bem_sid'); session_start(); }

// Keamanan ekstra: Jika sudah login tapi memaksa akses login.php, lempar kembali ke index
if (isset($_SESSION['id_user'])) {
    header("Location: index.php");
    exit();
}

$error = '';
if (($_GET['info'] ?? '') === 'nonaktif') {
    $error = "Sesi berakhir atau akun Anda dinonaktifkan. Silakan login kembali atau hubungi Admin.";
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $email      = trim((string) ($_POST['email'] ?? ''));
    $pass_input = (string) ($_POST['password'] ?? '');
    $maksGagal  = max(1, (int) setting('login_maks_gagal', '5'));

    if (batas_hitung('login', 15) >= $maksGagal) {
        // Terlalu banyak percobaan gagal dari IP ini
        $error = "Terlalu banyak percobaan login gagal. Coba lagi dalam 15 menit.";
    } else {
        // u.* supaya tetap jalan walau kolom baru (is_active, last_login) belum dimigrasi
        $stmt = $conn->prepare(
            "SELECT u.*, r.nama_role
             FROM bem_user u
             LEFT JOIN bem_role r ON u.id_role = r.id_role
             WHERE u.email = ?"
        );
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        $passOk      = false;
        $perluRehash = false;

        if ($user) {
            $tersimpan = (string) $user['password'];
            if (password_verify($pass_input, $tersimpan)) {
                $passOk      = true;
                $perluRehash = password_needs_rehash($tersimpan, PASSWORD_DEFAULT);
            } elseif (strlen($tersimpan) === 32 && ctype_xdigit($tersimpan)
                      && hash_equals(strtolower($tersimpan), md5($pass_input))) {
                // Password lama (MD5): diterima sekali, lalu otomatis diganti hash yang aman
                $passOk      = true;
                $perluRehash = true;
            }
        } else {
            // Samakan waktu respons agar email yang tidak terdaftar tidak mudah ditebak
            password_verify($pass_input, '$2y$10$MgD7b31xnccP3M10W9DJiudGd53i1XuD17f7LOsARCXU5cAu.xUh2');
        }

        if (!$passOk) {
            batas_catat('login');
            catat_log('login_gagal', 'user', null, 'Email: ' . teks_potong($email, 100));
            $error = "Email atau Password salah.";
        } elseif ((int) $user['is_approved'] !== 1) {
            $error = "Akun Anda belum disetujui oleh Admin.";
        } elseif (array_key_exists('is_active', $user) && (int) $user['is_active'] !== 1) {
            $error = "Akun Anda dinonaktifkan. Hubungi Admin.";
        } else {
            if ($perluRehash) {
                $hashBaru = password_hash($pass_input, PASSWORD_DEFAULT);
                $up = $conn->prepare("UPDATE bem_user SET password = ? WHERE id_user = ?");
                $up->bind_param("si", $hashBaru, $user['id_user']);
                $up->execute();
            }

            session_regenerate_id(true);
            $_SESSION['id_user']  = $user['id_user'];
            $_SESSION['email']    = $user['email'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['id_role']  = $user['id_role'];
            $_SESSION['role']     = $user['nama_role'];

            if (array_key_exists('last_login', $user)) {
                $conn->query("UPDATE bem_user SET last_login = NOW() WHERE id_user = " . (int) $user['id_user']);
            }
            batas_reset('login');
            catat_log('login', 'user', (int) $user['id_user'], 'Login berhasil');

            header("Location: dashboard.php");
            exit();
        }
    }
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, shrink-to-fit=no">
  <title>BEM-KM-UMLA Admin - Dashboard</title>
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
    /* LOGIN */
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
      max-width: 400px;
      box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05 );
    }
        /* FOOTER */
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

    .login-card {
      position: relative;
    }
    .login-card::before {
      content: '';
      position: absolute;
      top: -12px; right: 20px;
      background: white;
      padding: 0 10px;
      font-size: 20px;
    }
    
  </style>
  <link rel="stylesheet" href="<?php echo $baseurl; ?>/admin/style.css?v=<?php echo time(); ?>"/>
  <link rel="stylesheet" href="<?php echo $baseurl; ?>/admin/interactions.css?v=2"/>
</head>
<body>

    <!-- ==================== LOGIN PAGE ==================== -->
    <div class="login-container">
        <div class="login-card">
            <div class="text-center mb-4">
            <div class="login-logo"><img src="<?php echo $baseurl; ?>/logo.png" alt="Logo BEM-KM-UMLA"></div>
            <h4 class="fw-bold">BEM-KM-UMLA</h4>
            <p class="text-muted small">Masuk ke panel admin</p>
            </div>
            
            <?php if(!empty($error)): ?>
                <div class="alert alert-danger p-2 small text-center" role="alert">
                  <i class="bi bi-exclamation-triangle-fill me-1"></i> 
                  <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="">
            <div class="mb-3">
                <label class="form-label small fw-medium">Email</label>
                <input type="email" name="email" class="form-control" placeholder="email" required>
            </div>
            <div class="mb-3">
                <label class="form-label small fw-medium">Password</label>
                <input type="password" name="password" class="form-control" placeholder="••••••••" required>
            </div>
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" checked>
                    <label class="form-check-label small">Ingat saya</label>
                </div>
                <a href="#" class="small">Lupa password?</a>
            </div>
            <button type="submit" class="btn btn-primary w-100">Masuk</button>
            belum punya akun?
            <a href="register.php" class="btn btn-outline-secondary w-100 mt-2">Buat Akun</a>
            </form>
        </div>
    </div>

    <!-- FOOTER -->
    <div class="footer-bar">
        <span>© 2026 BEM-KM-UMLA Admin. All rights reserved.</span>
        <span class="ms-auto">v2.1.0 • Server Time: 14:30 WIB</span>
    </div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>