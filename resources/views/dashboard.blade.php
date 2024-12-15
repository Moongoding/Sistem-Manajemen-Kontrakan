<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight cyberpunk-glitz">
            {{ __('Dashboard') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            <!-- Section: Users -->
            <div id="gradient-container" class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900 dark:text-gray-100 cyberpunk-table-container">
                    <h3 class="font-semibold text-lg mb-4">Users</h3>
                    <div class="overflow-x-auto">
                        <table class="table-auto w-full text-left border-collapse border border-gray-700 cyberpunk-table">
                            <thead class="bg-gray-700 text-white">
                                <tr>
                                    <th class="border border-gray-700 px-4 py-2">#</th>
                                    <th class="border border-gray-700 px-4 py-2">Name</th>
                                    <th class="border border-gray-700 px-4 py-2">Email</th>
                                    <th class="border border-gray-700 px-4 py-2">Phone</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($users as $user)
                                <tr>
                                    <td class="border border-gray-700 px-4 py-2">{{ $loop->iteration }}</td>
                                    <td class="border border-gray-700 px-4 py-2">{{ $user->name }}</td>
                                    <td class="border border-gray-700 px-4 py-2">{{ $user->email }}</td>
                                    <td class="border border-gray-700 px-4 py-2">{{ $user->phone }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Section: Rooms -->
            <div id="gradient-container" class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900 dark:text-gray-100 cyberpunk-table-container">
                    <h3 class="font-semibold text-lg mb-4">Rooms</h3>
                    <div class="overflow-x-auto">
                        <table class="table-auto w-full text-left border-collapse border border-gray-700 cyberpunk-table">
                            <thead class="bg-gray-700 text-white">
                                <tr>
                                    <th class="border border-gray-700 px-4 py-2">#</th>
                                    <th class="border border-gray-700 px-4 py-2">Room Name</th>
                                    <th class="border border-gray-700 px-4 py-2">Description</th>
                                    <th class="border border-gray-700 px-4 py-2">Price</th>
                                    <th class="border border-gray-700 px-4 py-2">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($rooms as $room)
                                <tr>
                                    <td class="border border-gray-700 px-4 py-2">{{ $loop->iteration }}</td>
                                    <td class="border border-gray-700 px-4 py-2">{{ $room->name }}</td>
                                    <td class="border border-gray-700 px-4 py-2">{{ $room->description }}</td>
                                    <td class="border border-gray-700 px-4 py-2">{{ number_format($room->harga, 0, ',', '.') }}</td>
                                    <td class="border border-gray-700 px-4 py-2">{{ $room->status }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Section: Transactions -->
            <div id="gradient-container" class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900 dark:text-gray-100 cyberpunk-table-container">
                    <h3 class="font-semibold text-lg mb-4">Transactions</h3>
                    <div class="overflow-x-auto">
                        <table class="table-auto w-full text-left border-collapse border border-gray-700 cyberpunk-table">
                            <thead class="bg-gray-700 text-white">
                                <tr>
                                    <th class="border border-gray-700 px-4 py-2">#</th>
                                    <th class="border border-gray-700 px-4 py-2">User</th>
                                    <th class="border border-gray-700 px-4 py-2">Room</th>
                                    <th class="border border-gray-700 px-4 py-2">Start Date</th>
                                    <th class="border border-gray-700 px-4 py-2">End Date</th>
                                    <th class="border border-gray-700 px-4 py-2">Payment Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($transactions as $transaction)
                                <tr>
                                    <td class="border border-gray-700 px-4 py-2">{{ $loop->iteration }}</td>
                                    <td class="border border-gray-700 px-4 py-2">{{ $transaction->user->name }}</td>
                                    <td class="border border-gray-700 px-4 py-2">{{ $transaction->room->name }}</td>
                                    <td class="border border-gray-700 px-4 py-2">{{ $transaction->start_date }}</td>
                                    <td class="border border-gray-700 px-4 py-2">{{ $transaction->end_date }}</td>
                                    <td class="border border-gray-700 px-4 py-2">{{ $transaction->payment_status }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div>
    </div>

    <script>
        function formatHarga(input) {
            // Hapus koma dan karakter non-numerik
            let value = input.value.replace(/,/g, '').replace(/\D/g, '');

            // Format angka dengan pemisah ribuan
            const formattedValue = value.replace(/\B(?=(\d{3})+(?!\d))/g, ",");

            // Tampilkan nilai yang diformat di input display
            input.value = formattedValue;

            // Simpan nilai asli tanpa koma ke input hidden
            document.getElementById('harga').value = value;
        }
    </script>
</x-app-layout>