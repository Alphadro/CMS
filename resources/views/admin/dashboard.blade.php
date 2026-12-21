@extends('admin.layout')
@section('title','داشبورد')
@section('heading','داشبورد مدیریت')
@section('content')
<div class="page-heading"><div><div class="eyebrow">نمای کلی سامانه</div><h1>سلام، {{ auth()->user()->name }} 👋</h1><p>به پنل مدیریت AFPedia خوش آمدید. وضعیت محتوای سامانه را از اینجا دنبال کنید.</p></div></div>
@php
$statCards=[
['key'=>'pages','label'=>'صفحات ثبت‌شده','icon'=>'▤','accent'=>'#6240d4','tint'=>'#eee9ff'],
['key'=>'applications','label'=>'اپلیکیشن‌ها','icon'=>'▣','accent'=>'#087f70','tint'=>'#e1f6f1'],
['key'=>'media','label'=>'رسانه‌ها','icon'=>'▧','accent'=>'#d17a16','tint'=>'#fff1df'],
['key'=>'audio_video','label'=>'محتوای صوتی و تصویری','icon'=>'♫','accent'=>'#3274cb','tint'=>'#e6f1ff'],
['key'=>'categories','label'=>'دسته‌بندی‌ها','icon'=>'▦','accent'=>'#c14b91','tint'=>'#fceafa'],
];
@endphp
<div class="grid">
@foreach($statCards as $item)
<article class="card stat-card" style="--accent:{{ $item['accent'] }};--tint:{{ $item['tint'] }}">
<div class="stat-top"><span class="stat-label">{{ $item['label'] }}</span><span class="stat-icon">{{ $item['icon'] }}</span></div>
<div class="stat-number">{{ number_format($stats[$item['key']] ?? 0) }}</div><div class="stat-note">تعداد ثبت‌شده در سامانه</div>
</article>
@endforeach
</div>
<div class="section-title"><h2>میان‌برهای مدیریتی</h2><span>دسترسی مستقیم به بخش‌های اصلی</span></div>
<div class="quick-grid">
<a class="card quick-card" href="{{ route('admin.module','pages') }}"><span class="quick-icon" style="background:#eee9ff;color:#6240d4">▤</span><span><strong>مدیریت صفحات</strong><small>ایجاد و ویرایش صفحات</small></span></a>
<a class="card quick-card" href="{{ route('admin.module','applications') }}"><span class="quick-icon" style="background:#e1f6f1;color:#087f70">▣</span><span><strong>اپلیکیشن‌ها</strong><small>مدیریت اپلیکیشن‌ها</small></span></a>
<a class="card quick-card" href="{{ route('admin.module','media') }}"><span class="quick-icon" style="background:#fff1df;color:#d17a16">▧</span><span><strong>کتابخانه رسانه</strong><small>مدیریت فایل‌های رسانه‌ای</small></span></a>
<a class="card quick-card" href="{{ route('admin.module','audio-video') }}"><span class="quick-icon" style="background:#e6f1ff;color:#3274cb">♫</span><span><strong>صوت و تصویر</strong><small>مدیریت محتوای چندرسانه‌ای</small></span></a>
<a class="card quick-card" href="{{ route('admin.module','categories') }}"><span class="quick-icon" style="background:#fceafa;color:#c14b91">▦</span><span><strong>دسته‌بندی‌ها</strong><small>سامان‌دهی محتوا</small></span></a>
<a class="card quick-card" href="{{ route('admin.module','menus') }}"><span class="quick-icon" style="background:#eee9ff;color:#6240d4">☷</span><span><strong>مدیریت منوها</strong><small>ساختار ناوبری سایت</small></span></a>
<a class="card quick-card" href="{{ route('admin.module','settings') }}"><span class="quick-icon" style="background:#e6f1ff;color:#3274cb">⚙</span><span><strong>تنظیمات سایت</strong><small>اطلاعات و راه‌های ارتباطی</small></span></a>
<a class="card quick-card" href="{{ route('admin.module','application-reports') }}"><span class="quick-icon" style="background:#fff0e5;color:#b45b25">✉</span><span><strong>گزارش‌ها و پیشنهادها</strong><small>رسیدگی به پیام‌های کاربران</small></span></a>
</div>
@endsection