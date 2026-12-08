<x-app-layout>
    <div class="py-12 max-w-2xl mx-auto px-4">
        <h2 class="text-2xl font-bold mb-6">File a Report</h2>

        @if(session('success'))
            <div class="bg-green-500 text-white p-4 rounded mb-4">
                {{ session('success') }}
            </div>
        @endif

        <form action="{{ route('reports.store') }}" method="POST" class="bg-white p-6 rounded shadow">
            @csrf
            
            {{-- DROPDOWN PARA SA USER NGA I-REPORT --}}
            <div class="mb-4">
                <label class="block font-bold mb-2">Select User to Report</label>
                <select name="reported_user_id" class="w-full border p-2 rounded" required>
                    <option value="" disabled selected>-- Pumili ng User --</option>
                    @foreach($users as $user)
                        <option value="{{ $user->id }}" {{ old('reported_user_id') == $user->id ? 'selected' : '' }}>
                            {{ $user->name }} ({{ $user->email }})
                        </option>
                    @endforeach
                </select>
                @error('reported_user_id') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
            </div>

            <div class="mb-4">
                <label class="block font-bold mb-2">Title</label>
                <input type="text" name="title" value="{{ old('title') }}" class="w-full border p-2 rounded" required placeholder="e.g., Late Submission">
                @error('title') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
            </div>

            <div class="mb-4">
                <label class="block font-bold mb-2">Description</label>
                <textarea name="body" rows="4" class="w-full border p-2 rounded" required placeholder="Describe the issue...">{{ old('body') }}</textarea>
                @error('body') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
            </div>

            <button type="submit" class="bg-red-600 text-white px-4 py-2 rounded font-bold hover:bg-red-700">
                Submit Report
            </button>
        </form>
    </div>
</x-app-layout>