(() => {
    const API = '/api/v1/public';
    const locale = 'fa';
    const $ = id => document.getElementById(id);
    const esc = value => String(value ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    const path = decodeURIComponent(location.pathname).replace(/\/+$/, '') || '/';
    const segments = path.split('/').filter(Boolean);
    const section = segments[0] || '';
    const slug = segments[1] || '';
    const config = {
        pages: {title:'مطالب و صفحات', endpoint:'/pages', detail:'/pages/', kind:'page'},
        applications: {title:'اپلیکیشن‌ها', endpoint:'/applications', detail:'/applications/', kind:'application'},
        'audio-video': {title:'آرشیو صوت و تصویر', endpoint:'/audio-video', detail:'/audio-video/', kind:'media'}
    };
    const current = config[section];
    const formatCard = (item, kind) => {
        const title = esc(item.title || 'بدون عنوان');
        const description = esc(item.excerpt || item.description || '');
        const typeLabel = kind === 'application' ? 'اپلیکیشن' : kind === 'media' ? (item.type === 'audio' ? 'صوت' : 'ویدئو') : 'مطلب';
        const url = current.detail + encodeURIComponent(item.slug || '');
        const image = item.icon?.url || item.media?.url;
        return '<article class="content-card"><a href="'+url+'">'+(image ? '<img class="card-image" src="'+esc(image)+'" alt="" loading="lazy">' : '<div class="card-image" aria-hidden="true">✿</div>')+'<div class="card-body"><div class="card-meta">'+typeLabel+'</div><h2>'+title+'</h2><p>'+description+'</p></div></a></article>';
    };
    async function request(url) {
        const response = await fetch(API + url, {headers:{Accept:'application/json'}});
        if (!response.ok) throw new Error('Request failed: '+response.status);
        return response.json();
    }
    function fail(message) { $('content-list').innerHTML = '<div class="empty-state">'+esc(message)+'</div>'; }
    async function init() {
        $('menu-toggle').addEventListener('click', () => {
            const open = $('mobile-menu').classList.toggle('open');
            $('menu-toggle').setAttribute('aria-expanded', String(open));
        });
        if (!current) { $('content-title').textContent='صفحه پیدا نشد'; fail('نشانی درخواستی معتبر نیست.'); return; }
        $('content-title').textContent = current.title;
        $('content-breadcrumb').textContent = current.title;
        document.title = current.title + ' | یافاطمه';
        try {
            if (!slug) {
                const result = await request(current.endpoint+'?locale='+locale+'&per_page=30');
                const items = Array.isArray(result.data) ? result.data : [];
                $('content-list').innerHTML = items.length ? items.map(item=>formatCard(item,current.kind)).join('') : '<div class="empty-state">محتوای منتشرشده‌ای برای نمایش وجود ندارد.</div>';
                return;
            }
            const result = await request(current.detail+encodeURIComponent(slug)+'?locale='+locale);
            const item = result.data;
            if (!item) throw new Error('Missing content');
            $('content-title').textContent = item.title || current.title;
            $('content-description').textContent = item.excerpt || '';
            $('content-breadcrumb').textContent = item.title || current.title;
            $('content-list').hidden = true;
            const detail = $('content-detail');
            detail.hidden = false;
            const media = item.media?.url || item.icon?.url;
            detail.innerHTML = (media ? '<img class="detail-image" src="'+esc(media)+'" alt="'+esc(item.title)+'">' : '') +
                '<div class="detail-meta">'+esc(current.title)+'</div><div class="detail-body">'+(item.body || item.description || item.excerpt || '').replace(/<script\b[^>]*>[\s\S]*?<\/script>/gi,'')+'</div>';
            if (current.kind === 'application' && Array.isArray(item.downloads) && item.downloads.length) {
                detail.insertAdjacentHTML('beforeend','<section class="download-list"><h2>دریافت اپلیکیشن</h2>'+item.downloads.map(d=>'<a class="button button-outline" href="'+esc(d.url)+'" rel="noopener noreferrer" target="_blank">'+esc(d.label || d.platform || d.store || 'دریافت')+'</a>').join(' ')+'</section>');
            }
        } catch (_) { fail('بارگذاری محتوا با مشکل روبه‌رو شد. لطفاً کمی بعد دوباره تلاش کنید.'); }
    }
    init();
})();