@extends('layouts.app')

@section('title', 'Add Schedule')
@section('page-title', 'Add Schedule')
@section('page-subtitle', 'Assign a work schedule to a staff member.')

@section('content')

<div class="max-w-2xl mx-auto">
    <div class="mb-5">
        <a href="{{ route('schedules.index') }}" class="text-sm font-semibold text-slate-500 hover:text-slate-800">
            &larr; Back to schedule
        </a>
    </div>
    <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-6 sm:p-8">

        <form method="POST" action="{{ route('schedules.store') }}" class="space-y-5">
            @csrf

            @if ($errors->has('schedule'))
                <div role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                    {{ $errors->first('schedule') }}
                </div>
            @endif

            <div>
                <label for="employee_id" class="block text-sm font-semibold text-slate-700 mb-2">Employee</label>
                <select name="employee_id" id="employee_id" required
                        class="w-full px-4 py-3 border border-slate-200 rounded-xl bg-white
                               focus:outline-none focus:border-[#E31E24] focus:ring-2 focus:ring-[#E31E24]/20 transition">
                    @foreach ($employees as $employee)
                        <option value="{{ $employee->employee_id }}"
                            {{ old('employee_id') == $employee->employee_id ? 'selected' : '' }}>
                            {{ $employee->first_name }} {{ $employee->last_name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="start_date" class="block text-sm font-semibold text-slate-700 mb-2">From Date</label>
                    <input type="date" name="start_date" id="start_date" required
                           value="{{ old('start_date', now()->toDateString()) }}"
                           class="w-full px-4 py-3 border border-slate-200 rounded-xl
                                  focus:outline-none focus:border-[#E31E24] focus:ring-2 focus:ring-[#E31E24]/20 transition">
                    @error('start_date')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="end_date" class="block text-sm font-semibold text-slate-700 mb-2">Last Shift End Date</label>
                    <input type="date" name="end_date" id="end_date" required
                           value="{{ old('end_date', now()->toDateString()) }}"
                           class="w-full px-4 py-3 border border-slate-200 rounded-xl
                                  focus:outline-none focus:border-[#E31E24] focus:ring-2 focus:ring-[#E31E24]/20 transition">
                    @error('end_date')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
            </div>
            <p class="-mt-3 text-xs text-slate-500">The end date is the day the last shift finishes. A 5 PM to 5 AM shift ends the next morning. Repeated shifts can span up to 31 start dates.</p>

            {{-- SHIFT TYPE DROPDOWN --}}
            <div>
                <label for="shift_type" class="block text-sm font-semibold text-slate-700 mb-2">Shift Type</label>
                <select id="shift_type" required
                        class="w-full px-4 py-3 border border-slate-200 rounded-xl bg-white
                               focus:outline-none focus:border-[#E31E24] focus:ring-2 focus:ring-[#E31E24]/20 transition">
                    <option value="morning" {{ old('start_time') == '05:00' ? 'selected' : '' }}>Morning Shift (5:00 AM - 5:00 PM)</option>
                    <option value="evening" {{ old('start_time') == '17:00' ? 'selected' : '' }}>Evening Shift (5:00 PM - 5:00 AM)</option>
                </select>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="start_time" class="block text-sm font-semibold text-slate-700 mb-2">Start Time</label>
                    <input type="time" name="start_time" id="start_time" required readonly
                           value="{{ old('start_time', '05:00') }}"
                           class="w-full px-4 py-3 border border-slate-200 rounded-xl bg-slate-50 text-slate-600
                                  focus:outline-none focus:border-[#E31E24] focus:ring-2 focus:ring-[#E31E24]/20 transition cursor-not-allowed">
                    @error('start_time')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="end_time" class="block text-sm font-semibold text-slate-700 mb-2">End Time</label>
                    <input type="time" name="end_time" id="end_time" required readonly
                           value="{{ old('end_time', '17:00') }}"
                           class="w-full px-4 py-3 border border-slate-200 rounded-xl bg-slate-50 text-slate-600
                                  focus:outline-none focus:border-[#E31E24] focus:ring-2 focus:ring-[#E31E24]/20 transition cursor-not-allowed">
                    @error('end_time')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
            </div>

            <div>
                <label for="status" class="block text-sm font-semibold text-slate-700 mb-2">Status</label>
                <select name="status" id="status" required
                        class="w-full px-4 py-3 border border-slate-200 rounded-xl bg-white
                               focus:outline-none focus:border-[#E31E24] focus:ring-2 focus:ring-[#E31E24]/20 transition">
                    <option value="Active"   {{ old('status', 'Active') === 'Active' ? 'selected' : '' }}>Active</option>
                    <option value="Inactive" {{ old('status') === 'Inactive' ? 'selected' : '' }}>Inactive</option>
                </select>
            </div>

            <div class="flex gap-3 pt-3">
                <button type="submit"
                        class="px-6 py-3 rounded-xl bg-[#E31E24] hover:bg-red-700 text-white font-semibold
                               shadow-lg shadow-red-500/20 transition">
                    Create Schedule
                </button>
                <a href="{{ route('schedules.index') }}"
                   class="px-6 py-3 rounded-xl border border-slate-200 text-slate-700 font-semibold
                          hover:bg-slate-50 transition">
                    Cancel
                </a>
            </div>
        </form>

    </div>
</div>

{{-- SCRIPT PARA AUTOMATIC MO-USAB ANG ORAS --}}
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const shiftType = document.getElementById('shift_type');
        const startTime = document.getElementById('start_time');
        const endTime = document.getElementById('end_time');
        const startDate = document.getElementById('start_date');
        const endDate = document.getElementById('end_date');

        function updateEndDate() {
            if (!startDate.value) return;
            const date = new Date(startDate.value + 'T00:00:00Z');
            date.setUTCDate(date.getUTCDate() + (shiftType.value === 'evening' ? 1 : 0));
            endDate.value = date.toISOString().slice(0, 10);
        }

        // Function para mo-update sa oras
        function updateTimes() {
            if (shiftType.value === 'morning') {
                startTime.value = '05:00';
                endTime.value = '17:00';
            } else if (shiftType.value === 'evening') {
                startTime.value = '17:00';
                endTime.value = '05:00';
            }
        }

        // Mag-listen sa usab sa dropdown
        shiftType.addEventListener('change', updateTimes);
        shiftType.addEventListener('change', updateEndDate);
        startDate.addEventListener('change', updateEndDate);

        // I-run sad daan inig-load sa page (para mo-match sa old values kung naay error)
        if(shiftType.value) {
            updateTimes();
        }
    });
</script>

@endsection
