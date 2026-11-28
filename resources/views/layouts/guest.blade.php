<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'Laravel') }}</title>
    @include('partials.social-meta')
    <link rel="icon" href="{{ asset('img/logoo.png') }}" type="image/png">

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Scripts -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        body, html {
            margin: 0;
            padding: 0;
            height: 100%;
        }

        /* تحسين عرض البطاقة على الأجهزة المحمولة */
        .card {
            max-width: 100%;
            width: 100%;
        }

        /* لضمان أن الشعار يظهر بشكل متناسب مع الشاشات الصغيرة */
        .logo {
            width: 100%;
            max-width: 170px; /* أقصى عرض للشعار */
            height: auto;
        }

        /* النص في الأسفل سيكون باللون الأبيض وبحجم مناسب */
        .company-name {
            color: white;
            font-size: 1.2rem; /* حجم الخط */
            font-weight: bold;
            text-align: center;
            margin-top: 0.2rem; /* تقليل المسافة بين الشعار والنص */
            letter-spacing: 1px; /* زيادة التباعد بين الحروف قليلاً */
        }

        /* التباعد للبطاقة */
        .card-body {
            padding: 1rem;
        }
    </style>
</head>

<body class="bg-dark">
    <div class="d-flex flex-column justify-content-center align-items-center" style="min-height: 100vh; padding-top: 0;">
        <div class="mb-4">
            <a href="/">
                <img src="{{ asset('img/logoo.png') }}" alt="Logo" class="logo">
            </a>
        </div>
        
       

        <div class="card shadow-sm w-100" style="max-width: 28rem;">
            <div class="card-body">
                {{ $slot }}
            </div>
        </div>
    </div>

    <!-- Bootstrap 5 Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>
