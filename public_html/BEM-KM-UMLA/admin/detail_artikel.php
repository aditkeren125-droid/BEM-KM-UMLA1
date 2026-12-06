<?php
$active_page = 'artikel';
$page_title  = 'Detail Artikel';
$breadcrumb  = ['Home' => '#', 'Detail Artikel' =>  'active'];
include 'header.php';

// Validasi parameter id
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: data_artikel.php");
    exit;
}

$id_post = (int) $_GET['id'];

// bem_post
// id_post, judul, slug, konten, excerpt, gambar, type_post, status, views, id_user, published_at, created_at, updated_at

// Join ke bem_user untuk menampilkan nama penulis
// Asumsi: bem_user punya kolom username. Sesuaikan kalau nama kolomnya beda.
$stmt = $conn->prepare(
    "SELECT p.*, u.username
     FROM bem_post p
     LEFT JOIN bem_user u ON p.id_user = u.id_user
     WHERE p.id_post = ?"
);
$stmt->bind_param("i", $id_post);
$stmt->execute();
$post = $stmt->get_result()->fetch_assoc();

if (!$post) {
    header("Location: data_artikel.php");
    exit;
}

// Badge warna berdasarkan status
$statusBadge = match (strtolower($post['status'] ?? '')) {
    'published', 'publish' => 'bg-success',
    'draft'                => 'bg-secondary',
    'pending'              => 'bg-warning text-dark',
    default                => 'bg-light text-dark',
};
?>

<!-- CONTENT -->
<div class="content-area container-fluid">

    <!-- Page Header -->
    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 mb-3">
        <h1 class="h3">
            <i class="bi bi-file-earmark-text"></i> <?php echo $page_title; ?>
        </h1>
        <a href="data_artikel.php" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left"></i> Kembali
        </a>
    </div>

    <div class="row">
        <div class="col-lg-8">
            <div class="card mb-4">
                <?php if (!empty($post['gambar'])): ?>
                    <img src="../uploads/<?php echo htmlspecialchars($post['gambar']); ?>"
                         class="card-img-top" alt="<?php echo htmlspecialchars($post['judul']); ?>"
                         style="max-height: 400px; object-fit: cover;">
                <?php endif; ?>

                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <h4 class="card-title mb-0"><?php echo htmlspecialchars($post['judul']); ?></h4>
                        <span class="badge <?php echo $statusBadge; ?> text-uppercase">
                            <?php echo htmlspecialchars($post['status']); ?>
                        </span>
                    </div>

                    <p class="text-muted mb-3">
                        <i class="bi bi-tag"></i> <?php echo htmlspecialchars($post['type_post']); ?>
                        &nbsp;|&nbsp;
                        <i class="bi bi-person"></i> <?php echo htmlspecialchars($post['username'] ?? 'Unknown'); ?>
                        &nbsp;|&nbsp;
                        <i class="bi bi-eye"></i> <?php echo (int) $post['views']; ?> views
                    </p>

                    <?php if (!empty($post['excerpt'])): ?>
                        <p class="fst-italic border-start border-3 ps-3 text-secondary">
                            <?php echo nl2br(htmlspecialchars($post['excerpt'])); ?>
                        </p>
                    <?php endif; ?>

                    <hr>

                    <div class="post-content">
                        <?php
                        // Konten HTML dari editor (mis. TinyMCE/CKEditor) — tidak di-escape,
                        // pastikan input sudah disanitasi sebelum disimpan ke database
                        echo $post['konten'];
                        ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card mb-4">
                <div class="card-header">
                    <i class="bi bi-info-circle"></i> Informasi Artikel
                </div>
                <div class="card-body">
                    <table class="table table-borderless table-sm mb-0">
                        <tr>
                            <th style="width: 45%;">ID Post</th>
                            <td>: <?php echo htmlspecialchars($post['id_post']); ?></td>
                        </tr>
                        <tr>
                            <th>Slug</th>
                            <td>: <code><?php echo htmlspecialchars($post['slug']); ?></code></td>
                        </tr>
                        <tr>
                            <th>Type Post</th>
                            <td>: <?php echo htmlspecialchars($post['type_post']); ?></td>
                        </tr>
                        <tr>
                            <th>Status</th>
                            <td>: <span class="badge <?php echo $statusBadge; ?>"><?php echo htmlspecialchars($post['status']); ?></span></td>
                        </tr>
                        <tr>
                            <th>Views</th>
                            <td>: <?php echo (int) $post['views']; ?></td>
                        </tr>
                        <tr>
                            <th>Penulis</th>
                            <td>: <?php echo htmlspecialchars($post['username'] ?? 'Unknown'); ?></td>
                        </tr>
                        <tr>
                            <th>Dipublikasikan</th>
                            <td>: <?php echo $post['published_at'] ? date('d M Y H:i', strtotime($post['published_at'])) : '-'; ?></td>
                        </tr>
                        <tr>
                            <th>Dibuat</th>
                            <td>: <?php echo date('d M Y H:i', strtotime($post['created_at'])); ?></td>
                        </tr>
                        <tr>
                            <th>Diperbarui</th>
                            <td>: <?php echo date('d M Y H:i', strtotime($post['updated_at'])); ?></td>
                        </tr>
                    </table>
                </div>
            </div>

            <div class="d-grid gap-2">
                <a href="edit_artikel.php?id=<?php echo $post['id_post']; ?>" class="btn btn-warning">
                    <i class="bi bi-pencil"></i> Edit Artikel
                </a>
                <a href="data_artikel.php" class="btn btn-outline-secondary">
                    <i class="bi bi-list"></i> Kembali ke Daftar
                </a>
            </div>
        </div>
    </div>

</div>

<?php
include 'footer.php';
?>