<?php
/**
 * Bella Tavola - Public page footer
 * File: includes/footer.php
 *
 * Variables a page can set BEFORE including header.php:
 *   $pageScripts  array  Extra JS files inside assets/js/
 */

declare(strict_types=1);

$pageScripts = $pageScripts ?? [];

$footerLinks = [
    'index.php'        => 'nav.home',
    'menu.php'         => 'nav.menu',
    'about.php'        => 'nav.about',
    'gallery.php'      => 'nav.gallery',
    'reservations.php' => 'nav.reservations',
    'contact.php'      => 'nav.contact',
];

// Opening hours come from OPENING_HOURS in config.php
$openingHours = opening_hours_display();

$phoneLink = preg_replace('/[^0-9+]/', '', RESTAURANT_PHONE);
?>
</main>

<footer class="site-footer">
    <div class="container site-footer__grid">

        <!-- Brand -->
        <div>
            <a href="<?= e(url('')) ?>" class="logo" aria-label="<?= e(SITE_NAME) ?>">Bella <span>Tavola</span></a>
            <p class="site-footer__about"><?= t('footer.about') ?></p>

            <div class="social-links">
                <a href="https://www.instagram.com/" target="_blank" rel="noopener noreferrer" aria-label="Instagram">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="2" y="2" width="20" height="20" rx="5" ry="5"/>
                        <path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"/>
                        <line x1="17.5" y1="6.5" x2="17.51" y2="6.5"/>
                    </svg>
                </a>
                <a href="https://www.facebook.com/" target="_blank" rel="noopener noreferrer" aria-label="Facebook">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"/>
                    </svg>
                </a>
            </div>
        </div>

        <!-- Links -->
        <div>
            <h3 class="site-footer__title"><?= t('footer.links') ?></h3>
            <ul class="footer-links">
<?php foreach ($footerLinks as $file => $labelKey): ?>
                <li><a href="<?= e(url($file)) ?>"><?= t($labelKey) ?></a></li>
<?php endforeach; ?>
            </ul>
        </div>

        <!-- Contact -->
        <div>
            <h3 class="site-footer__title"><?= t('footer.visit') ?></h3>
            <address class="footer-contact">
                <p><?= e(RESTAURANT_ADDRESS) ?></p>
                <p><a href="tel:<?= e($phoneLink) ?>"><?= e(RESTAURANT_PHONE) ?></a></p>
                <p><a href="mailto:<?= e(RESTAURANT_EMAIL) ?>"><?= e(RESTAURANT_EMAIL) ?></a></p>
            </address>
        </div>

        <!-- Hours -->
        <div>
            <h3 class="site-footer__title"><?= t('footer.hours') ?></h3>
            <dl class="hours-list">
<?php foreach ($openingHours as [$labelKey, $times]): ?>
                <div>
                    <dt><?= t($labelKey) ?></dt>
                    <dd><?= e($times) ?></dd>
                </div>
<?php endforeach; ?>
            </dl>
        </div>

    </div>

    <div class="site-footer__bottom">
        <div class="container">
            <p>&copy; <?= date('Y') ?> <?= e(SITE_NAME) ?>. <?= t('footer.rights') ?></p>
        </div>
    </div>
</footer>

<button type="button" class="back-to-top" id="back-to-top" aria-label="<?= t('a11y.back_to_top') ?>">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <polyline points="18 15 12 9 6 15"/>
    </svg>
</button>

<script src="<?= e(asset('js/main.js')) ?>" defer></script>
<?php foreach ($pageScripts as $scriptFile): ?>
<?php if (is_file(ROOT_PATH . '/assets/js/' . $scriptFile)): ?>
<script src="<?= e(asset('js/' . $scriptFile)) ?>" defer></script>
<?php endif; ?>
<?php endforeach; ?>
</body>
</html>