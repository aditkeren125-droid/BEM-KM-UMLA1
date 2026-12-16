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
<form method="POST" class="form-komentar" action="<?php echo e($baseurl); ?>/detail_berita.php?slug=<?php echo urlencode($slug); ?>#komentar">
    <input type="hidden" name="aksi" value="komentar">
    <?php if ($parentIdUntukForm): ?>
        <input type="hidden" name="parent_id" value="<?php echo $parentIdUntukForm; ?>">
    <?php endif; ?>

    <?php if (!$id_user_login): ?>
        <div class="field-row">
            <input type="text" name="nama" id="nama-<?php echo $idUnikForm; ?>" placeholder="Nama" required>
            <input type="email" name="email" id="email-<?php echo $idUnikForm; ?>" placeholder="Email" required>
        </div>
        <input type="text" name="website" placeholder="Website (opsional)">
    <?php else: ?>
        <p class="komentar-sebagai">Berkomentar sebagai <strong><?php echo e($_SESSION['username'] ?? 'Anda'); ?></strong></p>
    <?php endif; ?>

    <textarea name="konten" id="konten-<?php echo $idUnikForm; ?>" rows="4"
              placeholder="<?php echo $parentIdUntukForm ? 'Tulis balasan Anda...' : 'Tulis komentar Anda...'; ?>" required></textarea>

    <div class="field-aksi">
        <button type="submit" class="btn btn-primary">Kirim</button>
        <?php if ($parentIdUntukForm): ?>
            <button type="button" class="chip-btn" onclick="toggleBalas(<?php echo $parentIdUntukForm; ?>)">Batal</button>
        <?php endif; ?>
    </div>
</form>
