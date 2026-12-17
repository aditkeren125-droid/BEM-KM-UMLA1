<?php
include_once 'config.php';
include_once 'helpers.php';

$active_page = 'kegiatan';
$page_title  = 'Kalender Kegiatan';

$monthInput = $_GET['bulan'] ?? '';
$month = is_string($monthInput) ? $monthInput : '';
if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
    $month = date('Y-m');
}
$monthStart = $month . '-01';
$monthDate = DateTime::createFromFormat('!Y-m-d', $monthStart);
$daysInMonth = (int) $monthDate->format('t');
$nextMonth = (clone $monthDate)->modify('+1 month')->format('Y-m-d');
$previousMonth = (clone $monthDate)->modify('-1 month')->format('Y-m');
$followingMonth = (clone $monthDate)->modify('+1 month')->format('Y-m');
$monthNames = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
$monthLabel = $monthNames[(int) $monthDate->format('n')];
$yearLabel = $monthDate->format('Y');
$lastDay = $monthDate->format('Y-m-t');

// Cek tabel agenda (db_all() tidak menampilkan error, jadi tabel yang belum ada terlihat seperti 'tidak ada agenda')
$tabelAgendaAda = (bool) db_all("SHOW TABLES LIKE 'bem_agenda'");

$categories = db_all("SELECT DISTINCT jenis FROM bem_agenda WHERE status = 'tayang' ORDER BY jenis ASC");
$categoryInput = $_GET['kategori'] ?? '';
$selectedCategory = is_string($categoryInput) ? trim($categoryInput) : '';
$categoryNames = array_column($categories, 'jenis');
if (!in_array($selectedCategory, $categoryNames, true)) {
    $selectedCategory = '';
}

$sql = "SELECT id_agenda, judul, jenis, tanggal_mulai, tanggal_selesai, waktu, lokasi, deskripsi, poster
        FROM bem_agenda
        WHERE status = 'tayang' AND tanggal_mulai < ?
          AND COALESCE(tanggal_selesai, tanggal_mulai) >= ?";
$params = [$nextMonth, $monthStart];
if ($selectedCategory !== '') {
    $sql .= " AND jenis = ?";
    $params[] = $selectedCategory;
}
$sql .= " ORDER BY tanggal_mulai ASC, id_agenda ASC";
$agenda = db_all($sql, $params);

$agendaDates = [];
foreach ($agenda as $item) {
    $startDate = max($monthStart, $item['tanggal_mulai']);
    $endDate = min($lastDay, $item['tanggal_selesai'] ?: $item['tanggal_mulai']);
    for ($day = strtotime($startDate); $day <= strtotime($endDate); $day = strtotime('+1 day', $day)) {
        $agendaDates[date('Y-m-d', $day)] = true;
    }
}

$dateInput = $_GET['tanggal'] ?? '';
$selectedDate = is_string($dateInput) ? $dateInput : '';
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $selectedDate)
    || substr($selectedDate, 0, 7) !== $month
    || (int) substr($selectedDate, 8, 2) < 1
    || (int) substr($selectedDate, 8, 2) > $daysInMonth) {
    $selectedDate = '';
}

$weekdayOffset = (int) $monthDate->format('w');
$calendarCellCount = (int) ceil(($weekdayOffset + $daysInMonth) / 7) * 7;
$today = date('Y-m-d');

include 'header.php';
?>

<section class="calendar-experience">
    <div class="container">
        <div class="calendar-page-heading">
            <p class="calendar-kicker">KALENDER KEGIATAN</p>
            <h1>Ruang untuk <em>bergerak.</em></h1>
            <p>Pilih tanggal untuk melihat agenda kegiatan BEM-KM-UMLA.</p>
        </div>

        <?php if (!$tabelAgendaAda): ?>
            <div class="calendar-noscript"><p>Kalender belum siap: tabel <b>bem_agenda</b> belum ada di database. Jalankan file <b>database/migrations/2026_12_17_agenda_lengkap.sql</b> di phpMyAdmin.</p></div>
        <?php endif; ?>

        <div class="calendar-layout">
            <section class="calendar-board" aria-label="Kalender bulanan">
                <div class="calendar-board-header">
                    <div>
                        <p class="calendar-board-kicker">JADWAL KEGIATAN</p>
                        <h2><?php echo e($monthLabel); ?> <span><?php echo e($yearLabel); ?></span></h2>
                    </div>
                    <nav class="calendar-month-nav" aria-label="Navigasi bulan">
                        <a href="?<?php echo e(http_build_query(['bulan' => $previousMonth, 'kategori' => $selectedCategory])); ?>" aria-label="Bulan sebelumnya"><span aria-hidden="true">&larr;</span> Sebelumnya</a>
                        <a href="?<?php echo e(http_build_query(['bulan' => $followingMonth, 'kategori' => $selectedCategory])); ?>" aria-label="Bulan berikutnya">Berikutnya <span aria-hidden="true">&rarr;</span></a>
                    </nav>
                </div>

                <form method="get" class="calendar-filter">
                    <input type="hidden" name="bulan" value="<?php echo e($month); ?>">
                    <label for="agenda-category">Kategori</label>
                    <select id="agenda-category" name="kategori">
                        <option value="">Semua kategori</option>
                        <?php foreach ($categories as $category): ?>
                            <option value="<?php echo e($category['jenis']); ?>" <?php echo $selectedCategory === $category['jenis'] ? 'selected' : ''; ?>><?php echo e($category['jenis']); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit">Terapkan</button>
                </form>

                <div class="calendar-weekdays" aria-hidden="true">
                    <span>Min</span><span>Sen</span><span>Sel</span><span>Rab</span><span>Kam</span><span>Jum</span><span>Sab</span>
                </div>
                <div class="calendar-grid" id="calendar-grid">
                    <?php for ($blank = 0; $blank < $weekdayOffset; $blank++): ?>
                        <span class="calendar-day calendar-day-empty" aria-hidden="true"></span>
                    <?php endfor; ?>
                    <?php for ($day = 1; $day <= $daysInMonth; $day++):
                        $date = $monthDate->format('Y-m-') . sprintf('%02d', $day);
                        $hasAgenda = isset($agendaDates[$date]);
                        $classes = ['calendar-day'];
                        if ($hasAgenda) {
                            $classes[] = 'has-agenda';
                        }
                        if ($date === $today) {
                            $classes[] = 'is-today';
                        }
                        if ($date === $selectedDate) {
                            $classes[] = 'is-selected';
                        }
                    ?>
                        <button
                            type="button"
                            class="<?php echo e(implode(' ', $classes)); ?>"
                            data-date="<?php echo e($date); ?>"
                            data-label="<?php echo e(format_tanggal_id($date)); ?>"
                            aria-pressed="<?php echo $date === $selectedDate ? 'true' : 'false'; ?>"
                        >
                            <span><?php echo $day; ?></span>
                            <?php if ($hasAgenda): ?><i aria-label="Ada kegiatan"></i><?php endif; ?>
                        </button>
                    <?php endfor; ?>
                    <?php for ($blank = $weekdayOffset + $daysInMonth; $blank < $calendarCellCount; $blank++): ?>
                        <span class="calendar-day calendar-day-empty" aria-hidden="true"></span>
                    <?php endfor; ?>
                </div>
                <p class="calendar-legend"><i></i> Terdapat agenda kegiatan</p>
            </section>

            <aside class="calendar-detail-panel" aria-live="polite">
                <div class="calendar-empty-state" id="calendar-detail-empty">
                    <div class="calendar-empty-mark"><img src="<?php echo e($baseurl); ?>/logo.png" alt=""></div>
                    <h2><?php echo $selectedDate ? 'Tidak ada agenda' : 'Pilih tanggal'; ?></h2>
                    <p><?php echo $selectedDate ? 'Belum ada kegiatan pada tanggal yang dipilih.' : 'Klik tanggal pada kalender yang memiliki penanda untuk melihat detail kegiatan.'; ?></p>
                </div>
                <div class="calendar-detail-results" id="calendar-detail-results" hidden>
                    <p class="calendar-board-kicker">AGENDA TERPILIH</p>
                    <h2 id="calendar-detail-date"></h2>
                    <div id="calendar-detail-cards"></div>
                </div>
            </aside>
        </div>

        <div id="calendar-event-source" hidden>
            <?php foreach ($agenda as $item): ?>
                <article class="calendar-event-card" data-start="<?php echo e($item['tanggal_mulai']); ?>" data-end="<?php echo e($item['tanggal_selesai'] ?: $item['tanggal_mulai']); ?>">
                    <span class="calendar-event-category"><?php echo e($item['jenis']); ?></span>
                    <h3><?php echo e($item['judul']); ?></h3>
                    <p class="calendar-event-meta">
                        <?php echo e(tanggal_rentang($item['tanggal_mulai'], $item['tanggal_selesai'])); ?>
                        <?php if ($item['waktu']): ?> · <?php echo e($item['waktu']); ?><?php endif; ?>
                    </p>
                    <?php if ($item['lokasi']): ?><p class="calendar-event-meta"><?php echo e($item['lokasi']); ?></p><?php endif; ?>
                    <?php if ($item['poster']): ?>
                        <img class="calendar-event-poster" src="<?php echo e(url_upload($item['poster'])); ?>" alt="Poster <?php echo e($item['judul']); ?>" loading="lazy">
                    <?php endif; ?>
                    <?php if ($item['deskripsi']): ?><p><?php echo e_br($item['deskripsi']); ?></p><?php endif; ?>
                    <a class="calendar-event-link" href="<?php echo e($baseurl); ?>/detail_kegiatan.php?id=<?php echo (int) $item['id_agenda']; ?>">Lihat detail kegiatan</a>
                </article>
            <?php endforeach; ?>
        </div>

        <noscript>
            <div class="calendar-noscript">
                <p>Aktifkan JavaScript untuk memilih tanggal pada kalender.</p>
                <?php foreach ($agenda as $item): ?>
                    <a href="<?php echo e($baseurl); ?>/detail_kegiatan.php?id=<?php echo (int) $item['id_agenda']; ?>"><?php echo e($item['judul']); ?> — <?php echo e(tanggal_rentang($item['tanggal_mulai'], $item['tanggal_selesai'])); ?></a>
                <?php endforeach; ?>
            </div>
        </noscript>
    </div>
</section>

<script>
(() => {
    const buttons = Array.from(document.querySelectorAll('.calendar-day[data-date]'));
    const sourceCards = Array.from(document.querySelectorAll('#calendar-event-source .calendar-event-card'));
    const emptyState = document.getElementById('calendar-detail-empty');
    const results = document.getElementById('calendar-detail-results');
    const resultDate = document.getElementById('calendar-detail-date');
    const resultCards = document.getElementById('calendar-detail-cards');

    function selectDate(button) {
        const selected = button.dataset.date;
        buttons.forEach((dayButton) => {
            const active = dayButton === button;
            dayButton.classList.toggle('is-selected', active);
            dayButton.setAttribute('aria-pressed', active ? 'true' : 'false');
        });

        resultDate.textContent = button.dataset.label;
        resultCards.replaceChildren();
        let count = 0;
        sourceCards.forEach((card) => {
            if (card.dataset.start <= selected && card.dataset.end >= selected) {
                resultCards.appendChild(card.cloneNode(true));
                count++;
            }
        });

        emptyState.hidden = count > 0;
        results.hidden = count === 0;
        if (count === 0) {
            emptyState.querySelector('h2').textContent = 'Tidak ada agenda';
            emptyState.querySelector('p').textContent = 'Belum ada kegiatan pada tanggal yang dipilih.';
        }
    }

    buttons.forEach((button) => button.addEventListener('click', () => selectDate(button)));
    const initiallySelected = buttons.find((button) => button.dataset.date === <?php echo json_encode($selectedDate); ?>);
    if (initiallySelected) {
        selectDate(initiallySelected);
    }
})();
</script>

<?php include 'footer.php'; ?>
