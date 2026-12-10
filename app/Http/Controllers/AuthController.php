<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Models\ActivityLog;
use App\Models\Attendance;
use App\Models\CookingBatch;
use App\Models\Schedule;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;

class AuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->intended('/');
        }

        return view('auth.login');
    }

    public function login(LoginRequest $request, ActivityLogger $activityLogger): RedirectResponse
    {
        $credentials = $request->only('email', 'password');
        $email = strtolower(trim($credentials['email'] ?? ''));
        $password = $credentials['password'] ?? '';

        $key = 'login.'.$email.'.'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $seconds = RateLimiter::availableIn($key);
            $this->recordFailedLogin($activityLogger, $email);

            return back()->withErrors([
                'email' => 'Too many login attempts. Please try again in '.ceil($seconds / 60).' minute(s).',
            ])->onlyInput('email');
        }

        if (! Auth::attempt(['email' => $email, 'password' => $password], $request->boolean('remember'))) {
            RateLimiter::hit($key, 60);
            $this->recordFailedLogin($activityLogger, $email);

            return back()
                ->withErrors([
                    'email' => 'The provided credentials are incorrect.',
                ])
                ->onlyInput('email');
        }

        RateLimiter::clear($key);

        $request->session()->regenerate();

        $user = Auth::user();

        if (! $user instanceof User || ! $user->employee) {
            $this->recordFailedLogin($activityLogger, $email, $user instanceof User ? $user : null, 'Login rejected because the account is not linked to an employee.');
            Auth::logout();

            return back()->withErrors(['email' => 'This account is not linked to an employee.']);
        }

        if ($user->employee->status !== 'Active') {
            $this->recordFailedLogin($activityLogger, $email, $user, 'Login rejected because the employee account is inactive.');
            Auth::logout();

            return back()->withErrors(['email' => 'This employee account is inactive.']);
        }

        if (! $user->employee->role) {
            $this->recordFailedLogin($activityLogger, $email, $user, 'Login rejected because the account has no assigned role.');
            Auth::logout();

            return back()->withErrors(['email' => 'This account does not have a valid role.']);
        }

        // GIDUGANG NAKO ANG 'Kitchen' DINHI
        $isCashierOrKitchen = in_array($user->employee->role->role_name, ['Cashier', 'Kitchen Staff', 'Kitchen'], true);

        if ($isCashierOrKitchen) {
            $today = now()->toDateString();
            $yesterday = now()->copy()->subDay()->toDateString();

            // Eksaktong parehas sa logic sa imong AttendanceController@store
            $schedule = Schedule::query()
                ->where('employee_id', $user->employee_id)
                ->whereDate('schedule_date', '>=', $yesterday)
                ->whereDate('schedule_date', '<=', $today)
                ->where('status', 'Active')
                ->whereNotNull('start_time')
                ->whereNotNull('end_time')
                ->orderByDesc('schedule_date')
                ->orderByDesc('start_time')
                ->first();

            // Kung wala jud siyay schedule (karon o overnight gahapon), i-block siya
            if (! $schedule) {
                $this->recordFailedLogin($activityLogger, $email, $user, 'Login rejected because no active shift is scheduled for today.');
                Auth::logout();

                return back()
                    ->withErrors(['email' => 'No active shift is scheduled for today. Please contact your manager.'])
                    ->onlyInput('email');
            }
        }

        $activityLogger->record(
            action: 'auth.login',
            module: 'authentication',
            description: 'User logged in successfully.',
            subject: $user,
        );

        // --- REDIRECT LOGIC ---
        if ($isCashierOrKitchen) {
            return redirect()->route('attendances.index')->with('info', 'Please click "Clock In" to start your shift.');
        }

        return redirect()->intended('/');
    }

    public function logout(Request $request, ActivityLogger $activityLogger): RedirectResponse
    {
        $user = Auth::user();

        DB::transaction(function () use ($user, $activityLogger): void {
            if ($user instanceof User && in_array($user->employee?->role?->role_name, ['Cashier', 'Kitchen Staff', 'Kitchen'], true)) {
                $now = now();
                $attendance = Attendance::query()
                    ->with('schedule')
                    ->where('employee_id', $user->employee_id)
                    ->where(function (Builder $query) use ($now): void {
                        $query->whereDate('date', $now->toDateString())
                            ->orWhereDate('date', $now->copy()->subDay()->toDateString());
                    })
                    ->whereNotNull('time_in')
                    ->whereNull('time_out')
                    ->orderByDesc('date')
                    ->first();

                if ($attendance) {
                    $scheduleEnd = $attendance->schedule
                            ? $attendance->schedule->endsAt()
                        : null;

                    $undertimeMinutes = $scheduleEnd && $now->lessThan($scheduleEnd)
                        ? (int) $now->diffInMinutes($scheduleEnd)
                        : 0;

                    $attendance->update([
                        'time_out' => $now->format('H:i:s'),
                        'undertime_minutes' => $undertimeMinutes,
                    ]);

                    CookingBatch::query()
                        ->where('employee_id', $user->employee_id)
                        ->where('status', 'cooking')
                        ->delete();
                }
            }

            $activityLogger->record(
                action: 'auth.logout',
                module: 'authentication',
                description: 'User logged out.',
                actor: $user instanceof User ? $user : null,
            );
        });

        Auth::logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function recordFailedLogin(
        ActivityLogger $activityLogger,
        string $email,
        ?User $user = null,
        string $description = 'Login attempt failed.',
    ): void {
        $user ??= User::query()->where('email', $email)->first();

        $activityLogger->record(
            action: 'auth.login_failed',
            module: 'authentication',
            description: $description,
            status: ActivityLog::STATUS_FAILURE,
            actor: $user,
            actorName: $user?->name ?? 'Unknown account',
        );
    }
}