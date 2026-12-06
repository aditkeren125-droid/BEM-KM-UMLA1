<?php
include ('../baseurl.php');
include ('../config.php');
session_start();

// Keamanan ekstra: Jika sudah login tapi memaksa akses login.php, lempar kembali ke index
if (isset($_SESSION['id_user'])) {
    header("Location: index.php");
    exit();
}

$error = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $email      = $_POST['email'];
    $pass_input = $_POST['password'];

    // JOIN ke tb_role supaya bisa langsung cek nama role-nya, bukan cuma id_role
    $stmt = $conn->prepare(
        "SELECT u.id_user, u.email, u.username, u.password, u.id_role, u.is_approved, r.nama_role
         FROM tb_user u
         LEFT JOIN tb_role r ON u.id_role = r.id_role
         WHERE u.email = ?"
    );
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    $user   = $result->fetch_assoc();

    // Jika email ditemukan
    if ($user) {
        // Verifikasi password menggunakan MD5
        if (md5($pass_input) === $user['password']) {

            // Cek apakah akun sudah disetujui admin
            if ($user['is_approved'] != 1) {
                $error = "Akun Anda belum disetujui oleh Admin.";
            } else {
                // Set Sesi Login
                $_SESSION['id_user']  = $user['id_user'];
                $_SESSION['email']    = $user['email'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['id_role']  = $user['id_role'];
                $_SESSION['role']     = $user['nama_role'];

                // Arahkan ke dashboard
                header("Location: dashboard.php");
                exit();
            }
        } else {
            $error = "Email atau Password salah.";
        }
    } else {
        $error = "Email atau Password salah.";
    }

    $stmt->close();
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, shrink-to-fit=no">
  <title>PojokLogika Admin - Dashboard</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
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
</head>
<body>

    <!-- ==================== LOGIN PAGE ==================== -->
    <div class="login-container">
        <div class="login-card">
            <div class="text-center mb-4">
            <h4 class="fw-bold">⚡ PojokLogika </h4>
            <p class="text-muted small">Sign in to your dashboard</p>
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
                    <label class="form-check-label small">Remember me</label>
                </div>
                <a href="#" class="small">Forgot password?</a>
            </div>
            <button type="submit" class="btn btn-primary w-100">Sign In</button>
            belum punya akun?
            <a href="register.php" class="btn btn-outline-secondary w-100 mt-2">Create Account</a>
            </form>
        </div>
    </div>

    <!-- FOOTER -->
    <div class="footer-bar">
        <span>© 2025 Bulban Parts Admin. All rights reserved.</span>
        <span class="ms-auto">v2.1.0 • Server Time: 14:30 WIB</span>
    </div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>