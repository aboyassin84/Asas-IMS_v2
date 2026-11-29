<?php

namespace App\Http\Middleware;

use App\Support\Impersonation;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;

class ImpersonationReadOnly
{
    public function handle(Request $request, Closure $next)
    {
        if (!Impersonation::active()) {
            return $next($request);
        }

        DB::beforeExecuting(function (string $sql) {
            if ($this->isReadSql($sql)) {
                return;
            }

            throw new HttpException(403, 'وضع التقمص للعرض فقط. لا يمكن حفظ أو تعديل أي بيانات.');
        });

        $route = optional($request->route())->getName();
        if ($route === 'impersonation.stop') {
            return $next($request);
        }

        if (in_array($request->method(), ['GET', 'HEAD', 'OPTIONS'], true)) {
            return $next($request);
        }

        if ($request->has('draw') && $request->has('columns')) {
            return $next($request);
        }

        return $this->deny($request);
    }

    private function isReadSql(string $sql): bool
    {
        $sql = ltrim(preg_replace('/^\/\*.*?\*\//s', '', $sql) ?? $sql);

        if (preg_match('/^(select|show|describe|desc|explain|set|use)\b/i', $sql)) {
            return true;
        }

        if (preg_match('/^with\b/i', $sql) && !preg_match('/\b(insert|update|delete|replace)\b/i', $sql)) {
            return true;
        }

        return false;
    }

    private function deny(Request $request)
    {
        $message = 'وضع التقمص للعرض فقط. التنقل متاح، والحفظ والتعديل والإرسال غير مسموح.';

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'ok' => false,
                'success' => false,
                'message' => $message,
            ], 403);
        }

        return redirect()->back()->with('error', $message);
    }
}
