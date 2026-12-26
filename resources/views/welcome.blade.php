@extends('public.layout')
@section('content')
<section class="hero">
    <div class="wrap hero-grid">
        <div>
            <h1 id="hero-title">دعا همیشه همراه شماست</h1>
            <p id="hero-subtitle">نرم‌افزارهای مذهبی یافاطمه، متن دعا با ترجمه روان و صوت مداحان، روی گوشی و وب.</p>
            <p class="actions"><a class="button" href="/applications">دریافت نرم‌افزارها</a><a class="button ghost" href="/audio-video">شنیدن نواها</a></p>
        </div>
        <div class="arch" id="featured" aria-live="polite"><span>یافاطمه</span></div>
    </div>
</section>
<section class="block" id="apps"><div class="wrap">
    <div class="row"><h2>نرم‌افزارهای یافاطمه</h2><a href="/applications">همه نرم‌افزارها</a></div>
    <div class="cards apps" id="application-cards"><p class="empty">در حال دریافت…</p></div>
</div></section>
<section class="block dark" id="media"><div class="wrap">
    <div class="row"><h2>نوا و کلیپ</h2><a href="/audio-video">آرشیو کامل</a></div>
    <div class="cards" id="media-cards"><p class="empty">در حال دریافت…</p></div>
</div></section>
<section class="block" id="activities"><div class="wrap">
    <div class="row"><h2>رویدادها و فعالیت‌ها</h2><a href="/pages">همه مطالب</a></div>
    <div class="cards" id="latest-cards"><p class="empty">در حال دریافت…</p></div>
</div></section>
<section class="block tint" id="about"><div class="wrap narrow">
    <h2>درباره یافاطمه</h2>
    <p id="about-text">مجموعه یافاطمه برای ترویج معارف دینی، نرم‌افزار و محتوای صوتی و تصویری تولید می‌کند.</p>
</div></section>
<section class="block" id="contact"><div class="wrap narrow">
    <h2>پیشنهاد یا مشکلی دارید؟</h2>
    <p><a class="button" id="contact-link" href="/contact">پیام بفرستید</a></p>
</div></section>
@endsection
@section('scripts')<script src="{{ asset('js/public-site.js') }}" defer></script>@endsection
