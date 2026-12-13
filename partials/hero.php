<header id="home" class="hero">
    <div class="wrap hero__grid">
        <div class="hero__copy">
            <p class="kicker hero__kicker" data-aos="fade-up">
                <?= e(site($isMarried ? 'hero.kicker_after' : 'hero.kicker_before')) ?>
            </p>

            <h1 class="hero__names" data-aos="fade-up" data-aos-delay="100">
                <span class="n1"><?= e(site('couple.name1')) ?></span>
                <span class="amp" aria-hidden="true">&amp;</span>
                <span class="sr-only">and</span>
                <span class="n2"><?= e(site('couple.name2')) ?></span>
            </h1>

            <p class="lede hero__text" data-aos="fade-up" data-aos-delay="200">
                <?= e(site($isMarried ? 'hero.text_after' : 'hero.text_before')) ?>
            </p>

            <div class="hero__meta" data-aos="fade-up" data-aos-delay="300">
                <span><b><?= site_date('l') ?></b></span>
                <span><?= site_date('F j, Y') ?></span>
                <span><?= e(site('couple.place')) ?></span>
            </div>

            <div class="hero__actions" data-aos="fade-up" data-aos-delay="400">
                <a href="./uploader.php" class="mc-btn mc-btn--ink"><i class='bx bx-camera'></i> Share your photos</a>
                <a href="#story" class="mc-btn mc-btn--line">Read our story</a>
            </div>
        </div>

        <div class="hero__visual" data-aos="fade-up" data-aos-delay="150">
            <div class="hero__photo">
                <img src="<?= site_v(site('hero.photo')) ?>" alt="<?= e(site('hero.photo_alt')) ?>" fetchpriority="high">
            </div>

            <div class="badge" aria-hidden="true">
                <svg viewBox="0 0 132 132">
                    <defs>
                        <path id="badgeCircle" d="M66,66 m-49,0 a49,49 0 1,1 98,0 a49,49 0 1,1 -98,0" />
                    </defs>
                    <text><textPath href="#badgeCircle" textLength="304" lengthAdjust="spacing">
                        <?= e(site($isMarried ? 'hero.badge_after' : 'hero.badge_before')) ?>
                    </textPath></text>
                </svg>
                <span class="badge__heart">&hearts;</span>
            </div>
        </div>
    </div>

    <div class="ribbon" aria-hidden="true">
        <div class="ribbon__track">
            <?php
            // phrases joined by alternating & and ♥ (the track is doubled for a seamless loop)
            $phrases = array_values(array_filter(array_map('trim', explode("\n", (string) site('hero.ribbon')))));
            $ribbon = '';
            foreach ($phrases as $n => $ph) $ribbon .= e($ph) . ' <i>' . ($n % 2 ? '&hearts;' : '&amp;') . '</i> ';
            for ($i = 0; $i < 2; $i++): ?>
                <span><?= $ribbon ?></span>
            <?php endfor; ?>
        </div>
    </div>
</header>
