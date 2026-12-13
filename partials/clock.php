<?php
// A leafy sprig used as a corner ornament (line art, inherits currentColor)
$sprig = '<svg viewBox="0 0 220 220" fill="none" stroke="currentColor" stroke-width="1.2" stroke-linecap="round" aria-hidden="true">
  <path d="M10 210 C 60 160, 90 120, 120 70 S 170 15, 210 8"/>
  <path d="M40 178 c -18 -6 -30 -22 -30 -40 c 18 4 30 20 30 40z"/>
  <path d="M40 178 c 6 -18 22 -28 40 -26 c -6 16 -22 26 -40 26z"/>
  <path d="M75 140 c -16 -10 -24 -28 -20 -46 c 16 8 24 26 20 46z"/>
  <path d="M75 140 c 10 -16 28 -22 44 -16 c -10 14 -28 20 -44 16z"/>
  <path d="M108 96 c -12 -12 -16 -32 -8 -48 c 12 12 16 30 8 48z"/>
  <path d="M108 96 c 14 -12 32 -14 46 -6 c -14 10 -32 12 -46 6z"/>
  <path d="M146 50 c -8 -14 -8 -32 2 -44 c 8 14 8 30 -2 44z"/>
  <path d="M146 50 c 16 -8 34 -6 46 4 c -16 6 -32 4 -46 -4z"/>
  <circle cx="186" cy="30" r="4"/><circle cx="170" cy="74" r="3"/><circle cx="60" cy="112" r="3"/>
</svg>';
?>
<section id="counter" class="section counter">
    <div class="counter__sprig counter__sprig--tl"><?= $sprig ?></div>
    <div class="counter__sprig counter__sprig--br"><?= $sprig ?></div>

    <div class="wrap">
        <div class="section-head center counter__head" data-aos="fade-up">
            <div class="ornament" aria-hidden="true">
                <span></span>
                <svg viewBox="0 0 64 32" fill="none" stroke="currentColor" stroke-width="1.4">
                    <circle cx="25" cy="18" r="11"/><circle cx="39" cy="18" r="11"/>
                    <path d="M25 7 l-3 -4 h6 z" fill="currentColor"/>
                </svg>
                <span></span>
            </div>
            <p class="counter__eyebrow" id="countdown-eyebrow"><?= e(site($isMarried ? 'counter.eyebrow_after' : 'counter.eyebrow_before')) ?></p>
            <h2 class="counter__title" id="countdown-title"><?= em(site($isMarried ? 'counter.title_after' : 'counter.title_before')) ?></h2>
        </div>

        <div class="counter__row" data-aos="fade-up" data-aos-delay="100">
            <div class="counter__cell"><div class="counter__num" id="days">0</div><div class="counter__label">Days</div></div>
            <i class="counter__heart" aria-hidden="true">♥</i>
            <div class="counter__cell"><div class="counter__num" id="hours">00</div><div class="counter__label">Hours</div></div>
            <i class="counter__heart" aria-hidden="true">♥</i>
            <div class="counter__cell"><div class="counter__num" id="minutes">00</div><div class="counter__label">Minutes</div></div>
            <i class="counter__heart" aria-hidden="true">♥</i>
            <div class="counter__cell"><div class="counter__num" id="seconds">00</div><div class="counter__label">Seconds</div></div>
        </div>

        <div class="counter__foot" data-aos="fade-up" data-aos-delay="200">
            <p id="countdown-sub"><?= e(site($isMarried ? 'counter.sub_after' : 'counter.sub_before')) ?></p>
            <p class="counter__date"><?= site_date('l') ?> &nbsp;·&nbsp; <?= e(site('couple.date_words')) ?> &nbsp;·&nbsp; <?= site_date('Y') ?></p>
        </div>
    </div>
</section>
