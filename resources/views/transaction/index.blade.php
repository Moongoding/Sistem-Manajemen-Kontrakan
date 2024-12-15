<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-white leading-tight cyberpunk-glitz">
            {{ __('Menu Transaction') }}
        </h2>
    </x-slot>

    <div class="py-10">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <!-- Tombol Tambah Kamar -->
            <div class="flex justify-end mb-6">
                <a href="{{ route('transaction.create') }}" class="inline-flex items-center px-6 py-3 bg-gradient-to-r from-blue-500 via-blue-600 to-blue-700 text-white font-semibold rounded-md shadow-lg hover:bg-gradient-to-l hover:from-blue-600 hover:to-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-300 transition duration-300 transform hover:scale-105">
                    Tambah Transaction
                </a>
            </div>

            <!-- Container Gradient -->
            <div id="gradient-container" class="bg-gradient-to-r from-slate-800 via-slate-700 to-slate-800 border-zinc-50 overflow-hidden shadow-xl sm:rounded-lg p-6">


            </div>
        </div>
    </div>
</x-app-layout>