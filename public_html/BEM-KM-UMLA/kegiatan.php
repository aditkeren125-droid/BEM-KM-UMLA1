<?php
$active_page = 'kegiatan';
$page_title  = 'Kegiatan';
include 'header.php';

// ==========================================
// AGENDA dari database (dikelola admin)
// ==========================================
$mendatang = db_all(
    "SELECT * FROM bem_agenda
     WHERE status = 'tayang' AND COALESCE(tanggal_selesai, tanggal_mulai) >= CURDATE()
     ORDER BY tanggal_mulai ASC"
);
$lampau = db_all(
    "SELECT * FROM bem_agenda
     WHERE status = 'tayang' AND COALESCE(tanggal_selesai, tanggal_mulai) < CURDATE()
     ORDER BY tanggal_mulai DESC LIMIT 12"
);

// Satu fungsi kecil untuk menampilkan daftar agenda
function tampil_agenda(array $daftar): void
{
    foreach ($daftar as $a) { ?>
        <article class="agenda-page-item">
            <div>
                <span class="agenda-type"><?php echo e($a['jenis']); ?></span>
                <h2><?php echo e($a['judul']); ?></h2>
                <?php if ($a['deskripsi']): ?><p><?php echo e_br($a['deskripsi']); ?></p><?php endif; ?>
                <?php if ($a['waktu'] || $a['lokasi']): ?>
                    <p class="agenda-meta">
                        <?php echo e(trim(($a['waktu'] ? $a['waktu'] : '') . ($a['waktu'] && $a['lokasi'] ? ' · ' : '') . ($a['lokasi'] ? $a['lokasi'] : ''))); ?>
                    </p>
                <?php endif; ?>
                <?php if ($a['poster']): ?>
                    <img class="agenda-poster" src="<?php echo e(url_upload($a['poster'])); ?>" alt="Poster <?php echo e($a['judul']); ?>" loading="lazy" />
                <?php endif; ?>
            </div>
            <strong><?php echo e(tanggal_rentang($a['tanggal_mulai'], $a['tanggal_selesai'])); ?></strong>
        </article>
    <?php }
}
?>

<section class="page-hero">
    <div class="container">
        <p class="eyebrow">KALENDER KEGIATAN</p>
        <h1>Agenda untuk<br><em>bergerak bersama.</em></h1>
        <p>Program dan kegiatan BEM-KM-UMLA terbuka untuk mahasiswa yang ingin belajar serta berkontribusi.</p>
    </div>
</section>

<section class="section">
    <div class="container agenda-page-list">
        <?php if ($mendatang): ?>
            <?php tampil_agenda($mendatang); ?>
        <?php else: ?>
            <p class="empty-note">Belum ada agenda yang akan datang. Pantau terus halaman ini.</p>
        <?php endif; ?>
    </div>
</section>

<?php if ($lampau): ?>
<section class="section section-muted">
    <div class="container agenda-page-list">
        <div class="section-heading"><div><p class="eyebrow">ARSIP</p><h2>Kegiatan yang<br><em>telah berlangsung.</em></h2></div></div>
        <?php tampil_agenda($lampau); ?>
    </div>
</section>
<?php endif; ?>

<?php include 'footer.php'; ?>
