<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-bold">Upload File Audit</h2>
    </x-slot>

    <div class="p-6 max-w-4xl mx-auto">
        <div class="mb-3">
            <span class="text-sm text-gray-600">
                Data ini berasal dari upload sebelumnya. Upload ulang akan menimpa data lama.
            </span>
        </div>
        
        <div class="bg-white p-6 rounded shadow">
            <h3 class="text-lg font-bold mb-4">{{ $auditTypes[$type]['name'] }}</h3>

            @if($type === 'kas-bank')
            <!-- DOKUMENTASI KHUSUS KAS BANK -->
            <div class="bg-blue-50 p-4 rounded mb-6">
                <h4 class="font-bold mb-2">📄 Dokumen dan Informasi yang Diperlukan:</h4>
                <ul class="list-disc ml-6 space-y-2">
                    <li><strong>Rekening Koran (Bank Statements):</strong> Seluruh rekening koran untuk semua akun bank selama periode audit.</li>
                    <li><strong>Buku Besar Kas & Bank:</strong> Catatan transaksi kas harian dan mutasi bank.</li>
                    <li><strong>Rekonsiliasi Bank:</strong> Laporan penyesuaian antara saldo buku perusahaan dan saldo bank.</li>
                    <li><strong>Bukti Kas Masuk/Keluar:</strong> Voucher, cek, giro, atau kuitansi pendukung transaksi.</li>
                    <li><strong>Daftar Deposito:</strong> Rincian sertifikat deposito (jika ada).</li>
                </ul>
            </div>
            @endif

            <!-- FILE LIST INFO -->
            <div class="bg-gray-50 p-4 rounded mb-6">
                <h4 class="font-semibold mb-2">📋 File Dibutuhkan:</h4>
                <ul class="list-disc ml-6">
                    @foreach($auditTypes[$type]['files'] as $file)
                        <li>{{ ucwords(str_replace('_', ' ', $file)) }}.xlsx</li>
                    @endforeach
                </ul>
            </div>

            <!-- UPLOAD FORM -->
            <form action="{{ route('audit.process', [$session, $type]) }}" 
                  method="POST" 
                  enctype="multipart/form-data"
                  class="space-y-4">
                @csrf

                @foreach($auditTypes[$type]['files'] as $file)
                    <div>
                        <label class="block font-semibold mb-2">
                            {{ ucwords(str_replace('_', ' ', $file)) }}
                            <span class="text-red-600">*</span>
                        </label>
                        <input type="file" 
                               name="{{ $file }}" 
                               accept=".xlsx,.xls"
                               class="border p-2 rounded w-full
                                      @error($file) border-red-500 @enderror"
                               required>
                        @error($file)
                            <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                @endforeach

                <div class="flex gap-4 mt-6">
                    <button type="button" 
                            onclick="history.back()"
                            class="bg-gray-500 text-white px-6 py-2 rounded hover:bg-gray-600">
                        Batal
                    </button>
                    <button type="submit" 
                            class="bg-blue-600 text-white px-6 py-2 rounded hover:bg-blue-700">
                        Upload & Proses
                    </button>
                </div>
            </form>
        </div>
        
        @if(isset($data) && $data->count() > 0)
        <div class="bg-white p-6 rounded shadow mt-6">
            <h3 class="text-lg font-bold mb-4">📊 Hasil Audit Sebelumnya</h3>

            <table class="w-full border">
                <thead class="bg-gray-200">
                    <tr>
                        <th class="border p-2">Check</th>
                        <th class="border p-2">Description</th>
                        <th class="border p-2">Data</th>
                        <th class="border p-2">Status</th>
                    </tr>
                </thead>

                <tbody>
                    @foreach($data as $item)
                        @php 
                            $row = json_decode($item->data, true); 
                        @endphp

                        <tr>
                            <td class="border p-2 font-semibold">
                                {{ $row['check'] ?? '-' }}
                            </td>

                            <td class="border p-2">
                                {{ $row['description'] ?? '-' }}
                            </td>

                            <td class="border p-2 text-sm">
                                @foreach($row as $key => $val)
                                    @if(!in_array($key, ['check', 'description', 'source']))
                                        <div>
                                            <b>{{ $key }}:</b> 
                                            @if(is_array($val))
                                                {{ json_encode($val) }}
                                            @elseif(is_numeric($val))
                                                {{ number_format($val, 2) }}
                                            @else
                                                {{ $val }}
                                            @endif
                                        </div>
                                    @endif
                                @endforeach
                            </td>

                            @php
                                $status = strtoupper($item->status ?? '');

                                $color = match($status) {
                                    'VALID' => 'text-green-600',
                                    'WARNING' => 'text-yellow-600',
                                    'ERROR' => 'text-red-600',
                                    default => 'text-gray-500'
                                };

                                $bg = match($status) {
                                    'VALID' => 'bg-green-100',
                                    'WARNING' => 'bg-yellow-100',
                                    'ERROR' => 'bg-red-100',
                                    default => 'bg-gray-100'
                                };
                            @endphp

                            <td class="border p-2 text-center">
                                <span class="px-3 py-1 rounded-full text-xs font-bold {{ $color }} {{ $bg }}">
                                    {{ $status ?: '-' }}
                                </span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @endif
    </div>
</x-app-layout>