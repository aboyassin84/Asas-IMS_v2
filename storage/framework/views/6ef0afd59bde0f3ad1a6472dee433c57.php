<style>
.custody-shell { padding: 1.15rem 1.15rem 1.4rem; }
.c-hero {
    display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 1rem;
    padding: 1.15rem 1.25rem; border-radius: 18px; margin-bottom: 1rem;
    background: linear-gradient(135deg, #16324f 0%, #1f6f8b 55%, #2a9d8f 100%);
    color: #fff; box-shadow: 0 12px 28px rgba(22, 50, 79, .18);
}
.c-hero h4 { margin: 0 0 .2rem; font-weight: 800; }
.c-hero p { margin: 0; color: rgba(255,255,255,.82); font-size: .92rem; }
.c-hero-actions { display: flex; flex-wrap: wrap; gap: .5rem; }
.c-hero .btn { border: 0; border-radius: 999px; padding: .45rem 1rem; font-weight: 700; }
.c-hero .btn-light { background: #fff; color: #16324f; }
.c-hero .btn-ghost { background: rgba(255,255,255,.14); color: #fff; }
.c-stats { display: grid; grid-template-columns: repeat(4, 1fr); gap: .75rem; margin-bottom: 1rem; }
.c-stat {
    display: flex; align-items: center; gap: .75rem; padding: .85rem 1rem; border-radius: 16px;
    background: #fff; border: 1px solid #e7eef5;
}
.c-stat-ico {
    width: 42px; height: 42px; border-radius: 14px; display: grid; place-items: center;
    background: #e8f6f4; color: #1f6f8b; font-size: 1rem;
}
.c-stat.warn .c-stat-ico { background: #fff1f0; color: #c0392b; }
.c-stat-label { color: #7b8ba0; font-size: .78rem; }
.c-stat-value { font-size: 1.35rem; font-weight: 800; color: #16324f; line-height: 1.1; }
.c-panel { background: #fff; border: 1px solid #e7eef5; border-radius: 16px; overflow: hidden; margin-bottom: 1rem; }
.c-panel-head { padding: .85rem 1rem; font-weight: 800; color: #16324f; background: #f7fafc; border-bottom: 1px solid #eef3f8; }
.c-panel-body { padding: 1rem; }
.c-filter { display: flex; flex-wrap: wrap; gap: .75rem; align-items: end; padding: .9rem 1rem; }
.c-filter label { display: block; font-size: .78rem; color: #7b8ba0; margin-bottom: .25rem; font-weight: 700; }
.c-filter .form-control, .c-filter .form-select { border-radius: 12px; border-color: #d7e2ec; min-width: 160px; }
.c-filter .btn { border-radius: 12px; font-weight: 700; }
.custody-shell .dataTables_wrapper { padding: .35rem .85rem .85rem; overflow-x: auto; }
.custody-shell table.dataTable { border: 0 !important; width: 100% !important; }
.custody-shell table.dataTable th,
.custody-shell table.dataTable td { white-space: nowrap; }
.custody-shell table.dataTable thead th {
    background: #f4f8fb; color: #5d7086; font-size: .78rem; font-weight: 800;
    border-bottom: 0 !important; padding: .7rem .6rem !important;
}
.custody-shell table.dataTable tbody td { border-top: 1px solid #eef3f8 !important; padding: .7rem .6rem !important; color: #1d2b3a; }
.custody-shell table.dataTable tbody tr:hover td { background: #f6fbfb !important; }
.custody-shell table.dataTable.no-footer { border-bottom: 0 !important; }
.custody-shell .dataTables_length select {
    border: 1px solid #d7e2ec; border-radius: 999px; padding: .3rem .8rem; outline: none; background: #fff;
}
.custody-shell .dataTables_info, .custody-shell .dataTables_paginate { font-size: .82rem; color: #6d7f93; }
.custody-shell .paginate_button { border-radius: 8px !important; }
.c-dt-bar { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: .5rem; margin: .35rem 0; }
.c-ltr { direction: ltr; unicode-bidi: isolate; }
.c-person { font-weight: 800; color: #16324f; }
.c-muted { color: #8aa0b5; font-size: .78rem; }
.c-link { color: #1f6f8b; font-weight: 800; text-decoration: none; }
.c-link:hover { text-decoration: underline; }
.c-pill { border-radius: 999px !important; font-weight: 700; padding: .35em .7em; }
@media (max-width: 991px) { .c-stats { grid-template-columns: 1fr 1fr; } }
</style>
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (!window.jQuery || !jQuery.fn.DataTable) return;
    jQuery('.custody-table').each(function () {
        if (jQuery.fn.DataTable.isDataTable(this)) return;
        jQuery(this).DataTable({
            pageLength: 25,
            lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, 'الكل']],
            order: [],
            autoWidth: false,
            language: {
                lengthMenu: 'عرض _MENU_',
                zeroRecords: 'لا توجد سجلات',
                info: 'عرض _START_ إلى _END_ من _TOTAL_',
                infoEmpty: 'لا توجد سجلات',
                search: '',
                searchPlaceholder: 'ابحث في الجدول...',
                paginate: { next: 'التالي', previous: 'السابق' }
            },
            dom: '<"c-dt-bar"lf>rt<"c-dt-bar"ip>'
        });
    });
});
</script>
<?php /**PATH D:\projects\Asas\Asas-IMS_v2\resources\views/custodies/_theme.blade.php ENDPATH**/ ?>