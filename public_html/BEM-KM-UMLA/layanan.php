<?php
include_once 'config.php';
include_once 'baseurl.php';
include_once 'function.php';
include_once 'helpers.php';

// ==========================================
// PROSES FORM ASPIRASI (sebelum output HTML, agar redirect bisa jalan)
// ==========================================
$aspirasiDibuka = setting('aspirasi_dibuka', '1') === '1';
$kategoriList   = aspirasi_kategori();
$errors         = [];
$old            = ['anonim' => '', 'nama' => '', 'nim' => '', 'prodi' => '', 'email' => '', 'no_hp' => '',
                   'kategori' => '', 'judul' => '', 'isi' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['kirim_aspirasi'])) {

    foreach ($old as $k => $v) {
        $old[$k] = trim((string) ($_POST[$k] ?? ''));
    }
    $anonim = isset($_POST['anonim']);

    if (!$aspirasiDibuka) {
        $errors[] = 'Formulir aspirasi sedang ditutup sementara.';
    } elseif (!csrf_cek()) {
        $errors[] = 'Sesi formulir kedaluwarsa. Muat ulang halaman lalu kirim kembali.';
    } elseif (!empty($_POST['website'])) {
        // Kolom jebakan untuk bot (disembunyikan dari manusia): pura-pura berhasil
        header('Location: aspirasi_cek.php');
        exit;
    } else {
        $maks = max(1, (int) setting('aspirasi_maks_per_jam', '5'));
        if (batas_hitung('aspirasi', 60) >= $maks) {
            $errors[] = 'Terlalu banyak kiriman dari jaringan Anda. Coba lagi dalam satu jam.';
        }

        if (!isset($kategoriList[$old['kategori']])) {
            $errors[] = 'Pilih kategori aspirasi.';
        }
        if (teks_panjang($old['judul']) < 5 || teks_panjang($old['judul']) > 200) {
            $errors[] = 'Judul harus 5 sampai 200 karakter.';
        }
        if (teks_panjang($old['isi']) < 20 || teks_panjang($old['isi']) > 3000) {
            $errors[] = 'Isi aspirasi harus 20 sampai 3000 karakter.';
        }
        if (!$anonim) {
            if ($old['nama'] === '' || teks_panjang($old['nama']) > 100) {
                $errors[] = 'Nama wajib diisi (atau centang "Kirim sebagai anonim").';
            }
            if ($old['email'] !== '' && !filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
                $errors[] = 'Format email tidak valid.';
            }
            if (teks_panjang($old['nim']) > 30 || teks_panjang($old['prodi']) > 100 || teks_panjang($old['no_hp']) > 30) {
                $errors[] = 'NIM, program studi, atau nomor HP terlalu panjang.';
            }
        }
    }

    if (!$errors) {
        // Laporan anonim: identitas TIDAK disimpan sama sekali
        $nama  = $anonim ? null : $old['nama'];
        $nim   = $anonim ? null : ($old['nim'] !== '' ? $old['nim'] : null);
        $prodi = $anonim ? null : ($old['prodi'] !== '' ? $old['prodi'] : null);
        $email = $anonim ? null : ($old['email'] !== '' ? $old['email'] : null);
        $hp    = $anonim ? null : ($old['no_hp'] !== '' ? $old['no_hp'] : null);
        $isAn  = $anonim ? 1 : 0;
        $ip    = ip_klien();

        $abjad = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $kode  = '';
        $ok    = false;
        $stmt  = $conn->prepare(
            "INSERT INTO bem_aspirasi (kode_tiket, is_anonim, nama, nim, prodi, email, no_hp, kategori, judul, isi, ip_address)
             VALUES (?,?,?,?,?,?,?,?,?,?,?)"
        );

        for ($coba = 0; $stmt && $coba < 5 && !$ok; $coba++) {
            $kode = 'ASP-' . date('ym') . '-';
            for ($i = 0; $i < 6; $i++) {
                $kode .= $abjad[random_int(0, strlen($abjad) - 1)];
            }
            $stmt->bind_param('sisssssssss', $kode, $isAn, $nama, $nim, $prodi, $email, $hp,
                $old['kategori'], $old['judul'], $old['isi'], $ip);
            $ok = $stmt->execute();
            if (!$ok && $stmt->errno !== 1062) {
                break; // bukan bentrok kode tiket -> hentikan
            }
        }

        if ($ok) {
            batas_catat('aspirasi');
            $_SESSION['tiket_baru'] = $kode; // hanya pengirim yang melihat banner "terkirim"
            header('Location: aspirasi_cek.php?kode=' . urlencode($kode));
            exit;
        }
        $errors[] = 'Aspirasi belum bisa disimpan. Silakan coba lagi beberapa saat lagi.';
    }
}

$active_page = 'layanan';
$page_title  = 'Layanan Mahasiswa';
include 'header.php';
$emailL = setting('email_kontak', 'bemkm@umla.ac.id');
?>

<section class="page-hero">
    <div class="container">
        <p class="eyebrow">LAYANAN MAHASISWA</p>
        <h1>Suaramu,<br><em>gerakan kami.</em></h1>
        <p>
            Gunakan kanal layanan BEM-KM-UMLA untuk menyampaikan aspirasi, bergabung sebagai volunteer,
            atau mengajukan kolaborasi.
        </p>
    </div>
</section>

<section class="section">
    <div class="container service-grid">
        <div class="service-card service-main">
            <span class="service-icon arrow-icon" aria-hidden="true"></span>
            <span class="service-kicker">ADVOKASI</span>
            <h3>Lapor Aspirasi</h3>
            <p>Formulir digital untuk laporan UKT, fasilitas kampus, akademik, kemahasiswaan, dan isu lain yang perlu dikawal.</p>
            <a class="btn btn-dark" href="#form-aspirasi">Isi formulir <span class="arrow-icon" aria-hidden="true"></span></a>
        </div>

        <div id="volunteer" class="service-card">
            <span class="service-icon">✦</span>
            <span class="service-kicker">KONTRIBUSI</span>
            <h3>Volunteer</h3>
            <p>Daftarkan diri untuk terlibat dalam aksi sosial, kepanitiaan, dan program pemberdayaan.</p>
            <a class="arrow-link" href="mailto:<?php echo e($emailL); ?>?subject=Pendaftaran%20Volunteer">Daftar volunteer <span class="arrow-icon" aria-hidden="true"></span></a>
        </div>

        <div id="kolaborasi" class="service-card">
            <span class="service-icon">⌁</span>
            <span class="service-kicker">KOLABORASI</span>
            <h3>Ruang Kolaborasi</h3>
            <p>Ormawa dan komunitas dapat mengajukan gagasan program bersama BEM-KM-UMLA.</p>
            <a class="arrow-link" href="mailto:<?php echo e($emailL); ?>?subject=Pengajuan%20Kolaborasi">Ajukan kolaborasi <span class="arrow-icon" aria-hidden="true"></span></a>
        </div>
    </div>
</section>

<!-- ==========================================
FORMULIR ASPIRASI
========================================== -->
<section class="section section-muted" id="aspirasi">
    <div class="container form-wrap" id="form-aspirasi">
        <div class="section-heading">
            <div>
                <p class="eyebrow">LAPOR ASPIRASI</p>
                <h2>Sampaikan,<br><em>kami kawal.</em></h2>
            </div>
            <p class="heading-aside">
                Setiap laporan mendapat kode tiket untuk memantau tindak lanjutnya.
                <a class="arrow-link" href="aspirasi_cek.php">Sudah punya kode? Cek status <span class="arrow-icon" aria-hidden="true"></span></a>
            </p>
        </div>

        <?php if (!$aspirasiDibuka): ?>
            <p class="form-alert">Formulir aspirasi sedang ditutup sementara. Silakan hubungi kami lewat <a href="mailto:<?php echo e($emailL); ?>"><?php echo e($emailL); ?></a>.</p>
        <?php else: ?>

            <?php if ($errors): ?>
                <div class="form-alert form-alert-error" role="alert">
                    <ul><?php foreach ($errors as $m): ?><li><?php echo e($m); ?></li><?php endforeach; ?></ul>
                </div>
            <?php endif; ?>

            <form method="POST" action="layanan.php#form-aspirasi" class="aspirasi-form" autocomplete="off">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="kirim_aspirasi" value="1">
                <!-- kolom jebakan bot -->
                <div class="hp-field" aria-hidden="true">
                    <label>Jangan diisi <input type="text" name="website" tabindex="-1"></label>
                </div>

                <label class="check-row">
                    <input type="checkbox" name="anonim" id="anonim" <?php echo isset($_POST['anonim']) ? 'checked' : ''; ?>>
                    <span><strong>Kirim sebagai anonim.</strong> Nama, NIM, email, dan nomor HP tidak akan disimpan. Anda tetap bisa memantau lewat kode tiket.</span>
                </label>

                <section id="identitas" class="form-section" aria-labelledby="identitas-title">
                    <div class="form-section-heading">
                        <h3 id="identitas-title">Informasi pelapor</h3>
                        <p>Data ini membantu kami menindaklanjuti laporan. Hanya nama yang wajib diisi.</p>
                    </div>
                    <div class="field-grid field-grid-identity">
                        <label class="field"><span>Nama lengkap *</span>
                            <input type="text" name="nama" maxlength="100" autocomplete="name" value="<?php echo e($old['nama']); ?>"></label>
                        <label class="field"><span>NIM</span>
                            <input type="text" name="nim" maxlength="30" autocomplete="off" value="<?php echo e($old['nim']); ?>"></label>
                        <label class="field"><span>Program studi</span>
                            <input type="text" name="prodi" maxlength="100" value="<?php echo e($old['prodi']); ?>"></label>
                        <label class="field"><span>Email (opsional)</span>
                            <input type="email" name="email" maxlength="150" autocomplete="email" value="<?php echo e($old['email']); ?>"></label>
                        <label class="field"><span>No. HP / WhatsApp (opsional)</span>
                            <input type="tel" name="no_hp" maxlength="30" autocomplete="tel" value="<?php echo e($old['no_hp']); ?>"></label>
                    </div>
                </section>

                <section class="form-section" aria-labelledby="aspirasi-detail-title">
                    <div class="form-section-heading">
                        <h3 id="aspirasi-detail-title">Ceritakan aspirasi</h3>
                        <p>Jelaskan masalah dan harapan Anda dengan singkat dan jelas.</p>
                    </div>
                    <div class="field-grid field-grid-report">
                        <label class="field"><span>Kategori *</span>
                            <select name="kategori" required>
                                <option value="">Pilih kategori</option>
                                <?php foreach ($kategoriList as $k => $label): ?>
                                    <option value="<?php echo e($k); ?>" <?php echo $old['kategori'] === $k ? 'selected' : ''; ?>><?php echo e($label); ?></option>
                                <?php endforeach; ?>
                            </select></label>
                        <label class="field"><span>Judul singkat *</span>
                            <input type="text" name="judul" minlength="5" maxlength="200" required value="<?php echo e($old['judul']); ?>"></label>
                    </div>

                    <label class="field"><span>Isi aspirasi * <small>20–3000 karakter</small></span>
                        <textarea name="isi" rows="7" minlength="20" maxlength="3000" required><?php echo e($old['isi']); ?></textarea></label>
                </section>

                <div class="form-submit">
                    <p>Setelah dikirim, Anda akan menerima kode tiket untuk memantau tindak lanjut.</p>
                    <button type="submit" class="btn btn-dark">Kirim aspirasi <span class="arrow-icon" aria-hidden="true"></span></button>
                </div>
            </form>

            <script>
                // Sembunyikan kolom identitas saat anonim dicentang
                (function () {
                    var cb = document.getElementById('anonim');
                    var box = document.getElementById('identitas');
                    function ubah() { box.style.display = cb.checked ? 'none' : ''; }
                    cb.addEventListener('change', ubah);
                    ubah();
                })();
            </script>
        <?php endif; ?>
    </div>
</section>

<?php include 'footer.php'; ?>
