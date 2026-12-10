(() => {
    const NORMAL = '#087e78';
    const REVERSE = '#b43d35';
    const DEVICE_COLORS = ['#087e78', '#2f5d8a', '#c28a00', '#7a5ea8', '#5a6b73'];
    const $ = (id) => document.getElementById(id);
    const charts = {};

    const form = $('filter-form');
    const fromEl = $('from');
    const toEl = $('to');
    const bucketEl = $('bucket');
    const errorBox = $('error');
    const statusEl = $('status');
    const result = $('result');

    const pad = (n) => String(n).padStart(2, '0');
    const fmt = (d) => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}T${pad(d.getHours())}:${pad(d.getMinutes())}`;
    const midnight = (offsetDays) => {
        const d = new Date();
        d.setHours(0, 0, 0, 0);
        d.setDate(d.getDate() + offsetDays);
        return d;
    };
    const num = (n) => Number(n).toLocaleString('ja-JP');
    const pct = (v) => (v === null || v === undefined ? '—' : `${Number(v).toFixed(1)}%`);

    function setPreset(p) {
        let from, to;
        if (p === 'today') { from = midnight(0); to = midnight(1); }
        else if (p === 'yesterday') { from = midnight(-1); to = midnight(0); }
        else { from = midnight(-(Number(p) - 1)); to = midnight(1); }
        fromEl.value = fmt(from);
        toEl.value = fmt(to);
    }

    const ERRORS = {
        'from must be earlier than to': '終了日時は開始日時より後にしてください。',
        'invalid from': '開始日時の形式が正しくありません。',
        'invalid to': '終了日時の形式が正しくありません。',
        'invalid bucket': '時間帯の粒度が正しくありません。',
    };

    const showError = (msg) => {
        errorBox.hidden = !msg;
        errorBox.textContent = msg || '';
    };

    const el = (tag, cls, text) => {
        const n = document.createElement(tag);
        if (cls) n.className = cls;
        if (text !== undefined) n.textContent = text;
        return n;
    };
    const cell = (text, cls) => el('td', cls, text);

    function draw(key, canvasId, config) {
        if (charts[key]) charts[key].destroy();
        charts[key] = new Chart($(canvasId), config);
    }

    const baseOptions = () => ({
        responsive: true,
        maintainAspectRatio: false,
        interaction: { mode: 'index', intersect: false },
        plugins: { legend: { position: 'top' } },
    });
    const intAxis = (title) => ({ beginAtZero: true, title: { display: true, text: title }, ticks: { precision: 0 } });

    function rateMeter(rate) {
        const line = el('div', 'rate-line');
        line.appendChild(el('span', 'rate-value', pct(rate)));
        const m = el('progress', 'rate-meter' + (rate > 0 ? ' alert' : ''));
        m.max = 100;
        m.value = rate === null ? 0 : Math.min(100, rate);
        m.setAttribute('aria-label', `逆走率 ${pct(rate)}`);
        line.appendChild(m);
        const td = el('td', 'rate-cell');
        td.appendChild(line);
        return td;
    }

    function render(d) {
        const s = d.summary;
        const devices = d.by_device;
        const names = devices.map((x) => x.device_name);
        const color = (i) => DEVICE_COLORS[i % DEVICE_COLORS.length];

        $('period-note').textContent = `${d.period.from} 〜 ${d.period.to}（終了時刻は含まず）`;
        $('k-total').textContent = num(s.total);
        $('k-up').textContent = num(s.up);
        $('k-down').textContent = num(s.down);
        $('k-people').textContent = num(s.estimated_people);
        $('r-count').textContent = num(s.reverse);
        $('r-rate').textContent = pct(s.reverse_rate);
        $('r-normal').textContent = num(s.normal);

        // Tables
        const tu = $('t-usage');
        const tr = $('t-reverse');
        tu.replaceChildren();
        tr.replaceChildren();
        if (devices.length === 0) {
            const r = el('tr'); const c = cell('端末がありません。', 'empty'); c.colSpan = 5; r.appendChild(c); tu.appendChild(r);
            const r2 = el('tr'); const c2 = cell('端末がありません。', 'empty'); c2.colSpan = 4; r2.appendChild(c2); tr.appendChild(r2);
        }
        devices.forEach((x) => {
            const r = el('tr');
            r.append(cell(x.device_name), cell(num(x.total)), cell(num(x.up)), cell(num(x.down)), cell(num(x.estimated_people)));
            tu.appendChild(r);
            const r2 = el('tr');
            r2.append(cell(x.device_name), cell(num(x.total)), cell(num(x.reverse), x.reverse > 0 ? 'count-alert' : ''), rateMeter(x.reverse_rate));
            tr.appendChild(r2);
        });

        const slots = d.by_time.map((x) => x.slot);
        const noData = s.total === 0;
        statusEl.textContent = noData ? 'この期間のイベントはありません。' : '';

        // Usage: slot x device (stacked)
        draw('time', 'c-time', {
            type: 'bar',
            data: {
                labels: slots,
                datasets: names.map((n, i) => ({
                    label: n,
                    data: d.by_time.map((x) => x.devices[n] ? x.devices[n].total : 0),
                    backgroundColor: color(i),
                    borderRadius: 3,
                })),
            },
            options: { ...baseOptions(), scales: { x: { stacked: true, title: { display: true, text: `時間帯（${d.bucket === '1h' ? '1時間' : d.bucket.replace('m', '分')}ごと）` } }, y: { ...intAxis('通過数'), stacked: true } } },
        });

        // Up / down per device
        draw('updown', 'c-updown', {
            type: 'bar',
            data: {
                labels: names,
                datasets: [
                    { label: '上り (UP)', data: devices.map((x) => x.up), backgroundColor: '#2f5d8a', borderRadius: 3 },
                    { label: '下り (DOWN)', data: devices.map((x) => x.down), backgroundColor: '#c28a00', borderRadius: 3 },
                ],
            },
            options: { ...baseOptions(), scales: { y: intAxis('通過数') } },
        });

        // Daily trend (only meaningful for 2+ days)
        const dayPanel = $('day-panel');
        dayPanel.hidden = d.by_day.length < 2;
        if (d.by_day.length >= 2) {
            draw('day', 'c-day', {
                type: 'bar',
                data: {
                    labels: d.by_day.map((x) => x.date.slice(5)),
                    datasets: [
                        { type: 'bar', label: '総通過数', data: d.by_day.map((x) => x.total), backgroundColor: NORMAL, borderRadius: 3, yAxisID: 'y', order: 1 },
                        { type: 'line', label: '逆走件数', data: d.by_day.map((x) => x.reverse), borderColor: REVERSE, backgroundColor: REVERSE, pointRadius: 3, tension: 0.2, yAxisID: 'y', order: 0 },
                    ],
                },
                options: { ...baseOptions(), scales: { y: intAxis('件数') } },
            });
        }

        // Reverse: slot x device stacked counts + overall rate line
        draw('rtime', 'c-rtime', {
            type: 'bar',
            data: {
                labels: slots,
                datasets: [
                    ...names.map((n, i) => ({
                        type: 'bar', label: `${n} 逆走件数`,
                        data: d.by_time.map((x) => x.devices[n] ? x.devices[n].reverse : 0),
                        backgroundColor: color(i), borderRadius: 3, stack: 'rev', yAxisID: 'count', order: 1,
                    })),
                    {
                        type: 'line', label: '逆走率（全端末）',
                        data: d.by_time.map((x) => x.reverse_rate),
                        borderColor: REVERSE, backgroundColor: REVERSE, pointRadius: 3, tension: 0.2,
                        spanGaps: false, yAxisID: 'rate', order: 0,
                    },
                ],
            },
            options: {
                ...baseOptions(),
                scales: {
                    x: { stacked: true },
                    count: { ...intAxis('逆走件数'), stacked: true },
                    rate: { beginAtZero: true, max: 100, position: 'right', title: { display: true, text: '逆走率' }, ticks: { callback: (v) => `${v}%` }, grid: { drawOnChartArea: false } },
                },
            },
        });

        // Normal vs reverse
        draw('ratio', 'c-ratio', {
            type: 'doughnut',
            data: { labels: ['通常', '逆走'], datasets: [{ data: [s.normal, s.reverse], backgroundColor: [NORMAL, REVERSE], borderWidth: 0 }] },
            options: { responsive: true, maintainAspectRatio: false, cutout: '66%', plugins: { legend: { position: 'bottom' } } },
        });

        // Normal vs reverse per device (horizontal stacked)
        draw('rdev', 'c-rdev', {
            type: 'bar',
            data: {
                labels: names,
                datasets: [
                    { label: '通常', data: devices.map((x) => x.normal), backgroundColor: NORMAL, borderRadius: 3 },
                    { label: '逆走', data: devices.map((x) => x.reverse), backgroundColor: REVERSE, borderRadius: 3 },
                ],
            },
            options: { ...baseOptions(), indexAxis: 'y', scales: { x: { ...intAxis('件数'), stacked: true }, y: { stacked: true } } },
        });
    }

    async function run(updateUrl) {
        showError('');
        if (typeof Chart === 'undefined') {
            showError('グラフライブラリを読み込めませんでした。インターネット接続を確認してください。');
            return;
        }
        const q = new URLSearchParams({ from: fromEl.value, to: toEl.value, bucket: bucketEl.value });
        statusEl.textContent = '集計しています。';
        try {
            const res = await fetch('api/admin/report.php?' + q.toString(), { headers: { Accept: 'application/json' } });
            if (res.status === 401) { location.href = 'login.php'; return; }
            const data = await res.json().catch(() => ({}));
            if (!res.ok || !data.ok) {
                const e = data.error || '';
                showError(e.startsWith('period too long') ? '集計期間は最大366日までです。' : (ERRORS[e] || '集計できませんでした。入力を確認してください。'));
                statusEl.textContent = '';
                return;
            }
            result.hidden = false;
            render(data);
            if (updateUrl) history.replaceState(null, '', '?' + q.toString());
        } catch (e) {
            showError('集計データを取得できませんでした。');
            statusEl.textContent = '';
        }
    }

    form.addEventListener('submit', (ev) => { ev.preventDefault(); run(true); });
    document.querySelectorAll('[data-preset]').forEach((b) => b.addEventListener('click', () => {
        setPreset(b.dataset.preset);
        run(true);
    }));

    // Initial state: URL parameters if present, otherwise the last 7 days.
    const p = new URLSearchParams(location.search);
    if (p.get('from') && p.get('to')) {
        fromEl.value = p.get('from');
        toEl.value = p.get('to');
        if (['10m', '30m', '1h'].includes(p.get('bucket'))) bucketEl.value = p.get('bucket');
    } else {
        setPreset('7');
    }
    window.addEventListener('load', () => run(false));
})();
