<?php
require_once __DIR__ . '/../site-content.php';
$scriptName = basename($_SERVER['SCRIPT_NAME'] ?? '');
$onHome = $scriptName !== 'uploader.php';
// On the uploader page the section links point back to the homepage.
$base = $onHome ? '' : 'index.php';
$links = [
    ['#story', 'Our Story'],
    ['#party', 'Entourage'],
    ['#sponsors', 'Sponsors'],
    ['#location', 'Venue'],
];
?>
<nav class="mc-nav" id="mc-nav" aria-label="Main">
    <a href="<?= $onHome ? '#home' : 'index.php' ?>" class="mc-nav__logo" aria-label="<?= e(site_couple()) ?> — home">
        <img src="<?= site_v(site('couple.logo')) ?>" alt="<?= e(site_couple()) ?>">
    </a>

    <div class="mc-nav__links">
        <?php foreach ($links as [$href, $label]): ?>
            <a href="<?= $base . $href ?>"><?= $label ?></a>
        <?php endforeach; ?>
        <?php if ($onHome): ?>
            <a href="./uploader.php" class="mc-nav__cta">Share Photos</a>
        <?php else: ?>
            <a href="index.php" class="mc-nav__cta">Back to Home</a>
        <?php endif; ?>
    </div>

    <button class="mc-nav__toggle" id="mc-nav-toggle" aria-label="Open menu" aria-expanded="false">
        <span></span>
    </button>
</nav>

<div class="mc-menu" id="mc-menu">
    <a href="<?= $onHome ? '#home' : 'index.php' ?>"><small>00</small>Home</a>
    <?php foreach ($links as $i => [$href, $label]): ?>
        <a href="<?= $base . $href ?>"><small>0<?= $i + 1 ?></small><?= $label ?></a>
    <?php endforeach; ?>
    <a href="./uploader.php"><small>05</small>Share Photos</a>
    <p class="mc-menu__foot"><?= e(site_couple()) ?> · <?= site_date('m.d.Y') ?></p>
</div>

<script>
    (function () {
        const nav = document.getElementById('mc-nav');
        const toggle = document.getElementById('mc-nav-toggle');
        const root = document.documentElement;

        const onScroll = () => nav.classList.toggle('is-scrolled', window.scrollY > 40);
        window.addEventListener('scroll', onScroll, { passive: true });
        onScroll();

        const setOpen = (open) => {
            root.classList.toggle('mc-menu-open', open);
            toggle.setAttribute('aria-expanded', open);
            toggle.setAttribute('aria-label', open ? 'Close menu' : 'Open menu');
            document.body.style.overflow = open ? 'hidden' : '';
        };
        toggle.addEventListener('click', () => setOpen(!root.classList.contains('mc-menu-open')));
        document.querySelectorAll('#mc-menu a').forEach(a => a.addEventListener('click', () => setOpen(false)));
        document.addEventListener('keydown', e => { if (e.key === 'Escape') setOpen(false); });
    })();
</script>
