<?php
// The site reads as an invitation before the wedding and as a thank-you afterwards.
date_default_timezone_set('Asia/Manila');
require_once __DIR__ . '/site-content.php'; // editable text + photos (admin-site.php)
$isMarried = time() >= site_wedding_ts();
?>
<!DOCTYPE html>
<html lang="en">
<?php include "./partials/site-head.php"; ?>

<body class="mc">
    <?php include "./partials/loader.php"; ?>
    <?php include "./partials/nav.php"; ?>

    <main>
        <?php include "./partials/hero.php"; ?>
        <?php include "./partials/note.php"; ?>
        <?php include "./partials/clock.php"; ?>
        <?php include "./partials/timeline.php"; ?>
        <?php include "./partials/secondary.php"; ?>
        <?php include "./partials/principal.php"; ?>
        <?php include "./partials/location.php"; ?>
    </main>

    <?php include "./partials/footer.php"; ?>
    <?php include "./partials/music.php"; ?>
    <?php include "./partials/script.php"; ?>
</body>

</html>
