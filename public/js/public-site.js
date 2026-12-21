    (() => {
        const API = '/api/v1/public';
        const locale = 'fa';
        const esc = value => String(value ?? '').replace(/[&<>"']/g, char => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[char]));
        const safeUrl = value => {
            if (typeof value !== 'string' || value.trim() === '') return '';
            try {
                const url = new URL(value, location.origin);
                return ['http:', 'https:'].includes(url.protocol) ? url.href : '';
            } catch (_) { return ''; }
        };
        const placeholder = '<div class="card-image" aria-hidden="true">✿</div>';
        const card = (item, type) => {
            const title = esc(item.title || item.name || 'بدون عنوان');
            const excerpt = esc(item.excerpt || item.description || '');
            const slug = encodeURIComponent(item.slug || '');
            const href = type === 'application' ? '/applications/' + slug : type === 'media' ? '/audio-video/' + slug : '/pages/' + slug;
            const label = type === 'application' ? 'اپلیکیشن' : type === 'media' ? (item.type === 'audio' ? 'صوت' : 'ویدئو') : 'مطلب';
            const imageSource = item.icon?.url || (type === 'page' ? item.media?.url : type === 'media' ? item.cover_image?.url : null);
            const imageUrl = imageSource ? safeUrl(imageSource) : '';
            const mediaUrl = type === 'media' && item.media?.url ? safeUrl(item.media.url) : '';
            const mediaPlayer = mediaUrl && item.type === 'audio'
                ? '<audio class="home-media-player" controls preload="none" src="' + esc(mediaUrl) + '">مرورگر شما از پخش صوت پشتیبانی نمی‌کند.</audio>'
                : mediaUrl && item.type === 'video'
                    ? '<video class="home-media-player" controls preload="none" src="' + esc(mediaUrl) + '">مرورگر شما از پخش ویدئو پشتیبانی نمی‌کند.</video>'
                    : '';
            const imageMarkup = imageUrl
                ? '<img class="card-image" src="' + esc(imageUrl) + '" alt="" loading="lazy" decoding="async">'
                : placeholder;
            return '<article class="content-card">' + imageMarkup + '<div class="card-body"><div class="card-meta">' + label + '</div><h3><a href="' + href + '">' + title + '</a></h3><p>' + excerpt + '</p>' + mediaPlayer + '</div></article>';
        };
        async function loadList(path, target, type) {
            const node = document.getElementById(target);
            try {
                const response = await fetch(API + path, {headers:{'Accept':'application/json'}});
                if (!response.ok) throw new Error('HTTP ' + response.status);
                const json = await response.json();
                const items = Array.isArray(json.data) ? json.data : [];
                node.innerHTML = items.length ? items.slice(0,3).map(item => card(item,type)).join('') : '<div class="empty-state">محتوای منتشرشده‌ای برای نمایش وجود ندارد.</div>';
            } catch (error) {
                node.innerHTML = '<div class="empty-state">در حال حاضر دریافت اطلاعات ممکن نیست.</div>';
            }
        }
        async function loadSiteData() {
            try {
                const [settingsResult, menuResult] = await Promise.allSettled([
                    fetch(API + '/settings', {headers:{'Accept':'application/json'}}).then(r => r.ok ? r.json() : null),
                    fetch(API + '/menus/main/' + locale, {headers:{'Accept':'application/json'}}).then(r => r.ok ? r.json() : null)
                ]);
                const data = settingsResult.status === 'fulfilled' ? (settingsResult.value?.data || {}) : {};
                const email = data.site_email || data.contact_email;
                const contactLink = document.getElementById('contact-link');
                if (typeof email === 'string' && /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
                    if (contactLink) contactLink.href = 'mailto:' + email;
                    const footerEmail = document.getElementById('footer-email');
                    if (footerEmail) {
                        footerEmail.href = 'mailto:' + email;
                        footerEmail.textContent = email;
                    }
                }
                const logoUrl = safeUrl(data.logo_url);
                if (logoUrl) document.querySelectorAll('.brand-mark').forEach(node => {
                    node.innerHTML = '<img src="'+esc(logoUrl)+'" alt="لوگوی سایت" style="width:100%;height:100%;object-fit:contain;border-radius:inherit">';
                });
                if (data.site_name) document.getElementById('site-name').textContent = data.site_name;
                if (data.hero_title) document.getElementById('hero-title').textContent = data.hero_title;
                if (data.hero_subtitle) document.getElementById('hero-subtitle').textContent = data.hero_subtitle;
                if (data.about_text) document.getElementById('about-text').textContent = data.about_text;
                const items = menuResult.status === 'fulfilled' ? menuResult.value?.data?.items : null;
                if (Array.isArray(items) && items.length) {
                    const flattenMenu = (nodes, depth = 0) => nodes.flatMap(item => [
                        {item, depth},
                        ...flattenMenu(Array.isArray(item.children) ? item.children : [], depth + 1)
                    ]);
                    const html = flattenMenu(items).map(({item, depth}) =>
                        '<a href="' + esc(safeUrl(item.url)) + '" style="padding-inline-start:' + Math.min(depth, 4) * 10 + 'px">' + esc(item.label) + '</a>'
                    ).join('');
                    document.getElementById('desktop-menu').innerHTML = html;
                    document.getElementById('mobile-menu').innerHTML = html;
                }
            } catch (_) {}
        }
        document.getElementById('menu-toggle').addEventListener('click', () => {
            const panel = document.getElementById('mobile-menu');
            const open = panel.classList.toggle('open');
            document.getElementById('menu-toggle').setAttribute('aria-expanded', String(open));
        });
        loadSiteData();
        loadList('/pages?locale='+locale, 'latest-cards', 'page');
        loadList('/applications?locale='+locale+'&per_page=3', 'application-cards', 'application');
        loadList('/audio-video?locale='+locale+'&per_page=3', 'media-cards', 'media');
    })();