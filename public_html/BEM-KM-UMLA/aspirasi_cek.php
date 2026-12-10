<?php
include_once 'config.php';
include_once 'baseurl.php';
include_once 'function.php';
include_once 'helpers.php';

$kode  = strtoupper(trim((string) ($_GET['kode'] ?? '')));
$baru  = false;
$aduan = null;
$riwayat = [];
$pesan = '';

if ($kode !== '') {
    $baru = !empty($_SESSION['tiket_baru']) && $_SESSION['tiket_baru'] === $kode;
    unset($_SESSION['tiket_baru']);
    if (!preg_match('/^ASP-\d{4}-[A-Z0-9]{6}$/', $kode)) {
        $pesan = 'Format kode tiket tidak sesuai. Contoh: ASP-2603-AB12CD.';
    } elseif (!$baru && batas_hitung('tiket', 10) >= 20) {
        $pesan = 'Terlalu banyak percobaan. Coba lagi beberapa menit lagi.';
    } else {
        if (!$baru) {
            batas_catat('tiket');
        }
        $aduan = db_one(
            "SELECT id_aspirasi, kode_tiket, kategori, judul, status, created_at, selesai_at
             FROM bem_aspirasi WHERE kode_tiket = ?",
            [$kode]
        );
        if (!$aduan) {
            $pesan = 'Kode tiket tidak ditemukan. Periksa kembali penulisannya.';
        } else {
            // Hanya balasan untuk pelapor dan perubahan status; catatan internal TIDAK ditampilkan
            $riwayat = db_all(
                "SELECT tipe, isi, created_at FROM bem_aspirasi_tanggapan
                 WHERE id_aspirasi = ? AND tipe IN ('publik','status')
                 ORDER BY id_tanggapan DESC",
                [(int) $aduan['id_aspirasi']]
            );
        }
    }
}

$active_page = 'layanan';
$page_title  = 'Cek Status Aspirasi';
include 'header.php';
$statusLabel = aspirasi_status();
$katLabel    = aspirasi_kategori();
?>

<section class="page-hero">
    <div class="container">
        <p class="eyebrow">LAYANAN MAHASISWA</p>
        <h1>Pantau<br><em>aspirasimu.</em></h1>
        <p>Masukkan kode tiket yang kamu terima saat mengirim aspirasi.</p>
    </div>
</section>

<section class="section">
    <div class="container form-wrap">

        <?php if ($baru && $aduan): ?>
            <div class="form-alert form-alert-ok">
                <strong>Aspirasi terkirim. Terima kasih!</strong><br>
                Simpan kode tiket ini untuk memantau tindak lanjutnya:
                <div class="ticket-code"><?php echo e($aduan['kode_tiket']); ?></div>
                <small>Kode ini satu-satunya cara melihat balasan, terutama untuk laporan anonim. Catat atau tangkap layar sekarang.</small>
            </div>
        <?php endif; ?>

        <form method="GET" action="aspirasi_cek.php" class="ticket-form">
            <label class="field"><span>Kode tiket</span>
                <input type="text" name="kode" placeholder="ASP-2603-AB12CD" maxlength="20" required value="<?php echo e($kode); ?>"></label>
            <button type="submit" class="btn btn-dark">Cek status <span class="arrow-icon" aria-hidden="true"></span></button>
        </form>

        <?php if ($pesan): ?>
            <p class="form-alert form-alert-error"><?php echo e($pesan); ?></p>
        <?php endif; ?>

        <?php if ($aduan): ?>
            <article class="ticket-card">
                <div class="ticket-head">
                    <span class="agenda-type"><?php echo e($katLabel[$aduan['kategori']] ?? $aduan['kategori']); ?></span>
                    <span class="status-pill status-<?php echo e($aduan['status']); ?>"><?php echo e($statusLabel[$aduan['status']][0]); ?></span>
                </div>
                <h2><?php echo e($aduan['judul']); ?></h2>
                <p class="ticket-meta">
                    Kode <strong><?php echo e($aduan['kode_tiket']); ?></strong> · Masuk <?php echo e(format_tanggal_id($aduan['created_at'])); ?>
                    <?php if ($aduan['selesai_at']): ?> · Ditutup <?php echo e(format_tanggal_id($aduan['selesai_at'])); ?><?php endif; ?>
                </p>

                <h3 class="ticket-sub">Perkembangan</h3>
                <?php if ($riwayat): ?>
                    <ul class="ticket-timeline">
                        <?php foreach ($riwayat as $t): ?>
                            <li class="<?php echo $t['tipe'] === 'publik' ? 'is-reply' : ''; ?>">
                                <span class="tl-date"><?php echo e(format_waktu_id($t['created_at'])); ?></span>
                                <?php if ($t['tipe'] === 'publik'): ?><strong>Balasan BEM-KM-UMLA</strong><?php endif; ?>
                                <div><?php echo e_br($t['isi']); ?></div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <p class="empty-note">Belum ada pembaruan. Tim kami akan memeriksa laporanmu segera.</p>
                <?php endif; ?>
            </article>
        <?php endif; ?>

    </div>
</section>

<?php include 'footer.php'; ?>
