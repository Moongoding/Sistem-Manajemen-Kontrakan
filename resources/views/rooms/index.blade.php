<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-white leading-tight cyberpunk-glitz">
            {{ __('Data Kamar') }}
        </h2>
    </x-slot>

    <div class="py-10">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <!-- Tombol Tambah Kamar -->
            <div class="flex justify-end mb-6">
                <a href="{{ route('rooms.create') }}"
                    class="inline-flex items-center px-6 py-3 bg-gradient-to-r from-blue-500 via-blue-600 to-blue-700 text-white font-semibold rounded-md shadow-lg hover:bg-gradient-to-l hover:from-blue-600 hover:to-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-300 transition duration-300 transform hover:scale-105">
                    Tambah Kamar
                </a>
            </div>

            <!-- Container Gradient -->
            <div id="gradient-container" class="overflow-hidden shadow-xl sm:rounded-lg p-6">
                <!-- Daftar Kamar -->
                <div class="grid-container">
                    @foreach ($rooms as $room)
                    <div class="relative group">
                        <div onclick="showEditPopup('{{ $room->id }}', '{{ $room->name }}', '{{ $room->status }}', '{{ $room->harga }}', '{{ $room->description }}')"
                            class="room-card {{ $room->status == 'Kosong' ? 'bg-red' : ($room->status == 'Perbaikan' ? 'bg-yellow' : 'bg-green') }}">
                            <span class="room-name">{{ $room->name }}</span>
                        </div>
                    </div>
                    @endforeach
                </div>

            </div>

            <!-- Popup Modal -->
            <div id="popupModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center hidden">
                <div class="bg-slate-800 rounded-lg p-6 shadow-neon w-96">
                    <h2 class="text-lg font-semibold mb-4 cyberpunk-glitz">Edit Kamar</h2>
                    <form id="editRoomForm" action="{{ route('rooms.update', ':id') }}" method="POST">
                        @csrf
                        @method('PUT')
                        <!-- Nama Kamar -->
                        <div>
                            <label for="editRoomName" class="block text-sm font-medium text-zinc-50 neon-text">Nama
                                Kamar</label>
                            <input type="text" id="editRoomName" name="name"
                                class="mt-1 block w-full rounded-md cyberpunk-ring cyberpunk-focus p-2" required>
                        </div>

                        <!-- Status Kamar -->
                        <div>
                            <label for="editRoomStatus"
                                class="mt-2 block text-sm font-medium text-zinc-50 neon-text">Status</label>
                            <select id="editRoomStatus" name="status"
                                class="mt-1 block text-black w-full rounded-md cyberpunk-ring cyberpunk-focus p-2"
                                required>
                                <option value="Kosong">Kosong</option>
                                <option value="Isi">Terisi</option>
                                <option value="Perbaikan">Perbaikan</option>
                            </select>
                        </div>

                        <!-- Harga Kamar -->
                        <div>
                            <label for="editRoomPrice"
                                class="block text-sm font-medium mt-2 text-zinc-50 neon-text">Harga</label>
                            <input type="text" id="editRoomPrice" name="harga"
                                value="{{number_format(old('harga', $room->harga, 0, ',', '.'))}}"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm cyberpunk-ring cyberpunk-focus p-2"
                                required>
                            <input type="hidden" name="harga" id="harga" value="{{ old('harga', $room->harga) }}">
                            @error('harga')
                            <span class="text-red-500 text-sm">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="mb-2">
                            <label for=" editRoomPrice"
                                class="block text-sm mt-2 font-medium text-zinc-50 neon-text">Deskripsi</label>
                            <input type="text" id="editRoomDescription" name="description"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm cyberpunk-ring cyberpunk-focus p-2">
                        </div>

                        <!-- Tombol -->
                        <div class="flex justify-end space-x-2">
                            <button type="button" id="closeModal"
                                class="px-4 mt-5 py-2 cyberpunk-btn-danger text-white rounded-lg">
                                Batal
                            </button>
                            <button type="submit" class="px-4 mt-5 py-2 cyberpunk-btn-primary text-white rounded-lg">
                                Simpan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- JavaScript -->
    <script>
        // Fungsi untuk menghapus format (hanya angka)
        function removeFormatting(value) {
            return value.replace(/,/g, '').replace(/\D/g, '');
        }

        // Fungsi untuk menambahkan format ribuan
        function addFormatting(value) {
            const formattedValue = value.replace(/\B(?=(\d{3})+(?!\d))/g, ",");
            return formattedValue;
        }

        // Fungsi untuk memformat harga langsung
        function formatHarga(input) {
            let value = removeFormatting(input.value); // Hapus format koma dan karakter non-numerik

            // Format angka dengan pemisah ribuan
            input.value = addFormatting(value);

            // Simpan nilai asli tanpa koma ke input hidden
            document.getElementById('harga').value = value;
        }

        // Menambahkan event listener untuk input harga langsung
        document.getElementById('editRoomPrice').addEventListener('input', function() {
            formatHarga(this); // Format langsung saat input diketik
        });
    </script>




    <script>
        function showEditPopup(id, name, status, price, description) {
            // Set data ke dalam form modal
            console.log({
                id,
                name,
                status,
                price,
                description
            });
            document.getElementById('editRoomName').value = name;
            document.getElementById('editRoomStatus').value = status;
            document.getElementById('editRoomPrice').value = price;
            document.getElementById('editRoomDescription').value = description;

            // Ganti :id di action URL dengan ID kamar
            const form = document.getElementById('editRoomForm');
            form.action = "{{ route('rooms.update', ':id') }}".replace(':id', id);

            // Tampilkan modal
            document.getElementById('popupModal').classList.remove('hidden');

            document.addEventListener('DOMContentLoaded', () => {
                const closeModalButton = document.getElementById('closeModal');
                closeModalButton.addEventListener('click', () => {
                    const modal = document.getElementById('popupModal');
                    modal.classList.add('hidden');
                });
            });



            document.getElementById('closeModal').addEventListener('click', () => {
                const modal = document.getElementById('popupModal');
                modal.classList.add('hidden'); // Menambahkan class 'hidden' untuk menyembunyikan modal
            });
        }
        document.getElementById('editRoomPrice').addEventListener('focus', function() {
            // Format saat fokus ke input harga
            formatHarga(this);
        });
    </script>
</x-app-layout>