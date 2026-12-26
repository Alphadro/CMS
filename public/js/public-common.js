window.YF = (() => {
    'use strict';
    const esc = v => String(v ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    const safeUrl = v => {
        if (!v) return '';
        try { const u = new URL(v, location.origin); return ['http:', 'https:', 'mailto:'].includes(u.protocol) ? u.href : ''; }
        catch (_) { return ''; }
    };
    const num = v => Number(v || 0).toLocaleString('fa-IR');
    const date = v => v ? new Date(v).toLocaleDateString('fa-IR') : '';
    const get = async path => {
        const res = await fetch('/api/v1/public' + path, {headers: {Accept: 'application/json'}});
        if (!res.ok) { const e = new Error('HTTP ' + res.status); e.status = res.status; throw e; }
        return res.json();
    };
    const sections = {page: 'pages', application: 'applications', audio: 'audio-video', video: 'audio-video'};
    const player = item => {
        const url = safeUrl(item.media?.url);
        if (!url) return '';
        if (item.type === 'audio') return '<audio controls preload="none" src="' + esc(url) + '"></audio>';
        if (item.type === 'video') return '<video controls preload="none" src="' + esc(url) + '"' + (item.cover_image ? ' poster="' + esc(safeUrl(item.cover_image.url)) + '"' : '') + '></video>';
        return '';
    };
    const card = (item, kind) => {
        kind = kind || item.type || 'page';
        const href = '/' + sections[kind] + '/' + encodeURIComponent(item.slug || '');
        const image = safeUrl(kind === 'application' ? item.icon?.url : kind === 'page' ? item.media?.url : item.cover_image?.url);
        const meta = kind === 'application'
            ? [item.average_rating != null ? '★ ' + num(item.average_rating) : '', item.version ? 'نسخه ' + esc(item.version) : ''].filter(Boolean).join('، ')
            : kind === 'audio' ? 'صوت' : kind === 'video' ? 'ویدئو' : date(item.published_at);
        return '<article class="card ' + kind + '"><a href="' + href + '">' +
            (image ? '<img src="' + esc(image) + '" alt="" loading="lazy">' : '<span class="ph" aria-hidden="true"></span>') +
            '<h3>' + esc(item.title) + '</h3></a><small>' + meta + '</small><p>' + esc(item.excerpt) + '</p>' +
            (kind === 'audio' || kind === 'video' ? player(item) : '') + '</article>';
    };
    return {esc, safeUrl, num, date, get, card, player};
})();

(() => {
    'use strict';
    const {esc, safeUrl, get} = window.YF;
    const toggle = document.getElementById('menu-toggle');
    const menu = document.getElementById('menu');
    toggle.addEventListener('click', () => toggle.setAttribute('aria-expanded', String(menu.classList.toggle('open'))));

    get('/menus/main/fa').then(({data}) => {
        if (!data.items?.length) return;
        const flat = (nodes, depth) => nodes.flatMap(i => ['<a class="' + (depth ? 'sub' : '') + '" href="' + esc(safeUrl(i.url) || '#') + '">' + esc(i.label) + '</a>', ...flat(i.children || [], depth + 1)]);
        menu.innerHTML = flat(data.items, 0).join('');
    }).catch(() => {});

    get('/settings').then(({data = {}}) => {
        const set = (id, value) => { const el = document.getElementById(id); if (el && value) el.textContent = value; };
        if (data.site_name) document.querySelectorAll('[data-site-name]').forEach(el => el.textContent = data.site_name);
        const logo = safeUrl(data.logo_url);
        if (logo) document.querySelectorAll('.brand-mark').forEach(el => { el.style.cssText = 'background:url("' + logo + '") center/contain no-repeat;border-radius:0'; });
        set('hero-title', data.hero_title);
        set('hero-subtitle', data.hero_subtitle);
        set('about-text', data.about_text);
        const email = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(data.site_email || data.contact_email || '') ? (data.site_email || data.contact_email) : '';
        const footer = document.getElementById('footer-email');
        if (email) { footer.href = 'mailto:' + email; footer.textContent = email; }
        const info = document.querySelector('[data-contact-info]');
        if (info) info.textContent = [data.contact_phone, email, data.contact_address].filter(Boolean).join(' | ');
    }).catch(() => {});

})();
