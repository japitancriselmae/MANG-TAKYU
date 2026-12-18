<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Role;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ScheduleTest extends TestCase
{
    use RefreshDatabase;

    private function createManager(): array
    {
        $role = Role::create([
            'role_name' => 'Manager',
        ]);

        $employee = Employee::create([
            'role_id' => $role->role_id,
            'first_name' => 'Test',
            'last_name' => 'Manager',
            'status' => 'Active',
        ]);

        $user = User::create([
            'name' => 'Test Manager',
            'email' => 'manager@example.com',
            'password' => 'password123',
            'employee_id' => $employee->employee_id,
        ]);

        $staffRole = Role::firstOrCreate([
            'role_name' => 'Kitchen Staff',
        ]);
        $staffEmployee = Employee::create([
            'role_id' => $staffRole->role_id,
            'first_name' => 'Test',
            'last_name' => 'Kitchen Staff',
            'status' => 'Active',
        ]);

        return [$user, $staffEmployee];
    }

    public function test_manager_can_view_schedules(): void
    {
        [$user, $employee] = $this->createManager();

        $response = $this->actingAs($user)->get('/schedules');

        $response->assertStatus(200);
        $this->actingAs($user)
            ->get('/schedules/create')
            ->assertSee('From Date')
            ->assertSee('Last Shift End Date');
    }

    public function test_manager_can_create_schedule(): void
    {
        [$user, $employee] = $this->createManager();

        $response = $this->actingAs($user)
            ->post('/schedules', [
                'employee_id' => $employee->employee_id,
                'start_date' => '2026-09-18',
                'end_date' => '2026-09-18',
                'start_time' => '08:00',
                'end_time' => '17:00',
                'status' => 'Active',
            ]);

        $response->assertRedirect(route('schedules.index', ['week_start_date' => '2026-09-14']));

        $this->assertDatabaseHas('schedules', [
            'employee_id' => $employee->employee_id,
            'schedule_date' => '2026-09-18',
            'start_time' => '08:00',
            'end_time' => '17:00',
            'status' => 'Active',
        ]);
        $activityLog = ActivityLog::query()
            ->where('action', 'schedule.shift_assigned')
            ->firstOrFail();
        $this->assertSame('scheduling', $activityLog->module);
        $this->assertSame($user->id, $activityLog->user_id);
    }

    public function test_manager_schedule_assignment_and_change_are_logged(): void
    {
        [$user, $employee] = $this->createManager();

        $this->actingAs($user)
            ->post('/schedules', [
                'employee_id' => $employee->employee_id,
                'start_date' => '2026-09-18',
                'end_date' => '2026-09-18',
                'start_time' => '08:00',
                'end_time' => '17:00',
                'status' => 'Active',
            ])
            ->assertRedirect(route('schedules.index', ['week_start_date' => '2026-09-14']));

        $schedule = Schedule::query()->firstOrFail();
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'schedule.shift_assigned',
            'user_id' => $user->id,
        ]);

        $this->actingAs($user)
            ->put("/schedules/{$schedule->schedule_id}", [
                'employee_id' => $employee->employee_id,
                'schedule_date' => '2026-09-19',
                'start_time' => '09:00',
                'end_time' => '18:00',
                'status' => 'Active',
            ])
            ->assertRedirect(route('schedules.index', ['week_start_date' => '2026-09-14']));

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'schedule.shift_changed',
            'user_id' => $user->id,
        ]);
    }

    public function test_manager_and_admin_roles_are_not_schedulable(): void
    {
        [$user, $staffEmployee] = $this->createManager();
        $adminRole = Role::create(['role_name' => 'Admin']);
        $adminEmployee = Employee::create([
            'role_id' => $adminRole->role_id,
            'first_name' => 'System',
            'last_name' => 'Admin',
            'status' => 'Active',
        ]);

        $this->actingAs($user)
            ->get('/schedules/create')
            ->assertDontSee('value="'.$user->employee_id.'"', false)
            ->assertDontSee('value="'.$adminEmployee->employee_id.'"', false)
            ->assertSee('value="'.$staffEmployee->employee_id.'"', false);

        $user->update(['name' => 'Schedule Operator']);

        $this->actingAs($user)
            ->get('/schedules')
            ->assertDontSee('Test Manager')
            ->assertDontSee('System Admin')
            ->assertSee('Kitchen Staff');

        $response = $this->actingAs($user)
            ->post('/schedules', [
                'employee_id' => $user->employee_id,
                'start_date' => '2026-09-18',
                'end_date' => '2026-09-18',
                'start_time' => '08:00',
                'end_time' => '17:00',
                'status' => 'Active',
            ]);

        $response->assertSessionHasErrors([
            'employee_id' => 'Only staff members can be scheduled.',
        ]);
        $this->assertDatabaseCount('schedules', 0);
    }

    public function test_manager_cannot_update_a_schedule_to_assign_it_to_an_admin(): void
    {
        [$user, $staffEmployee] = $this->createManager();
        $adminRole = Role::create(['role_name' => 'Admin']);
        $adminEmployee = Employee::create([
            'role_id' => $adminRole->role_id,
            'first_name' => 'System',
            'last_name' => 'Admin',
            'status' => 'Active',
        ]);
        $schedule = Schedule::create([
            'employee_id' => $staffEmployee->employee_id,
            'schedule_date' => '2026-09-18',
            'start_time' => '08:00:00',
            'end_time' => '17:00:00',
            'status' => 'Active',
        ]);

        $response = $this->actingAs($user)
            ->put("/schedules/{$schedule->schedule_id}", [
                'employee_id' => $adminEmployee->employee_id,
                'schedule_date' => '2026-09-18',
                'start_time' => '09:00',
                'end_time' => '18:00',
                'status' => 'Active',
            ]);

        $response->assertSessionHasErrors([
            'employee_id' => 'Only staff members can be scheduled.',
        ]);
        $this->assertDatabaseHas('schedules', [
            'schedule_id' => $schedule->schedule_id,
            'employee_id' => $staffEmployee->employee_id,
            'start_time' => '08:00:00',
            'end_time' => '17:00:00',
        ]);
    }

    public function test_manager_can_update_schedule(): void
    {
        [$user, $employee] = $this->createManager();

        $schedule = Schedule::create([
            'employee_id' => $employee->employee_id,
            'schedule_date' => '2026-09-18',
            'start_time' => '08:00:00',
            'end_time' => '17:00:00',
            'status' => 'Active',
        ]);

        $response = $this->actingAs($user)
            ->put("/schedules/{$schedule->schedule_id}", [
                'employee_id' => $employee->employee_id,
                'schedule_date' => '2026-09-18',
                'start_time' => '09:00',
                'end_time' => '18:00',
                'status' => 'Active',
            ]);

        $response->assertRedirect(route('schedules.index', ['week_start_date' => '2026-09-14']));

        $this->assertDatabaseHas('schedules', [
            'schedule_id' => $schedule->schedule_id,
            'start_time' => '09:00',
            'end_time' => '18:00',
        ]);
    }

    public function test_manager_can_delete_schedule(): void
    {
        [$user, $employee] = $this->createManager();

        $schedule = Schedule::create([
            'employee_id' => $employee->employee_id,
            'schedule_date' => '2026-09-18',
            'start_time' => '08:00:00',
            'end_time' => '17:00:00',
            'status' => 'Active',
        ]);

        $response = $this->actingAs($user)
            ->delete("/schedules/{$schedule->schedule_id}");

        $response->assertRedirect(route('schedules.index', ['week_start_date' => '2026-09-14']));

        $this->assertDatabaseMissing('schedules', [
            'schedule_id' => $schedule->schedule_id,
        ]);
    }

    public function test_manager_cannot_delete_schedule_with_attendance(): void
    {
        [$user, $employee] = $this->createManager();

        $schedule = Schedule::create([
            'employee_id' => $employee->employee_id,
            'schedule_date' => '2026-09-18',
            'start_time' => '08:00:00',
            'end_time' => '17:00:00',
            'status' => 'Active',
        ]);

        Attendance::create([
            'employee_id' => $employee->employee_id,
            'schedule_id' => $schedule->schedule_id,
            'date' => '2026-09-18',
            'time_in' => '08:00:00',
            'time_out' => null,
            'status' => 'Present',
            'late_minutes' => 0,
            'undertime_minutes' => 0,
        ]);

        $response = $this->actingAs($user)
            ->delete("/schedules/{$schedule->schedule_id}");

        $response->assertSessionHasErrors('schedule');

        $this->assertDatabaseHas('schedules', [
            'schedule_id' => $schedule->schedule_id,
        ]);
    }

    public function test_overnight_shift_ends_on_the_following_date(): void
    {
        [$user, $employee] = $this->createManager();

        $response = $this->actingAs($user)
            ->post('/schedules', [
                'employee_id' => $employee->employee_id,
                'start_date' => '2026-09-18',
                'end_date' => '2026-09-19',
                'start_time' => '17:00',
                'end_time' => '05:00',
                'status' => 'Active',
            ]);

        $response->assertRedirect(route('schedules.index', ['week_start_date' => '2026-09-14']));
        $schedule = Schedule::query()->sole();
        $this->assertSame('2026-09-18 17:00:00', $schedule->startsAt()->format('Y-m-d H:i:s'));
        $this->assertSame('2026-09-19 05:00:00', $schedule->endsAt()->format('Y-m-d H:i:s'));
    }

    public function test_next_morning_shift_cannot_overlap_an_overnight_shift(): void
    {
        [$user, $employee] = $this->createManager();
        Schedule::create([
            'employee_id' => $employee->employee_id,
            'schedule_date' => '2026-09-18',
            'start_time' => '17:00',
            'end_time' => '05:00',
            'status' => 'Active',
        ]);

        $this->actingAs($user)
            ->post('/schedules', [
                'employee_id' => $employee->employee_id,
                'start_date' => '2026-09-19',
                'end_date' => '2026-09-19',
                'start_time' => '04:00',
                'end_time' => '16:00',
                'status' => 'Active',
            ])
            ->assertSessionHasErrors('schedule');

        $this->assertDatabaseCount('schedules', 1);
    }

    public function test_cashier_cannot_manage_schedules(): void
    {
        $role = Role::create([
            'role_name' => 'Cashier',
        ]);

        $employee = Employee::create([
            'role_id' => $role->role_id,
            'first_name' => 'Test',
            'last_name' => 'Cashier',
            'status' => 'Active',
        ]);

        $user = User::create([
            'name' => 'Test Cashier',
            'email' => 'cashier@example.com',
            'password' => 'password123',
            'employee_id' => $employee->employee_id,
        ]);

        $response = $this->actingAs($user)
            ->get('/schedules');

        $response->assertStatus(403);
    }

    public function test_manager_cannot_create_overlapping_schedule(): void
    {
        [$user, $employee] = $this->createManager();

        Schedule::create([
            'employee_id' => $employee->employee_id,
            'schedule_date' => '2026-09-18',
            'start_time' => '08:00:00',
            'end_time' => '17:00:00',
            'status' => 'Active',
        ]);

        $response = $this->actingAs($user)
            ->post('/schedules', [
                'employee_id' => $employee->employee_id,
                'start_date' => '2026-09-18',
                'end_date' => '2026-09-18',
                'start_time' => '10:00',
                'end_time' => '15:00',
                'status' => 'Active',
            ]);

        $response->assertSessionHasErrors('schedule');

        $this->assertDatabaseCount('schedules', 1);
    }

    public function test_manager_can_create_non_overlapping_schedule(): void
    {
        [$user, $employee] = $this->createManager();

        Schedule::create([
            'employee_id' => $employee->employee_id,
            'schedule_date' => '2026-09-18',
            'start_time' => '08:00:00',
            'end_time' => '12:00:00',
            'status' => 'Active',
        ]);

        $response = $this->actingAs($user)
            ->post('/schedules', [
                'employee_id' => $employee->employee_id,
                'start_date' => '2026-09-18',
                'end_date' => '2026-09-18',
                'start_time' => '13:00',
                'end_time' => '17:00',
                'status' => 'Active',
            ]);

        $response->assertRedirect(route('schedules.index', ['week_start_date' => '2026-09-14']));

        $this->assertDatabaseCount('schedules', 2);
    }

    public function test_manager_cannot_update_into_overlapping_schedule(): void
    {
        [$user, $employee] = $this->createManager();

        Schedule::create([
            'employee_id' => $employee->employee_id,
            'schedule_date' => '2026-09-18',
            'start_time' => '08:00:00',
            'end_time' => '12:00:00',
            'status' => 'Active',
        ]);

        $scheduleToUpdate = Schedule::create([
            'employee_id' => $employee->employee_id,
            'schedule_date' => '2026-09-18',
            'start_time' => '13:00:00',
            'end_time' => '17:00:00',
            'status' => 'Active',
        ]);

        $response = $this->actingAs($user)
            ->put("/schedules/{$scheduleToUpdate->schedule_id}", [
                'employee_id' => $employee->employee_id,
                'schedule_date' => '2026-09-18',
                'start_time' => '10:00',
                'end_time' => '14:00',
                'status' => 'Active',
            ]);

        $response->assertSessionHasErrors('schedule');

        $this->assertDatabaseHas('schedules', [
            'schedule_id' => $scheduleToUpdate->schedule_id,
            'start_time' => '13:00:00',
            'end_time' => '17:00:00',
        ]);
    }

    public function test_inactive_schedule_does_not_block_active_schedule(): void
    {
        [$user, $employee] = $this->createManager();

        Schedule::create([
            'employee_id' => $employee->employee_id,
            'schedule_date' => '2026-09-18',
            'start_time' => '08:00:00',
            'end_time' => '17:00:00',
            'status' => 'Inactive',
        ]);

        $response = $this->actingAs($user)
            ->post('/schedules', [
                'employee_id' => $employee->employee_id,
                'start_date' => '2026-09-18',
                'end_date' => '2026-09-18',
                'start_time' => '10:00',
                'end_time' => '15:00',
                'status' => 'Active',
            ]);

        $response->assertRedirect(route('schedules.index', ['week_start_date' => '2026-09-14']));

        $this->assertDatabaseCount('schedules', 2);
    }

    public function test_manager_can_create_a_schedule_for_each_day_in_a_custom_date_range(): void
    {
        [$user, $employee] = $this->createManager();

        $response = $this->actingAs($user)->post('/schedules', [
            'employee_id' => $employee->employee_id,
            'start_date' => '2026-10-13',
            'end_date' => '2026-10-18',
            'start_time' => '08:00',
            'end_time' => '17:00',
            'status' => 'Active',
        ]);

        $response->assertRedirect(route('schedules.index', ['week_start_date' => '2026-10-12']));
        $response->assertSessionHas('success', 'Schedule created for 6 days.');
        $this->assertDatabaseCount('schedules', 6);
        $this->assertDatabaseHas('schedules', [
            'employee_id' => $employee->employee_id,
            'schedule_date' => '2026-10-13',
            'start_time' => '08:00',
            'end_time' => '17:00',
            'status' => 'Active',
        ]);
        $this->assertDatabaseHas('schedules', [
            'employee_id' => $employee->employee_id,
            'schedule_date' => '2026-10-18',
            'start_time' => '08:00',
            'end_time' => '17:00',
            'status' => 'Active',
        ]);
    }

    public function test_manager_cannot_create_a_custom_range_if_any_day_overlaps(): void
    {
        [$user, $employee] = $this->createManager();

        Schedule::create([
            'employee_id' => $employee->employee_id,
            'schedule_date' => '2026-10-15',
            'start_time' => '12:00:00',
            'end_time' => '16:00:00',
            'status' => 'Active',
        ]);

        $response = $this->actingAs($user)->post('/schedules', [
            'employee_id' => $employee->employee_id,
            'start_date' => '2026-10-13',
            'end_date' => '2026-10-18',
            'start_time' => '08:00',
            'end_time' => '17:00',
            'status' => 'Active',
        ]);

        $response->assertSessionHasErrors('schedule');
        $this->assertDatabaseCount('schedules', 1);
    }

    public function test_manager_cannot_create_a_custom_schedule_range_longer_than_31_days(): void
    {
        [$user, $employee] = $this->createManager();

        $response = $this->actingAs($user)->post('/schedules', [
            'employee_id' => $employee->employee_id,
            'start_date' => '2026-10-01',
            'end_date' => '2026-11-01',
            'start_time' => '08:00',
            'end_time' => '17:00',
            'status' => 'Active',
        ]);

        $response->assertSessionHasErrors([
            'end_date' => 'A schedule range cannot be longer than 31 days.',
        ]);
        $this->assertDatabaseCount('schedules', 0);
    }

    public function test_manager_cannot_create_a_custom_schedule_range_when_end_date_precedes_start_date(): void
    {
        [$user, $employee] = $this->createManager();

        $response = $this->actingAs($user)->post('/schedules', [
            'employee_id' => $employee->employee_id,
            'start_date' => '2026-10-18',
            'end_date' => '2026-10-13',
            'start_time' => '08:00',
            'end_time' => '17:00',
            'status' => 'Active',
        ]);

        $response->assertSessionHasErrors('end_date');
        $this->assertDatabaseCount('schedules', 0);
    }
}
