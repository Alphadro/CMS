(() => {
    const API = '/api/v1/public';
    const locale = 'fa';
    const $ = id => document.getElementById(id);
    const esc = value => String(value ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    const safeUrl = value => {
        try {
            const url = new URL(value, location.origin);
            return ['http:', 'https:'].includes(url.protocol) ? url.href : '';
        } catch (_) { return ''; }
    };
    // Keep rich-text formatting while removing executable elements, event handlers and unsafe URL schemes.
    const cleanHtml = html => {
        const doc = new DOMParser().parseFromString(String(html || ''), 'text/html');
        const allowed = new Set(['P','BR','H2','H3','H4','STRONG','B','EM','I','U','UL','OL','LI','BLOCKQUOTE','A','IMG','HR','TABLE','THEAD','TBODY','TR','TH','TD']);
        const visit = parent => {
            [...parent.children].forEach(node => {
                if (!allowed.has(node.tagName)) {
                    if (['SCRIPT','STYLE','IFRAME','OBJECT','EMBED','FORM','INPUT','BUTTON','SVG','MATH'].includes(node.tagName)) node.remove();
                    else { visit(node); node.replaceWith(...node.childNodes); }
                    return;
                }
                [...node.attributes].forEach(attr => {
                    const name = attr.name.toLowerCase();
                    if (name.startsWith('on') || name === 'style' || name === 'srcdoc') node.removeAttribute(attr.name);
                    else if (['href','src'].includes(name)) {
                        const url = safeUrl(attr.value);
                        if (url) node.setAttribute(name, url); else node.removeAttribute(name);
                    } else if (!['alt','title','colspan','rowspan','target','rel'].includes(name)) node.removeAttribute(attr.name);
                });
                if (node.tagName === 'A') { node.setAttribute('rel','noopener noreferrer'); if (node.getAttribute('target') === '_blank') node.setAttribute('target','_blank'); }
                if (node.tagName === 'IMG') { node.setAttribute('loading','lazy'); node.setAttribute('decoding','async'); }
                visit(node);
            });
        };
        visit(doc.body);
        return doc.body.innerHTML;
    };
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
    const formatCard = item => {
        const title = esc(item.title || 'بدون عنوان');
        const description = esc(item.excerpt || item.description || '');
        const typeLabel = current.kind === 'application' ? 'اپلیکیشن' : current.kind === 'media' ? (item.type === 'audio' ? 'صوت' : 'ویدئو') : 'مطلب';
        const url = current.detail + encodeURIComponent(item.slug || '');
        const imageSource = item.icon?.url || (current.kind === 'media' ? item.cover_image?.url : current.kind === 'page' ? item.media?.url : null);
        const image = imageSource ? safeUrl(imageSource) : '';
        const imageMarkup = image
            ? '<img class="card-image" src="'+esc(image)+'" alt="" loading="lazy" decoding="async">'
            : '<div class="card-image" aria-hidden="true">✿</div>';
        const applicationMeta = current.kind === 'application'
            ? '<div class="card-meta">'+[item.version ? 'نسخه '+esc(item.version) : '', Array.isArray(item.platforms) ? item.platforms.map(esc).join(' · ') : '', item.average_rating !== null && item.average_rating !== undefined ? '★ '+esc(Number(item.average_rating).toFixed(1)) : ''].filter(Boolean).join(' · ')+'</div>'
            : '<div class="card-meta">'+typeLabel+'</div>';
        const applicationAction = current.kind === 'application' ? '<span class="card-action">مشاهده جزئیات و دریافت <span aria-hidden="true">←</span></span>' : current.kind === 'media' ? '<span class="card-action">مشاهده و پخش <span aria-hidden="true">←</span></span>' : '';
        return '<article class="content-card"><a href="'+url+'">'+imageMarkup+'<div class="card-body">'+applicationMeta+'<h2>'+title+'</h2><p>'+description+'</p>'+applicationAction+'</div></a></article>';
    };
    async function request(url, options = {}) {
        const response = await fetch(API + url, {
            credentials: 'same-origin',
            ...options,
            headers: {Accept:'application/json', ...(options.headers || {})}
        });
        if (!response.ok) throw new Error('Request failed: '+response.status);
        return response.json();
    }
    function fail(message) { $('content-list').innerHTML = '<div class="empty-state">'+esc(message)+'</div>'; }
    const renderMedia = item => {
        const url = safeUrl(item.media?.url);
        if (!url) return '';
        if (item.type === 'audio' || item.media?.mime_type?.startsWith('audio/')) return '<audio class="detail-player" controls preload="metadata" src="'+esc(url)+'">مرورگر شما از پخش صوت پشتیبانی نمی‌کند.</audio>';
        if (item.type === 'video' || item.media?.mime_type?.startsWith('video/')) return '<video class="detail-video" controls preload="metadata" src="'+esc(url)+'">مرورگر شما از پخش ویدئو پشتیبانی نمی‌کند.</video>';
        return '<img class="detail-image" src="'+esc(url)+'" alt="'+esc(item.title)+'">';
    };
    const renderApplicationExtras = item => {
        let html = '';
        const iconUrl = safeUrl(item.icon?.url);
        if (iconUrl) html += '<div class="application-detail-icon"><img src="'+esc(iconUrl)+'" alt="'+esc(item.title || 'آیکون اپلیکیشن')+'" loading="lazy"></div>';
        html += '<section class="application-facts"><dl>';
        [['توسعه‌دهنده',item.developer_name],['نسخه',item.version],['شناسه بسته',item.package_identifier],['سیستم‌عامل',Array.isArray(item.platforms)?item.platforms.join('، '):''],['تعداد نصب',item.installation_count],['بازدید',item.view_count]].forEach(([label,value])=>{if(value !== null && value !== undefined && value !== '') html += '<div><dt>'+esc(label)+'</dt><dd>'+esc(value)+'</dd></div>';});
        html += '</dl></section>';
        if (item.description) html += '<section class="detail-extra"><h2>معرفی اپلیکیشن</h2><div>'+cleanHtml(item.description)+'</div></section>';
        if (item.average_rating !== null && item.average_rating !== undefined) html += '<p class="application-rating">امتیاز کاربران: <strong>'+esc(Number(item.average_rating).toFixed(1))+'</strong> از ۵ · '+esc(item.total_votes || 0)+' رأی</p>';
        if (Array.isArray(item.store_ratings) && item.store_ratings.length) {
            html += '<section class="detail-extra"><h2>امتیاز در فروشگاه‌ها</h2><div class="store-ratings-list">'
                + item.store_ratings.map(rating => {
                    const source = safeUrl(rating.source_url);
                    const label = ({google_play:'Google Play',app_store:'App Store',cafe_bazaar:'کافه‌بازار',direct:'دانلود مستقیم',official:'وب‌سایت رسمی'})[rating.store] || rating.store;
                    return '<article><strong>'+esc(label)+'</strong><span>'+esc(Number(rating.rating).toFixed(1))+' از ۵</span>'
                        +(rating.total_votes !== null ? '<small>'+esc(rating.total_votes)+' رأی</small>' : '')
                        +(source ? '<a href="'+esc(source)+'" target="_blank" rel="noopener noreferrer">منبع</a>' : '')+'</article>';
                }).join('') + '</div></section>';
        }
        if (Array.isArray(item.experiences) && item.experiences.length) {
            html += '<section class="detail-extra"><h2>تجربه کاربران</h2><div class="application-experiences">'
                + item.experiences.map(experience => '<article><header><strong>'+esc(experience.display_name)+'</strong>'
                    +(experience.rating !== null ? '<span>'+esc(Number(experience.rating).toFixed(1))+' از ۵</span>' : '')
                    +(experience.source_store ? '<small>'+esc(experience.source_store)+'</small>' : '')
                    +'</header><p>'+esc(experience.body)+'</p></article>').join('') + '</div></section>';
        }
        if (Array.isArray(item.faqs) && item.faqs.length) {
            html += '<section class="detail-extra"><h2>پرسش‌های متداول</h2><div class="application-faqs">'
                + item.faqs.map(faq => '<details><summary>'+esc(faq.question)+'</summary><div>'+cleanHtml(faq.answer)+'</div></details>').join('')
                + '</div></section>';
        }
        if (Array.isArray(item.updates) && item.updates.length) {
            html += '<section class="detail-extra"><h2>تاریخچه به‌روزرسانی</h2><div class="application-updates">'
                + item.updates.map(update => '<article><div><strong>'+esc(update.title)+'</strong><span>'+esc(update.version)+(update.platform?' · '+esc(update.platform):'')+'</span>'
                    +(update.released_at?'<time>'+esc(update.released_at)+'</time>':'')+'</div><section>'+cleanHtml(update.body)+'</section></article>').join('')
                + '</div></section>';
        }
        html += '<section class="detail-extra application-report-section"><h2>گزارش خطا یا ارسال پیشنهاد</h2>'
            + '<form id="application-report-form"><label>نوع پیام<select name="type"><option value="error">گزارش خطا</option><option value="suggestion">پیشنهاد</option></select></label>'
            + '<label>نام یا نام مستعار<input name="name" maxlength="120"></label>'
            + '<label>ایمیل (اختیاری)<input name="email" type="email" maxlength="255"></label>'
            + '<label>شرح پیام<textarea name="message" required minlength="10" maxlength="5000" rows="4"></textarea></label>'
            + '<button type="submit">ارسال پیام</button></form><p id="application-report-feedback" role="status" aria-live="polite"></p></section>';
        if (Array.isArray(item.screenshots) && item.screenshots.length) html += '<section class="detail-gallery"><h2>تصاویر برنامه</h2><div class="detail-gallery-grid">'+item.screenshots.map(x=>{const u=safeUrl(x.url);return u?'<img src="'+esc(u)+'" alt="تصویر برنامه" loading="lazy">':'';}).join('')+'</div></section>';
        if (item.prayer_text) html += '<section class="detail-extra"><h2>متن دعا</h2><div>'+cleanHtml(item.prayer_text)+'</div></section>';
        if (item.prayer_pdfs?.length) html += '<section class="detail-extra"><h2>دریافت فایل‌ها</h2>'+item.prayer_pdfs.map(x=>{const u=safeUrl(x.url);return u?'<a class="button button-outline" href="'+esc(u)+'" target="_blank" rel="noopener noreferrer">'+esc(x.original_name || 'دریافت فایل PDF')+'</a>':'';}).join(' ')+'</section>';
        if (item.audio?.length) html += '<section class="detail-extra"><h2>فایل‌های صوتی</h2>'+item.audio.map(x=>{const u=safeUrl(x.url);return u?'<audio class="detail-player" controls preload="none" src="'+esc(u)+'"></audio>':'';}).join('')+'</section>';
        if (item.downloads?.length) html += '<section class="detail-extra"><h2>دریافت اپلیکیشن</h2><div class="download-list">'+item.downloads.map(d=>{const u=safeUrl(d.url);return u?'<a class="button button-outline" href="'+esc(u)+'" rel="noopener noreferrer" target="_blank">'+esc(d.label || d.platform || d.store || 'دریافت')+'</a>':'';}).join(' ')+'</div></section>';
        if (item.privacy_policy) html += '<section class="detail-extra"><h2>حریم خصوصی</h2><div>'+cleanHtml(item.privacy_policy)+'</div></section>';
        if (item.technical_info) {
            const technical = typeof item.technical_info === 'object' && item.technical_info !== null
                ? Object.entries(item.technical_info)
                : [['اطلاعات', item.technical_info]];
            const rows = technical.map(([key, value]) => {
                const display = Array.isArray(value) ? value.join('، ')
                    : (value && typeof value === 'object' ? JSON.stringify(value) : String(value ?? ''));
                return '<div><dt>'+esc(key)+'</dt><dd>'+esc(display)+'</dd></div>';
            }).join('');
            html += '<section class="detail-extra"><h2>اطلاعات فنی</h2><dl class="application-technical-info">'+rows+'</dl></section>';
        }
        if (Array.isArray(item.related_applications) && item.related_applications.length) html += '<section class="detail-extra"><h2>اپلیکیشن‌های دیگر یافاطمه</h2><div class="cards">'+item.related_applications.map(app=>'<article class="content-card"><a href="/applications/'+encodeURIComponent(app.slug || '')+'">'+(app.icon?.url?'<img class="card-image" src="'+esc(safeUrl(app.icon.url))+'" alt="" loading="lazy">':'<div class="card-image">✿</div>')+'<div class="card-body"><h3>'+esc(app.title || '')+'</h3><p>'+esc(app.excerpt || '')+'</p></div></a></article>').join('')+'</div></section>';
        return html;
    };
    const renderRelatedMedia = items => {
        if (!items.length) return '';
        return '<section class="detail-extra"><h2>صوت و تصویر مرتبط با این اپلیکیشن</h2><div class="related-media-list">'+items.map(item=>{const url=safeUrl(item.media?.url);const player=url && item.type==='audio'?'<audio controls preload="none" src="'+esc(url)+'"></audio>':url && item.type==='video'?'<video controls preload="none" src="'+esc(url)+'"></video>':'';return '<article><h3>'+esc(item.title || '')+'</h3>'+player+'</article>';}).join('')+'</div></section>';
    };
    function bindApplicationReportForm(detail, slug) {
        const form = detail.querySelector('#application-report-form');
        if (!form) return;
        form.addEventListener('submit', async event => {
            event.preventDefault();
            const feedback = detail.querySelector('#application-report-feedback');
            const button = form.querySelector('button[type="submit"]');
            button.disabled = true;
            const data = Object.fromEntries(new FormData(form).entries());
            data.locale = locale;
            try {
                const result = await request('/applications/'+encodeURIComponent(slug)+'/reports', {
                    method:'POST',
                    headers:{'Content-Type':'application/json'},
                    body:JSON.stringify(data)
                });
                feedback.textContent = result.message || 'پیام شما ثبت شد.';
                form.reset();
            } catch (error) {
                feedback.textContent = error.message || 'ارسال پیام انجام نشد. لطفاً دوباره تلاش کنید.';
            } finally {
                button.disabled = false;
            }
        });
    }

    async function loadSiteSettings() {
        try {
            const response = await fetch(API + '/settings', {headers:{Accept:'application/json'}});
            if (!response.ok) return;
            const result = await response.json();
            const settings = result?.data || {};
            try {
                const menuResponse = await fetch(API + '/menus/main/' + locale, {headers:{Accept:'application/json'}});
                if (menuResponse.ok) {
                    const menuResult = await menuResponse.json();
                    const items = menuResult?.data?.items;
                    if (Array.isArray(items) && items.length) {
                        const flattenMenu = (nodes, depth = 0) => nodes.flatMap(item => [
                            {item, depth},
                            ...flattenMenu(Array.isArray(item.children) ? item.children : [], depth + 1)
                        ]);
                        const links = flattenMenu(items).map(({item, depth}) => {
                            const href = safeUrl(item.url);
                            return href ? '<a href="' + esc(href) + '" style="padding-inline-start:' + Math.min(depth, 4) * 10 + 'px">' + esc(item.label || '') + '</a>' : '';
                        }).join('');
                        const desktop = $('desktop-menu');
                        const mobile = $('mobile-menu');
                        if (desktop) desktop.innerHTML = links;
                        if (mobile) mobile.innerHTML = links;
                    }
                }
            } catch (_) {
                // Keep the built-in navigation when the optional menu endpoint is unavailable.
            }
            const logoUrl = safeUrl(settings.logo_url);
            if (logoUrl) document.querySelectorAll('.brand-mark').forEach(node => {
                node.innerHTML = '<img src="'+esc(logoUrl)+'" alt="" style="width:100%;height:100%;object-fit:contain;border-radius:inherit">';
            });
            const siteName = settings.site_name;
            if (siteName) {
                $('site-name').textContent = siteName;
                const footerSiteName = $('footer-site-name');
                if (footerSiteName) footerSiteName.textContent = siteName;
                document.title = document.title.replace('یافاطمه', siteName);
            }
            const email = settings.site_email || settings.contact_email;
            const contact = $('footer-contact');
            if (contact && email && /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
                const link = document.createElement('a');
                link.href = 'mailto:' + email;
                link.textContent = email;
                contact.replaceChildren(link);
            }
        } catch (_) {
            // Public content remains usable when optional site settings are unavailable.
        }
    }

    async function loadMediaCategories() {
        const select = $('media-category');
        if (!select) return;
        try {
            const result = await request('/categories?locale='+locale);
            (Array.isArray(result.data) ? result.data : []).filter(item => ['audio','video'].includes(item.scope)).forEach(item => {
                const option = document.createElement('option'); option.value = item.slug || ''; option.textContent = item.name || '';
                if (option.value) select.append(option);
            });
        } catch (_) { /* Category filter remains available with the all option. */ }
    }
    let listingPage = 1;
    let listingLastPage = 1;
    let listingItems = [];
    function renderListing() {
        const term = ($('content-search')?.value || '').trim().toLocaleLowerCase();
        const visible = listingItems.filter(item => !term || [item.title, item.excerpt, item.description]
            .some(value => String(value || '').toLocaleLowerCase().includes(term)));
        $('content-list').innerHTML = visible.length ? visible.map(formatCard).join('') : '<div class="empty-state">موردی در این صفحه با عبارت جست‌وجو‌شده پیدا نشد.</div>';
        const pager = $('content-pagination');
        if (!pager) return;
        pager.innerHTML = '<span>صفحه ' + listingPage + ' از ' + listingLastPage + '</span>'
            + '<div><button type="button" class="button button-outline" id="content-prev" ' + (listingPage <= 1 ? 'disabled' : '') + '>قبلی</button> '
            + '<button type="button" class="button button-outline" id="content-next" ' + (listingPage >= listingLastPage ? 'disabled' : '') + '>بعدی</button></div>';
        $('content-prev')?.addEventListener('click', () => { if (listingPage > 1) { listingPage--; loadListing(); } });
        $('content-next')?.addEventListener('click', () => { if (listingPage < listingLastPage) { listingPage++; loadListing(); } });
    }
    async function loadListing() {
        const params = new URLSearchParams({locale, per_page:'30', page:String(listingPage)});
        if (current.kind === 'media') {
            const type = $('media-type')?.value || '';
            const category = $('media-category')?.value || '';
            const sort = $('media-sort')?.value || 'manual';
            if (type) params.set('type', type);
            if (category) params.set('category', category);
            if (sort) params.set('sort', sort);
        }
        try {
            const result = await request(current.endpoint+'?'+params.toString());
            listingItems = Array.isArray(result.data) ? result.data : [];
            listingPage = Number(result.meta?.current_page || listingPage);
            listingLastPage = Math.max(1, Number(result.meta?.last_page || 1));
            if (listingPage > listingLastPage) { listingPage = listingLastPage; return loadListing(); }
            renderListing();
        } catch (_) { fail('بارگذاری محتوا با مشکل روبه‌رو شد. لطفاً کمی بعد دوباره تلاش کنید.'); }
    }
    async function init() {
        $('menu-toggle').addEventListener('click', () => {
            const open = $('mobile-menu').classList.toggle('open');
            $('menu-toggle').setAttribute('aria-expanded', String(open));
        });
        if (!current) { $('content-title').textContent='صفحه پیدا نشد'; fail('نشانی درخواستی معتبر نیست.'); return; }
        $('content-title').textContent = current.title;
        $('content-breadcrumb').textContent = current.title;
        document.title = current.title + ' | یافاطمه';
        if (!slug) {
            if (current.kind === 'media') {
                $('media-filters').hidden = false;
                await loadMediaCategories();
                ['media-type','media-category','media-sort'].forEach(id => $(id).addEventListener('change', loadListing));
            }
            $('content-search-wrap').hidden = false;
            $('content-search').addEventListener('input', renderListing);
            $('content-search').addEventListener('keydown', event => { if (event.key === 'Escape') { event.target.value = ''; renderListing(); } });
            await loadListing();
            return;
        }
        try {
            const result = await request(current.detail+encodeURIComponent(slug)+'?locale='+locale);
            const item = result.data;
            if (!item) throw new Error('Missing content');
            $('content-title').textContent = item.title || current.title;
            $('content-description').textContent = item.excerpt || '';
            $('content-breadcrumb').textContent = item.title || current.title;
            if (item.seo_title) document.title = item.seo_title;
            if (item.seo_description) {
                const description = document.querySelector('meta[name="description"]');
                if (description) description.setAttribute('content', item.seo_description);
            }
            const detail = $('content-detail');
            $('content-list').hidden = true;
            detail.hidden = false;
            const body = current.kind === 'application'
                ? (item.body || item.excerpt || '')
                : (item.body || item.description || item.excerpt || '');
            detail.innerHTML = renderMedia(item) + '<div class="detail-meta">'+esc(current.title)+'</div><div class="detail-body">'+cleanHtml(body)+'</div>' + (current.kind === 'application' ? renderApplicationExtras(item) : '');
            if (current.kind === 'application') {
                bindApplicationReportForm(detail, slug);
                fetch(API+'/applications/'+encodeURIComponent(slug)+'/views?locale='+locale,{method:'POST',headers:{Accept:'application/json'}}).catch(()=>{});
                try {
                    const related = await request('/applications/'+encodeURIComponent(slug)+'/content?locale='+locale+'&per_page=12');
                    const mediaItems = Array.isArray(related.data) ? related.data : [];
                    detail.insertAdjacentHTML('beforeend', renderRelatedMedia(mediaItems));
                } catch (_) {
                    // Related media is optional; keep the application detail available.
                }
            }
        } catch (_) { fail('بارگذاری محتوا با مشکل روبه‌رو شد. لطفاً کمی بعد دوباره تلاش کنید.'); }
    }
    loadSiteSettings();
    init();
})();