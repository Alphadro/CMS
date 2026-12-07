<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'مدیریت') | AFPedia</title>
    <style>
        :root{font-family:Tahoma,Arial,sans-serif;color:#182230;background:#f4f6fa;font-size:14px}
        *{box-sizing:border-box}body{margin:0}a{color:inherit;text-decoration:none}
        .shell{min-height:100vh;display:grid;grid-template-columns:250px 1fr}
        aside{background:#17243a;color:#eaf0f8;padding:24px 16px}
        .brand{font-size:20px;font-weight:700;padding:8px 12px 28px}.nav{display:grid;gap:6px}
        .nav a{padding:12px;border-radius:8px;color:#d2dbea}.nav a:hover,.nav a.active{background:#2b3d59;color:#fff}
        .main{min-width:0}.topbar{height:68px;background:#fff;border-bottom:1px solid #e4e8ef;display:flex;align-items:center;justify-content:space-between;padding:0 28px}
        .content{padding:28px;max-width:1400px;margin:auto}.muted{color:#68758a}.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:16px}
        .card{background:#fff;border:1px solid #e4e8ef;border-radius:12px;padding:20px}.stat{font-size:28px;font-weight:700;margin-top:12px}
        .toolbar{display:flex;gap:10px;align-items:center;flex-wrap:wrap;margin:18px 0}
        button,.button{border:0;border-radius:8px;padding:10px 16px;background:#2457a6;color:#fff;cursor:pointer;font:inherit}
        button.secondary{background:#e9eef6;color:#23344d}button.danger{background:#b42318}
        input,select,textarea{font:inherit;padding:10px;border:1px solid #cfd7e3;border-radius:7px;background:#fff;width:100%}
        label{display:grid;gap:7px;color:#344054}.form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}
        .form-grid .wide{grid-column:1/-1}table{width:100%;border-collapse:collapse;background:#fff}
        th,td{text-align:right;padding:13px;border-bottom:1px solid #edf0f4}th{background:#f8fafc;color:#475467}
        .table-wrap{overflow:auto;border:1px solid #e4e8ef;border-radius:10px;background:#fff}
        .notice{padding:12px 14px;border-radius:8px;margin:12px 0;display:none}.notice.success{display:block;background:#ecfdf3;color:#027a48}.notice.error{display:block;background:#fef3f2;color:#b42318}
        .status{padding:4px 8px;border-radius:20px;background:#eef2f7;font-size:12px}
        @media(max-width:760px){.shell{grid-template-columns:1fr}aside{padding:12px}.brand{padding:8px 10px}.nav{display:flex;overflow:auto}.nav a{white-space:nowrap}.content{padding:16px}.form-grid{grid-template-columns:1fr}.topbar{padding:0 16px}}
    </style>
    @stack('head')
</head>
<body>
<div class="shell">
    <aside>
        <div class="brand">AFPedia CMS</div>
        <nav class="nav" aria-label="منوی مدیریت">
            <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">داشبورد</a>
            <a href="{{ route('admin.module', 'pages') }}" class="{{ request()->route('module') === 'pages' ? 'active' : '' }}">مدیریت صفحات</a>
            <a href="{{ route('admin.module', 'applications') }}" class="{{ request()->route('module') === 'applications' ? 'active' : '' }}">اپلیکیشن‌ها</a>
            <a href="{{ route('admin.module', 'media') }}" class="{{ request()->route('module') === 'media' ? 'active' : '' }}">رسانه‌ها</a>
            <a href="{{ route('admin.module', 'audio-video') }}" class="{{ request()->route('module') === 'audio-video' ? 'active' : '' }}">صوت و تصویر</a>
            <a href="{{ route('admin.module', 'categories') }}" class="{{ request()->route('module') === 'categories' ? 'active' : '' }}">دسته‌بندی‌ها</a>
        </nav>
    </aside>
    <section class="main">
        <header class="topbar">
            <span>@yield('heading', 'پنل مدیریت')</span>
            <form method="post" action="{{ route('logout') }}">@csrf <button class="secondary" type="submit">خروج از حساب</button></form>
        </header>
        <main class="content">@yield('content')</main>
    </section>
</div>
@stack('scripts')
</body>
</html>
