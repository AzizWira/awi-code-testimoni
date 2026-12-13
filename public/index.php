<?php

declare(strict_types=1);

function escape(string|int|null $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function parameter(string $name, int $limit): string
{
    $value = $_GET[$name] ?? '';
    return is_string($value) ? mb_substr(trim($value), 0, $limit) : '';
}

function pageUrl(string $search, string $service, int $page = 1): string
{
    $query = http_build_query(array_filter(
        ['q' => $search, 'jasa' => $service, 'page' => $page > 1 ? $page : null],
        static fn ($value) => $value !== null && $value !== '',
    ));

    return $query !== '' ? '/?'.$query : '/';
}

$invoice = rtrim(getenv('TESTIMONIAL_INVOICE_ORIGIN') ?: 'https://invoice.awicode.com', '/');
$endpoint = $invoice.'/public/testimonials';
$search = parameter('q', 120);
$service = parameter('jasa', 255);
$page = filter_var(parameter('page', 8), FILTER_VALIDATE_INT, [
    'options' => ['default' => 1, 'min_range' => 1],
]);
$url = $endpoint.'?'.http_build_query(['q' => $search, 'jasa' => $service, 'page' => $page]);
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
$cards = $available ? $gallery['testimonials'] : [];
$filtered = $search !== '' || $service !== '';
$publicOrigin = parse_url($invoice);
$mediaOrigin = isset($publicOrigin['scheme'], $publicOrigin['host'])
    ? $publicOrigin['scheme'].'://'.$publicOrigin['host'].(isset($publicOrigin['port']) ? ':'.$publicOrigin['port'] : '') : "'none'";

header('Content-Type: text/html; charset=UTF-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'self'; img-src 'self' ".$mediaOrigin."; frame-ancestors 'none'; base-uri 'none'; form-action 'self'");
if (!$available) {
    http_response_code(503);
    header('Retry-After: 60');
}
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Galeri testimoni pelanggan Awi Code. Cari pengalaman pelanggan berdasarkan jenis jasa dan proyek.">
    <title>Testimoni Pelanggan | Awi Code</title>
    <link rel="icon" href="/assets/awi-code-logo.jpg">
    <link rel="stylesheet" href="/assets/gallery.css?v=1">
    <script src="/assets/gallery.js?v=1" defer></script>
</head>
<body>
<header class="site-header">
    <div class="shell masthead">
        <a class="brand" href="/" aria-label="Awi Code, beranda testimoni">
            <img src="/assets/awi-code-logo.jpg" alt="" width="40" height="40">
            <strong>Awi Code</strong>
        </a>
        <a class="site-link" href="https://awicode.com">awicode.com <span aria-hidden="true">↗</span></a>
    </div>
</header>
<main class="shell">
    <h1>Testimoni<span>.</span></h1>
    <?php if ($available): ?>
        <form method="get" class="filters" id="filters" aria-label="Filter testimoni">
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
            <button class="apply" type="submit">Cari</button>
        </form>

        <div class="result-meta">
            <span><?= escape((int) $gallery['total']) ?> testimoni</span>
            <?php if ($filtered): ?><a href="/">Hapus filter</a><?php endif; ?>
        </div>

        <?php if ($cards): ?>
            <section class="gallery" aria-label="Galeri testimoni">
                <?php foreach ($cards as $card): ?>
                    <?php
                    $key = $card['route_key'] ?? '';
                    if (!is_string($key) || !preg_match('/\A[a-f0-9]{20}\z/', $key)) continue;
                    $photoUrl = $endpoint.'/'.$key;
                    $hasTitle = isset($card['title']) && $card['title'] !== '';
                    ?>
                    <article class="card">
                        <a class="card-link" href="<?= escape($photoUrl.'/full') ?>" data-card
                            aria-label="<?= escape('Lihat foto · '.($hasTitle ? $card['title'] : $card['service_label'])) ?>">
                            <div class="card-photo">
                                <img src="<?= escape($photoUrl.'/thumb') ?>" alt="" loading="lazy" decoding="async">
                                <span class="open-icon" aria-hidden="true">↗</span>
                            </div>
                            <div class="card-caption">
                                <span data-category><?= escape($card['service_label']) ?></span>
                                <?php if ($hasTitle): ?><h2 data-title><?= escape($card['title']) ?></h2><?php endif; ?>
                            </div>
                        </a>
                        <?php if (isset($card['description']) && $card['description'] !== ''): ?><template data-description><?= escape($card['description']) ?></template><?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </section>
        <?php else: ?>
            <section class="notice">
                <h2><?= $filtered ? 'Testimoni tidak ditemukan' : ($page > 1 ? 'Halaman tidak tersedia' : 'Belum ada testimoni') ?></h2>
                <?php if ($filtered || $page > 1): ?><a href="/">Lihat semua testimoni</a><?php endif; ?>
            </section>
        <?php endif; ?>

        <?php if ($gallery['pages'] > 1 && $page <= $gallery['pages']): ?>
            <nav class="pagination" aria-label="Halaman galeri">
                <?php if ($page > 1): ?><a href="<?= escape(pageUrl($search, $service, $page - 1)) ?>">← Sebelumnya</a><?php endif; ?>
                <span>Halaman <?= escape($page) ?> dari <?= escape((int) $gallery['pages']) ?></span>
                <?php if ($page < $gallery['pages']): ?><a href="<?= escape(pageUrl($search, $service, $page + 1)) ?>">Berikutnya →</a><?php endif; ?>
            </nav>
        <?php endif; ?>
    <?php else: ?>
        <section class="notice">
            <h2>Testimoni belum dapat dimuat</h2>
            <a href="<?= escape(pageUrl($search, $service, $page)) ?>">Coba lagi</a>
        </section>
    <?php endif; ?>
</main>
<dialog class="photo-dialog" aria-labelledby="photo-title">
    <form method="dialog"><button class="close-dialog" aria-label="Tutup foto">×</button></form>
    <div class="photo-layout">
        <div class="photo-panel"><img alt="Foto testimoni" data-dialog-image></div>
        <div class="photo-info">
            <p data-dialog-category></p>
            <h2 id="photo-title"></h2>
            <p data-dialog-description hidden></p>
        </div>
    </div>
</dialog>
</body>
</html>
