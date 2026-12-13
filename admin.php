<?php
/*
 * Admin dashboard: open/close guest uploads, browse and delete uploads.
 * First visit asks you to create the admin password; after that it asks
 * for it. Forgot it? Delete admin-password.php and open this page again.
 */
require_once __DIR__ . '/admin-auth.php';
admin_session_start();

$error = '';
$hasPassword = admin_has_password();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form = $_POST['form'] ?? '';
    if (!admin_csrf_ok($_POST['csrf'] ?? null)) {
        $error = 'The page expired. Please try again.';
    } elseif ($form === 'setup' && !$hasPassword) {
        $pw = (string) ($_POST['password'] ?? '');
        if ($pw !== (string) ($_POST['confirm'] ?? '')) {
            $error = 'The two passwords do not match.';
        } elseif (!($error = (string) admin_set_password($pw))) {
            admin_sign_in();
            header('Location: admin.php');
            exit;
        }
    } elseif ($form === 'login' && $hasPassword) {
        if ($wait = admin_locked_for()) {
            $error = 'Too many wrong tries. Try again in ' . ceil($wait / 60) . ' min.';
        } elseif (password_verify((string) ($_POST['password'] ?? ''), (string) admin_password_hash())) {
            admin_clear_failures();
            admin_sign_in();
            header('Location: admin.php');
            exit;
        } else {
            admin_note_failure();
            usleep(600000); // slow down guessing
            $error = ($wait = admin_locked_for())
                ? 'Too many wrong tries. Try again in ' . ceil($wait / 60) . ' min.'
                : 'That password is not right.';
        }
    } elseif ($form === 'logout') {
        admin_sign_out();
        header('Location: admin.php');
        exit;
    }
}

$signedIn = admin_is_signed_in() && $hasPassword;
$csrf = admin_csrf();
header('X-Robots-Tag: noindex');
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <title>Admin · Marvin &amp; Cherry</title>
    <link rel="icon" type="image/png" href="logo.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;1,400;1,500&family=Great+Vibes&family=Jost:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/admin.css?v=7">
</head>

<body class="adm">

<?php if (!$signedIn): ?>
    <!-- ================= Sign in / first-time setup ================= -->
    <main class="gate">
        <form class="gate__card" method="post" autocomplete="off">
            <p class="gate__mono">M <span>&amp;</span> C</p>
            <h1 class="gate__title"><?= $hasPassword ? 'Welcome back' : 'Create your admin password' ?></h1>
            <p class="gate__sub">
                <?= $hasPassword
                    ? 'Enter the admin password to manage uploads.'
                    : 'This is the first visit. Choose a password only you know: it will be needed every time you open this page.' ?>
            </p>

            <?php if ($error): ?><p class="gate__error" role="alert"><?= htmlspecialchars($error) ?></p><?php endif; ?>

            <input type="hidden" name="csrf" value="<?= $csrf ?>">
            <input type="hidden" name="form" value="<?= $hasPassword ? 'login' : 'setup' ?>">

            <label class="field">
                <span>Password</span>
                <input type="password" name="password" required <?= $hasPassword ? '' : 'minlength="8"' ?>
                    autocomplete="<?= $hasPassword ? 'current-password' : 'new-password' ?>" autofocus>
            </label>
            <?php if (!$hasPassword): ?>
                <label class="field">
                    <span>Type it again</span>
                    <input type="password" name="confirm" required minlength="8" autocomplete="new-password">
                </label>
                <p class="gate__hint">At least 8 characters.</p>
            <?php endif; ?>

            <button class="btn btn--ink btn--wide" type="submit"><?= $hasPassword ? 'Sign in' : 'Save password' ?></button>
            <a class="gate__back" href="index.php">&larr; Back to the site</a>
        </form>
    </main>

<?php else: ?>
    <!-- ================= Dashboard ================= -->
    <header class="bar">
        <div class="bar__in">
            <a class="bar__brand" href="admin.php">M <span>&amp;</span> C <small>Admin</small></a>
            <nav class="bar__nav">
                <a href="admin.php" class="is-here">Uploads</a>
                <a href="admin-site.php">Site content</a>
                <a href="index.php" target="_blank" rel="noopener">View site</a>
                <a href="uploader.php" target="_blank" rel="noopener">Gallery</a>
                <form method="post">
                    <input type="hidden" name="csrf" value="<?= $csrf ?>">
                    <input type="hidden" name="form" value="logout">
                    <button class="btn btn--line btn--sm" type="submit">Sign out</button>
                </form>
            </nav>
        </div>
    </header>

    <main class="wrap">
        <div class="head">
            <div>
                <p class="eyebrow">Wedding photo dashboard</p>
                <h1 class="h1">Guest <em>uploads</em></h1>
            </div>

            <div class="switch-card">
                <div>
                    <b>Guest uploads</b>
                    <small id="uploadsState">Loading…</small>
                </div>
                <label class="switch">
                    <input type="checkbox" id="uploadsToggle" disabled>
                    <span class="switch__track"><span class="switch__thumb"></span></span>
                    <span class="sr-only">Allow guests to upload</span>
                </label>
            </div>
        </div>

        <section class="stats" aria-label="Totals">
            <div class="stat"><span>All uploads</span><b id="sTotal">–</b></div>
            <div class="stat"><span>Photos</span><b id="sPhotos">–</b></div>
            <div class="stat"><span>Videos</span><b id="sVideos">–</b></div>
            <div class="stat"><span>Storage used</span><b id="sBytes">–</b></div>
            <div class="stat stat--wait" id="sPendingBox">
                <span>Waiting for approval</span><b id="sPending">–</b>
                <button class="link-btn link-btn--ok" id="approveAll" type="button" hidden>Approve all</button>
            </div>
            <div class="stat stat--warn" id="sEmptyBox" hidden>
                <span>Empty files</span><b id="sEmpty">0</b>
                <button class="link-btn" id="deleteEmpty" type="button">Delete them</button>
            </div>
        </section>

        <section class="files">
            <div class="toolbar">
                <div class="tabs" role="tablist">
                    <button class="tab is-on" data-filter="all" type="button">All</button>
                    <button class="tab tab--wait" data-filter="pending" type="button">Waiting <i id="pendingCount"></i></button>
                    <button class="tab" data-filter="public" type="button">In gallery</button>
                    <button class="tab" data-filter="photo" type="button">Photos</button>
                    <button class="tab" data-filter="video" type="button">Videos</button>
                    <button class="tab" data-filter="empty" type="button" id="emptyTab" hidden>Empty</button>
                </div>
                <div class="toolbar__right">
                    <input class="search" id="search" type="search" placeholder="Search file name…" aria-label="Search file name">
                    <label class="check"><input type="checkbox" id="selectPage"> <span>Select page</span></label>
                    <button class="btn btn--ok btn--sm" id="approveSelected" type="button" hidden>Approve selected</button>
                    <button class="btn btn--danger btn--sm" id="deleteSelected" type="button" disabled>Delete selected</button>
                </div>
            </div>

            <div class="grid" id="grid" aria-live="polite"></div>
            <p class="empty-note" id="emptyNote" hidden>No files here.</p>

            <div class="pager">
                <button class="btn btn--line btn--sm" id="prev" type="button">&larr; Prev</button>
                <span id="pageInfo"></span>
                <button class="btn btn--line btn--sm" id="next" type="button">Next &rarr;</button>
            </div>
        </section>

        <details class="pw">
            <summary>Change admin password</summary>
            <form id="pwForm" class="pw__form">
                <label class="field"><span>Current password</span><input type="password" name="current" required autocomplete="current-password"></label>
                <label class="field"><span>New password</span><input type="password" name="new" required minlength="8" autocomplete="new-password"></label>
                <label class="field"><span>New password again</span><input type="password" name="again" required minlength="8" autocomplete="new-password"></label>
                <button class="btn btn--ink" type="submit">Change password</button>
            </form>
        </details>
    </main>

    <!-- On-page viewer: photos and videos open here, not in another tab -->
    <div class="viewer" id="viewer" hidden role="dialog" aria-modal="true" aria-label="File viewer">
        <button class="viewer__x" id="vClose" type="button" aria-label="Close">&times;</button>
        <button class="viewer__nav viewer__nav--prev" id="vPrev" type="button" aria-label="Previous">&lsaquo;</button>
        <div class="viewer__stage" id="vStage"></div>
        <button class="viewer__nav viewer__nav--next" id="vNext" type="button" aria-label="Next">&rsaquo;</button>
        <div class="viewer__bar">
            <div class="viewer__info"><b id="vName"></b><small id="vMeta"></small></div>
            <div class="viewer__acts">
                <a class="btn btn--line btn--sm viewer__dl" id="vDownload" download>Download</a>
                <button class="btn btn--ok btn--sm" id="vApprove" type="button">Approve</button>
                <button class="btn btn--danger btn--sm" id="vDelete" type="button">Delete</button>
            </div>
        </div>
    </div>

    <div class="toast" id="toast" role="status"></div>

    <script>
    (function () {
        const CSRF = <?= json_encode($csrf) ?>;
        const PER_PAGE = 24;
        const $ = id => document.getElementById(id);

        let files = [], filter = "all", query = "", page = 1, firstLoad = true;
        const selected = new Set();

        const esc = s => String(s).replace(/[&<>"']/g, c => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]));
        const fmtBytes = b => b < 1024 ? b + " B" : b < 1048576 ? (b / 1024).toFixed(0) + " KB"
            : b < 1073741824 ? (b / 1048576).toFixed(1) + " MB" : (b / 1073741824).toFixed(2) + " GB";
        const fmtDate = t => new Date(t * 1000).toLocaleString(undefined, { month: "short", day: "numeric", hour: "numeric", minute: "2-digit" });

        let toastTimer;
        function toast(msg, bad) {
            const t = $("toast");
            t.textContent = msg;
            t.classList.toggle("is-bad", !!bad);
            t.classList.add("is-on");
            clearTimeout(toastTimer);
            toastTimer = setTimeout(() => t.classList.remove("is-on"), 3200);
        }

        async function api(action, data) {
            const opts = data
                ? { method: "POST", body: (() => { const f = new FormData(); f.append("action", action); f.append("csrf", CSRF);
                        Object.entries(data).forEach(([k, v]) => [].concat(v).forEach(x => f.append(Array.isArray(v) ? k + "[]" : k, x))); return f; })() }
                : {};
            const res = await fetch(data ? "admin-api.php" : "admin-api.php?action=" + action, opts);
            if (res.status === 401) { location.reload(); throw new Error("signed out"); }
            let json;
            try { json = await res.json(); } catch { throw new Error("The server sent an unexpected reply."); }
            if (!json.status) throw new Error(json.msg || "Something went wrong.");
            return json;
        }

        // ---------- load ----------
        async function load() {
            try {
                const d = await api("list");
                files = d.files;
                const s = d.stats;
                $("sTotal").textContent = s.total.toLocaleString();
                $("sPhotos").textContent = s.photos.toLocaleString();
                $("sVideos").textContent = s.videos.toLocaleString();
                $("sBytes").textContent = fmtBytes(s.bytes);
                $("sEmpty").textContent = s.empty;
                $("sEmptyBox").hidden = $("emptyTab").hidden = s.empty === 0;
                $("sPending").textContent = s.pending;
                $("sPendingBox").classList.toggle("is-hot", s.pending > 0);
                $("approveAll").hidden = s.pending === 0;
                $("pendingCount").textContent = s.pending || "";
                if (s.empty === 0 && filter === "empty") filter = "all";
                if (firstLoad && s.pending > 0) filter = "pending"; // open on what needs attention
                firstLoad = false;
                document.querySelectorAll(".tab").forEach(t => t.classList.toggle("is-on", t.dataset.filter === filter));
                setUploads(d.uploadsOpen);
                for (const n of [...selected]) if (!files.some(f => f.name === n)) selected.delete(n);
                render();
            } catch (e) { toast(e.message, true); }
        }

        // ---------- uploads switch ----------
        function setUploads(open) {
            $("uploadsToggle").checked = open;
            $("uploadsToggle").disabled = false;
            $("uploadsState").textContent = open ? "Open: guests can upload" : "Closed: guests can only view";
        }
        $("uploadsToggle").addEventListener("change", async e => {
            const want = e.target.checked;
            e.target.disabled = true;
            try { const d = await api("uploads", { enable: want ? "1" : "0" }); setUploads(d.uploadsOpen); toast(d.msg); }
            catch (err) { setUploads(!want); toast(err.message, true); }
        });

        // ---------- grid ----------
        const visible = () => files.filter(f =>
            (filter === "all" || (filter === "pending" ? f.pending : filter === "public" ? !f.pending : f.kind === filter)) &&
            (!query || f.name.toLowerCase().includes(query)));

        function tile(f) {
            const on = selected.has(f.name);
            const media = f.kind === "photo"
                ? `<img data-lazy-src="${f.thumb || f.url}" alt="" decoding="async">`
                : f.kind === "video"
                    ? `<video data-lazy-src="${f.url}#t=0.5" muted preload="none" playsinline></video><span class="tile__badge">Video</span>`
                    : `<span class="tile__blank">${f.kind === "empty" ? "Empty file" : "No preview"}</span>`;
            return `
            <article class="tile${on ? " is-sel" : ""}${f.kind === "empty" ? " is-empty" : ""}${f.pending ? " is-pending" : ""}" data-name="${esc(f.name)}">
                ${f.pending ? '<span class="tile__flag">Waiting</span>' : ""}
                <label class="tile__pick"><input type="checkbox" ${on ? "checked" : ""} aria-label="Select ${esc(f.name)}"></label>
                <button type="button" class="tile__media" data-view aria-label="View ${esc(f.name)}">${media}</button>
                <div class="tile__info">
                    <b title="${esc(f.name)}">${esc(f.name)}</b>
                    <small>${fmtBytes(f.size)} · ${fmtDate(f.time)}</small>
                </div>
                <div class="tile__acts">
                    <button type="button" data-view>View</button>
                    <a href="${f.download}" download>Download</a>
                    ${f.pending ? "" : '<button type="button" class="tile__del">Delete</button>'}
                </div>
                ${f.pending ? `<div class="tile__decide">
                    ${f.kind !== "empty" ? '<button type="button" class="tile__ok">Approve</button>' : ""}
                    <button type="button" class="tile__del">Reject</button>
                </div>` : ""}
            </article>`;
        }

        function render() {
            const list = visible();
            const pages = Math.max(1, Math.ceil(list.length / PER_PAGE));
            page = Math.min(page, pages);
            const slice = list.slice((page - 1) * PER_PAGE, page * PER_PAGE);
            $("grid").innerHTML = slice.map(tile).join("");
            watchMedia();
            $("emptyNote").hidden = slice.length > 0;
            $("pageInfo").textContent = list.length ? `Page ${page} of ${pages} · ${list.length} files` : "";
            $("prev").disabled = page <= 1;
            $("next").disabled = page >= pages;
            $("selectPage").checked = slice.length > 0 && slice.every(f => selected.has(f.name));
            updateSelection();
        }

        // pictures/videos load only when their tile is on screen
        let mediaObserver = null;
        function watchMedia() {
            const load = el => {
                el.src = el.dataset.lazySrc;
                if (el.tagName === "VIDEO") el.preload = "metadata";
                delete el.dataset.lazySrc;
            };
            const els = $("grid").querySelectorAll("[data-lazy-src]");
            if (!("IntersectionObserver" in window)) return els.forEach(load);
            if (mediaObserver) mediaObserver.disconnect();
            mediaObserver = new IntersectionObserver(entries => entries.forEach(e => {
                if (e.isIntersecting) { load(e.target); mediaObserver.unobserve(e.target); }
            }), { rootMargin: "150px 0px" });
            els.forEach(el => mediaObserver.observe(el));
        }

        function updateSelection() {
            const n = selected.size;
            $("deleteSelected").disabled = n === 0;
            $("deleteSelected").textContent = n ? `Delete selected (${n})` : "Delete selected";
            const waiting = [...selected].filter(name => files.some(f => f.name === name && f.pending && f.kind !== "empty")).length;
            $("approveSelected").hidden = waiting === 0;
            $("approveSelected").textContent = `Approve selected (${waiting})`;
        }

        function setFilter(f) {
            filter = f; page = 1;
            document.querySelectorAll(".tab").forEach(t => t.classList.toggle("is-on", t.dataset.filter === f));
            render();
        }
        document.querySelectorAll(".tab").forEach(t => t.addEventListener("click", () => setFilter(t.dataset.filter)));

        let searchTimer;
        $("search").addEventListener("input", e => {
            clearTimeout(searchTimer);
            searchTimer = setTimeout(() => { query = e.target.value.trim().toLowerCase(); page = 1; render(); }, 150);
        });
        $("prev").addEventListener("click", () => { page--; render(); scrollTo({ top: $("grid").offsetTop - 140, behavior: "smooth" }); });
        $("next").addEventListener("click", () => { page++; render(); scrollTo({ top: $("grid").offsetTop - 140, behavior: "smooth" }); });

        $("grid").addEventListener("change", e => {
            const t = e.target.closest(".tile");
            if (!t || e.target.type !== "checkbox") return;
            e.target.checked ? selected.add(t.dataset.name) : selected.delete(t.dataset.name);
            t.classList.toggle("is-sel", e.target.checked);
            render();
        });
        $("selectPage").addEventListener("change", e => {
            $("grid").querySelectorAll(".tile").forEach(t => e.target.checked ? selected.add(t.dataset.name) : selected.delete(t.dataset.name));
            render();
        });

        // ---------- delete ----------
        async function remove(names, label) {
            if (!names.length) return false;
            if (!confirm(`Delete ${label}? This removes the file${names.length > 1 ? "s" : ""} for good.`)) return false;
            let ok = false;
            try {
                const d = await api("delete", { files: names });
                d.deleted.forEach(n => selected.delete(n));
                toast(d.msg);
                ok = true;
            } catch (e) { toast(e.message, true); }
            await load();
            return ok;
        }
        $("grid").addEventListener("click", e => {
            if (!e.target.classList.contains("tile__del")) return;
            const name = e.target.closest(".tile").dataset.name;
            remove([name], name);
        });
        $("deleteSelected").addEventListener("click", () =>
            remove([...selected], selected.size === 1 ? [...selected][0] : `${selected.size} files`));
        // ---------- viewer ----------
        let viewList = [], viewAt = -1;
        function openViewer(name) {
            viewList = visible();
            viewAt = viewList.findIndex(f => f.name === name);
            if (viewAt < 0) return;
            $("viewer").hidden = false;
            document.body.style.overflow = "hidden";
            showView();
        }
        function closeViewer() {
            $("viewer").hidden = true;
            $("vStage").innerHTML = "";
            document.body.style.overflow = "";
            viewAt = -1;
        }
        function showView() {
            const f = viewList[viewAt];
            if (!f) return closeViewer();
            $("vStage").innerHTML = f.kind === "photo"
                ? `<img src="${f.url}" alt="">`
                : f.kind === "video"
                    ? `<video src="${f.url}" controls autoplay playsinline></video>`
                    : `<p class="viewer__none">${f.kind === "empty" ? "This file is empty: it holds no picture." : "No preview for this file."}</p>`;
            $("vName").textContent = f.name;
            $("vMeta").textContent = `${f.pending ? "Waiting for approval" : "In the gallery"} · ${fmtBytes(f.size)} · ${fmtDate(f.time)} · ${viewAt + 1} of ${viewList.length}`;
            $("vDownload").href = f.download;
            $("vApprove").hidden = !(f.pending && f.kind !== "empty");
            $("vDelete").textContent = f.pending ? "Reject" : "Delete";
            $("vPrev").disabled = viewAt === 0;
            $("vNext").disabled = viewAt === viewList.length - 1;
        }
        const step = d => { if (viewList[viewAt + d]) { viewAt += d; showView(); } };
        // after approve/reject, move on to the next file (handy for going through the waiting list)
        function afterViewerAction(name, removedFromList) {
            if (viewAt < 0) return;
            if (removedFromList) {
                viewList.splice(viewAt, 1);
                if (viewAt >= viewList.length) viewAt = viewList.length - 1;
            } else {
                viewList[viewAt] = files.find(f => f.name === name) || viewList[viewAt];
            }
            viewList.length ? showView() : closeViewer();
        }
        $("grid").addEventListener("click", e => {
            const v = e.target.closest("[data-view]");
            if (v) openViewer(v.closest(".tile").dataset.name);
        });
        $("vClose").addEventListener("click", closeViewer);
        $("vPrev").addEventListener("click", () => step(-1));
        $("vNext").addEventListener("click", () => step(1));
        $("viewer").addEventListener("click", e => { if (e.target === $("viewer") || e.target === $("vStage")) closeViewer(); });
        document.addEventListener("keydown", e => {
            if ($("viewer").hidden) return;
            if (e.key === "Escape") closeViewer();
            if (e.key === "ArrowLeft") step(-1);
            if (e.key === "ArrowRight") step(1);
        });
        $("vApprove").addEventListener("click", async () => {
            const f = viewList[viewAt];
            const ok = await approve([f.name]);
            if (ok) afterViewerAction(f.name, filter === "pending");
        });
        $("vDelete").addEventListener("click", async () => {
            const f = viewList[viewAt];
            const ok = await remove([f.name], f.name);
            if (ok) afterViewerAction(f.name, true);
        });

        // ---------- approve ----------
        async function approve(names) {
            if (!names.length) return false;
            let ok = false;
            try {
                const d = await api("approve", { files: names });
                d.approved.forEach(n => selected.delete(n));
                toast(d.msg);
                ok = true;
            } catch (e) { toast(e.message, true); }
            await load();
            return ok;
        }
        const waitingNames = () => files.filter(f => f.pending && f.kind !== "empty").map(f => f.name);
        $("grid").addEventListener("click", e => {
            if (!e.target.classList.contains("tile__ok")) return;
            approve([e.target.closest(".tile").dataset.name]);
        });
        $("approveSelected").addEventListener("click", () =>
            approve([...selected].filter(n => waitingNames().includes(n))));
        $("approveAll").addEventListener("click", () => {
            const names = waitingNames();
            if (names.length && confirm(`Show all ${names.length} waiting file${names.length > 1 ? "s" : ""} in the public gallery?`)) approve(names);
        });

        $("deleteEmpty").addEventListener("click", () => {
            const empty = files.filter(f => f.kind === "empty").map(f => f.name);
            remove(empty, `${empty.length} empty file${empty.length > 1 ? "s" : ""} (they hold no picture)`);
        });

        // ---------- password ----------
        $("pwForm").addEventListener("submit", async e => {
            e.preventDefault();
            const f = e.target;
            if (f.new.value !== f.again.value) return toast("The new passwords do not match.", true);
            try { const d = await api("password", { current: f.current.value, new: f.new.value }); toast(d.msg); f.reset(); f.closest("details").open = false; }
            catch (err) { toast(err.message, true); }
        });

        load();
    })();
    </script>
<?php endif; ?>

</body>

</html>
