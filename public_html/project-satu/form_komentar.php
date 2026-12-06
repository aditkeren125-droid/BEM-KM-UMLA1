<?php
// ==========================================
// File ini adalah PARTIAL, hanya dipanggil lewat include dari detail_berita.php.
// Variabel berikut sudah tersedia dari file pemanggil (diwariskan lewat include):
//   $slug            - slug artikel yang sedang dibuka
//   $id_user_login    - id user kalau sedang login, null kalau guest
//   $komentar         - HANYA ada kalau form ini dipanggil sebagai form BALASAN
//                        (dari dalam foreach komentar utama di detail_berita.php)
//   $parent_id_form   - HANYA ada kalau form ini dipanggil sebagai form KOMENTAR UTAMA
//                        (sengaja di-set null sebelum include)
// ==========================================

// Tentukan parent_id untuk form ini: kalau ada $komentar berarti ini form balas,
// kalau tidak, pakai $parent_id_form (null untuk komentar utama).
$parentIdUntukForm = isset($komentar['id_komentar']) ? (int) $komentar['id_komentar'] : ($parent_id_form ?? null);
$idUnikForm         = $parentIdUntukForm ? 'balas-' . $parentIdUntukForm : 'utama';
?>
<form method="POST" action="detail_berita.php?slug=<?php echo urlencode($slug); ?>#komentar">
    <input type="hidden" name="aksi" value="komentar">
    <?php if ($parentIdUntukForm): ?>
        <input type="hidden" name="parent_id" value="<?php echo $parentIdUntukForm; ?>">
    <?php endif; ?>

    <?php if (!$id_user_login): ?>
        <div class="row g-2 mb-2">
            <div class="col-md-6">
                <input type="text" name="nama" id="nama-<?php echo $idUnikForm; ?>"
                       class="form-control form-control-sm" placeholder="Nama" required>
            </div>
            <div class="col-md-6">
                <input type="email" name="email" id="email-<?php echo $idUnikForm; ?>"
                       class="form-control form-control-sm" placeholder="Email" required>
            </div>
        </div>
        <div class="mb-2">
            <input type="text" name="website" class="form-control form-control-sm" placeholder="Website (opsional)">
        </div>
    <?php else: ?>
        <p class="small text-muted mb-2">
            Berkomentar sebagai <strong><?php echo htmlspecialchars($_SESSION['username'] ?? 'Anda'); ?></strong>
        </p>
    <?php endif; ?>

    <div class="mb-2">
        <textarea name="konten" id="konten-<?php echo $idUnikForm; ?>"
                  class="form-control form-control-sm" rows="3"
                  placeholder="<?php echo $parentIdUntukForm ? 'Tulis balasan Anda...' : 'Tulis komentar Anda...'; ?>" required></textarea>
    </div>

    <button type="submit" class="btn btn-sm btn-primary">
        <i class="fas fa-paper-plane"></i> Kirim
    </button>
    <?php if ($parentIdUntukForm): ?>
        <button type="button" class="btn btn-sm btn-outline-secondary" onclick="toggleBalas(<?php echo $parentIdUntukForm; ?>)">
            Batal
        </button>
    <?php endif; ?>
</form>