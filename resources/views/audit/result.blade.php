<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-bold">Hasil Audit</h2>
    </x-slot>

    <div class="p-6">

        <!-- DOWNLOAD -->
        <div class="flex justify-end mb-4">
            <a href="{{ route('audit.download', ['session' => $session->id, 'type' => $type]) }}"
               class="bg-green-600 text-white px-4 py-2 rounded hover:bg-green-700">
                Download Excel
            </a>
        </div>

        <!-- SUMMARY -->
        <table class="w-full border mb-6">
            <thead class="bg-gray-200">
                <tr>
                    <th>Check</th>
                    <th>Nilai</th>
                    <th>Status</th>
                    <th>Deskripsi</th>
                </tr>
            </thead>

            <tbody>
                @foreach($results['details'] as $item)
                    @php $row = json_decode($item->data, true); @endphp

                    <tr>
                        <td>{{ $row['check'] ?? '-' }}</td>

                        <td>
                            {{ $row['aset'] 
                            ?? $row['laba_bersih'] 
                            ?? $row['saldo_kas'] 
                            ?? $row['saldo_bank'] 
                            ?? $row['kas'] 
                            ?? '-' }}
                        </td>

                        <td class="{{ $item->status == 'VALID' ? 'text-green-600' : 'text-red-600' }}">
                            {{ $item->status }}
                        </td>

                        <td>{{ $row['description'] ?? '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <!-- DETAIL -->
        <table class="w-full border">
            <thead class="bg-gray-200">
                <tr>
                    <th>Check</th>
                    <th>Field</th>
                    <th>Value</th>
                    <th>Status</th>
                </tr>
            </thead>

            <tbody>
                @foreach($details as $item)
                    @php $row = json_decode($item->data, true); @endphp

                    @foreach($row as $key => $val)

                        {{-- ❌ SKIP FIELD YANG ARRAY --}}
                        @if(!in_array($key, ['check','description','source']) && !is_array($val))

                        <tr>
                            <td>{{ $row['check'] ?? '-' }}</td>
                            <td>{{ $key }}</td>

                            {{-- ✅ SAFE OUTPUT --}}
                            <td>
                                {{ is_numeric($val) ? number_format($val) : $val }}
                            </td>

                            <td>{{ $item->status }}</td>
                        </tr>

                        @endif

                    @endforeach
                @endforeach
            </tbody>
        </table>

        <!-- KESIMPULAN -->
        <div class="mt-4 p-4 bg-gray-100">
            {{ $results['kesimpulan'] }}
        </div>

    </div>
</x-app-layout>