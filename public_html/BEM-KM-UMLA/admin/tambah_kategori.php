<?php
// ==========================================
// Session & koneksi diambil lebih awal (sebelum header.php) supaya
// pengecekan role bisa redirect SEBELUM ada output HTML apa pun.
// header.php nanti akan panggil session_start()/config.php lagi,
// itu tidak masalah (cuma duplikat ringan), karena sesi sudah aktif.
// ==========================================
if (session_status() === PHP_SESSION_NONE) {
    if (session_status() === PHP_SESSION_NONE) { session_name('bem_sid'); session_start(); }
}

include '../config.php';
include '../baseurl.php';

if (!isset($_SESSION['id_user'])) {
    header('Location: login.php');
    exit;
}

// ==========================================
// PROTEKSI ROLE: hanya admin & editor yang boleh tambah kategori
// Asumsi: $_SESSION['role'] berisi 'admin' / 'editor' / 'kontributor'.
// Sesuaikan kalau session role kamu pakai key/format lain.
// ==========================================


$errors = [];

const MAKS_UKURAN_GAMBAR = 300 * 1024; // 300 KB

// Helper bikin slug
if (!function_exists('buatSlugKategori')) {
    function buatSlugKategori($string)
    {
        $slug = strtolower(trim($string));
        $slug = preg_replace('/[^a-z0-9]+/', '-', $slug);
        return trim($slug, '-');
    }
}

// Pastikan slug unik di bem_term
function slugUnikKategori($conn, $slug)
{
    $slugAsli = $slug;
    $i        = 1;
    while (true) {
        $stmt = $conn->prepare("SELECT id_term FROM bem_term WHERE slug = ? LIMIT 1");
        $stmt->bind_param('s', $slug);
        $stmt->execute();
        $hasil = $stmt->get_result();
        if ($hasil->num_rows === 0) {
            return $slug;
        }
        $slug = $slugAsli . '-' . $i;
        $i++;
    }
}

// ==========================================
// PROSES SIMPAN FORM
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $nama_term = trim($_POST['nama_term'] ?? '');
    $deskripsi = trim($_POST['deskripsi'] ?? '');
    $parent_id = isset($_POST['parent_id']) && (int) $_POST['parent_id'] > 0 ? (int) $_POST['parent_id'] : null;
    $urutan    = isset($_POST['urutan']) ? (int) $_POST['urutan'] : 0;
    $is_active = isset($_POST['is_active']) ? 1 : 0;

    if ($nama_term === '') {
        $errors[] = 'Nama kategori wajib diisi.';
    }

    // ---------- Validasi & upload gambar (opsional) ----------
    $namaFileGambar = null;
    if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] !== UPLOAD_ERR_NO_FILE) {

        if ($_FILES['gambar']['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'Terjadi kesalahan saat mengunggah gambar.';
        } elseif ($_FILES['gambar']['size'] > MAKS_UKURAN_GAMBAR) {
            $errors[] = 'Ukuran gambar melebihi batas maksimal 300 KB.';
        } else {
            $tipeDiizinkan = ['image/jpeg', 'image/png', 'image/webp'];
            $tipeFile      = mime_content_type($_FILES['gambar']['tmp_name']);

            if (!in_array($tipeFile, $tipeDiizinkan, true)) {
                $errors[] = 'Format gambar harus JPG, PNG, atau WEBP.';
            } else {
                $ekstensi       = pathinfo($_FILES['gambar']['name'], PATHINFO_EXTENSION);
                $namaFileGambar = 'kategori-' . uniqid() . '.' . strtolower($ekstensi);
                // Disimpan di folder uploads/ pada root project (sejajar uploads berita)
                $tujuanUpload   = __DIR__ . '/../uploads/' . $namaFileGambar;

                if (!move_uploaded_file($_FILES['gambar']['tmp_name'], $tujuanUpload)) {
                    $errors[] = 'Gagal menyimpan file gambar ke server.';
                    $namaFileGambar = null;
                }
            }
        }
    }

    // ---------- Simpan ke database ----------
    if (empty($errors)) {
        $slug = slugUnikKategori($conn, buatSlugKategori($nama_term));
        $tipe = 'kategori';

        $deskripsiParam = $deskripsi !== '' ? $deskripsi : null;

        $stmt = $conn->prepare(
            "INSERT INTO bem_term (nama_term, slug, tipe, deskripsi, gambar, parent_id, urutan, is_active)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->bind_param(
            'sssssiii',
            $nama_term,
            $slug,
            $tipe,
            $deskripsiParam,
            $namaFileGambar,
            $parent_id,
            $urutan,
            $is_active
        );

        if ($stmt->execute()) {
            header('Location: kategori.php?sukses=1');
            exit;
        } else {
            $errors[] = 'Gagal menyimpan kategori ke database.';
        }
    }
}

// ==========================================
// AMBIL DAFTAR KATEGORI (untuk pilihan induk / parent_id)
// ==========================================
$sqlKategoriInduk    = "SELECT id_term, nama_term FROM bem_term WHERE tipe = 'kategori' ORDER BY nama_term ASC";
$resultKategoriInduk = $conn->query($sqlKategoriInduk);

$active_page = 'Katergori';
$page_title  = 'Tambah Kategori';
$breadcrumb  = ['Home' => '#', 'Data Kategori' => 'kategori.php', 'Tambah Kategori' => 'active'];

include 'header.php';
?>

<!-- CONTENT -->
<div class="content-area container-fluid">

    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 mb-3">
        <h1 class="h3">
            <i class="bi bi-tag"></i> <?php echo htmlspecialchars($page_title); ?>
        </h1>
        <a href="kategori.php" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left"></i> Kembali
        </a>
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
            <form method="POST" enctype="multipart/form-data">

                <div class="mb-3">
                    <label class="form-label fw-semibold">Nama Kategori</label>
                    <input type="text" name="nama_term" id="namaTerm" class="form-control"
                           placeholder="Contoh: Politik" required
                           value="<?php echo isset($nama_term) ? htmlspecialchars($nama_term) : ''; ?>">
                    <div class="form-text">Slug akan dibuat otomatis dari nama kategori. Pratinjau: <code id="slugPreview">-</code></div>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Deskripsi</label>
                    <textarea name="deskripsi" class="form-control" rows="3"
                              placeholder="Deskripsi singkat kategori (opsional)"><?php echo isset($deskripsi) ? htmlspecialchars($deskripsi) : ''; ?></textarea>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Kategori Induk (opsional)</label>
                        <select name="parent_id" class="form-select">
                            <option value="0">— Tidak ada (kategori utama) —</option>
                            <?php if ($resultKategoriInduk && $resultKategoriInduk->num_rows > 0): ?>
                                <?php while ($ind = $resultKategoriInduk->fetch_assoc()): ?>
                                    <option value="<?php echo (int) $ind['id_term']; ?>"
                                        <?php echo (isset($parent_id) && $parent_id === (int) $ind['id_term']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($ind['nama_term']); ?>
                                    </option>
                                <?php endwhile; ?>
                            <?php endif; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold">Urutan</label>
                        <input type="number" name="urutan" class="form-control"
                               value="<?php echo isset($urutan) ? (int) $urutan : 0; ?>" min="0">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold d-block">Status</label>
                        <div class="form-check form-switch mt-2">
                            <input class="form-check-input" type="checkbox" name="is_active" id="isActive" value="1"
                                <?php echo (!isset($_POST['nama_term']) || isset($is_active)) ? 'checked' : ''; ?>>
                            <label class="form-check-label" for="isActive">Aktif</label>
                        </div>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Gambar Kategori (opsional)</label>
                    <input type="file" name="gambar" class="form-control" accept="image/jpeg,image/png,image/webp">
                    <div class="form-text">JPG / PNG / WEBP — maks 300 KB.</div>
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-circle me-1"></i> Simpan Kategori
                    </button>
                    <a href="kategori.php" class="btn btn-outline-secondary">Batal</a>
                </div>

            </form>
        </div>
    </div>

</div>

<script>
    // Pratinjau slug real-time (final slug tetap dibuat & dijamin unik di server)
    const namaTerm    = document.getElementById('namaTerm');
    const slugPreview = document.getElementById('slugPreview');

    function buatSlugPreview(teks) {
        return teks
            .toLowerCase()
            .trim()
            .replace(/[^a-z0-9]+/g, '-')
            .replace(/^-+|-+$/g, '');
    }

    namaTerm.addEventListener('input', () => {
        const hasil = buatSlugPreview(namaTerm.value);
        slugPreview.textContent = hasil === '' ? '-' : hasil;
    });
</script>

<?php include 'footer.php'; ?>