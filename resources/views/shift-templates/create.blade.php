@extends('layouts.app')

@section('title', 'Create Shift Template')
@section('page-title', 'Create Shift Template')
@section('page-subtitle', 'Add a new shift template.')

@section('content')

<div class="max-w-lg mx-auto">
    <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-6 sm:p-8">

        <form method="POST" action="{{ route('shift-templates.store') }}" class="space-y-5">
            @csrf

            {{-- SHIFT NAME DROPDOWN --}}
            <div>
                <label for="name" class="block text-sm font-semibold text-slate-700 mb-2">Select Shift</label>
                <select name="name" id="name" required
                        class="w-full px-4 py-3 border border-slate-200 rounded-xl bg-white
                               focus:outline-none focus:border-[#E31E24] focus:ring-2 focus:ring-[#E31E24]/20 transition">
                    <option value="Morning Shift" {{ old('name') == 'Morning Shift' ? 'selected' : '' }}>Morning Shift (5AM - 5PM)</option>
                    <option value="Evening Shift" {{ old('name') == 'Evening Shift' ? 'selected' : '' }}>Evening Shift (5PM - 5AM)</option>
                </select>
                @error('name')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="start_time" class="block text-sm font-semibold text-slate-700 mb-2">Start Time</label>
                    <input type="time" name="start_time" id="start_time"
                           value="{{ old('start_time', '05:00') }}"
                           class="w-full px-4 py-3 border border-slate-200 rounded-xl
                                  focus:outline-none focus:border-[#E31E24] focus:ring-2 focus:ring-[#E31E24]/20 transition">
                    @error('start_time')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="end_time" class="block text-sm font-semibold text-slate-700 mb-2">End Time</label>
                    <input type="time" name="end_time" id="end_time"
                           value="{{ old('end_time', '17:00') }}"
                           class="w-full px-4 py-3 border border-slate-200 rounded-xl
                                  focus:outline-none focus:border-[#E31E24] focus:ring-2 focus:ring-[#E31E24]/20 transition">
                    @error('end_time')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div>
                <label for="required_employee_count" class="block text-sm font-semibold text-slate-700 mb-2">Required Employees</label>
                <input type="number" name="required_employee_count" id="required_employee_count" required min="0"
                       value="{{ old('required_employee_count', 1) }}"
                       class="w-full px-4 py-3 border border-slate-200 rounded-xl
                              focus:outline-none focus:border-[#E31E24] focus:ring-2 focus:ring-[#E31E24]/20 transition">
                @error('required_employee_count')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
                <p class="mt-1 text-xs text-slate-500">Number of employees needed for this shift.</p>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <div class="flex items-center">
                        <input type="hidden" name="is_overnight" value="0">
                        <input id="is_overnight" name="is_overnight" type="checkbox" value="1"
                               @checked(old('is_overnight'))
                               class="rounded border-slate-300 text-[#E31E24] focus:ring-[#E31E24]">
                        <label for="is_overnight" class="ml-2 text-sm text-slate-700">Overnight Shift</label>
                    </div>
                    <p class="mt-1 text-xs text-slate-500">Shift continues into the next day.</p>
                </div>
                <div>
                    <div class="flex items-center">
                        <input type="hidden" name="is_active" value="0">
                        <input id="is_active" name="is_active" type="checkbox" value="1"
                               @checked(old('is_active', true))
                               class="rounded border-slate-300 text-[#E31E24] focus:ring-[#E31E24]">
                        <label for="is_active" class="ml-2 text-sm text-slate-700">Active</label>
                    </div>
                    <p class="mt-1 text-xs text-slate-500">Include in automatic schedule generation.</p>
                </div>
            </div>

            <div class="flex gap-3 pt-3">
                <button type="submit"
                        class="px-6 py-3 rounded-xl bg-[#E31E24] hover:bg-red-700 text-white font-semibold
                               shadow-lg shadow-red-500/20 transition">
                    Create Template
                </button>
                <a href="{{ route('shift-templates.index') }}"
                   class="px-6 py-3 rounded-xl border border-slate-200 text-slate-700 font-semibold
                          hover:bg-slate-50 transition">
                    Cancel
                </a>
            </div>
        </form>

    </div>
</div>

{{-- SCRIPT PARA AUTOMATIC MO-USAB ANG ORAS BASE SA PILION --}}
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const shiftDropdown = document.getElementById('name');
        const startTime = document.getElementById('start_time');
        const endTime = document.getElementById('end_time');
        const overnightCheckbox = document.getElementById('is_overnight');

        shiftDropdown.addEventListener('change', function() {
            if (this.value === 'Morning Shift') {
                startTime.value = '05:00';
                endTime.value = '17:00';
                overnightCheckbox.checked = false;
            } else if (this.value === 'Evening Shift') {
                startTime.value = '17:00';
                endTime.value = '05:00';
                overnightCheckbox.checked = true; // Automatic check ang overnight
            }
        });
    });
</script>

@endsection