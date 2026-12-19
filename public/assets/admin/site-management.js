(() => {
    'use strict';

    const moduleName = window.AFPEDIA_SITE_MODULE;
    if (!['settings', 'menus'].includes(moduleName)) return;

    const $ = id => document.getElementById(id);
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const headers = () => ({Accept:'application/json', 'X-CSRF-TOKEN':csrf});
    const esc = value => String(value ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    let editingMenu = null;
    let contentOptions = [];

    function notify(message, success = false) {
        const el = $('site-notice');
        el.textContent = message;
        el.className = 'notice ' + (success ? 'success' : 'error');
    }

    async function request(url, options = {}) {
        const response = await fetch(url, {
            credentials:'same-origin',
            ...options,
            headers:{...headers(), ...(options.headers || {})}
        });
        let data = {};
        try { data = await response.json(); } catch (_) {}
        if (!response.ok) {
            throw new Error(data.message || Object.values(data.errors || {}).flat().join(' ') || 'عملیات ناموفق بود.');
        }
        return data;
    }

    if (moduleName === 'settings') {
        const fields = [
            ['site_name','نام سایت','text'],
            ['site_description','توضیح کوتاه سایت','textarea'],
            ['hero_title','عنوان اصلی صفحه خانه','text'],
            ['hero_subtitle','زیرعنوان صفحه خانه','textarea'],
            ['about_text','متن بخش معرفی','textarea'],
            ['contact_email','ایمیل تماس','email'],
            ['contact_phone','تلفن تماس','tel'],
            ['social_telegram','پیوند تلگرام','url'],
            ['social_instagram','پیوند اینستاگرام','url'],
            ['social_aparat','پیوند آپارات','url'],
            ['social_eitaa','پیوند ایتا','url'],
            ['logo_media_id','لوگوی سایت','media']
        ];

        async function loadSettings() {
            try {
                const [result, mediaResult] = await Promise.all([
                    request('/api/v1/admin/settings'),
                    request('/api/v1/admin/media?kind=image&per_page=100').catch(() => ({data:[]}))
                ]);
                const values = result.data || {};
                const images = mediaResult.data || [];
                $('settings-fields').innerHTML = fields.map(([key,label,type]) => {
                    const value = values['public.'+key] ?? '';
                    if (type === 'textarea') return '<label class="wide">'+label+'<textarea name="'+key+'" rows="3">'+esc(value)+'</textarea></label>';
                    if (type === 'media') return '<label>'+label+'<select name="'+key+'"><option value="">بدون لوگو</option>'
                        + images.map(image => '<option value="'+image.id+'" '+(String(image.id)===String(value)?'selected':'')+'>'+esc(image.original_name)+'</option>').join('')
                        + '</select><small>فقط تصاویر موجود در کتابخانه رسانه قابل انتخاب هستند.</small></label>';
                    return '<label>'+label+'<input name="'+key+'" type="'+type+'" value="'+esc(value)+'"></label>';
                }).join('');
                notify('تنظیمات بارگذاری شد.', true);
            } catch (error) { notify(error.message); }
        }

        $('settings-form').addEventListener('submit', async event => {
            event.preventDefault();
            const settings = {};
            for (const [key] of fields) {
                const value = $('settings-form').elements.namedItem(key).value.trim();
                settings['public.'+key] = key === 'logo_media_id' ? (value ? Number(value) : null) : value;
            }
            try {
                await request('/api/v1/admin/settings', {
                    method:'PUT',
                    headers:{'Content-Type':'application/json'},
                    body:JSON.stringify({settings})
                });
                notify('تنظیمات با موفقیت ذخیره شد.', true);
            } catch (error) { notify(error.message); }
        });
        $('settings-refresh').addEventListener('click', loadSettings);
        loadSettings();
        return;
    }

    async function loadContentOptions(locale = 'fa') {
        const endpoints = [
            ['/api/v1/admin/pages?locale='+encodeURIComponent(locale)+'&per_page=100', 'صفحه'],
            ['/api/v1/admin/applications?locale='+encodeURIComponent(locale)+'&per_page=100', 'اپلیکیشن'],
            ['/api/v1/admin/audio-video-content?locale='+encodeURIComponent(locale)+'&per_page=100', 'رسانه']
        ];
        const results = await Promise.allSettled(endpoints.map(([url]) => request(url)));
        contentOptions = [];
        results.forEach((result, index) => {
            if (result.status !== 'fulfilled') return;
            (result.value.data || []).forEach(record => {
                (record.translations || []).filter(t => t.locale === locale).forEach(translation => {
                    contentOptions.push({
                        id:translation.id,
                        label:(endpoints[index][1]+' · '+translation.title+' ('+translation.slug+')'),
                        type:record.type || endpoints[index][1]
                    });
                });
            });
        });
    }

    function itemRows() {
        return Array.from($('menu-items').querySelectorAll('.menu-item-row'));
    }

    function refreshParents() {
        const rows = itemRows();
        rows.forEach((row, index) => {
            const select = row.querySelector('[name="parent_index"]');
            const selected = select.value;
            select.innerHTML = '<option value="">بدون والد (سطح اصلی)</option>' + rows.slice(0,index).map((parent, parentIndex) =>
                '<option value="'+parentIndex+'">زیرمجموعهٔ '+esc(parent.querySelector('[name="label"]').value || ('آیتم '+(parentIndex+1)))+'</option>'
            ).join('');
            select.value = selected;
        });
    }

    function addItem(item = {}) {
        const row = document.createElement('article');
        row.className = 'card menu-item-row';
        row.style.padding = '14px';
        const selectedContent = item.content_translation_id ? String(item.content_translation_id) : '';
        row.innerHTML = '<div class="form-grid">'
            + '<label>عنوان آیتم<input name="label" required maxlength="160" value="'+esc(item.label || '')+'"></label>'
            + '<label>پیوند سفارشی<input name="url" maxlength="2048" placeholder="/pages/about" value="'+esc(item.url || '')+'"></label>'
            + '<label class="wide">اتصال به محتوای منتشرشده<select name="content_translation_id"><option value="">بدون اتصال به محتوا</option>'
            + contentOptions.map(option => '<option value="'+option.id+'" '+(String(option.id)===selectedContent?'selected':'')+'>'+esc(option.label)+'</option>').join('')
            + '</select><small>اگر محتوا انتخاب شود، نشانی آن به‌صورت خودکار از نوع محتوا و نشانی یکتا ساخته می‌شود.</small></label>'
            + '<label>آیتم والد<select name="parent_index"><option value="">بدون والد</option></select></label>'
            + '<div class="toolbar"><button type="button" class="danger menu-item-remove">حذف آیتم</button></div>'
            + '</div>';
        $('menu-items').appendChild(row);
        row.querySelector('[name="label"]').addEventListener('input', refreshParents);
        const urlInput = row.querySelector('[name="url"]');
        const contentSelect = row.querySelector('[name="content_translation_id"]');
        urlInput.addEventListener('input', () => {
            if (urlInput.value.trim()) contentSelect.value = '';
        });
        contentSelect.addEventListener('change', () => {
            if (contentSelect.value) urlInput.value = '';
        });
        row.querySelector('.menu-item-remove').addEventListener('click', () => {
            const rows = itemRows();
            const removedIndex = rows.indexOf(row);
            rows.forEach(candidate => {
                if (candidate === row) return;
                const parentSelect = candidate.querySelector('[name="parent_index"]');
                if (!parentSelect || parentSelect.value === '') return;
                const parentIndex = Number(parentSelect.value);
                if (parentIndex === removedIndex) parentSelect.value = '';
                else if (parentIndex > removedIndex) parentSelect.value = String(parentIndex - 1);
            });
            row.remove();
            refreshParents();
        });
        refreshParents();
        if (item.parent_index !== undefined && item.parent_index !== null) {
            row.querySelector('[name="parent_index"]').value = String(item.parent_index);
        }
    }

    async function loadMenus() {
        try {
            const result = await request('/api/v1/admin/menus');
            const menus = result.data || [];
            $('menu-list').innerHTML = menus.length ? menus.map(menu =>
                '<article class="card"><strong>'+esc(menu.name)+' · '+esc(menu.locale)+'</strong>'
                + '<p class="muted">'+(menu.items || []).length+' آیتم منو</p>'
                + '<div class="toolbar"><button type="button" class="secondary menu-edit" data-id="'+menu.id+'">ویرایش</button>'
                + '<button type="button" class="danger menu-delete" data-id="'+menu.id+'">حذف</button></div></article>'
            ).join('') : '<p class="muted">هنوز منویی ایجاد نشده است.</p>';
        } catch (error) { notify(error.message); }
    }

    async function openMenu(menu = null) {
        try {
            $('menu-locale').value = menu?.locale || 'fa';
            await loadContentOptions($('menu-locale').value);
            editingMenu = menu;
            $('menu-editor').hidden = false;
            $('menu-form-title').textContent = menu ? 'ویرایش منو' : 'ایجاد منوی جدید';
            $('menu-name').value = menu?.name || '';
            $('menu-locale').value = menu?.locale || 'fa';
            $('menu-items').innerHTML = '';
            const items = menu?.items || [];
            items.forEach((item, index) => {
                const parentIndex = item.parent_id === null ? null : items.findIndex(candidate => candidate.id === item.parent_id);
                addItem({...item, parent_index:parentIndex >= 0 ? parentIndex : null});
            });
            if (!items.length) addItem();
            $('menu-editor').scrollIntoView({behavior:'smooth', block:'start'});
        } catch (error) { notify(error.message); }
    }

    $('menu-create').addEventListener('click', () => openMenu());
    $('menu-locale').addEventListener('change', async () => {
        try {
            await loadContentOptions($('menu-locale').value || 'fa');
            $('menu-items').querySelectorAll('[name="content_translation_id"]').forEach(select => {
                const selected = select.value;
                select.innerHTML = '<option value="">بدون اتصال به محتوا</option>' + contentOptions.map(option =>
                    '<option value="'+option.id+'" '+(String(option.id)===selected?'selected':'')+'>'+esc(option.label)+'</option>'
                ).join('');
            });
        } catch (error) { notify(error.message); }
    });
    $('menu-add-item').addEventListener('click', () => addItem());
    $('menu-cancel').addEventListener('click', () => {
        $('menu-editor').hidden = true;
        editingMenu = null;
    });

    $('menu-form').addEventListener('submit', async event => {
        event.preventDefault();
        const items = itemRows().map((row, index) => {
            const label = row.querySelector('[name="label"]').value.trim();
            const url = row.querySelector('[name="url"]').value.trim();
            const translationId = row.querySelector('[name="content_translation_id"]').value;
            const parent = row.querySelector('[name="parent_index"]').value;
            const item = {label, position:index};
            if (url) item.url = url;
            if (translationId) item.content_translation_id = Number(translationId);
            if (parent !== '') item.parent_index = Number(parent);
            return item;
        });
        const payload = {name:$('menu-name').value.trim(), locale:$('menu-locale').value.trim(), items};
        try {
            await request('/api/v1/admin/menus'+(editingMenu ? '/'+editingMenu.id : ''), {
                method:editingMenu ? 'PUT' : 'POST',
                headers:{'Content-Type':'application/json'},
                body:JSON.stringify(payload)
            });
            notify('منو با موفقیت ذخیره شد.', true);
            $('menu-editor').hidden = true;
            editingMenu = null;
            await loadMenus();
        } catch (error) { notify(error.message); }
    });

    $('menu-list').addEventListener('click', async event => {
        const button = event.target.closest('button[data-id]');
        if (!button) return;
        const id = button.dataset.id;
        if (button.classList.contains('menu-edit')) {
            try {
                const result = await request('/api/v1/admin/menus/'+id);
                await openMenu(result.data);
            } catch (error) { notify(error.message); }
        } else if (button.classList.contains('menu-delete')) {
            if (!confirm('این منو و تمام آیتم‌های آن حذف شود؟')) return;
            try {
                await request('/api/v1/admin/menus/'+id, {method:'DELETE'});
                notify('منو حذف شد.', true);
                await loadMenus();
            } catch (error) { notify(error.message); }
        }
    });

    loadMenus();
})();