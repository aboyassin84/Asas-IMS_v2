

<?php $__env->startSection('title', 'لوحة تحكم المخازن'); ?>

<?php $__env->startSection('content'); ?>
<style>
    /* ============================================= */
    /* المتغيرات الأساسية */
    /* ============================================= */
    :root {
        --gold: #d4a856;
        --gold-light: #f5d89b;
        --gold-dark: #b88a33;
        --gold-glow: rgba(212, 168, 86, 0.35);
        --primary: #d4a856;
        --secondary: #b88a33;
        --success: #00b894;
        --info: #0984e3;
        --warning: #fdcb6e;
        --danger: #e17055;
        --light: #f8f9fa;
        --dark: #1b1b1b;
        --dark2: #2a2a2a;
        --bg-gradient: linear-gradient(135deg, #1b1b1b 0%, #2a2a2a 40%, #3a3a3a 60%, #1b1b1b 100%);
        --card-shadow: 0 4px 20px rgba(212, 168, 86, 0.15);
        --hover-shadow: 0 12px 40px rgba(212, 168, 86, 0.28);
        --glass-bg: rgba(255, 255, 255, 0.95);
        --glass-border: rgba(255, 255, 255, 0.4);
    }

    /* ============================================= */
    /* الجسم العام والخلفية */
    /* ============================================= */
    body {
        font-family: 'Segoe UI', 'Tajawal', Tahoma, Geneva, Verdana, sans-serif;
        background:
            radial-gradient(circle at 10% 20%, rgba(212, 168, 86, 0.05) 0%, transparent 50%),
            radial-gradient(circle at 90% 80%, rgba(108, 92, 231, 0.05) 0%, transparent 50%),
            linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
        background-attachment: fixed;
        min-height: 100vh;
        -webkit-font-smoothing: antialiased;
        -moz-osx-font-smoothing: grayscale;
    }

    ::-webkit-scrollbar { width: 10px; height: 10px; }
    ::-webkit-scrollbar-track { background: #f1f1f1; border-radius: 10px; }
    ::-webkit-scrollbar-thumb {
        background: linear-gradient(135deg, var(--gold), var(--gold-dark));
        border-radius: 10px;
    }
    ::-webkit-scrollbar-thumb:hover { background: var(--gold-dark); }

    /* ============================================= */
    /* الهيدر الرئيسي */
    /* ============================================= */
    .asas-ribbon {
        height: 4px;
        background: linear-gradient(90deg, transparent, #f5d78a, #7dd3fc, #f5d78a, transparent);
    }
    .asas-seal {
        position: relative;
        z-index: 2;
        display: flex;
        align-items: center;
        gap: 14px;
        margin-bottom: 14px;
        padding: 10px 14px;
        border: 1px solid rgba(245, 215, 138, 0.45);
        border-radius: 16px;
        background: linear-gradient(90deg, rgba(212, 168, 86, 0.16), rgba(255, 255, 255, 0.04));
    }
    .asas-seal strong { display: block; color: #fff8e4; letter-spacing: 0.2px; }
    .asas-seal small { color: rgba(255, 255, 255, 0.72); }
    .asas-seal-mark {
        width: 46px;
        height: 46px;
        display: grid;
        place-items: center;
        border-radius: 14px;
        font-weight: 800;
        color: #1a1406;
        background: radial-gradient(circle at 35% 30%, #fff4cc, #d4a856 58%, #8a6420);
        box-shadow: 0 8px 18px rgba(212, 168, 86, 0.35);
    }
    .asas-seal-live {
        margin-right: auto;
        color: #bbf7d0;
        font-size: 13px;
        font-weight: 700;
    }
    .asas-seal-live i { font-size: 8px; margin-left: 6px; }

    .dashboard-header {
        background: linear-gradient(135deg, #0a2f52 0%, #162f6a 55%, #1b1b1b 100%);
        color: white;
        padding: .5rem 0;
        margin-bottom: 1rem;
        position: relative;
        overflow: hidden;
        box-shadow: 0 4px 30px rgba(0, 0, 0, 0.25);
    }

    .dashboard-header::before {
        content: '';
        position: absolute;
        top: -50%;
        left: -10%;
        width: 60%;
        height: 200%;
        background: radial-gradient(circle, rgba(212, 168, 86, 0.15) 0%, transparent 70%);
        animation: float-glow 8s ease-in-out infinite;
        border-radius: 50%;
    }

    .dashboard-header::after {
        content: '';
        position: absolute;
        bottom: -50%;
        right: -10%;
        width: 60%;
        height: 200%;
        background: radial-gradient(circle, rgba(108, 92, 231, 0.12) 0%, transparent 70%);
        animation: float-glow 10s ease-in-out infinite reverse;
        border-radius: 50%;
    }

    @keyframes float-glow {
        0%, 100% { transform: translate(0, 0) scale(1); }
        50% { transform: translate(20px, -20px) scale(1.1); }
    }

    .header-content { position: relative; z-index: 2; }
    .header-main-content {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 2rem;
        flex-wrap: wrap;
    }
    .company-info-section,
    .clock-filter-section {
        flex: 1;
        display: flex;
        flex-direction: column;
        gap: 1.5rem;
        min-width: 280px;
    }

    .company-logo {
        width: 75px;
        height: 75px;
        border-radius: 20px;
        background: white;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-left: 20px;
        backdrop-filter: blur(10px);
        border: 2px solid rgba(255, 255, 255, 0.3);
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.2);
        animation: bounce 3s ease-in-out infinite;
        transition: all 0.4s ease;
    }

    .company-logo:hover {
        transform: scale(1.1) rotate(5deg);
        box-shadow: 0 12px 35px rgba(212, 168, 86, 0.5);
    }

    .company-name {
        font-weight: 800;
        font-size: 1.9rem;
        margin-bottom: 0.5rem;
        background: linear-gradient(45deg, #fff, #ffeb3b, #fff);
        background-size: 200% auto;
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
        animation: shine 4s linear infinite;
        text-shadow: 0 2px 10px rgba(0, 0, 0, 0.2);
        letter-spacing: 0.5px;
    }

    @keyframes shine { to { background-position: 200% center; } }

    .company-slogan {
        font-size: 1rem;
        opacity: 0.9;
        font-weight: 300;
        letter-spacing: 1px;
    }

    @keyframes bounce {
        0%, 100% { transform: translateY(0); }
        50% { transform: translateY(-8px); }
    }

    /* ============================================= */
    /* الساعة الرقمية */
    /* ============================================= */
    .digital-clock {
        background: linear-gradient(135deg, rgba(255, 255, 255, 0.25), rgba(255, 255, 255, 0.1));
        border-radius: 20px;
        padding: 1.5rem 1.5rem;
        backdrop-filter: blur(20px);
        -webkit-backdrop-filter: blur(20px);
        border: 1px solid rgba(255, 255, 255, 0.35);
        box-shadow:
            0 8px 32px rgba(0, 0, 0, 0.15),
            inset 0 1px 0 rgba(255, 255, 255, 0.4);
        text-align: center;
        min-width: 230px;
        transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        position: relative;
        overflow: hidden;
    }

    .digital-clock::before {
        content: '';
        position: absolute;
        top: -50%;
        left: -50%;
        width: 200%;
        height: 200%;
        background: linear-gradient(45deg, transparent, rgba(255, 255, 255, 0.1), transparent);
        transform: rotate(45deg);
        animation: clock-shimmer 4s infinite;
    }

    @keyframes clock-shimmer {
        0% { transform: translateX(-100%) rotate(45deg); }
        100% { transform: translateX(100%) rotate(45deg); }
    }

    .digital-clock:hover {
        transform: translateY(-5px) scale(1.02);
        box-shadow: 0 15px 40px rgba(0, 0, 0, 0.25);
    }

    .clock-time {
        font-size: 2.6rem;
        font-weight: 800;
        font-family: 'Courier New', 'Consolas', monospace;
        letter-spacing: 3px;
        margin-bottom: 0.5rem;
        background: linear-gradient(45deg, #fff, #ffeb3b, #fff);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        text-shadow: 0 2px 10px rgba(0, 0, 0, 0.3);
        position: relative;
    }

    .clock-date {
        font-size: 1.1rem;
        opacity: 0.9;
        font-weight: 600;
        color: #fff;
        text-shadow: 0 1px 3px rgba(0, 0, 0, 0.3);
    }

    .clock-ampm {
        font-size: 1rem;
        font-weight: 700;
        color: #ffeb3b;
        margin-top: 0.25rem;
        text-shadow: 0 1px 2px rgba(0, 0, 0, 0.3);
        letter-spacing: 2px;
    }

    /* ============================================= */
    /* شريط الإحصائيات العلوي */
    /* ============================================= */
    .top-stats-bar {
        background: linear-gradient(135deg, rgba(255, 255, 255, 0.2), rgba(255, 255, 255, 0.08));
        border-radius: 20px;
        padding: 0.3rem 1rem;
        margin: 0.5rem 1rem;
        backdrop-filter: blur(20px);
        -webkit-backdrop-filter: blur(20px);
        border: 1px solid rgba(255, 255, 255, 0.25);
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.15);
    }

    .top-stat-item {
        text-align: center;
        padding: 0.5rem 0;
        position: relative;
        transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    }

    .top-stat-item:hover { transform: translateY(-3px); }

    .top-stat-icon {
        color: var(--gold);
        font-size: 1.5rem;
        margin-bottom: 0.3rem;
        opacity: 0.95;
        filter: drop-shadow(0 2px 4px rgba(0, 0, 0, 0.3));
    }

    .top-stat-value {
        font-size: 1.7rem;
        font-weight: 800;
        margin-bottom: 0.2rem;
        background: linear-gradient(45deg, #fff, #ffeb3b);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        text-shadow: 0 2px 8px rgba(0, 0, 0, 0.2);
        letter-spacing: 0.5px;
    }

    .top-stat-label {
        font-size: 0.78rem;
        opacity: 0.92;
        font-weight: 500;
        letter-spacing: 0.5px;
    }

    /* ============================================= */
    /* الفلتر */
    /* ============================================= */
    .filter-section {
        background: rgba(255, 255, 255, 0.95);
        border-radius: 15px;
        padding: 0.5rem 1rem;
        backdrop-filter: blur(20px);
        border: 1px solid rgba(255, 255, 255, 0.4);
        box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
        margin-bottom: 0.8rem;
        width: fit-content;
        transition: all 0.3s ease;
    }

    .filter-section:hover { box-shadow: 0 10px 35px rgba(212, 168, 86, 0.2); }
    .filter-section form { margin: 0; gap: 0.5rem; flex-wrap: nowrap; }

    .filter-section .form-select {
        margin: 0;
        flex-shrink: 0;
        border: 2px solid #e9ecef;
        transition: all 0.3s ease;
        border-radius: 10px;
    }

    .filter-section .form-select:focus {
        border-color: var(--gold);
        box-shadow: 0 0 0 3px rgba(212, 168, 86, 0.15);
    }

    .filter-section .btn {
        margin: 0;
        flex-shrink: 0;
        border-radius: 10px;
        transition: all 0.3s ease;
    }

    .filter-section .btn:hover { transform: rotate(180deg); }

    /* ============================================= */
    /* الرسوم المتحركة */
    /* ============================================= */
    .animated-element {
        opacity: 0;
        transform: translateY(30px);
        transition: all 0.7s cubic-bezier(0.25, 0.46, 0.45, 0.94);
    }

    .animated-element.visible { opacity: 1; transform: translateY(0); }
    .floating { animation: floating 3s ease-in-out infinite; }

    @keyframes floating {
        0%, 100% { transform: translateY(0px) rotate(0deg); }
        50% { transform: translateY(-12px) rotate(3deg); }
    }

    /* ============================================= */
    /* بطاقات Dashboard */
    /* ============================================= */
    .dashboard-card {
        background: white;
        border-radius: 20px;
        box-shadow: var(--card-shadow);
        border: 1px solid rgba(212, 168, 86, 0.08);
        transition: all 0.5s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        margin-bottom: 1.5rem;
        overflow: hidden;
        position: relative;
    }

    .dashboard-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: -100%;
        width: 100%;
        height: 2px;
        background: linear-gradient(90deg, transparent, var(--gold), transparent);
        transition: left 0.6s ease;
    }

    .dashboard-card:hover::before { left: 100%; }

    .dashboard-card:hover {
        transform: translateY(-8px) scale(1.01);
        box-shadow: var(--hover-shadow);
        border-color: rgba(212, 168, 86, 0.2);
    }

    .card-header {
        background: linear-gradient(135deg, var(--primary), var(--secondary));
        color: white;
        padding: 0.75rem 1.4rem;
        font-weight: 600;
        cursor: pointer;
        border: none;
        transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        display: flex;
        justify-content: space-between;
        align-items: center;
        border-radius: 20px 20px 0 0;
        position: relative;
        overflow: hidden;
        letter-spacing: 0.3px;
    }

    .card-header:hover {
        background: linear-gradient(135deg, var(--secondary), var(--primary));
        padding-right: 1.6rem;
    }

    /* ============================================= */
    /* كروت الإحصائيات */
    /* ============================================= */
    .stat-card {
        text-align: center;
        padding: 1.4rem 0.5rem;
        border-radius: 18px;
        color: white;
        margin: 0.3rem;
        min-height: 115px;
        display: flex;
        flex-direction: column;
        justify-content: center;
        position: relative;
        overflow: hidden;
        transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        box-shadow: 0 6px 20px rgba(0, 0, 0, 0.12);
    }

    .stat-card::before {
        content: '';
        position: absolute;
        top: -50%;
        right: -50%;
        width: 200%;
        height: 200%;
        background: radial-gradient(circle, rgba(255, 255, 255, 0.15) 0%, transparent 70%);
        opacity: 0;
        transition: opacity 0.4s ease;
    }

    .stat-card:hover {
        transform: translateY(-6px) scale(1.03);
        box-shadow: 0 15px 40px rgba(0, 0, 0, 0.2);
    }

    .stat-card:hover::before { opacity: 1; }

    .stat-card .stat-icon {
        font-size: 2.2rem;
        margin-bottom: 0.4rem;
        opacity: 0.95;
        filter: drop-shadow(0 2px 6px rgba(0, 0, 0, 0.25));
        transition: all 0.4s ease;
    }

    .stat-card:hover .stat-icon { transform: scale(1.15) rotate(-5deg); }

    .stat-card .stat-value {
        font-size: 1.7rem;
        font-weight: 800;
        margin-bottom: 0.25rem;
        text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.3);
        letter-spacing: 0.5px;
    }

    .stat-card .stat-label {
        font-size: 0.85rem;
        opacity: 0.95;
        font-weight: 500;
        letter-spacing: 0.3px;
    }

    .stat-card.purple { background: linear-gradient(135deg, #667eea, #764ba2); }
    .stat-card.blue { background: linear-gradient(135deg, #4facfe, #00f2fe); }
    .stat-card.green { background: linear-gradient(135deg, #43e97b, #38f9d7); }
    .stat-card.orange { background: linear-gradient(135deg, #fa709a, #fee140); color: #2d3748; }
    .stat-card.pink { background: linear-gradient(135deg, #a8edea, #fed6e3); color: #2d3748; }

    /* ============================================= */
    /* عناصر المخازن */
    /* ============================================= */
    .warehouse-item {
        background: linear-gradient(135deg, #f8f9fa, #ffffff);
        border-radius: 14px;
        padding: 1rem 1.1rem;
        transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        border: 1px solid #e9ecef;
        position: relative;
        overflow: hidden;
        height: 100%;
    }

    .warehouse-item::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        width: 4px;
        height: 100%;
        background: linear-gradient(180deg, var(--gold), var(--gold-dark));
        transform: scaleY(0);
        transform-origin: top;
        transition: transform 0.4s ease;
    }

    .warehouse-item:hover::before { transform: scaleY(1); }

    .warehouse-item:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 25px rgba(212, 168, 86, 0.18);
        border-color: var(--gold);
        background: linear-gradient(135deg, #ffffff, #fdf9f0);
    }

    .warehouse-item .wh-name { font-weight: 700; font-size: 0.98rem; color: #1a1a1a; letter-spacing: 0.3px; }

    .warehouse-item .wh-badge {
        font-size: 0.72rem;
        padding: 0.25rem 0.7rem;
        border-radius: 50px;
        font-weight: 600;
        box-shadow: 0 2px 6px rgba(212, 168, 86, 0.25);
    }

    .warehouse-stat-box {
        text-align: center;
        padding: 0.4rem 0.2rem;
        border-radius: 10px;
        background: white;
        transition: all 0.3s ease;
    }

    .warehouse-stat-box:hover { background: #f8f6f1; transform: translateY(-2px); }
    .warehouse-stat-box .num { font-size: 1.15rem; font-weight: 800; display: block; letter-spacing: 0.3px; }
    .warehouse-stat-box .lbl { font-size: 0.65rem; color: #777; font-weight: 600; letter-spacing: 0.3px; }

    /* ============================================= */
    /* 🎯 أحدث الأنشطة - تصميم Split Timeline (قائمتين) */
    /* ============================================= */
    .activities-split-wrapper {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 1.5rem;
        position: relative;
    }

    /* خط فاصل ذهبي في المنتصف */
    .activities-split-wrapper::before {
        content: '';
        position: absolute;
        top: 0;
        left: 50%;
        transform: translateX(-50%);
        width: 2px;
        height: 100%;
        background: linear-gradient(180deg,
            transparent 0%,
            var(--gold) 5%,
            rgba(212, 168, 86, 0.4) 50%,
            var(--gold) 95%,
            transparent 100%);
        opacity: 0.4;
    }

    .timeline-column {
        position: relative;
        padding: 0.5rem 0;
    }

    /* خط Timeline العمودي على اليمين (للعمود الأيمن) واليسار (للعمود الأيسر) */
    .timeline-column-right::before {
        content: '';
        position: absolute;
        top: 0;
        right: 18px;
        width: 3px;
        height: 100%;
        background: linear-gradient(180deg, var(--gold) 0%, rgba(212, 168, 86, 0.3) 50%, rgba(212, 168, 86, 0.05) 100%);
        border-radius: 3px;
    }

    .timeline-column-left::before {
        content: '';
        position: absolute;
        top: 0;
        left: 18px;
        width: 3px;
        height: 100%;
        background: linear-gradient(180deg, var(--gold) 0%, rgba(212, 168, 86, 0.3) 50%, rgba(212, 168, 86, 0.05) 100%);
        border-radius: 3px;
    }

    .column-header {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        margin-bottom: 1rem;
        padding: 0.5rem 0.8rem;
        background: linear-gradient(135deg, rgba(212, 168, 86, 0.08), rgba(212, 168, 86, 0.02));
        border-radius: 10px;
        border-right: 3px solid var(--gold);
        font-weight: 700;
        font-size: 0.85rem;
        color: var(--gold-dark);
    }

    .timeline-column-left .column-header {
        border-right: none;
        border-left: 3px solid var(--gold);
    }

    .column-header i { color: var(--gold); }

    .column-header .col-count {
        margin-right: auto;
        font-size: 0.7rem;
        color: #999;
        font-weight: 500;
    }

    /* نشاط العمود الأيمن (اتجاه RTL) */
    .activity-item-pro {
        position: relative;
        padding: 0.9rem 3rem 0.9rem 0.8rem;
        margin-bottom: 0.75rem;
        background: linear-gradient(135deg, #fafaf7, #ffffff);
        border-radius: 14px;
        border: 1px solid #f0ede8;
        transition: all 0.35s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        display: flex;
        align-items: flex-start;
        gap: 0.75rem;
    }

    /* النقطة الذهبية للعمود الأيمن (على اليمين) */
    .timeline-column-right .activity-item-pro::before {
        content: '';
        position: absolute;
        top: 50%;
        right: -1.4rem;
        width: 14px;
        height: 14px;
        border-radius: 50%;
        background: white;
        border: 3px solid var(--gold);
        transform: translateY(-50%);
        z-index: 2;
        transition: all 0.3s ease;
        box-shadow: 0 0 0 4px rgba(255, 255, 255, 1), 0 2px 8px rgba(212, 168, 86, 0.3);
    }

    /* النقطة الذهبية للعمود الأيسر (على اليسار) */
    .timeline-column-left .activity-item-pro::before {
        content: '';
        position: absolute;
        top: 50%;
        left: -1.4rem;
        width: 14px;
        height: 14px;
        border-radius: 50%;
        background: white;
        border: 3px solid var(--gold);
        transform: translateY(-50%);
        z-index: 2;
        transition: all 0.3s ease;
        box-shadow: 0 0 0 4px rgba(255, 255, 255, 1), 0 2px 8px rgba(212, 168, 86, 0.3);
    }

    .timeline-column-right .activity-item-pro {
        padding: 0.9rem 3rem 0.9rem 0.8rem;
        flex-direction: row-reverse;
    }

    .timeline-column-left .activity-item-pro {
        padding: 0.9rem 0.8rem 0.9rem 3rem;
    }

    .activity-item-pro:hover {
        box-shadow: 0 6px 20px rgba(0, 0, 0, 0.08);
        border-color: var(--gold);
        background: linear-gradient(135deg, #fffdf7, #ffffff);
    }

    .timeline-column-right .activity-item-pro:hover {
        transform: translateX(6px);
    }

    .timeline-column-left .activity-item-pro:hover {
        transform: translateX(-6px);
    }

    .activity-item-pro:hover::before {
        transform: translateY(-50%) scale(1.3);
        box-shadow: 0 0 0 4px rgba(255, 255, 255, 1), 0 0 15px rgba(212, 168, 86, 0.6);
    }

    .activity-item-pro:last-child { margin-bottom: 0; }

    .activity-icon-pro {
        width: 42px;
        height: 42px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.05rem;
        flex-shrink: 0;
        color: white;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        transition: all 0.3s ease;
    }

    .activity-item-pro:hover .activity-icon-pro {
        transform: scale(1.1) rotate(-8deg);
    }

    .activity-icon-pro.act-success { background: linear-gradient(135deg, #43e97b, #38f9d7); }
    .activity-icon-pro.act-primary { background: linear-gradient(135deg, #4facfe, #00f2fe); }
    .activity-icon-pro.act-warning { background: linear-gradient(135deg, #fdcb6e, #f093fb); }
    .activity-icon-pro.act-danger { background: linear-gradient(135deg, #e17055, #d63031); }
    .activity-icon-pro.act-info { background: linear-gradient(135deg, #667eea, #764ba2); }
    .activity-icon-pro.act-secondary { background: linear-gradient(135deg, #95a5a6, #6c757d); }

    .activity-content-pro { flex: 1; min-width: 0; }

    .activity-header-pro {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 0.35rem;
        gap: 0.5rem;
        flex-wrap: wrap;
    }

    .activity-title-pro {
        font-weight: 700;
        font-size: 0.88rem;
        color: #1a1a1a;
        margin: 0;
    }

    .activity-time-badge {
        display: inline-flex;
        align-items: center;
        gap: 0.3rem;
        font-size: 0.7rem;
        color: #888;
        background: #f5f3ee;
        padding: 0.2rem 0.6rem;
        border-radius: 50px;
        font-weight: 600;
        white-space: nowrap;
    }

    .activity-time-badge i { font-size: 0.62rem; color: var(--gold); }

    .activity-subtitle-pro {
        font-size: 0.78rem;
        color: #666;
        line-height: 1.5;
        display: flex;
        align-items: center;
        gap: 0.4rem;
        flex-wrap: wrap;
    }

    .activity-warehouse-badge {
        display: inline-flex;
        align-items: center;
        gap: 0.25rem;
        background: linear-gradient(135deg, var(--gold), var(--gold-dark));
        color: white !important;
        font-size: 0.68rem;
        font-weight: 600;
        padding: 0.2rem 0.55rem;
        border-radius: 50px;
        box-shadow: 0 2px 6px rgba(212, 168, 86, 0.3);
    }

    /* ============================================= */
    /* الرواكد والعهد */
    /* ============================================= */
    .alert-big-number {
        font-size: 3.5rem;
        font-weight: 900;
        line-height: 1;
        margin-bottom: 0.3rem;
        background: linear-gradient(135deg, currentColor, rgba(0,0,0,0.5));
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
    }

    /* ============================================= */
    /* الأزرار والشارات */
    /* ============================================= */
    .btn-gold {
        background: linear-gradient(135deg, #d4a856, #b88a33);
        border: none;
        color: white;
        font-weight: 600;
        transition: all 0.35s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        font-size: 0.82rem;
        padding: 0.5rem 1.3rem;
        border-radius: 50px;
        position: relative;
        overflow: hidden;
        box-shadow: 0 4px 12px rgba(212, 168, 86, 0.25);
        text-decoration: none;
        display: inline-block;
    }

    .btn-gold::before {
        content: '';
        position: absolute;
        top: 0;
        left: -100%;
        width: 100%;
        height: 100%;
        background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.3), transparent);
        transition: left 0.5s ease;
    }

    .btn-gold:hover::before { left: 100%; }

    .btn-gold:hover {
        transform: translateY(-2px) scale(1.05);
        box-shadow: 0 8px 20px rgba(212, 168, 86, 0.45);
        color: white;
    }

    .badge.bg-secondary {
        background: #6c757d !important;
        color: white;
        font-weight: 500;
        padding: 0.28rem 0.65rem;
        border-radius: 50px;
        font-size: 0.72rem;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.1);
    }

    .text-gold { color: #d4a856; }
    .fa-rotate-180 { transform: rotate(180deg); }
    .transition-transform { transition: transform 0.3s ease; }
    .badge.bg-primary { background: #d4a856 !important; }
    .badge.bg-success { background: #00b894 !important; }
    .badge.bg-warning { background: #fdcb6e !important; color: #1a1a1a; }
    .badge.bg-info { background: #0984e3 !important; }
    .badge.bg-danger { background: #e17055 !important; }

    /* ============================================= */
    /* ✅ صفحة الترحيب للمستخدمين العاديين - تنسيق مميز */
    /* ============================================= */
    .welcome-page {
        min-height: 85vh;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 2rem;
        position: relative;
    }

    /* خلفية مزخرفة */
    .welcome-page::before {
        content: '';
        position: absolute;
        top: -50%;
        right: -20%;
        width: 70%;
        height: 200%;
        background: radial-gradient(circle, rgba(212, 168, 86, 0.06) 0%, transparent 70%);
        border-radius: 50%;
        animation: float-bg 15s ease-in-out infinite;
        z-index: 0;
    }

    .welcome-page::after {
        content: '';
        position: absolute;
        bottom: -40%;
        left: -20%;
        width: 60%;
        height: 180%;
        background: radial-gradient(circle, rgba(108, 92, 231, 0.05) 0%, transparent 70%);
        border-radius: 50%;
        animation: float-bg 18s ease-in-out infinite reverse;
        z-index: 0;
    }

    @keyframes float-bg {
        0%, 100% { transform: translate(0, 0) scale(1); }
        50% { transform: translate(30px, -20px) scale(1.05); }
    }

    .welcome-card {
        background: white;
        border-radius: 30px;
        padding: 3.5rem 3rem;
        max-width: 750px;
        width: 100%;
        text-align: center;
        box-shadow: 0 25px 70px rgba(0, 0, 0, 0.08);
        border: 1px solid rgba(212, 168, 86, 0.12);
        position: relative;
        overflow: hidden;
        transition: all 0.5s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        z-index: 1;
        backdrop-filter: blur(10px);
    }

    .welcome-card:hover {
        transform: translateY(-8px);
        box-shadow: 0 35px 90px rgba(212, 168, 86, 0.15);
    }

    /* شريط ذهبي متحرك في الأعلى */
    .welcome-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 4px;
        background: linear-gradient(90deg, 
            var(--gold), 
            var(--gold-light), 
            var(--gold-dark), 
            var(--gold), 
            var(--gold-light));
        background-size: 300% 100%;
        animation: shimmer-gold 4s ease-in-out infinite;
    }

    @keyframes shimmer-gold {
        0% { background-position: 0% 0%; }
        50% { background-position: 100% 0%; }
        100% { background-position: 200% 0%; }
    }

    /* زوايا ذهبية */
    .welcome-card::after {
        content: '';
        position: absolute;
        bottom: 20px;
        right: 20px;
        width: 60px;
        height: 60px;
        border-right: 3px solid rgba(212, 168, 86, 0.15);
        border-bottom: 3px solid rgba(212, 168, 86, 0.15);
        border-radius: 0 0 15px 0;
        opacity: 0.5;
    }

    /* لوجو الشركة في صفحة الترحيب */
    .welcome-logo-wrapper {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 1rem;
        margin-bottom: 1.5rem;
    }

    .welcome-logo {
        width: 80px;
        height: 80px;
        border-radius: 50%;
        background: white;
        display: flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 8px 30px rgba(212, 168, 86, 0.2);
        border: 2px solid rgba(212, 168, 86, 0.2);
        transition: all 0.5s ease;
        overflow: hidden;
        padding: 10px;
    }

    .welcome-logo:hover {
        transform: scale(1.08) rotate(-5deg);
        box-shadow: 0 12px 40px rgba(212, 168, 86, 0.35);
        border-color: var(--gold);
    }

    .welcome-logo img {
        max-width: 100%;
        max-height: 100%;
        object-fit: contain;
    }

    .welcome-company-name {
        font-size: 1.8rem;
        font-weight: 800;
        color: #1a1a1a;
        text-align: right;
        line-height: 1.2;
    }

    .welcome-company-name span {
        background: linear-gradient(135deg, var(--gold), var(--gold-dark));
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
    }

    .welcome-company-sub {
        font-size: 0.85rem;
        color: #888;
        font-weight: 400;
        display: block;
    }

    /* الساعة في صفحة الترحيب */
    .welcome-clock {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 2rem;
        padding: 1rem 1.5rem;
        background: linear-gradient(135deg, #f8f6f1, #ffffff);
        border-radius: 18px;
        margin: 1.5rem 0;
        border: 1px solid rgba(212, 168, 86, 0.1);
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.03);
    }

    .welcome-clock-item {
        text-align: center;
    }

    .welcome-clock-item .label {
        font-size: 0.65rem;
        color: #999;
        text-transform: uppercase;
        letter-spacing: 1px;
        font-weight: 600;
        display: block;
        margin-bottom: 0.2rem;
    }

    .welcome-clock-item .value {
        font-size: 1.6rem;
        font-weight: 700;
        color: #1a1a1a;
        font-family: 'Courier New', monospace;
        background: linear-gradient(135deg, var(--gold), var(--gold-dark));
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
    }

    .welcome-clock-item .value.date-value {
        font-size: 0.95rem;
        font-weight: 600;
        color: #555;
        -webkit-text-fill-color: #555;
        background: none;
        font-family: 'Segoe UI', 'Tajawal', sans-serif;
    }

    .welcome-clock-divider {
        width: 1px;
        height: 40px;
        background: linear-gradient(180deg, transparent, rgba(212, 168, 86, 0.3), transparent);
    }

    /* صورة الملف الشخصي */
    .welcome-avatar {
        width: 100px;
        height: 100px;
        border-radius: 50%;
        background: linear-gradient(135deg, var(--gold-light), var(--gold-dark));
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 1rem;
        font-size: 3rem;
        color: white;
        box-shadow: 0 10px 35px rgba(212, 168, 86, 0.25);
        transition: all 0.5s ease;
        border: 4px solid white;
    }

    .welcome-card:hover .welcome-avatar {
        transform: scale(1.05) rotate(-5deg);
        box-shadow: 0 15px 50px rgba(212, 168, 86, 0.35);
    }

    .welcome-title {
        font-size: 2rem;
        font-weight: 800;
        color: #1a1a1a;
        margin-bottom: 0.3rem;
    }

    .welcome-title span {
        background: linear-gradient(135deg, var(--gold), var(--gold-dark));
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
    }

    .welcome-subtitle {
        font-size: 1.05rem;
        color: #666;
        margin-bottom: 0.5rem;
        line-height: 1.8;
    }

    .welcome-subtitle strong {
        color: var(--gold-dark);
    }

    .welcome-divider {
        width: 60px;
        height: 3px;
        background: linear-gradient(90deg, var(--gold), var(--gold-light));
        margin: 1.2rem auto;
        border-radius: 10px;
    }

    .welcome-features {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 1rem;
        margin-top: 1.5rem;
    }

    .welcome-feature {
        padding: 1.2rem 0.5rem;
        background: #f8f9fa;
        border-radius: 16px;
        transition: all 0.4s ease;
        border: 1px solid transparent;
    }

    .welcome-feature:hover {
        background: white;
        border-color: var(--gold-light);
        transform: translateY(-5px);
        box-shadow: 0 8px 25px rgba(212, 168, 86, 0.1);
    }

    .welcome-feature i {
        font-size: 2rem;
        color: var(--gold);
        margin-bottom: 0.5rem;
        display: block;
        transition: all 0.3s ease;
    }

    .welcome-feature:hover i {
        transform: scale(1.15);
        color: var(--gold-dark);
    }

    .welcome-feature span {
        font-size: 0.85rem;
        color: #555;
        font-weight: 500;
        display: block;
    }

    .welcome-footer {
        margin-top: 2rem;
        display: flex;
        justify-content: center;
        gap: 1rem;
        flex-wrap: wrap;
    }

    .welcome-footer .btn-gold {
        font-size: 0.9rem;
        padding: 0.6rem 1.8rem;
    }

    .welcome-footer .btn-outline {
        background: transparent;
        border: 2px solid var(--gold);
        color: var(--gold-dark);
        font-weight: 600;
        padding: 0.6rem 1.8rem;
        border-radius: 50px;
        transition: all 0.3s ease;
        text-decoration: none;
        display: inline-block;
    }

    .welcome-footer .btn-outline:hover {
        background: var(--gold);
        color: white;
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(212, 168, 86, 0.3);
    }

    /* ============================================= */
    /* الاستجابة للشاشات الصغيرة */
    /* ============================================= */
    @media (max-width: 991px) {
        .activities-split-wrapper {
            grid-template-columns: 1fr;
            gap: 1rem;
        }

        .activities-split-wrapper::before { display: none; }

        .timeline-column-right::before { right: 18px; }
        .timeline-column-left::before { right: 18px; left: auto; }

        .timeline-column-left .activity-item-pro {
            padding: 0.9rem 3rem 0.9rem 0.8rem;
            flex-direction: row-reverse;
        }

        .timeline-column-left .activity-item-pro::before {
            right: -1.4rem;
            left: auto;
        }

        .timeline-column-left .column-header {
            border-left: none;
            border-right: 3px solid var(--gold);
        }

        .timeline-column-left .activity-item-pro:hover { transform: translateX(6px); }
    }

    @media (max-width: 768px) {
        .header-main-content { flex-direction: column; gap: 1rem; }
        .clock-filter-section, .company-info-section { width: 100%; }
        .digital-clock { min-width: 100%; }
        .company-name { font-size: 1.4rem; }
        .top-stat-item { flex: 1; }
        .clock-time { font-size: 2rem; }
        .activity-title-pro { font-size: 0.8rem; }
        .activity-subtitle-pro { font-size: 0.72rem; }
        
        .welcome-card { padding: 2rem 1.5rem; }
        .welcome-title { font-size: 1.5rem; }
        .welcome-features { grid-template-columns: 1fr; }
        .welcome-avatar { width: 80px; height: 80px; font-size: 2.5rem; }
        .welcome-logo { width: 60px; height: 60px; padding: 8px; }
        .welcome-company-name { font-size: 1.3rem; }
        .welcome-clock { flex-direction: column; gap: 0.5rem; padding: 1rem; }
        .welcome-clock-divider { display: none; }
        .welcome-clock-item .value { font-size: 1.3rem; }
        .welcome-logo-wrapper { flex-direction: column; }
        .welcome-company-name { text-align: center; }
    }
</style>

<!-- ============================================= -->
<!-- عرض للمستخدمين العاديين (غير مدير المخزن) -->
<!-- ============================================= -->
<?php if(!auth()->user()->can('مدير المخزن')): ?>
<div class="welcome-page">
    <div class="welcome-card animated-element visible">
        
        <!-- اللوجو واسم الشركة -->
        <div class="welcome-logo-wrapper">
            <div class="welcome-logo">
                <img src="<?php echo e(asset('img/color_logoo.jpg')); ?>" alt="شعار الشركة">
            </div>
            <div class="welcome-company-name">
                <?php echo e(config('app.company_name')); ?>

                <span class="welcome-company-sub">منظومة إدارة المخازن</span>
            </div>
        </div>

        <!-- الساعة والتاريخ -->
        <div class="welcome-clock">
            <div class="welcome-clock-item">
                <span class="label">🕐 الوقت</span>
                <span class="value" id="welcome-time">--:--:--</span>
            </div>
            <div class="welcome-clock-divider"></div>
            <div class="welcome-clock-item">
                <span class="label">📅 التاريخ</span>
                <span class="value date-value" id="welcome-date">-- -- ----</span>
            </div>
        </div>

        <!-- صورة المستخدم -->
        <div class="welcome-avatar">
            <i class="fas fa-user-circle"></i>
        </div>

        <!-- الترحيب -->
        <h1 class="welcome-title">
            مرحباً <span><?php echo e(auth()->user()->name); ?></span> 👋
        </h1>
        <p class="welcome-subtitle">
            أنت الآن في <strong>منظومة إدارة المخازن</strong>.<br>
            يمكنك تصفح النظام والاطلاع على البيانات المتاحة لك.
        </p>
        <div class="welcome-divider"></div> 

        <!-- الميزات -->
        <div class="welcome-features">
            <div class="welcome-feature">
                <i class="fas fa-warehouse"></i>
                <span>متابعة المخازن</span>
            </div>
            <div class="welcome-feature">
                <i class="fas fa-boxes"></i>
                <span>عرض المنتجات</span>
            </div>
            <div class="welcome-feature">
                <i class="fas fa-chart-line"></i>
                <span>التقارير المتاحة</span>  
            </div>
        </div>

    </div>
</div>

<!-- ============================================= -->
<!-- عرض لمدير المخزن (لوحة التحكم الكاملة) -->
<!-- ============================================= -->
<?php else: ?>

<div class="card-body" id="container">
    <!-- Header -->
    <header class="dashboard-header">
        <div class="asas-ribbon" aria-hidden="true"></div>
        <div class="container header-content">
            <div class="asas-seal">
                <span class="asas-seal-mark">IMS</span>
                <div>
                    <strong>لوحة عمليات المخازن</strong>
                    <small>من طلب المواد حتى الاستلام والصرف والمرتجع، في دورة واحدة</small>
                </div>
                <span class="asas-seal-live"><i class="fas fa-circle"></i> مباشر</span>
            </div>
            <div class="header-main-content">
                <!-- Left Side: Filter -->
                <div class="company-info-section">
                    <div class="filter-section animated-element">
                        <form method="GET" action="<?php echo e(route('dashboard')); ?>" class="d-flex flex-wrap gap-2 align-items-center">
                            <select name="warehouse_id" class="form-select form-select-sm" style="width: 150px;" onchange="this.form.submit()">
                                <option value="">جميع المخازن</option>
                                <?php $__currentLoopData = $warehouses; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $warehouse): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <option value="<?php echo e($warehouse->id); ?>" <?php echo e($selectedWarehouse == $warehouse->id ? 'selected' : ''); ?>>
                                        <?php echo e($warehouse->name); ?>

                                    </option>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </select>
                            <a href="<?php echo e(route('dashboard')); ?>" class="btn btn-sm btn-light" title="إعادة التحميل">
                                <i class="fas fa-sync-alt"></i>
                            </a>
                        </form>
                    </div>

                    <!-- Company Logo and Name -->
                    <div class="d-flex align-items-center animated-element">
                        <div class="company-logo floating">
                            <img src="<?php echo e(asset('img/color_logoo.jpg')); ?>" alt="شعار الشركة" style="max-width: 90%; max-height: 100%; object-fit: contain;">
                        </div>
                        <div>
                            <h1 class="company-name mb-0"><?php echo e(config('app.company_name')); ?></h1>
                            <p class="company-slogan mb-0">منظومة إدارة المخازن</p>
                        </div>
                    </div>
                </div>

                <!-- Right Side: Digital Clock -->
                <div class="clock-filter-section">
                    <div class="digital-clock animated-element">
                        <div class="clock-time" id="current-time">--:--:--</div>
                        <div class="clock-date" id="current-date">-- -- ----</div>
                        <div class="clock-ampm" id="current-ampm">--</div>
                    </div>
                </div>
            </div>

            <!-- Top Stats Bar -->
            <div class="row top-stats-bar mt-0">
                <div class="col-4 top-stat-item">
                    <div class="top-stat-icon"><i class="fas fa-warehouse"></i></div>
                    <div class="top-stat-value"><?php echo e($totalWarehouses ?? 0); ?></div>
                    <div class="top-stat-label">إجمالي المخازن</div>
                </div>
                <div class="col-4 top-stat-item">
                    <div class="top-stat-icon"><i class="fas fa-boxes"></i></div>
                    <div class="top-stat-value"><?php echo e($totalProducts ?? 0); ?></div>
                    <div class="top-stat-label">المنتجات النشطة</div>
                </div>
                <div class="col-4 top-stat-item">
                    <div class="top-stat-icon"><i class="fas fa-tags"></i></div>
                    <div class="top-stat-value"><?php echo e($totalCategories ?? 0); ?></div>
                    <div class="top-stat-label">عدد الفئات</div>
                </div>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <div class="container pb-5">

        <!-- ============================================= -->
        <!-- 1. كروت الإحصائيات الرئيسية -->
        <!-- ============================================= -->
        <div class="row mb-3">
            <div class="col-md-3 animated-element">
                <div class="stat-card purple">
                    <div class="stat-icon"><i class="fas fa-file-invoice"></i></div>
                    <div class="stat-value"><?php echo e($pendingPurchaseRequests ?? 0); ?></div>
                    <div class="stat-label">طلبات شراء معلقة</div>
                </div>
            </div>
            <div class="col-md-3 animated-element">
                <div class="stat-card blue">
                    <div class="stat-icon"><i class="fas fa-box-open"></i></div>
                    <div class="stat-value"><?php echo e($pendingPurchaseOrders ?? 0); ?></div>
                    <div class="stat-label">أوامر توريد معلقة</div>
                </div>
            </div>
            <div class="col-md-3 animated-element">
                <div class="stat-card green">
                    <div class="stat-icon"><i class="fas fa-truck-loading"></i></div>
                    <div class="stat-value"><?php echo e($totalDispatchesMonth ?? 0); ?></div>
                    <div class="stat-label">صرف منتجات هذا الشهر</div>
                </div>
            </div>
            <div class="col-md-3 animated-element">
                <div class="stat-card pink">
                    <div class="stat-icon"><i class="fas fa-undo-alt"></i></div>
                    <div class="stat-value"><?php echo e($returnsMonth ?? 0); ?></div>
                    <div class="stat-label">مرتجع صرف هذا الشهر</div>
                </div>
            </div>
        </div>

        <!-- ============================================= -->
        <!-- 2. إحصائيات إضافية -->
        <!-- ============================================= -->
        <div class="row mb-3">
            <div class="col-md-6 animated-element">
                <div class="stat-card orange">
                    <div class="stat-icon"><i class="fas fa-users"></i></div>
                    <div class="stat-value"><?php echo e($totalSuppliers ?? 0); ?></div>
                    <div class="stat-label">الموردين النشطين</div>
                </div>
            </div>
            <div class="col-md-6 animated-element">
                <div class="stat-card purple" style="background: linear-gradient(135deg, #a29bfe, #6c5ce7);">
                    <div class="stat-icon"><i class="fas fa-list"></i></div>
                    <div class="stat-value"><?php echo e($totalCategories ?? 0); ?></div>
                    <div class="stat-label">إجمالي الفئات</div>
                </div>
            </div>
        </div>

        <!-- ============================================= -->
        <!-- 3. المخازن -->
        <!-- ============================================= -->
        <div class="row mb-3">
            <div class="col-12 animated-element">
                <div class="dashboard-card">
                    <div class="card-header" data-bs-toggle="collapse" data-bs-target="#warehousesCollapse" aria-expanded="true">
                        <span><i class="fas fa-warehouse me-2"></i>المخازن</span>
                        <span class="badge bg-light text-dark"><?php echo e($warehouseStats->count() ?? 0); ?> مخزن</span>
                        <i class="fas fa-chevron-down ms-2 transition-transform"></i>
                    </div>
                    <div class="collapse show" id="warehousesCollapse">
                        <div class="card-body">
                            <?php if(isset($warehouseStats) && $warehouseStats->count() > 0): ?>
                                <div class="row g-3">
                                    <?php $__currentLoopData = $warehouseStats; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $wh): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <div class="col-md-6 col-lg-4 animated-element">
                                        <div class="warehouse-item">
                                            <div class="d-flex justify-content-between align-items-center mb-2">
                                                <span class="wh-name"><i class="fas fa-building text-gold me-2"></i><?php echo e($wh->name); ?></span>
                                                <span class="wh-badge badge bg-primary"><?php echo e($wh->total_products ?? 0); ?> منتج</span>
                                            </div>
                                            <div class="row g-1 text-center">
                                                <div class="col-4">
                                                    <div class="warehouse-stat-box" style="border-right: 1px solid #e9ecef;">
                                                        <span class="num text-success"><?php echo e($wh->receipts_count ?? 0); ?></span>
                                                        <span class="lbl">استلام</span>
                                                    </div>
                                                </div>
                                                <div class="col-4">
                                                    <div class="warehouse-stat-box" style="border-right: 1px solid #e9ecef;">
                                                        <span class="num text-warning"><?php echo e($wh->dispatches_count ?? 0); ?></span>
                                                        <span class="lbl">صرف</span>
                                                    </div>
                                                </div>
                                                <div class="col-4">
                                                    <div class="warehouse-stat-box">
                                                        <span class="num text-info"><?php echo e($wh->returns_count ?? 0); ?></span>
                                                        <span class="lbl">مرتجع</span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </div>
                            <?php else: ?>
                                <div class="text-center py-4">
                                    <i class="fas fa-warehouse fa-2x text-muted mb-2"></i>
                                    <p class="text-muted mb-0">لا توجد مخازن</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ============================================= -->
        <!-- 4. الرواكد + العهد -->
        <!-- ============================================= -->
        <div class="row mb-3">
            <?php if(($dormantCount ?? 0) > 0): ?>
            <div class="col-md-6 animated-element">
                <div class="dashboard-card">
                    <div class="card-header" style="background: linear-gradient(135deg, #e17055, #d63031);">
                        <span><i class="fas fa-clock me-2"></i>🧊 أصناف راكدة</span>
                        <span class="badge bg-light text-danger"><?php echo e($dormantCount); ?></span>
                        <i class="fas fa-chevron-down ms-2 transition-transform"></i>
                    </div>
                    <div class="collapse show">
                        <div class="card-body">
                            <div class="text-center mb-3">
                                <div class="alert-big-number text-danger"><?php echo e($dormantCount); ?></div>
                                <p class="text-muted mb-0">صنف لم يتحرك منذ 90 يوم</p>
                            </div>
                            <?php if(!empty($dormantDetails)): ?>
                                <div class="list-group list-group-flush">
                                    <?php $__currentLoopData = $dormantDetails; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $warehouse => $data): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <div class="list-group-item d-flex justify-content-between align-items-center py-2">
                                        <span><i class="fas fa-building me-2 text-gold"></i><?php echo e(Str::limit($warehouse, 25)); ?></span>
                                        <span class="badge bg-danger"><?php echo e($data['count']); ?></span>
                                    </div>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </div>
                            <?php endif; ?>
                            <div class="text-center mt-3">
                                <a href="<?php echo e(route('dormant_products.report')); ?>" class="btn-gold btn-sm">
                                    <i class="fas fa-file-alt me-1"></i> تقرير الرواكد
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <?php if(($activeCustodies ?? 0) > 0): ?>
            <div class="col-md-6 animated-element">
                <div class="dashboard-card">
                    <div class="card-header" style="background: linear-gradient(135deg, #0984e3, #6c5ce7);">
                        <span><i class="fas fa-handshake me-2"></i>عهد نشطة</span>
                        <span class="badge bg-light text-primary"><?php echo e($activeCustodies); ?></span>
                        <i class="fas fa-chevron-down ms-2 transition-transform"></i>
                    </div>
                    <div class="collapse show">
                        <div class="card-body">
                            <div class="text-center mb-3">
                                <div class="alert-big-number text-primary"><?php echo e($activeCustodies); ?></div>
                                <p class="text-muted mb-0">متعهد/مقاول لديه عهد نشطة</p>
                            </div>
                            <div class="text-center">
                                <a href="<?php echo e(route('custodies.index')); ?>" class="btn-gold btn-sm">
                                    <i class="fas fa-eye me-1"></i> عرض العهد
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <!-- ============================================= -->
        <!-- 5. 🎯 أحدث الأنشطة - Split Timeline (20 حركة) -->
        <!-- ============================================= -->
        <div class="row mb-3">
            <div class="col-12 animated-element">
                <div class="dashboard-card">
                    <div class="card-header">
                        <span><i class="fas fa-history me-2"></i>أحدث الأنشطة</span>
                        <span class="badge bg-light text-dark">آخر 20 حركة</span>
                        <i class="fas fa-chevron-down ms-2 transition-transform"></i>
                    </div>
                    <div class="collapse show">
                        <div class="card-body">
                            <?php if(isset($recentActivities) && $recentActivities->count() > 0): ?>
                                <?php
                                    $activities = $recentActivities->take(20)->values();
                                    $halfCount = (int) ceil($activities->count() / 2);
                                    $leftColumn = $activities->slice(0, $halfCount);
                                    $rightColumn = $activities->slice($halfCount);
                                ?>

                                <div class="activities-split-wrapper">
                                    <!-- العمود الأيمن (الأحدث) -->
                                    <div class="timeline-column timeline-column-right">
                                        <div class="column-header">
                                            <i class="fas fa-bolt"></i>
                                            <span>الأحدث</span>
                                            <span class="col-count"><?php echo e($rightColumn->count()); ?> حركة</span>
                                        </div>
                                        <?php $__currentLoopData = $rightColumn; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $activity): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <div class="activity-item-pro">
                                            <div class="activity-icon-pro <?php echo e($activity->color ?? 'act-primary'); ?>">
                                                <?php if($activity->type == 'purchase_order'): ?>
                                                    <i class="fas fa-shopping-cart"></i>
                                                <?php elseif($activity->type == 'receipt'): ?>
                                                    <i class="fas fa-boxes"></i>
                                                <?php elseif($activity->type == 'dispatch'): ?>
                                                    <i class="fas fa-truck"></i>
                                                <?php elseif($activity->type == 'return'): ?>
                                                    <i class="fas fa-undo-alt"></i>
                                                <?php elseif($activity->type == 'transfer'): ?>
                                                    <i class="fas fa-exchange-alt"></i>
                                                <?php else: ?>
                                                    <i class="fas fa-circle"></i>
                                                <?php endif; ?>
                                            </div>
                                            <div class="activity-content-pro">
                                                <div class="activity-header-pro">
                                                    <h6 class="activity-title-pro"><?php echo e($activity->title); ?></h6>
                                                    <span class="activity-time-badge">
                                                        <i class="fas fa-clock"></i>
                                                        <?php echo e(\Carbon\Carbon::parse($activity->date)->diffForHumans()); ?>

                                                    </span>
                                                </div>
                                                <div class="activity-subtitle-pro">
                                                    <span><?php echo e($activity->subtitle); ?></span>
                                                    <?php if($activity->warehouse && $activity->warehouse != 'بدون مخزن'): ?>
                                                        <span class="activity-warehouse-badge">
                                                            <i class="fas fa-warehouse"></i>
                                                            <?php echo e($activity->warehouse); ?>

                                                        </span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                    </div>

                                    <!-- العمود الأيسر (الأقدم نسبياً) -->
                                    <div class="timeline-column timeline-column-left">
                                        <div class="column-header">
                                            <i class="fas fa-clock"></i>
                                            <span>السابقة</span>
                                            <span class="col-count"><?php echo e($leftColumn->count()); ?> حركة</span>
                                        </div>
                                        <?php $__currentLoopData = $leftColumn; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $activity): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <div class="activity-item-pro">
                                            <div class="activity-icon-pro <?php echo e($activity->color ?? 'act-primary'); ?>">
                                                <?php if($activity->type == 'purchase_order'): ?>
                                                    <i class="fas fa-shopping-cart"></i>
                                                <?php elseif($activity->type == 'receipt'): ?>
                                                    <i class="fas fa-boxes"></i>
                                                <?php elseif($activity->type == 'dispatch'): ?>
                                                    <i class="fas fa-truck"></i>
                                                <?php elseif($activity->type == 'return'): ?>
                                                    <i class="fas fa-undo-alt"></i>
                                                <?php elseif($activity->type == 'transfer'): ?>
                                                    <i class="fas fa-exchange-alt"></i>
                                                <?php else: ?>
                                                    <i class="fas fa-circle"></i>
                                                <?php endif; ?>
                                            </div>
                                            <div class="activity-content-pro">
                                                <div class="activity-header-pro">
                                                    <h6 class="activity-title-pro"><?php echo e($activity->title); ?></h6>
                                                    <span class="activity-time-badge">
                                                        <i class="fas fa-clock"></i>
                                                        <?php echo e(\Carbon\Carbon::parse($activity->date)->diffForHumans()); ?>

                                                    </span>
                                                </div>
                                                <div class="activity-subtitle-pro">
                                                    <span><?php echo e($activity->subtitle); ?></span>
                                                    <?php if($activity->warehouse && $activity->warehouse != 'بدون مخزن'): ?>
                                                        <span class="activity-warehouse-badge">
                                                            <i class="fas fa-warehouse"></i>
                                                            <?php echo e($activity->warehouse); ?>

                                                        </span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                    </div>
                                </div>
                            <?php else: ?>
                                <div class="text-center py-5 text-muted">
                                    <div style="font-size: 3.5rem; opacity: 0.3;">
                                        <i class="fas fa-inbox"></i>
                                    </div>
                                    <p class="mb-0 mt-2">لا توجد أنشطة حديثة</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ============================================= -->
        <!-- 6. حالة عدم وجود تنبيهات -->
        <!-- ============================================= -->
        <?php if(
            ($dormantCount ?? 0) == 0 &&
            ($pendingPurchaseRequests ?? 0) == 0 &&
            ($pendingPurchaseOrders ?? 0) == 0 &&
            ($activeCustodies ?? 0) == 0
        ): ?>
        <div class="row">
            <div class="col-12 animated-element">
                <div class="dashboard-card text-center py-4" style="border: 2px dashed var(--gold); background: linear-gradient(135deg, #fffdf7, #fff);">
                    <div class="mb-2">
                        <i class="fas fa-check-circle text-success" style="font-size: 3rem; filter: drop-shadow(0 4px 10px rgba(0, 184, 148, 0.3));"></i>
                    </div>
                    <h5 class="fw-bold" style="color: var(--gold); letter-spacing: 0.5px;">✨ كل شيء على ما يرام ✨</h5>
                    <p class="text-muted mb-0">لا توجد تنبيهات حالياً، المخزون في حالة ممتازة</p>
                </div>
            </div>
        </div>
        <?php endif; ?>

    </div>
</div>
<?php endif; ?>

<!-- Scripts -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // =============================================
    // تحديث الساعة في صفحة الترحيب
    // =============================================
    function updateWelcomeClock() {
        const now = new Date();
        let hours = now.getHours();
        let minutes = now.getMinutes();
        let seconds = now.getSeconds();
        const ampm = hours >= 12 ? 'PM' : 'AM';
        hours = hours % 12;
        hours = hours ? hours : 12;
        hours = hours.toString().padStart(2, '0');
        minutes = minutes.toString().padStart(2, '0');
        seconds = seconds.toString().padStart(2, '0');
        const timeString = `${hours}:${minutes}:${seconds}`;
        
        const dateString = now.toLocaleDateString('en-us', {
            weekday: 'long',
            year: 'numeric',
            month: 'long',
            day: 'numeric'
        });

        const welcomeTime = document.getElementById('welcome-time');
        const welcomeDate = document.getElementById('welcome-date');
        if (welcomeTime) welcomeTime.textContent = timeString;
        if (welcomeDate) welcomeDate.textContent = dateString;
    }

    // تحديث الساعة فوراً وكل ثانية
    updateWelcomeClock();
    setInterval(updateWelcomeClock, 1000);

    // =============================================
    // الساعة الرقمية في لوحة التحكم (للمدير)
    // =============================================
    function updateClock() {
        const now = new Date();
        let hours = now.getHours();
        let minutes = now.getMinutes();
        let seconds = now.getSeconds();
        const ampm = hours >= 12 ? 'PM' : 'AM';
        hours = hours % 12;
        hours = hours ? hours : 12;
        hours = hours.toString().padStart(2, '0');
        minutes = minutes.toString().padStart(2, '0');
        seconds = seconds.toString().padStart(2, '0');
        const timeString = `${hours}:${minutes}:${seconds}`;
        const dateString = now.toLocaleDateString('en-US', {
            weekday: 'long', year: 'numeric', month: 'long', day: 'numeric'
        });
        const clockTime = document.getElementById('current-time');
        const clockDate = document.getElementById('current-date');
        const clockAmpm = document.getElementById('current-ampm');
        if (clockTime) clockTime.textContent = timeString;
        if (clockDate) clockDate.textContent = dateString;
        if (clockAmpm) clockAmpm.textContent = ampm;
    }
    updateClock();
    setInterval(updateClock, 1000);

    // =============================================
    // تأثيرات الحركة
    // =============================================
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) entry.target.classList.add('visible');
        });
    }, { threshold: 0.1 });
    document.querySelectorAll('.animated-element').forEach(el => observer.observe(el));

    // =============================================
    // تدوير سهم الـ Collapse
    // =============================================
    document.querySelectorAll('.card-header').forEach(header => {
        header.addEventListener('click', function() {
            const icon = this.querySelector('.fa-chevron-down');
            if (icon) icon.classList.toggle('fa-rotate-180');
        });
    });
});
</script>

<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\projects\Asas\Asas-IMS_v2\resources\views/dashboard.blade.php ENDPATH**/ ?>