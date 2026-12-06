<?php
// admin/pengaturan.php -- pengaturan situs (khusus admin)
require_once '_lib.php';
$me = admin_gate(['admin']);

// kunci => [label, tipe, bantuan, grup]
$bidang = [
    'nama_kabinet'          => ['Nama kabinet', 'text', '', 'Identitas'],
    'periode_aktif'         => ['Periode aktif', 'text', 'Format 2026/2027. Menentukan struktur kabinet yang tampil di situs.', 'Identitas'],
    'tagline_footer'        => ['Teks singkat di footer', 'textarea', '', 'Identitas'],
    'hashtag'               => ['Hashtag', 'text', '', 'Identitas'],
    'email_kontak'          => ['Email resmi', 'email', '', 'Kontak'],
    'nama_sekretariat'      => ['Nama sekretariat', 'text', '', 'Kontak'],
    'alamat_sekretariat'    => ['Alamat sekretariat', 'textarea', '', 'Kontak'],
    'instagram'             => ['Instagram', 'text', 'Contoh: @bemkm.umla', 'Kontak'],
    'aspirasi_dibuka'       => ['Formulir aspirasi dibuka', 'bool', 'Jika dimatikan, mahasiswa tidak bisa mengirim aspirasi baru.', 'Layanan'],
    'aspirasi_maks_per_jam' => ['Batas kiriman aspirasi per IP per jam', 'number', 'Mencegah spam.', 'Layanan'],
    'pendaftaran_dibuka'    => ['Pendaftaran akun admin/penulis dibuka', 'bool', 'Juga bisa diatur dari menu Data Pengguna.', 'Keamanan'],
    'login_maks_gagal'      => ['Maks. login gagal sebelum diblokir 15 menit', 'number', 'Per alamat IP.', 'Keamanan'],
];

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_cek()) {
        $errors[] = 'Sesi form kedaluwarsa. Muat ulang halaman lalu coba lagi.';
    } else {
        $baru = [];
        foreach ($bidang as $kunci => $b) {
            if ($b[1] === 'bool') {
                $baru[$kunci] = isset($_POST[$kunci]) ? '1' : '0';
                continue;
            }
            $nilai = trim((string) ($_POST[$kunci] ?? ''));
            if ($b[1] === 'number') {
                $n = (int) $nilai;
                $nilai = (string) max(1, min(1000, $n));
            } elseif ($b[1] === 'email' && $nilai !== '' && !filter_var($nilai, FILTER_VALIDATE_EMAIL)) {
                $errors[] = 'Format email tidak valid.';
            } elseif ($kunci === 'periode_aktif' && !preg_match('~^\d{4}/\d{4}$~', $nilai)) {
                $errors[] = 'Periode aktif harus berformat 2026/2027.';
            }
            $baru[$kunci] = teks_potong($nilai, 500);
        }

        if (!$errors) {
            $diubah = [];
            foreach ($baru as $kunci => $nilai) {
                if (setting($kunci) !== $nilai) {
                    $diubah[] = $kunci;
                }
                setting_simpan($kunci, $nilai);
            }
            catat_log('ubah_pengaturan', 'pengaturan', null, $diubah ? 'Diubah: ' . implode(', ', $diubah) : 'Disimpan tanpa perubahan');
            flash_set('success', 'Pengaturan disimpan.');
            header('Location: pengaturan.php');
            exit;
        }
    }
}

$grup = [];
foreach ($bidang as $kunci => $b) {
    $grup[$b[3]][$kunci] = $b;
}

$active_page = 'pengaturan';
$page_title  = 'Pengaturan Situs';
$breadcrumb  = ['Home' => 'dashboard.php', 'Pengaturan' => 'active'];
include 'header.php';
?>
<div class="content-area container-fluid">
    <div class="pt-3 mb-3"><h1 class="h3 mb-0"><i class="bi bi-gear"></i> <?php echo e($page_title); ?></h1></div>
    <?php echo flash_tampil(); ?>
    <?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $m): ?><li><?php echo e($m); ?></li><?php endforeach; ?></ul></div><?php endif; ?>

    <form method="POST" class="row g-4">
        <?php echo csrf_field(); ?>
        <?php foreach ($grup as $namaGrup => $isi): ?>
            <div class="col-lg-6">
                <div class="card h-100">
                    <div class="card-header"><?php echo e($namaGrup); ?></div>
                    <div class="card-body">
                        <?php foreach ($isi as $kunci => $b):
                            $nilai = isset($_POST[$kunci]) ? (string) $_POST[$kunci] : setting($kunci); ?>
                            <div class="mb-3">
                                <?php if ($b[1] === 'bool'): ?>
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" name="<?php echo e($kunci); ?>" id="f_<?php echo e($kunci); ?>"
                                               <?php echo ($_SERVER['REQUEST_METHOD'] === 'POST' ? isset($_POST[$kunci]) : $nilai === '1') ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="f_<?php echo e($kunci); ?>"><?php echo e($b[0]); ?></label>
                                    </div>
                                <?php else: ?>
                                    <label class="form-label small mb-1" for="f_<?php echo e($kunci); ?>"><?php echo e($b[0]); ?></label>
                                    <?php if ($b[1] === 'textarea'): ?>
                                        <textarea class="form-control form-control-sm" rows="3" name="<?php echo e($kunci); ?>" id="f_<?php echo e($kunci); ?>"><?php echo e($nilai); ?></textarea>
                                    <?php else: ?>
                                        <input type="<?php echo e($b[1]); ?>" class="form-control form-control-sm" name="<?php echo e($kunci); ?>" id="f_<?php echo e($kunci); ?>" value="<?php echo e($nilai); ?>">
                                    <?php endif; ?>
                                <?php endif; ?>
                                <?php if ($b[2] !== ''): ?><div class="form-text"><?php echo e($b[2]); ?></div><?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
        <div class="col-12"><button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> Simpan pengaturan</button></div>
    </form>
</div>
<?php include 'footer.php'; ?>
