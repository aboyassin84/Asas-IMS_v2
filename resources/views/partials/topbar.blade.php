<header class="app-topbar no-print" id="appTopbar">
    <div class="tb-start">
        <button type="button" class="tb-icon-btn" id="sidebarToggle" aria-label="إظهار أو إخفاء القائمة" title="القائمة">
            <i class="fas fa-bars"></i>
        </button>
        <div class="tb-heading">
            <span class="tb-section" id="tbSection" hidden></span>
            <h1 class="tb-title" id="tbTitle">@yield('title', 'المخازن')</h1>
        </div>
    </div>
    <div class="tb-center">
        <button type="button" class="tb-search" id="tbSearch" title="بحث عن صفحة">
            <i class="fas fa-search"></i>
            <span class="tb-search-label">ابحث عن الصفحة</span>
            <kbd>Ctrl K</kbd>
        </button>
    </div>
    <div class="tb-end">
        @auth
            @if (!empty($impersonating))
                <form method="POST" action="{{ route('impersonation.stop') }}" class="m-0" data-impersonation-exit="1">
                    @csrf
                    <button type="submit" class="tb-logout" title="إنهاء التقمص" style="background:#f59e0b;color:#1a2029;">
                        <i class="fas fa-right-left"></i>
                        <span>إنهاء التقمص</span>
                    </button>
                </form>
            @endif
            <form method="POST" action="{{ route('logout') }}" class="m-0">
                @csrf
                <button type="submit" class="tb-logout" title="تسجيل الخروج">
                    <i class="fas fa-right-from-bracket"></i>
                    <span>تسجيل الخروج</span>
                </button>
            </form>
        @endauth
    </div>
</header>
