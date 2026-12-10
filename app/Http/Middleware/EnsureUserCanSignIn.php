<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Livewire\Livewire;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserCanSignIn
{
    /**
     * Log out a signed-in user without `app.sign-in` (T-21): a worker signed in before the change or
     * restored by "Remember me", or a user whose role was changed to Worker. Workers use the kiosk.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User || $user->can('app.sign-in')) {
            return $next($request);
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        // Livewire shows its "page expired" prompt for 419; reloading then lands on the login page (or the kiosk).
        if (Livewire::isLivewireRequest()) {
            abort(419);
        }

        // The kiosk (T-10.1) needs no sign-in: show it to the now signed-out worker.
        if ($request->routeIs('kiosk')) {
            return $next($request);
        }

        return redirect()->route('login');
    }
}
