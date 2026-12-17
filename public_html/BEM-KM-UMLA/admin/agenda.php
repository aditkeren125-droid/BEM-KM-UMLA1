<?php
// admin/agenda.php -- kelola agenda / kegiatan (admin)
require_once '_lib.php';
$me = admin_gate(['admin']);

$errors = [];
$edit   = null;
$idEdit = isset($_GET['edit']) ? (int) $_GET['edit'] : 0;
if ($idEdit > 0) {
    $edit = db_one("SELECT * FROM bem_agenda WHERE id_agenda = ?", [$idEdit]);
}

// Nilai awal form (dipakai ulang bila validasi gagal)
$form = [
    'judul' => $edit['judul'] ?? '', 'jenis' => $edit['jenis'] ?? 'Kegiatan',
    'tanggal_mulai' => $edit['tanggal_mulai'] ?? '', 'tanggal_selesai' => $edit['tanggal_selesai'] ?? '',
    'waktu' => $edit['waktu'] ?? '', 'lokasi' => $edit['lokasi'] ?? '',
    'deskripsi' => $edit['deskripsi'] ?? '', 'tujuan' => $edit['tujuan'] ?? '',
    'status' => $edit['status'] ?? 'tayang',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    if (!csrf_cek()) {
        $errors[] = 'Sesi form kedaluwarsa. Muat ulang halaman lalu coba lagi.';

    } elseif ($aksi === 'hapus') {
        $hid = (int) ($_POST['id_agenda'] ?? 0);
        $row = db_one("SELECT judul, poster FROM bem_agenda WHERE id_agenda = ?", [$hid]);
        if ($row) {
            $stmt = $conn->prepare("DELETE FROM bem_agenda WHERE id_agenda = ?");
            if ($stmt && $stmt->bind_param('i', $hid) && $stmt->execute()) {
                hapus_upload($row['poster']);
                catat_log('hapus_agenda', 'agenda', $hid, $row['judul']);
                flash_set('success', 'Agenda dihapus.');
            } else {
                flash_set('danger', 'Agenda gagal dihapus. Silakan coba lagi.');
            }
        } else {
            flash_set('warning', 'Agenda tidak ditemukan.');
        }
        header('Location: agenda.php');
        exit;

    } elseif ($aksi === 'simpan') {
        $sid = (int) ($_POST['id_agenda'] ?? 0);
        foreach (['judul', 'jenis', 'tanggal_mulai', 'tanggal_selesai', 'waktu', 'lokasi', 'deskripsi', 'tujuan'] as $k) {
            $form[$k] = trim((string) ($_POST[$k] ?? ''));
        }
        $form['status'] = (($_POST['status'] ?? '') === 'draft') ? 'draft' : 'tayang';

        $tglOk = function ($t) {
            $date = DateTime::createFromFormat('!Y-m-d', $t);
            return $date && $date->format('Y-m-d') === $t;
        };

        if ($form['judul'] === '' || teks_panjang($form['judul']) > 200) {
            $errors[] = 'Judul wajib diisi (maksimal 200 karakter).';
        }
        if ($form['jenis'] === '' || teks_panjang($form['jenis']) > 40) {
            $errors[] = 'Kategori wajib diisi (maksimal 40 karakter).';
        }
        if (!$tglOk($form['tanggal_mulai'])) {
            $errors[] = 'Tanggal mulai wajib diisi.';
        }
        if ($form['tanggal_selesai'] !== '' && (!$tglOk($form['tanggal_selesai']) || $form['tanggal_selesai'] < $form['tanggal_mulai'])) {
            $errors[] = 'Tanggal selesai tidak boleh sebelum tanggal mulai.';
        }
        if (teks_panjang($form['waktu']) > 60 || teks_panjang($form['lokasi']) > 200) {
            $errors[] = 'Waktu maksimal 60 karakter dan lokasi maksimal 200 karakter.';
        }

        $up = upload_gambar('poster', 'agenda', 300 * 1024);
        if (!$up['ok']) {
            $errors[] = $up['error'];
        }

        if (!$errors) {
            $selesai = $form['tanggal_selesai'] !== '' ? $form['tanggal_selesai'] : null;
            $jenis   = teks_potong($form['jenis'], 40);
            $waktu   = teks_potong($form['waktu'], 60);
            $lokasi  = teks_potong($form['lokasi'], 200);

            if ($sid > 0) {
                $lama = db_one("SELECT poster FROM bem_agenda WHERE id_agenda = ?", [$sid]);
                $poster = $up['file'] !== '' ? $up['file'] : ($lama['poster'] ?? null);
                $stmt = $lama ? $conn->prepare(
                    "UPDATE bem_agenda SET judul=?, jenis=?, tanggal_mulai=?, tanggal_selesai=?, waktu=?, lokasi=?, deskripsi=?, tujuan=?, poster=?, status=? WHERE id_agenda=?"
                ) : false;
                $saved = $stmt && $stmt->bind_param('ssssssssssi', $form['judul'], $jenis, $form['tanggal_mulai'], $selesai, $waktu, $lokasi,
                    $form['deskripsi'], $form['tujuan'], $poster, $form['status'], $sid) && $stmt->execute();
                if ($saved) {
                    if ($up['file'] !== '' && !empty($lama['poster'])) {
                        hapus_upload($lama['poster']);
                    }
                    catat_log('ubah_agenda', 'agenda', $sid, $form['judul']);
                    flash_set('success', 'Agenda diperbarui.');
                } else {
                    if ($up['file'] !== '') {
                        hapus_upload($up['file']);
                    }
                    $errors[] = 'Agenda gagal diperbarui: ' . ($stmt ? $stmt->error : $conn->error) . ' (jalankan database/migrations/2026_12_17_agenda_lengkap.sql di phpMyAdmin).';
                }
            } else {
                $poster = $up['file'] !== '' ? $up['file'] : null;
                $stmt = $conn->prepare(
                    "INSERT INTO bem_agenda (judul, jenis, tanggal_mulai, tanggal_selesai, waktu, lokasi, deskripsi, tujuan, poster, status)
                     VALUES (?,?,?,?,?,?,?,?,?,?)"
                );
                $saved = $stmt && $stmt->bind_param('ssssssssss', $form['judul'], $jenis, $form['tanggal_mulai'], $selesai, $waktu, $lokasi,
                    $form['deskripsi'], $form['tujuan'], $poster, $form['status']) && $stmt->execute();
                if ($saved) {
                    catat_log('tambah_agenda', 'agenda', (int) $conn->insert_id, $form['judul']);
                    flash_set('success', 'Agenda ditambahkan.');
                } else {
                    if ($up['file'] !== '') {
                        hapus_upload($up['file']);
                    }
                    $errors[] = 'Agenda gagal disimpan: ' . ($stmt ? $stmt->error : $conn->error) . ' (jalankan database/migrations/2026_12_17_agenda_lengkap.sql di phpMyAdmin).';
                }
            }
            if (!$errors) {
                header('Location: agenda.php');
                exit;
            }
        } elseif ($up['file'] !== '') {
            hapus_upload($up['file']); // validasi lain gagal, jangan tinggalkan file yatim
        }
    }
}

$kataKunciInput = $_GET['q'] ?? '';
$jenisInput = $_GET['jenis'] ?? '';
$kataKunci = is_string($kataKunciInput) ? trim($kataKunciInput) : '';
$filterJenis = is_string($jenisInput) ? trim($jenisInput) : '';
$where = ['1=1'];
$params = [];
if ($kataKunci !== '') {
    $like = '%' . addcslashes($kataKunci, '%_\\') . '%';
    $where[] = '(judul LIKE ? OR lokasi LIKE ? OR deskripsi LIKE ?)';
    array_push($params, $like, $like, $like);
}
if ($filterJenis !== '') {
    $where[] = 'jenis = ?';
    $params[] = $filterJenis;
}
$whereSql = implode(' AND ', $where);
$perHalaman = 20;
$halaman = halaman_aktif();
$jumlah = db_one("SELECT COUNT(*) AS jumlah FROM bem_agenda WHERE $whereSql", $params);
$totalAgenda = (int) ($jumlah['jumlah'] ?? 0);
$halaman = min($halaman, max(1, (int) ceil($totalAgenda / $perHalaman)));
$offset = ($halaman - 1) * $perHalaman;
$daftar = db_all("SELECT * FROM bem_agenda WHERE $whereSql ORDER BY tanggal_mulai DESC, id_agenda DESC LIMIT $perHalaman OFFSET $offset", $params);
$jenisAgenda = db_all("SELECT DISTINCT jenis FROM bem_agenda ORDER BY jenis ASC");
$hariIni = date('Y-m-d');

$active_page = 'agenda';
$page_title  = 'Agenda & Kegiatan';
$breadcrumb  = ['Home' => 'dashboard.php', 'Agenda' => 'active'];
include 'header.php';
?>

<div class="content-area container-fluid">
    <div class="d-flex justify-content-between flex-wrap align-items-center pt-3 mb-3 gap-2">
        <h1 class="h3 mb-0"><i class="bi bi-calendar-event"></i> <?php echo e($page_title); ?></h1>
        <a href="export.php?jenis=agenda" class="btn btn-outline-success"><i class="bi bi-file-earmark-excel"></i> Ekspor Excel</a>
    </div>

    <?php echo flash_tampil(); ?>
    <?php if ($errors): ?>
        <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $m): ?><li><?php echo e($m); ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card">
                <div class="card-body">
                    <form method="get" class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small" for="agenda-search">Cari kegiatan</label>
                            <input id="agenda-search" type="search" name="q" class="form-control form-control-sm" value="<?php echo e($kataKunci); ?>" placeholder="Nama, lokasi, atau deskripsi">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small" for="agenda-filter-type">Kategori</label>
                            <select id="agenda-filter-type" name="jenis" class="form-select form-select-sm">
                                <option value="">Semua kategori</option>
                                <?php foreach ($jenisAgenda as $jenis): ?>
                                    <option value="<?php echo e($jenis['jenis']); ?>" <?php echo $filterJenis === $jenis['jenis'] ? 'selected' : ''; ?>><?php echo e($jenis['jenis']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2 d-flex align-items-end">
                            <button class="btn btn-sm btn-outline-primary w-100" type="submit">Cari</button>
                        </div>
                    </form>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead><tr><th>Tanggal</th><th>Kegiatan</th><th>Status</th><th></th></tr></thead>
                            <tbody>
                            <?php if ($daftar): foreach ($daftar as $r):
                                $akhir = $r['tanggal_selesai'] ?: $r['tanggal_mulai'];
                                if ($akhir < $hariIni) { $fase = ['Selesai', 'bg-secondary']; }
                                elseif ($r['tanggal_mulai'] > $hariIni) { $fase = ['Akan datang', 'bg-primary']; }
                                else { $fase = ['Berlangsung', 'bg-success']; }
                            ?>
                                <tr>
                                    <td class="small text-nowrap"><?php echo e(tanggal_rentang($r['tanggal_mulai'], $r['tanggal_selesai'])); ?></td>
                                    <td>
                                        <div class="fw-medium"><?php echo e($r['judul']); ?></div>
                                        <div class="small text-muted"><?php echo e($r['jenis']); ?><?php echo $r['lokasi'] ? ' · ' . e($r['lokasi']) : ''; ?></div>
                                    </td>
                                    <td>
                                        <span class="badge <?php echo $fase[1]; ?>"><?php echo $fase[0]; ?></span>
                                        <?php if ($r['status'] === 'draft'): ?><span class="badge bg-warning text-dark">Draft</span><?php endif; ?>
                                    </td>
                                    <td class="text-end text-nowrap">
                                        <a class="btn btn-sm btn-outline-primary" href="?edit=<?php echo (int) $r['id_agenda']; ?>"><i class="bi bi-pencil"></i></a>
                                        <form method="POST" class="d-inline" onsubmit="return confirm('Hapus agenda ini?');">
                                            <?php echo csrf_field(); ?>
                                            <input type="hidden" name="aksi" value="hapus">
                                            <input type="hidden" name="id_agenda" value="<?php echo (int) $r['id_agenda']; ?>">
                                            <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; else: ?>
                                <tr><td colspan="4" class="text-center text-muted py-4">Belum ada agenda.</td></tr>
                            <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mt-3">
                        <span class="small text-muted"><?php echo $totalAgenda; ?> kegiatan</span>
                        <?php echo paginasi($totalAgenda, $perHalaman, $halaman); ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <form method="POST" enctype="multipart/form-data" class="card">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="aksi" value="simpan">
                <input type="hidden" name="id_agenda" value="<?php echo $edit ? (int) $edit['id_agenda'] : 0; ?>">
                <div class="card-header"><?php echo $edit ? 'Edit Agenda' : 'Tambah Agenda'; ?></div>
                <div class="card-body">
                    <div class="mb-2">
                        <label class="form-label small">Judul *</label>
                        <input type="text" name="judul" class="form-control form-control-sm" maxlength="200" required value="<?php echo e($form['judul']); ?>">
                    </div>
                    <div class="mb-2">
                        <label class="form-label small">Kategori *</label>
                        <input type="text" name="jenis" list="jenisAgenda" class="form-control form-control-sm" maxlength="40" required value="<?php echo e($form['jenis']); ?>">
                        <datalist id="jenisAgenda"><option value="Advokasi"><option value="Pengembangan"><option value="Pergerakan"><option value="Kegiatan"></datalist>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label small">Mulai *</label>
                            <input type="date" name="tanggal_mulai" class="form-control form-control-sm" required value="<?php echo e($form['tanggal_mulai']); ?>">
                        </div>
                        <div class="col-6">
                            <label class="form-label small">Selesai</label>
                            <input type="date" name="tanggal_selesai" class="form-control form-control-sm" value="<?php echo e($form['tanggal_selesai']); ?>">
                        </div>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-5">
                            <label class="form-label small">Waktu</label>
                            <input type="text" name="waktu" class="form-control form-control-sm" placeholder="09.00 WIB" maxlength="60" value="<?php echo e($form['waktu']); ?>">
                        </div>
                        <div class="col-7">
                            <label class="form-label small">Lokasi</label>
                            <input type="text" name="lokasi" class="form-control form-control-sm" maxlength="200" value="<?php echo e($form['lokasi']); ?>">
                        </div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small">Deskripsi</label>
                        <textarea name="deskripsi" rows="4" class="form-control form-control-sm"><?php echo e($form['deskripsi']); ?></textarea>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small">Tujuan kegiatan</label>
                        <textarea name="tujuan" rows="3" class="form-control form-control-sm"><?php echo e($form['tujuan']); ?></textarea>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small">Poster (JPG/PNG/WEBP, maks 300 KB)</label>
                        <input type="file" name="poster" accept="image/jpeg,image/png,image/webp" class="form-control form-control-sm"
                               onchange="if(this.files[0] && this.files[0].size > 307200){ alert('Ukuran file ' + (this.files[0].size/1024).toFixed(1) + ' KB. Batas maksimal 300 KB!'); this.value=''; }">
                        <?php if ($edit && $edit['poster']): ?>
                            <img src="<?php echo e(url_upload($edit['poster'])); ?>" alt="" class="img-thumbnail mt-2" style="max-height:80px;">
                        <?php endif; ?>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small">Status tayang</label>
                        <select name="status" class="form-select form-select-sm">
                            <option value="tayang" <?php echo $form['status'] === 'tayang' ? 'selected' : ''; ?>>Tayang di situs</option>
                            <option value="draft" <?php echo $form['status'] === 'draft' ? 'selected' : ''; ?>>Draft (disembunyikan)</option>
                        </select>
                    </div>
                    <button class="btn btn-primary w-100" type="submit">Simpan</button>
                    <?php if ($edit): ?><a class="btn btn-link w-100" href="agenda.php">Batal edit</a><?php endif; ?>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>
