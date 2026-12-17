<?php
include_once 'config.php';
include_once 'helpers.php';

$active_page = 'kegiatan';
$page_title = 'Detail Kegiatan';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$agenda = $id ? db_one("SELECT * FROM bem_agenda WHERE id_agenda = ? AND status = 'tayang'", [(int) $id]) : null;
if (!$agenda) {
    http_response_code(404);
    $page_title = 'Kegiatan Tidak Ditemukan';
} else {
    $tanggalAkhir = $agenda['tanggal_selesai'] ?: $agenda['tanggal_mulai'];
    if ($tanggalAkhir < date('Y-m-d')) {
        $statusKegiatan = 'Selesai';
    } elseif ($agenda['tanggal_mulai'] > date('Y-m-d')) {
        $statusKegiatan = 'Akan datang';
    } else {
        $statusKegiatan = 'Berlangsung';
    }
}

include 'header.php';
?>

<section class="page-hero">
    <div class="container">
        <p class="eyebrow">KALENDER KEGIATAN</p>
        <?php if ($agenda): ?>
            <h1><?php echo e($agenda['judul']); ?></h1>
            <p><?php echo e($agenda['jenis']); ?> · <?php echo e(tanggal_rentang($agenda['tanggal_mulai'], $agenda['tanggal_selesai'])); ?></p>
        <?php else: ?>
            <h1>Kegiatan tidak ditemukan.</h1>
            <p>Agenda mungkin sudah dihapus atau tidak lagi ditayangkan.</p>
        <?php endif; ?>
    </div>
</section>

<section class="section">
    <div class="container event-detail">
        <?php if ($agenda): ?>
            <a class="text-action event-back" href="<?php echo e($baseurl); ?>/kegiatan.php">Kembali ke kalender kegiatan</a>
            <?php if ($agenda['poster']): ?>
                <figure class="event-poster-box">
                    <a href="<?php echo e(url_upload($agenda['poster'])); ?>" target="_blank" rel="noopener" title="Klik untuk melihat ukuran penuh">
                        <img class="event-poster" src="<?php echo e(url_upload($agenda['poster'])); ?>" alt="Poster <?php echo e($agenda['judul']); ?>">
                    </a>
                    <figcaption>Klik poster untuk melihat ukuran penuh</figcaption>
                </figure>
            <?php endif; ?>
            <div class="event-detail-grid">
                <article class="event-description">
                    <p class="eyebrow">TENTANG KEGIATAN</p>
                    <?php if ($agenda['deskripsi']): ?>
                        <p><?php echo e_br($agenda['deskripsi']); ?></p>
                    <?php else: ?>
                        <p>Informasi deskripsi kegiatan belum tersedia.</p>
                    <?php endif; ?>
                    <?php if (!empty($agenda['tujuan'])): ?>
                        <h2>Tujuan kegiatan</h2>
                        <p><?php echo e_br($agenda['tujuan']); ?></p>
                    <?php endif; ?>
                </article>
                <aside class="event-facts">
                    <h2>Informasi kegiatan</h2>
                    <dl>
                        <dt>Kategori</dt>
                        <dd><?php echo e($agenda['jenis']); ?></dd>
                        <dt>Status</dt>
                        <dd><?php echo e($statusKegiatan); ?></dd>
                        <dt>Tanggal</dt>
                        <dd><?php echo e(tanggal_rentang($agenda['tanggal_mulai'], $agenda['tanggal_selesai'])); ?></dd>
                        <?php if ($agenda['waktu']): ?>
                            <dt>Waktu</dt>
                            <dd><?php echo e($agenda['waktu']); ?></dd>
                        <?php endif; ?>
                        <?php if ($agenda['lokasi']): ?>
                            <dt>Lokasi</dt>
                            <dd><?php echo e($agenda['lokasi']); ?></dd>
                        <?php endif; ?>
                    </dl>
                </aside>
            </div>
        <?php else: ?>
            <a class="text-action" href="<?php echo e($baseurl); ?>/kegiatan.php">Kembali ke kalender kegiatan</a>
        <?php endif; ?>
    </div>
</section>

<?php include 'footer.php'; ?>
