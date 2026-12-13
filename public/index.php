<?php

declare(strict_types=1);

function escape(string|int|null $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function parameter(string $name, int $limit, string $default = ''): string
{
    $value = $_GET[$name] ?? $default;
    return is_string($value) ? mb_substr(trim($value), 0, $limit) : $default;
}

function pageUrl(array $filters, int $page = 1): string
{
    $query = http_build_query(array_filter(
        $filters + ['page' => $page > 1 ? $page : null],
        static fn ($value) => $value !== null,
    ));

    return $query !== '' ? '/?'.$query : '/';
}

$invoice = rtrim(getenv('TESTIMONIAL_INVOICE_ORIGIN') ?: 'https://invoice.awicode.com', '/');
$endpoint = $invoice.'/public/testimonials';
$search = parameter('q', 120);
$service = parameter('jasa', 255);
$sortControls = [
    'nominal' => ['label' => 'Nominal', 'default' => 'termahal', 'options' => ['' => 'Tanpa urutan', 'termahal' => 'Termahal', 'termurah' => 'Termurah']],
    'transaksi' => ['label' => 'Tanggal transaksi', 'default' => 'terbaru', 'options' => ['' => 'Tanpa urutan', 'terbaru' => 'Terbaru', 'terlama' => 'Terlama']],
    'pembaruan' => ['label' => 'Waktu diperbarui', 'default' => '', 'options' => ['' => 'Tanpa urutan', 'terbaru' => 'Terbaru', 'terlama' => 'Terlama']],
];
$filters = ['q' => $search !== '' ? $search : null, 'jasa' => $service !== '' ? $service : null];
foreach ($sortControls as $name => $control) {
    $selected = parameter($name, 16, $control['default']);
    $selected = isset($control['options'][$selected]) ? $selected : $control['default'];
    $sortControls[$name]['selected'] = $selected;
    $filters[$name] = $selected === $control['default'] ? null : $selected;
}
$priority = parameter('prioritas', 16);
if (($sortControls[$priority]['selected'] ?? '') === '') $priority = '';
$filters['prioritas'] = $priority !== '' ? $priority : null;
$page = filter_var(parameter('page', 8), FILTER_VALIDATE_INT, [
    'options' => ['default' => 1, 'min_range' => 1],
]);
$url = $endpoint.'?'.http_build_query($filters + ['page' => $page]);
$api = curl_init($url);
curl_setopt_array($api, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => ['Accept: application/json'],
    CURLOPT_CONNECTTIMEOUT => 4,
    CURLOPT_TIMEOUT => 7,
    CURLOPT_PROTOCOLS => CURLPROTO_HTTPS | CURLPROTO_HTTP,
]);
$raw = curl_exec($api);
$gallery = is_string($raw) && curl_getinfo($api, CURLINFO_RESPONSE_CODE) === 200
    ? json_decode($raw, true) : null;
$available = isset($gallery['services'], $gallery['testimonials'], $gallery['total'], $gallery['pages']);
$services = $available ? $gallery['services'] : [];
$cards = $available ? array_values(array_filter($gallery['testimonials'], static fn (array $card): bool =>
    is_string($card['route_key'] ?? null) && preg_match('/\A[a-f0-9]{20}\z/', $card['route_key']) === 1
)) : [];
$totalPages = $available ? (int) $gallery['pages'] : 0;
$pageLinks = $totalPages > 1 && $page <= $totalPages
    ? array_unique([1, ...range(max(1, $page - 1), min($totalPages, $page + 1)), $totalPages])
    : [];
$searched = $search !== '' || $service !== '';
$filtered = array_filter($filters, static fn ($value) => $value !== null) !== [];
$slides = [
    'cards' => $cards,
    'page' => $page,
    'pageSize' => max(1, (int) ($gallery['per_page'] ?? 15)),
    'total' => (int) ($gallery['total'] ?? 0),
    'pageUrl' => pageUrl($filters + ['format' => 'slides']),
    'photoEndpoint' => $endpoint,
];
$publicOrigin = parse_url($invoice);
$mediaOrigin = isset($publicOrigin['scheme'], $publicOrigin['host'])
    ? $publicOrigin['scheme'].'://'.$publicOrigin['host'].(isset($publicOrigin['port']) ? ':'.$publicOrigin['port'] : '') : "'none'";

header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'self'; img-src 'self' ".$mediaOrigin."; frame-ancestors 'none'; base-uri 'none'; form-action 'self'");
if (!$available) {
    http_response_code(503);
    header('Retry-After: 60');
}
if (parameter('format', 20) === 'slides') {
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode($available ? $slides : null, JSON_THROW_ON_ERROR);
    exit;
}
header('Content-Type: text/html; charset=UTF-8');
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light dark">
    <meta name="description" content="Galeri testimoni pelanggan Awi Code. Cari pengalaman pelanggan berdasarkan jenis jasa dan proyek.">
    <title>Testimoni Pelanggan | Awi Code</title>
    <link rel="icon" href="/assets/awi-code-logo.jpg">
    <script src="/assets/theme.js?v=2"></script>
    <link rel="stylesheet" href="/assets/gallery.css?v=4">
    <script src="/assets/gallery.js?v=4" defer></script>
</head>
<body>
<header class="site-header">
    <div class="shell masthead">
        <a class="brand" href="/" aria-label="Awi Code, beranda testimoni">
            <img src="/assets/awi-code-logo.jpg" alt="" width="40" height="40">
            <strong>Awi Code</strong>
        </a>
        <div class="header-actions">
            <button class="theme-toggle" type="button" data-theme-toggle aria-label="Tema gelap" aria-pressed="false" hidden>
                <span data-theme-icon aria-hidden="true">☾</span>
                <span data-theme-label>Gelap</span>
            </button>
            <a class="site-link" href="https://awicode.com">awicode.com <span aria-hidden="true">↗</span></a>
        </div>
    </div>
</header>
<main class="shell">
    <h1>Testimoni<span>.</span></h1>
    <?php if ($available): ?>
        <form method="get" class="filters" id="filters" aria-label="Filter testimoni">
            <input type="hidden" name="prioritas" value="<?= escape($priority) ?>">
            <label class="search-field">
                <span>Cari testimoni</span>
                <input type="search" name="q" value="<?= escape($search) ?>" maxlength="120" placeholder="Cari proyek atau testimoni">
            </label>
            <div class="service-field">
                <label for="service-native">Jenis jasa</label>
                <select id="service-native" name="jasa">
                    <option value="">Semua jenis jasa</option>
                    <?php foreach ($services as $type): ?>
                        <option value="<?= escape($type) ?>" <?= $type === $service ? 'selected' : '' ?>><?= escape($type) ?></option>
                    <?php endforeach; ?>
                </select>
                <details class="service-picker" hidden>
                    <summary aria-label="Jenis jasa" id="service-label"><?= escape($service ?: 'Semua jenis jasa') ?></summary>
                    <div class="service-menu">
                        <input type="search" data-service-search aria-label="Cari jenis jasa" placeholder="Cari jenis jasa">
                        <div class="service-list">
                            <button type="button" data-service="" aria-pressed="<?= $service === '' ? 'true' : 'false' ?>">Semua jenis jasa</button>
                            <?php foreach ($services as $type): ?>
                                <button type="button" data-service="<?= escape($type) ?>" aria-pressed="<?= $service === $type ? 'true' : 'false' ?>"><?= escape($type) ?></button>
                            <?php endforeach; ?>
                        </div>
                        <p data-service-empty hidden>Jenis jasa tidak ditemukan.</p>
                    </div>
                </details>
            </div>
            <?php foreach ($sortControls as $name => $control): ?>
                <label class="sort-field">
                    <span><?= escape($control['label']) ?></span>
                    <select name="<?= escape($name) ?>" data-sort>
                        <?php foreach ($control['options'] as $value => $label): ?>
                            <option value="<?= escape($value) ?>" <?= $value === $control['selected'] ? 'selected' : '' ?>><?= escape($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
            <?php endforeach; ?>
            <button class="apply" type="submit">Cari</button>
        </form>

        <div class="result-meta">
            <span><?= escape((int) $gallery['total']) ?> testimoni<?php if ($priority !== ''): ?> · Diurutkan menurut <?= escape(mb_strtolower($sortControls[$priority]['label'])) ?><?php endif; ?></span>
            <?php if ($filtered): ?><a href="/" data-gallery-navigation>Hapus filter</a><?php endif; ?>
        </div>

        <?php if ($cards): ?>
            <section class="gallery" aria-label="Galeri testimoni">
                <?php foreach ($cards as $index => $card): ?>
                    <?php
                    $photoUrl = $endpoint.'/'.$card['route_key'];
                    $hasTitle = isset($card['title']) && $card['title'] !== '';
                    $amount = $card['amount_label'] ?? null;
                    $cardLabel = 'Lihat foto · '.($hasTitle ? $card['title'] : $card['service_label']);
                    if ($amount !== null) $cardLabel .= ' · '.$amount;
                    ?>
                    <article class="card">
                        <a class="card-link" href="<?= escape($photoUrl.'/full') ?>" data-card="<?= escape($index) ?>"
                            aria-label="<?= escape($cardLabel) ?>">
                            <div class="card-photo">
                                <span class="thumb-loader shimmer" data-thumb-loader aria-hidden="true"></span>
                                <span class="thumb-error" data-thumb-error hidden>Foto belum tersedia</span>
                                <img data-thumbnail="<?= escape($photoUrl.'/thumb') ?>" alt="" decoding="async" hidden>
                                <noscript><img src="<?= escape($photoUrl.'/thumb') ?>" alt="" loading="lazy" decoding="async"></noscript>
                                <span class="open-icon" aria-hidden="true">↗</span>
                            </div>
                            <div class="card-caption">
                                <span data-category><?= escape($card['service_label']) ?></span>
                                <?php if ($hasTitle): ?><h2 data-title><?= escape($card['title']) ?></h2><?php endif; ?>
                                <?php if ($amount !== null): ?><p class="card-amount" data-amount><?= escape($amount) ?></p><?php endif; ?>
                            </div>
                        </a>
                    </article>
                <?php endforeach; ?>
            </section>
        <?php else: ?>
            <section class="notice">
                <h2><?= $searched ? 'Testimoni tidak ditemukan' : ($page > 1 ? 'Halaman tidak tersedia' : 'Belum ada testimoni') ?></h2>
                <?php if ($filtered || $page > 1): ?><a href="/">Lihat semua testimoni</a><?php endif; ?>
            </section>
        <?php endif; ?>

        <?php if ($pageLinks): ?>
            <nav class="pagination" aria-label="Halaman galeri">
                <?php if ($page > 1): ?><a href="<?= escape(pageUrl($filters, $page - 1)) ?>" data-gallery-navigation rel="prev" aria-label="Halaman sebelumnya">←</a><?php endif; ?>
                <?php $previous = 0; foreach ($pageLinks as $number): ?>
                    <?php if ($number - $previous > 1): ?><span aria-hidden="true">…</span><?php endif; ?>
                    <?php if ($number === $page): ?>
                        <span aria-current="page" aria-label="Halaman <?= escape($number) ?>"><?= escape($number) ?></span>
                    <?php else: ?>
                        <a href="<?= escape(pageUrl($filters, $number)) ?>" data-gallery-navigation aria-label="Halaman <?= escape($number) ?>"><?= escape($number) ?></a>
                    <?php endif; ?>
                    <?php $previous = $number; ?>
                <?php endforeach; ?>
                <?php if ($page < $totalPages): ?><a href="<?= escape(pageUrl($filters, $page + 1)) ?>" data-gallery-navigation rel="next" aria-label="Halaman berikutnya">→</a><?php endif; ?>
            </nav>
        <?php endif; ?>
    <?php else: ?>
        <section class="notice">
            <h2>Testimoni belum dapat dimuat</h2>
            <a href="<?= escape(pageUrl($filters, $page)) ?>">Coba lagi</a>
        </section>
    <?php endif; ?>
</main>
<div class="page-loader" role="status" data-page-loader hidden><span class="spinner" aria-hidden="true"></span>Memuat testimoni</div>
<script type="application/json" id="gallery-slides"><?= json_encode($slides, JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?></script>
<dialog class="photo-dialog" aria-labelledby="photo-title">
    <div class="photo-controls">
        <nav class="photo-nav" aria-label="Navigasi foto testimoni">
            <button class="photo-step" type="button" data-photo-prev aria-label="Sebelumnya"><span aria-hidden="true">←</span><span>Sebelumnya</span></button>
            <span class="photo-position" data-photo-position aria-live="polite"></span>
            <button class="photo-step" type="button" data-photo-next aria-label="Berikutnya"><span>Berikutnya</span><span aria-hidden="true">→</span></button>
        </nav>
        <form method="dialog"><button type="submit" class="close-dialog" aria-label="Tutup foto">×</button></form>
    </div>
    <div class="photo-layout">
        <div class="photo-panel" aria-busy="false" data-photo-panel>
            <div class="photo-loader shimmer" data-photo-loader role="status" hidden><span class="spinner" aria-hidden="true"></span>Memuat foto</div>
            <p data-photo-error hidden>Foto belum bisa dimuat.</p>
            <div class="photo-stage" data-photo-stage></div>
        </div>
        <div class="photo-info">
            <p data-dialog-category></p>
            <h2 id="photo-title"></h2>
            <p class="photo-nav-error" data-photo-nav-error role="alert" hidden></p>
            <p class="photo-amount" data-dialog-amount hidden><span>Nominal</span><strong></strong></p>
            <p data-dialog-description hidden></p>
            <dl class="photo-dates" data-dialog-dates hidden></dl>
        </div>
    </div>
</dialog>
</body>
</html>
