@extends('public.layout')
@section('title', $title.' | یافاطمه')
@section('description', $description)
@section('content')
<div class="wrap page" id="page" data-section="{{ $section }}" data-slug="{{ $slug }}">
    <nav class="crumbs" aria-label="مسیر"><a href="/">خانه</a> / <a href="/{{ $section }}">{{ $section === 'applications' ? 'نرم‌افزارها' : ($section === 'pages' ? 'مطالب' : 'نوا و کلیپ') }}</a></nav>
    <h1 id="content-title">{{ $title }}</h1>
    <div id="filters" class="filters" hidden>
        <label>نوع <select id="media-type"><option value="">همه</option><option value="audio">صوت</option><option value="video">ویدئو</option></select></label>
        <label>دسته‌بندی <select id="media-category"><option value="">همه</option></select></label>
        <label>ترتیب <select id="media-sort"><option value="manual">پیشنهادی</option><option value="latest">جدیدترین</option><option value="title">عنوان</option></select></label>
    </div>
    <div class="cards" id="content-list" aria-live="polite"><p class="empty">در حال دریافت…</p></div>
    <article id="content-detail" hidden></article>
    <p><button class="button ghost" id="more" hidden>موارد بیشتر</button></p>
</div>
@endsection
@section('scripts')<script src="{{ asset('js/public-content.js') }}" defer></script>@endsection
