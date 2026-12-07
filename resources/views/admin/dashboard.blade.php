@extends('admin.layout')
@section('title', 'داشبورد')
@section('heading', 'داشبورد مدیریت')
@section('content')
    <h1>خوش آمدید، {{ auth()->user()->name }}</h1>
    <p class="muted">نمای کلی محتوای ثبت‌شده در سامانه</p>
    <div class="grid">
        @foreach (['pages' => 'صفحات', 'applications' => 'اپلیکیشن‌ها', 'media' => 'رسانه‌ها', 'audio_video' => 'محتوای صوتی و تصویری', 'categories' => 'دسته‌بندی‌ها'] as $key => $label)
            <article class="card"><div class="muted">{{ $label }}</div><div class="stat">{{ $stats[$key] }}</div></article>
        @endforeach
    </div>
    <h2 style="margin-top:30px">دسترسی سریع</h2>
    <div class="grid">
        <a class="card" href="{{ route('admin.module', 'pages') }}">مدیریت صفحات <span class="muted">فهرست، ایجاد و ویرایش</span></a>
        <a class="card" href="{{ route('admin.module', 'applications') }}">مدیریت اپلیکیشن‌ها <span class="muted">اطلاعات و لینک‌های دریافت</span></a>
        <a class="card" href="{{ route('admin.module', 'media') }}">کتابخانه رسانه <span class="muted">بارگذاری و جست‌وجو</span></a>
        <a class="card" href="{{ route('admin.module', 'audio-video') }}">صوت و تصویر <span class="muted">محتوا و ارتباط با اپلیکیشن‌ها</span></a>
    </div>
@endsection
