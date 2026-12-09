@extends('layouts.app')

@section('title', 'Attendance')
@section('page-title', 'Attendance')
@section('page-subtitle', 'Track employee clock-in and clock-out records.')

@section('content')

{{-- ============================================================
     FLASH MESSAGES
============================================================ --}}
@if (session('success'))
    <div class="mb-5 rounded-xl bg-green-50 border border-green-200 px-4 py-3 text-sm text-green-700 flex items-center gap-2">
        <svg class="w-5 h-5 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
        {{ session('success') }}
    </div>
@endif
@if (session('info'))
    <div class="mb-5 rounded-xl bg-blue-50 border border-blue-200 px-4 py-3 text-sm text-blue-700">
        {{ session('info') }}
    </div>
@endif
@if (session('error'))
    <div class="mb-5 rounded-xl bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-700">
        {{ session('error') }}
    </div>
@endif
@if ($errors->has('attendance') || $errors->has('proof_image'))
    <div class="mb-5 rounded-xl bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-700">
        {{ $errors->first('attendance') }}
        {{ $errors->first('proof_image') }}
    </div>
@endif

@php
    $myEmployeeId = auth()->user()->employee_id;
    $todayRecord = $myEmployeeId 
        ? \App\Models\Attendance::where('employee_id', $myEmployeeId)
            ->whereDate('date', \Carbon\Carbon::today())
            ->first() 
        : null;
@endphp

{{-- ============================================================
     CLOCK IN / CLOCK OUT BUTTONS
============================================================ --}}
@if (!$isManagerLike && $myEmployeeId)
    <div class="mb-6 flex justify-end">
        @if (!$todayRecord)
            <form action="{{ route('attendances.store') }}" method="POST" onsubmit="return confirmAttendanceAction(this, event, 'Clock In')">
                @csrf
                {{-- GIBUTANGAN OG INLINE STYLE ARON SIGURADO NGA BERDE GYUD --}}
                <button type="submit" class="px-6 py-3 bg-green-600 hover:bg-green-700 text-white font-bold rounded-xl shadow-lg shadow-green-500/30 transition flex items-center gap-2" style="background-color: #16a34a !important; color: #ffffff !important;">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"></path></svg>
                    Clock In
                </button>
            </form>
        @elseif ($todayRecord && !$todayRecord->time_out)
            <form action="{{ route('attendances.clock-out', $todayRecord) }}" method="POST" onsubmit="return confirmAttendanceAction(this, event, 'Clock Out')">
                @csrf
                {{-- GIBUTANGAN OG INLINE STYLE ARON SIGURADO NGA PULA GYUD --}}
                <button type="submit" class="px-6 py-3 bg-[#E31E24] hover:bg-red-700 text-white font-bold rounded-xl shadow-lg shadow-red-500/30 transition flex items-center gap-2" style="background-color: #E31E24 !important; color: #ffffff !important;">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
                    Clock Out
                </button>
            </form>
        @else
            {{-- Shift Completed ug Undo Button --}}
            <div class="flex flex-col items-end gap-2">
                <div class="px-5 py-3 bg-slate-100 border border-slate-200 text-slate-500 rounded-xl font-semibold flex items-center gap-2 text-sm">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                    Shift Completed for Today
                </div>

                @php
                    // I-check kung ang pagka-clock out kay bag-o pa (15 mins limit)
                    $timeOutCarbon = \Carbon\Carbon::parse($todayRecord->time_out);
                    $isRecentlyClockedOut = now()->diffInMinutes($timeOutCarbon) <= 15;
                @endphp

                @if($isRecentlyClockedOut)
                    <form action="{{ route('attendances.undo-clock-out', $todayRecord) }}" method="POST" onsubmit="return confirm('Are you sure you want to undo your Clock Out?')">
                        @csrf
                        <button type="submit" class="text-xs text-red-500 hover:text-red-700 underline font-semibold cursor-pointer">
                            Clocked out by mistake? Undo
                        </button>
                    </form>
                @endif
            </div>
        @endif
    </div>
@endif

{{-- ============================================================
     DATE FILTER
============================================================ --}}
<div class="mb-6">
    <form action="{{ route('attendances.index') }}" method="GET"
          class="flex flex-wrap items-end gap-2">
        <div>
            <label for="date"
                   class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1">
                Attendance Date
            </label>
            <input type="date"
                   id="date"
                   name="date"
                   value="{{ $filterDate?->toDateString() }}"
                   max="{{ now()->toDateString() }}"
                   class="px-3 py-2 rounded-lg border border-slate-200 text-sm text-slate-800
                          focus:outline-none focus:ring-2 focus:ring-[#E31E24] focus:border-transparent">
        </div>
        <button type="submit"
                class="px-4 py-2 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-sm
                       font-semibold transition">
            Filter
        </button>
        @if ($filterDate)
            <a href="{{ route('attendances.index') }}"
               class="px-4 py-2 rounded-lg bg-white ring-1 ring-slate-200 text-slate-600 text-sm
                      font-semibold hover:bg-slate-50 transition">
                Clear
            </a>
        @endif
        @error('date')
            <p class="w-full text-xs font-semibold text-[#E31E24]">{{ $message }}</p>
        @enderror
    </form>

    @if ($filterDate)
        <p class="mt-3 text-sm text-slate-500">
            Showing attendance for
            <span class="font-semibold text-slate-700">{{ $filterDate->format('F j, Y') }}</span>
        </p>
    @endif
</div>

{{-- ============================================================
     ATTENDANCE LOG
============================================================ --}}
<div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden relative">
    <div class="px-6 py-5 border-b border-slate-100 flex items-center justify-between">
        <h3 class="font-bold text-slate-800">
            {{ $isManagerLike ? 'Attendance Log' : 'My Attendance Log' }}
        </h3>
        <span class="text-xs text-slate-500">{{ $attendance->count() }} record(s)</span>
    </div>

    @if ($attendance->count() > 0)
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 border-b border-slate-100">
                    <tr class="text-xs uppercase tracking-wider text-slate-500">
                        <th class="px-6 py-3 font-semibold">Date</th>
                        @if ($isManagerLike)
                            <th class="px-6 py-3 font-semibold">Employee</th>
                        @endif
                        <th class="px-6 py-3 font-semibold">Time In</th>
                        <th class="px-6 py-3 font-semibold">Time Out</th>
                        <th class="px-6 py-3 font-semibold">Status</th>
                        <th class="px-6 py-3 font-semibold text-center">Proof Photo</th>
                        <th class="px-6 py-3 font-semibold text-right">Late / UT</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($attendance as $record)
                        <tr class="hover:bg-slate-50 transition">
                            <td class="px-6 py-4 text-slate-700 font-medium">
                                {{ $record->date?->format('M d, Y') }}
                            </td>
                            @if ($isManagerLike)
                                <td class="px-6 py-4">
                                    <div class="font-semibold text-slate-800">
                                        {{ $record->employee->first_name }} {{ $record->employee->last_name }}
                                    </div>
                                    <div class="text-xs text-slate-500">
                                        {{ $record->employee->role->role_name ?? '' }}
                                    </div>
                                </td>
                            @endif
                            <td class="px-6 py-4 text-slate-700">
                                {{ $record->time_in ? \Carbon\Carbon::parse($record->time_in)->format('h:i A') : '—' }}
                            </td>
                            <td class="px-6 py-4 text-slate-700">
                                {{ $record->time_out ? \Carbon\Carbon::parse($record->time_out)->format('h:i A') : '—' }}
                            </td>
                            <td class="px-6 py-4">
                                @php
                                    $badge = match ($record->status) {
                                        'Present' => 'bg-emerald-100 text-emerald-700',
                                        'Late'    => 'bg-amber-100 text-amber-700',
                                        'Absent'  => 'bg-red-100 text-[#E31E24]',
                                        default   => 'bg-slate-100 text-slate-700',
                                    };
                                @endphp
                                <span class="inline-block px-2.5 py-1 rounded-full text-xs font-bold {{ $badge }}">
                                    {{ $record->status }}
                                </span>
                            </td>
                            
                            {{-- PROOF PHOTO CELL --}}
                            <td class="px-6 py-4 text-center">
                                @if ($record->proof_image)
                                    <div class="flex flex-col items-center gap-1.5">
                                        <div onclick="openImageViewer('{{ asset('storage/' . $record->proof_image) }}')" 
                                             class="cursor-pointer group relative">
                                            <div class="w-14 h-14 rounded-lg overflow-hidden border-2 border-slate-200 group-hover:border-[#E31E24] transition bg-slate-100 flex items-center justify-center">
                                                <img src="{{ asset('storage/' . $record->proof_image) }}"
                                                     alt="Proof"
                                                     class="w-full h-full object-cover">
                                            </div>
                                            <div class="text-[10px] text-slate-500 text-center mt-1 group-hover:text-[#E31E24] font-semibold">
                                                View
                                            </div>
                                        </div>

                                        @if (!$isManagerLike && $record->employee_id === auth()->user()->employee_id)
                                            <form action="{{ route('attendances.upload-proof', $record) }}" method="POST" enctype="multipart/form-data">
                                                @csrf
                                                <label class="cursor-pointer text-[10px] text-blue-600 hover:text-blue-800 font-bold underline">
                                                    Change Photo
                                                    <input type="file" name="proof_image" class="hidden" accept="image/*" required onchange="this.form.submit()">
                                                </label>
                                            </form>
                                        @endif
                                    </div>
                                @else
                                    @if (!$isManagerLike && $record->employee_id === auth()->user()->employee_id)
                                        <form action="{{ route('attendances.upload-proof', $record) }}" method="POST" enctype="multipart/form-data" class="inline-block">
                                            @csrf
                                            <label class="cursor-pointer inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-blue-50 text-blue-600 hover:bg-blue-100 border border-blue-200 transition text-xs font-semibold">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path></svg>
                                                Upload Photo
                                                <input type="file" name="proof_image" class="hidden" accept="image/*" required onchange="this.form.submit()">
                                            </label>
                                        </form>
                                    @else
                                        <span class="inline-block px-2.5 py-1 rounded-full bg-slate-100 text-slate-500 text-xs font-semibold">
                                            No photo
                                        </span>
                                    @endif
                                @endif
                            </td>

                            {{-- LATE / UT DISPLAY --}}
                            <td class="px-6 py-4 text-right">
                                @php
                                    $lateH = floor($record->late_minutes / 60);
                                    $lateM = $record->late_minutes % 60;
                                    $utH = floor($record->undertime_minutes / 60);
                                    $utM = $record->undertime_minutes % 60;
                                    
                                    $lateString = $lateH > 0 ? "{$lateH}h {$lateM}m" : "{$lateM}m";
                                    $utString = $utH > 0 ? "{$utH}h {$utM}m" : "{$utM}m";
                                @endphp
                                
                                <div class="flex flex-col items-end gap-1">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold bg-red-50 text-red-700 border border-red-200" title="{{ $record->late_minutes }} total minutes late">
                                        Late: {{ $lateString }}
                                    </span>
                                    
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold bg-slate-100 text-slate-600 border border-slate-200" title="{{ $record->undertime_minutes }} total minutes undertime">
                                        UT: {{ $utString }}
                                    </span>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <div class="px-6 py-16 text-center">
            <div class="text-4xl mb-3">📋</div>
            <p class="font-semibold text-slate-700">No attendance logs yet</p>
            <p class="text-sm text-slate-500 mt-1">Log entries will appear here after the first clock-in.</p>
        </div>
    @endif
</div>

{{-- ============================================================
     IMAGE VIEWER MODAL
============================================================ --}}
<div id="imageViewer" 
     style="display: none; position: fixed; top: 0; left: 0; width: 100vw; height: 100vh; z-index: 99999; background: rgba(0,0,0,0.85); backdrop-filter: blur(4px); align-items: center; justify-content: center; padding: 1rem;"
     onclick="closeImageViewer(event)">
     
    <div style="position: relative; max-width: 900px; width: 100%;" onclick="event.stopPropagation()">
        <button type="button" onclick="closeImageViewer(event)"
                style="position: absolute; top: -40px; right: 0; width: 36px; height: 36px; border-radius: 50%; background: rgba(255,255,255,0.2); color: white; font-size: 18px; border: none; cursor: pointer; display: flex; align-items: center; justify-content: center;">
            ✕
        </button>
        <div style="background: white; border-radius: 12px; overflow: hidden; box-shadow: 0 25px 50px -12px rgba(0,0,0,0.5);">
            <img id="viewerImage" src="" alt="Preview" style="width: 100%; max-height: 80vh; object-fit: contain; background: #0f172a;">
        </div>
        <div style="margin-top: 12px; text-align: center; color: rgba(255,255,255,0.7); font-size: 12px;">
            Click outside or press ESC to close
        </div>
    </div>
</div>

<script>
    // FUNCTION PARA SA WARNING UG DOUBLE CLICK
    function confirmAttendanceAction(form, event, actionName) {
        // Gi-English ang warning message
        if (!confirm(`Are you sure you want to ${actionName}? You cannot undo this time.`)) {
            event.preventDefault();
            return false;
        }

        const btn = form.querySelector('button[type="submit"]');
        if (btn) {
            btn.disabled = true;
            btn.innerHTML = `
                <svg class="w-5 h-5 animate-spin" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg> 
                Processing...
            `;
            btn.classList.add('opacity-75', 'cursor-not-allowed');
        }
        return true; 
    }

    // IMAGE VIEWER FUNCTIONS
    function openImageViewer(src) {
        const viewer = document.getElementById('imageViewer');
        const img    = document.getElementById('viewerImage');
        img.src = src;
        viewer.style.display = 'flex';
        document.body.style.overflow = 'hidden';
    }

    function closeImageViewer(event) {
        if (event && event.target !== event.currentTarget) return;
        const viewer = document.getElementById('imageViewer');
        viewer.style.display = 'none';
        document.body.style.overflow = '';
        document.getElementById('viewerImage').src = '';
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            const viewer = document.getElementById('imageViewer');
            if (viewer && viewer.style.display === 'flex') {
                closeImageViewer({ target: viewer, currentTarget: viewer });
            }
        }
    });
</script>

@endsection