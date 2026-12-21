@extends('public.layout')

@section('nav')
    <a class="active" href="/">خانه</a>
    <a href="#about">معرفی</a>
    <a href="#activities">فعالیت‌ها</a>
    <a href="#media">رسانه</a>
    <a href="#apps">اپلیکیشن‌ها</a>
    <a href="#contact">ارتباط با ما</a>
@endsection

@section('nav_mobile')
    <a href="/">خانه</a>
    <a href="#about">معرفی</a>
    <a href="#activities">فعالیت‌ها</a>
    <a href="#media">رسانه</a>
    <a href="#apps">اپلیکیشن‌ها</a>
    <a href="#contact">ارتباط با ما</a>
@endsection

@section('content')
<section class="hero" aria-labelledby="hero-title">
    <div class="hero-content">
        <span class="eyebrow">به دنیای یافاطمه خوش آمدید</span>
        <h1 id="hero-title">روایتی برای زندگی بهتر</h1>
        <p id="hero-subtitle">ما در یافاطمه مجموعه‌ای از ادعیه و زیارات کاربردی، اپلیکیشن‌های مذهبی و محتوای صوتی و تصویری را گرد آورده‌ایم تا دسترسی به معارف آسان‌تر باشد.</p>
        <div class="hero-actions">
            <a class="button" href="#apps">مشاهده اپلیکیشن‌ها <span aria-hidden="true">←</span></a>
            <a class="button button-outline" href="#about">بیشتر بدانید</a>
        </div>
        <div class="hero-stats" aria-label="نمای کلی مجموعه">
            <div><strong>+۳۰</strong><span>اپلیکیشن مذهبی</span></div>
            <div><strong>+۵۰۰</strong><span>عنوان صوت و تصویر</span></div>
            <div><strong>۳</strong><span>زبان ترجمه دعا</span></div>
        </div>
    </div>
</section>

<section id="about">
    <div class="container intro-grid">
        <div class="intro-copy">
            <span class="eyebrow">درباره مجموعه</span>
            <h2>با یافاطمه آشنا شوید</h2>
            <p id="about-text">مجموعه یافاطمه با هدف ترویج معارف دینی و فرهنگ اسلامی، محتوایی ارزشمند، متنوع و کاربردی در اختیار مخاطبان قرار می‌دهد؛ از اپلیکیشن تاملکوت تا آرشیو نوا، کلیپ و صوت مداحان.</p>
            <a class="button button-outline" href="/pages">معرفی بیشتر <span>←</span></a>
        </div>
        <div class="visual-card" role="img" aria-label="تصویر معرفی مجموعه یافاطمه">
            <span>یافاطمه</span>
            <small>معارف · دعا · رسانه</small>
        </div>
    </div>
</section>

<section class="features" id="activities">
    <div class="container">
        <div class="section-heading">
            <span class="eyebrow">فعالیت‌ها</span>
            <h2>مسیرهای همراهی با یافاطمه</h2>
        </div>
        <div class="feature-grid">
            <a class="feature" href="/pages">
                <div class="feature-icon">▤</div>
                <h3>مطالب و مقالات</h3>
                <p>یادداشت‌ها، معرفی مجموعه و فعالیت‌های فرهنگی</p>
            </a>
            <a class="feature" href="/applications">
                <div class="feature-icon">▣</div>
                <h3>اپلیکیشن‌های مذهبی</h3>
                <p>بیش از سی برنامه کاربردی برای دعا، زیارت و معرفت</p>
            </a>
            <a class="feature" href="/audio-video?type=video">
                <div class="feature-icon">▶</div>
                <h3>نوا و کلیپ</h3>
                <p>تولید محتوای تصویری و تواشیح گروه عطر یاس</p>
            </a>
            <a class="feature" href="/audio-video?type=audio">
                <div class="feature-icon">♫</div>
                <h3>صوت مداحان</h3>
                <p>آرشیو صوتی مداحان و هم‌خوانی‌های منتخب</p>
            </a>
        </div>
    </div>
</section>

<section class="content-section" id="latest">
    <div class="container">
        <div class="section-row">
            <h2>آخرین مطالب</h2>
            <a class="text-link" href="/pages">مشاهده همه ←</a>
        </div>
        <div class="cards" id="latest-cards">
            <div class="empty-state skeleton">در حال دریافت مطالب...</div>
        </div>
    </div>
</section>

<section id="apps">
    <div class="container">
        <div class="section-row">
            <div>
                <span class="eyebrow">محصولات</span>
                <h2>اپلیکیشن‌های یافاطمه</h2>
            </div>
            <a class="text-link" href="/applications">مشاهده همه ←</a>
        </div>
        <p class="section-lead">بیش از ۳۰ برنامه مذهبی با رابط کاربری روان، صوت مداح، ترجمه چندزبانه و امکانات کاربردی.</p>
        <div class="cards app-cards" id="application-cards">
            <div class="empty-state skeleton">در حال دریافت اپلیکیشن‌ها...</div>
        </div>
    </div>
</section>

<section class="content-section" id="media">
    <div class="container">
        <div class="section-row">
            <div>
                <span class="eyebrow">رسانه</span>
                <h2>تازه‌های صوت و تصویر</h2>
            </div>
            <a class="text-link" href="/audio-video">مشاهده آرشیو ←</a>
        </div>
        <p class="section-lead">بیش از ۵۰۰ عنوان محتوای چندرسانه‌ای با مشارکت جامعه مداحان و گروه سرود عطر یاس.</p>
        <div class="cards" id="media-cards">
            <div class="empty-state skeleton">در حال دریافت رسانه‌ها...</div>
        </div>
    </div>
</section>

<section class="support" id="contact">
    <div class="container support-inner">
        <div>
            <h2>همراه مسیر فرهنگی یافاطمه باشید</h2>
            <p>تولید محتوا و توسعه اپلیکیشن‌ها نیازمند همراهی شماست. برای همکاری، پیشنهاد یا پشتیبانی با ما در ارتباط باشید.</p>
        </div>
        <a class="button" href="/pages" id="contact-link">ارتباط و همراهی <span>←</span></a>
    </div>
</section>
@endsection

@section('scripts')
    <script src="{{ asset('js/public-site.js') }}" defer></script>
@endsection
