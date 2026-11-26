<!DOCTYPE html>
<html>
<head>
    <title>خطأ في التقرير</title>
    <style>
        body { font-family: Arial; padding: 20px; background: #f8d7da; }
        .error-box { 
            background: white; 
            padding: 20px; 
            border-radius: 10px; 
            border: 2px solid #dc3545; 
            max-width: 800px; 
            margin: 50px auto; 
        }
        h1 { color: #dc3545; }
        pre { background: #f8f9fa; padding: 15px; border-radius: 5px; overflow: auto; }
    </style>
</head>
<body>
    <div class="error-box">
        <h1>🚨 حدث خطأ في توليد التقرير</h1>
        
        <h3>📝 الرسالة:</h3>
        <div style="background: #fff3cd; padding: 15px; border-radius: 5px; margin-bottom: 20px;">
            {{ $message ?? 'خطأ غير معروف' }}
        </div>
        
        <h3>🔍 تفاصيل الخطأ:</h3>
        <pre>{{ $error ?? 'لا توجد تفاصيل' }}</pre>
        
        @if(!empty($trace) && config('app.debug'))
        <h3>📋 Stack Trace:</h3>
        <pre style="font-size: 12px;">{{ $trace }}</pre>
        @endif
        
        <div style="margin-top: 30px;">
            <a href="javascript:history.back()" style="background: #dc3545; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;">
                ← العودة
            </a>
            <a href="/dashboard" style="background: #6c757d; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin-left: 10px;">
                🏠 الرئيسية
            </a>
        </div>
    </div>
</body>
</html>