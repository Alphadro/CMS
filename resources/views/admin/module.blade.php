@extends('admin.layout')
@section('title', 'مدیریت محتوا')
@section('heading', 'مدیریت محتوا')
@section('content')
@push('head')
<style>
.module-heading-mark{width:52px;height:52px;border-radius:16px;background:linear-gradient(145deg,#eee9ff,#ddd4ff);color:#6240d4;display:grid;place-items:center;font-size:25px}
.module-toolbar{display:flex;align-items:flex-end;justify-content:space-between;gap:18px;margin-bottom:18px;padding:16px 18px}
.module-filters,.module-actions{display:flex;align-items:flex-end;gap:12px;flex-wrap:wrap}
.module-filters label{font-size:10px;color:#777891;min-width:190px}
.module-filters .search-field{width:min(310px,35vw)}
.module-filters .status-field{width:175px}
.module-filters input,.module-filters select{height:40px;font-size:12px}
.module-actions button{height:40px;white-space:nowrap}
.module-editor{margin:18px 0 20px;border-color:#dcd5fa}
.module-editor h2{font-size:16px;margin:0 0 18px}
.module-list{padding:18px;margin-top:16px}
.module-list-title{margin:0 0 14px}
.module-list .table-wrap{border:1px solid #ececf5}
.module-list th{font-weight:700;padding:14px 16px}
.module-list td{font-size:12px;color:#44445f;padding:13px 16px;vertical-align:middle}
.module-list tbody tr:hover{background:#faf9ff}
.module-list td button{font-size:11px;padding:7px 11px;margin:2px}
#pagination{padding:12px 3px;color:#777891;font-size:11px}
#pagination button:disabled{opacity:.4;cursor:not-allowed;transform:none}
#editor[hidden]{display:none}
@media(max-width:760px){.module-toolbar{align-items:stretch;flex-direction:column}.module-filters .search-field,.module-filters .status-field{width:100%;min-width:0}.module-actions{display:grid;grid-template-columns:1fr 1fr}.module-list{padding:12px}.module-heading-mark{width:43px;height:43px}}
</style>
@endpush

    <div class="page-heading">
        <div><div class="eyebrow">مدیریت و سامان‌دهی</div><h1 id="module-title">مدیریت</h1><p id="module-description">فهرست و مدیریت محتوا</p></div>
        <div class="module-heading-mark" aria-hidden="true">✦</div>
    </div>
    <div id="notice" class="notice" role="status" aria-live="polite"></div>
    <div class="module-toolbar card">
        <div class="module-filters">
            <label class="search-field"><span>جست‌وجو</span><input id="search" type="search" placeholder="جست‌وجو در صفحه فعلی..."></label>
            <label class="status-field"><span>وضعیت محتوا</span><select id="status-filter"><option value="">همه وضعیت‌ها</option><option value="draft">پیش‌نویس</option><option value="published">منتشرشده</option></select></label>
        </div>
        <div class="module-actions"><button id="refresh" class="secondary" type="button">↻ بروزرسانی</button><button id="create" type="button">＋ ایجاد مورد جدید</button></div>
    </div>
    <section class="card module-editor" id="editor" hidden>
        <h2 id="form-title">ایجاد مورد</h2>
        <form id="item-form">
            <div id="fields" class="form-grid"></div>
            <div class="toolbar"><button type="submit">ذخیره</button><button class="secondary" id="cancel" type="button">انصراف</button></div>
        </form>
    </section>
    <section class="card module-list"><div class="section-title module-list-title"><h2>فهرست اطلاعات</h2><span>مدیریت موارد ثبت‌شده</span></div><div class="table-wrap">
        <table><thead id="table-head"></thead><tbody id="table-body"><tr><td>در حال بارگذاری...</td></tr></tbody></table>
    </div></section>
    <div id="pagination" class="toolbar" aria-label="صفحه‌بندی" style="justify-content:space-between"></div>
@endsection
@push('scripts')
<script>
window.AFPEDIA_MODULE = @json($module);
</script>
<script src="{{ asset('assets/admin/form-record.js') }}" defer></script>
<script src="{{ asset('assets/admin/admin.js') }}" defer></script>
@endpush
