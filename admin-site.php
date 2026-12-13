<?php
/*
 * Admin: edit the site's text and photos (everything in site-content.php).
 * The form is built from the schema, so a field added there shows up here.
 */
require_once __DIR__ . '/admin-auth.php';
require_once __DIR__ . '/site-content.php';
admin_session_start();
if (!admin_is_signed_in() || !admin_has_password()) {
    header('Location: admin.php');
    exit;
}
$csrf = admin_csrf();
header('X-Robots-Tag: noindex');

// schema for the browser: [key, type, label, help, extra] per field
$schema = [];
foreach (site_schema() as $sec => [$title, $fields]) {
    $out = [];
    foreach ($fields as $key => $f) {
        $field = ['key' => $key, 'type' => $f[0], 'label' => $f[1], 'help' => $f[3] ?? ''];
        if ($f[0] === 'image') {
            $field['max'] = $f[4] ?? 1600;
            $field['required'] = true; // a section photo can be changed, not removed
        }
        if ($f[0] === 'list') {
            $field['item'] = $f[5] ?? 'item';
            $field['fields'] = [];
            foreach ($f[4] as $k => $sf) {
                $field['fields'][] = ['key' => $k, 'type' => $sf[0], 'label' => $sf[1], 'max' => $sf[4] ?? 1600];
            }
        }
        $out[] = $field;
    }
    $schema[] = ['key' => $sec, 'title' => $title, 'fields' => $out];
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <title>Site content · Admin</title>
    <link rel="icon" href="<?= site_v(site('couple.logo')) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;1,400;1,500&family=Great+Vibes&family=Jost:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/admin.css?v=7">
</head>

<body class="adm">
    <header class="bar">
        <div class="bar__in">
            <a class="bar__brand" href="admin.php">M <span>&amp;</span> C <small>Admin</small></a>
            <nav class="bar__nav">
                <a href="admin.php">Uploads</a>
                <a href="admin-site.php" class="is-here">Site content</a>
                <a href="index.php" target="_blank" rel="noopener">View site</a>
                <form method="post" action="admin.php">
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
                <p class="eyebrow">Edit the website</p>
                <h1 class="h1">Site <em>content</em></h1>
            </div>
            <p class="head__note">Change any text or photo, then press <b>Save changes</b>. Put <code>*stars*</code> around a word in a heading to show it in the rose italic accent.</p>
        </div>

        <div class="cms">
            <nav class="cms__nav" id="cmsNav" aria-label="Sections"></nav>
            <form class="cms__form" id="cmsForm" autocomplete="off" novalidate></form>
        </div>
    </main>

    <div class="savebar" id="saveBar">
        <span id="saveState">All changes saved</span>
        <a class="btn btn--line btn--sm" href="index.php" target="_blank" rel="noopener">View site</a>
        <button class="btn btn--ink btn--sm" id="saveBtn" type="button" disabled>Save changes</button>
    </div>

    <input type="file" id="filePick" hidden>
    <div class="toast" id="toast" role="status"></div>

    <script>
    (function () {
        const CSRF = <?= json_encode($csrf) ?>;
        const SCHEMA = <?= json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>;
        const data = <?= json_encode(site_all(), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>;
        const $ = id => document.getElementById(id);
        const esc = s => String(s ?? "").replace(/[&<>"']/g, c => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]));

        let dirty = false;
        function markDirty() {
            dirty = true;
            $("saveBtn").disabled = false;
            $("saveState").textContent = "Unsaved changes";
            $("saveBar").classList.add("is-dirty");
        }
        window.addEventListener("beforeunload", e => { if (dirty) { e.preventDefault(); e.returnValue = ""; } });

        let toastTimer;
        function toast(msg, bad) {
            const t = $("toast");
            t.textContent = msg;
            t.classList.toggle("is-bad", !!bad);
            t.classList.add("is-on");
            clearTimeout(toastTimer);
            toastTimer = setTimeout(() => t.classList.remove("is-on"), 3200);
        }

        async function post(fields) {
            const f = new FormData();
            f.append("csrf", CSRF);
            Object.entries(fields).forEach(([k, v]) => f.append(k, v));
            const res = await fetch("admin-api.php", { method: "POST", body: f });
            if (res.status === 401) { location.href = "admin.php"; throw new Error("Signed out"); }
            let json;
            try { json = await res.json(); } catch { throw new Error("The server sent an unexpected reply."); }
            if (!json.status) throw new Error(json.msg || "Something went wrong.");
            return json;
        }

        // ---------- file picker (photos + song) ----------
        function pickFile(kind, max) {
            return new Promise(resolve => {
                const input = $("filePick");
                input.value = "";
                input.accept = kind === "audio" ? "audio/mpeg,.mp3" : "image/*";
                input.onchange = async () => {
                    const file = input.files[0];
                    if (!file) return resolve(null);
                    toast(kind === "audio" ? "Uploading song…" : "Uploading photo…");
                    try {
                        const d = await post({ action: "content_upload", kind, max: max || 1600, file });
                        toast(kind === "audio" ? "Song uploaded. Press Save changes to use it." : "Photo uploaded. Press Save changes to use it.");
                        resolve(d.path);
                    } catch (e) { toast(e.message, true); resolve(null); }
                };
                input.click();
            });
        }

        // ---------- field widgets ----------
        // Each widget gets a getter/setter pair so the data object stays the source of truth.
        function widget(f, get, set) {
            const wrap = document.createElement("div");
            wrap.className = "cf cf--" + f.type;
            const label = `<span class="cf__label">${esc(f.label)}</span>`;
            const help = f.help ? `<small class="cf__help">${esc(f.help)}</small>` : "";

            if (f.type === "image") {
                const draw = () => {
                    const v = get();
                    wrap.innerHTML = `${label}
                        <div class="cf__img">
                            <div class="cf__thumb">${v ? `<img src="${esc(v)}?t=${Date.now()}" alt="">` : `<span>No photo</span>`}</div>
                            <div class="cf__imgacts">
                                <button type="button" class="btn btn--line btn--sm" data-act="pick">${v ? "Change photo" : "Add photo"}</button>
                                ${v && !f.required ? `<button type="button" class="link-btn" data-act="clear">Remove</button>` : ""}
                            </div>
                        </div>${help}`;
                    wrap.querySelector('[data-act="pick"]').onclick = async () => {
                        const p = await pickFile("image", f.max);
                        if (p) { set(p); markDirty(); draw(); }
                    };
                    const c = wrap.querySelector('[data-act="clear"]');
                    if (c) c.onclick = () => { set(""); markDirty(); draw(); };
                };
                draw();
                return wrap;
            }

            if (f.type === "audio") {
                const draw = () => {
                    const v = get();
                    wrap.innerHTML = `${label}
                        <div class="cf__audio">
                            ${v ? `<audio controls preload="none" src="${esc(v)}"></audio>` : "<span>No song</span>"}
                            <button type="button" class="btn btn--line btn--sm" data-act="pick">${v ? "Change song" : "Add song"}</button>
                        </div>${help}`;
                    wrap.querySelector('[data-act="pick"]').onclick = async () => {
                        const p = await pickFile("audio");
                        if (p) { set(p); markDirty(); draw(); }
                    };
                };
                draw();
                return wrap;
            }

            if (f.type === "list") return listWidget(f, get, set, wrap);

            const tag = f.type === "textarea" ? "textarea" : "input";
            const type = f.type === "date" ? "date" : f.type === "url" ? "url" : "text";
            wrap.innerHTML = `<label>${label}${tag === "textarea"
                ? `<textarea rows="3"></textarea>`
                : `<input type="${type}">`}</label>${help}`;
            const el = wrap.querySelector(tag);
            el.value = get() ?? "";
            const grow = () => { if (tag === "textarea") { el.style.height = "auto"; el.style.height = el.scrollHeight + 2 + "px"; } };
            el.addEventListener("input", () => { set(el.value); markDirty(); grow(); });
            requestAnimationFrame(grow);
            return wrap;
        }

        function listWidget(f, get, set, wrap) {
            const rows = () => get() || [];
            const draw = () => {
                const list = rows();
                wrap.innerHTML = `<div class="cf__listhead"><span class="cf__label">${esc(f.label)}</span><small>${list.length} ${esc(f.item)}${list.length === 1 ? "" : "s"}</small></div>
                    ${f.help ? `<small class="cf__help">${esc(f.help)}</small>` : ""}
                    <div class="cf__rows"></div>
                    <button type="button" class="btn btn--line btn--sm cf__add">+ Add ${esc(f.item)}</button>`;
                const box = wrap.querySelector(".cf__rows");
                list.forEach((row, i) => {
                    const r = document.createElement("div");
                    r.className = "cf__row";
                    r.innerHTML = `<div class="cf__rowbar">
                            <b>${i + 1}</b>
                            <span>
                                <button type="button" title="Move up" ${i === 0 ? "disabled" : ""} data-act="up">&uarr;</button>
                                <button type="button" title="Move down" ${i === list.length - 1 ? "disabled" : ""} data-act="down">&darr;</button>
                                <button type="button" title="Remove" class="cf__del" data-act="del">Remove</button>
                            </span>
                        </div><div class="cf__rowfields"></div>`;
                    const fields = r.querySelector(".cf__rowfields");
                    f.fields.forEach(sf => fields.appendChild(widget(sf, () => rows()[i][sf.key], v => { rows()[i][sf.key] = v; })));
                    r.querySelector('[data-act="up"]').onclick = () => { const l = rows(); [l[i - 1], l[i]] = [l[i], l[i - 1]]; markDirty(); draw(); };
                    r.querySelector('[data-act="down"]').onclick = () => { const l = rows(); [l[i + 1], l[i]] = [l[i], l[i + 1]]; markDirty(); draw(); };
                    r.querySelector('[data-act="del"]').onclick = () => {
                        if (!confirm(`Remove this ${f.item}?`)) return;
                        rows().splice(i, 1); markDirty(); draw();
                    };
                    box.appendChild(r);
                });
                wrap.querySelector(".cf__add").onclick = () => {
                    const blank = Object.fromEntries(f.fields.map(sf => [sf.key, ""]));
                    const l = rows(); l.push(blank); set(l); markDirty(); draw();
                    const last = wrap.querySelector(".cf__row:last-child input, .cf__row:last-child textarea");
                    if (last) last.focus();
                };
            };
            if (!Array.isArray(get())) set([]);
            draw();
            return wrap;
        }

        // ---------- build the form ----------
        const form = $("cmsForm"), nav = $("cmsNav");
        SCHEMA.forEach(sec => {
            data[sec.key] = data[sec.key] || {};
            const card = document.createElement("section");
            card.className = "cms__sec";
            card.id = "sec-" + sec.key;
            card.innerHTML = `<h2>${esc(sec.title)}</h2>`;
            // "Before the wedding" fields are tucked away: the site shows them only before the date
            const before = document.createElement("details");
            before.className = "cms__before";
            before.innerHTML = `<summary>Before the wedding (invitation text)</summary><div></div>`;
            sec.fields.forEach(f => {
                const w = widget(f, () => data[sec.key][f.key], v => { data[sec.key][f.key] = v; });
                (f.label.startsWith("Before the wedding") ? before.lastElementChild : card).appendChild(w);
            });
            if (before.lastElementChild.children.length) card.appendChild(before);
            form.appendChild(card);
            const a = document.createElement("a");
            a.href = "#sec-" + sec.key;
            a.textContent = sec.title;
            nav.appendChild(a);
        });

        // highlight the section in view
        const links = [...nav.querySelectorAll("a")];
        const secIO = new IntersectionObserver(entries => entries.forEach(e => {
            if (e.isIntersecting) links.forEach(l => l.classList.toggle("is-on", l.hash === "#" + e.target.id));
        }), { rootMargin: "-40% 0px -55% 0px" });
        document.querySelectorAll(".cms__sec").forEach(s => secIO.observe(s));

        // ---------- save ----------
        async function save() {
            $("saveBtn").disabled = true;
            $("saveState").textContent = "Saving…";
            try {
                const d = await post({ action: "content_save", content: JSON.stringify(data) });
                dirty = false;
                $("saveState").textContent = "All changes saved";
                $("saveBar").classList.remove("is-dirty");
                toast(d.msg);
            } catch (e) {
                $("saveBtn").disabled = false;
                $("saveState").textContent = "Not saved";
                toast(e.message, true);
            }
        }
        $("saveBtn").addEventListener("click", save);
        document.addEventListener("keydown", e => {
            if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === "s") { e.preventDefault(); if (dirty) save(); }
        });
    })();
    </script>
</body>

</html>
