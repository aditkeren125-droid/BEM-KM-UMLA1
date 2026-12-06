<?php
// admin/faq.php -- kelola FAQ (khusus admin)
require_once '_lib.php';
$me = admin_gate(['admin']);

$errors = [];
$edit   = null;
$idEdit = isset($_GET['edit']) ? (int) $_GET['edit'] : 0;
if ($idEdit > 0) {
    $edit = db_one("SELECT * FROM bem_faq WHERE id_faq = ?", [$idEdit]);
}
$form = [
    'pertanyaan' => $edit['pertanyaan'] ?? '', 'jawaban' => $edit['jawaban'] ?? '',
    'urutan' => $edit['urutan'] ?? 0, 'is_active' => $edit ? (int) $edit['is_active'] : 1,
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';
    if (!csrf_cek()) {
        $errors[] = 'Sesi form kedaluwarsa. Muat ulang halaman lalu coba lagi.';
    } elseif ($aksi === 'hapus') {
        $hid = (int) ($_POST['id_faq'] ?? 0);
        $stmt = $conn->prepare("DELETE FROM bem_faq WHERE id_faq = ?");
        $stmt->bind_param('i', $hid);
        $stmt->execute();
        catat_log('hapus_faq', 'faq', $hid, '');
        flash_set('success', 'FAQ dihapus.');
        header('Location: faq.php');
        exit;
    } elseif ($aksi === 'simpan') {
        $sid = (int) ($_POST['id_faq'] ?? 0);
        $form['pertanyaan'] = trim((string) ($_POST['pertanyaan'] ?? ''));
        $form['jawaban']    = trim((string) ($_POST['jawaban'] ?? ''));
        $form['urutan']     = (int) ($_POST['urutan'] ?? 0);
        $form['is_active']  = isset($_POST['is_active']) ? 1 : 0;

        if ($form['pertanyaan'] === '' || $form['jawaban'] === '') {
            $errors[] = 'Pertanyaan dan jawaban wajib diisi.';
        } elseif (teks_panjang($form['pertanyaan']) > 255) {
            $errors[] = 'Pertanyaan maksimal 255 karakter.';
        } else {
            if ($sid > 0) {
                $stmt = $conn->prepare("UPDATE bem_faq SET pertanyaan=?, jawaban=?, urutan=?, is_active=? WHERE id_faq=?");
                $stmt->bind_param('ssiii', $form['pertanyaan'], $form['jawaban'], $form['urutan'], $form['is_active'], $sid);
                $stmt->execute();
                catat_log('ubah_faq', 'faq', $sid, teks_potong($form['pertanyaan'], 100));
            } else {
                $stmt = $conn->prepare("INSERT INTO bem_faq (pertanyaan, jawaban, urutan, is_active) VALUES (?,?,?,?)");
                $stmt->bind_param('ssii', $form['pertanyaan'], $form['jawaban'], $form['urutan'], $form['is_active']);
                $stmt->execute();
                catat_log('tambah_faq', 'faq', (int) $conn->insert_id, teks_potong($form['pertanyaan'], 100));
            }
            flash_set('success', 'FAQ disimpan.');
            header('Location: faq.php');
            exit;
        }
    }
}

$daftar = db_all("SELECT * FROM bem_faq ORDER BY urutan ASC, id_faq ASC");

$active_page = 'faq';
$page_title  = 'FAQ';
$breadcrumb  = ['Home' => 'dashboard.php', 'FAQ' => 'active'];
include 'header.php';
?>
<div class="content-area container-fluid">
    <div class="pt-3 mb-3"><h1 class="h3 mb-0"><i class="bi bi-question-circle"></i> Pertanyaan Umum (FAQ)</h1></div>
    <?php echo flash_tampil(); ?>
    <?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $m): ?><li><?php echo e($m); ?></li><?php endforeach; ?></ul></div><?php endif; ?>

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card"><div class="card-body">
                <table class="table table-hover align-middle mb-0">
                    <thead><tr><th>#</th><th>Pertanyaan</th><th></th></tr></thead>
                    <tbody>
                    <?php if ($daftar): foreach ($daftar as $r): ?>
                        <tr class="<?php echo $r['is_active'] ? '' : 'table-secondary'; ?>">
                            <td><?php echo (int) $r['urutan']; ?></td>
                            <td>
                                <div class="fw-medium"><?php echo e($r['pertanyaan']); ?></div>
                                <div class="small text-muted"><?php echo e(teks_potong($r['jawaban'], 110)); ?></div>
                                <?php if (!$r['is_active']): ?><span class="badge bg-secondary">Disembunyikan</span><?php endif; ?>
                            </td>
                            <td class="text-end text-nowrap">
                                <a class="btn btn-sm btn-outline-primary" href="?edit=<?php echo (int) $r['id_faq']; ?>"><i class="bi bi-pencil"></i></a>
                                <form method="POST" class="d-inline" onsubmit="return confirm('Hapus FAQ ini?');">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="aksi" value="hapus">
                                    <input type="hidden" name="id_faq" value="<?php echo (int) $r['id_faq']; ?>">
                                    <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; else: ?>
                        <tr><td colspan="3" class="text-center text-muted py-4">Belum ada FAQ.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div></div>
        </div>
        <div class="col-lg-5">
            <form method="POST" class="card">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="aksi" value="simpan">
                <input type="hidden" name="id_faq" value="<?php echo $edit ? (int) $edit['id_faq'] : 0; ?>">
                <div class="card-header"><?php echo $edit ? 'Edit FAQ' : 'Tambah FAQ'; ?></div>
                <div class="card-body">
                    <div class="mb-2"><label class="form-label small">Pertanyaan *</label>
                        <input type="text" name="pertanyaan" class="form-control form-control-sm" maxlength="255" required value="<?php echo e($form['pertanyaan']); ?>"></div>
                    <div class="mb-2"><label class="form-label small">Jawaban *</label>
                        <textarea name="jawaban" rows="5" class="form-control form-control-sm" required><?php echo e($form['jawaban']); ?></textarea></div>
                    <div class="mb-2"><label class="form-label small">Urutan (kecil tampil dulu)</label>
                        <input type="number" name="urutan" class="form-control form-control-sm" value="<?php echo (int) $form['urutan']; ?>"></div>
                    <div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="is_active" id="fa" <?php echo $form['is_active'] ? 'checked' : ''; ?>>
                        <label class="form-check-label small" for="fa">Tampilkan di situs</label></div>
                    <button class="btn btn-primary w-100" type="submit">Simpan</button>
                    <?php if ($edit): ?><a class="btn btn-link w-100" href="faq.php">Batal edit</a><?php endif; ?>
                </div>
            </form>
        </div>
    </div>
</div>
<?php include 'footer.php'; ?>
