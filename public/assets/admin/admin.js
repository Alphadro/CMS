(function () {
'use strict';

const moduleName = window.AFPEDIA_MODULE;
const configs = {
    pages: {
        title: 'مدیریت صفحات',
        endpoint: '/api/v1/admin/pages',
        columns: ['title', 'slug', 'status'],
        fields: [
            ['locale', 'زبان', 'text', 'fa'],
            ['title', 'عنوان', 'text'],
            ['slug', 'نشانی یکتا', 'text'],
            ['excerpt', 'خلاصه', 'textarea'],
            ['body', 'متن صفحه', 'textarea'],
            ['seo_title', 'عنوان سئو', 'text'],
            ['seo_description', 'توضیحات سئو', 'textarea'],
            ['status', 'وضعیت', 'select', 'draft|published'],
            ['featured_image_id', 'تصویر شاخص', 'relation', 'media:image']
        ]
    },
    applications: {
        title: 'مدیریت اپلیکیشن‌ها',
        endpoint: '/api/v1/admin/applications',
        columns: ['title', 'slug', 'version', 'status'],
        fields: [
            ['locale', 'زبان', 'select', 'fa|ur|en'],
            ['title', 'نام اپلیکیشن', 'text'],
            ['slug', 'نشانی یکتا', 'text'],
            ['excerpt', 'خلاصه', 'textarea'],
            ['body', 'متن اصلی', 'textarea'],
            ['seo_title', 'عنوان سئو', 'text'],
            ['seo_description', 'توضیحات سئو', 'textarea'],
            ['developer_name', 'توسعه‌دهنده', 'text'],
            ['version', 'نسخه', 'text'],
            ['package_identifier', 'شناسه بسته', 'text'],
            ['platforms', 'سکوها (با کاما جدا کنید)', 'text'],
            ['description', 'توضیحات اپلیکیشن', 'textarea'],
            ['prayer_text', 'متن دعا', 'textarea'],
            ['prayer_fa', 'ترجمه فارسی دعا', 'textarea'],
            ['prayer_ur', 'ترجمه اردو', 'textarea'],
            ['prayer_en', 'ترجمه انگلیسی', 'textarea'],
            ['privacy_policy', 'سیاست حریم خصوصی', 'textarea'],
            ['technical_info', 'اطلاعات فنی (JSON)', 'textarea'],
            ['store_ratings', 'امتیازهای هر فروشگاه', 'repeater:store_ratings'],
            ['experiences', 'تجربه‌ها و نقد کاربران', 'repeater:experiences'],
            ['faqs', 'پرسش‌های متداول', 'repeater:faqs'],
            ['updates', 'تاریخچه به‌روزرسانی', 'repeater:updates'],
            ['installation_count', 'تعداد نصب (در صورت وجود منبع معتبر)', 'number'],
            ['total_votes', 'تعداد رأی‌ها', 'number'],
            ['average_rating', 'میانگین امتیاز (۰ تا ۵)', 'number'],
            ['downloads', 'لینک‌های دریافت از فروشگاه‌ها و دانلود مستقیم', 'downloads'],
            ['category_ids', 'دسته‌بندی‌ها', 'relation', 'categories'],
            ['icon_id', 'آیکون اپلیکیشن', 'relation', 'media:image'],
            ['screenshot_ids', 'اسکرین‌شات‌ها (چندانتخابی)', 'relation', 'media:image'],
            ['prayer_pdf_ids', 'فایل PDF متن دعا', 'relation', 'media:pdf'],
            ['audio_ids', 'فایل‌های صوتی دعا (مداحان)', 'relation', 'media:audio'],
            ['status', 'وضعیت', 'select', 'draft|published']
        ]
    },
    media: {
        title: 'مدیریت رسانه‌ها',
        endpoint: '/api/v1/admin/media',
        columns: ['original_name', 'mime_type', 'size'],
        upload: true,
        fields: [['file', 'انتخاب فایل', 'file']]
    },
    'audio-video': {
        title: 'مدیریت صوت و تصویر',
        endpoint: '/api/v1/admin/audio-video-content',
        columns: ['title', 'type', 'status', 'sort_order'],
        fields: [
            ['type', 'نوع محتوا', 'select', 'audio|video'],
            ['locale', 'زبان', 'text', 'fa'],
            ['title', 'عنوان', 'text'],
            ['slug', 'نشانی یکتا', 'text'],
            ['description', 'توضیحات', 'textarea'],
            ['body', 'متن تکمیلی', 'textarea'],
            ['media_id', 'فایل اصلی صوت/ویدئو', 'relation', 'media:asset'],
            ['cover_image_id', 'تصویر کاور', 'relation', 'media:image'],
            ['category_ids', 'دسته‌بندی‌ها', 'relation', 'categories'],
            ['application_ids', 'اپلیکیشن‌های مرتبط', 'relation', 'applications'],
            ['sort_order', 'ترتیب نمایش', 'number', '0'],
            ['status', 'وضعیت', 'select', 'draft|published']
        ]
    },
    'application-reports': {
        title: 'گزارش‌ها و پیشنهادهای کاربران',
        endpoint: '/api/v1/admin/application-reports',
        columns: ['application_title', 'locale', 'type', 'name', 'email', 'message', 'status', 'created_at'],
        fields: [
            ['application_title', 'اپلیکیشن', 'readonly'],
            ['locale', 'زبان گزارش', 'readonly'],
            ['type', 'نوع پیام', 'readonly'],
            ['name', 'نام ارسال‌کننده', 'readonly'],
            ['email', 'ایمیل', 'readonly'],
            ['message', 'متن گزارش', 'readonly'],
            ['status', 'وضعیت رسیدگی', 'select', 'pending|resolved|dismissed'],
            ['admin_note', 'یادداشت مدیر', 'textarea']
        ]
    },
    categories: {
        title: 'مدیریت دسته‌بندی‌ها',
        endpoint: '/api/v1/admin/categories',
        columns: ['name', 'slug', 'scope', 'is_active'],
        fields: [
            ['locale', 'زبان', 'text', 'fa'],
            ['name', 'نام دسته', 'text'],
            ['slug', 'نشانی یکتا', 'text'],
            ['description', 'توضیحات', 'textarea'],
            ['scope', 'حوزه', 'select', 'content|application|audio|video'],
            ['parent_id', 'دسته والد', 'relation', 'categories'],
            ['position', 'ترتیب', 'number', '0'],
            ['is_active', 'فعال', 'select', '1|0']
        ]
    }
};

const MULTI_FIELDS = ['category_ids', 'application_ids', 'screenshot_ids', 'prayer_pdf_ids', 'audio_ids'];
const cfg = configs[moduleName];
if (!cfg) return;

const $ = id => document.getElementById(id);
const csrf = document.querySelector('meta[name="csrf-token"]').content;
let items = [];
let editing = null;
let optionCache = {};
let currentPage = 1;
let lastPage = 1;
let totalItems = 0;
let activeLocale = 'fa';

$('module-title').textContent = cfg.title;
$('module-description').textContent = 'فهرست، جست‌وجو و مدیریت ' + cfg.title;
if (moduleName === 'application-reports') {
    $('create').hidden = true;
    $('status-filter').innerHTML = '<option value="">همه وضعیت‌ها</option><option value="pending">در انتظار رسیدگی</option><option value="resolved">رسیدگی‌شده</option><option value="dismissed">ردشده</option>';
    $('status-filter').parentElement.querySelector('span').textContent = 'وضعیت رسیدگی';
}

function notify(message, success) {
    const el = $('notice');
    el.textContent = message;
    el.className = 'notice ' + (success ? 'success' : 'error');
}

function escapeHtml(value) {
    return String(value ?? '').replace(/[&<>"']/g, char => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    }[char]));
}

function selectedTranslation(item, key) {
    const locale = activeLocale;
    return item.translations?.find(row => row.locale === locale)?.[key] ?? '';
}

function valueFor(item, key) {
    if (key === 'status' && moduleName === 'application-reports') return item.status ?? '';
    if (key === 'title' || key === 'name' || key === 'slug' || key === 'status'
        || key === 'excerpt' || key === 'body' || key === 'seo_title' || key === 'seo_description'
        || (key === 'description' && moduleName === 'audio-video')) {
        return selectedTranslation(item, key);
    }
    if (key === 'is_active') return item[key] ? '1' : '0';
    if (key === 'featured_image_id') return item.featured_image?.id ?? '';
    if (key === 'cover_image_id') return item.cover_image?.id ?? '';
    if (key === 'media_id') return item.media?.id ?? '';
    if (key === 'category_ids' || key === 'application_ids') return item[key] || [];
    if (/^prayer_(fa|ur|en)$/.test(key)) return item.prayer_translations?.[key.slice(7)] ?? '';
    if (key === 'downloads') return item.downloads || [];
    if (key === 'store_ratings') return item.store_ratings || [];
    if (['experiences', 'faqs', 'updates'].includes(key)) {
        return item.application_translations?.find(row => row.locale === activeLocale)?.[key] || [];
    }
    if (key === 'technical_info') return JSON.stringify(
        item.application_translations?.find(row => row.locale === activeLocale)?.technical_info
            ?? {}, null, 2);
    if (key === 'description' && moduleName === 'applications') {
        const locale = activeLocale;
        const translation = item.application_translations?.find(row => row.locale === locale);
        return translation?.description ?? '';
    }
    if (key === 'prayer_text' || key === 'privacy_policy') {
        const locale = activeLocale;
        const translation = item.application_translations?.find(row => row.locale === locale);
        return translation?.[key] ?? '';
    }
    if (key === 'platforms') return Array.isArray(item[key]) ? item[key].join(', ') : (item[key] ?? '');
    return item?.[key] ?? '';
}

function headers() {
    return { Accept: 'application/json', 'X-CSRF-TOKEN': csrf };
}

async function request(url, options = {}) {
    const response = await fetch(url, {
        credentials: 'same-origin',
        ...options,
        headers: { ...headers(), ...(options.headers || {}) }
    });
    let data = {};
    try { data = await response.json(); } catch (_) {}
    if (!response.ok) {
        const message = data.message || Object.values(data.errors || {}).flat().join(' ')
            || 'انجام عملیات ناموفق بود';
        throw new Error(message);
    }
    return data;
}

async function load() {
    $('table-body').innerHTML = '<tr><td>در حال بارگذاری...</td></tr>';
    try {
        const params = new URLSearchParams({ per_page: '20', page: String(currentPage) });
        if (['pages', 'applications', 'audio-video', 'application-reports'].includes(moduleName) && $('status-filter').value) params.set('status', $('status-filter').value);
        if (moduleName !== 'media') params.set('locale', 'fa');
        const result = await request(cfg.endpoint + '?' + params);
        items = result.data || [];
        const responsePage = Number(result.meta?.current_page || currentPage);
        lastPage = Number(result.meta?.last_page || 1);
        if (currentPage > lastPage && currentPage > 1) {
            currentPage = lastPage;
            await load();
            return;
        }
        currentPage = responsePage;
        totalItems = Number(result.meta?.total || items.length);
        render();
    } catch (error) {
        notify(error.message, false);
        $('table-body').innerHTML = '<tr><td>دریافت اطلاعات ناموفق بود.</td></tr>';
    }
}

function formatBytes(bytes) {
    const value = Number(bytes || 0);
    if (value < 1024) return value + ' B';
    if (value < 1024 * 1024) return (value / 1024).toFixed(1) + ' KB';
    if (value < 1024 * 1024 * 1024) return (value / (1024 * 1024)).toFixed(1) + ' MB';
    return (value / (1024 * 1024 * 1024)).toFixed(1) + ' GB';
}

function mediaPreview(item) {
    const url = escapeHtml(item.url || '');
    const mime = String(item.mime_type || '');
    if (!url) return '<span>پیش‌نمایش در دسترس نیست</span>';
    if (mime.startsWith('image/')) return '<a href="' + url + '" target="_blank" rel="noopener"><img src="' + url + '" alt="' + escapeHtml(item.original_name) + '" loading="lazy" style="width:76px;height:56px;object-fit:cover;border-radius:8px"></a>';
    if (mime.startsWith('audio/')) return '<audio controls preload="none" style="max-width:220px"><source src="' + url + '" type="' + escapeHtml(mime) + '"></audio>';
    if (mime.startsWith('video/')) return '<video controls preload="none" style="width:150px;max-height:90px;border-radius:8px"><source src="' + url + '" type="' + escapeHtml(mime) + '"></video>';
    return '<a href="' + url + '" target="_blank" rel="noopener">مشاهده فایل</a>';
}

function render() {
    const columns = cfg.columns;
    $('table-head').innerHTML = '<tr>' + columns.map(column => '<th>' + escapeHtml(column) + '</th>').join('')
        + '<th>عملیات</th></tr>';
    $('status-filter').hidden = !['pages', 'applications', 'audio-video', 'application-reports'].includes(moduleName);
    const term = $('search').value.toLocaleLowerCase();
    const filtered = items.filter(item => columns.some(column =>
        String(valueFor(item, column)).toLocaleLowerCase().includes(term)));
    $('table-body').innerHTML = filtered.length
        ? filtered.map(item => '<tr>' + columns.map(column =>
            '<td>' + (moduleName === 'media' && column === 'original_name' ? mediaPreview(item) + '<div>' + escapeHtml(valueFor(item, column)) + '</div>' : moduleName === 'media' && column === 'size' ? escapeHtml(formatBytes(item.size)) : escapeHtml(valueFor(item, column))) + '</td>').join('')
            + '<td>' + (moduleName === 'media' ? '' : '<button class="secondary edit" data-id="' + item.id + '">ویرایش</button> ')
            + (moduleName === 'application-reports' ? '' : '<button class="danger delete" data-id="' + item.id + '">حذف</button>') + '</td></tr>').join('')
        : '<tr><td colspan="' + (columns.length + 1) + '">موردی یافت نشد.</td></tr>';
    const pagination = $('pagination');
    if (pagination) {
        pagination.innerHTML = '<span>صفحه ' + currentPage + ' از ' + lastPage + ' — ' + totalItems + ' مورد</span>'
            + '<div><button type="button" class="secondary" id="previous-page" ' + (currentPage <= 1 ? 'disabled' : '') + '>قبلی</button> '
            + '<button type="button" class="secondary" id="next-page" ' + (currentPage >= lastPage ? 'disabled' : '') + '>بعدی</button></div>';
        $('previous-page').addEventListener('click', () => { if (currentPage > 1) { currentPage--; load(); } });
        $('next-page').addEventListener('click', () => { if (currentPage < lastPage) { currentPage++; load(); } });
    }
}

async function loadOptions() {
    const requests = [];
    if (cfg.fields.some(field => field[2] === 'relation' && field[3].startsWith('media:'))) {
        const kind = moduleName === 'pages' ? 'image' : 'all';
        requests.push(request('/api/v1/admin/media?per_page=100' + (kind === 'image' ? '&kind=image' : ''))
            .then(result => { optionCache.media = result.data || []; }));
    }
    if (cfg.fields.some(field => field[3] === 'categories')) {
        requests.push(request('/api/v1/admin/categories?per_page=100&locale=fa&is_active=1')
            .then(result => { optionCache.categories = result.data || []; }));
    }
    if (cfg.fields.some(field => field[3] === 'applications')) {
        requests.push(request('/api/v1/admin/applications?per_page=100&locale=fa')
            .then(result => { optionCache.applications = result.data || []; }));
    }
    await Promise.all(requests);
}

function relationOptions(field, currentValue) {
    const [key, , , relation] = field;
    let records = [];
    if (relation.startsWith('media:')) {
        records = (optionCache.media || []).filter(media => {
            if (relation === 'media:image') return media.mime_type.startsWith('image/');
            if (relation === 'media:pdf') return media.mime_type === 'application/pdf';
            if (relation === 'media:audio') return media.mime_type.startsWith('audio/');
            if (key === 'media_id') {
                const selectedType = $('fields').querySelector('[name="type"]')?.value || editing?.type || 'audio';
                const prefix = selectedType === 'audio' ? 'audio/' : 'video/';
                return media.mime_type.startsWith(prefix);
            }
            return true;
        });
    } else if (relation === 'categories') {
        const selectedType = moduleName === 'applications'
            ? 'application'
            : ($('fields').querySelector('[name="type"]')?.value || editing?.type || 'audio');
        const selectedScope = $('fields').querySelector('[name="scope"]')?.value || editing?.scope || 'content';
        records = (optionCache.categories || []).filter(record => {
            if (key === 'parent_id') {
                return record.scope === selectedScope && (!editing || String(record.id) !== String(editing.id));
            }
            return record.scope === 'content' || record.scope === selectedType;
        });
    } else if (relation === 'applications') {
        records = optionCache.applications || [];
    }
    const multiple = MULTI_FIELDS.includes(key);
    const values = multiple ? (Array.isArray(currentValue) ? currentValue.map(String) : []) : [String(currentValue ?? '')];
    const options = records.map(record => {
        const label = record.original_name
            || record.translations?.find(row => row.locale === 'fa')?.title
            || record.translations?.find(row => row.locale === 'fa')?.name
            || record.translations?.[0]?.title
            || record.translations?.[0]?.name
            || ('#' + record.id);
        return '<option value="' + record.id + '" ' + (values.includes(String(record.id)) ? 'selected' : '') + '>'
            + escapeHtml(label) + '</option>';
    }).join('');
    return '<select name="' + key + '" ' + (multiple ? 'multiple size="5"' : '') + '>'
        + (multiple ? '' : '<option value="">— بدون انتخاب —</option>') + options + '</select>';
}

function downloadRow(download = {}) {
    const stores = ['google_play','app_store','cafe_bazaar','direct','official','other'];
    const platforms = ['android','ios','web','all'];
    return '<div class="card download-row" style="padding:12px;margin:8px 0"><div class="form-grid">'
        + '<label>فروشگاه / نوع دریافت<select name="download_store">' + stores.map(value => '<option value="'+value+'" '+(download.store===value?'selected':'')+'>'+value+'</option>').join('') + '</select></label>'
        + '<label>سکو<select name="download_platform"><option value="">نامشخص</option>' + platforms.map(value => '<option value="'+value+'" '+(download.platform===value?'selected':'')+'>'+value+'</option>').join('') + '</select></label>'
        + '<label>عنوان دکمه<input name="download_label" maxlength="120" value="'+escapeHtml(download.label || '')+'" placeholder="دانلود نسخه اندروید"></label>'
        + '<label>نشانی دریافت<input name="download_url" type="text" required maxlength="2048" value="'+escapeHtml(download.url || '')+'" placeholder="https://... یا /downloads/app.apk"></label>'
        + '<label>وضعیت<select name="download_active"><option value="1" '+(download.is_active===false?'':'selected')+'>فعال</option><option value="0" '+(download.is_active===false?'selected':'')+'>غیرفعال</option></select></label>'
        + '<div class="toolbar"><button type="button" class="danger download-remove">حذف لینک</button></div>'
        + '</div></div>';
}

function bindDownloadRemove(row) {
    row.querySelector('.download-remove')?.addEventListener('click', () => row.remove());
}

function detailRow(kind, item = {}) {
    const input = (label, name, value, type = 'text', extra = '') =>
        '<label>'+label+'<input name="detail_'+name+'" type="'+type+'" value="'+escapeHtml(value ?? '')+'" '+extra+'></label>';
    const textarea = (label, name, value) =>
        '<label class="wide">'+label+'<textarea name="detail_'+name+'" rows="3">'+escapeHtml(value ?? '')+'</textarea></label>';
    const active = '<label>وضعیت<select name="detail_is_active"><option value="1" '+(item.is_active===false?'':'selected')+'>فعال</option><option value="0" '+(item.is_active===false?'selected':'')+'>غیرفعال</option></select></label>';
    const stores = ['google_play','app_store','cafe_bazaar','direct','official','other'];
    const storeSelect = (label, name, value) => '<label>'+label+'<select name="detail_'+name+'"><option value="">انتخاب کنید</option>'
        + stores.map(store => '<option value="'+store+'" '+(value===store?'selected':'')+'>'+store+'</option>').join('')
        + '</select></label>';
    let fields = '';
    if (kind === 'store_ratings') {
        fields = storeSelect('فروشگاه','store',item.store)
            + input('امتیاز از ۵','rating',item.rating,'number','min="0" max="5" step="0.01" required')
            + input('تعداد رأی','total_votes',item.total_votes,'number','min="0" step="1"')
            + input('منبع امتیاز','source_url',item.source_url,'url');
    } else if (kind === 'experiences') {
        fields = input('نام نمایشی / مستعار','display_name',item.display_name,'text','maxlength="120" required')
            + storeSelect('فروشگاه مبدأ','source_store',item.source_store)
            + input('امتیاز از ۵','rating',item.rating,'number','min="0" max="5" step="0.01"')
            + textarea('متن تجربه','body',item.body) + active;
    } else if (kind === 'faqs') {
        fields = input('پرسش','question',item.question,'text','maxlength="255" required')
            + textarea('پاسخ','answer',item.answer) + active;
    } else if (kind === 'updates') {
        fields = input('نسخه','version',item.version,'text','maxlength="80" required')
            + input('سکو','platform',item.platform)
            + input('عنوان تغییر','title',item.title,'text','maxlength="255" required')
            + input('تاریخ انتشار','released_at',item.released_at,'date')
            + textarea('شرح به‌روزرسانی','body',item.body) + active;
    }
    return '<article class="card detail-row" style="padding:12px;margin:8px 0"><div class="form-grid">'
        + fields + '<div class="toolbar"><button type="button" class="danger detail-remove">حذف</button></div>'
        + '</div></article>';
}

function bindDetailRemove(row) {
    row.querySelector('.detail-remove')?.addEventListener('click', () => row.remove());
}

function renderField(field, item) {
    const [key, label, type, extra] = field;
    const relation = type === 'relation' ? extra : ''; 
    const value = item ? valueFor(item, key) : (extra && !['draft|published', 'audio|video', '1|0'].includes(extra) ? extra : '');
    if (type === 'relation') {
        const uploadable = relation.startsWith('media:');
        const accept = relation === 'media:image' ? 'image/*'
            : relation === 'media:pdf' ? 'application/pdf'
            : relation === 'media:audio' ? 'audio/*'
            : relation === 'media:asset' ? 'audio/*,video/*' : '';
        return '<label' + (MULTI_FIELDS.includes(key) ? ' class="wide"' : '') + '>'
            + label + relationOptions(field, value)
            + (uploadable ? '<span class="relation-upload-wrap"><input type="file" class="relation-upload" data-relation-key="' + key + '" data-relation="' + relation + '" accept="' + accept + '"'
                + (MULTI_FIELDS.includes(key) ? ' multiple' : '') + '><small>یا فایل را همین‌جا بارگذاری کنید؛ پس از بارگذاری خودکار انتخاب می‌شود.</small></span>' : '')
            + '</label>';
    }
    if (type === 'readonly') {
        return '<label class="wide">'+label+'<textarea rows="3" readonly>'+escapeHtml(value)+'</textarea></label>';
    }
    if (type.startsWith('repeater:')) {
        const kind = type.split(':')[1];
        const rows = Array.isArray(value) ? value.map(entry => detailRow(kind, entry)).join('') : '';
        return '<div class="wide"><div class="section-title"><h3>'+label+'</h3></div>'
            + '<div id="repeater-'+kind+'">'+rows+'</div>'
            + '<button type="button" class="secondary" id="add-'+kind+'">＋ افزودن مورد</button></div>';
    }
    if (type === 'downloads') {
        const rows = Array.isArray(value) ? value.map(downloadRow).join('') : '';
        return '<div class="wide"><label>' + label + '</label><div id="download-rows">' + rows + '</div>'
            + '<button type="button" class="secondary" id="download-add">＋ افزودن لینک دریافت</button></div>';
    }
    if (type === 'textarea') {
        return '<label class="wide">' + label + '<textarea name="' + key + '" rows="4">'
            + escapeHtml(value) + '</textarea></label>';
    }
    if (type === 'select') {
        return '<label>' + label + '<select name="' + key + '">'
            + extra.split('|').map(option => '<option value="' + option + '" '
                + (String(value) === option ? 'selected' : '') + '>'
                + escapeHtml(({ draft: 'پیش‌نویس', published: 'منتشرشده', pending: 'در انتظار رسیدگی', resolved: 'رسیدگی‌شده', dismissed: 'ردشده', error: 'گزارش خطا', suggestion: 'پیشنهاد', audio: 'صوت', video: 'تصویر', 1: 'بله', 0: 'خیر' })[option] || option)
                + '</option>').join('') + '</select></label>';
    }
    const required = ['locale', 'title', 'name', 'slug'].includes(key);
    return '<label>' + label + (required ? ' <span style="color:#b42318">*</span>' : '') + '<input name="' + key + '" type="' + type + '" '
        + (required ? 'required ' : '')
        + (type === 'file' ? 'required accept="image/jpeg,image/png,image/webp,image/gif,audio/*,video/mp4,video/webm,video/quicktime,application/pdf"' : 'value="' + escapeHtml(value) + '"') + '></label>';
}

async function openForm(item = null) {
    try {
        await loadOptions();
        editing = item;
        activeLocale = item?.locale || 'fa';
        $('editor').hidden = false;
        $('form-title').textContent = item ? 'ویرایش مورد' : 'ایجاد مورد جدید';
        $('fields').innerHTML = cfg.fields.map(field => renderField(field, item)).join('');
        const localeInput = $('fields').querySelector('[name="locale"]');
        if (localeInput) localeInput.addEventListener('change', () => {
            activeLocale = localeInput.value || 'fa';
            const translatedFields = ['title','slug','excerpt','body','seo_title','seo_description','name','description','prayer_text','privacy_policy','technical_info','status'];
            translatedFields.forEach(key => {
                const control = $('fields').querySelector('[name="' + key + '"]');
                if (control) control.value = valueFor(item || {}, key);
            });
            ['experiences', 'faqs', 'updates'].forEach(kind => {
                const container = $('repeater-'+kind);
                if (!container) return;
                const translation = item?.application_translations?.find(row => row.locale === activeLocale);
                container.innerHTML = (translation?.[kind] || []).map(entry => detailRow(kind, entry)).join('');
                container.querySelectorAll('.detail-row').forEach(bindDetailRemove);
            });
        });
        if (moduleName === 'applications') {
            ['store_ratings', 'experiences', 'faqs', 'updates'].forEach(kind => {
                const container = $('repeater-'+kind);
                $('add-'+kind)?.addEventListener('click', () => {
                    container.insertAdjacentHTML('beforeend', detailRow(kind));
                    bindDetailRemove(container.lastElementChild);
                });
                container?.querySelectorAll('.detail-row').forEach(bindDetailRemove);
            });
            const rows = $('download-rows');
            $('download-add')?.addEventListener('click', () => {
                rows.insertAdjacentHTML('beforeend', downloadRow());
                bindDownloadRemove(rows.lastElementChild);
            });
            rows?.querySelectorAll('.download-row').forEach(bindDownloadRemove);
        }
        if (moduleName === 'media') {
            const fileInput = $('fields').querySelector('[name="file"]');
            if (fileInput) fileInput.addEventListener('change', () => {
                let preview = $('media-upload-preview');
                if (!preview) {
                    preview = document.createElement('div');
                    preview.id = 'media-upload-preview';
                    preview.className = 'wide';
                    $('fields').appendChild(preview);
                }
                const file = fileInput.files?.[0];
                if (!file) { preview.innerHTML = ''; return; }
                const url = URL.createObjectURL(file);
                const mime = file.type || '';
                const visual = mime.startsWith('image/') ? '<img src="' + url + '" alt="پیش‌نمایش فایل انتخاب‌شده" style="max-width:220px;max-height:160px;border-radius:10px">'
                    : mime.startsWith('audio/') ? '<audio controls src="' + url + '"></audio>'
                    : mime.startsWith('video/') ? '<video controls src="' + url + '" style="max-width:260px;max-height:180px"></video>'
                    : '<span>فایل انتخاب شد؛ پیش‌نمایش مستقیم ندارد.</span>';
                preview.innerHTML = visual + '<p>' + escapeHtml(file.name) + ' — ' + escapeHtml(formatBytes(file.size)) + '</p>';
            });
        }
        $('fields').querySelectorAll('.relation-upload').forEach(input => {
            input.addEventListener('change', async () => {
                const key = input.dataset.relationKey;
                const relation = input.dataset.relation;
                const select = $('fields').querySelector('[name="' + key + '"]');
                const files = Array.from(input.files || []);
                if (!files.length || !select) return;
                input.disabled = true;
                try {
                    const selected = MULTI_FIELDS.includes(key)
                        ? Array.from(select.selectedOptions).map(option => option.value)
                        : (select.value ? [select.value] : []);
                    for (const file of files) {
                        const body = new FormData();
                        body.append('file', file);
                        const result = await request('/api/v1/admin/media', { method: 'POST', body });
                        if (result.data) {
                            optionCache.media = [result.data, ...(optionCache.media || []).filter(item => String(item.id) !== String(result.data.id))];
                            selected.push(String(result.data.id));
                        }
                    }
                    select.innerHTML = relationOptions(
                        cfg.fields.find(field => field[0] === key),
                        MULTI_FIELDS.includes(key) ? selected : selected[selected.length - 1]
                    );
                    notify('فایل بارگذاری و به فرم اضافه شد. برای ثبت نهایی، فرم را ذخیره کنید.', true);
                    input.value = '';
                } catch (error) {
                    notify('بارگذاری فایل ناموفق بود: ' + error.message, false);
                } finally {
                    input.disabled = false;
                }
            });
        });
        const typeSelect = $('fields').querySelector('[name="type"]');
        if (typeSelect) typeSelect.addEventListener('change', () => {
            const mediaField = cfg.fields.find(field => field[0] === 'media_id');
            const mediaSelect = $('fields').querySelector('[name="media_id"]');
            if (mediaField && mediaSelect) {
                const selected = mediaSelect.value;
                mediaSelect.innerHTML = relationOptions(mediaField, selected);
            }

            const categoryField = cfg.fields.find(field => field[0] === 'category_ids');
            const categorySelect = $('fields').querySelector('[name="category_ids"]');
            if (categoryField && categorySelect) {
                const selected = Array.from(categorySelect.selectedOptions).map(option => option.value);
                categorySelect.innerHTML = relationOptions(categoryField, selected);
            }
        });
    } catch (error) {
        notify('بارگذاری گزینه‌های فرم ناموفق بود: ' + error.message, false);
    }
}

function formData() {
    const form = $('item-form');
    const data = {};
    const multiNames = MULTI_FIELDS;
    const formData = new FormData(form);
    for (const [key, value] of formData.entries()) {
        if (key.startsWith('download_') || key.startsWith('detail_')) continue;
        if (value instanceof File) {
            if (value.size) data[key] = value;
            continue;
        }
        if (multiNames.includes(key)) {
            if (!Array.isArray(data[key])) data[key] = [];
            data[key].push(Number(value));
        } else if (['featured_image_id', 'cover_image_id', 'parent_id'].includes(key)) {
            data[key] = value === '' ? null : Number(value);
        } else if (['icon_id', 'media_id', 'position', 'sort_order'].includes(key)) {
            if (value !== '') data[key] = Number(value);
        } else if (key === 'platforms') {
            data[key] = value ? String(value).split(',').map(part => part.trim()).filter(Boolean) : [];
        } else if (key === 'is_active') {
            data[key] = value === '1';
        } else if (key === 'technical_info') {
            if (value.trim()) {
                try { data.technical_info = JSON.parse(value); }
                catch (_) { throw new Error('اطلاعات فنی باید JSON معتبر باشد.'); }
                if (!data.technical_info || Array.isArray(data.technical_info) || typeof data.technical_info !== 'object') {
                    throw new Error('اطلاعات فنی باید به شکل یک شیء JSON باشد.');
                }
            } else {
                data.technical_info = {};
            }
        } else if (['installation_count', 'total_votes', 'average_rating'].includes(key)) {
            data[key] = value === '' ? null : Number(value);
        } else {
            data[key] = value;
        }
    }
    if (moduleName === 'applications' && $('download-rows')) {
        data.downloads = Array.from($('download-rows').querySelectorAll('.download-row')).map((row, index) => ({
            store:row.querySelector('[name="download_store"]').value,
            platform:row.querySelector('[name="download_platform"]').value || null,
            label:row.querySelector('[name="download_label"]').value.trim() || null,
            url:row.querySelector('[name="download_url"]').value.trim(),
            position:index,
            is_active:row.querySelector('[name="download_active"]').value === '1'
        })).filter(item => item.url);
    }
    if (moduleName === 'applications') {
        const readRows = (kind, fields) => Array.from($('repeater-'+kind)?.querySelectorAll('.detail-row') || []).map((row, index) => {
            const item = {position:index};
            fields.forEach(field => {
                const control = row.querySelector('[name="detail_'+field+'"]');
                if (!control) return;
                const value = control.value.trim();
                if (field === 'rating' || field === 'total_votes') item[field] = value === '' ? null : Number(value);
                else if (field === 'is_active') item[field] = value === '1';
                else item[field] = value === '' ? null : value;
            });
            return item;
        });
        data.store_ratings = readRows('store_ratings', ['store','rating','total_votes','source_url']);
        data.experiences = readRows('experiences', ['display_name','source_store','rating','body','is_active']);
        data.faqs = readRows('faqs', ['question','answer','is_active']);
        data.updates = readRows('updates', ['version','platform','title','body','released_at','is_active']);
    }
    for (const name of multiNames) {
        if (form.querySelector('[name="' + name + '"]')) data[name] = data[name] || [];
    }
    for (const name of ['featured_image_id', 'cover_image_id', 'parent_id']) {
        const control = form.querySelector('[name="' + name + '"]');
        if (control && control.value === '') data[name] = null;
    }
    return data;
}

$('create').addEventListener('click', () => openForm());
$('cancel').addEventListener('click', () => { $('editor').hidden = true; });
$('refresh').addEventListener('click', load);
$('search').addEventListener('input', render);
$('status-filter').addEventListener('change', () => {
    currentPage = 1;
    load();
});

$('item-form').addEventListener('submit', async event => {
    event.preventDefault();
    try {
        const data = formData();
        if (editing && moduleName === 'audio-video') delete data.type;
        if (moduleName === 'applications') {
            data.prayer_translations = { fa: data.prayer_fa || '', ur: data.prayer_ur || '', en: data.prayer_en || '' };
            delete data.prayer_fa; delete data.prayer_ur; delete data.prayer_en;
            data.media = [];
            if (data.icon_id) data.media.push({ media_id: data.icon_id, role: 'icon' });
            const add = (ids, role) => (ids || []).forEach((id, index) => data.media.push({ media_id: id, role, position: index }));
            add(data.screenshot_ids, 'screenshot');
            add(data.prayer_pdf_ids, 'prayer_pdf');
            add(data.audio_ids, 'audio');
            for (const key of ['icon_id', 'screenshot_ids', 'prayer_pdf_ids', 'audio_ids']) delete data[key];
        }
        let options;
        if (cfg.upload) {
            const body = new FormData();
            body.append('file', data.file);
            options = { method: 'POST', body };
        } else {
            options = {
                method: editing ? (moduleName === 'application-reports' ? 'PATCH' : 'PUT') : 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(data)
            };
        }
        await request(cfg.endpoint + (editing ? '/' + editing.id : ''), options);
        notify('اطلاعات با موفقیت ذخیره شد.', true);
        $('editor').hidden = true;
        await load();
    } catch (error) {
        notify(error.message, false);
    }
});

$('table-body').addEventListener('click', async event => {
    const target = event.target;
    const id = target.dataset.id;
    if (!id) return;
    const item = items.find(record => String(record.id) === id);
    if (target.classList.contains('edit')) {
        if (moduleName === 'media') {
            notify('ویرایش فایل رسانه در این مرحله پشتیبانی نمی‌شود؛ فایل را حذف و نسخه جدید را بارگذاری کنید.', false);
            return;
        }
        try {
            const response = await request(cfg.endpoint + '/' + id);
            const record = response.data;
            const merged = AFPediaAdmin.mergeRecord(record);
            if (moduleName === 'audio-video') {
                merged.media_id = record.media?.id ?? '';
                merged.cover_image_id = record.cover_image?.id ?? '';
                merged.category_ids = record.category_ids || [];
                merged.application_ids = record.application_ids || [];
            }
            if (moduleName === 'applications') {
                const mediaOf = role => (record.media || []).filter(file => file.role === role).map(file => file.id);
                merged.category_ids = record.category_ids || [];
                merged.icon_id = mediaOf('icon')[0] ?? '';
                merged.screenshot_ids = mediaOf('screenshot');
                merged.prayer_pdf_ids = mediaOf('prayer_pdf');
                merged.audio_ids = mediaOf('audio');
            }
            await openForm(merged);
        } catch (error) {
            notify(error.message, false);
        }
    } else if (target.classList.contains('delete')) {
        if (!confirm('این مورد حذف شود؟')) return;
        try {
            await request(cfg.endpoint + '/' + id, { method: 'DELETE' });
            notify('مورد با موفقیت حذف شد.', true);
            await load();
        } catch (error) {
            notify(error.message, false);
        }
    }
});

load();
})();