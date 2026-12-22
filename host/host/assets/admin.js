(() => {
    const POLL_MS = 5000;
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const grid = document.getElementById('devices');
    const meta = document.getElementById('meta');
    const errorBox = document.getElementById('error');
    const tokenBox = document.getElementById('token-box');
    let busy = false;

    const el = (tag, cls, text) => {
        const n = document.createElement(tag);
        if (cls) n.className = cls;
        if (text !== undefined) n.textContent = text;
        return n;
    };

    const showError = (msg) => {
        errorBox.hidden = !msg;
        errorBox.textContent = msg || '';
    };

    const post = async (url, body) => {
        const res = await fetch(url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrf, Accept: 'application/json' },
            body: JSON.stringify(body),
        });
        let data = {};
        try { data = await res.json(); } catch (e) { /* keep empty */ }
        if (res.status === 401) { location.href = 'login.php'; throw new Error('login'); }
        if (!res.ok || !data.ok) throw new Error(data.error || ('HTTP ' + res.status));
        return data;
    };

    const ago = (s) => {
        if (s === null) return '';
        if (s < 60) return `${s}秒前`;
        if (s < 3600) return `${Math.floor(s / 60)}分前`;
        if (s < 86400) return `${Math.floor(s / 3600)}時間前`;
        return `${Math.floor(s / 86400)}日前`;
    };

    const STATE = {
        online: ['online', 'オンライン'],
        offline: ['offline', 'オフライン'],
        never: ['never', '未接続'],
    };

    const row = (label, valueNode) => {
        const r = el('div', 'kv');
        r.appendChild(el('dt', null, label));
        const dd = el('dd');
        dd.appendChild(valueNode);
        r.appendChild(dd);
        return r;
    };

    const flag = (value, onText, offText) => {
        if (value === null) return el('span', 'flag unknown', '—');
        return el('span', 'flag ' + (value ? 'on' : 'off'), value ? onText : offText);
    };

    // Clock drift = device clock minus server clock, as reported by the device's last heartbeat.
    const fmtDur = (s) => {
        const a = Math.abs(s);
        if (a < 60) return `${a}秒`;
        if (a < 3600) return `${Math.floor(a / 60)}分${a % 60}秒`;
        return `${Math.floor(a / 3600)}時間${Math.floor((a % 3600) / 60)}分`;
    };

    function clockValue(d) {
        const off = d.clock_offset_sec;
        if (off === null || off === undefined) return el('span', 'flag unknown', '—');
        const sign = off > 0 ? '+' : off < 0 ? '−' : '±';
        const text = `${sign}${fmtDur(off)}`;
        const dir = off > 0 ? '（端末が進んでいます）' : off < 0 ? '（端末が遅れています）' : '';
        let n;
        if (d.state !== 'online') {
            n = el('span', 'flag unknown', `${text}（最終通信時点）`);   // an offline value is old news
        } else if (d.clock_warn) {
            n = el('span', 'flag off', `⚠ ${text}${dir} 時計を確認してください`);
        } else {
            n = el('span', 'flag on', `${text}${dir}`);
        }
        if (d.device_time) n.title = `端末の時刻: ${d.device_time}`;
        return n;
    }

    function card(d) {
        const [stateClass, stateText] = STATE[d.state] || STATE.never;
        const c = el('article', 'device-card ' + stateClass);
        c.dataset.device = d.device_name;

        const head = el('div', 'device-head');
        head.appendChild(el('h3', null, d.device_name));
        const pill = el('span', 'status-pill ' + stateClass);
        pill.appendChild(el('span', 'dot'));
        pill.appendChild(document.createTextNode(stateText));
        head.appendChild(pill);
        c.appendChild(head);

        const dl = el('dl', 'kvs');
        dl.appendChild(row('AI検知プログラム', flag(d.detection_running, '実行中', '停止')));
        dl.appendChild(row('音声再生プログラム', flag(d.player_running, '実行中', '停止')));
        const seen = d.last_seen_at ? `${d.last_seen_at}（${ago(d.seconds_since)}）` : '通信なし';
        dl.appendChild(row('最終通信', el('span', null, seen)));
        dl.appendChild(row('端末の時計のずれ', clockValue(d)));
        dl.appendChild(row('最後のイベント', el('span', null, d.last_event_at || 'なし')));
        c.appendChild(dl);

        // Announcement setting
        const box = el('div', 'announce');
        const top = el('div', 'announce-top');
        top.appendChild(el('span', 'announce-label', '音声アナウンス'));
        const sw = el('button', 'switch ' + (d.announce_enabled ? 'on' : 'off'));
        sw.type = 'button';
        sw.setAttribute('role', 'switch');
        sw.setAttribute('aria-checked', String(d.announce_enabled));
        sw.setAttribute('aria-label', `${d.device_name}の音声アナウンス`);
        sw.appendChild(el('span', 'knob'));
        sw.appendChild(el('span', 'switch-text', d.announce_enabled ? 'ON' : 'OFF'));
        sw.addEventListener('click', () => toggle(d, sw));
        top.appendChild(sw);
        box.appendChild(top);

        let sync;
        if (d.state === 'never') {
            sync = el('span', 'sync pending', '端末が未接続のため、接続後に反映されます');
        } else if (d.synced && d.state === 'online') {
            sync = el('span', 'sync ok', '反映済み');
        } else if (d.synced) {
            sync = el('span', 'sync stale', `オフライン（最後に確認した設定: ${d.applied_announce ? 'ON' : 'OFF'}）`);
        } else if (d.state === 'online') {
            sync = el('span', 'sync pending', `反映待ち（端末は現在 ${d.applied_announce ? 'ON' : 'OFF'}）`);
        } else {
            sync = el('span', 'sync stale', `オフライン・反映待ち（最後に確認した設定: ${d.applied_announce ? 'ON' : 'OFF'}）`);
        }
        box.appendChild(sync);
        c.appendChild(box);

        const foot = el('div', 'device-foot');
        const re = el('button', 'link-btn', 'トークンを再発行');
        re.type = 'button';
        re.addEventListener('click', () => reissue(d.device_name));
        foot.appendChild(re);
        c.appendChild(foot);
        return c;
    }

    function render(data) {
        meta.textContent = `サーバー時刻: ${data.server_time}（5秒ごとに自動更新・${data.offline_after_sec}秒通信がなければオフライン）`;
        grid.replaceChildren();
        if (data.devices.length === 0) {
            grid.appendChild(el('p', 'empty panel', '登録された端末がありません。下のフォームから登録してください。'));
            return;
        }
        data.devices.forEach((d) => grid.appendChild(card(d)));
    }

    async function load() {
        if (busy) return;
        try {
            const res = await fetch('api/admin/devices.php', { headers: { Accept: 'application/json' } });
            if (res.status === 401) { location.href = 'login.php'; return; }
            if (!res.ok) throw new Error('HTTP ' + res.status);
            render(await res.json());
            showError('');
        } catch (e) {
            showError('端末の状態を取得できませんでした。しばらくして再読み込みしてください。');
        }
    }

    async function toggle(d, btn) {
        const next = !d.announce_enabled;
        const msg = next
            ? `${d.device_name} の音声アナウンスをONにします。`
            : `${d.device_name} の音声アナウンスをOFFにします。\n逆走を検知しても音は鳴りません（検知とイベント記録は続きます）。`;
        if (!window.confirm(msg)) return;
        busy = true;
        btn.disabled = true;
        try {
            await post('api/admin/device_settings.php', { device_name: d.device_name, announce_enabled: next });
            showError('');
        } catch (e) {
            showError('設定を変更できませんでした。');
        } finally {
            busy = false;
            load();
        }
    }

    function showToken(title, token) {
        document.getElementById('token-title').textContent = title;
        document.getElementById('token-value').textContent = token;
        tokenBox.hidden = false;
        tokenBox.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    function hideToken() {
        document.getElementById('token-value').textContent = '';
        tokenBox.hidden = true;
    }

    async function reissue(name) {
        if (!window.confirm(`${name} のトークンを再発行します。\n古いトークンは直ちに無効になり、端末側でトークンの更新が必要です。`)) return;
        try {
            const r = await post('api/admin/device_register.php', { device_name: name, action: 'reissue' });
            showToken(`${name} の新しいトークン`, r.token);
            showError('');
        } catch (e) {
            showError('トークンを再発行できませんでした。');
        }
        load();
    }

    document.getElementById('register-form').addEventListener('submit', async (ev) => {
        ev.preventDefault();
        const input = document.getElementById('new-device');
        const name = input.value.trim();
        try {
            const r = await post('api/admin/device_register.php', { device_name: name, action: 'register' });
            showToken(`${name} を登録しました`, r.token);
            input.value = '';
            showError('');
        } catch (e) {
            showError(e.message === 'device already registered'
                ? 'その端末名はすでに登録されています。'
                : '端末を登録できませんでした。端末名を確認してください。');
        }
        load();
    });

    document.getElementById('token-copy').addEventListener('click', async (ev) => {
        const text = document.getElementById('token-value').textContent;
        try {
            await navigator.clipboard.writeText(text);
            ev.target.textContent = 'コピーしました';
        } catch (e) {
            ev.target.textContent = '手動で選択してコピーしてください';
        }
        setTimeout(() => { ev.target.textContent = 'コピー'; }, 2500);
    });
    document.getElementById('token-close').addEventListener('click', hideToken);

    load();
    setInterval(load, POLL_MS);
})();
