<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class PurchaseManagerMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        if (Auth::check()) {
            $user = Auth::user();
            $currentRoute = $request->route() ? $request->route()->getName() : '';
            $currentUrl = rtrim($request->url(), '/'); // إزالة الشرطة المائلة من نهاية الـ URL

            // السماح بالوصول إلى صفحة تسجيل الدخول دائمًا
            if ($currentRoute === 'login') {
                return $next($request);
            }

            if ($user->role === 'purchase_manager') {
                // التحقق من الـ URL
                if (Str::contains($currentUrl, 'https://2metech.net/AlamerInvoices')) {
                    // السماح بالوصول إلى الروابط المتعلقة بالمشتريات
                    if (Str::startsWith($currentRoute, ['purchase_invoices', 'local_purchase_invoices']) ) {
                        return $next($request);
                    }
                    // توجيه إلى purchase_invoices.index إذا لم يكن الروت متعلقًا بالمشتريات
                    return redirect()->route('purchase_invoices.index')->with('error', 'ليس لديك صلاحية الوصول لهذه الصفحة');
                } elseif (Str::contains($currentUrl, 'https://2metech.net/Alamer')) {
                    // تسجيل الخروج فورًا إذا كان الـ URL هو Alamer
                    Auth::logout();
                    return redirect()->route('login')->with('error', 'تم تسجيل خروجك لأنك لا تملك صلاحية الوصول إلى هذا الموقع');
                }
                // إذا كان الـ URL غير متوقع، توجيه إلى purchase_invoices.index
                return redirect()->route('purchase_invoices.index')->with('error', 'ليس لديك صلاحية الوصول لهذه الصفحة');
            } elseif ($user->role === 'employee') {
                // التحقق من الـ URL
                if (Str::contains($currentUrl, 'https://2metech.net/Alamer')) {
                    // منع الوصول إلى روابط المشتريات
                    if (Str::startsWith($currentRoute, ['purchase_invoices', 'local_purchase_invoices'])) {
                        return redirect()->route('dashboard')->with('error', 'ليس لديك صلاحية الوصول لهذه الصفحة');
                    }
                    return $next($request);
                } elseif (Str::contains($currentUrl, 'https://2metech.net/AlamerInvoices')) {
                    // تسجيل الخروج فورًا إذا كان الـ URL هو AlamerInvoices
                    Auth::logout();
                    return redirect()->route('login')->with('error', 'تم تسجيل خروجك لأنك لا تملك صلاحية الوصول  ');
                }
                // إذا كان الـ URL غير متوقع، توجيه إلى dashboard
                return redirect()->route('dashboard')->with('error', 'ليس لديك صلاحية الوصول لهذه الصفحة');
            } else {
                // admin يشوف كل حاجة
                return $next($request);
            }
        }

        // إذا لم يكن مسجل دخول، يتم توجيهه لتسجيل الدخول
        return redirect()->route('login');
    }
}