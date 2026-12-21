@extends('public.layout')

@section('body_class', 'inner-page')
@section('title', 'یافاطمه')

@section('nav')
    <a href="/">خانه</a>
    <a href="/#about">معرفی</a>
    <a href="/#activities">فعالیت‌ها</a>
    <a href="/audio-video">رسانه</a>
    <a href="/applications">اپلیکیشن‌ها</a>
    <a href="/#contact">ارتباط با ما</a>
@endsection

@section('nav_mobile')
    <a href="/">خانه</a>
    <a href="/#about">معرفی</a>
    <a href="/#activities">فعالیت‌ها</a>
    <a href="/audio-video">رسانه</a>
    <a href="/applications">اپلیکیشن‌ها</a>
@endsection

@section('content')
<div class="container public-content-wrap">
    <div class="breadcrumbs">
        <a href="/">خانه</a><span> / </span><span id="content-breadcrumb">محتوا</span>
    </div>
    <header class="public-content-heading">
        <span class="eyebrow" id="content-kicker">یافاطمه</span>
        <h1 id="content-title">در حال بارگذاری...</h1>
        <p id="content-description"></p>
    </header>
    <div id="media-filters" class="media-filters" hidden aria-label="فیلتر آرشیو رسانه">
        <label>نوع محتوا
            <select id="media-type">
                <option value="">همه</option>
                <option value="audio">صوت مداحان</option>
                <option value="video">نوا و کلیپ</option>
            </select>
        </label>
        <label>دسته‌بندی
            <select id="media-category">
                <option value="">همه دسته‌ها</option>
            </select>
        </label>
        <label>مرتب‌سازی
            <select id="media-sort">
                <option value="manual">پیش‌فرض</option>
                <option value="latest">جدیدترین</option>
                <option value="oldest">قدیمی‌ترین</option>
                <option value="title">عنوان</option>
            </select>
        </label>
    </div>
    <div id="content-search-wrap" class="media-filters" hidden>
        <label>جست‌وجو در محتوای همین صفحه
            <input id="content-search" type="search" autocomplete="off" placeholder="عنوان یا خلاصه محتوا...">
        </label>
    </div>
    <div id="content-list" class="cards" aria-live="polite">
        <div class="empty-state skeleton">در حال دریافت اطلاعات...</div>
    </div>
    <nav id="content-pagination" class="content-pagination" aria-label="صفحه‌بندی محتوا"></nav>
    <article id="content-detail" class="public-detail" hidden></article>
</div>
@endsection

@section('scripts')
    <script src="{{ asset('js/public-content.js') }}" defer></script>
@endsection
