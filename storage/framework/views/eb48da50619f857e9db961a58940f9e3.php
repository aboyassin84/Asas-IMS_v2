<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تسجيل الدخول - منظومة المخازن و التوريدات</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;600;700;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        :root {
            --gold: #d4a856;
            --gold-light: #f5d89b;
            --dark: #1b1b1b;
            --dark2: #2a2a2a;
            --white: #ffffff;
        }

        body {
            font-family: 'Cairo', sans-serif;
            min-height: 110vh;
            background: linear-gradient(135deg, #1b1b1b 0%, #2a2a2a 40%, #3a3a3a 60%, #1b1b1b 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 25px;
            position: relative;
            overflow: hidden;
        }

        /* عناصر ذهبية خلفية */
        .gold-circle {
            position: absolute;
            width: 300px;
            height: 300px;
            background: radial-gradient(circle, rgba(212,168,86,0.35), transparent 70%);
            border-radius: 50%;
            filter: blur(40px);
            animation: pulse 8s infinite ease-in-out;
        }

        .gold-circle:nth-child(1) { top: -50px; right: -50px; }
        .gold-circle:nth-child(2) { bottom: -60px; left: -40px; animation-delay: -3s; }

        @keyframes pulse {
            0% { transform: scale(0.95); opacity: 0.7;}
            50% { transform: scale(1.1); opacity: 1;}
            100% { transform: scale(0.95); opacity: 0.7;}
        }

        /* الكارد */
        .login-card {
            width: 100%;
            max-width: 500px;
            background: rgba(255, 255, 255, 0.08);
            border-radius: 18px;
            padding: 40px 35px;
            backdrop-filter: blur(14px);
            border: 1px solid rgba(212,168,86,0.35);
            box-shadow: 0 0 35px rgba(0,0,0,0.35);
            position: relative;
        }

        .login-card::before {
            content: "";
            position: absolute;
            top: -2px; left: -2px; right: -2px; bottom: -2px;
            border-radius: 20px;
            background: linear-gradient(135deg, rgba(212,168,86,0.6), transparent, rgba(212,168,86,0.3));
            z-index: -1;
        }

        /* اللوجو */
        .logo-img {
            width: 95px;
            height: 95px;
            border-radius: 15px;
            object-fit: cover;
            border: 3px solid var(--gold);
            box-shadow: 0 6px 18px rgba(212,168,86,0.45);
            margin-left: 15px;
        }

        .company-name {
            font-size: 30px;
            font-weight: 900;
            color: var(--gold-light);
            text-shadow: 0 0 8px rgba(212,168,86,0.55);
        }

        .system-title {
            color: #dddddd;
            font-size: 17px;
        }

        .system-subtitle {
            color: #bbbbbb;
            font-size: 14px;
        }

        /* الإدخالات */
        .input-container {
            position: relative;
        }

        .input-icon {
            position: absolute;
            right: 12px;
            top: 55%;
            transform: translateY(-50%);
            color: var(--gold);
            font-size: 18px;
        }

        .form-control {
            border-radius: 12px;
            padding-right: 45px;
            background: rgba(255,255,255,0.15);
            border: 1px solid rgba(255,255,255,0.25);
            color: #fff;
        }

        .form-control:focus {
            background: rgba(255,255,255,0.25);
            border-color: var(--gold);
            box-shadow: 0 0 8px rgba(212,168,86,0.55);
        }

        .password-toggle {
            position: absolute;
            left: 12px;
            top: 55%;
            transform: translateY(-50%);
            cursor: pointer;
            color: #aaa;
            background: none;
            border: none;
        }

        /* زر الدخول */
        .btn-login {
            background: linear-gradient(135deg, #b88a33, #d4a856, #b88a33);
            color: #1b1b1b;
            font-weight: 800;
            font-size: 18px;
            padding: 14px;
            width: 100%;
            border-radius: 12px;
            margin-top: 10px;
            border: none;
            box-shadow: 0 6px 15px rgba(212,168,86,0.45);
            position: relative;
            overflow: hidden;
        }

        .btn-login::before {
            content: "";
            position: absolute;
            top: 0; left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,.45), transparent);
            transition: 0.6s;
        }

        .btn-login:hover::before {
            left: 100%;
        }

        .btn-login:hover {
            box-shadow: 0 8px 20px rgba(212,168,86,0.75);
        }

        /* التوقيع */
        .producer-company {
            color: #ccc;
            text-align: center;
            margin-top: 20px;
            font-size: 14px;
        }

        .producer-company span {
            color: var(--gold);
            font-weight: 700;
        }
    </style>
</head>

<body>

    <!-- عناصر ذهبية -->
    <div class="gold-circle"></div>
    <div class="gold-circle"></div>

    <div class="login-card">

        <!-- اللوجو + اسم الشركة -->
        <div class="d-flex align-items-center mb-4">
            <img src="<?php echo e(asset('/img/logoo.png')); ?>" class="logo-img">
            <div>
                <h2 class="company-name"><?php echo e(config('app.company_name')); ?></h2>
                <p class="system-title">منظومة المخازن و التوريدات</p>
                <p class="system-subtitle">إدارة متكاملة للمخزون و التوريدات</p>
            </div>
        </div>

        <?php if(session('error')): ?>
            <div class="alert alert-danger"><?php echo e(session('error')); ?></div>
        <?php endif; ?>

        <form method="POST" action="<?php echo e(route('login')); ?>">
            <?php echo csrf_field(); ?>

            <!-- إدخال المستخدم -->
            <div class="mb-3">
                <label class="form-label text-light">البريد الإلكتروني أو اسم المستخدم</label>
                <div class="input-container">
                    <i class="fas fa-user input-icon"></i>
                    <input type="text" name="login" class="form-control" required>
                </div>
            </div>

            <!-- إدخال كلمة المرور -->
            <div class="mb-3">
                <label class="form-label text-light">كلمة المرور</label>
                <div class="input-container">
                    <i class="fas fa-lock input-icon"></i>
                    <input type="password" id="password" name="password" class="form-control" required>
                    <button type="button" class="password-toggle" id="togglePassword">
                        <i class="far fa-eye"></i>
                    </button>
                </div>
            </div>

            <button class="btn-login">
                <i class="fas fa-sign-in-alt ms-2"></i> تسجيل الدخول
            </button>
        </form>
        <div class="producer-company">
            منظومة برمجية مقدمة من 
            <a href="https://www.2metech.com" target="_blank" class="company-link" style=" text-decoration: none !important; font-weight: 700;">
                شركة 2ME للحلول التقنية
            </a>
        </div>


    </div>

    <script>
        document.getElementById('togglePassword').onclick = function () {
            const input = document.getElementById('password');
            const icon = this.querySelector('i');
            input.type = input.type === 'password' ? 'text' : 'password';
            icon.classList.toggle('fa-eye-slash');
        };
    </script>

</body>
</html>
<?php /**PATH D:\projects\Asas\Asas-IMS_v2\resources\views/auth/login.blade.php ENDPATH**/ ?>