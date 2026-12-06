<?php
include_once 'config.php';
include_once 'baseurl.php';
include_once 'function.php';

$active_page = '';
$page_title  = 'Redaksi';
$breadcrumb  = ['Home' => 'index.php', 'Redaksi' => 'active'];
include 'header.php';

// Tampilkan daftar editor & admin yang aktif (is_approved = 1) sebagai susunan redaksi.
// Kontributor tidak ditampilkan di sini karena jumlahnya bisa sangat banyak/berubah-ubah;
// halaman ini fokus ke penanggung jawab editorial.
$sqlTim = "SELECT u.username, r.nama_role
           FROM bem_user u
           JOIN bem_role r ON u.id_role = r.id_role
           WHERE u.is_approved = 1 AND LOWER(r.nama_role) IN ('admin', 'editor')
           ORDER BY FIELD(LOWER(r.nama_role), 'admin', 'editor'), u.username ASC";
$resultTim = $conn->query($sqlTim);
?>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="sidebar-widget">
            <h1 class="h3 mb-3">Susunan Redaksi</h1>
            <p>
                Berikut adalah tim yang bertanggung jawab atas proses editorial di BEM-KM-UMLA —
                mulai dari peninjauan naskah, penyuntingan, hingga persetujuan akhir sebelum sebuah
                berita dipublikasikan kepada pembaca.
            </p>

            <?php if ($resultTim && $resultTim->num_rows > 0): ?>
                <div class="table-responsive mt-3">
                    <table class="table table-borderless">
                        <thead>
                            <tr class="border-bottom">
                                <th>Nama</th>
                                <th>Peran</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($t = $resultTim->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($t['username']); ?></td>
                                    <td><span class="badge bg-secondary"><?php echo htmlspecialchars(ucfirst($t['nama_role'])); ?></span></td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p class="text-muted">Data redaksi belum tersedia.</p>
            <?php endif; ?>

            <p class="text-muted small mt-4">
                Susunan di atas diambil otomatis dari data akun editor dan admin yang aktif di sistem.
            </p>
        </div>
    </div>

    <?php include 'sidebar.php'; ?>
</div>

<?php include 'footer.php'; ?>