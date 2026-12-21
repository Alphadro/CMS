@extends('admin.layout')
@section('title', 'تنظیمات سایت')
@section('heading', 'تنظیمات عمومی سایت')
@section('content')
<div class="page-heading"><div><div class="eyebrow">پیکربندی وب‌سایت</div><h1>تنظیمات عمومی</h1><p>اطلاعات عمومی و راه‌های ارتباطی سایت را مدیریت کنید.</p></div></div>
<div id="site-notice" class="notice" role="status" aria-live="polite"></div>
<form id="settings-form" class="card">
    <div class="form-grid" id="settings-fields"></div>
    <div class="toolbar"><button type="submit">ذخیره تنظیمات</button><button class="secondary" id="settings-refresh" type="button">بارگذاری مجدد</button></div>
</form>
@endsection
@push('scripts')
<script>window.AFPEDIA_SITE_MODULE = 'settings';</script>
<script src="{{ asset('assets/admin/site-management.js') }}" defer></script>
@endpush
