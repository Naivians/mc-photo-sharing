<?php
// Names and portraits are edited in the admin (admin-site.php → Entourage).
$groups = [
    'bridesmaids' => ['Bridesmaids', 'Bridesmaid', site('party.bridesmaids')],
    'groomsmen' => ['Groomsmen', 'Groomsman', site('party.groomsmen')],
];
// initials stand in for a missing portrait
$initials = fn($name) => mb_strtoupper(implode('', array_map(fn($w) => mb_substr($w, 0, 1), array_slice(preg_split('/\s+/u', trim($name)), 0, 2))));
?>
<section id="party" class="section party">
    <div class="wrap">
        <div class="section-head center" data-aos="fade-up">
            <p class="chapter" data-num="02"><?= e(site('party.label')) ?></p>
            <h2 class="display h-section"><?= em(site('party.heading')) ?></h2>
            <p class="lede"><?= e(site('party.lede')) ?></p>
        </div>

        <div class="honor">
            <?php foreach (site('party.honor') as $n => $p): $img = site_file($p['photo']); ?>
                <figure class="person honor__card" data-aos="fade-up" data-aos-delay="<?= $n * 150 ?>">
                    <div class="person__img">
                        <?php if ($img): ?><img src="<?= site_v($img) ?>" alt="<?= e($p['name']) ?>" loading="lazy">
                        <?php else: ?><span class="person__initials"><?= e($initials($p['name'])) ?></span><?php endif; ?>
                    </div>
                    <figcaption>
                        <div class="person__name"><?= e($p['name']) ?></div>
                        <div class="person__role"><?= e($p['role']) ?></div>
                    </figcaption>
                </figure>
            <?php endforeach; ?>
        </div>

        <div class="tabs" role="tablist" data-aos="fade-up">
            <?php $first = true; foreach ($groups as $key => [$label, , $people]): ?>
                <button class="tab <?= $first ? 'is-active' : '' ?>" role="tab" aria-selected="<?= $first ? 'true' : 'false' ?>"
                    aria-controls="grid-<?= $key ?>" data-tab="<?= $key ?>">
                    <?= $label ?><sup><?= count($people) ?></sup>
                </button>
            <?php $first = false; endforeach; ?>
        </div>

        <?php $first = true; foreach ($groups as $key => [$label, $role, $people]): ?>
            <div class="party-grid <?= $first ? 'is-active' : '' ?>" id="grid-<?= $key ?>" role="tabpanel">
                <?php foreach ($people as $p): $img = site_file($p['photo']); ?>
                    <figure class="person">
                        <div class="person__img">
                            <?php if ($img): ?><img src="<?= site_v($img) ?>" alt="<?= e($p['name']) ?>" loading="lazy" decoding="async">
                            <?php else: ?><span class="person__initials"><?= e($initials($p['name'])) ?></span><?php endif; ?>
                        </div>
                        <figcaption>
                            <div class="person__name"><?= e($p['name']) ?></div>
                            <div class="person__role"><?= $role ?></div>
                        </figcaption>
                    </figure>
                <?php endforeach; ?>
            </div>
        <?php $first = false; endforeach; ?>
    </div>
</section>
