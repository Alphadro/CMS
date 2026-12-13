@extends('admin.layout')
@section('title', 'مدیریت محتوا')
@section('heading', 'مدیریت محتوا')
@section('content')
    <h1 id="module-title">مدیریت</h1>
    <p class="muted" id="module-description">فهرست و مدیریت محتوا</p>
    <div id="notice" class="notice" role="status" aria-live="polite"></div>
    <div class="toolbar">
        <input id="search" type="search" placeholder="جست‌وجو در صفحه فعلی..." style="max-width:280px">
        <select id="status-filter" style="max-width:180px"><option value="">همه وضعیت‌ها</option><option value="draft">پیش‌نویس</option><option value="published">منتشرشده</option></select>
        <button id="refresh" class="secondary" type="button">بروزرسانی</button>
        <button id="create" type="button">ایجاد مورد جدید</button>
    </div>
    <section class="card" id="editor" hidden>
        <h2 id="form-title">ایجاد مورد</h2>
        <form id="item-form">
            <div id="fields" class="form-grid"></div>
            <div class="toolbar"><button type="submit">ذخیره</button><button class="secondary" id="cancel" type="button">انصراف</button></div>
        </form>
    </section>
    <div class="table-wrap">
        <table><thead id="table-head"></thead><tbody id="table-body"><tr><td>در حال بارگذاری...</td></tr></tbody></table>
    </div>
    <div id="pagination" class="toolbar" aria-label="صفحه‌بندی" style="justify-content:space-between"></div>
@endsection
@push('scripts')
<script>
window.AFPEDIA_MODULE = @json($module);
</script>
<script src="{{ asset('assets/admin/form-record.js') }}" defer></script>
<script src="{{ asset('assets/admin/admin.js') }}" defer></script>
@endpush
