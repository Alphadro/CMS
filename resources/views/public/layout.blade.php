<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0b3d32">
    <meta name="description" content="@yield('meta_description', 'یافاطمه؛ همراهی برای ترویج معارف دینی، ادعیه کاربردی و محتوای چندرسانه‌ای')">
    <meta property="og:site_name" content="یافاطمه">
    <meta property="og:locale" content="fa_IR">
    <meta property="og:type" content="@yield('og_type', 'website')">
    <meta property="og:title" content="@yield('og_title', 'یافاطمه | روایتی برای زندگی بهتر')">
    <meta property="og:description" content="@yield('og_description', 'اپلیکیشن‌های مذهبی، صوت مداحان، نوا و کلیپ و معارف کاربردی از مجموعه یافاطمه')">
    <meta property="og:url" content="{{ url()->current() }}">
    <title>@yield('title', 'یافاطمه | روایتی برای زندگی بهتر')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="{{ asset('css/public-site.css') }}">
</head>
<body class="@yield('body_class')">
    <a class="skip-link" href="#main">رفتن به محتوا</a>
    <div class="topline">
        <div class="container">
            <span>با یافاطمه همراه باشید</span>
            <div class="topline-links">
                <span>فرهنگ، معرفت و زندگی</span>
                <span class="sep">✦</span>
                <a href="/audio-video?type=audio">صوت مداحان</a>
            </div>
        </div>
    </div>
    <header class="header">
        <div class="container nav">
            <a class="brand" href="/" aria-label="یافاطمه">
                <span class="brand-mark">۞</span>
                <span>
                    <strong id="site-name">یافاطمه</strong>
                    <small>معارف، دعا و رسانه</small>
                </span>
            </a>
            <nav class="nav-links" id="desktop-menu" aria-label="منوی اصلی">
                @yield('nav')
            </nav>
            <div class="nav-actions">
                <form class="search-form" action="/pages" method="get" role="search">
                    <label class="sr-only" for="site-search">جست‌وجو</label>
                    <input class="search" id="site-search" type="search" name="q" placeholder="جست‌وجو در سایت..." autocomplete="off">
                </form>
                <button class="menu-toggle" id="menu-toggle" aria-label="باز کردن منو" aria-expanded="false">☰</button>
            </div>
        </div>
        <nav class="mobile-panel" id="mobile-menu" aria-label="منوی موبایل">
            @yield('nav_mobile')
        </nav>
    </header>
    <main id="main">
        @yield('content')
    </main>
    <footer class="footer">
        <div class="container">
            <div class="footer-grid">
                <div>
                    <a class="brand footer-brand" href="/">
                        <span class="brand-mark">۞</span>
                        <span id="footer-site-name">یافاطمه</span>
                    </a>
                    <p>روایتی برای زندگی بهتر؛ همراه شما در مسیر معرفت، دعا و فرهنگ اسلامی.</p>
                </div>
                <div>
                    <h3>دسترسی سریع</h3>
                    <div class="footer-links">
                        <a href="/">صفحه اصلی</a>
                        <a href="/applications">اپلیکیشن‌ها</a>
                        <a href="/audio-video?type=video">نوا و کلیپ</a>
                        <a href="/audio-video?type=audio">صوت مداحان</a>
                        <a href="/pages">مطالب و فعالیت‌ها</a>
                    </div>
                </div>
                <div>
                    <h3>ارتباط با ما</h3>
                    <div class="footer-links" id="footer-contact">
                        <a href="#contact" id="footer-email">اطلاعات تماس</a>
                        <a href="/pages">پشتیبانی و پیشنهادها</a>
                        <a href="/login">ورود مدیران</a>
                    </div>
                </div>
            </div>
            <div class="copyright">تمامی حقوق این وب‌سایت متعلق به مجموعه یافاطمه است.</div>
        </div>
    </footer>
    @yield('scripts')
</body>
</html>
