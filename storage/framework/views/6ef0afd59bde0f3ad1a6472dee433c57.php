<style>
.custody-shell { padding: 1.15rem 1.15rem 1.4rem; }
.c-hero {
    display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 1rem;
    padding: 1.2rem 1.35rem; border-radius: 18px; margin-bottom: 1rem;
    background: #1a2029;
    color: #fff; box-shadow: 0 10px 24px rgba(26, 32, 41, .22);
    border: 1px solid rgba(212, 168, 86, .28);
}
.c-hero h4 { margin: 0 0 .25rem; font-weight: 800; color: #f0d39a; }
.c-hero p { margin: 0; color: rgba(255,255,255,.78); font-size: .92rem; }
.c-hero-actions { display: flex; flex-wrap: wrap; gap: .5rem; }
.c-hero .btn { border: 0; border-radius: 999px; padding: .45rem 1rem; font-weight: 700; }
.c-hero .btn-light { background: #d4a856; color: #1a2029; }
.c-hero .btn-light:hover { background: #f0d39a; color: #1a2029; }
.c-hero .btn-ghost { background: rgba(255,255,255,.1); color: #fff; }
.c-hero .btn-ghost:hover { background: rgba(212, 168, 86, .22); color: #f0d39a; }
.c-stats { display: grid; grid-template-columns: repeat(4, 1fr); gap: .75rem; margin-bottom: 1rem; }
.c-stat {
    display: flex; align-items: center; gap: .75rem; padding: .9rem 1rem; border-radius: 16px;
    background: #fff; border: 1px solid #e7eef5; box-shadow: 0 4px 12px rgba(26, 32, 41, .04);
}
.c-stat-ico {
    width: 44px; height: 44px; border-radius: 14px; display: grid; place-items: center;
    background: rgba(212, 168, 86, .16); color: #b88a33; font-size: 1.05rem;
}
.c-stat.warn .c-stat-ico { background: #fff1f0; color: #c0392b; }
.c-stat-label { color: #7b8ba0; font-size: .78rem; font-weight: 700; }
.c-stat-value { font-size: 1.35rem; font-weight: 800; color: #1a2029; line-height: 1.1; }
.c-panel { background: #fff; border: 1px solid #e7eef5; border-radius: 16px; overflow: hidden; margin-bottom: 1rem; box-shadow: 0 4px 14px rgba(26, 32, 41, .04); }
.c-panel-head {
    padding: .85rem 1.05rem; font-weight: 800; color: #fff;
    background: linear-gradient(135deg, #2c3e50 0%, #34495e 100%);
    border-bottom: 3px solid #d4a856;
}
.c-panel-body { padding: 1rem; }
.c-filter { display: flex; flex-wrap: wrap; gap: .75rem; align-items: end; padding: .9rem 1rem; }
.c-filter label { display: block; font-size: .78rem; color: #7b8ba0; margin-bottom: .25rem; font-weight: 700; }
.c-filter .form-control, .c-filter .form-select { border-radius: 12px; border-color: #d7e2ec; min-width: 160px; }
.c-filter .btn { border-radius: 12px; font-weight: 700; }
.custody-shell .form-label { font-weight: 700; color: #1a2029; }
.custody-shell .btn-primary { background: #1a2029; border-color: #1a2029; font-weight: 700; }
.custody-shell .btn-primary:hover { background: #2a3340; border-color: #2a3340; }
.custody-shell .btn-outline-primary { color: #1a2029; border-color: #d4a856; font-weight: 700; }
.custody-shell .btn-outline-primary:hover { background: #d4a856; border-color: #d4a856; color: #1a2029; }
.custody-shell .btn-dark { background: #1a2029; border-color: #1a2029; font-weight: 700; }
.custody-shell .dataTables_wrapper { padding: .35rem .85rem .85rem; overflow-x: auto; }
.custody-shell table.dataTable { border: 0 !important; width: 100% !important; }
.custody-shell table.dataTable th,
.custody-shell table.dataTable td { white-space: nowrap; }
.custody-shell .table thead,
.custody-shell .table thead.table-dark,
.custody-shell table.dataTable thead {
    background: linear-gradient(135deg, #2c3e50 0%, #34495e 100%) !important;
    --bs-table-bg: transparent;
}
.custody-shell .table thead th,
.custody-shell table.dataTable thead th,
.custody-shell .table-dark th {
    background: transparent !important;
    color: #fff !important;
    font-size: .82rem;
    font-weight: 800;
    border: 0 !important;
    border-left: 1px solid rgba(255, 255, 255, .15) !important;
    padding: .75rem .65rem !important;
    text-align: center !important;
    vertical-align: middle;
}
.custody-shell .table thead th:last-child,
.custody-shell table.dataTable thead th:last-child {
    border-left: none !important;
}
.custody-shell .table tbody td,
.custody-shell table.dataTable tbody td {
    border-top: 1px solid #eef3f8 !important;
    padding: .7rem .65rem !important;
    color: #1d2b3a;
    text-align: center !important;
    vertical-align: middle;
}
.custody-shell .table-striped > tbody > tr:nth-of-type(odd) > * { background: #f8fafc; }
.custody-shell table.dataTable tbody tr:hover td,
.custody-shell .table-hover tbody tr:hover td { background: #f4efe4 !important; }
.custody-shell table.dataTable.no-footer { border-bottom: 0 !important; }
.custody-shell .dataTables_length select {
    border: 1px solid #d7e2ec; border-radius: 999px; padding: .3rem .8rem; outline: none; background: #fff;
}
.custody-shell .dataTables_info, .custody-shell .dataTables_paginate { font-size: .82rem; color: #6d7f93; }
.custody-shell .paginate_button { border-radius: 8px !important; }
.custody-shell .paginate_button.current { background: #1a2029 !important; color: #fff !important; border: 0 !important; }
.custody-shell .dt-buttons { display: flex; align-items: center; gap: 8px; }
.custody-shell .dt-buttons .btn { border-radius: 999px; font-weight: 700; }
.c-ltr { direction: ltr; unicode-bidi: isolate; }
.c-person { font-weight: 800; color: #1a2029; }
.c-muted { color: #8aa0b5; font-size: .78rem; }
.c-link { color: #b88a33; font-weight: 800; text-decoration: none; }
.c-link:hover { color: #d4a856; text-decoration: underline; }
.c-pill { border-radius: 999px !important; font-weight: 700; padding: .35em .7em; }
@media (max-width: 991px) { .c-stats { grid-template-columns: 1fr 1fr; } }
</style>
<?php /**PATH D:\projects\Asas\Asas-IMS_v2\resources\views/custodies/_theme.blade.php ENDPATH**/ ?>