<x-app-layout>
    <div class="py-12 max-w-4xl mx-auto px-4">
        <div class="flex justify-between items-center mb-6">
            <h2 class="text-2xl font-bold">All Reports</h2>
            <a href="{{ route('reports.create') }}" class="bg-blue-600 text-white px-4 py-2 rounded font-bold hover:bg-blue-700">
                + New Report
            </a>
        </div>

        <div class="space-y-4">
            @forelse($reports as $report)
                <div class="bg-white p-6 rounded shadow border-l-4 border-red-500">
                    <div class="flex justify-between items-start">
                        <div>
                            <h3 class="font-bold text-lg">{{ $report->title }}</h3>
                            <p class="text-gray-600 mt-1">{{ $report->description }}</p>
                            <p class="text-sm text-gray-400 mt-3">
                                Reference: <span class="font-mono">{{ $report->reference }}</span> | 
                                Filed by: {{ $report->reporter->name ?? 'Unknown' }}
                            </p>
                        </div>
                        <span class="bg-yellow-100 text-yellow-800 text-xs font-bold px-2 py-1 rounded">
                            {{ strtoupper($report->status) }}
                        </span>
                    </div>
                </div>
            @empty
                <div class="bg-gray-100 p-6 rounded text-center text-gray-500">
                    No reports found. Click "New Report" to create one.
                </div>
            @endforelse
        </div>
    </div>
</x-app-layout>