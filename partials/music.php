<!-- Site-wide wedding song: keeps playing (resumes at the same spot) across pages -->
<audio id="weddingSong" src="<?= site_v(site('couple.song')) ?>" preload="auto" loop></audio>

<button class="mc-record" id="mc-record" data-music-toggle aria-label="Play or pause our song">
    <span class="mc-record__disc"></span>
    <span class="music-icon"><i class='bx bx-play'></i></span>
</button>

<script>
(function () {
    const song = document.getElementById("weddingSong");
    const floatBtn = document.getElementById("mc-record");
    const KEY_PLAYING = "weddingSong.playing";
    const KEY_TIME = "weddingSong.time";
    const onHome = !!document.getElementById("story");

    // Opened on top of the upload page (to browse while uploading)? Then the
    // upload page's player keeps the song going, and these buttons control it.
    let host = null;
    try {
        if (window.top !== window.self && window.top.__mcUploadShell && window.top.WeddingMusic) host = window.top.WeddingMusic;
    } catch (e) { }
    if (host) {
        song.removeAttribute("src");
        song.remove();
        floatBtn.remove(); // the upload page already shows its own floating record
        const a = host.audio;
        const sync = () => {
            const icon = a.paused ? "<i class='bx bx-play'></i>" : "<i class='bx bx-pause'></i>";
            document.querySelectorAll("[data-music-toggle] .music-icon").forEach(el => el.innerHTML = icon);
            document.documentElement.classList.toggle("is-music-playing", !a.paused);
        };
        document.querySelectorAll("[data-music-toggle]").forEach(b =>
            b.addEventListener("click", () => host.toggle().catch(() => {})));
        a.addEventListener("play", sync);
        a.addEventListener("pause", sync);
        window.addEventListener("pagehide", () => {
            a.removeEventListener("play", sync);
            a.removeEventListener("pause", sync);
        });
        window.WeddingMusic = host;
        sync();
        return;
    }

    function setIcons() {
        const icon = song.paused ? "<i class='bx bx-play'></i>" : "<i class='bx bx-pause'></i>";
        // Only the icon slot changes; the spinning record is driven by the class on <html>.
        document.querySelectorAll("[data-music-toggle] .music-icon").forEach(el => el.innerHTML = icon);
        document.documentElement.classList.toggle("is-music-playing", !song.paused);
        updateFloatVisibility();
    }

    function updateFloatVisibility() {
        // Always show while the song plays or on other pages; on the home page also after scrolling down.
        const show = !song.paused || !onHome || window.scrollY > 1000;
        floatBtn.classList.toggle("show", show);
    }

    function saveTime() {
        if (!isNaN(song.currentTime)) sessionStorage.setItem(KEY_TIME, song.currentTime);
    }

    function play() {
        sessionStorage.setItem(KEY_PLAYING, "1");
        return song.play().then(setIcons);
    }

    function pause() {
        sessionStorage.setItem(KEY_PLAYING, "0");
        song.pause();
        saveTime();
        setIcons();
    }

    function toggle() {
        return song.paused ? play() : (pause(), Promise.resolve());
    }

    window.WeddingMusic = { toggle, play, pause, audio: song };

    // Every [data-music-toggle] button on the page (floating record, story record) controls the song.
    document.querySelectorAll("[data-music-toggle]").forEach(b =>
        b.addEventListener("click", () => toggle().catch(() => {})));
    song.addEventListener("play", setIcons);
    song.addEventListener("pause", setIcons);
    song.addEventListener("timeupdate", saveTime);
    window.addEventListener("pagehide", saveTime);
    window.addEventListener("scroll", updateFloatVisibility, { passive: true });

    // Resume where the previous page left off.
    const savedTime = parseFloat(sessionStorage.getItem(KEY_TIME) || "0");
    if (savedTime) {
        // Some servers don't allow jumping ahead until that part has downloaded, so keep trying.
        const covers = (ranges) => {
            for (let i = 0; i < ranges.length; i++) {
                if (ranges.start(i) <= savedTime && ranges.end(i) > savedTime) return true;
            }
            return false;
        };
        const events = ["loadedmetadata", "progress", "canplay", "canplaythrough"];
        const trySeek = () => {
            if (song.readyState < 1) return;
            if (Math.abs(song.currentTime - savedTime) < 1 || song.currentTime > savedTime) return done();
            if (covers(song.seekable) || covers(song.buffered)) {
                try { song.currentTime = savedTime; } catch (e) {}
                if (Math.abs(song.currentTime - savedTime) < 1) done();
            }
        };
        const done = () => events.forEach(t => song.removeEventListener(t, trySeek));
        events.forEach(t => song.addEventListener(t, trySeek));
        trySeek();
    }

    if (sessionStorage.getItem(KEY_PLAYING) === "1") {
        song.play().catch(() => {
            // Browser blocked autoplay: start on the visitor's first tap/click/key.
            const resume = (e) => {
                if (e.target.closest && e.target.closest("[data-music-toggle]")) return cleanup();
                song.play().catch(() => {});
                cleanup();
            };
            const cleanup = () => ["pointerdown", "keydown", "touchstart"].forEach(t => document.removeEventListener(t, resume, true));
            ["pointerdown", "keydown", "touchstart"].forEach(t => document.addEventListener(t, resume, true));
        });
    }

    setIcons();
})();
</script>
