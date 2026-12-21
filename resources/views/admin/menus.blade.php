@extends('admin.layout')
@section('title', 'مدیریت منوها')
@section('heading', 'مدیریت منوهای سایت')
@section('content')
<div class="page-heading"><div><div class="eyebrow">ساختار ناوبری سایت</div><h1>مدیریت منوها</h1><p>منوهای هر زبان، پیوندها و زیرمنوها را مدیریت کنید.</p></div><button id="menu-create" type="button">＋ منوی جدید</button></div>
<div id="site-notice" class="notice" role="status" aria-live="polite"></div>
<section class="card"><div class="section-title"><h2>منوهای ثبت‌شده</h2><span>برای ویرایش، یک منو را انتخاب کنید.</span></div><div id="menu-list" class="grid"></div></section>
<section class="card" id="menu-editor" hidden style="margin-top:18px">
    <h2 id="menu-form-title">ایجاد منو</h2>
    <form id="menu-form">
        <div class="form-grid">
            <label>نام منو<input id="menu-name" required maxlength="160" placeholder="main"></label>
            <label>زبان<input id="menu-locale" required maxlength="12" value="fa"></label>
        </div>
        <div class="section-title"><h2>آیتم‌های منو</h2><button type="button" class="secondary" id="menu-add-item">＋ افزودن آیتم</button></div>
        <div id="menu-items" class="grid"></div>
        <div class="toolbar"><button type="submit">ذخیره منو</button><button type="button" class="secondary" id="menu-cancel">انصراف</button></div>
    </form>
</section>
@endsection
@push('scripts')
<script>window.AFPEDIA_SITE_MODULE = 'menus';</script>
<script src="{{ asset('assets/admin/site-management.js') }}" defer></script>
@endpush
