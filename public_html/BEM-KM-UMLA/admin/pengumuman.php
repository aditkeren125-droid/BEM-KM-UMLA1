<?php
// admin/pengumuman.php -- bar pengumuman di atas situs (khusus admin)
require_once '_lib.php';
$me = admin_gate(['admin']);

$errors = [];
$edit   = null;
$idEdit = isset($_GET['edit']) ? (int) $_GET['edit'] : 0;
if ($idEdit > 0) {
    $edit = db_one("SELECT * FROM bem_pengumuman WHERE id_pengumuman = ?", [$idEdit]);
}
$form = [
    'teks' => $edit['teks'] ?? '', 'label_tautan' => $edit['label_tautan'] ?? '', 'tautan' => $edit['tautan'] ?? '',
    'mulai' => $edit['mulai'] ?? '', 'selesai' => $edit['selesai'] ?? '', 'is_active' => $edit ? (int) $edit['is_active'] : 1,
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';
    if (!csrf_cek()) {
        $errors[] = 'Sesi form kedaluwarsa. Muat ulang halaman lalu coba lagi.';
    } elseif ($aksi === 'hapus') {
        $hid = (int) ($_POST['id_pengumuman'] ?? 0);
        $stmt = $conn->prepare("DELETE FROM bem_pengumuman WHERE id_pengumuman = ?");
        $stmt->bind_param('i', $hid);
        $stmt->execute();
        catat_log('hapus_pengumuman', 'pengumuman', $hid, '');
        flash_set('success', 'Pengumuman dihapus.');
        header('Location: pengumuman.php');
        exit;
    } elseif ($aksi === 'simpan') {
        $sid = (int) ($_POST['id_pengumuman'] ?? 0);
        foreach (['teks', 'label_tautan', 'tautan', 'mulai', 'selesai'] as $k) {
            $form[$k] = trim((string) ($_POST[$k] ?? ''));
        }
        $form['is_active'] = isset($_POST['is_active']) ? 1 : 0;
        $tglOk = function ($t) { return $t === '' || preg_match('/^\d{4}-\d{2}-\d{2}$/', $t); };

        if ($form['teks'] === '' || teks_panjang($form['teks']) > 255) {
            $errors[] = 'Teks pengumuman wajib diisi (maksimal 255 karakter).';
        }
        if ($form['tautan'] !== '' && tautan_aman($form['tautan']) === '') {
            $errors[] = 'Tautan harus diawali http://, https://, mailto:, atau /.';
        }
        if (!$tglOk($form['mulai']) || !$tglOk($form['selesai'])) {
            $errors[] = 'Format tanggal tidak valid.';
        }
        if ($form['mulai'] !== '' && $form['selesai'] !== '' && $form['selesai'] < $form['mulai']) {
            $errors[] = 'Tanggal selesai tidak boleh sebelum tanggal mulai.';
        }

        if (!$errors) {
            $label  = teks_potong($form['label_tautan'], 60);
            $mulai  = $form['mulai'] !== '' ? $form['mulai'] : null;
            $selesai = $form['selesai'] !== '' ? $form['selesai'] : null;
            $tautan = $form['tautan'] !== '' ? $form['tautan'] : null;
            if ($sid > 0) {
                $stmt = $conn->prepare("UPDATE bem_pengumuman SET teks=?, label_tautan=?, tautan=?, mulai=?, selesai=?, is_active=? WHERE id_pengumuman=?");
                $stmt->bind_param('sssssii', $form['teks'], $label, $tautan, $mulai, $selesai, $form['is_active'], $sid);
                $stmt->execute();
                catat_log('ubah_pengumuman', 'pengumuman', $sid, teks_potong($form['teks'], 100));
            } else {
                $stmt = $conn->prepare("INSERT INTO bem_pengumuman (teks, label_tautan, tautan, mulai, selesai, is_active) VALUES (?,?,?,?,?,?)");
                $stmt->bind_param('sssssi', $form['teks'], $label, $tautan, $mulai, $selesai, $form['is_active']);
                $stmt->execute();
                catat_log('tambah_pengumuman', 'pengumuman', (int) $conn->insert_id, teks_potong($form['teks'], 100));
            }
            flash_set('success', 'Pengumuman disimpan.');
            header('Location: pengumuman.php');
            exit;
        }
    }
}

$daftar  = db_all("SELECT * FROM bem_pengumuman ORDER BY id_pengumuman DESC LIMIT 100");
$hariIni = date('Y-m-d');

$active_page = 'pengumuman';
$page_title  = 'Pengumuman';
$breadcrumb  = ['Home' => 'dashboard.php', 'Pengumuman' => 'active'];
include 'header.php';
?>
<div class="content-area container-fluid">
    <div class="pt-3 mb-3"><h1 class="h3 mb-0"><i class="bi bi-bell"></i> Pengumuman Situs</h1>
        <p class="text-muted small mb-0">Pengumuman aktif terbaru tampil di bar paling atas situs publik. Jika tidak ada, bar menampilkan nama kabinet.</p></div>
    <?php echo flash_tampil(); ?>
    <?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $m): ?><li><?php echo e($m); ?></li><?php endforeach; ?></ul></div><?php endif; ?>

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card"><div class="card-body">
                <table class="table table-hover align-middle mb-0">
                    <thead><tr><th>Teks</th><th>Masa tayang</th><th></th></tr></thead>
                    <tbody>
                    <?php if ($daftar): foreach ($daftar as $r):
                        $tayang = $r['is_active']
                            && (!$r['mulai'] || $r['mulai'] <= $hariIni)
                            && (!$r['selesai'] || $r['selesai'] >= $hariIni);
                    ?>
                        <tr>
                            <td>
                                <?php echo e($r['teks']); ?>
                                <?php if ($tayang): ?><span class="badge bg-success">Tayang</span><?php endif; ?>
                                <?php if (!$r['is_active']): ?><span class="badge bg-secondary">Nonaktif</span><?php endif; ?>
                            </td>
                            <td class="small text-muted"><?php echo e(($r['mulai'] ?: 'sekarang') . ' s/d ' . ($r['selesai'] ?: 'tanpa batas')); ?></td>
                            <td class="text-end text-nowrap">
                                <a class="btn btn-sm btn-outline-primary" href="?edit=<?php echo (int) $r['id_pengumuman']; ?>"><i class="bi bi-pencil"></i></a>
                                <form method="POST" class="d-inline" onsubmit="return confirm('Hapus pengumuman ini?');">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="aksi" value="hapus">
                                    <input type="hidden" name="id_pengumuman" value="<?php echo (int) $r['id_pengumuman']; ?>">
                                    <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; else: ?>
                        <tr><td colspan="3" class="text-center text-muted py-4">Belum ada pengumuman.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div></div>
        </div>
        <div class="col-lg-5">
            <form method="POST" class="card">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="aksi" value="simpan">
                <input type="hidden" name="id_pengumuman" value="<?php echo $edit ? (int) $edit['id_pengumuman'] : 0; ?>">
                <div class="card-header"><?php echo $edit ? 'Edit Pengumuman' : 'Tambah Pengumuman'; ?></div>
                <div class="card-body">
                    <div class="mb-2"><label class="form-label small">Teks *</label>
                        <input type="text" name="teks" class="form-control form-control-sm" maxlength="255" required value="<?php echo e($form['teks']); ?>"></div>
                    <div class="row g-2 mb-2">
                        <div class="col-5"><label class="form-label small">Label tautan</label>
                            <input type="text" name="label_tautan" class="form-control form-control-sm" maxlength="60" placeholder="Daftar sekarang" value="<?php echo e($form['label_tautan']); ?>"></div>
                        <div class="col-7"><label class="form-label small">Tautan</label>
                            <input type="text" name="tautan" class="form-control form-control-sm" placeholder="https://..." value="<?php echo e($form['tautan']); ?>"></div>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-6"><label class="form-label small">Mulai tayang</label>
                            <input type="date" name="mulai" class="form-control form-control-sm" value="<?php echo e($form['mulai']); ?>"></div>
                        <div class="col-6"><label class="form-label small">Berakhir</label>
                            <input type="date" name="selesai" class="form-control form-control-sm" value="<?php echo e($form['selesai']); ?>"></div>
                    </div>
                    <div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="is_active" id="pa" <?php echo $form['is_active'] ? 'checked' : ''; ?>>
                        <label class="form-check-label small" for="pa">Aktif</label></div>
                    <button class="btn btn-primary w-100" type="submit">Simpan</button>
                    <?php if ($edit): ?><a class="btn btn-link w-100" href="pengumuman.php">Batal edit</a><?php endif; ?>
                </div>
            </form>
        </div>
    </div>
</div>
<?php include 'footer.php'; ?>
