<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0d4a3b">
    <meta name="description" content="یافاطمه؛ همراهی برای ترویج معارف دینی و فرهنگ اسلامی">
    <title>یافاطمه</title>
    <link rel="stylesheet" href="{{ asset('css/public-site.css') }}">
</head>
<body class="inner-page">
    <div class="topline"><div class="container"><span>با یافاطمه همراه باشید</span><span>فرهنگ، معرفت و زندگی</span></div></div>
    <header class="header"><div class="container nav">
        <a class="brand" href="/"><span class="brand-mark">۞</span><span id="site-name">یافاطمه</span></a>
        <nav class="nav-links" id="desktop-menu" aria-label="منوی اصلی"><a href="/">خانه</a><a href="/#about">معرفی</a><a href="/#activities">فعالیت‌ها</a><a href="/#media">رسانه</a><a href="/#apps">اپلیکیشن‌ها</a><a href="/#contact">ارتباط با ما</a></nav>
        <div class="nav-actions"><a class="login" href="/login">ورود / ثبت‌نام</a><button class="menu-toggle" id="menu-toggle" aria-label="باز کردن منو" aria-expanded="false">☰</button></div>
    </div><nav class="mobile-panel" id="mobile-menu" aria-label="منوی موبایل"><a href="/">خانه</a><a href="/#about">معرفی</a><a href="/#activities">فعالیت‌ها</a><a href="/#media">رسانه</a><a href="/#apps">اپلیکیشن‌ها</a></nav></header>
    <main class="container public-content-wrap">
        <div class="breadcrumbs"><a href="/">خانه</a><span> / </span><span id="content-breadcrumb">محتوا</span></div>
        <header class="public-content-heading"><span class="eyebrow" id="content-kicker">یافاطمه</span><h1 id="content-title">در حال بارگذاری...</h1><p id="content-description"></p></header>
        <div id="media-filters" class="media-filters" hidden aria-label="فیلتر آرشیو رسانه">
            <label>نوع محتوا <select id="media-type"><option value="">همه</option><option value="audio">صوت</option><option value="video">ویدئو</option></select></label>
            <label>دسته‌بندی <select id="media-category"><option value="">همه دسته‌ها</option></select></label>
            <label>مرتب‌سازی <select id="media-sort"><option value="manual">پیش‌فرض</option><option value="latest">جدیدترین</option><option value="oldest">قدیمی‌ترین</option><option value="title">عنوان</option></select></label>
        </div>
        <div id="content-search-wrap" class="media-filters" hidden>
            <label>جست‌وجو در محتوای همین صفحه
                <input id="content-search" type="search" autocomplete="off" placeholder="عنوان یا خلاصه محتوا...">
            </label>
        </div>
        <div id="content-list" class="cards" aria-live="polite"><div class="empty-state skeleton">در حال دریافت اطلاعات...</div></div>
        <nav id="content-pagination" class="content-pagination" aria-label="صفحه‌بندی محتوا"></nav>
        <article id="content-detail" class="public-detail" hidden></article>
    </main>
    <footer class="footer"><div class="container"><div class="footer-grid"><div><a class="brand" href="/" style="color:#fff"><span class="brand-mark">۞</span><span>یافاطمه</span></a><p>روایتی برای زندگی بهتر؛ همراه شما در مسیر معرفت و فرهنگ.</p></div><div><h3>دسترسی سریع</h3><div class="footer-links"><a href="/">صفحه اصلی</a><a href="/applications">اپلیکیشن‌ها</a><a href="/audio-video">آرشیو رسانه</a></div></div><div><h3>ارتباط با ما</h3><div class="footer-links" id="footer-contact"><span>اطلاعات تماس ثبت نشده است.</span></div></div></div><div class="copyright">تمامی حقوق این وب‌سایت متعلق به مجموعه یافاطمه است.</div></div></footer>
    <script src="{{ asset('js/public-content.js') }}" defer></script>
</body>
</html>
