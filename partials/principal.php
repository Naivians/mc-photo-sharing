<?php
// Edited in the admin (admin-site.php → Sponsors).
$ninongs = site('sponsors.ninongs');
$ninangs = site('sponsors.ninangs');
?>
<section id="sponsors" class="section sponsors">
    <div class="wrap">
        <div class="section-head center" data-aos="fade-up">
            <p class="chapter" data-num="03"><?= e(site('sponsors.label')) ?></p>
            <h2 class="display h-section"><?= em(site('sponsors.heading')) ?></h2>
            <p class="lede"><?= e(site('sponsors.lede')) ?></p>
        </div>

        <div class="sponsors__cols">
            <?php foreach (['Ninongs' => $ninongs, 'Ninangs' => $ninangs] as $title => $list): ?>
                <div data-aos="fade-up">
                    <h3 class="sponsors__title"><?= $title ?></h3>
                    <?php foreach ($list as $p): ?>
                        <div class="sponsor">
                            <span class="sponsor__name"><?= e($p['name']) ?></span>
                            <span class="sponsor__role"><?= e($p['role']) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
