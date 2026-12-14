<?php

namespace App\Http\Middleware;

use App\Models\AuditLog;
use App\Services\AuditLogPresenterService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class TrackAuthenticatedSession
{
    /**
     * Record a genuine session entry (e.g., Remember-Me cookie restoration)
     * once per browser session so system actions never appear without a matching login entry.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check()) {
            $user = Auth::user();
            $alreadyRecorded = (bool) $request->session()->get('audit_login_recorded', false);
            $isSimulation = (bool) $request->session()->get('switched_from_super_admin', false);

            // Only track automatic persistent-cookie entries or live browser session resumptions
            // (never during actingAs() unit tests unless explicitly authenticating via recall cookie).
            $shouldRecordRemember = Auth::viaRemember()
                || (! app()->runningUnitTests() && ! $alreadyRecorded && ! $isSimulation);

            if (! $alreadyRecorded && ! $isSimulation && $shouldRecordRemember && $user) {
                $recentEntryExists = AuditLog::where('user_id', $user->id)
                    ->whereIn('action', AuditLog::LOGIN_ACTIONS)
                    ->where('created_at', '>=', now()->subMinutes(15))
                    ->exists();

                if (! $recentEntryExists) {
                    AuditLog::log('LOGIN_REMEMBER', 'User', $user->id, null, [
                        'role' => $user->role,
                        'method' => Auth::viaRemember() ? 'remember_cookie' : 'active_session_resume',
                        'via_remember' => Auth::viaRemember(),
                        '_module' => AuditLogPresenterService::inferModule('LOGIN_REMEMBER', 'User'),
                    ]);
                }

                $request->session()->put('audit_login_recorded', true);
            }
        }

        return $next($request);
    }
}
