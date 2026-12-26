(() => {
    'use strict';
    const {esc, safeUrl, get, card} = window.YF;
    const load = async (path, id, kind) => {
        const node = document.getElementById(id);
        try {
            const {data} = await get(path);
            node.innerHTML = data.length ? data.map(item => card(item, kind)).join('') : '<p class="empty">هنوز محتوایی منتشر نشده است.</p>';
            return data;
        } catch (_) {
            node.innerHTML = '<p class="empty">دریافت اطلاعات ممکن نشد. صفحه را دوباره باز کنید.</p>';
            return [];
        }
    };
    load('/applications?locale=fa&per_page=4', 'application-cards', 'application').then(apps => {
        const app = apps[0];
        if (!app) return;
        const icon = safeUrl(app.icon?.url);
        document.getElementById('featured').innerHTML = '<a href="/applications/' + encodeURIComponent(app.slug) + '">' +
            (icon ? '<img src="' + esc(icon) + '" alt="">' : '') + '<span>' + esc(app.title) + '</span></a>';
    });
    load('/audio-video?locale=fa&per_page=3&sort=latest', 'media-cards');
    load('/pages?locale=fa&per_page=3', 'latest-cards', 'page');
})();
