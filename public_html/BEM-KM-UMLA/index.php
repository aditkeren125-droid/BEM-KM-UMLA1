<?php
$active_page = 'home';
$page_title  = 'Beranda';
include 'header.php';

// ==========================================
// ARTIKEL TERBARU: 3 berita published terbaru
// ==========================================
$posts = db_all(
    "SELECT p.id_post, p.judul, p.slug, p.excerpt, p.gambar, p.published_at, u.username
     FROM bem_post p
     LEFT JOIN bem_user u ON p.id_user = u.id_user
     WHERE p.status = 'published'
     ORDER BY p.published_at DESC
     LIMIT 3"
);

// Konten awal bila database belum berisi artikel
if (!$posts) {
    $posts = [
        [
            'judul'        => 'Membangun Kampus yang Inklusif dan Berdaya',
            'slug'         => '#',
            'excerpt'      => 'BEM-KM-UMLA hadir sebagai rumah kolaborasi untuk mengawal aspirasi dan menghadirkan perubahan yang berdampak.',
            'published_at' => date('Y-m-d'),
            'username'     => 'BEM-KM-UMLA',
            'gambar'       => '',
        ],
        [
            'judul'        => 'Ruang Belajar, Ruang Bergerak, Ruang Bertumbuh',
            'slug'         => '#',
            'excerpt'      => 'Program kerja mahasiswa dirancang terbuka, kolaboratif, dan dekat dengan kebutuhan civitas akademika.',
            'published_at' => date('Y-m-d'),
            'username'     => 'BEM-KM-UMLA',
            'gambar'       => '',
        ],
        [
            'judul'        => 'Kabar Pergerakan Mahasiswa UMLA',
            'slug'         => '#',
            'excerpt'      => 'Ikuti agenda, opini, dan cerita dari gerakan mahasiswa Universitas Muhammadiyah Lamongan.',
            'published_at' => date('Y-m-d'),
            'username'     => 'BEM-KM-UMLA',
            'gambar'       => '',
        ],
    ];
}

// ==========================================
// AGENDA: 3 agenda terdekat (atau 3 terbaru bila belum ada yang mendatang)
// ==========================================
$agendaRows = db_all(
    "SELECT id_agenda, judul, jenis, tanggal_mulai FROM bem_agenda
     WHERE status = 'tayang' AND COALESCE(tanggal_selesai, tanggal_mulai) >= CURDATE()
     ORDER BY tanggal_mulai ASC LIMIT 3"
);
if (!$agendaRows) {
    $agendaRows = db_all(
        "SELECT id_agenda, judul, jenis, tanggal_mulai FROM bem_agenda WHERE status = 'tayang'
         ORDER BY tanggal_mulai DESC LIMIT 3"
    );
}
$agenda = [];
foreach ($agendaRows as $r) {
    $t = strtotime($r['tanggal_mulai']);
    $agenda[] = [
        'date'  => date('d', $t),
        'month' => bulan_singkat((int) date('n', $t)),
        'title' => $r['judul'],
        'type'  => $r['jenis'],
        'id'    => (int) $r['id_agenda'],
    ];
}

// ==========================================
// STRUKTUR KABINET (tampil di beranda) & FAQ
// ==========================================
$orang = db_all(
    "SELECT nama, jabatan, foto FROM bem_anggota
     WHERE is_active = 1 AND tampil_beranda = 1 AND periode = ?
     ORDER BY urutan ASC, id_anggota ASC LIMIT 3",
    [setting('periode_aktif', '2026/2027')]
);
$faqs = db_all("SELECT pertanyaan, jawaban FROM bem_faq WHERE is_active = 1 ORDER BY urutan ASC, id_faq ASC");
?>

<!-- ==========================================
HERO
========================================== -->
<section class="hero">
    <div class="hero-orbit orbit-one"></div>
    <div class="hero-orbit orbit-two"></div>

    <div class="container hero-grid">
        <div class="hero-copy">
            <p class="eyebrow light">BEM-KM-UMLA · KABINET SATU ARAH 2026/2027</p>
            <h1>Bergerak bersama,<br><em>berdampak nyata.</em></h1>
            <p class="hero-lead">
                Wadah kolaborasi mahasiswa Universitas Muhammadiyah Lamongan untuk mengawal aspirasi,
                menumbuhkan potensi, dan menciptakan perubahan yang berkeadilan.
            </p>
            <div class="hero-actions">
                <a class="btn btn-primary" href="#gerak">Kenali gerakan kami <span class="cta-mark" aria-hidden="true"></span></a>
                <a class="text-link light" href="<?php echo e($baseurl); ?>/kegiatan.php">Lihat agenda <span class="cta-mark" aria-hidden="true"></span></a>
            </div>
        </div>

        <div class="hero-note">
            <span class="note-number">01</span>
            <p>“Satu langkah kecil hari ini dapat menjadi perubahan besar ketika dilakukan bersama.”</p>
            <span class="note-line"></span>
            <small>BEM-KM-UMLA</small>
        </div>
    </div>

    <div class="container hero-bottom">
        <span>ORGANIZE</span>
        <span>EDUCATE</span>
        <span>AGITATE</span>
        <span class="hero-scroll">SCROLL TO EXPLORE <span class="arrow-icon" aria-hidden="true"></span></span>
    </div>
</section>

<!-- ==========================================
TENTANG KAMI
========================================== -->
<section class="section intro" id="gerak">
    <div class="container intro-grid">
        <div>
            <p class="eyebrow">TENTANG KAMI</p>
            <h2>Rumah bagi ide,<br><em>aksi, dan kolaborasi.</em></h2>
        </div>
        <div>
            <p class="large-copy">
                BEM-KM-UMLA bukan sekadar organisasi. Kami adalah ruang bertemu bagi mahasiswa yang ingin belajar,
                menyuarakan gagasan, dan mengubah keresahan menjadi gerakan.
            </p>
            <a class="arrow-link" href="<?php echo e($baseurl); ?>/tentang_kami.php">Selengkapnya tentang kami <span class="arrow-icon" aria-hidden="true"></span></a>
        </div>
    </div>
</section>

<!-- ==========================================
KABINET SATU ARAH
========================================== -->
<section class="section section-dark">
    <div class="container kabinet-grid">
        <div class="logo-badge">
            <img src="<?php echo e($baseurl); ?>/logo.png" alt="Logo Kabinet Satu Arah" />
        </div>

        <div>
            <p class="eyebrow">KABINET SATU ARAH · PERIODE 2026/2027</p>
            <h2>BEM UMLA sebagai<br><em>kompas gerakan mahasiswa.</em></h2>
            <p class="hero-lead">
                Bersinergi dalam menciptakan inovasi dan mewujudkan kesejahteraan mahasiswa.
            </p>
            <div class="hero-actions">
                <a class="btn btn-primary" href="<?php echo e($baseurl); ?>/tentang_kami.php#visi-misi">Lihat visi &amp; misi <span class="arrow-icon" aria-hidden="true"></span></a>
                <a class="text-link light" href="<?php echo e($baseurl); ?>/tentang_kami.php#filosofi-logo">Filosofi logo <span class="arrow-icon" aria-hidden="true"></span></a>
            </div>
        </div>
    </div>
</section>

<!-- ==========================================
BERITA UTAMA (artikel terbaru, tepat di bawah Kabinet Satu Arah)
========================================== -->
<?php
$utama = (!empty($posts[0]) && $posts[0]['slug'] !== '#') ? $posts[0] : null;
if ($utama):
    $utama_url = $baseurl . '/detail_berita.php?slug=' . urlencode($utama['slug']);
?>
<section class="section berita-utama">
    <div class="container">
        <p class="eyebrow">BERITA UTAMA</p>
        <article class="utama-card">
            <?php if (!empty($utama['gambar'])): ?>
                <a class="utama-img" href="<?php echo e($utama_url); ?>">
                    <img src="<?php echo e($baseurl); ?>/uploads/<?php echo e($utama['gambar']); ?>" alt="<?php echo e($utama['judul']); ?>">
                </a>
            <?php endif; ?>
            <div class="utama-body">
                <div class="news-meta">
                    <?php echo e(format_tanggal_id($utama['published_at'])); ?> · <?php echo e($utama['username'] ?: 'BEM-KM-UMLA'); ?>
                </div>
                <h2><a href="<?php echo e($utama_url); ?>"><?php echo e($utama['judul']); ?></a></h2>
                <p><?php echo e($utama['excerpt']); ?></p>
                <a class="btn btn-dark" href="<?php echo e($utama_url); ?>">Baca selengkapnya <span class="arrow-icon" aria-hidden="true"></span></a>
            </div>
        </article>
    </div>
</section>
<?php endif; ?>

<!-- ==========================================
STRUKTUR KABINET
========================================== -->
<section class="section section-muted">
    <div class="container">
        <div class="section-heading">
            <div>
                <p class="eyebrow">STRUKTUR KABINET</p>
                <h2>Kerja kolektif,<br><em>arah yang jelas.</em></h2>
            </div>
            <a class="arrow-link" href="<?php echo e($baseurl); ?>/struktur.php">Lihat struktur lengkap <span class="arrow-icon" aria-hidden="true"></span></a>
        </div>

        <div class="people-grid">
            <?php
            $avatarKelas = ['avatar-red', 'avatar-yellow', 'avatar-ink'];
            foreach ($orang as $n => $o):
            ?>
                <div class="person-card <?php echo $n === 0 ? 'person-lead' : ''; ?>">
                    <span class="person-index"><?php echo sprintf('%02d', $n + 1); ?></span>
                    <div class="avatar <?php echo $avatarKelas[$n % 3]; ?>">
                        <?php if ($o['foto']): ?>
                            <img src="<?php echo e(url_upload($o['foto'])); ?>" alt="<?php echo e($o['nama']); ?>" />
                        <?php else: ?>
                            <?php echo e(strtoupper(teks_potong($o['nama'], 1))); ?>
                        <?php endif; ?>
                    </div>
                    <p class="role"><?php echo e($o['jabatan']); ?></p>
                    <h3><?php echo e($o['nama']); ?></h3>
                    <span class="card-arrow" aria-hidden="true"></span>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ==========================================
LAYANAN MAHASISWA
========================================== -->
<section class="section">
    <div class="container">
        <div class="section-heading">
            <div>
                <p class="eyebrow">LAYANAN MAHASISWA</p>
                <h2>Suaramu punya<br><em>ruang di sini.</em></h2>
            </div>
            <p class="heading-aside">
                Sampaikan aspirasi, bergabung dalam gerakan, atau ciptakan kolaborasi baru bersama BEM-KM-UMLA.
            </p>
        </div>

        <div class="service-grid">
            <a class="service-card service-main" href="<?php echo e($baseurl); ?>/layanan.php#aspirasi">
                <span class="service-icon arrow-icon" aria-hidden="true"></span>
                <span class="service-kicker">ADVOKASI</span>
                <h3>Lapor Aspirasi</h3>
                <p>Sampaikan persoalan dan aspirasi akademik maupun kemahasiswaan secara aman dan terarah.</p>
                <span class="service-cta">Mulai menyampaikan <span class="service-cta-mark" aria-hidden="true"></span></span>
            </a>

            <a class="service-card" href="<?php echo e($baseurl); ?>/layanan.php#volunteer">
                <span class="service-icon">✦</span>
                <span class="service-kicker">KONTRIBUSI</span>
                <h3>Volunteer</h3>
                <p>Jadilah bagian dari kepanitiaan dan aksi sosial yang berdampak.</p>
                <span class="service-cta">Gabung sekarang <span class="service-cta-mark" aria-hidden="true"></span></span>
            </a>

            <a class="service-card" href="<?php echo e($baseurl); ?>/layanan.php#kolaborasi">
                <span class="service-icon">⌁</span>
                <span class="service-kicker">KOLABORASI</span>
                <h3>Ruang Kolaborasi</h3>
                <p>Bangun kerja sama program dengan Ormawa dan komunitas mahasiswa.</p>
                <span class="service-cta">Ajukan kolaborasi <span class="service-cta-mark" aria-hidden="true"></span></span>
            </a>
        </div>
    </div>
</section>

<!-- ==========================================
KALENDER KEGIATAN
========================================== -->
<section class="section section-dark">
    <div class="container">
        <div class="section-heading light-heading">
            <div>
                <p class="eyebrow light">KALENDER KEGIATAN</p>
                <h2>Agenda yang<br><em>menggerakkan.</em></h2>
            </div>
            <a class="arrow-link light" href="<?php echo e($baseurl); ?>/kegiatan.php">Lihat semua kegiatan <span class="arrow-icon" aria-hidden="true"></span></a>
        </div>

        <div class="agenda-list">
            <?php foreach ($agenda as $a): ?>
                <a class="agenda-item" href="<?php echo e($baseurl); ?>/detail_kegiatan.php?id=<?php echo (int) $a['id']; ?>">
                    <div class="agenda-date">
                        <strong><?php echo e($a['date']); ?></strong>
                        <span><?php echo e($a['month']); ?></span>
                    </div>
                    <div>
                        <span class="agenda-type"><?php echo e($a['type']); ?></span>
                        <h3><?php echo e($a['title']); ?></h3>
                    </div>
                    <span class="agenda-arrow" aria-hidden="true"></span>
                </a>
            <?php endforeach; ?>
            <?php if (!$agenda): ?>
                <p class="empty-note">Belum ada agenda kegiatan yang dapat ditampilkan.</p>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- ==========================================
KABAR TERBARU
========================================== -->
<section class="section">
    <div class="container">
        <div class="section-heading">
            <div>
                <p class="eyebrow">KABAR TERBARU</p>
                <h2>Cerita dari<br><em>ruang gerak kami.</em></h2>
            </div>
            <a class="arrow-link" href="<?php echo e($baseurl); ?>/kategori.php?slug=artikel">Semua artikel <span class="arrow-icon" aria-hidden="true"></span></a>
        </div>

        <div class="news-grid">
            <?php foreach ($posts as $i => $post): ?>
                <?php
                // Tautan artikel; slug '#' dipakai untuk konten awal
                $post_url = $post['slug'] === '#'
                    ? '#'
                    : $baseurl . '/detail_berita.php?slug=' . urlencode($post['slug']);

                $news_class = $i === 0 ? 'news-red'  : ($i === 1 ? 'news-yellow' : 'news-blue');
                $news_label = $i === 0 ? 'KABAR'     : ($i === 1 ? 'OPINI'       : 'AKSI');
                ?>
                <article class="news-card <?php echo $i === 0 ? 'featured' : ''; ?>">
                    <div class="news-image <?php echo $news_class; ?>">
                        <span><?php echo $news_label; ?></span>
                        <b>UMLA</b>
                    </div>
                    <div class="news-content">
                        <div class="news-meta">
                            <?php echo e(format_tanggal_id($post['published_at'])); ?> · <?php echo e($post['username'] ?: 'BEM-KM-UMLA'); ?>
                        </div>
                        <h3><a href="<?php echo e($post_url); ?>"><?php echo e($post['judul']); ?></a></h3>
                        <p><?php echo e($post['excerpt']); ?></p>
                        <a class="read-more" href="<?php echo e($post_url); ?>">Baca selengkapnya <span class="arrow-icon" aria-hidden="true"></span></a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ==========================================
FAQ
========================================== -->
<section class="section section-faq">
    <div class="container faq-grid">
        <div>
            <p class="eyebrow">PERTANYAAN UMUM</p>
            <h2>Punya pertanyaan?<br><em>Kami siap menjawab.</em></h2>
            <a class="btn btn-dark" href="<?php echo e($baseurl); ?>/kontak.php">Hubungi kami <span class="arrow-icon" aria-hidden="true"></span></a>
        </div>

        <div class="faq-list">
            <?php foreach ($faqs as $n => $f): ?>
                <details <?php echo $n === 0 ? 'open' : ''; ?>>
                    <summary><?php echo e($f['pertanyaan']); ?></summary>
                    <p><?php echo e_br($f['jawaban']); ?></p>
                </details>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php include 'footer.php'; ?>