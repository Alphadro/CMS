<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0e3b47">
    <title>@yield('title', 'یافاطمه | دعا، نوا و نرم‌افزارهای مذهبی')</title>
    <meta name="description" content="@yield('description', 'یافاطمه؛ نرم‌افزارهای مذهبی، متن و صوت دعا، نوا و کلیپ')">
    <link rel="canonical" href="{{ url()->current() }}">
    <meta property="og:type" content="website">
    <meta property="og:locale" content="fa_IR">
    <meta property="og:title" content="@yield('title', 'یافاطمه')">
    <meta property="og:description" content="@yield('description', 'یافاطمه؛ نرم‌افزارهای مذهبی، دعا، نوا و کلیپ')">
    <meta property="og:url" content="{{ url()->current() }}">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Amiri&family=Markazi+Text:wght@500;700&family=Vazirmatn:wght@400;500;700&display=swap">
    <link rel="stylesheet" href="{{ asset('css/public-site.css') }}">
</head>
<body>
<a class="skip" href="#main">رفتن به محتوا</a>
<header class="header">
    <div class="wrap nav">
        <a class="brand" href="/"><span class="brand-mark" aria-hidden="true"></span><span data-site-name>یافاطمه</span></a>
        <button class="menu-toggle" id="menu-toggle" aria-label="منو" aria-expanded="false" aria-controls="menu">☰</button>
        <nav id="menu" class="menu" aria-label="منوی اصلی">
            <a href="/">خانه</a>
            <a href="/applications">نرم‌افزارها</a>
            <a href="/audio-video?type=video">نوا و کلیپ</a>
            <a href="/audio-video?type=audio">صوت مداحان</a>
            <a href="/pages">رویدادها و فعالیت‌ها</a>
            <a href="/contact">پشتیبانی و تماس</a>
        </nav>
    </div>
</header>
<main id="main">@yield('content')</main>
<footer class="footer">
    <div class="wrap footer-grid">
        <div><strong data-site-name>یافاطمه</strong><p>دعا، نوا و نرم‌افزارهای مذهبی در کنار هم.</p></div>
        <nav aria-label="دسترسی سریع"><a href="/applications">نرم‌افزارها</a><a href="/audio-video">آرشیو صوت و تصویر</a><a href="/pages/about">درباره ما</a><a href="/contact">تماس با ما</a></nav>
        <div id="footer-contact"><a id="footer-email" href="/contact">ارسال پیام</a></div>
    </div>
</footer>
<script src="{{ asset('js/public-common.js') }}" defer></script>
@yield('scripts')
</body>
</html>
