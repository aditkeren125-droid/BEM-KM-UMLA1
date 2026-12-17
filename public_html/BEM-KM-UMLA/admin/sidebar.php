<?php
if (!isset($user) || !isset($nama_role)) {
  $id_user = $_SESSION['id_user'] ?? 0;

  $stmt = $conn->prepare("SELECT id_user, email, username, id_role, is_approved FROM bem_user WHERE id_user = ?");
  $stmt->bind_param("i", $id_user);
  $stmt->execute();
  $result = $stmt->get_result();
  $user = $result->fetch_assoc();

  $stmt2 = $conn->prepare("SELECT nama_role FROM bem_role WHERE id_role = ?");
  $stmt2->bind_param("i", $user['id_role']);
  $stmt2->execute();
  $result2 = $stmt2->get_result();
  $role = $result2->fetch_assoc();
  $nama_role = $role['nama_role'] ?? 'Unknown';

  $username  = $user['username'] ?? 'User';
  $email     = $user['email'] ?? '';
  $isApprove = $user['is_approved'] ?? 0;
}

$role_lower = strtolower($nama_role);

function isActive($page) {
  global $active_page;
  return $active_page === $page ? 'active' : '';
}
?>

<!-- SIDEBAR -->
<aside class="sidebar" id="sidebar">
  <div class="logo sticky-top">
    <a class="brand" href="<?php echo $baseurl; ?>/admin/dashboard.php" onclick="if (document.getElementById('sidebar').classList.contains('collapsed')) { toggleSidebar(); return false; }">
      <span class="brand-mark"><img src="<?php echo $baseurl; ?>/logo.png" alt="Logo"></span>
      <span class="brand-text"><b>BEM-KM-UMLA</b><small>Panel Admin</small></span>
    </a>
    <button class="collapse-btn" onclick="toggleSidebar()" title="Ciutkan / buka sidebar">
      <span id="sidebarToggleLabel">Ciutkan</span>
    </button>
  </div>
  <nav>
    <div class="section-title">Home</div>
    <a href="<?php echo $baseurl; ?>/admin/dashboard.php" class="nav-link <?= isActive('dashboard'); ?>">
      <i class="bi bi-speedometer2"></i> <span>Dashboard</span>
    </a>

    <div class="section-title">Konten</div>
    <a href="<?php echo $baseurl; ?>/admin/tulis_berita.php" class="nav-link <?= isActive('tulis_berita'); ?>">
      <i class="bi bi-pencil-square"></i> <span>Tulis Berita</span>
    </a>
    <a href="<?php echo $baseurl; ?>/admin/data_artikel.php" class="nav-link <?= isActive('artikel'); ?>">
      <i class="bi bi-file-earmark-text"></i> <span>Daftar Artikel</span>
    </a>

    <?php if (in_array($role_lower, ['editor', 'admin'], true)): ?>
      <a href="<?php echo $baseurl; ?>/admin/pending_review.php" class="nav-link <?= isActive('pending_review'); ?>">
        <i class="bi bi-hourglass-split"></i> <span>Perlu Direview</span>
      </a>
      <a href="<?php echo $baseurl; ?>/admin/data_komentar.php" class="nav-link <?= isActive('data_komentar'); ?>">
        <i class="bi bi-chat-left-text"></i> <span>Daftar Komentar</span>
      </a>
    <?php endif; ?>

    <?php if ($role_lower === 'admin'): ?>
      <a href="<?php echo $baseurl; ?>/admin/kategori.php" class="nav-link <?= isActive('kategori'); ?>">
        <i class="bi bi-grid"></i> <span>Kategori</span>
      </a>
      <a href="<?php echo $baseurl; ?>/admin/tag.php" class="nav-link <?= isActive('tag'); ?>">
        <i class="bi bi-tags"></i> <span>Tag Berita</span>
      </a>
      <a href="<?php echo $baseurl; ?>/admin/media.php" class="nav-link <?= isActive('media'); ?>">
        <i class="bi bi-images"></i> <span>Media</span>
      </a>
    <?php endif; ?>

    <?php if (in_array($role_lower, ['editor', 'admin'], true)): ?>
      <?php
      $rowAspBaru = db_one("SELECT COUNT(*) AS jumlah FROM bem_aspirasi WHERE status = 'baru'");
      $jmlAspBaru = $rowAspBaru ? (int) $rowAspBaru['jumlah'] : 0;
      ?>
      <div class="section-title">Layanan &amp; Organisasi</div>
      <a href="<?php echo $baseurl; ?>/admin/aspirasi.php" class="nav-link <?= isActive('aspirasi'); ?>">
        <i class="bi bi-megaphone"></i> <span>Aspirasi Mahasiswa</span>
        <?php if ($jmlAspBaru > 0): ?><span class="badge bg-danger ms-auto"><?= $jmlAspBaru; ?></span><?php endif; ?>
      </a>
      <?php if ($role_lower === 'admin'): ?>
        <a href="<?php echo $baseurl; ?>/admin/agenda.php" class="nav-link <?= isActive('agenda'); ?>">
          <i class="bi bi-calendar-event"></i> <span>Agenda Kegiatan</span>
        </a>
      <?php endif; ?>
    <?php endif; ?>

    <?php if ($role_lower === 'admin'): ?>
      <a href="<?php echo $baseurl; ?>/admin/anggota.php" class="nav-link <?= isActive('anggota'); ?>">
        <i class="bi bi-diagram-3"></i> <span>Struktur Kabinet</span>
      </a>
      <a href="<?php echo $baseurl; ?>/admin/faq.php" class="nav-link <?= isActive('faq'); ?>">
        <i class="bi bi-question-circle"></i> <span>FAQ</span>
      </a>
      <a href="<?php echo $baseurl; ?>/admin/pengumuman.php" class="nav-link <?= isActive('pengumuman'); ?>">
        <i class="bi bi-bell"></i> <span>Pengumuman</span>
      </a>

      <div class="section-title">Manajemen</div>
      <a href="<?php echo $baseurl; ?>/admin/data_user.php" class="nav-link <?= isActive('data_user'); ?>">
        <i class="bi bi-shield-lock"></i> <span>Data User</span>
      </a>
      <a href="<?php echo $baseurl; ?>/admin/pengaturan.php" class="nav-link <?= isActive('pengaturan'); ?>">
        <i class="bi bi-gear"></i> <span>Pengaturan Situs</span>
      </a>
      <a href="<?php echo $baseurl; ?>/admin/log_aktivitas.php" class="nav-link <?= isActive('log'); ?>">
        <i class="bi bi-clock-history"></i> <span>Log Aktivitas</span>
      </a>
    <?php endif; ?>

    <div class="section-title">Akun</div>
    <a href="<?php echo $baseurl; ?>/admin/profile.php" class="nav-link <?= isActive('profile'); ?>">
      <i class="bi bi-person-circle"></i> <span>My Profile</span>
    </a>
    <a href="<?php echo $baseurl; ?>/admin/logout.php" class="nav-link text-danger">
      <span>Logout</span>
    </a>
  </nav>
</aside>

<!-- MAIN -->
<div class="main-wrapper" id="mainWrapper">
  <!-- TOPBAR -->
  <div class="topbar">
    <div>
      <span class="page-title"><?php echo $page_title ?? 'Dashboard'; ?></span>
      <nav class="breadcrumb small text-muted">
        <?php if (isset($breadcrumb)): ?>
          <?php foreach ($breadcrumb as $label => $url): ?>
            <?php if ($url === 'active'): ?>
              <span class="breadcrumb-item active"><?= htmlspecialchars($label); ?></span>
            <?php else: ?>
              <a href="<?= htmlspecialchars($url); ?>" class="breadcrumb-item">
                <?= htmlspecialchars($label); ?>
              </a>
            <?php endif; ?>
          <?php endforeach; ?>
        <?php else: ?>
          <span class="breadcrumb-item active">Home</span>
          <span class="breadcrumb-item active"><?= htmlspecialchars($page_title ?? 'Dashboard'); ?></span>
        <?php endif; ?>
      </nav>
    </div>
    <div class="ms-auto d-flex align-items-center gap-3">
      <div class="d-flex align-items-center gap-2">
        <div class="rounded-circle bg-primary text-black d-flex align-items-center justify-content-center" style="width:32px;height:32px;font-weight:300;">
          <?= strtoupper(substr($username, 0, 2)) ?>
        </div>
        <div class="d-none d-sm-block">
          <span class="small fw-medium d-block"><?= htmlspecialchars($username) ?></span>
          <span class="small text-muted"><?= htmlspecialchars(ucfirst($nama_role)) ?></span>
        </div>
      </div>

      <span class="small text-muted"><?= date('D, d M Y') ?></span>
    </div>
  </div>