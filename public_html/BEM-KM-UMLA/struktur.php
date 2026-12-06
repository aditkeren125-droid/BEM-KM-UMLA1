<?php
$active_page = 'tentang';
$page_title  = 'Struktur Kabinet';
include 'header.php';

// Periode: default periode aktif; pengunjung boleh melihat arsip periode lain
$periodeList = array_column(db_all("SELECT DISTINCT periode FROM bem_anggota WHERE is_active = 1 ORDER BY periode DESC"), 'periode');
$periodePilih = (string) ($_GET['periode'] ?? $periodeAktif);
if (!in_array($periodePilih, $periodeList, true)) {
    $periodePilih = $periodeAktif;
}

$anggota = db_all(
    "SELECT nama, jabatan, divisi, foto, instagram FROM bem_anggota
     WHERE is_active = 1 AND periode = ? ORDER BY urutan ASC, id_anggota ASC",
    [$periodePilih]
);

// Kelompokkan per divisi (urutan divisi mengikuti anggota pertama di tiap divisi)
$perDivisi = [];
foreach ($anggota as $a) {
    $d = trim((string) $a['divisi']) !== '' ? $a['divisi'] : 'Pengurus';
    $perDivisi[$d][] = $a;
}
$avatarKelas = ['avatar-red', 'avatar-yellow', 'avatar-ink'];
?>

<section class="page-hero">
    <div class="container">
        <span class="cohort-tag"><?php echo e(strtoupper($namaKabinet)); ?> · <?php echo e($periodePilih); ?></span>
        <p class="eyebrow">STRUKTUR KABINET</p>
        <h1>Kerja kolektif,<br><em>arah yang jelas.</em></h1>
        <?php if (count($periodeList) > 1): ?>
            <form method="GET" class="periode-form">
                <label for="periode">Lihat periode:</label>
                <select name="periode" id="periode" onchange="this.form.submit()">
                    <?php foreach ($periodeList as $p): ?>
                        <option value="<?php echo e($p); ?>" <?php echo $p === $periodePilih ? 'selected' : ''; ?>><?php echo e($p); ?></option>
                    <?php endforeach; ?>
                </select>
            </form>
        <?php endif; ?>
    </div>
</section>

<?php if (!$perDivisi): ?>
    <section class="section"><div class="container"><p class="empty-note">Struktur kabinet untuk periode ini belum dipublikasikan.</p></div></section>
<?php endif; ?>

<?php foreach ($perDivisi as $divisi => $daftar): ?>
<section class="section">
    <div class="container">
        <div class="section-heading"><div><p class="eyebrow"><?php echo e(strtoupper($divisi)); ?></p></div></div>
        <div class="people-grid">
            <?php foreach ($daftar as $n => $o): ?>
                <div class="person-card">
                    <div class="avatar <?php echo $avatarKelas[$n % 3]; ?>">
                        <?php if ($o['foto']): ?>
                            <img src="<?php echo e(url_upload($o['foto'])); ?>" alt="<?php echo e($o['nama']); ?>" loading="lazy" />
                        <?php else: ?>
                            <?php echo e(strtoupper(teks_potong($o['nama'], 1))); ?>
                        <?php endif; ?>
                    </div>
                    <p class="role"><?php echo e($o['jabatan']); ?></p>
                    <h3><?php echo e($o['nama']); ?></h3>
                    <?php if ($o['instagram']): ?>
                        <a class="person-ig" href="https://instagram.com/<?php echo e(rawurlencode($o['instagram'])); ?>" target="_blank" rel="noopener">@<?php echo e($o['instagram']); ?></a>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endforeach; ?>

<?php include 'footer.php'; ?>
