(() => {
    'use strict';

    const $ = (id) => document.getElementById(id);
    const csrf = document.querySelector('meta[name="csrf-token"]').content;

    let current = null;   // dades del vídeo analitzat
    let jobId = null;     // descàrrega en curs
    let pollTimer = null;

    /* ---------- Utilitats ---------- */

    async function api(action, { method = 'GET', data = null, params = {} } = {}) {
        const qs = new URLSearchParams({ action, ...params });
        const opts = { method, headers: { 'X-CSRF-Token': csrf }, credentials: 'same-origin' };
        if (data) opts.body = new URLSearchParams(data);
        let res;
        try {
            res = await fetch('api.php?' + qs, opts);
        } catch {
            throw new Error('No hi ha connexió amb el servidor.');
        }
        let json;
        try {
            json = await res.json();
        } catch {
            throw new Error('Resposta inesperada del servidor (' + res.status + ').');
        }
        if (res.status === 401) location.reload();
        if (!json.ok) throw new Error(json.error || 'Error desconegut.');
        return json;
    }

    const show = (el, on = true) => { el.hidden = !on; };

    function formatDuration(s) {
        if (!s) return '';
        const h = Math.floor(s / 3600), m = Math.floor((s % 3600) / 60), sec = s % 60;
        const pad = (n) => String(n).padStart(2, '0');
        return h ? `${h}:${pad(m)}:${pad(sec)}` : `${m}:${pad(sec)}`;
    }

    function formatSize(b) {
        if (!b) return '';
        const u = ['B', 'KB', 'MB', 'GB'];
        let i = 0;
        while (b >= 1024 && i < u.length - 1) { b /= 1024; i++; }
        return `${b.toFixed(i ? 1 : 0)} ${u[i]}`;
    }

    function setError(el, msg) {
        el.textContent = msg || '';
        show(el, !!msg);
    }

    /* ---------- Analitzar l'enllaç ---------- */

    $('paste').addEventListener('click', async () => {
        try {
            const text = await navigator.clipboard.readText();
            if (text) { $('url').value = text.trim(); $('search').requestSubmit(); }
        } catch {
            $('url').focus();
        }
    });

    $('search').addEventListener('submit', async (e) => {
        e.preventDefault();
        if (jobId) await cancelJob();
        const btn = $('analyze');
        btn.disabled = true;
        btn.textContent = 'Analitzant…';
        setError($('search-error'), '');
        show($('video'), false);
        try {
            current = await api('info', { method: 'POST', data: { url: $('url').value } });
            renderVideo(current);
        } catch (err) {
            setError($('search-error'), err.message);
        } finally {
            btn.disabled = false;
            btn.textContent = 'Analitzar';
        }
    });

    function renderVideo(v) {
        if (v.thumbnail) $('v-thumb').src = v.thumbnail;
        else $('v-thumb').removeAttribute('src');
        show($('v-thumb'), !!v.thumbnail);
        $('v-title').textContent = v.title;
        $('v-uploader').textContent = v.uploader;
        $('v-duration').textContent = formatDuration(v.duration);
        show($('v-duration'), !!v.duration);

        for (const kind of ['video', 'audio']) {
            const box = $('f-' + kind);
            box.replaceChildren();
            for (const o of v.options.filter((o) => o.kind === kind)) {
                const b = document.createElement('button');
                b.type = 'button';
                b.className = 'chip' + (o.key === 'best' ? ' best' : '');
                b.textContent = o.label;
                b.disabled = !o.available;
                if (!o.available) b.title = 'No disponible per a aquest vídeo';
                b.addEventListener('click', () => startJob(o.key));
                box.append(b);
            }
        }
        resetJobUi();
        show($('video'));
    }

    function resetJobUi() {
        show($('formats'));
        show($('progress'), false);
        show($('done'), false);
        setError($('job-error'), '');
    }

    /* ---------- Descàrrega ---------- */

    async function startJob(preset) {
        resetJobUi();
        show($('formats'), false);
        show($('progress'));
        updateProgress({ stage: 'starting', percent: 0 });
        try {
            const r = await api('start', {
                method: 'POST',
                data: { url: current.url, preset, title: current.title },
            });
            jobId = r.id;
            poll();
        } catch (err) {
            failed(err.message);
        }
    }

    async function poll() {
        if (!jobId) return;
        try {
            const s = await api('status', { params: { id: jobId } });
            updateProgress(s);
            if (s.stage === 'done') return finished(s);
            if (s.stage === 'error') return failed(s.error);
        } catch (err) {
            return failed(err.message);
        }
        pollTimer = setTimeout(poll, 1000);
    }

    function updateProgress(s) {
        const fill = $('p-fill');
        const text = $('p-text');
        const indeterminate = s.stage === 'starting' || s.stage === 'processing';
        // En canviar de mode no animem l'amplada (evita salts de 100% a 3%).
        if (fill.classList.contains('indeterminate') !== indeterminate) {
            fill.style.transition = 'none';
            fill.classList.toggle('indeterminate', indeterminate);
            fill.style.width = (indeterminate ? 100 : s.percent) + '%';
            void fill.offsetWidth;
            fill.style.transition = '';
        } else {
            fill.style.width = (indeterminate ? 100 : s.percent) + '%';
        }

        if (s.stage === 'starting') {
            text.textContent = 'Preparant…';
        } else if (s.stage === 'processing') {
            text.textContent = 'Processant el fitxer amb ffmpeg…';
        } else if (s.stage === 'downloading') {
            const parts = [`${s.percent.toFixed(1)} %`];
            if (s.part > 1) parts.unshift(`Part ${s.part}`);
            if (s.speed) parts.push(s.speed);
            if (s.eta) parts.push(`queden ${s.eta}`);
            text.textContent = 'Descarregant · ' + parts.join(' · ');
        }
    }

    function finished(s) {
        const url = 'api.php?' + new URLSearchParams({ action: 'file', id: jobId });
        jobId = null;
        show($('progress'), false);
        $('d-name').textContent = s.filename;
        $('d-size').textContent = formatSize(s.size);
        $('d-link').href = url;
        show($('done'));
        // Inicia la descàrrega automàticament. El servidor envia
        // "Content-Disposition: attachment", així que no sortim de la pàgina.
        // (No fem servir l'atribut `download`: faria ignorar el nom del fitxer.)
        const a = document.createElement('a');
        a.href = url;
        document.body.append(a);
        a.click();
        a.remove();
    }

    function failed(msg) {
        jobId = null;
        clearTimeout(pollTimer);
        show($('progress'), false);
        show($('formats'));
        setError($('job-error'), msg);
    }

    async function cancelJob() {
        clearTimeout(pollTimer);
        const id = jobId;
        jobId = null;
        if (id) {
            try { await api('cancel', { method: 'POST', data: { id } }); } catch { /* ignorem */ }
        }
        resetJobUi();
    }

    $('cancel').addEventListener('click', cancelJob);
    $('again').addEventListener('click', resetJobUi);

    // Si arriba un enllaç a la URL (?url=...), l'analitzem directament.
    const pre = new URLSearchParams(location.search).get('url');
    if (pre) {
        $('url').value = pre;
        $('search').requestSubmit();
    }
})();
