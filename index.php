<?php
require_once __DIR__ . '/sparqllib.php';

$endpoint = 'http://localhost:3030/latihan_sparql/sparql';
$search = trim((string) ($_GET['search'] ?? ''));
$escapedSearch = str_replace(['\\', '"'], ['\\\\', '\\"'], $search);

$searchFilter = '';
if ($escapedSearch !== '') {
    $literal = '"' . $escapedSearch . '"';
    $searchFilter = 'FILTER(CONTAINS(LCASE(COALESCE(STR(?nama), "")), LCASE(' . $literal . ')) || CONTAINS(LCASE(COALESCE(STR(?kode), "")), LCASE(' . $literal . ')) || CONTAINS(LCASE(COALESCE(STR(?deskripsi), "")), LCASE(' . $literal . ')) || CONTAINS(LCASE(COALESCE(STR(?namaDosen), "")), LCASE(' . $literal . ')))';
}

$classQuery = "
PREFIX d: <http://www.semanticweb.org/hp/ontologies/2023/9/kuliah#>
PREFIX rdfs: <http://www.w3.org/2000/01/rdf-schema#>
SELECT ?kelas ?nama ?kode ?sks ?deskripsi ?dosen ?namaDosen
WHERE {
  ?kelas a/rdfs:subClassOf* d:Kelas;
         d:namaKelas ?nama;
         d:kode ?kode;
         d:sks ?sks;
         d:deskripsi ?deskripsi.
  OPTIONAL {
    ?kelas d:diPegangOleh ?dosen.
    OPTIONAL { ?dosen d:nama ?namaDosen. }
  }
  $searchFilter
}
ORDER BY ?kode
";

$classes = sparql_get($endpoint, $classQuery);
$classesError = sparql_errno();

$lecturerQuery = "
PREFIX d: <http://www.semanticweb.org/hp/ontologies/2023/9/kuliah#>
SELECT ?dosen ?nama ?jabatan
WHERE {
  ?dosen d:nama ?nama; d:jabatan ?jabatan.
}
ORDER BY ?nama
";
$lecturers = sparql_get($endpoint, $lecturerQuery);
$lecturersError = sparql_errno();

function h($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function initial($name)
{
    $initials = '';
    foreach (array_slice(preg_split('/\s+/', trim($name)), 0, 2) as $part) {
        $initials .= mb_strtoupper(mb_substr($part, 0, 1));
    }
    return $initials ?: 'KS';
}

function course_icon($course): string
{
    $text = mb_strtolower(($course['nama'] ?? '') . ' ' . ($course['kode'] ?? '') . ' ' . ($course['deskripsi'] ?? ''));
    $open = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">';
    $close = '</svg>';

    if (str_contains($text, 'semantic') || str_contains($text, 'ontologi')) {
        return $open . '<circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><path d="M8.59 13.51 15.42 17.49M15.41 6.51 8.59 10.49"/>' . $close;
    }
    if (str_contains($text, 'basis data') || str_contains($text, 'database')) {
        return $open . '<ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M21 12c0 1.66-4 3-9 3s-9-1.34-9-3"/><path d="M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5"/>' . $close;
    }
    if (str_contains($text, 'jaringan')) {
        return $open . '<circle cx="12" cy="12" r="10"/><path d="M2 12h20M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/>' . $close;
    }
    if (str_contains($text, 'kecerdasan') || str_contains($text, 'machine learning')) {
        return $open . '<rect x="4" y="4" width="16" height="16" rx="2"/><rect x="9" y="9" width="6" height="6"/><path d="M9 1v3M15 1v3M9 20v3M15 20v3M20 9h3M20 14h3M1 9h3M1 14h3"/>' . $close;
    }
    if (str_contains($text, 'seminar') || str_contains($text, 'riset')) {
        return $open . '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>' . $close;
    }
    if (str_contains($text, 'web') || str_contains($text, 'pemrograman')) {
        return $open . '<path d="m16 18 6-6-6-6M8 6l-6 6 6 6"/>' . $close;
    }
    return $open . '<path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20V2H6.5A2.5 2.5 0 0 0 4 4.5v15z"/><path d="M4 19.5A2.5 2.5 0 0 0 6.5 22H20v-5"/>' . $close;
}

$totalSks = array_sum(array_map(static fn ($course) => (int) ($course['sks'] ?? 0), $classes));
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="RuangKuliah - katalog mata kuliah dan dosen pengampunya. Cari kelas berdasarkan nama, kode, materi, atau nama dosen, lalu lihat detailnya sebelum semester dimulai.">
    <title>RuangKuliah</title>
    <meta name="theme-color" content="#102a43">
    <link rel="icon" type="image/svg+xml" href="assets/icons/favicon.svg">
    <link rel="icon" type="image/png" sizes="32x32" href="assets/icons/favicon-32.png">
    <link rel="apple-touch-icon" href="assets/icons/apple-touch-icon.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg fixed-top campus-navbar" id="mainNav">
        <div class="container">
            <a class="navbar-brand" href="#home" aria-label="RuangKuliah Beranda">
                <span class="brand-mark"><svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 3 1 9l11 6 9-4.91V17h2V9L12 3z"/><path d="M5 13.18v4L12 21l7-3.82v-4L12 17l-7-3.82z"/></svg></span><span>Ruang<strong>Kuliah</strong></span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMenu" aria-controls="navMenu" aria-expanded="false" aria-label="Navigasi">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navMenu">
                <ul class="navbar-nav mx-auto gap-lg-2">
                    <li class="nav-item"><a class="nav-link active" href="#home"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><path d="M9 22V12h6v10"/></svg>Beranda</a></li>
                    <li class="nav-item"><a class="nav-link" href="#mata-kuliah"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20V2H6.5A2.5 2.5 0 0 0 4 4.5v15z"/><path d="M4 19.5A2.5 2.5 0 0 0 6.5 22H20v-5"/></svg>Mata Kuliah</a></li>
                    <li class="nav-item"><a class="nav-link" href="#dosen"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg>Dosen</a></li>
                </ul>
                <form class="search-form" role="search" action="#mata-kuliah" method="get">
                    <label class="visually-hidden" for="campus-search">Cari mata kuliah atau nama dosen</label>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 21l-4.35-4.35m1.35-5.15a6.5 6.5 0 11-13 0 6.5 6.5 0 0113 0z"/></svg>
                    <input id="campus-search" type="search" name="search" value="<?= h($search) ?>" placeholder="Cari kelas atau nama dosen...">
                </form>
            </div>
        </div>
    </nav>

    <main>
        <section class="hero" id="home">
            <div class="hero-grid"></div>
            <div class="container">
                <div class="row align-items-center min-vh-hero">
                    <div class="col-lg-7">
                        <h1>Kenali mata kuliahmu,<br><em>sebelum semester dimulai.</em></h1>
                        <p class="hero-copy">Di RuangKuliah, mata kuliah dan dosen pengampunya terkumpul di satu tempat. Klik kartu kelas untuk melihat ringkasannya, atau cari dari nama, kode, materi, dan nama dosen.</p>
                        <div class="hero-actions">
                            <a class="btn btn-primary-campus" href="#mata-kuliah">Jelajahi Mata Kuliah <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M12 5l7 7-7 7"/></svg></a>
                            <a class="btn btn-text-campus" href="#dosen">Lihat Para Dosen</a>
                        </div>
                    </div>
                    <div class="col-lg-5">
                        <div class="hero-visual">
                            <div class="orbit orbit-one"></div><div class="orbit orbit-two"></div>
                            <div class="knowledge-core"><div class="core-icon"><svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 3 1 9l11 6 9-4.91V17h2V9L12 3z"/><path d="M5 13.18v4L12 21l7-3.82v-4L12 17l-7-3.82z"/></svg></div><strong><?= count($classes) ?></strong><span>Mata Kuliah Tersedia</span></div>
                            <div class="floating-node node-one"><i><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20V2H6.5A2.5 2.5 0 0 0 4 4.5v15z"/><path d="M4 19.5A2.5 2.5 0 0 0 6.5 22H20v-5"/></svg></i><span>Mata Kuliah</span></div>
                            <div class="floating-node node-two"><i><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 2 2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5"/></svg></i><span>Dosen Pengampu</span></div>
                            <div class="floating-node node-three"><i><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg></i><span>Pencarian Mudah</span></div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="stat-strip" aria-label="Ringkasan katalog">
            <div class="container"><div class="row g-0">
                <div class="col-6 col-md-4 stat-item"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20V2H6.5A2.5 2.5 0 0 0 4 4.5v15z"/><path d="M4 19.5A2.5 2.5 0 0 0 6.5 22H20v-5"/></svg><strong><?= count($classes) ?></strong><span>Mata Kuliah</span></div>
                <div class="col-6 col-md-4 stat-item"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg><strong><?= count($lecturers) ?></strong><span>Dosen Pengampu</span></div>
                <div class="col-12 col-md-4 stat-item"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 2 2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5"/></svg><strong><?= $totalSks ?></strong><span>Total SKS</span></div>
            </div></div>
        </section>

        <section class="course-section" id="mata-kuliah">
            <div class="container">
                <div class="section-heading">
                    <div><span class="section-kicker">Jelajahi &amp; Kenali Kelasnya</span><h2><?= $search !== '' ? 'Hasil pencarian "' . h($search) . '"' : 'Semua Mata Kuliah' ?></h2></div>
                    <?php if ($search !== ''): ?><a class="text-link" href="./">Lihat Semua Kelas <span>→</span></a><?php endif; ?>
                </div>

                <?php if (empty($classes)): ?>
                    <div class="empty-state"><span class="empty-state-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg></span>
                        <?php if ($classesError !== null): ?>
                            <h3>Katalog sedang tidak bisa dimuat</h3><p>Maaf, daftar mata kuliah belum bisa ditampilkan saat ini. Coba muat ulang halaman beberapa saat lagi.</p><a class="btn btn-primary-campus" href="./">Muat Ulang</a>
                        <?php else: ?>
                            <h3>Tidak ada kelas yang cocok</h3><p>Coba kata lain — misalnya nama mata kuliah, kodenya, materinya, atau nama dosen pengampunya.</p><a class="btn btn-primary-campus" href="./">Lihat Semua Kelas</a>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <div class="row g-4">
                        <?php foreach ($classes as $index => $course): ?>
                            <div class="col-md-6 col-xl-4">
                                <article class="course-card">
                                    <div class="course-card-top"><span class="course-code"><?= h($course['kode'] ?? 'KELAS') ?></span><span class="course-sks"><?= h($course['sks'] ?? '-') ?> SKS</span></div>
                                    <div class="course-icon" aria-hidden="true"><?= course_icon($course) ?></div>
                                    <h3><?= h($course['nama'] ?? 'Mata Kuliah') ?></h3>
                                    <p><?= h(mb_strimwidth($course['deskripsi'] ?? '', 0, 118, '…')) ?></p>
                                    <div class="course-footer">
                                        <div class="lecturer-mini"><span><?= h(initial($course['namaDosen'] ?? 'Pengajar')) ?></span><div><small>Dosen Pengampu</small><strong><?= h($course['namaDosen'] ?? 'Belum ditetapkan') ?></strong></div></div>
                                        <button class="detail-button" type="button" data-bs-toggle="modal" data-bs-target="#courseModal" data-name="<?= h($course['nama'] ?? '') ?>" data-code="<?= h($course['kode'] ?? '') ?>" data-sks="<?= h($course['sks'] ?? '') ?>" data-description="<?= h($course['deskripsi'] ?? '') ?>" data-lecturer="<?= h($course['namaDosen'] ?? 'Belum ditetapkan') ?>" aria-label="Lihat detail <?= h($course['nama'] ?? '') ?>"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M12 5l7 7-7 7"/></svg></button>
                                    </div>
                                </article>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <section class="lecturer-section" id="dosen">
            <div class="container">
                <div class="section-heading light-heading"><div><span class="section-kicker">Kenalan dengan Pengampunya</span><h2>Dosen &amp; Pengampu</h2></div></div>
                <?php if (empty($lecturers)): ?><p class="lecturer-empty"><?= $lecturersError !== null ? 'Daftar dosen pengampu belum bisa dimuat saat ini.' : 'Belum ada dosen pengampu yang ditampilkan.' ?></p><?php endif; ?>
                <div class="row g-4 justify-content-center">
                    <?php foreach ($lecturers as $lecturer): ?>
                        <div class="col-sm-6 col-lg-4">
                            <article class="lecturer-card">
                                <div class="lecturer-card-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 3 1 9l11 6 9-4.91V17h2V9L12 3z"/><path d="M5 13.18v4L12 21l7-3.82v-4L12 17l-7-3.82z"/></svg></div>
                                <div class="lecturer-overlay">
                                    <span class="lecturer-avatar" aria-hidden="true"><?= h(initial($lecturer['nama'] ?? 'Pengajar')) ?></span>
                                    <div>
                                        <h3><?= h($lecturer['nama'] ?? 'Pengajar') ?></h3>
                                        <p><svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 3 1 9l11 6 9-4.91V17h2V9L12 3z"/><path d="M5 13.18v4L12 21l7-3.82v-4L12 17l-7-3.82z"/></svg><?= h($lecturer['jabatan'] ?? 'Pengajar') ?></p>
                                    </div>
                                </div>
                            </article>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
    </main>

    <footer><div class="container footer-inner"><a class="navbar-brand footer-brand" href="#home"><span class="brand-mark"><svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 3 1 9l11 6 9-4.91V17h2V9L12 3z"/><path d="M5 13.18v4L12 21l7-3.82v-4L12 17l-7-3.82z"/></svg></span><span>Ruang<strong>Kuliah</strong></span></a><p>RuangKuliah · Copyright © Fahmyzzx 2026</p></div></footer>

    <div class="modal fade" id="courseModal" tabindex="-1" aria-labelledby="courseModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg"><div class="modal-content campus-modal"><button type="button" class="modal-close" data-bs-dismiss="modal" aria-label="Tutup">×</button><div class="modal-accent"></div><div class="modal-body p-4 p-md-5"><span class="course-code"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20V2H6.5A2.5 2.5 0 0 0 4 4.5v15z"/><path d="M4 19.5A2.5 2.5 0 0 0 6.5 22H20v-5"/></svg><span id="modalCode"></span></span><h2 id="courseModalLabel"></h2><div class="modal-meta"><span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg><span id="modalSks"></span></span><span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg><span id="modalLecturer"></span></span></div><p id="modalDescription"></p></div></div></div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/app.js"></script>
</body>
</html>