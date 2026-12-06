<?php
// admin/log_aktivitas.php -- riwayat aktivitas (khusus admin)
require_once '_lib.php';
$me = admin_gate(['admin']);

$w = ['1=1'];
$p = [];
$q = trim((string) ($_GET['q'] ?? ''));
if ($q !== '') {
    $like = '%' . addcslashes($q, '%_\\') . '%';
    $w[]  = "(username LIKE ? OR aksi LIKE ? OR objek LIKE ? OR keterangan LIKE ?)";
    array_push($p, $like, $like, $like, $like);
}
$dari = (string) ($_GET['dari'] ?? '');
if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dari)) { $w[] = 'created_at >= ?'; $p[] = $dari . ' 00:00:00'; }
$sampai = (string) ($_GET['sampai'] ?? '');
if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $sampai)) { $w[] = 'created_at <= ?'; $p[] = $sampai . ' 23:59:59'; }
$where = implode(' AND ', $w);

$perHal = 30;
$hal    = halaman_aktif();
$offset = ($hal - 1) * $perHal;
$tot    = db_one("SELECT COUNT(*) AS jumlah FROM bem_log_aktivitas WHERE $where", $p);
$total  = $tot ? (int) $tot['jumlah'] : 0;
$daftar = db_all("SELECT * FROM bem_log_aktivitas WHERE $where ORDER BY created_at DESC, id_log DESC LIMIT $perHal OFFSET $offset", $p);

$active_page = 'log';
$page_title  = 'Log Aktivitas';
$breadcrumb  = ['Home' => 'dashboard.php', 'Log Aktivitas' => 'active'];
include 'header.php';
?>
<div class="content-area container-fluid">
    <div class="d-flex justify-content-between flex-wrap align-items-center pt-3 mb-3 gap-2">
        <h1 class="h3 mb-0"><i class="bi bi-clock-history"></i> <?php echo e($page_title); ?></h1>
        <a href="export.php?jenis=log" class="btn btn-outline-success"><i class="bi bi-file-earmark-excel"></i> Ekspor Excel</a>
    </div>

    <form method="GET" class="card card-body mb-3">
        <div class="row g-2 align-items-end">
            <div class="col-md-5"><label class="form-label small mb-1">Cari</label>
                <input type="text" name="q" class="form-control form-control-sm" placeholder="User, aksi, objek, keterangan" value="<?php echo e($q); ?>"></div>
            <div class="col-6 col-md-2"><label class="form-label small mb-1">Dari</label>
                <input type="date" name="dari" class="form-control form-control-sm" value="<?php echo e($dari); ?>"></div>
            <div class="col-6 col-md-2"><label class="form-label small mb-1">Sampai</label>
                <input type="date" name="sampai" class="form-control form-control-sm" value="<?php echo e($sampai); ?>"></div>
            <div class="col-md-3 d-flex gap-1">
                <button class="btn btn-sm btn-primary" type="submit"><i class="bi bi-search"></i> Filter</button>
                <a class="btn btn-sm btn-outline-secondary" href="log_aktivitas.php">Reset</a>
            </div>
        </div>
    </form>

    <div class="card mb-4">
        <div class="card-body"><div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0">
                <thead><tr><th>Waktu</th><th>User</th><th>Aksi</th><th>Keterangan</th><th>IP</th></tr></thead>
                <tbody>
                <?php if ($daftar): foreach ($daftar as $r): ?>
                    <tr>
                        <td class="small text-nowrap"><?php echo e(date('d M Y H:i', strtotime($r['created_at']))); ?></td>
                        <td><?php echo e($r['username'] ?? '-'); ?></td>
                        <td><span class="badge bg-light text-dark border"><?php echo e($r['aksi']); ?></span></td>
                        <td class="small"><?php echo e($r['keterangan']); ?></td>
                        <td class="small text-muted"><?php echo e($r['ip_address']); ?></td>
                    </tr>
                <?php endforeach; else: ?>
                    <tr><td colspan="5" class="text-center text-muted py-4">Belum ada aktivitas tercatat.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div></div>
        <div class="card-footer d-flex justify-content-between align-items-center">
            <span class="small text-muted"><?php echo $total; ?> catatan</span>
            <?php echo paginasi($total, $perHal, $hal); ?>
        </div>
    </div>
</div>
<?php include 'footer.php'; ?>
