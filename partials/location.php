<section id="location" class="section venue">
    <div class="wrap">
        <div class="section-head" data-aos="fade-up">
            <p class="chapter" data-num="04"><?= e(site('venue.label')) ?></p>
            <h2 class="display h-section"><?= em(site('venue.heading')) ?></h2>
        </div>

        <div class="venue__card" data-aos="fade-up">
            <div class="venue__img">
                <img src="<?= site_v(site('venue.photo')) ?>" alt="<?= e(site('venue.photo_alt')) ?>" loading="lazy">
            </div>
            <div class="venue__info">
                <p class="kicker"><?= e(site($isMarried ? 'venue.kicker_after' : 'venue.kicker_before')) ?></p>
                <h3 class="venue__name"><?= e(site('venue.name')) ?></h3>
                <ul class="venue__list">
                    <li><span>Date</span><?= site_date('l, F j, Y') ?></li>
                    <li><span>Place</span><?= e(site('venue.address')) ?></li>
                </ul>
                <?php if (site('venue.directions')): ?>
                <a href="<?= e(site('venue.directions')) ?>"
                    target="_blank" rel="noopener" class="mc-btn mc-btn--ink"><i class='bx bx-navigation'></i> Get directions</a>
                <?php endif; ?>
            </div>
        </div>

        <?php if (site('venue.map')): ?>
        <div class="venue__map" data-aos="fade-up">
            <iframe
                src="<?= e(site('venue.map')) ?>"
                allowfullscreen loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="Map to the venue"></iframe>
        </div>
        <?php endif; ?>
    </div>
</section>

<section id="share" class="section share">
    <div class="share__inner" data-aos="fade-up">
        <p class="script"><?= e(site('share.script')) ?></p>
        <h2 class="display"><?= em(site('share.heading')) ?></h2>
        <p class="lede"><?= e(site('share.lede')) ?></p>
        <a href="./uploader.php" class="mc-btn mc-btn--ink"><i class='bx bx-upload'></i> <?= e(site('share.button')) ?></a>
    </div>
</section>
