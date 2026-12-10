<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\Role;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class EmployeeController extends Controller
{
    /**
     * Admin and Manager can manage employees.
     */
    private function requireManager(): void
    {
        $role = auth()->user()->employee?->role?->role_name;

        // Gi-allow na nato ang Admin ug Manager
        if (! in_array($role, ['Admin', 'Manager'], true)) {
            abort(403, 'Only Admin and Manager can manage employees.');
        }
    }

    public function index()
    {
        $employees = Employee::with(['role', 'user'])
            ->withCount(['orders', 'schedules', 'attendances'])
            ->whereHas('role', fn ($q) => $q->where('role_name', '!=', 'Admin'))
            ->orderBy('employee_id')
            ->get();

        return view('employees.index', compact('employees'));
    }

    public function create()
    {
        $this->requireManager();

        // Diri nimo makita ang mga roles (Cashier, Kitchen, etc.)
        $roles = Role::whereNotIn('role_name', ['Admin', 'Manager'])
            ->orderBy('role_id')
            ->get();

        return view('employees.create', compact('roles'));
    }

    public function store(Request $request, ActivityLogger $activityLogger)
    {
        $this->requireManager();

        // Gidungagan nato og email ug password validation
        $validated = $request->validate([
            'role_id' => [
                'required',
                Rule::exists('roles', 'role_id')->whereNotIn('role_name', ['Admin', 'Manager']),
            ],
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'status' => ['required', 'in:Active,Inactive'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        DB::transaction(function () use ($validated, $activityLogger): void {
            // 1. I-save ang Employee
            $employee = Employee::create([
                'role_id' => $validated['role_id'],
                'first_name' => $validated['first_name'],
                'last_name' => $validated['last_name'],
                'status' => $validated['status'],
            ]);

            // 2. I-save ang User Account (Automatic na)
            User::create([
                'employee_id' => $employee->employee_id, // I-link sa employee
                'name' => $validated['first_name'].' '.$validated['last_name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
            ]);

            $activityLogger->record(
                action: 'employee.created',
                module: 'employees',
                description: 'Employee and login account created.',
                subject: $employee,
                newValues: $this->auditValues($employee),
            );
        });

        return redirect()
            ->route('employees.index')
            ->with('success', 'Employee and login account created successfully.');
    }

    public function show(Employee $employee)
    {
        $employee->load(['role', 'schedules', 'attendances', 'user']);

        return view('employees.show', compact('employee'));
    }

    public function edit(Employee $employee)
    {
        $this->requireManager();

        if (($employee->role?->role_name ?? '') === 'Admin') {
            return redirect()
                ->route('employees.index')
                ->withErrors(['employee' => 'The Admin employee record is protected.']);
        }

        $roles = Role::whereNotIn('role_name', ['Admin', 'Manager'])
            ->orderBy('role_id')
            ->get();

        $employee->load(['role', 'user']);

        return view('employees.edit', compact('employee', 'roles'));
    }

    public function update(Request $request, Employee $employee, ActivityLogger $activityLogger)
    {
        $this->requireManager();

        if (($employee->role?->role_name ?? '') === 'Admin') {
            return redirect()
                ->route('employees.index')
                ->withErrors(['employee' => 'The Admin employee record is protected.']);
        }

        $validated = $request->validate([
            'role_id' => [
                'required',
                Rule::exists('roles', 'role_id')->whereNotIn('role_name', ['Admin', 'Manager']),
            ],
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'status' => ['required', 'in:Active,Inactive'],
            // Sa update, i-ignore ang kaugalingong email sa user
            'email' => ['required', 'email', 'unique:users,email,'.$employee->user?->id],
            'password' => ['nullable', 'string', 'min:8'], // Optional nalang ang password kung mag-edit
        ]);

        DB::transaction(function () use ($validated, $employee, $activityLogger): void {
            $employee = Employee::query()
                ->whereKey($employee->getKey())
                ->lockForUpdate()
                ->firstOrFail();
            $oldValues = $this->auditValues($employee);

            // 1. I-update ang Employee
            $employee->update([
                'role_id' => $validated['role_id'],
                'first_name' => $validated['first_name'],
                'last_name' => $validated['last_name'],
                'status' => $validated['status'],
            ]);

            // 2. I-update ang User Account
            if ($user = $employee->user) {
                $userData = [
                    'name' => $validated['first_name'].' '.$validated['last_name'],
                    'email' => $validated['email'],
                ];
                // Kung naay gi-type nga bag-ong password, ilisi
                if (! empty($validated['password'])) {
                    $userData['password'] = Hash::make($validated['password']);
                }
                $user->update($userData);
            }

            $employee->load('role');
            $newValues = $this->auditValues($employee);

            $activityLogger->record(
                action: $oldValues['status'] === 'Active' && $newValues['status'] === 'Inactive'
                    ? 'employee.deactivated'
                    : 'employee.updated',
                module: 'employees',
                description: 'Employee information and account updated.',
                subject: $employee,
                oldValues: $oldValues,
                newValues: $newValues,
            );
        });

        return redirect()
            ->route('employees.index')
            ->with('success', 'Employee and account updated successfully.');
    }

    public function destroy(Employee $employee, ActivityLogger $activityLogger)
    {
        $this->requireManager();

        if (($employee->role?->role_name ?? '') === 'Admin') {
            return redirect()
                ->route('employees.index')
                ->withErrors(['employee' => 'The Admin employee record is protected.']);
        }

        if ($employee->employee_id === auth()->user()->employee_id) {
            return back()->withErrors([
                'employee' => 'You cannot delete your own employee record.',
            ]);
        }

        $roleName = $employee->role?->role_name;

        if (
            $employee->user()->exists()
            && ! in_array($roleName, ['Cashier', 'Kitchen', 'Kitchen Staff'], true)
        ) {
            return back()->withErrors([
                'employee' => 'You are not authorized to delete this employee account.',
            ]);
        }

        if ($employee->orders()->exists()) {
            return back()->withErrors([
                'employee' => 'This employee cannot be deleted because it has existing orders.',
            ]);
        }

        if ($employee->schedules()->exists() || $employee->attendances()->exists()) {
            return back()->withErrors([
                'employee' => 'This employee cannot be deleted because they have schedules or attendance records.',
            ]);
        }

        DB::transaction(function () use ($employee, $activityLogger): void {
            $employee = Employee::query()
                ->whereKey($employee->getKey())
                ->lockForUpdate()
                ->firstOrFail();
            $oldValues = $this->auditValues($employee);

            $user = $employee->user()->lockForUpdate()->first();

            if ($user) {
                $userValues = [
                    'name' => $user->name,
                    'employee_id' => $employee->employee_id,
                    'role' => $employee->role?->role_name,
                ];
                $user->delete();

                $activityLogger->record(
                    action: 'user.deleted',
                    module: 'users',
                    description: 'Employee login account deleted with employee record.',
                    subject: $user,
                    oldValues: $userValues,
                );
            }

            $employee->delete();

            $activityLogger->record(
                action: 'employee.deleted',
                module: 'employees',
                description: 'Employee deleted.',
                subject: $employee,
                oldValues: $oldValues,
            );
        });

        return redirect()
            ->route('employees.index')
            ->with('success', 'Employee deleted successfully.');
    }

    /**
     * @return array<string, mixed>
     */
    private function auditValues(Employee $employee): array
    {
        $employee->loadMissing('role');

        return [
            'first_name' => $employee->first_name,
            'last_name' => $employee->last_name,
            'role' => $employee->role?->role_name,
            'status' => $employee->status,
        ];
    }
}
