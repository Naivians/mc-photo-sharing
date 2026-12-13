<script src="https://unpkg.com/aos@2.3.4/dist/aos.js"></script>
<script>
(function () {
    // ---- Loader ----
    const loader = document.getElementById("loader");
    const hideLoader = () => loader && loader.classList.add("is-done");
    window.addEventListener("load", () => setTimeout(hideLoader, 600));
    setTimeout(hideLoader, 4000); // never keep guests waiting on a slow image

    // ---- Scroll animations ----
    AOS.init({ duration: 900, easing: "ease-out-cubic", once: true, offset: 60 });

    // ---- Our story: polaroids drop onto the board as they scroll into view ----
    const board = document.querySelector("[data-polaroids]");
    if (board && "IntersectionObserver" in window &&
        !matchMedia("(prefers-reduced-motion: reduce)").matches) {
        board.classList.add("anim-ready");
        const io = new IntersectionObserver(entries => entries.forEach(e => {
            if (!e.isIntersecting) return;
            e.target.classList.add("is-in");
            io.unobserve(e.target);
        }), { threshold: 0.25 });
        board.querySelectorAll(".pola").forEach(p => io.observe(p));
    }

    // ---- Countdown / married-for counter ----
    const weddingDate = <?= site_wedding_ts() * 1000 ?>;
    const afterText = <?= json_encode([
        'eyebrow' => site('counter.eyebrow_after'),
        'title' => em(site('counter.title_after')),
        'sub' => site('counter.sub_after'),
    ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>;
    const el = id => document.getElementById(id);
    const pad = n => String(n).padStart(2, "0");

    function tick() {
        let gap = weddingDate - Date.now();
        if (gap < 0) {
            gap = -gap;
            el("countdown-eyebrow").textContent = afterText.eyebrow;
            el("countdown-title").innerHTML = afterText.title;
            el("countdown-sub").textContent = afterText.sub;
        }
        const s = 1000, m = s * 60, h = m * 60, d = h * 24;
        el("days").textContent = Math.floor(gap / d).toLocaleString();
        el("hours").textContent = pad(Math.floor((gap % d) / h));
        el("minutes").textContent = pad(Math.floor((gap % h) / m));
        el("seconds").textContent = pad(Math.floor((gap % m) / s));
    }
    tick();
    setInterval(tick, 1000);

    // ---- Entourage tabs ----
    const tabs = document.querySelectorAll(".tab");
    tabs.forEach(tab => tab.addEventListener("click", () => {
        tabs.forEach(t => {
            const on = t === tab;
            t.classList.toggle("is-active", on);
            t.setAttribute("aria-selected", on);
            document.getElementById("grid-" + t.dataset.tab).classList.toggle("is-active", on);
        });
    }));
})();
</script>
