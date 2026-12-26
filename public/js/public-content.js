(() => {
    'use strict';
    const {esc, safeUrl, num, date, get, card, player} = window.YF;
    const API = '/api/v1/public';
    const $ = id => document.getElementById(id);
    const {section, slug} = $('page').dataset;
    const kind = {pages: 'page', applications: 'application', 'audio-video': null}[section];
    async function request(url, options = {}) {
        const response = await fetch(API + url, {
            credentials: 'same-origin',
            ...options,
            headers: {Accept: 'application/json', ...(options.headers || {})}
        });
        if (!response.ok) throw new Error('Request failed: ' + response.status);
        return response.json();
    }
    const stores = {official: 'وب‌سایت رسمی', appstore: 'اپ استور', googleplay: 'گوگل پلی', cafebazaar: 'کافه بازار', direct: 'دانلود مستقیم'};
    const key = s => String(s || '').replace(/_/g, '');
    const storeName = s => stores[key(s)] || s || '';
    const badge = s => '<span class="store ' + esc(key(s)) + '" title="' + esc(storeName(s)) + '">' + esc(({appstore: 'A', googleplay: 'G', cafebazaar: 'ب'})[key(s)] || '•') + '</span>';
    const stars = v => '<span class="stars" style="--v:' + Math.min(5, Math.max(0, Number(v) || 0)) + '" role="img" aria-label="' + num(v) + ' از ۵"></span>';

    // Keeps basic formatting and drops everything executable.
    const clean = html => {
        const doc = new DOMParser().parseFromString(String(html || '').replace(/\n(?!\s*<)/g, '<br>'), 'text/html');
        const allowed = ['P','BR','H2','H3','H4','STRONG','B','EM','I','U','UL','OL','LI','BLOCKQUOTE','A','IMG','HR','TABLE','THEAD','TBODY','TR','TH','TD'];
        [...doc.body.querySelectorAll('*')].reverse().forEach(node => {
            if (!allowed.includes(node.tagName)) {
                if (/^(SCRIPT|STYLE|IFRAME|OBJECT|EMBED|FORM|SVG|MATH)$/i.test(node.tagName)) node.remove();
                else node.replaceWith(...node.childNodes);
                return;
            }
            [...node.attributes].forEach(a => {
                if ((a.name === 'href' || a.name === 'src') && safeUrl(a.value)) return;
                if (!['alt', 'title', 'colspan', 'rowspan'].includes(a.name)) node.removeAttribute(a.name);
            });
        });
        return doc.body.innerHTML;
    };
    const block = (id, title, html) => html ? '<section id="' + id + '"><h2>' + title + '</h2>' + html + '</section>' : '';
    const fail = text => { $('content-list').innerHTML = '<p class="empty">' + text + '</p>'; };

    function application(app) {
        const list = name => Array.isArray(app[name]) ? app[name] : [];
        const icon = safeUrl(app.icon?.url);
        const meta = [app.author, app.view_count != null ? num(app.view_count) + ' بازدید' : '', date(app.published_at),
            (app.categories || []).map(c => c.name).filter(Boolean).join('، ')].filter(Boolean);
        const file = (f, label) => '<a class="button ghost" href="' + esc(safeUrl(f.url)) + '" download>' + esc(label || f.original_name) + '</a>';
        const translations = Object.entries({fa: 'فارسی', ur: 'اردو', en: 'English'}).filter(([k]) => app.prayer_translations?.[k]);
        const prayer = (app.prayer_text ? '<div class="arabic" lang="ar">' + clean(app.prayer_text) + '</div>' : '') +
            (translations.length ? '<div class="tabs" role="tablist">' + translations.map(([k, label], i) => '<button role="tab" data-tab="' + k + '" aria-selected="' + !i + '">' + label + '</button>').join('') + '</div>' +
                translations.map(([k], i) => '<div class="panel" data-panel="' + k + '" lang="' + k + '" dir="' + (k === 'en' ? 'ltr' : 'rtl') + '"' + (i ? ' hidden' : '') + '>' + clean(app.prayer_translations[k]) + '</div>').join('') : '');
        const audio = (app.audio || []).map(a => '<div class="track"><span>' + esc(a.original_name) + '</span><audio controls preload="none" src="' + esc(safeUrl(a.url)) + '"></audio></div>').join('');
        const downloads = (app.downloads || []).map(d => '<a class="button" href="' + esc(safeUrl(d.url)) + '" rel="noopener" target="_blank">' + badge(d.store) + esc(d.label || storeName(d.store)) + '</a>').join('');
        const files = (app.prayer_pdfs || []).map(f => file(f, 'متن دعا (PDF)')).join('') + (app.audio || []).map(f => file(f, 'دانلود ' + f.original_name)).join('');
        const ratings = list('store_ratings').map(r => '<li>' + badge(r.store) + esc(storeName(r.store)) + ' ' + stars(r.rating) + ' <small>' + (r.total_votes != null ? num(r.total_votes) + ' رأی' : '') + '</small></li>').join('');
        const score = app.average_rating != null
            ? '<div class="score"><strong>' + num(app.average_rating) + '</strong>' + stars(app.average_rating) +
              '<small>' + [app.total_votes != null ? num(app.total_votes) + ' رأی' : '', app.installation_count != null ? num(app.installation_count) + ' نصب' : ''].filter(Boolean).join('، ') + '</small></div>' : '';
        const tech = Object.entries({'نسخه': app.version, 'سیستم‌عامل': (app.platforms || []).join('، '), 'شناسه بسته': app.package_identifier, ...(app.technical_info || {})})
            .filter(([, v]) => v).map(([k, v]) => '<dt>' + esc(k) + '</dt><dd>' + esc(v) + '</dd>').join('');

        return '<div class="app-head">' + (icon ? '<img src="' + esc(icon) + '" alt="">' : '<span class="ph"></span>') +
            '<div><p class="meta">' + meta.map(m => '<span>' + esc(m) + '</span>').join('') + '</p><p class="lead">' + esc(app.excerpt) + '</p></div></div>' +
            (app.screenshots?.length ? '<div class="shots">' + app.screenshots.map(s => '<img src="' + esc(safeUrl(s.url)) + '" alt="تصویر ' + esc(app.title) + '" loading="lazy">').join('') + '</div>' : '') +
            block('about', 'توضیحات', clean(app.description || app.body)) +
            block('download', 'دریافت نرم‌افزار', downloads && '<div class="actions">' + downloads + '</div>') +
            block('files', 'دریافت دعا و صوت', files && '<div class="actions">' + files + '</div>') +
            block('listen', 'پخش آنلاین', audio) +
            block('prayer', 'متن دعا و ترجمه', prayer) +
            block('rating', 'امتیاز کاربران', score + (ratings && '<ul class="ratings">' + ratings + '</ul>')) +
            block('reviews', 'تجربه و دیدگاه کاربران', list('experiences').length && '<div class="cards">' + list('experiences').map(r => '<blockquote class="card"><strong>' + esc(r.display_name) + '</strong> ' + (r.rating != null ? stars(r.rating) : '') + '<p>' + esc(r.body) + '</p><small>' + (r.source_store ? badge(r.source_store) + esc(storeName(r.source_store)) : '') + '</small></blockquote>').join('') + '</div>') +
            block('faq', 'سوالات متداول', list('faqs').map(f => '<details><summary>' + esc(f.question) + '</summary><div>' + clean(f.answer) + '</div></details>').join('')) +
            block('changelog', 'تاریخچه به‌روزرسانی', list('updates').map(c => '<article><h3>' + esc(c.title || 'نسخه ' + c.version) + '</h3><small>' + esc([c.version, c.platform, date(c.released_at)].filter(Boolean).join('، ')) + '</small>' + clean(c.body) + '</article>').join('')) +
            block('tech', 'شناسنامه فنی', tech && '<dl>' + tech + '</dl>') +
            block('privacy', 'حریم خصوصی', clean(app.privacy_policy)) +
            block('report', 'گزارش خطا یا پیشنهاد', '<form class="report" id="report-form"><label>موضوع<select name="type"><option value="error">گزارش خطا</option><option value="suggestion">پیشنهاد</option></select></label><label>نام یا نام مستعار<input name="name" maxlength="120"></label><label>ایمیل (اختیاری)<input type="email" name="email" maxlength="255"></label><label>پیام (دست‌کم ۱۰ حرف)<textarea name="message" rows="5" required minlength="10" maxlength="5000"></textarea></label><button class="button">ارسال پیام</button><p role="status"></p></form>') +
            '<div id="linked"></div>' +
            block('related', 'سایر نرم‌افزارهای مذهبی یافاطمه', app.related_applications?.length && '<div class="cards apps">' + app.related_applications.map(a => card(a, 'application')).join('') + '</div>');
    }

    async function detail() {
        const {data: item} = await get('/' + section + '/' + encodeURIComponent(decodeURIComponent(slug)) + '?locale=fa');
        $('content-title').textContent = item.title;
        $('content-list').hidden = true;
        const node = $('content-detail');
        node.hidden = false;
        if (section !== 'applications') {
            const image = safeUrl((section === 'pages' ? item.media : item.cover_image)?.url);
            node.innerHTML = (section === 'audio-video' ? player(item) : '') +
                (image && item.type !== 'video' ? '<img class="featured" src="' + esc(image) + '" alt="">' : '') +
                '<div class="prose">' + clean(item.body || item.excerpt) + '</div>';
            return;
        }
        node.innerHTML = application(item);
        node.addEventListener('click', e => {
            const tab = e.target.dataset.tab;
            if (!tab) return;
            node.querySelectorAll('[data-tab]').forEach(b => b.setAttribute('aria-selected', String(b.dataset.tab === tab)));
            node.querySelectorAll('[data-panel]').forEach(p => p.hidden = p.dataset.panel !== tab);
        });
        const base = '/applications/' + encodeURIComponent(item.slug);
        const form = $('report-form');
        form.onsubmit = async e => {
            e.preventDefault();
            const status = form.querySelector('[role=status]');
            try {
                await request(base + '/reports', {method: 'POST', headers: {'Content-Type': 'application/json'}, body: JSON.stringify({...Object.fromEntries(new FormData(form)), locale: 'fa'})});
                form.reset();
                status.textContent = 'پیام شما ثبت شد.';
            } catch (_) { status.textContent = 'ارسال نشد. متن پیام را بررسی و کمی بعد دوباره تلاش کنید.'; }
        };
        fetch('/api/v1/public' + base + '/views?locale=fa', {method: 'POST', headers: {Accept: 'application/json'}}).catch(() => {});
        get(base + '/content?locale=fa&per_page=24').then(({data}) => {
            $('linked').innerHTML = block('media', 'نواها و ویدئوهای این نرم‌افزار', data.length && '<div class="cards">' + data.map(m => card(m)).join('') + '</div>');
        }).catch(() => {});
    }

    let page = 1;
    let token = 0;
    async function listing(append = false) {
        const mine = ++token;
        page = append ? page + 1 : 1;
        const params = new URLSearchParams({locale: 'fa', per_page: '24', page});
        if (section === 'audio-video') {
            for (const [key, id] of [['type', 'media-type'], ['category', 'media-category'], ['sort', 'media-sort']]) if ($(id).value) params.set(key, $(id).value);
        }
        try {
            const {data, meta} = await get('/' + section + '?' + params);
            if (mine !== token) return; // a newer filter choice replaced this request
            const html = data.map(item => card(item, kind)).join('');
            if (append) $('content-list').insertAdjacentHTML('beforeend', html);
            else $('content-list').innerHTML = html || '<p class="empty">موردی پیدا نشد.</p>';
            $('more').hidden = meta.current_page >= meta.last_page;
        } catch (_) { if (mine === token) fail('دریافت اطلاعات ممکن نشد. دوباره تلاش کنید.'); }
    }

    (async () => {
        if (slug) {
            try { await detail(); }
            catch (e) { fail(e.status === 404 ? 'این صفحه پیدا نشد.' : 'دریافت اطلاعات ممکن نشد. دوباره تلاش کنید.'); }
            return;
        }
        if (section === 'audio-video') {
            $('filters').hidden = false;
            $('media-type').value = new URLSearchParams(location.search).get('type') || '';
            await get('/categories?locale=fa').then(({data}) => data.filter(c => ['audio', 'video', 'content'].includes(c.scope) && c.slug)
                .forEach(c => $('media-category').add(new Option(c.name, c.slug)))).catch(() => {});
            $('filters').addEventListener('change', () => listing());
        }
        $('more').addEventListener('click', () => listing(true));
        listing();
    })();
})();
