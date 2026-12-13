<section id="note" class="section note">
    <div class="wrap note__grid">
        <div class="note__letter" data-aos="fade-up">
            <p class="chapter" data-num="—"><?= e(site('note.label')) ?></p>
            <span class="note__quote" aria-hidden="true">“</span>
            <div class="note__body">
                <?= paras(site($isMarried ? 'note.after' : 'note.before')) ?>
            </div>
            <div class="note__sign"><span class="script"><?= e(site('note.signature')) ?></span></div>
        </div>

        <figure class="polaroid" data-aos="fade-up" data-aos-delay="150">
            <img src="<?= site_v(site('note.photo')) ?>" alt="<?= e(site('note.caption')) ?>" loading="lazy">
            <figcaption><?= e(site('note.caption')) ?></figcaption>
        </figure>
    </div>
</section>
