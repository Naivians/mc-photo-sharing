<?php
require "db.php";
require_once __DIR__ . '/site-content.php'; // editable text (admin-site.php)
$uploadBtn = isset(getDisableUploadBtn()['isEnable']) && getDisableUploadBtn()['isEnable'] == "0" ? "disabled" : 'enable';

// Size of each upload piece: stays under this server's upload limits
function iniBytes($v)
{
    $v = trim((string) $v);
    $n = (float) $v;
    switch (strtolower(substr($v, -1))) {
        case 'g': $n *= 1024;
        case 'm': $n *= 1024;
        case 'k': $n *= 1024;
    }
    return (int) $n;
}
$limits = array_filter([iniBytes(ini_get('upload_max_filesize')), iniBytes(ini_get('post_max_size'))]);
$chunkSize = (int) max(256 * 1024, min(8 * 1024 * 1024, ($limits ? min($limits) : 2 * 1024 * 1024) - 64 * 1024));
?>

<!DOCTYPE html>
<html lang="en">


<?php include "./partials/headers.php"; ?>
<script>
    tailwind.config = {
        theme: {
            extend: {
                colors: {
                    ocean: {
                        50: '#f0f9ff',
                        100: '#e0f2fe',
                        200: '#bae6fd',
                        300: '#7dd3fc',
                        400: '#38bdf8',
                        500: '#0ea5e9',
                        600: '#0284c7',
                        700: '#0369a1',
                        800: '#075985',
                        900: '#0c4a6e',
                        950: '#082f49',
                    },
                    pearl: '#fdfbf7',
                },
                fontFamily: {
                    serif: ['"Cormorant Garamond"', 'serif'],
                    sans: ['"Montserrat"', 'sans-serif'],
                },
                animation: {
                    'float': 'float 6s ease-in-out infinite',
                    'fade-in-up': 'fadeInUp 1s ease-out forwards',
                    'spin-slow': 'spin 12s linear infinite',
                },
                keyframes: {
                    float: {
                        '0%, 100%': { transform: 'translateY(0)' },
                        '50%': { transform: 'translateY(-20px)' },
                    },
                    fadeInUp: {
                        '0%': { opacity: '0', transform: 'translateY(40px)' },
                        '100%': { opacity: '1', transform: 'translateY(0)' },
                    }
                }
            }
        }
    }
</script>


<body class="mc-uploader">
    <div class="bg-animation">
        <div class="floating-circle circle-1"></div>
        <div class="floating-circle circle-2"></div>
        <div class="floating-circle circle-3"></div>
    </div>

    <?php include "./partials/loader.php"; ?>
    <input type="hidden" id="uploadButtonAction" value="<?= $uploadBtn ?>">



    <?php include "./partials/nav.php"; ?>

    <main class="container pt-12">

        <header class="up-head">
            <p class="chapter" data-num="—"><?= e(site_couple()) ?> · <?= site_date('m.d.Y') ?></p>
            <h1 class="display"><?= em(site('uploader.heading')) ?></h1>
            <p class="lede"><?= e(site('uploader.lede')) ?></p>
        </header>

        <section class="upload-section">
            <div class="upload-area" id="uploadArea">
                <?php
                if (isset($uploadBtn) && $uploadBtn == "enable") {
                    ?>
                    <div class="upload-icon">
                        <svg viewBox="0 0 24 24">
                            <path
                                d="M19.35 10.04C18.67 6.59 15.64 4 12 4 9.11 4 6.6 5.64 5.35 8.04 2.34 8.36 0 10.91 0 14c0 3.31 2.69 6 6 6h13c2.76 0 5-2.24 5-5 0-2.64-2.05-4.78-4.65-4.96zM14 13v4h-4v-4H7l5-5 5 5h-3z" />
                        </svg>
                    </div>
                    <div class="upload-text">
                        <h3>Share Your Moments</h3>
                        <p>upload photos and videos here, or click to browse</p>
                    </div>
                    <button class="upload-btn" id="uploadBtn">Select Files</button>
                    <p class="hide" id="uploading">Uploading your memories…</p>
                    <input type="file" class="file-input" id="fileInput" multiple accept="image/*,video/*">
                    <button class="upload-btn" id="uploadBtnMobile">
                        <span>Upload</span>
                    </button>
                    <?php
                } else {
                    ?>
                    <h1 class="text-xl font-semibold text-center">
                        <?= e(site('uploader.closed')) ?>
                    </h1>
                    <?php
                }
                ?>
            </div>
            <div class="up-queue" id="uploadQueue" aria-live="polite"></div>

            <!-- Shown after a guest uploads: their files wait for approval -->
            <div class="up-thanks" id="upThanks" role="status" hidden>
                <span class="up-thanks__icon" aria-hidden="true">&#9825;</span>
                <div class="up-thanks__text">
                    <b id="upThanksTitle">Thank you for sharing!</b>
                    <p id="upThanksBody">Your photos were received. <?= e(site('uploader.thanks')) ?></p>
                </div>
                <button class="up-thanks__close" id="upThanksClose" type="button" aria-label="Close message">&times;</button>
            </div>
        </section>


        <section class="gallery-section">
            <div class="section-header">
                <h2 class="section-title" id="section-title">Wedding Gallery</h2>
                <div class="filter-tabs">
                    <button class="filter-tab active" data-filter="all">All</button>
                    <button class="filter-tab" data-filter="photo">Photos</button>
                    <button class="filter-tab" data-filter="video">Videos</button>
                </div>
            </div>

            <div class="loading-spinner" id="loadingSpinner"></div>

            <div class="empty-state" id="emptyState">
                <svg class="empty-icon" viewBox="0 0 24 24" fill="currentColor">
                    <path
                        d="M21 19V5c0-1.1-.9-2-2-2H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2zM8.5 13.5l2.5 3.01L14.5 12l4.5 6H5l3.5-4.5z" />
                </svg>
                <h3>No memories shared yet</h3>
                <p>Be the first to upload a photo or video!</p>
            </div>

            <div class="gallery-grid" id="galleryGrid"></div>
        </section>
    </main>

    <div class="toast" id="toast">
        <div class="toast-icon">✓</div>
        <span id="toastMessage">Upload successful!</span>
    </div>

    <!-- Browse the site without leaving this page, so uploads keep running -->
    <div class="browse-view" id="browseView" hidden>
        <iframe id="browseFrame" title="Marvin &amp; Cherry"></iframe>
    </div>

    <button type="button" class="up-dock" id="upDock" hidden aria-live="polite">
        <span class="up-dock__ring"><svg viewBox="0 0 36 36"><circle cx="18" cy="18" r="15.5" class="bg"/><circle cx="18" cy="18" r="15.5" class="fg" id="upDockArc"/></svg><i class="bx bx-cloud-upload" id="upDockIcon"></i></span>
        <span class="up-dock__text"><b id="upDockTitle">Uploading</b><small id="upDockSub">Tap to see your uploads</small></span>
    </button>

    <div class="lightbox" id="lightbox">
        <div class="button-group">
            <button class="downloadBtn" id="light-nav-close-desktop"><i class="bx bx-x"></i></button>
            <button class="" id="downloadBtn" onclick="downloadPhoto()"><i class="bx bx-arrow-to-bottom">
                </i></button>
        </div>

        <button class="lightbox-nav lightbox-prev" id="lightboxPrev">‹</button>
        <button class="lightbox-nav" id="light-nav-close"><i class="bx bx-x"></i></button>
        <button class="lightbox-nav lightbox-next" id="lightboxNext">›</button>
        <div class="lightbox-content">
            <button class="lightbox-close" id="lightboxClose">&times;</button>
            <div id="lightboxMedia"></div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="./assets/main.js"></script>
    <script>


        const SCRIPT_URL = "uploads.php";
        const CHUNK_SIZE = <?= $chunkSize ?>; // bytes per upload piece
        const VIDEO_OPTIMIZE_MIN = 20 * 1024 * 1024; // shrink videos bigger than this
        const VIDEO_MAX_SIDE = 720; // short side of an optimised video, in pixels
        const GALLERY_URL = "gallery.php";

        const uploadArea = document.getElementById('uploadArea');
        const uploading = document.getElementById('uploading');
        const uploadSection = document.querySelector('.upload-section');
        const backHome = document.getElementById('back-to-home');
        const fileInput = document.getElementById('fileInput');
        const uploadBtn = document.getElementById('uploadBtn');
        const sectionTitle = document.getElementById('section-title');
        const uploadBtnMobile = document.getElementById('uploadBtnMobile');
        const galleryGrid = document.getElementById('galleryGrid');
        const toast = document.getElementById('toast');
        const toastMessage = document.getElementById('toastMessage');
        const lightbox = document.getElementById('lightbox');
        const lightboxMedia = document.getElementById('lightboxMedia');
        const lightboxPrev = document.getElementById('lightboxPrev');
        const lightboxNext = document.getElementById('lightboxNext');
        const lightboxClose = document.getElementById('light-nav-close');
        const lightboxCloseDesktop = document.getElementById('light-nav-close-desktop');
        const filterTabs = document.querySelectorAll('.filter-tab');
        const uploadButtonAction = document.getElementById('uploadButtonAction').value;

        let currentFilter = 'all';
        let currentLightboxIndex = 0;
        let galleryItems = [];



        document.getElementById("lightboxNext").onclick = showNext;
        document.getElementById("lightboxPrev").onclick = showPrev;

        if (uploadButtonAction == "enable") {
            uploadBtn.addEventListener('click', () => fileInput.click());
            uploadBtnMobile.addEventListener('click', () => fileInput.click());
        }


        if (uploadButtonAction == "enable") {

            window.addEventListener("scroll", function () {
                if (window.scrollY > 500) {
                    uploadBtnMobile.classList.add("show");
                    sectionTitle.style.display = "none";

                } else {
                    uploadBtnMobile.classList.remove("show");
                    sectionTitle.style.display = "block";
                }
            });
        }
        window.addEventListener("scroll", function () {
            if (window.scrollY > 700) {
                sectionTitle.style.display = "none";
            } else {
                sectionTitle.style.display = "block";
            }
        });

        if (uploadButtonAction == "enable") {
            fileInput.addEventListener('change', e => {
                processFiles(Array.from(e.target.files));
            });

            
        }


        function sharePhoto() {

            const file = lightbox.dataset.id;

            const url = window.location.origin + "/uploads/" + encodeURIComponent(file);

            if (navigator.share) {

                navigator.share({
                    title: "Wedding Photo",
                    text: "Check out this photo from the wedding!",
                    url: url
                }).catch(err => console.log(err));

            } else {

                navigator.clipboard.writeText(url);
                alert("Link copied to clipboard!");

            }

        }

        function downloadPhoto() {

            const file = lightbox.dataset.id;

            window.location.href = "download.php?file=" + encodeURIComponent(file);

        }

        async function compressImage(file) {

            if (!file.type.startsWith("image/")) return file;

            return new Promise(resolve => {

                const img = new Image();
                const reader = new FileReader();

                reader.onload = e => {
                    img.src = e.target.result;
                };

                img.onload = () => {

                    const canvas = document.createElement("canvas");

                    const maxWidth = 1600;

                    let width = img.width;
                    let height = img.height;

                    if (width > maxWidth) {
                        height = height * (maxWidth / width);
                        width = maxWidth;
                    }

                    canvas.width = width;
                    canvas.height = height;

                    const ctx = canvas.getContext("2d");
                    ctx.drawImage(img, 0, 0, width, height);

                    canvas.toBlob(blob => {
                        if (!blob || blob.size >= file.size) return resolve(file);
                        resolve(new File([blob], file.name.replace(/\.[^.]+$/, "") + ".jpg", {
                            type: "image/jpeg"
                        }));
                    }, "image/jpeg", 0.8);

                };

                img.onerror = () => resolve(file); // e.g. HEIC: send the original
                reader.onerror = () => resolve(file);
                reader.readAsDataURL(file);

            });

        }

        // ---- Upload queue: one row with its own progress bar per file ----
        const uploadQueue = document.getElementById("uploadQueue");
        const MAX_PARALLEL = 3;
        let activeUploads = 0;

        function formatSize(bytes) {
            if (bytes < 1024 * 1024) return Math.max(1, Math.round(bytes / 1024)) + " KB";
            return (bytes / (1024 * 1024)).toFixed(1) + " MB";
        }

        function createQueueRow(file) {
            const row = document.createElement("div");
            row.className = "uq-row is-waiting";
            const isVideo = file.type.startsWith("video/");
            const thumbUrl = URL.createObjectURL(file);
            row.innerHTML = `
                <div class="uq-thumb">${isVideo
                    ? `<video src="${thumbUrl}#t=0.5" muted preload="metadata"></video><i class="bx bx-play"></i>`
                    : `<img src="${thumbUrl}" alt="">`}</div>
                <div class="uq-body">
                    <div class="uq-top">
                        <span class="uq-name"></span>
                        <span class="uq-pct">Waiting</span>
                    </div>
                    <div class="uq-bar"><div class="uq-fill"></div></div>
                    <div class="uq-meta"><span class="uq-size"></span><span class="uq-status"></span></div>
                </div>
                <button type="button" class="uq-retry" hidden>Retry</button>`;
            row.querySelector(".uq-name").textContent = file.name;
            row.querySelector(".uq-size").textContent = formatSize(file.size);
            uploadQueue.appendChild(row);
            uploadQueue.classList.add("show");
            return row;
        }

        function setRow(row, state, pct, label) {
            row.className = "uq-row is-" + state;
            if (pct !== null) row.querySelector(".uq-fill").style.width = pct + "%";
            row.querySelector(".uq-pct").textContent = label;
            if (pct !== null) row.dataset.pct = pct;
            updateDock();
        }

        async function uploadOne(file, row) {
            try {
                setRow(row, "preparing", 0, "Preparing…");
                let ready = file;
                if (file.type.startsWith("image/")) {
                    ready = await compressImage(file);
                } else if (file.size > VIDEO_OPTIMIZE_MIN) {
                    ready = await optimizeVideo(file, p => {
                        setRow(row, "optimizing", Math.round(p * 100), "Optimizing " + Math.round(p * 100) + "%");
                    });
                    if (ready !== file) {
                        row.querySelector(".uq-size").textContent = formatSize(file.size) + " → " + formatSize(ready.size);
                    }
                }
                setRow(row, "uploading", 0, "0%");
                await uploadFile(ready, p => {
                    const pct = Math.round(p * 100);
                    // The last bit is the server saving the file
                    setRow(row, "uploading", pct, pct >= 100 ? "Saving…" : pct + "%");
                });
                setRow(row, "done", 100, "Uploaded ✓");
                doneCount++;
                setTimeout(() => removeRow(row), 2500); // each finished row clears itself
                row.querySelector(".uq-retry").hidden = true;
                return true;
            } catch (err) {
                console.error(err);
                setRow(row, "failed", null, "Failed");
                const retry = row.querySelector(".uq-retry");
                retry.hidden = false;
                retry.onclick = () => {
                    retry.hidden = true;
                    runQueue([{ file, row }]).then(results => {
                        if (results[0]) { showToast("Upload received ✅"); showThanks(1); }
                    });
                };
                return false;
            }
        }

        // Run jobs a few at a time so each bar moves steadily
        async function runQueue(jobs) {
            const results = new Array(jobs.length);
            let next = 0;
            async function worker() {
                while (next < jobs.length) {
                    const i = next++;
                    activeUploads++;
                    results[i] = await uploadOne(jobs[i].file, jobs[i].row);
                    activeUploads--;
                }
            }
            await Promise.all(Array.from({ length: Math.min(MAX_PARALLEL, jobs.length) }, worker));
            return results;
        }

        async function processFiles(files) {
            const validFiles = getValidFiles(files);
            fileInput.value = ""; // allow picking the same files again

            if (!validFiles.length) {
                showToast("Only images or videos allowed");
                return;
            }

            // A fresh start (nothing still going): count finished uploads from zero
            if (!isUploading()) doneCount = 0;

            const jobs = validFiles.map(file => ({ file, row: createQueueRow(file) }));
            startUploadUI();

            const results = await runQueue(jobs);
            const ok = results.filter(Boolean).length;
            const failed = results.length - ok;

            if (!activeUploads) endUploadUI();
            if (failed === 0) showToast(ok === 1 ? "Upload received ✅" : `All ${ok} uploads received ✅`);
            else showToast(`${ok} uploaded, ${failed} failed. Tap Retry to try again.`);

            if (ok) showThanks(ok);
        }

        // ---- "Thank you" note: uploads only appear after the couple approves them ----
        let thanksTotal = 0;
        function showThanks(n) {
            thanksTotal += n;
            const box = document.getElementById("upThanks");
            const what = thanksTotal === 1 ? "Your upload was" : `Your ${thanksTotal} uploads were`;
            document.getElementById("upThanksBody").textContent =
                `${what} received. ` + <?= json_encode(site('uploader.thanks'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>;
            box.hidden = false;
            box.classList.remove("is-in");
            void box.offsetWidth;
            box.classList.add("is-in");
        }
        document.getElementById("upThanksClose").addEventListener("click", () => {
            document.getElementById("upThanks").hidden = true;
            thanksTotal = 0;
        });

        let doneCount = 0; // finished uploads whose rows are already cleared

        function removeRow(row) {
            if (!row.isConnected || !row.classList.contains("is-done")) return;
            row.classList.add("is-leaving");
            setTimeout(() => {
                row.remove();
                if (!uploadQueue.children.length) uploadQueue.classList.remove("show");
                updateDock();
            }, 400);
        }

        function getValidFiles(files) {
            return files.filter(f =>
                f.type.startsWith('image/') || f.type.startsWith('video/')
            );
        }

        function startUploadUI() {
            uploading.classList.remove("hide");
        }

        function endUploadUI() {
            uploading.classList.add("hide");
        }

        // ---- Video optimisation, done in the guest's browser before upload ----
        // Re-encodes to H.264 MP4 with the short side at most 720px, using the
        // browser's own video encoder (WebCodecs) through Mediabunny. If the
        // browser can't do it, or it wouldn't save space, the original is sent.
        let mediabunny = null;
        let optimizeChain = Promise.resolve(); // one video at a time: encoding is heavy

        function optimizeVideo(file, onProgress) {
            const run = optimizeChain.then(() => optimizeVideoNow(file, onProgress));
            optimizeChain = run.catch(() => { });
            return run;
        }

        async function optimizeVideoNow(file, onProgress) {
            if (!("VideoEncoder" in window) || !("VideoDecoder" in window)) return file;
            try {
                mediabunny = mediabunny || await import("./assets/vendor/mediabunny.min.mjs");
                const MB = mediabunny;
                const input = new MB.Input({ source: new MB.BlobSource(file), formats: MB.ALL_FORMATS });
                const track = await input.getPrimaryVideoTrack();
                if (!track) return file;

                const w = await track.getDisplayWidth();
                const h = await track.getDisplayHeight();
                const scale = Math.min(1, VIDEO_MAX_SIDE / Math.min(w, h));
                const even = n => Math.max(2, Math.round(n / 2) * 2);

                const output = new MB.Output({
                    format: new MB.Mp4OutputFormat({ fastStart: "in-memory" }),
                    target: new MB.BufferTarget(),
                });
                const conversion = await MB.Conversion.init({
                    input, output, showWarnings: false,
                    video: {
                        width: even(w * scale), height: even(h * scale), fit: "contain",
                        codec: "avc", quality: MB.QUALITY_MEDIUM, forceTranscode: true,
                    },
                    // audio: copied as-is when it fits in MP4, otherwise re-encoded
                });
                // Never drop the sound or picture to save space
                if (!conversion.isValid || conversion.discardedTracks.length) return file;

                conversion.onProgress = p => onProgress(p);
                await conversion.execute();

                const buf = output.target.buffer;
                if (!buf || buf.byteLength > file.size * 0.9) return file;
                const name = file.name.replace(/\.[^.]+$/, "") + ".mp4";
                return new File([buf], name, { type: "video/mp4" });
            } catch (err) {
                console.warn("Video optimisation skipped:", err);
                return file;
            }
        }

        // ---- Upload in pieces so big files get past the server's size limit ----
        function newUploadId() {
            if (window.crypto && crypto.randomUUID) return crypto.randomUUID().replace(/-/g, "");
            return Date.now().toString(36) + Math.random().toString(36).slice(2, 12);
        }

        function sendPiece(form, onProgress) {
            return new Promise((resolve, reject) => {
                const xhr = new XMLHttpRequest();
                xhr.open("POST", SCRIPT_URL);
                xhr.upload.addEventListener("progress", e => {
                    if (e.lengthComputable) onProgress(e.loaded);
                });
                xhr.onload = () => {
                    let res = null;
                    try { res = JSON.parse(xhr.responseText); } catch (e) { }
                    if (xhr.status >= 200 && xhr.status < 300 && res && !res.error) resolve(res);
                    else reject(new Error(res && res.error ? res.error : "Upload failed (" + xhr.status + ")"));
                };
                xhr.onerror = () => reject(new Error("Network error"));
                xhr.send(form);
            });
        }

        async function uploadFile(file, onProgress) {
            const uploadId = newUploadId();
            const total = Math.max(1, Math.ceil(file.size / CHUNK_SIZE));
            let result = null;

            for (let i = 0; i < total; i++) {
                const start = i * CHUNK_SIZE;
                const piece = file.slice(start, Math.min(file.size, start + CHUNK_SIZE), file.type);

                // A shaky connection gets a few more tries per piece
                for (let attempt = 1; ; attempt++) {
                    const form = new FormData();
                    form.append("uploadId", uploadId);
                    form.append("chunkIndex", i);
                    form.append("totalChunks", total);
                    form.append("offset", start);
                    form.append("photo", piece, file.name);
                    try {
                        result = await sendPiece(form, loaded => onProgress(Math.min(1, (start + loaded) / file.size)));
                        break;
                    } catch (err) {
                        if (attempt >= 4 || /closed|Only photos|too large/.test(err.message)) throw err;
                        await new Promise(r => setTimeout(r, 1000 * attempt));
                    }
                }
            }
            onProgress(1);
            return result;
        }

        async function loadGallery() {

            galleryGrid.innerHTML = "";

            try {

                const res = await fetch("gallery.php");
                const files = await res.json();


                document.getElementById("loadingSpinner").style.display = "none";

                if (files.length === 0) {

                    document.getElementById("emptyState").classList.add("show");
                    return;

                }

                document.getElementById("emptyState").classList.remove("show");

                files.forEach((file, i) => { // already newest first (gallery.php)

                    const item = document.createElement("div");
                    item.className = "gallery-item";
                    item.dataset.id = file.id;

                    const url = file.url;
                    const isVideo = file.type.startsWith("video/");
                    if (isVideo) {

                        item.dataset.type = "video";
                        item.dataset.video = "true";
                        item.dataset.src = url;

                        // no src yet: the video is fetched only when its tile is on screen
                        item.innerHTML = `
                        <video data-lazy-src="${url}#t=0.5" muted preload="none" playsinline></video>
                        <div class="play-icon">
                        <svg viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                        </div>
                        `;

                    } else {

                        item.dataset.type = "photo";
                        item.dataset.src = url; // the full photo, for the lightbox only
                        // Tiles show a small WebP copy, picked to fit the tile; nothing is
                        // fetched until the tile is on screen (see watchMedia).
                        const big = i % 12 === 0; // the 2x2 feature tiles in the collage
                        const sizes = big ? "(max-width: 560px) 100vw, (max-width: 900px) 67vw, 50vw"
                                          : "(max-width: 560px) 50vw, (max-width: 900px) 34vw, 25vw";
                        item.innerHTML = file.thumb
                            ? `<img data-lazy-src="${file.thumb}" data-lazy-srcset="${file.thumb} 480w, ${file.thumb2x} 960w" sizes="${sizes}" alt="" decoding="async">`
                            : `<img data-lazy-src="${url}" alt="" decoding="async">`;
                        const img = item.querySelector("img");
                        img.addEventListener("load", () => item.classList.add("is-loaded"), { once: true });
                        // An unreadable file would leave an empty hole in the collage: drop it
                        img.addEventListener("error", () => { item.remove(); updateGalleryItems(); }, { once: true });

                    }

                    galleryGrid.appendChild(item);

                });

                updateGalleryItems();
                applyFilter(currentFilter);
                watchTiles();
                watchMedia();

            } catch (err) {
                showToast("Be the first to upload a photo or video!");
            }

        }

        filterTabs.forEach(tab => {

            tab.addEventListener("click", () => {

                filterTabs.forEach(t => t.classList.remove("active"));

                tab.classList.add("active");

                currentFilter = tab.dataset.filter;

                applyFilter(currentFilter);

            });

        });

        // ---- Tile entrance: tiles rise in as they scroll into view ----
        const animateTiles = "IntersectionObserver" in window &&
            !matchMedia("(prefers-reduced-motion: reduce)").matches;
        let tileObserver = null;

        function revealTile(item, delay) {
            item.style.setProperty("--d", delay + "ms");
            item.classList.remove("is-in");
            void item.offsetWidth; // restart the animation
            item.classList.add("is-in");
        }

        // ---- Load a tile's picture/video only when the tile is on screen ----
        let mediaObserver = null;
        function loadMedia(el) {
            if (el.dataset.lazySrcset) el.srcset = el.dataset.lazySrcset;
            if (el.dataset.lazySrc) el.src = el.dataset.lazySrc;
            if (el.tagName === "VIDEO") el.preload = "metadata";
            delete el.dataset.lazySrc;
            delete el.dataset.lazySrcset;
        }
        function watchMedia() {
            const pending = galleryGrid.querySelectorAll("[data-lazy-src]");
            if (!("IntersectionObserver" in window)) { pending.forEach(loadMedia); return; }
            if (mediaObserver) mediaObserver.disconnect();
            // a small margin so a tile is ready the moment it scrolls in
            mediaObserver = new IntersectionObserver(entries => entries.forEach(e => {
                if (!e.isIntersecting) return;
                loadMedia(e.target);
                mediaObserver.unobserve(e.target);
            }), { rootMargin: "150px 0px" });
            pending.forEach(el => mediaObserver.observe(el));
        }

        function watchTiles() {
            if (!animateTiles) return;
            galleryGrid.classList.add("anim-ready");
            if (tileObserver) tileObserver.disconnect();
            tileObserver = new IntersectionObserver(entries => {
                // stagger the tiles that arrive together
                entries.filter(e => e.isIntersecting).forEach((e, n) => {
                    revealTile(e.target, Math.min(n, 8) * 70);
                    tileObserver.unobserve(e.target);
                });
            }, { rootMargin: "0px 0px -8% 0px" });
            galleryGrid.querySelectorAll(".gallery-item:not(.is-in)").forEach(i => tileObserver.observe(i));
        }

        function applyFilter(filter) {

            const items = document.querySelectorAll(".gallery-item");
            let n = 0;

            items.forEach(item => {

                if (filter === "all" || item.dataset.type === filter) {

                    item.style.display = "block";
                    // tiles already revealed reshuffle in with a quick stagger
                    if (animateTiles && item.classList.contains("is-in")) revealTile(item, Math.min(n++, 12) * 40);

                } else {

                    item.style.display = "none";

                }

            });

        }

        function updateGalleryItems() {

            galleryItems = Array.from(document.querySelectorAll(".gallery-item"));

            galleryItems.forEach((item, index) => {
                item.onclick = () => openLightbox(index);
            });

        }

        function openLightbox(index) {

            currentLightboxIndex = index;
            const item = galleryItems[index];
            const dbid = item.dataset.id;


            lightbox.dataset.id = dbid;

            const isVideo = item.dataset.video === "true";
            const src = item.dataset.src || item.querySelector("img").src;

            lightboxMedia.innerHTML = "";

            if (isVideo) {

                const video = document.createElement("video");
                video.src = src;
                video.controls = true;
                video.autoplay = true;

                lightboxMedia.appendChild(video);

            } else {

                const img = document.createElement("img");
                img.src = src;

                lightboxMedia.appendChild(img);

            }

            lightbox.classList.add("active");
            document.body.style.overflow = "hidden";

        }

        function closeLightbox() {

            lightbox.classList.remove("active");
            document.body.style.overflow = "";
            lightboxMedia.innerHTML = "";

        }

        lightboxClose.addEventListener("click", closeLightbox);
        lightboxCloseDesktop.addEventListener("click", closeLightbox);



        function showToast(message) {

            toastMessage.textContent = message;

            toast.classList.add("show");

            setTimeout(() => {

                toast.classList.remove("show");

            }, 3000);

        }



        function showNext() {

            currentLightboxIndex++;

            if (currentLightboxIndex >= galleryItems.length) {
                currentLightboxIndex = 0;
            }

            openLightbox(currentLightboxIndex);

        }

        function showPrev() {

            currentLightboxIndex--;

            if (currentLightboxIndex < 0) {
                currentLightboxIndex = galleryItems.length - 1;
            }

            openLightbox(currentLightboxIndex);

        }

        // ---- Swipe / drag between photos ----
        (function () {
            const stage = lightbox.querySelector(".lightbox-content");
            const counter = document.createElement("div");
            counter.className = "lightbox-counter";
            lightbox.appendChild(counter);

            // Only step through photos the current filter shows
            const visibleIndexes = () => galleryItems
                .map((item, i) => item.style.display === "none" ? -1 : i)
                .filter(i => i >= 0);

            function updateCounter() {
                const list = visibleIndexes();
                const pos = list.indexOf(currentLightboxIndex);
                counter.textContent = list.length ? `${pos + 1} / ${list.length}` : "";
            }

            function step(dir) {
                const list = visibleIndexes();
                if (!list.length) return;
                const pos = list.indexOf(currentLightboxIndex);
                const next = list[(pos + dir + list.length) % list.length];
                openLightbox(next);
            }

            // Slide the current photo out, swap, slide the new one in
            function slideTo(dir) {
                stage.style.transition = "transform .22s ease, opacity .22s ease";
                stage.style.transform = `translateX(${dir > 0 ? -110 : 110}%)`;
                stage.style.opacity = "0";
                setTimeout(() => {
                    step(dir);
                    stage.style.transition = "none";
                    stage.style.transform = `translateX(${dir > 0 ? 110 : -110}%)`;
                    void stage.offsetWidth; // apply the off-screen start position before animating in
                    stage.style.transition = "transform .28s cubic-bezier(.22,1,.36,1), opacity .28s ease";
                    stage.style.transform = "translateX(0)";
                    stage.style.opacity = "1";
                }, 220);
            }

            // Buttons and arrow keys use the same slide animation
            lightboxNext.onclick = e => { e.stopPropagation(); slideTo(1); };
            lightboxPrev.onclick = e => { e.stopPropagation(); slideTo(-1); };
            document.addEventListener("keydown", e => {
                if (!lightbox.classList.contains("active")) return;
                if (e.key === "ArrowRight") slideTo(1);
                else if (e.key === "ArrowLeft") slideTo(-1);
                else if (e.key === "Escape") closeLightbox();
            });

            // Finger or mouse drag
            let startX = 0, startY = 0, dx = 0, dragging = false, decided = false, horizontal = false;

            stage.addEventListener("pointerdown", e => {
                if (e.pointerType === "mouse" && e.button !== 0) return;
                // Leave the video's own control bar alone
                if (e.target.tagName === "VIDEO") {
                    const r = e.target.getBoundingClientRect();
                    if (e.clientY > r.bottom - 60) return;
                }
                dragging = true; decided = false; horizontal = false;
                startX = e.clientX; startY = e.clientY; dx = 0;
                stage.style.transition = "none";
            });

            window.addEventListener("pointermove", e => {
                if (!dragging) return;
                dx = e.clientX - startX;
                const dy = e.clientY - startY;
                if (!decided && (Math.abs(dx) > 8 || Math.abs(dy) > 8)) {
                    decided = true;
                    horizontal = Math.abs(dx) > Math.abs(dy);
                }
                if (horizontal) {
                    e.preventDefault();
                    stage.style.transform = `translateX(${dx}px) rotate(${dx / 60}deg)`;
                    stage.style.opacity = String(1 - Math.min(Math.abs(dx) / 600, 0.4));
                }
            }, { passive: false });

            let lastDragEnd = 0;
            function endDrag() {
                if (!dragging) return;
                dragging = false;
                if (horizontal) lastDragEnd = Date.now();
                if (horizontal && Math.abs(dx) > Math.min(90, window.innerWidth * 0.18)) {
                    slideTo(dx < 0 ? 1 : -1);
                } else {
                    stage.style.transition = "transform .3s cubic-bezier(.22,1,.36,1), opacity .3s ease";
                    stage.style.transform = "translateX(0)";
                    stage.style.opacity = "1";
                }
            }
            window.addEventListener("pointerup", endDrag);
            window.addEventListener("pointercancel", endDrag);

            // Tap the dark area around the photo to close (but not right after a swipe)
            lightbox.addEventListener("click", e => {
                if (e.target === lightbox && Date.now() - lastDragEnd > 300) closeLightbox();
            });

            // Stop the browser from dragging the image file itself
            stage.addEventListener("dragstart", e => e.preventDefault());

            // Keep the counter in step whenever a photo opens
            const baseOpen = openLightbox;
            openLightbox = function (index) {
                baseOpen(index);
                stage.style.transform = "translateX(0)";
                stage.style.opacity = "1";
                updateCounter();
            };
            updateGalleryItems();
        })();

        // ---- Keep uploading while the guest browses the rest of the site ----
        // While anything is still uploading, links to other pages open on top of
        // this page (in a full-screen frame) instead of replacing it, so the
        // upload keeps going. A floating pill shows progress; tap it to come back.
        window.__mcUploadShell = true;
        const shellTitle = document.title;
        const browseView = document.getElementById("browseView");
        const browseFrame = document.getElementById("browseFrame");
        const upDock = document.getElementById("upDock");
        const upDockArc = document.getElementById("upDockArc");
        const upDockIcon = document.getElementById("upDockIcon");
        const upDockTitle = document.getElementById("upDockTitle");
        const upDockSub = document.getElementById("upDockSub");
        const ARC = 2 * Math.PI * 15.5;

        function queueStats() {
            const rows = Array.from(uploadQueue.querySelectorAll(".uq-row"));
            const pending = rows.filter(r => !/is-(done|failed)/.test(r.className));
            const failed = rows.filter(r => r.classList.contains("is-failed")).length;
            const optimizing = pending.find(r => r.classList.contains("is-optimizing"));
            const finished = doneCount; // includes rows already cleared away
            const counted = finished + pending.length;
            const pct = counted
                ? (finished * 100 + pending.reduce((sum, r) => sum + (+r.dataset.pct || 0), 0)) / counted
                : 0;
            return { total: finished + rows.filter(r => !r.classList.contains("is-done")).length, pending: pending.length, failed, optimizing, pct };
        }

        function isUploading() { return queueStats().pending > 0; }

        function updateDock() {
            const st = queueStats();
            const browsing = !browseView.hidden;
            upDock.hidden = !browsing || st.total === 0;
            upDock.className = "up-dock" + (st.pending ? "" : st.failed ? " is-failed" : " is-done");
            upDockArc.style.strokeDasharray = ARC;
            upDockArc.style.strokeDashoffset = ARC * (1 - (st.pending ? st.pct : 100) / 100);

            if (st.pending) {
                upDockIcon.className = "bx bx-cloud-upload";
                upDockTitle.textContent = st.optimizing
                    ? "Optimizing video · " + (st.optimizing.dataset.pct || 0) + "%"
                    : "Uploading · " + Math.round(st.pct) + "%";
                upDockSub.textContent = st.pending === 1 ? "1 file left · tap to see" : st.pending + " files left · tap to see";
            } else if (st.failed) {
                upDockIcon.className = "bx bx-error";
                upDockTitle.textContent = st.failed === 1 ? "1 upload failed" : st.failed + " uploads failed";
                upDockSub.textContent = "Tap to retry";
            } else {
                upDockIcon.className = "bx bx-check";
                upDockTitle.textContent = "All uploaded";
                upDockSub.textContent = "Shown once approved";
            }
        }

        const isUploaderUrl = url => /\/uploader\.php$/i.test(url.pathname) || url.pathname === location.pathname;

        function openBrowse(url) {
            if (browseView.hidden) {
                browseView.hidden = false;
                document.body.classList.add("is-browsing");
                history.pushState({ mcBrowse: true }, "");
            }
            browseFrame.src = url;
            updateDock();
        }

        function closeBrowse(fromHistory) {
            if (browseView.hidden) return;
            browseView.hidden = true;
            document.body.classList.remove("is-browsing");
            browseFrame.src = "about:blank";
            updateDock();
            if (!fromHistory && history.state && history.state.mcBrowse) history.back();
            document.title = shellTitle;
            if (uploadQueue.children.length) {
                uploadQueue.scrollIntoView({ behavior: "smooth", block: "center" });
            }
        }

        // Which link clicks to catch
        function linkTarget(e) {
            if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return null;
            const a = e.target.closest && e.target.closest("a[href]");
            if (!a || a.target === "_blank" || a.hasAttribute("download")) return null;
            const url = new URL(a.getAttribute("href"), a.baseURI);
            if (url.origin !== location.origin) return null;
            return url;
        }

        // Links on this page: open on top while uploading
        document.addEventListener("click", e => {
            if (!isUploading()) return;
            const url = linkTarget(e);
            if (!url || isUploaderUrl(url)) return;
            e.preventDefault();
            openBrowse(url.href);
        });

        // Links inside the opened page: back to the uploader closes it
        browseFrame.addEventListener("load", () => {
            let doc;
            try { doc = browseFrame.contentDocument; } catch (err) { return; }
            if (!doc || browseFrame.src === "about:blank") return;
            if (/\/uploader\.php$/i.test(browseFrame.contentWindow.location.pathname)) {
                closeBrowse(); // landed here anyway: show the real one
                return;
            }
            doc.addEventListener("click", e => {
                const url = linkTarget(e);
                if (url && /\/uploader\.php$/i.test(url.pathname)) {
                    e.preventDefault();
                    closeBrowse();
                }
            });
            document.title = doc.title || document.title;
        });

        upDock.addEventListener("click", () => closeBrowse());
        window.addEventListener("popstate", () => {
            if (!(history.state && history.state.mcBrowse)) closeBrowse(true);
        });

        // Closing the tab or leaving the site would stop the upload: ask first
        window.addEventListener("beforeunload", e => {
            if (!isUploading()) return;
            e.preventDefault();
            e.returnValue = "";
        });

        document.addEventListener("DOMContentLoaded", loadGallery);
    </script>

    <?php include "./partials/music.php"; ?>
</body>

</html>