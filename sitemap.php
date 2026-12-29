<?php
/**
 * Bella Tavola - XML sitemap
 * File: sitemap.php   (served as /sitemap.xml)
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/config.php';

$origin = (!empty($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');

// file => [how often it changes, importance 0 to 1]
$pages = [
    'index.php'        => ['weekly',  '1.0'],
    'menu.php'         => ['weekly',  '0.9'],
    'reservations.php' => ['monthly', '0.9'],
    'about.php'        => ['monthly', '0.6'],
    'gallery.php'      => ['monthly', '0.6'],
    'contact.php'      => ['monthly', '0.7'],
];

$xml = static fn(string $text): string => htmlspecialchars($text, ENT_XML1 | ENT_QUOTES, 'UTF-8');

header('Content-Type: application/xml; charset=utf-8');

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">' . "\n";

foreach ($pages as $file => [$frequency, $priority]) {
    $path    = BASE_URL . '/' . ($file === 'index.php' ? '' : $file);
    $loc     = $origin . $path;
    $modTime = @filemtime(__DIR__ . '/' . $file);

    echo "  <url>\n";
    echo '    <loc>' . $xml($loc) . "</loc>\n";
    if ($modTime !== false) {
        echo '    <lastmod>' . date('Y-m-d', $modTime) . "</lastmod>\n";
    }
    echo '    <changefreq>' . $frequency . "</changefreq>\n";
    echo '    <priority>' . $priority . "</priority>\n";

    foreach (SUPPORTED_LANGS as $lang) {
        echo '    <xhtml:link rel="alternate" hreflang="' . $lang . '" href="' . $xml($loc . '?lang=' . $lang) . '"/>' . "\n";
    }
    echo "  </url>\n";
}

echo '</urlset>' . "\n";