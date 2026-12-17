<?php
// admin/anggota.php -- struktur kabinet / pengurus (khusus admin)
require_once '_lib.php';
$me = admin_gate(['admin']);

$periodeAktif = setting('periode_aktif', date('Y') . '/' . (date('Y') + 1));
$errors = [];
$edit   = null;
$idEdit = isset($_GET['edit']) ? (int) $_GET['edit'] : 0;
if ($idEdit > 0) {
    $edit = db_one("SELECT * FROM bem_anggota WHERE id_anggota = ?", [$idEdit]);
}

$form = [
    'nama' => $edit['nama'] ?? '', 'jabatan' => $edit['jabatan'] ?? '', 'divisi' => $edit['divisi'] ?? '',
    'periode' => $edit['periode'] ?? $periodeAktif, 'urutan' => $edit['urutan'] ?? 0,
    'instagram' => $edit['instagram'] ?? '',
    'tampil_beranda' => $edit ? (int) $edit['tampil_beranda'] : 0,
    'is_active' => $edit ? (int) $edit['is_active'] : 1,
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    if (!csrf_cek()) {
        $errors[] = 'Sesi form kedaluwarsa. Muat ulang halaman lalu coba lagi.';

    } elseif ($aksi === 'hapus') {
        $hid = (int) ($_POST['id_anggota'] ?? 0);
        $row = db_one("SELECT nama, foto FROM bem_anggota WHERE id_anggota = ?", [$hid]);
        if ($row) {
            $stmt = $conn->prepare("DELETE FROM bem_anggota WHERE id_anggota = ?");
            $stmt->bind_param('i', $hid);
            $stmt->execute();
            hapus_upload($row['foto']);
            catat_log('hapus_anggota', 'anggota', $hid, $row['nama']);
            flash_set('success', 'Anggota dihapus.');
        }
        header('Location: anggota.php');
        exit;

    } elseif ($aksi === 'simpan') {
        $sid = (int) ($_POST['id_anggota'] ?? 0);
        foreach (['nama', 'jabatan', 'divisi', 'periode', 'instagram'] as $k) {
            $form[$k] = trim((string) ($_POST[$k] ?? ''));
        }
        $form['urutan']         = (int) ($_POST['urutan'] ?? 0);
        $form['tampil_beranda'] = isset($_POST['tampil_beranda']) ? 1 : 0;
        $form['is_active']      = isset($_POST['is_active']) ? 1 : 0;

        if ($form['nama'] === '' || $form['jabatan'] === '') {
            $errors[] = 'Nama dan jabatan wajib diisi.';
        }
        if (!preg_match('~^\d{4}/\d{4}$~', $form['periode'])) {
            $errors[] = 'Periode harus berformat 2026/2027.';
        }

        $up = upload_gambar('foto', 'anggota', 300 * 1024);
        if (!$up['ok']) {
            $errors[] = $up['error'];
        }

        if (!$errors) {
            $nama = teks_potong($form['nama'], 120);
            $jab  = teks_potong($form['jabatan'], 120);
            $div  = teks_potong($form['divisi'], 120);
            $ig   = teks_potong(ltrim($form['instagram'], '@ '), 80);

            if ($sid > 0) {
                $lama = db_one("SELECT foto FROM bem_anggota WHERE id_anggota = ?", [$sid]);
                $foto = $up['file'] !== '' ? $up['file'] : ($lama['foto'] ?? null);
                $stmt = $conn->prepare(
                    "UPDATE bem_anggota SET nama=?, jabatan=?, divisi=?, periode=?, foto=?, instagram=?, urutan=?, tampil_beranda=?, is_active=? WHERE id_anggota=?"
                );
                $stmt->bind_param('ssssssiiii', $nama, $jab, $div, $form['periode'], $foto, $ig,
                    $form['urutan'], $form['tampil_beranda'], $form['is_active'], $sid);
                $stmt->execute();
                if ($up['file'] !== '' && !empty($lama['foto'])) {
                    hapus_upload($lama['foto']);
                }
                catat_log('ubah_anggota', 'anggota', $sid, $nama . ' - ' . $jab);
                flash_set('success', 'Data anggota diperbarui.');
            } else {
                $foto = $up['file'] !== '' ? $up['file'] : null;
                $stmt = $conn->prepare(
                    "INSERT INTO bem_anggota (nama, jabatan, divisi, periode, foto, instagram, urutan, tampil_beranda, is_active)
                     VALUES (?,?,?,?,?,?,?,?,?)"
                );
                $stmt->bind_param('ssssssiii', $nama, $jab, $div, $form['periode'], $foto, $ig,
                    $form['urutan'], $form['tampil_beranda'], $form['is_active']);
                $stmt->execute();
                catat_log('tambah_anggota', 'anggota', (int) $conn->insert_id, $nama . ' - ' . $jab);
                flash_set('success', 'Anggota ditambahkan.');
            }
            header('Location: anggota.php?periode=' . urlencode($form['periode']));
            exit;
        } elseif ($up['file'] !== '') {
            hapus_upload($up['file']);
        }
    }
}

// Daftar periode yang ada + periode aktif
$periodeList = array_column(db_all("SELECT DISTINCT periode FROM bem_anggota ORDER BY periode DESC"), 'periode');
if (!in_array($periodeAktif, $periodeList, true)) {
    array_unshift($periodeList, $periodeAktif);
}
$periodePilih = (string) ($_GET['periode'] ?? $periodeAktif);
if (!in_array($periodePilih, $periodeList, true)) {
    $periodePilih = $periodeAktif;
}
$daftar = db_all("SELECT * FROM bem_anggota WHERE periode = ? ORDER BY urutan ASC, id_anggota ASC", [$periodePilih]);

$active_page = 'anggota';
$page_title  = 'Struktur Kabinet';
$breadcrumb  = ['Home' => 'dashboard.php', 'Struktur Kabinet' => 'active'];
include 'header.php';
?>

<div class="content-area container-fluid">
    <div class="d-flex justify-content-between flex-wrap align-items-center pt-3 mb-3 gap-2">
        <h1 class="h3 mb-0"><i class="bi bi-diagram-3"></i> <?php echo e($page_title); ?></h1>
        <div class="d-flex gap-2">
            <form method="GET" class="d-flex gap-2">
                <select name="periode" class="form-select form-select-sm" onchange="this.form.submit()">
                    <?php foreach ($periodeList as $p): ?>
                        <option value="<?php echo e($p); ?>" <?php echo $p === $periodePilih ? 'selected' : ''; ?>>Periode <?php echo e($p); ?></option>
                    <?php endforeach; ?>
                </select>
            </form>
            <a href="export.php?jenis=anggota" class="btn btn-sm btn-outline-success"><i class="bi bi-file-earmark-excel"></i> Ekspor</a>
        </div>
    </div>

    <?php echo flash_tampil(); ?>
    <?php if ($errors): ?>
        <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $m): ?><li><?php echo e($m); ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card"><div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead><tr><th>#</th><th></th><th>Nama / Jabatan</th><th>Divisi</th><th></th></tr></thead>
                        <tbody>
                        <?php if ($daftar): foreach ($daftar as $r): ?>
                            <tr class="<?php echo $r['is_active'] ? '' : 'table-secondary'; ?>">
                                <td><?php echo (int) $r['urutan']; ?></td>
                                <td style="width:50px;">
                                    <?php if ($r['foto']): ?>
                                        <img src="<?php echo e(url_upload($r['foto'])); ?>" alt="" class="rounded-circle" style="width:40px;height:40px;object-fit:cover;">
                                    <?php else: ?>
                                        <span class="badge bg-secondary rounded-circle" style="width:40px;height:40px;line-height:28px;"><?php echo e(strtoupper(teks_potong($r['nama'], 1))); ?></span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="fw-medium"><?php echo e($r['nama']); ?></div>
                                    <div class="small text-muted"><?php echo e($r['jabatan']); ?></div>
                                    <?php if ($r['tampil_beranda']): ?><span class="badge bg-info text-dark">Beranda</span><?php endif; ?>
                                    <?php if (!$r['is_active']): ?><span class="badge bg-secondary">Disembunyikan</span><?php endif; ?>
                                </td>
                                <td class="small"><?php echo e($r['divisi']); ?></td>
                                <td class="text-end text-nowrap">
                                    <a class="btn btn-sm btn-outline-primary" href="?edit=<?php echo (int) $r['id_anggota']; ?>&amp;periode=<?php echo e(urlencode($periodePilih)); ?>"><i class="bi bi-pencil"></i></a>
                                    <form method="POST" class="d-inline" onsubmit="return confirm('Hapus anggota ini?');">
                                        <?php echo csrf_field(); ?>
                                        <input type="hidden" name="aksi" value="hapus">
                                        <input type="hidden" name="id_anggota" value="<?php echo (int) $r['id_anggota']; ?>">
                                        <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; else: ?>
                            <tr><td colspan="5" class="text-center text-muted py-4">Belum ada anggota pada periode ini.</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <p class="small text-muted mt-3 mb-0">
                    Situs publik menampilkan periode aktif (<strong><?php echo e($periodeAktif); ?></strong>). Ganti periode aktif di menu Pengaturan Situs saat kabinet berganti; data periode lama tetap tersimpan sebagai arsip.
                </p>
            </div></div>
        </div>

        <div class="col-lg-5">
            <form method="POST" enctype="multipart/form-data" class="card">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="aksi" value="simpan">
                <input type="hidden" name="id_anggota" value="<?php echo $edit ? (int) $edit['id_anggota'] : 0; ?>">
                <div class="card-header"><?php echo $edit ? 'Edit Anggota' : 'Tambah Anggota'; ?></div>
                <div class="card-body">
                    <div class="mb-2"><label class="form-label small">Nama *</label>
                        <input type="text" name="nama" class="form-control form-control-sm" maxlength="120" required value="<?php echo e($form['nama']); ?>"></div>
                    <div class="mb-2"><label class="form-label small">Jabatan *</label>
                        <input type="text" name="jabatan" class="form-control form-control-sm" maxlength="120" required value="<?php echo e($form['jabatan']); ?>"></div>
                    <div class="mb-2"><label class="form-label small">Divisi / Kementerian</label>
                        <input type="text" name="divisi" class="form-control form-control-sm" maxlength="120" value="<?php echo e($form['divisi']); ?>"></div>
                    <div class="row g-2 mb-2">
                        <div class="col-6"><label class="form-label small">Periode *</label>
                            <input type="text" name="periode" class="form-control form-control-sm" placeholder="2026/2027" required value="<?php echo e($form['periode']); ?>"></div>
                        <div class="col-6"><label class="form-label small">Urutan tampil</label>
                            <input type="number" name="urutan" class="form-control form-control-sm" value="<?php echo (int) $form['urutan']; ?>"></div>
                    </div>
                    <div class="mb-2"><label class="form-label small">Instagram</label>
                        <input type="text" name="instagram" class="form-control form-control-sm" placeholder="username tanpa @" maxlength="80" value="<?php echo e($form['instagram']); ?>"></div>
                    <div class="mb-2"><label class="form-label small">Foto (JPG/PNG/WEBP, maks 300 KB)</label>
                        <input type="file" name="foto" accept="image/jpeg,image/png,image/webp" class="form-control form-control-sm">
                        <?php if ($edit && $edit['foto']): ?><img src="<?php echo e(url_upload($edit['foto'])); ?>" alt="" class="img-thumbnail mt-2" style="max-height:70px;"><?php endif; ?>
                    </div>
                    <div class="form-check"><input class="form-check-input" type="checkbox" name="tampil_beranda" id="tb" <?php echo $form['tampil_beranda'] ? 'checked' : ''; ?>>
                        <label class="form-check-label small" for="tb">Tampilkan di beranda (disarankan maks. 3 orang)</label></div>
                    <div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="is_active" id="ia" <?php echo $form['is_active'] ? 'checked' : ''; ?>>
                        <label class="form-check-label small" for="ia">Tampilkan di situs</label></div>
                    <button class="btn btn-primary w-100" type="submit">Simpan</button>
                    <?php if ($edit): ?><a class="btn btn-link w-100" href="anggota.php">Batal edit</a><?php endif; ?>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>
