<?php
$active_page = 'kategori';
$page_title  = 'Detail Kategori';
$breadcrumb  = ['Home' => '#', 'Detail Kategori' => 'active'];
include 'header.php';

// Validasi parameter id
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: data_kategori.php");
    exit;
}

$id_term = (int) $_GET['id'];

// bem_term
// id_term, nama_term, slug, tipe(enum: 'kategori','tag'), deskripsi, gambar,
// parent_id, urutan, is_active, created_at, updated_at

// Self-join ke bem_term untuk ambil nama kategori induk (parent_id), kalau ada
$sql = "SELECT id_term, nama_term, slug, tipe, deskripsi, gambar, urutan, is_active, created_at, updated_at
        FROM bem_term
        WHERE id_term = $id_term AND tipe = 'kategori'";
$result   = $conn->query($sql);
$kategori = $result ? $result->fetch_assoc() : null;

if (!$kategori) {
    header("Location: data_kategori.php");
    exit;
}
?>

<!-- CONTENT -->
<div class="content-area container-fluid">

    <!-- Page Header -->
    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 mb-3">
        <h1 class="h3">
            <i class="bi bi-folder2-open"></i> <?php echo $page_title; ?>
        </h1>
        <a href="kategori.php" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left"></i> Kembali
        </a>
    </div>

    <div class="row">
        <div class="col-lg-7">
            <div class="card mb-4">
                <?php if (!empty($kategori['gambar'])): ?>
                    <img src="uploads/<?php echo htmlspecialchars($kategori['gambar']); ?>"
                         class="card-img-top" alt="<?php echo htmlspecialchars($kategori['nama_term']); ?>"
                         style="max-height: 300px; object-fit: cover;">
                <?php endif; ?>

                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <h4 class="card-title mb-0"><?php echo htmlspecialchars($kategori['nama_term']); ?></h4>
                        <span class="badge <?php echo $kategori['is_active'] ? 'bg-success' : 'bg-secondary'; ?>">
                            <?php echo $kategori['is_active'] ? 'Aktif' : 'Nonaktif'; ?>
                        </span>
                    </div>

                    <p class="text-muted mb-3">
                        <i class="bi bi-tag"></i> <?php echo htmlspecialchars(ucfirst($kategori['tipe'])); ?>
                        &nbsp;|&nbsp;
                        <i class="bi bi-link-45deg"></i> <code><?php echo htmlspecialchars($kategori['slug']); ?></code>
                    </p>

                    <?php if (!empty($kategori['deskripsi'])): ?>
                        <hr>
                        <p><?php echo nl2br(htmlspecialchars($kategori['deskripsi'])); ?></p>
                    <?php else: ?>
                        <p class="text-muted fst-italic">Belum ada deskripsi.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card mb-4">
                <div class="card-header">
                    <i class="bi bi-info-circle"></i> Informasi Kategori
                </div>
                <div class="card-body">
                    <table class="table table-borderless table-sm mb-0">
                        <tr>
                            <th style="width: 45%;">ID Term</th>
                            <td>: <?php echo htmlspecialchars($kategori['id_term']); ?></td>
                        </tr>
                        <tr>
                            <th>Kategori Induk</th>
                            <td>: <?php echo $kategori['parent_nama'] ? htmlspecialchars($kategori['parent_nama']) : '<span class="text-muted">- (kategori utama)</span>'; ?></td>
                        </tr>
                        <tr>
                            <th>Urutan</th>
                            <td>: <?php echo (int) $kategori['urutan']; ?></td>
                        </tr>
                        <tr>
                            <th>Status</th>
                            <td>: <span class="badge <?php echo $kategori['is_active'] ? 'bg-success' : 'bg-secondary'; ?>">
                                    <?php echo $kategori['is_active'] ? 'Aktif' : 'Nonaktif'; ?>
                                  </span></td>
                        </tr>
                        <tr>
                            <th>Dibuat</th>
                            <td>: <?php echo date('d M Y H:i', strtotime($kategori['created_at'])); ?></td>
                        </tr>
                        <tr>
                            <th>Diperbarui</th>
                            <td>: <?php echo date('d M Y H:i', strtotime($kategori['updated_at'])); ?></td>
                        </tr>
                    </table>
                </div>
            </div>

            <div class="d-grid gap-2">
                <a href="edit_kategori.php?id=<?php echo $kategori['id_term']; ?>" class="btn btn-warning">
                    <i class="bi bi-pencil"></i> Edit Kategori
                </a>
                <a href="kategori.php" class="btn btn-outline-secondary">
                    <i class="bi bi-list"></i> Kembali ke Daftar
                </a>
            </div>
        </div>
    </div>

    <!-- Artikel dalam kategori ini -->
    <div class="card mb-4">
        <div class="card-header">
            <i class="bi bi-file-earmark-text"></i> Artikel dalam Kategori Ini
        </div>
        <div class="card-body">
            <?php
            // Relasi bem_post <-> bem_term lewat tabel pivot bem_relation
            // bem_relation: id_relation, id_post, id_term, created_at
            $sqlPost = "SELECT p.id_post, p.judul, p.status
                        FROM bem_post p
                        JOIN bem_term_relation r ON p.id_post = r.id_post
                        WHERE r.id_term = {$kategori['id_term']}
                        ORDER BY p.created_at DESC";
            $resultPost = $conn->query($sqlPost);
            ?>

            <?php if ($resultPost && $resultPost->num_rows > 0): ?>
                <ul class="list-group list-group-flush">
                    <?php while ($p = $resultPost->fetch_assoc()): ?>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <a href="detail_artikel.php?id=<?php echo $p['id_post']; ?>">
                                <?php echo htmlspecialchars($p['judul']); ?>
                            </a>
                            <span class="badge bg-secondary text-uppercase"><?php echo htmlspecialchars($p['status']); ?></span>
                        </li>
                    <?php endwhile; ?>
                </ul>
            <?php else: ?>
                <p class="text-muted mb-0">Belum ada artikel dalam kategori ini.</p>
            <?php endif; ?>
        </div>
    </div>

</div>

<?php
include 'footer.php';
?>