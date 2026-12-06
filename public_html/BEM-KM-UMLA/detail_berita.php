<?php
include_once 'config.php';
include_once 'baseurl.php';
include_once 'function.php';
if (session_status() === PHP_SESSION_NONE) { session_name('bem_sid'); session_start(); }

// ==========================================
// AMBIL ARTIKEL BERDASARKAN SLUG
// ==========================================
if (!isset($_GET['slug']) || trim($_GET['slug']) === '') {
    header('Location: index.php');
    exit;
}
$slug = trim($_GET['slug']);

$stmtPost = $conn->prepare(
    "SELECT p.*, u.username,
            (SELECT t.nama_term FROM bem_term_relation r JOIN bem_term t ON r.id_term = t.id_term
             WHERE r.id_post = p.id_post AND t.tipe = 'kategori' LIMIT 1) AS nama_kategori,
            (SELECT t.slug FROM bem_term_relation r JOIN bem_term t ON r.id_term = t.id_term
             WHERE r.id_post = p.id_post AND t.tipe = 'kategori' LIMIT 1) AS slug_kategori,
            (SELECT t.id_term FROM bem_term_relation r JOIN bem_term t ON r.id_term = t.id_term
             WHERE r.id_post = p.id_post AND t.tipe = 'kategori' LIMIT 1) AS id_kategori
     FROM bem_post p
     LEFT JOIN bem_user u ON p.id_user = u.id_user
     WHERE p.slug = ? AND p.status = 'published'"
);
$stmtPost->bind_param('s', $slug);
$stmtPost->execute();
$post = $stmtPost->get_result()->fetch_assoc();

if (!$post) {
    header('Location: index.php');
    exit;
}
$id_post = (int) $post['id_post'];

// Daftar tag artikel ini
$stmtTags = $conn->prepare(
    "SELECT t.nama_term, t.slug FROM bem_term_relation r JOIN bem_term t ON r.id_term = t.id_term
     WHERE r.id_post = ? AND t.tipe = 'tag'"
);
$stmtTags->bind_param('i', $id_post);
$stmtTags->execute();
$resultTags = $stmtTags->get_result();
$daftarTag = [];
while ($t = $resultTags->fetch_assoc()) {
    $daftarTag[] = $t;
}

// ==========================================
// ARTIKEL TERKAIT ("Baca Juga") -- diutamakan kategori yang sama,
// kalau artikel tidak punya kategori (atau kurang dari 2 hasil), fallback ke artikel terbaru lainnya
// ==========================================
$daftarBacaJuga = [];

if (!empty($post['id_kategori'])) {
    $idKategoriInt = (int) $post['id_kategori'];
    $sqlBacaJuga = "SELECT p.id_post, p.judul, p.slug, p.gambar
                    FROM bem_post p
                    JOIN bem_term_relation r ON p.id_post = r.id_post
                    WHERE r.id_term = $idKategoriInt
                      AND p.status = 'published'
                      AND p.id_post != $id_post
                    ORDER BY p.published_at DESC
                    LIMIT 3";
    $resultBacaJuga = $conn->query($sqlBacaJuga);
    if ($resultBacaJuga) {
        while ($b = $resultBacaJuga->fetch_assoc()) {
            $daftarBacaJuga[] = $b;
        }
    }
}

// Fallback: kalau artikel terkait dari kategori yang sama kurang dari 2, lengkapi dari artikel terbaru lain
if (count($daftarBacaJuga) < 2) {
    $idTerpakai = array_column($daftarBacaJuga, 'id_post');
    $idTerpakai[] = $id_post;
    $sisaSlot = 3 - count($daftarBacaJuga);
    $listPengecualian = implode(',', array_map('intval', $idTerpakai));

    $sqlFallback = "SELECT id_post, judul, slug, gambar
                    FROM bem_post
                    WHERE status = 'published' AND id_post NOT IN ($listPengecualian)
                    ORDER BY published_at DESC
                    LIMIT $sisaSlot";
    $resultFallback = $conn->query($sqlFallback);
    if ($resultFallback) {
        while ($b = $resultFallback->fetch_assoc()) {
            $daftarBacaJuga[] = $b;
        }
    }
}

$id_user_login = isset($_SESSION['id_user']) ? (int) $_SESSION['id_user'] : null;
$ip_address    = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';

$errorsKomentar = [];
$suksesKomentar = false;

// ==========================================
// PROSES AKSI POST (kirim komentar)
// Catatan: like/dislike SUDAH TIDAK diproses di sini lagi.
// Like/dislike sekarang murni di sisi client (localStorage, key "like-bemkmumla"),
// karena tabel bem_post_like sudah dihapus dari database.
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    // ---------- KIRIM KOMENTAR ----------
    if ($aksi === 'komentar') {
        $konten   = trim($_POST['konten'] ?? '');
        $parentId = isset($_POST['parent_id']) && (int) $_POST['parent_id'] > 0 ? (int) $_POST['parent_id'] : null;

        if ($id_user_login) {
            // User login: nama & email otomatis dari akunnya
            $nama  = $_SESSION['username'] ?? 'User';
            $email = $_SESSION['email'] ?? '';
        } else {
            $nama  = trim($_POST['nama'] ?? '');
            $email = trim($_POST['email'] ?? '');
        }
        $website = trim($_POST['website'] ?? '');

        if ($nama === '') {
            $errorsKomentar[] = 'Nama wajib diisi.';
        }
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errorsKomentar[] = 'Email tidak valid.';
        }
        if ($konten === '') {
            $errorsKomentar[] = 'Komentar tidak boleh kosong.';
        }

        if (empty($errorsKomentar)) {
            $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
            $stmtKomentar = $conn->prepare(
                "INSERT INTO bem_komentar (id_post, id_user, nama, email, website, konten, parent_id, status, ip_address, user_agent)
                 VALUES (?, ?, ?, ?, ?, ?, ?, 'pending', ?, ?)"
            );
            $stmtKomentar->bind_param(
                'iissssiss',
                $id_post, $id_user_login, $nama, $email, $website, $konten, $parentId, $ip_address, $userAgent
            );
            $stmtKomentar->execute();
            $suksesKomentar = true;
        }
    }
}

// ==========================================
// VIEW COUNTER (hanya sekali per sesi browser, dan hanya saat GET, bukan POST)
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if (!isset($_SESSION['dilihat']) || !is_array($_SESSION['dilihat'])) {
        $_SESSION['dilihat'] = [];
    }
    if (!in_array($id_post, $_SESSION['dilihat'], true)) {
        $conn->query("UPDATE bem_post SET views = views + 1 WHERE id_post = $id_post");

        $hariIni = date('Y-m-d');
        $stmtStat = $conn->prepare(
            "INSERT INTO bem_post_statistik (id_post, tanggal, views)
             VALUES (?, ?, 1)
             ON DUPLICATE KEY UPDATE views = views + 1"
        );
        $stmtStat->bind_param('is', $id_post, $hariIni);
        $stmtStat->execute();

        $_SESSION['dilihat'][] = $id_post;
        $post['views']++; // biar angka yang tampil di halaman ini juga langsung update
    }
}

// ==========================================
// AMBIL KOMENTAR (hanya yang approved), berjenjang 1 level (komentar -> balasan)
// ==========================================
$stmtKomentarUtama = $conn->prepare(
    "SELECT * FROM bem_komentar WHERE id_post = ? AND parent_id IS NULL AND status = 'approved' ORDER BY created_at ASC"
);
$stmtKomentarUtama->bind_param('i', $id_post);
$stmtKomentarUtama->execute();
$resultKomentarUtama = $stmtKomentarUtama->get_result();

$semuaKomentarUtama = [];
while ($k = $resultKomentarUtama->fetch_assoc()) {
    $semuaKomentarUtama[] = $k;
}

$stmtBalasan = $conn->prepare(
    "SELECT * FROM bem_komentar WHERE parent_id = ? AND status = 'approved' ORDER BY created_at ASC"
);

$totalKomentar = 0;
$sqlTotalKomentar = "SELECT COUNT(*) AS total FROM bem_komentar WHERE id_post = $id_post AND status = 'approved'";
$resultTotalKomentar = $conn->query($sqlTotalKomentar);
if ($resultTotalKomentar) {
    $totalKomentar = (int) $resultTotalKomentar->fetch_assoc()['total'];
}

// ==========================================
// DATA ARTIKEL INI UNTUK RIWAYAT BACA (localStorage, key "riwayat-baca-bemkmumla")
// Dipakai oleh script di bawah untuk mencatat kunjungan & dirender ke
// widget "Dibaca Hari Ini" di sidebar (lihat #riwayatBacaWidget).
// ==========================================
$dataArtikelUntukRiwayat = [
    'id_post' => $id_post,
    'judul'   => $post['judul'],
    'slug'    => $post['slug'],
    'gambar'  => $post['gambar'],
];

// ==========================================
// Variabel untuk header.php
// ==========================================
$active_page = $post['slug_kategori'] ? 'kategori-' . $post['slug_kategori'] : '';
$page_title  = $post['judul'];
$breadcrumb  = ['Home' => 'index.php'];
if ($post['nama_kategori']) {
    $breadcrumb[$post['nama_kategori']] = 'kategori.php?slug=' . urlencode($post['slug_kategori']);
}
$breadcrumb[mb_strimwidth($post['judul'], 0, 50, '...')] = 'active';

include 'header.php';

if (!function_exists('formatTanggalIndo')) {
    function formatTanggalIndo($tanggal)
    {
        $bulan = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        $waktu = strtotime($tanggal);
        return date('j', $waktu) . ' ' . $bulan[(int) date('n', $waktu)] . ' ' . date('Y', $waktu) . ', ' . date('H:i', $waktu);
    }
}
?>

<div class="row g-4">

    <div class="col-lg-8">

        <article>
            <?php if ($post['nama_kategori']): ?>
                <a href="kategori.php?slug=<?php echo urlencode($post['slug_kategori']); ?>" class="badge-category d-inline-block mb-2" style="text-decoration:none;">
                    <?php echo htmlspecialchars($post['nama_kategori']); ?>
                </a>
            <?php endif; ?>

            <h1 class="h3 fw-bold mb-3"><?php echo htmlspecialchars($post['judul']); ?></h1>

            <div class="text-muted small mb-3">
                <i class="far fa-user"></i> <?php echo htmlspecialchars($post['username'] ?? 'Unknown'); ?>
                <span class="separator mx-1">|</span>
                <i class="far fa-calendar-alt"></i> <?php echo formatTanggalIndo($post['published_at']); ?>
                <span class="separator mx-1">|</span>
                <i class="far fa-eye"></i> <?php echo number_format($post['views'], 0, ',', '.'); ?> views
            </div>

            <?php if (!empty($post['gambar'])): ?>
                <img src="<?php echo $baseurl; ?>/uploads/<?php echo htmlspecialchars($post['gambar']); ?>" class="img-fluid rounded mb-4 w-100" alt="<?php echo htmlspecialchars($post['judul']); ?>">
            <?php endif; ?>

            <div class="mb-4" style="line-height:1.8; font-size:15px;">
                <?php
                // Pecah konten jadi paragraf (baris kosong sebagai pemisah, fallback ke per-baris
                // kalau penulis tidak pakai baris kosong sama sekali), lalu sisipkan box "Baca Juga"
                // di tengah-tengah, supaya tidak muncul di paling atas atau paling bawah artikel.
                $kontenMentah = trim($post['konten']);
                $paragraf = preg_split('/\n\s*\n/', $kontenMentah);
                if (count($paragraf) < 2) {
                    // Penulis tidak pakai baris kosong -> pecah per baris tunggal sebagai fallback
                    $paragraf = preg_split('/\n/', $kontenMentah);
                }
                $paragraf = array_values(array_filter($paragraf, fn($p) => trim($p) !== ''));

                $totalParagraf = count($paragraf);
                // Titik sisip: tengah artikel, tapi minimal setelah paragraf ke-2,
                // dan hanya disisipkan kalau artikel cukup panjang (>= 4 paragraf) supaya tidak terasa dipaksakan
                $titikSisip = $totalParagraf >= 4 ? (int) floor($totalParagraf / 2) : null;

                foreach ($paragraf as $index => $p) {
                    echo '<p>' . nl2br(htmlspecialchars(trim($p))) . '</p>';

                    if ($titikSisip !== null && $index === $titikSisip - 1 && !empty($daftarBacaJuga)):
                        ?>
                        <div class="my-4 p-3" style="background:#f8f9fa; border-left:4px solid var(--bs-primary); border-radius:4px;">
                            <div class="fw-bold mb-2" style="color:var(--bs-primary); font-size:14px;">
                                <i class="fas fa-newspaper me-1"></i> Baca Juga
                            </div>
                            <ul class="mb-0 ps-3" style="font-size:14px;">
                                <?php foreach ($daftarBacaJuga as $terkait): ?>
                                    <li class="mb-1">
                                        <a href="detail_berita.php?slug=<?php echo urlencode($terkait['slug']); ?>">
                                            <?php echo htmlspecialchars($terkait['judul']); ?>
                                        </a>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                        <?php
                    endif;
                }
                ?>
            </div>

            <?php if ($titikSisip === null && !empty($daftarBacaJuga)): ?>
                <!-- Artikel terlalu pendek untuk disisipi di tengah -> tampilkan di bawah konten sebagai gantinya -->
                <div class="my-4 p-3" style="background:#f8f9fa; border-left:4px solid var(--bs-primary); border-radius:4px;">
                    <div class="fw-bold mb-2" style="color:var(--bs-primary); font-size:14px;">
                        <i class="fas fa-newspaper me-1"></i> Baca Juga
                    </div>
                    <ul class="mb-0 ps-3" style="font-size:14px;">
                        <?php foreach ($daftarBacaJuga as $terkait): ?>
                            <li class="mb-1">
                                <a href="detail_berita.php?slug=<?php echo urlencode($terkait['slug']); ?>">
                                    <?php echo htmlspecialchars($terkait['judul']); ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <?php if (!empty($daftarTag)): ?>
                <div class="tag-cloud mb-4">
                    <?php foreach ($daftarTag as $tag): ?>
                        <a href="tag.php?slug=<?php echo urlencode($tag['slug']); ?>"><?php echo htmlspecialchars($tag['nama_term']); ?></a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <!-- ===== LIKE / DISLIKE (localStorage, key: like-bemkmumla) + SHARE ===== -->
            <?php
            $urlArtikelLengkap = $baseurl . '/detail_berita.php?slug=' . urlencode($slug);
            $judulUntukShare   = rawurlencode($post['judul']);
            $urlUntukShare     = rawurlencode($urlArtikelLengkap);
            ?>
            <div id="bagian-like" class="d-flex align-items-center flex-wrap gap-3 py-3 border-top border-bottom mb-4" data-id-post="<?php echo $id_post; ?>">
                <button type="button" id="btnLike" class="btn btn-sm btn-outline-secondary">
                    <i class="fas fa-thumbs-up"></i> Suka (<span id="countLike">0</span>)
                </button>
                <button type="button" id="btnDislike" class="btn btn-sm btn-outline-secondary">
                    <i class="fas fa-thumbs-down"></i> Tidak Suka (<span id="countDislike">0</span>)
                </button>

                <div class="d-flex align-items-center gap-2 ms-md-auto">
                    <span class="text-muted small me-1">Bagikan:</span>

                    <a href="https://wa.me/?text=<?php echo $judulUntukShare; ?>%20<?php echo $urlUntukShare; ?>"
                       target="_blank" rel="noopener" class="btn btn-sm btn-outline-success" title="Bagikan ke WhatsApp">
                        <i class="fab fa-whatsapp"></i>
                    </a>

                    <a href="https://www.facebook.com/sharer/sharer.php?u=<?php echo $urlUntukShare; ?>"
                       target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary" title="Bagikan ke Facebook">
                        <i class="fab fa-facebook-f"></i>
                    </a>

                    <a href="https://twitter.com/intent/tweet?text=<?php echo $judulUntukShare; ?>&url=<?php echo $urlUntukShare; ?>"
                       target="_blank" rel="noopener" class="btn btn-sm btn-outline-dark" title="Bagikan ke Twitter/X">
                        <i class="fab fa-twitter"></i>
                    </a>

                    <a href="https://t.me/share/url?url=<?php echo $urlUntukShare; ?>&text=<?php echo $judulUntukShare; ?>"
                       target="_blank" rel="noopener" class="btn btn-sm btn-outline-info" title="Bagikan ke Telegram">
                        <i class="fab fa-telegram-plane"></i>
                    </a>

                    <button type="button" class="btn btn-sm btn-outline-secondary" id="btnSalinLink"
                            data-url="<?php echo htmlspecialchars($urlArtikelLengkap); ?>" title="Salin Link">
                        <i class="fas fa-link"></i>
                    </button>
                </div>
            </div>

            <!-- ===== KOMENTAR ===== -->
            <div id="komentar">
                <h5 class="fw-bold mb-3"><i class="far fa-comments me-2"></i>Komentar (<?php echo $totalKomentar; ?>)</h5>

                <?php if ($suksesKomentar): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i> Komentar berhasil dikirim, menunggu moderasi sebelum tampil.
                    </div>
                <?php endif; ?>

                <?php if (!empty($errorsKomentar)): ?>
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            <?php foreach ($errorsKomentar as $e): ?>
                                <li><?php echo htmlspecialchars($e); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <!-- Daftar komentar -->
                <?php if (!empty($semuaKomentarUtama)): ?>
                    <?php foreach ($semuaKomentarUtama as $komentar): ?>
                        <div class="border rounded p-3 mb-3">
                            <div class="d-flex justify-content-between">
                                <strong><?php echo htmlspecialchars($komentar['nama']); ?></strong>
                                <span class="text-muted small"><?php echo formatTanggalIndo($komentar['created_at']); ?></span>
                            </div>
                            <p class="mb-2 mt-1"><?php echo nl2br(htmlspecialchars($komentar['konten'])); ?></p>
                            <button type="button" class="btn btn-sm btn-link p-0" onclick="toggleBalas(<?php echo (int) $komentar['id_komentar']; ?>)">
                                <i class="fas fa-reply"></i> Balas
                            </button>

                            <!-- Form balas, disembunyikan by default -->
                            <div id="formBalas<?php echo (int) $komentar['id_komentar']; ?>" class="mt-2" style="display:none;">
                                <?php include 'form_komentar.php'; ?>
                            </div>

                            <!-- Balasan -->
                            <?php
                            $stmtBalasan->bind_param('i', $komentar['id_komentar']);
                            $stmtBalasan->execute();
                            $resultBalasan = $stmtBalasan->get_result();
                            ?>
                            <?php if ($resultBalasan->num_rows > 0): ?>
                                <div class="ms-4 mt-3 border-start ps-3">
                                    <?php while ($balasan = $resultBalasan->fetch_assoc()): ?>
                                        <div class="mb-2">
                                            <div class="d-flex justify-content-between">
                                                <strong class="small"><?php echo htmlspecialchars($balasan['nama']); ?></strong>
                                                <span class="text-muted small"><?php echo formatTanggalIndo($balasan['created_at']); ?></span>
                                            </div>
                                            <p class="mb-0 small"><?php echo nl2br(htmlspecialchars($balasan['konten'])); ?></p>
                                        </div>
                                    <?php endwhile; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="text-muted">Belum ada komentar. Jadilah yang pertama berkomentar!</p>
                <?php endif; ?>

                <!-- Form komentar baru (parent_id kosong = komentar utama) -->
                <div class="border rounded p-3 mt-4">
                    <h6 class="fw-bold mb-3">Tulis Komentar</h6>
                    <?php
                    // PENTING: $komentar masih menyimpan nilai terakhir dari foreach
                    // di atas kalau tidak di-unset -> form ini bisa salah dikira form balasan.
                    unset($komentar);
                    $parent_id_form = null;
                    include 'form_komentar.php';
                    ?>
                </div>
            </div>

        </article>
    </div>

    <?php include 'sidebar.php'; ?>

</div>

<script>
    function toggleBalas(idKomentar) {
        const form = document.getElementById('formBalas' + idKomentar);
        form.style.display = form.style.display === 'none' ? 'block' : 'none';
    }

    // Tombol "Salin Link" -> copy URL artikel ke clipboard + feedback ikon berubah sementara
    const btnSalinLink = document.getElementById('btnSalinLink');
    if (btnSalinLink) {
        btnSalinLink.addEventListener('click', function () {
            const url = this.dataset.url;
            const iconEl = this.querySelector('i');
            const iconAsli = iconEl.className;

            function tampilkanSukses() {
                iconEl.className = 'fas fa-check';
                setTimeout(() => { iconEl.className = iconAsli; }, 1500);
            }

            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(url).then(tampilkanSukses).catch(() => {
                    alert('Gagal menyalin link, silakan salin manual: ' + url);
                });
            } else {
                // Fallback untuk browser lama / halaman non-HTTPS
                const textarea = document.createElement('textarea');
                textarea.value = url;
                textarea.style.position = 'fixed';
                textarea.style.opacity = '0';
                document.body.appendChild(textarea);
                textarea.focus();
                textarea.select();
                try {
                    document.execCommand('copy');
                    tampilkanSukses();
                } catch (err) {
                    alert('Gagal menyalin link, silakan salin manual: ' + url);
                }
                document.body.removeChild(textarea);
            }
        });
    }

    // ===== LIKE / DISLIKE via localStorage (key: "like-bemkmumla") =====
    // Karena tabel bem_post_like sudah dihapus, status & jumlah like/dislike
    // sekarang disimpan sepenuhnya di browser (localStorage), bukan di database.
    // Artinya angka yang tampil bersifat per-browser/per-perangkat, bukan total
    // gabungan semua pengunjung.
    (function () {
        const STORAGE_KEY = 'like-bemkmumla';
        const bagianLike  = document.getElementById('bagian-like');
        if (!bagianLike) return;

        const idPost      = bagianLike.dataset.idPost;
        const btnLike     = document.getElementById('btnLike');
        const btnDislike  = document.getElementById('btnDislike');
        const countLikeEl = document.getElementById('countLike');
        const countDislikeEl = document.getElementById('countDislike');

        function ambilData() {
            try {
                return JSON.parse(localStorage.getItem(STORAGE_KEY)) || {};
            } catch (e) {
                return {};
            }
        }

        function simpanData(data) {
            localStorage.setItem(STORAGE_KEY, JSON.stringify(data));
        }

        function ambilDataPost(data) {
            if (!data[idPost]) {
                data[idPost] = { vote: null, likes: 0, dislikes: 0 };
            }
            return data[idPost];
        }

        function render(dataPost) {
            countLikeEl.textContent = dataPost.likes;
            countDislikeEl.textContent = dataPost.dislikes;

            btnLike.classList.toggle('btn-primary', dataPost.vote === 'like');
            btnLike.classList.toggle('btn-outline-secondary', dataPost.vote !== 'like');

            btnDislike.classList.toggle('btn-danger', dataPost.vote === 'dislike');
            btnDislike.classList.toggle('btn-outline-secondary', dataPost.vote !== 'dislike');
        }

        function vote(tipe) {
            const data = ambilData();
            const dataPost = ambilDataPost(data);

            if (dataPost.vote === tipe) {
                // Klik tombol yang sama lagi -> batalkan vote (toggle off)
                if (tipe === 'like') {
                    dataPost.likes = Math.max(0, dataPost.likes - 1);
                } else {
                    dataPost.dislikes = Math.max(0, dataPost.dislikes - 1);
                }
                dataPost.vote = null;
            } else {
                // Ganti dari like ke dislike, atau sebaliknya, atau vote baru
                if (dataPost.vote === 'like') {
                    dataPost.likes = Math.max(0, dataPost.likes - 1);
                } else if (dataPost.vote === 'dislike') {
                    dataPost.dislikes = Math.max(0, dataPost.dislikes - 1);
                }

                if (tipe === 'like') {
                    dataPost.likes += 1;
                } else {
                    dataPost.dislikes += 1;
                }
                dataPost.vote = tipe;
            }

            data[idPost] = dataPost;
            simpanData(data);
            render(dataPost);
        }

        btnLike.addEventListener('click', () => vote('like'));
        btnDislike.addEventListener('click', () => vote('dislike'));

        render(ambilDataPost(ambilData()));
    })();

    // ===== RIWAYAT BACA HARI INI via localStorage (key: "riwayat-baca-bemkmumla") =====
    // Halaman ini (detail_berita.php) HANYA bertugas MENULIS artikel yang sedang dibuka
    // ke localStorage. Logika BACA + RENDER widget-nya ada di sidebar.php (fungsi global
    // window.renderRiwayatBacaWidget), supaya widget ini otomatis ikut tampil dan ter-update
    // di semua halaman yang meng-include sidebar.php (index.php, kategori.php, dll),
    // bukan cuma di halaman detail berita.
    (function () {
        const STORAGE_KEY    = 'riwayat-baca-bemkmumla';
        const MAKS_ITEM       = 10; // batas jumlah artikel yang disimpan
        const artikelSaatIni = <?php echo json_encode($dataArtikelUntukRiwayat, JSON_UNESCAPED_UNICODE); ?>;

        function tanggalHariIni() {
            const d = new Date();
            const pad = n => String(n).padStart(2, '0');
            return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate());
        }

        function ambilRiwayat() {
            try {
                const data = JSON.parse(localStorage.getItem(STORAGE_KEY));
                return (data && typeof data === 'object' && !Array.isArray(data)) ? data : {};
            } catch (e) {
                return {};
            }
        }

        function simpanRiwayat(data) {
            try {
                localStorage.setItem(STORAGE_KEY, JSON.stringify(data));
            } catch (e) {
                // localStorage penuh / diblokir -> abaikan saja, jangan sampai error mengganggu halaman
            }
        }

        function catatKunjungan() {
            const hariIni = tanggalHariIni();
            let semuaData = ambilRiwayat();

            // Buang riwayat tanggal-tanggal sebelumnya, hanya simpan hari ini
            let daftarHariIni = Array.isArray(semuaData[hariIni]) ? semuaData[hariIni] : [];

            // Buang entri lama untuk artikel yang sama supaya tidak dobel & pindah ke posisi terbaru
            daftarHariIni = daftarHariIni.filter(item => item.id_post !== artikelSaatIni.id_post);

            daftarHariIni.unshift({
                id_post: artikelSaatIni.id_post,
                judul: artikelSaatIni.judul,
                slug: artikelSaatIni.slug,
                gambar: artikelSaatIni.gambar,
                waktu: new Date().toISOString()
            });

            daftarHariIni = daftarHariIni.slice(0, MAKS_ITEM);

            simpanRiwayat({ [hariIni]: daftarHariIni });
        }

        catatKunjungan();

        // sidebar.php sudah ter-render lebih dulu di HTML (include-nya di atas script ini),
        // jadi widget-nya kemungkinan sudah sempat render dengan data LAMA (sebelum artikel
        // ini dicatat). Panggil ulang fungsi render globalnya di sini biar langsung update.
        if (typeof window.renderRiwayatBacaWidget === 'function') {
            window.renderRiwayatBacaWidget();
        }
    })();
</script>

<?php
include 'footer.php';
?>