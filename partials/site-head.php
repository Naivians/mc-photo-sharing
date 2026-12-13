<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
<?php require_once __DIR__ . '/../site-content.php'; ?>
    <title><?= e(site('meta.title')) ?></title>
    <meta name="description" content="<?= e(site('meta.description')) ?>">
    <meta name="theme-color" content="#f8f3ed">

    <meta property="og:title" content="<?= e(site('meta.title')) ?>">
    <meta property="og:description" content="<?= e(site('meta.description')) ?>">
    <meta property="og:image" content="<?= e(site('hero.photo')) ?>">

    <link rel="icon" href="<?= site_v(site('couple.logo')) ?>">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;1,400;1,500&family=Great+Vibes&family=Jost:wght@300;400;500&display=swap" rel="stylesheet">

    <link href="https://cdn.boxicons.com/3.0.8/fonts/basic/boxicons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/aos@2.3.4/dist/aos.css">
    <link rel="stylesheet" href="./assets/site.css?v=16">
</head>
