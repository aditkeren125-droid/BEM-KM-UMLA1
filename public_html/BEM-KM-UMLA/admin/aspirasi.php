<?php
// admin/aspirasi.php -- daftar aspirasi mahasiswa (admin & editor)
require_once '_lib.php';
$me = admin_gate(['admin', 'editor']);

$statusLabel = aspirasi_status();
$katLabel    = aspirasi_kategori();
$prioLabel   = aspirasi_prioritas();

[$where, $params] = aspirasi_filter($_GET);

$perHal = 15;
$hal    = halaman_aktif();
$offset = ($hal - 1) * $perHal;

$totalRow = db_one("SELECT COUNT(*) AS jumlah FROM bem_aspirasi a WHERE $where", $params);
$total    = $totalRow ? (int) $totalRow['jumlah'] : 0;

$daftar = db_all(
    "SELECT a.id_aspirasi, a.kode_tiket, a.is_anonim, a.nama, a.kategori, a.judul, a.status, a.prioritas,
            a.created_at, u.username AS pj
     FROM bem_aspirasi a
     LEFT JOIN bem_user u ON a.id_penanggung_jawab = u.id_user
     WHERE $where
     ORDER BY FIELD(a.status, 'baru', 'diproses', 'selesai', 'ditolak'), a.created_at DESC
     LIMIT $perHal OFFSET $offset",
    $params
);

// Ringkasan per status (tanpa filter, untuk kartu di atas)
$ringkas = ['baru' => 0, 'diproses' => 0, 'selesai' => 0, 'ditolak' => 0];
foreach (db_all("SELECT status, COUNT(*) AS jumlah FROM bem_aspirasi GROUP BY status") as $r) {
    $ringkas[$r['status']] = (int) $r['jumlah'];
}

$active_page = 'aspirasi';
$page_title  = 'Aspirasi Mahasiswa';
$breadcrumb  = ['Home' => 'dashboard.php', 'Aspirasi Mahasiswa' => 'active'];
include 'header.php';
?>

<div class="content-area container-fluid">

    <div class="d-flex justify-content-between flex-wrap align-items-center pt-3 mb-3 gap-2">
        <h1 class="h3 mb-0"><i class="bi bi-megaphone"></i> <?php echo e($page_title); ?></h1>
        <a href="export.php?<?php echo e(qs(['page' => null])); ?>&amp;jenis=aspirasi" class="btn btn-outline-success">
            <i class="bi bi-file-earmark-excel"></i> Ekspor Excel (sesuai filter)
        </a>
    </div>

    <?php echo flash_tampil(); ?>

    <!-- RINGKASAN -->
    <div class="row g-3 mb-4">
        <?php foreach ($statusLabel as $kode => $info): ?>
            <div class="col-6 col-md-3">
                <a href="?status=<?php echo e($kode); ?>" class="text-decoration-none">
                    <div class="card <?php echo $kode === 'baru' ? 'border-danger' : ''; ?>">
                        <div class="card-body py-3">
                            <div class="text-muted small"><?php echo e($info[0]); ?></div>
                            <div class="h3 mb-0"><?php echo $ringkas[$kode]; ?></div>
                        </div>
                    </div>
                </a>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- FILTER -->
    <form method="GET" class="card card-body mb-3">
        <div class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small mb-1">Cari</label>
                <input type="text" name="q" class="form-control form-control-sm" placeholder="Judul, isi, kode tiket, nama"
                       value="<?php echo e($_GET['q'] ?? ''); ?>">
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small mb-1">Status</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="">Semua</option>
                    <?php foreach ($statusLabel as $k => $v): ?>
                        <option value="<?php echo e($k); ?>" <?php echo (($_GET['status'] ?? '') === $k) ? 'selected' : ''; ?>><?php echo e($v[0]); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small mb-1">Kategori</label>
                <select name="kategori" class="form-select form-select-sm">
                    <option value="">Semua</option>
                    <?php foreach ($katLabel as $k => $v): ?>
                        <option value="<?php echo e($k); ?>" <?php echo (($_GET['kategori'] ?? '') === $k) ? 'selected' : ''; ?>><?php echo e($v); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small mb-1">Prioritas</label>
                <select name="prioritas" class="form-select form-select-sm">
                    <option value="">Semua</option>
                    <?php foreach ($prioLabel as $k => $v): ?>
                        <option value="<?php echo e($k); ?>" <?php echo (($_GET['prioritas'] ?? '') === $k) ? 'selected' : ''; ?>><?php echo e($v[0]); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-1">
                <label class="form-label small mb-1">Dari</label>
                <input type="date" name="dari" class="form-control form-control-sm" value="<?php echo e($_GET['dari'] ?? ''); ?>">
            </div>
            <div class="col-6 col-md-1">
                <label class="form-label small mb-1">Sampai</label>
                <input type="date" name="sampai" class="form-control form-control-sm" value="<?php echo e($_GET['sampai'] ?? ''); ?>">
            </div>
            <div class="col-6 col-md-1 d-flex gap-1">
                <button class="btn btn-sm btn-primary" type="submit"><i class="bi bi-search"></i></button>
                <a class="btn btn-sm btn-outline-secondary" href="aspirasi.php" title="Reset"><i class="bi bi-x-lg"></i></a>
            </div>
        </div>
    </form>

    <!-- TABEL -->
    <div class="card mb-4">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Tiket</th><th>Masuk</th><th>Pelapor</th><th>Kategori</th><th>Judul</th>
                            <th>Status</th><th>Prioritas</th><th>PJ</th><th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($daftar): ?>
                            <?php foreach ($daftar as $a): ?>
                                <tr>
                                    <td><code><?php echo e($a['kode_tiket']); ?></code></td>
                                    <td class="small"><?php echo e(date('d M Y', strtotime($a['created_at']))); ?></td>
                                    <td>
                                        <?php if ((int) $a['is_anonim'] === 1): ?>
                                            <span class="badge bg-dark">Anonim</span>
                                        <?php else: ?>
                                            <?php echo e($a['nama']); ?>
                                        <?php endif; ?>
                                    </td>
                                    <td class="small"><?php echo e($katLabel[$a['kategori']] ?? $a['kategori']); ?></td>
                                    <td><a href="aspirasi_detail.php?id=<?php echo (int) $a['id_aspirasi']; ?>" class="text-decoration-none fw-medium"><?php echo e(teks_potong($a['judul'], 70)); ?></a></td>
                                    <td><span class="badge <?php echo e($statusLabel[$a['status']][1]); ?>"><?php echo e($statusLabel[$a['status']][0]); ?></span></td>
                                    <td><span class="badge <?php echo e($prioLabel[$a['prioritas']][1]); ?>"><?php echo e($prioLabel[$a['prioritas']][0]); ?></span></td>
                                    <td class="small"><?php echo e($a['pj'] ?? '-'); ?></td>
                                    <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="aspirasi_detail.php?id=<?php echo (int) $a['id_aspirasi']; ?>">Buka</a></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="9" class="text-center text-muted py-4">Belum ada aspirasi yang cocok dengan filter.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card-footer d-flex justify-content-between align-items-center">
            <span class="small text-muted"><?php echo $total; ?> aspirasi ditemukan</span>
            <?php echo paginasi($total, $perHal, $hal); ?>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>
