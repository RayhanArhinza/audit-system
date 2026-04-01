<x-app-layout>
    <x-slot name="header">
        <h2 class="text-3xl font-bold text-gray-800">
            Daftar Session Audit
        </h2>
    </x-slot>

    <div class="max-w-7xl mx-auto p-6">
        <div class="flex justify-between items-center mb-6">
            <h2 class="text-xl font-semibold">Session Audit</h2>
            <a href="{{ route('sessions.create') }}" 
               class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-3 rounded-lg">
                + Buat Session Baru
            </a>
        </div>

        @if($sessions->count() > 0)
            <div class="bg-white rounded-lg shadow overflow-hidden">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3">Nama Audit</th>
                            <th class="px-6 py-3">Status</th>
                            <th class="px-6 py-3">Tanggal</th>
                            <th class="px-6 py-3">Aksi</th>
                        </tr>
                    </thead>

                    <tbody class="bg-white divide-y">
                        @foreach($sessions as $session)
                        <tr>
                            <td class="px-6 py-4">{{ $session->nama_audit }}</td>

                            <td class="px-6 py-4">
                                <span class="px-2 py-1 rounded text-xs
                                    @if($session->status == 'completed') bg-green-100 text-green-800
                                    @elseif($session->status == 'in_progress') bg-yellow-100 text-yellow-800
                                    @elseif($session->status == 'review') bg-blue-100 text-blue-800
                                    @else bg-gray-100 text-gray-800
                                    @endif">
                                    {{ ucfirst($session->status) }}
                                </span>
                            </td>

                            <td class="px-6 py-4">
                                {{ $session->created_at->format('d M Y H:i') }}
                            </td>

                            <td class="px-6 py-4">
                                <a href="{{ route('sessions.show', $session) }}" 
                                   class="text-blue-600 mr-3">
                                   Detail
                                </a>

                                <form action="{{ route('sessions.destroy', $session) }}" 
                                      method="POST" class="inline">
                                    @csrf
                                    @method('DELETE')

                                    <button onclick="return confirm('Yakin?')" 
                                            class="text-red-600">
                                        Hapus
                                    </button>
                                </form>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-4">
                {{ $sessions->links() }}
            </div>
        @else
            <div class="bg-white p-8 text-center rounded shadow">
                <p>Belum ada session audit</p>
            </div>
        @endif
    </div>
</x-app-layout>