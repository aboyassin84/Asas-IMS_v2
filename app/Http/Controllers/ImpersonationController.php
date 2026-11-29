<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Impersonation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ImpersonationController extends Controller
{
    public function index(Request $request)
    {
        $this->authorizeStart();

        $q = trim((string) $request->get('q', ''));
        $actor = Auth::user();
        $users = User::query()
            ->with(['warehouses:id,name'])
            ->withCount('permissions')
            ->where('id', '!=', $actor->id)
            ->when(!Impersonation::isProtectedAdmin($actor), function ($query) {
                $query->where('id', '!=', 1)->where('role', '!=', 'admin');
            })
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($inner) use ($q) {
                    $inner->where('name', 'like', '%'.$q.'%')
                        ->orWhere('email', 'like', '%'.$q.'%');
                });
            })
            ->orderByRaw("CASE WHEN status = 'active' THEN 0 ELSE 1 END")
            ->orderBy('name')
            ->get();

        return view('impersonation.index', compact('users', 'q'));
    }

    public function start(User $user)
    {
        $this->authorizeStart();

        if ($user->id === Auth::id()) {
            return redirect()->back()->with('error', 'لا يمكن تقمص حسابك الحالي.');
        }

        if (!Impersonation::canViewTarget(Auth::user(), $user)) {
            abort(403, 'لا يمكن تقمص حساب الأدمن.');
        }

        Impersonation::start($user);

        return redirect()->route('dashboard')->with('info', 'وضع عرض فقط: تشاهد حساب '.$user->name.' دون إمكانية الحفظ أو التعديل.');
    }

    public function stop()
    {
        if (!Impersonation::active()) {
            return redirect()->route('dashboard');
        }

        Impersonation::stop();

        return redirect()->route('impersonation.index')->with('success', 'تم إنهاء التقمص والعودة لحسابك.');
    }

    private function authorizeStart(): void
    {
        if (!Impersonation::allowed(Auth::user())) {
            abort(403, 'غير مصرح بتقمص الحسابات.');
        }
    }
}
