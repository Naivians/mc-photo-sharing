<footer class="mc-footer">
    <div class="wrap">
        <p class="mc-footer__names"><?= e(site('couple.name1')) ?><span>&amp;</span><?= e(site('couple.name2')) ?></p>
        <p class="mc-footer__thanks"><?= e(site('footer.thanks')) ?></p>
        <div class="mc-footer__meta">
            <span><?= site_date('m · d · Y') ?></span>
            <span><?= e(site('venue.name')) ?></span>
            <span><?= e(site('couple.place')) ?></span>
        </div>
        <div class="mc-footer__bottom">
            <span><?= e(site('footer.copyright')) ?></span>
            <a href="#home">Back to top ↑</a>
        </div>
    </div>
</footer>
