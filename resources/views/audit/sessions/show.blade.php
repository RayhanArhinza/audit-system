<x-app-layout>
    <x-slot name="header">
        <h2 class="text-2xl font-bold text-gray-800">
            Detail Session Audit
        </h2>
    </x-slot>

    <div class="max-w-7xl mx-auto p-6">

        <div class="mb-6">
            <a href="{{ route('sessions.index') }}" class="text-blue-600">
                ← Kembali ke Daftar Session
            </a>
        </div>

        <!-- Header -->
        <div class="bg-white rounded-lg shadow p-6 mb-6 flex justify-between">
            <div>
                <h2 class="text-3xl font-bold">
                    {{ $session->nama_audit }}
                </h2>
                <p class="text-gray-500">
                    {{ $session->created_at->format('d M Y H:i') }}
                </p>
            </div>

            <span class="px-4 py-2 rounded text-sm
                @if($session->status == 'completed') bg-green-100 text-green-800
                @elseif($session->status == 'in_progress') bg-yellow-100 text-yellow-800
                @elseif($session->status == 'review') bg-blue-100 text-blue-800
                @else bg-gray-100 text-gray-800
                @endif">
                {{ ucfirst($session->status) }}
            </span>
        </div>

        <!-- Grid Audit -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">

            @php
                $audits = [
                    ['name'=>'Laporan Keuangan','type'=>'laporan-keuangan','color'=>'blue','icon'=>'📊'],
                    ['name'=>'Kas & Bank','type'=>'kas-bank','color'=>'green','icon'=>'💰'],
                    ['name'=>'Transaksi','type'=>'transaksi','color'=>'purple','icon'=>'🧾'],
                    ['name'=>'Persediaan','type'=>'persediaan','color'=>'yellow','icon'=>'📦'],
                    ['name'=>'Aset','type'=>'aset','color'=>'red','icon'=>'🏢'],
                    ['name'=>'Pajak','type'=>'pajak','color'=>'indigo','icon'=>'📝'],
                    ['name'=>'Fraud','type'=>'fraud','color'=>'orange','icon'=>'🔍'],
                    ['name'=>'Internal Control','type'=>'internal-control','color'=>'teal','icon'=>'🛡️'],
                ];
            @endphp

            @foreach($audits as $audit)
            <div class="bg-white rounded-lg shadow p-6 hover:shadow-lg">
                <h3 class="font-bold mb-2">
                    {{ $audit['icon'] }} {{ $audit['name'] }}
                </h3>

                <a href="{{ route('audit.upload', [$session, $audit['type']]) }}"
                   class="block text-center bg-{{ $audit['color'] }}-600 text-white px-4 py-2 rounded">
                    Mulai Audit
                </a>
            </div>
            @endforeach

        </div>

        <!-- LAI -->
        <div class="mt-8 bg-blue-600 text-white p-6 rounded-lg flex justify-between">
            <div>
                <h3 class="text-xl font-bold">Generate LAI</h3>
                <p>Laporan audit otomatis</p>
            </div>

            <a href="#" class="bg-white text-blue-600 px-4 py-2 rounded">
                Generate
            </a>
        </div>

    </div>
</x-app-layout>