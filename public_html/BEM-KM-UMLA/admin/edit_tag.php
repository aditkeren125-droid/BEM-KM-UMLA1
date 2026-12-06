<?php
if (session_status() === PHP_SESSION_NONE) { session_name('bem_sid'); session_start(); }
include '../config.php';
include '../function.php';
include '../baseurl.php';

// ==========================================
// PROTEKSI HALAMAN: hanya user yang login boleh akses
// ==========================================
if (!isset($_SESSION['id_user'])) {
    header('Location: login.php');
    exit;
}

$id_user_login = (int) $_SESSION['id_user'];

// ==========================================
// PROTEKSI ROLE: halaman ini khusus admin
// ==========================================
$stmtRole = $conn->prepare(
    "SELECT r.nama_role
     FROM bem_user u
     LEFT JOIN bem_role r ON u.id_role = r.id_role
     WHERE u.id_user = ?"
);
$stmtRole->bind_param('i', $id_user_login);
$stmtRole->execute();
$dataRole  = $stmtRole->get_result()->fetch_assoc();
$nama_role = strtolower($dataRole['nama_role'] ?? '');

if ($nama_role !== 'admin') {
    header('Location: dashboard.php');
    exit;
}

// ==========================================
// VALIDASI PARAMETER & AMBIL DATA TAG
// ==========================================
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: tag.php?error=id_invalid');
    exit;
}
$id_term = (int) $_GET['id'];

$stmtTag = $conn->prepare("SELECT * FROM bem_term WHERE id_term = ? AND tipe = 'tag'");
$stmtTag->bind_param('i', $id_term);
$stmtTag->execute();
$tagLama = $stmtTag->get_result()->fetch_assoc();

if (!$tagLama) {
    header('Location: tag.php?error=not_found');
    exit;
}

$errors = [];

if (!function_exists('buatSlug')) {
    function buatSlug($string)
    {
        $slug = strtolower(trim($string));
        $slug = preg_replace('/[^a-z0-9]+/', '-', $slug);
        return trim($slug, '-');
    }
}

// Slug unik lintas bem_term, mengecualikan tag ini sendiri
function slugUnikTermEdit($conn, $slug, $id_term_saat_ini)
{
    $slugAsli = $slug;
    $i        = 1;
    while (true) {
        $stmt = $conn->prepare("SELECT id_term FROM bem_term WHERE slug = ? AND id_term != ? LIMIT 1");
        $stmt->bind_param('si', $slug, $id_term_saat_ini);
        $stmt->execute();
        $hasil = $stmt->get_result();
        if ($hasil->num_rows === 0) {
            return $slug;
        }
        $slug = $slugAsli . '-' . $i;
        $i++;
    }
}

// Nilai default form dari data lama
$nama_term = $tagLama['nama_term'];
$deskripsi = $tagLama['deskripsi'];
$urutan    = $tagLama['urutan'];
$is_active = $tagLama['is_active'];

// ==========================================
// PROSES SIMPAN PERUBAHAN
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $nama_term = trim($_POST['nama_term'] ?? '');
    $deskripsi = trim($_POST['deskripsi'] ?? '');
    $urutan    = isset($_POST['urutan']) ? (int) $_POST['urutan'] : 0;
    $is_active = isset($_POST['is_active']) ? 1 : 0;

    if ($nama_term === '') {
        $errors[] = 'Nama tag wajib diisi.';
    }

    if (empty($errors)) {
        $slug = slugUnikTermEdit($conn, buatSlug($nama_term), $id_term);

        $stmt = $conn->prepare(
            "UPDATE bem_term SET nama_term = ?, slug = ?, deskripsi = ?, urutan = ?, is_active = ? WHERE id_term = ?"
        );
        $stmt->bind_param('sssiii', $nama_term, $slug, $deskripsi, $urutan, $is_active, $id_term);

        if ($stmt->execute()) {
            header('Location: tag.php?sukses=edit');
            exit;
        } else {
            $errors[] = 'Gagal menyimpan perubahan ke database.';
        }
    }
}

$active_page = 'tag';
$page_title  = 'Edit Tag';
$breadcrumb  = ['Home' => '#', 'Tag Berita' => 'tag.php', 'Edit Tag' => 'active'];
include 'header.php';
?>

<div class="content-area container-fluid">

    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 mb-3">
        <h1 class="h3">
            <i class="bi bi-pencil-square"></i> <?php echo $page_title; ?>
        </h1>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <ul class="mb-0">
                <?php foreach ($errors as $e): ?>
                    <li><?php echo htmlspecialchars($e); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <div class="card">
        <div class="card-body">
            <form method="POST">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Nama Tag</label>
                    <input type="text" name="nama_term" class="form-control" required
                           value="<?php echo htmlspecialchars($nama_term); ?>">
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Deskripsi (opsional)</label>
                    <textarea name="deskripsi" class="form-control" rows="3"><?php echo htmlspecialchars($deskripsi ?? ''); ?></textarea>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Urutan</label>
                    <input type="number" name="urutan" class="form-control" style="max-width:150px;"
                           value="<?php echo (int) $urutan; ?>">
                </div>

                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" name="is_active" id="is_active"
                           <?php echo $is_active ? 'checked' : ''; ?>>
                    <label class="form-check-label" for="is_active">Aktif</label>
                </div>

                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-save"></i> Simpan Perubahan
                </button>
                <a href="tag.php" class="btn btn-outline-secondary">
                    <i class="bi bi-x-circle"></i> Batal
                </a>
            </form>
        </div>
    </div>

</div>

<?php
include 'footer.php';
?>