<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight cyberpunk-glitz">
            {{ __('Tambah Kamar') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div id="gradient-container" class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-lg sm:rounded-lg">
                <div class="p-6 text-gray-900 dark:text-gray-100">
                    <form action="{{ route('rooms.store') }}" method="POST">
                        @csrf

                        <!-- Nama Kamar -->
                        <div class="mb-6">
                            <label for="name" class="block text-sm font-medium text-zinc-50">Nama Kamar</label>
                            <input type="text" name="name" id="name" class="mt-1 block w-full rounded-md text-gray-700 border-gray-300 shadow-sm  cyberpunk-ring cyberpunk-focus sm:text-sm p-3" value="{{ old('name') }}" required>
                            @error('name')
                            <span class="text-red-500 text-sm">{{ $message }}</span>
                            @enderror
                        </div>

                        <!-- Harga Kamar -->
                        <div class="mb-6">
                            <label for="harga_display" class="block text-sm font-medium text-zinc-50">Harga Kamar</label>
                            <div class="relative mt-2 rounded-md shadow-sm">
                                <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
                                    <span class="text-black sm:text-sm mr-2">RP</span>
                                </div>
                                <input type="text" name="harga_display" id="harga_display"
                                    class="mt-1 block w-full rounded-md text-black cyberpunk-ring cyberpunk-focus sm:text-sm pl-9"
                                    value="{{ old('harga') }}" required
                                    oninput="formatHarga(this)">
                                <input type="hidden" name="harga" id="harga" value="{{ old('harga') }}">
                            </div>
                            @error('harga')
                            <span class="text-red-500 text-sm">{{ $message }}</span>
                            @enderror
                        </div>

                        <!-- Deskripsi -->
                        <div class="mb-6">
                            <label for="description" class="block text-sm font-medium text-zinc-50">Deskripsi</label>
                            <textarea name="description" id="description" rows="4" class="mt-1 block w-full text-gray-700 rounded-md border-gray-300 shadow-sm cyberpunk-ring cyberpunk-focus sm:text-sm p-3">{{ old('description') }}</textarea>
                        </div>

                        <!-- Status -->
                        <div class="mb-6">
                            <label for="status" class="block text-sm font-medium text-zinc-50">Status</label>
                            <select name="status" id="status" class="mt-1 block w-full rounded-md text-gray-700 border-gray-300 shadow-sm cyberpunk-ring cyberpunk-focus sm:text-sm p-3" required>
                                @foreach ($status as $item)
                                <option value="{{ $item }}" {{ old('status') == $item ? 'selected' : '' }}>
                                    {{ ucfirst($item) }}
                                </option>
                                @endforeach
                            </select>
                            @error('status')
                            <span class="text-red-500 text-sm">{{ $message }}</span>
                            @enderror
                        </div>

                        <!-- Input Harga Detail -->
                        <div class="mb-6">
                            <label for="prices" class="block text-sm font-medium text-zinc-50">Detail Harga</label>

                            <div id="prices-container">
                                <div class="price-item mb-4">
                                    <div class="flex space-x-4">
                                        <!-- Jenis Pembayaran -->
                                        <select name="prices[0][payment_type]" class="block w-full rounded-md text-black cyberpunk-ring cyberpunk-focus sm:text-sm p-3" required>
                                            <option value="dp">DP</option>
                                            <option value="lunas">Lunas</option>
                                            <option value="tahunan">Tahunan</option>
                                            <option value="bulanan">Bulanan</option>
                                            <option value="harian">Harian</option>
                                        </select>

                                        <!-- Harga -->
                                        <input type="text" name="prices[0][amount_display]" class="block w-full rounded-md text-black  cyberpunk-focus cyberpunk-ring sm:text-sm p-3" required
                                            oninput="formatHarga(this)">
                                        <input type="hidden" name="prices[0][amount]" class="price-amount" value="">
                                        <!-- Hapus harga -->
                                        <button type=" button" class="text-red-500" onclick="removePrice(this)">Hapus</button>
                                    </div>
                                </div>
                            </div>
                            <button type="button" class="text-zinc-50" onclick="addPrice()">Tambah Harga</button>
                        </div>

                        <!-- Button Simpan -->
                        <div class="flex justify-end">
                            <button id="save-btn" type="submit" class="hidden inline-flex items-center px-4 py-2  rounded-lg disabled:opacity-50 transition duration-150">
                                Simpan
                            </button>


                            <button id="closeModal" type="button" class="inline-flex items-center px-4 py-2 rounded-lg transition duration-150" onclick="history.back()">
                                Batal
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        let priceIndex = 1;

        function formatHarga(input) {
            // Hilangkan koma dan karakter non-numerik
            let value = input.value.replace(/,/g, '').replace(/\D/g, '');

            // Format angka dengan pemisah ribuan
            const formattedValue = value.replace(/\B(?=(\d{3})+(?!\d))/g, ",");

            // Update tampilan input dengan format yang benar
            input.value = formattedValue;

            // Jika ini adalah input harga kamar
            if (input.id === 'harga_display') {
                // Update harga hidden input
                document.getElementById('harga').value = value;
            } else if (input.name.includes('prices')) {
                // Jika ini adalah input harga detail, simpan harga asli di hidden input
                const hiddenInput = input.closest('.price-item').querySelector('input.price-amount');
                hiddenInput.value = value.replace(/,/g, ''); // Simpan harga tanpa tanda koma
            }
        }

        function addPrice() {
            const container = document.getElementById('prices-container');
            const newPriceItem = document.createElement('div');
            newPriceItem.classList.add('price-item', 'mb-4');
            newPriceItem.innerHTML = `
                <div class="flex space-x-4">
                    <select name="prices[${priceIndex}][payment_type]" class="block w-full rounded-md text-gray-700 border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm p-3" required>
                        <option value="dp">DP</option>
                        <option value="lunas">Lunas</option>
                        <option value="tahunan">Tahunan</option>
                        <option value="bulanan">Bulanan</option>
                        <option value="harian">Harian</option>
                    </select>
                    <input type="text" name="prices[${priceIndex}][amount_display]" class="block w-full rounded-md text-black cyberpunk-focus cyberpunk-ring sm:text-sm p-3" required oninput="formatHarga(this)">
                    <input type="hidden" name="prices[${priceIndex}][amount]" class="price-amount" value="">
                    <button type="button" class="text-red-500" onclick="removePrice(this)">Hapus</button>
                </div>
            `;
            container.appendChild(newPriceItem);
            priceIndex++;
        }

        function removePrice(button) {
            button.closest('.price-item').remove();
        }



        document.addEventListener("DOMContentLoaded", () => {
            const saveButton = document.getElementById("save-btn");
            const cancelButton = document.getElementById("closeModal");
            const formInputs = document.querySelectorAll("input, textarea, select");

            // Simpan nilai awal dari semua input
            const initialValues = Array.from(formInputs).map(input => input.value.trim());

            // Fungsi untuk mengecek apakah ada perubahan pada input
            function checkChanges() {
                let isChanged = false;

                formInputs.forEach((input, index) => {
                    if (input.value.trim() !== initialValues[index]) {
                        isChanged = true;
                    }
                });

                // Tampilkan tombol sesuai kondisi
                if (isChanged) {
                    saveButton.classList.remove("hidden");
                    cancelButton.classList.add("hidden");
                } else {
                    saveButton.classList.add("hidden");
                    cancelButton.classList.remove("hidden");
                }
            }

            // Tambahkan event listener ke semua input
            formInputs.forEach(input => {
                input.addEventListener("input", checkChanges);
            });

            // Panggil fungsi awal untuk memastikan tombol dalam kondisi benar saat pertama kali dimuat
            checkChanges();
        });
    </script>
</x-app-layout>