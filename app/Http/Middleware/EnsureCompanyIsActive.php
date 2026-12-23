<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureCompanyIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->isCompanyStaff() && $user->company?->status !== 'active') {
            return $this->logout($request, 'Your company account is inactive. Please contact support.');
        }

        // A staff account that was switched off by the Company Admin.
        if ($user && ($user->status ?? 'active') === 'inactive') {
            return $this->logout($request, 'Your account is inactive. Please contact your administrator.');
        }

        return $next($request);
    }

    private function logout(Request $request, string $message): Response
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('login')
            ->withErrors(['email' => $message]);
    }
}
