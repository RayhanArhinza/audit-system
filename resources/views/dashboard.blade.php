<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800">
            Dashboard
        </h2>
    </x-slot>

    <div class="p-6">
        <h1 class="text-2xl font-bold mb-4">Audit System</h1>

        <a href="{{ route('sessions.index') }}"
           class="bg-blue-500 text-white px-4 py-2 rounded">
            Masuk ke Audit
        </a>
    </div>
</x-app-layout>