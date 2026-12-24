/* Validasi per kotak isian, label tabel untuk HP, dan pembaruan otomatis panel. */
(() => {
    const cfg = JSON.parse(document.getElementById('form-config').textContent);

    // ---------- Pesan error di bawah tiap kotak ----------
    const formKey = (form) => {
        const method = form.querySelector('input[name="_method"]')?.value || form.getAttribute('method') || 'GET';
        return method.toUpperCase() + ' ' + new URL(form.getAttribute('action'), location.href).pathname;
    };
    const postForms = () => [...document.querySelectorAll('form')].filter((f) => (f.getAttribute('method') || '').toUpperCase() === 'POST');
    // Satu grup radio diwakili tombol pertamanya
    const radioHead = (el) => el.form.querySelector(`input[type="radio"][name="${el.name}"]`);
    const isField = (el) => el.name && !el.disabled && !['hidden', 'submit', 'button'].includes(el.type) && el.tagName !== 'BUTTON'
        && (el.type !== 'radio' || el === radioHead(el));
    const host = (el) => el.closest('.input-group') || el.closest('.star-rating') || el.closest('.form-check') || el;

    const message = (key, el, values = {}) => {
        const name = el.name.replace(/\]$/, '').split(/[[\]]+/).pop();
        const label = cfg.atribut[name] || name.replaceAll('_', ' ');
        let text = cfg.pesan[key]
            .replaceAll(':Attribute', label.charAt(0).toUpperCase() + label.slice(1))
            .replaceAll(':attribute', label);
        for (const [k, v] of Object.entries(values)) text = text.replaceAll(':' + k, v);
        return text;
    };

    const clearError = (el) => {
        el.classList.remove('is-invalid');
        el.removeAttribute('aria-invalid');
        const next = host(el).nextElementSibling;
        if (next?.classList.contains('field-error')) next.remove();
    };
    const showError = (el, text) => {
        clearError(el);
        el.classList.add('is-invalid');
        el.setAttribute('aria-invalid', 'true');
        const div = document.createElement('div');
        div.className = 'invalid-feedback d-block field-error';
        div.setAttribute('role', 'alert');
        div.textContent = text;
        host(el).after(div);
    };

    const check = (el) => {
        if (el.type === 'radio') return el.required && !el.form.elements[el.name].value ? message('required', el) : null;
        const value = el.type === 'password' ? el.value : el.value.trim();
        if (el.type === 'checkbox') return null;
        if (value === '') return el.required ? message('required', el) : null;
        if (el.type === 'email' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)) return message('email', el);
        if (el.minLength > 0 && value.length < el.minLength) return message('min_string', el, { min: el.minLength });
        if (el.type === 'number') {
            if (el.min !== '' && Number(value) < Number(el.min)) return message('min_numeric', el, { min: el.min });
            if (el.max !== '' && Number(value) > Number(el.max)) return message('max_numeric', el, { max: el.max });
        }
        if (el.name === 'password_confirmation' && value !== el.form.elements.password.value) return cfg.pesan.confirmed;
        return null;
    };

    // Matikan balon bawaan browser (bahasanya ikut browser, bukan ikut web)
    postForms().forEach((f) => { f.noValidate = true; });

    document.addEventListener('submit', (e) => {
        const form = e.target;
        if ((form.getAttribute('method') || '').toUpperCase() !== 'POST') return;
        let first = null;
        [...form.elements].filter(isField).forEach((el) => {
            const text = check(el);
            if (text) { showError(el, text); first ??= el; } else { clearError(el); }
        });
        if (first) {
            e.preventDefault();
            e.stopPropagation();
            first.focus();
            return;
        }
        let marker = form.querySelector('input[name="_form"]');
        if (!marker) {
            marker = Object.assign(document.createElement('input'), { type: 'hidden', name: '_form' });
            form.append(marker);
        }
        marker.value = formKey(form);
    }, true);

    document.addEventListener('input', (e) => {
        const el = e.target.type === 'radio' ? radioHead(e.target) : e.target;
        if (el.classList?.contains('is-invalid') && !check(el)) clearError(el);
    });

    // Tampilkan lagi isian terakhir dan error dari server di form yang tadi dikirim
    const target = cfg.form ? postForms().find((f) => formKey(f) === cfg.form) : null;
    const flatten = (obj, prefix = '') => Object.entries(obj ?? {}).flatMap(([k, v]) => {
        const name = prefix ? `${prefix}[${k}]` : k;
        return v !== null && typeof v === 'object' ? flatten(v, name) : [[name, v ?? '']];
    });
    if (target) {
        const old = Object.fromEntries(flatten(cfg.lama));
        [...target.elements].forEach((el) => {
            if (!el.name || el.type === 'hidden' || el.type === 'password') return;
            if (el.type === 'checkbox') el.checked = el.name in old;
            else if (el.type === 'radio') el.checked = String(old[el.name]) === el.value;
            else if (el.name in old) el.value = old[el.name];
        });
    }
    let firstError = null;
    Object.entries(cfg.errors).forEach(([key, texts]) => {
        const [head, ...rest] = key.split('.');
        let name = head + rest.map((r) => `[${r}]`).join('');
        if (key === 'password' && texts[0] === cfg.pesan.confirmed) name = 'password_confirmation';
        const field = (target ? [target] : postForms())
            .flatMap((f) => [...f.elements]).find((el) => el.name === name && isField(el));
        if (!field) return;
        showError(field, texts[0]);
        firstError ??= field;
        document.querySelectorAll('[data-error-key]').forEach((el) => { if (el.dataset.errorKey === key) el.remove(); });
    });
    document.querySelectorAll('[data-error-summary]').forEach((box) => { if (!box.querySelector('[data-error-key]')) box.remove(); });
    // Ingat tab terakhir; tab berisi isian yang salah selalu didahulukan
    document.querySelectorAll('[data-remember-tab]').forEach((nav) => {
        const key = 'tab-' + nav.dataset.rememberTab;
        const pane = firstError?.closest('.tab-pane')?.id;
        const saved = pane ? '#' + pane : sessionStorage.getItem(key);
        nav.addEventListener('shown.bs.tab', (e) => sessionStorage.setItem(key, e.target.dataset.bsTarget));
        const button = [...nav.querySelectorAll('[data-bs-toggle="tab"]')].find((b) => b.dataset.bsTarget === saved);
        if (button) window.bootstrap?.Tab.getOrCreateInstance(button).show();
    });
    if (firstError) {
        firstError.closest('.collapse')?.classList.add('show');
        firstError.focus({ preventScroll: true });
        firstError.scrollIntoView({ block: 'center' });
    }

    // ---------- Pembaruan otomatis bagian [data-live] ----------
    const regions = (root) => new Map([...root.querySelectorAll('[data-live]')].map((el) => [el.dataset.live, el]));
    const seen = new Map([...regions(document)].map(([k, el]) => [k, el.innerHTML]));

    // Label kolom untuk tampilan kartu di HP
    const labelTables = (root) => root.querySelectorAll('table').forEach((table) => {
        const heads = [...table.querySelectorAll('thead th')].map((th) => th.textContent.trim());
        table.querySelectorAll('tbody > tr').forEach((tr) => {
            [...tr.children].forEach((td, i) => { if (!td.hasAttribute('colspan')) td.dataset.label = heads[i] ?? ''; });
        });
    });
    labelTables(document);

    const typing = () => postForms().some((f) => [...f.elements].some((el) => isField(el) && 'defaultValue' in el && el.value !== el.defaultValue));

    const refresh = async () => {
        if (document.hidden) return;
        try {
            const res = await fetch(location.href, { headers: { Accept: 'text/html' }, credentials: 'same-origin' });
            if (res.redirected) { if (!typing()) location.reload(); return; }
            if (!res.ok) return;
            const fresh = regions(new DOMParser().parseFromString(await res.text(), 'text/html'));
            const current = regions(document);
            if ([...fresh.keys()].join() !== [...current.keys()].join()) { if (!typing()) location.reload(); return; }
            current.forEach((el, key) => {
                const html = fresh.get(key).innerHTML;
                if (html === seen.get(key) || el.contains(document.activeElement)) return;
                el.innerHTML = html;
                seen.set(key, html);
                labelTables(el);
                el.querySelectorAll('form').forEach((f) => { f.noValidate = true; });
            });
        } catch { /* koneksi putus sebentar: dicoba lagi di putaran berikutnya */ }
    };
    if (seen.size) {
        setInterval(refresh, 15000);
        document.addEventListener('visibilitychange', refresh);
    }
})();
