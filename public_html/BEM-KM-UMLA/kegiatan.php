<?php
include_once 'config.php';
include_once 'helpers.php';

$active_page = 'kegiatan';
$page_title  = 'Kalender Kegiatan';

$monthInput = $_GET['bulan'] ?? '';
$month = is_string($monthInput) ? $monthInput : '';
if ($month === '') {
    $month = date('Y-m');
}
if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
    $month = date('Y-m');
}
$monthStart = $month . '-01';
$monthDate = DateTime::createFromFormat('!Y-m-d', $monthStart);
$nextMonth = (clone $monthDate)->modify('+1 month')->format('Y-m-d');
$previousMonth = (clone $monthDate)->modify('-1 month')->format('Y-m');
$followingMonth = (clone $monthDate)->modify('+1 month')->format('Y-m');
$monthNames = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
$monthLabel = $monthNames[(int) $monthDate->format('n')] . ' ' . $monthDate->format('Y');

$categories = db_all("SELECT DISTINCT jenis FROM bem_agenda WHERE status = 'tayang' ORDER BY jenis ASC");
$categoryInput = $_GET['kategori'] ?? '';
$selectedCategory = is_string($categoryInput) ? trim($categoryInput) : '';
$categoryNames = array_column($categories, 'jenis');
if (!in_array($selectedCategory, $categoryNames, true)) {
    $selectedCategory = '';
}

$sql = "SELECT id_agenda, judul, jenis, tanggal_mulai, tanggal_selesai, waktu, lokasi
        FROM bem_agenda
        WHERE status = 'tayang' AND tanggal_mulai < ?
          AND COALESCE(tanggal_selesai, tanggal_mulai) >= ?";
$params = [$nextMonth, $monthStart];
if ($selectedCategory !== '') {
    $sql .= " AND jenis = ?";
    $params[] = $selectedCategory;
}
$sql .= " ORDER BY tanggal_mulai ASC, id_agenda ASC";
$agenda = db_all($sql, $params);

include 'header.php';
?>

<section class="page-hero">
    <div class="container">
        <p class="eyebrow">KALENDER KEGIATAN</p>
        <h1>Agenda untuk<br><em>bergerak bersama.</em></h1>
        <p>Jelajahi agenda BEM-KM-UMLA berdasarkan bulan dan kategori kegiatan.</p>
    </div>
</section>

<section class="section">
    <div class="container agenda-page-list calendar-page">
        <div class="calendar-controls">
            <nav class="calendar-month-nav" aria-label="Navigasi bulan">
                <a href="?<?php echo e(http_build_query(['bulan' => $previousMonth, 'kategori' => $selectedCategory])); ?>" aria-label="Bulan sebelumnya">← Sebelumnya</a>
                <h2><?php echo e($monthLabel); ?></h2>
                <a href="?<?php echo e(http_build_query(['bulan' => $followingMonth, 'kategori' => $selectedCategory])); ?>" aria-label="Bulan berikutnya">Berikutnya →</a>
            </nav>
            <form method="get" class="calendar-filter">
                <input type="hidden" name="bulan" value="<?php echo e($month); ?>">
                <label for="agenda-category">Kategori kegiatan</label>
                <select id="agenda-category" name="kategori">
                    <option value="">Semua kategori</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?php echo e($category['jenis']); ?>" <?php echo $selectedCategory === $category['jenis'] ? 'selected' : ''; ?>><?php echo e($category['jenis']); ?></option>
                    <?php endforeach; ?>
                </select>
                <button class="btn btn-dark" type="submit">Terapkan filter</button>
            </form>
        </div>

        <div class="calendar-event-list">
        <?php if ($agenda): ?>
            <?php foreach ($agenda as $a): ?>
                <a class="agenda-page-item calendar-event" href="<?php echo e($baseurl); ?>/detail_kegiatan.php?id=<?php echo (int) $a['id_agenda']; ?>">
                    <div class="agenda-date">
                        <strong><?php echo e(date('d', strtotime($a['tanggal_mulai']))); ?></strong>
                        <span><?php echo e(bulan_singkat((int) date('n', strtotime($a['tanggal_mulai'])))); ?></span>
                    </div>
                    <div class="calendar-event-copy">
                        <span class="agenda-type"><?php echo e($a['jenis']); ?></span>
                        <h2><?php echo e($a['judul']); ?></h2>
                        <p><?php echo e(tanggal_rentang($a['tanggal_mulai'], $a['tanggal_selesai'])); ?>
                            <?php if ($a['waktu']): ?> · <?php echo e($a['waktu']); ?><?php endif; ?>
                            <?php if ($a['lokasi']): ?> · <?php echo e($a['lokasi']); ?><?php endif; ?>
                        </p>
                    </div>
                    <span class="agenda-arrow" aria-hidden="true">↗</span>
                </a>
            <?php endforeach; ?>
        <?php else: ?>
            <p class="empty-note">Belum ada kegiatan untuk bulan dan kategori ini.</p>
        <?php endif; ?>
        </div>
    </div>
</section>

<?php include 'footer.php'; ?>
