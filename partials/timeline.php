<?php
// Chapters, photos and text are edited in the admin (admin-site.php → Our story).
// A chapter whose photo is missing shows a soft placeholder card instead.
$chapters = site('story.chapters');
$roman = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];
?>
<section id="story" class="section story">
    <div class="wrap">
        <div class="story__head">
            <div class="section-head" style="margin-bottom:0" data-aos="fade-up">
                <p class="chapter" data-num="01"><?= e(site('story.label')) ?></p>
                <h2 class="display h-section"><?= em(site('story.heading')) ?></h2>
                <p class="lede"><?= e(site('story.lede')) ?></p>
            </div>

            <div data-aos="fade-up" data-aos-delay="150">
                <button class="record" id="playTimeline" data-music-toggle aria-label="Play or pause our song">
                    <span class="record__disc"></span>
                    <span class="record__label"><span><b><?= e(mb_substr(site('couple.name1'), 0, 1) . ' & ' . mb_substr(site('couple.name2'), 0, 1)) ?></b><small>Our song</small></span></span>
                    <span class="record__btn"><span class="music-icon"><i class='bx bx-play'></i></span></span>
                </button>
                <p class="record__caption"><?= e(site('story.record_caption')) ?></p>
            </div>
        </div>

        <ol class="polaroids" data-polaroids>
            <?php foreach ($chapters as $i => $ch):
                $photo = site_file($ch['photo'] ?? ''); ?>
                <li class="pola <?= $i === count($chapters) - 1 ? 'pola--final' : '' ?>" style="--i:<?= $i ?>">
                    <figure class="pola__card">
                        <span class="pola__tape" aria-hidden="true"></span>
                        <div class="pola__photo">
                            <?php if ($photo): ?>
                                <img src="<?= site_v($photo) ?>" alt="<?= e($ch['title'] . ', ' . $ch['year']) ?>" loading="lazy">
                            <?php else: ?>
                                <span class="pola__blank" aria-hidden="true">
                                    <svg viewBox="0 0 24 24"><path d="M12 2c.6 5.2 4.8 9.4 10 10-5.2.6-9.4 4.8-10 10-.6-5.2-4.8-9.4-10-10 5.2-.6 9.4-4.8 10-10z" fill="none" stroke="currentColor" stroke-width="1.2" stroke-linejoin="round"/></svg>
                                </span>
                            <?php endif; ?>
                            <span class="pola__year"><?= e($ch['year']) ?></span>
                        </div>
                        <figcaption class="pola__caption">
                            <h3 class="pola__title"><?= e($ch['title']) ?></h3>
                            <p class="pola__desc"><?= e($ch['text']) ?></p>
                            <p class="pola__meta">
                                <span>Chapter <?= $roman[$i] ?? $i + 1 ?></span>
                                <span class="pola__sign">&mdash; <?= e(mb_substr(site('couple.name1'), 0, 1) . ' & ' . mb_substr(site('couple.name2'), 0, 1)) ?></span>
                            </p>
                        </figcaption>
                    </figure>
                </li>
            <?php endforeach; ?>
        </ol>
    </div>
</section>
