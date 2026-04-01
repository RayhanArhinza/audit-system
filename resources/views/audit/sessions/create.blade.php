<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold text-gray-800">
            Buat Session Audit Baru
        </h2>
    </x-slot>

    <div class="max-w-2xl mx-auto p-6">

        <div class="mb-6">
            <a href="{{ route('sessions.index') }}" class="text-blue-600">
                ← Kembali ke Daftar Session
            </a>
        </div>

        <div class="bg-white rounded-lg shadow-lg p-8">
            <h2 class="text-2xl font-bold text-gray-800 mb-6">
                Buat Session Audit Baru
            </h2>

            <form action="{{ route('sessions.store') }}" method="POST">
                @csrf

                <div class="mb-6">
                    <label class="block text-sm font-medium mb-2">
                        Nama Audit
                    </label>

                    <input type="text"
                           name="nama_audit"
                           class="w-full px-4 py-2 border rounded-lg"
                           value="{{ old('nama_audit') }}"
                           required>

                    @error('nama_audit')
                        <p class="text-red-600 text-sm">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex justify-end gap-3">
                    <a href="{{ route('sessions.index') }}"
                       class="px-6 py-2 border rounded-lg">
                        Batal
                    </a>

                    <button class="px-6 py-2 bg-blue-600 text-white rounded-lg">
                        Buat Session
                    </button>
                </div>
            </form>
        </div>

    </div>
</x-app-layout>