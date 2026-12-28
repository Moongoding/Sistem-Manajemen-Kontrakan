<script setup>
import { computed, reactive, ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import {
    CircleDollarSign,
    Info,
    Loader2,
    Pencil,
    Plus,
    Save,
    Tags,
    Trash2,
} from 'lucide-vue-next';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/Ui/PageHeader.vue';
import Modal from '@/Components/Ui/Modal.vue';
import ConfirmDialog from '@/Components/Ui/ConfirmDialog.vue';
import EmptyState from '@/Components/Ui/EmptyState.vue';
import { formatRupiah } from '@/lib/format';

const props = defineProps({
    rooms: { type: Array, default: () => [] },
    periods: { type: Array, default: () => [] },
    prices: { type: Array, default: () => [] },
});

// Matriks harga: hargaByCell[room_id][rental_period_id] = price object
const priceByCell = computed(() => {
    const map = {};

    for (const price of props.prices) {
        map[price.room_id] ??= {};
        map[price.room_id][price.rental_period_id] = price;
    }

    return map;
});

const filledCount = computed(() => props.prices.length);
const totalCells = computed(() => props.rooms.length * props.periods.length);

const modal = reactive({ open: false, editing: null });
const form = useForm({
    room_id: '',
    rental_period_id: '',
    price: '',
});

// Input harga ditampilkan dengan pemisah ribuan; nilai mentah disimpan terpisah.
const priceDisplay = ref('');

const deleteTarget = ref(null);
const deleting = ref(false);

function formatNumberInput(value) {
    const digits = String(value ?? '').replace(/\D/g, '');
    if (!digits) return '';

    return new Intl.NumberFormat('id-ID').format(Number(digits));
}

function onPriceInput(event) {
    const digits = event.target.value.replace(/\D/g, '');
    priceDisplay.value = formatNumberInput(digits);
    form.price = digits ? Number(digits) : '';
}

function openCreate(roomId = '', periodId = '') {
    modal.editing = null;
    form.clearErrors();
    form.room_id = roomId || props.rooms[0]?.id || '';
    form.rental_period_id = periodId || props.periods[0]?.id || '';
    form.price = '';
    priceDisplay.value = '';
    modal.open = true;
}

function openEdit(price) {
    modal.editing = price;
    form.clearErrors();
    form.room_id = price.room_id;
    form.rental_period_id = price.rental_period_id;
    form.price = Math.round(price.price);
    priceDisplay.value = formatNumberInput(Math.round(price.price));
    modal.open = true;
}

function openCell(room, period) {
    const existing = priceByCell.value[room.id]?.[period.id];

    if (existing) {
        openEdit(existing);
    } else {
        openCreate(room.id, period.id);
    }
}

const editingRoom = computed(() =>
    modal.editing ? props.rooms.find((room) => room.id === modal.editing.room_id) : null,
);
const editingPeriod = computed(() =>
    modal.editing ? props.periods.find((period) => period.id === modal.editing.rental_period_id) : null,
);

function submit() {
    const options = {
        preserveScroll: true,
        onSuccess: () => {
            modal.open = false;
        },
    };

    if (modal.editing) {
        // Saat edit, kamar & periode tidak diubah; cukup nominalnya.
        form.transform((data) => ({
            room_id: data.room_id,
            rental_period_id: data.rental_period_id,
            price: data.price,
        })).put(`/pemilik/harga/${modal.editing.id}`, options);
    } else {
        form.post('/pemilik/harga', options);
    }
}

function confirmDelete() {
    if (!deleteTarget.value) return;

    deleting.value = true;
    router.delete(`/pemilik/harga/${deleteTarget.value.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            deleteTarget.value = null;
            modal.open = false;
        },
        onFinish: () => {
            deleting.value = false;
        },
    });
}

function askDeleteFromModal() {
    if (!modal.editing) return;
    deleteTarget.value = modal.editing;
}

function deleteMessage() {
    if (!deleteTarget.value) return '';
    const room = props.rooms.find((item) => item.id === deleteTarget.value.room_id);
    const period = props.periods.find((item) => item.id === deleteTarget.value.rental_period_id);

    return `Harga kamar ${room?.room_number ?? '-'} untuk periode ${period?.name ?? '-'} akan dihapus. Penyewa tidak bisa lagi memilih kombinasi ini sampai harga diatur ulang.`;
}
</script>

<template>
    <Head title="Master Harga Sewa" />

    <AuthenticatedLayout title="Master Harga Sewa">
        <PageHeader
            title="Master Harga Sewa"
            description="Atur harga sewa untuk setiap kombinasi kamar dan periode. Nominal inilah yang otomatis muncul di formulir pembayaran penyewa."
        >
            <template #actions>
                <button
                    type="button"
                    class="btn-primary"
                    :disabled="!rooms.length || !periods.length"
                    @click="openCreate()"
                >
                    <Plus class="h-4 w-4" />
                    Tambah Harga
                </button>
            </template>
        </PageHeader>

        <!-- Info ringkas -->
        <div class="mb-5 flex flex-col gap-3 rounded-2xl border border-sky-200/70 bg-sky-50/70 p-4 text-sm leading-relaxed text-sky-900 sm:flex-row sm:items-center">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-sky-100 text-sky-700">
                <Info class="h-5 w-5" />
            </span>
            <p class="flex-1">
                Klik sel pada tabel untuk mengisi atau mengubah harga. Sel bertanda
                <span class="font-semibold">“Belum diatur”</span> berarti penyewa belum bisa memilih periode tersebut untuk kamar terkait.
            </p>
            <span class="shrink-0 rounded-full bg-white px-3 py-1.5 text-xs font-bold text-slate-700 ring-1 ring-slate-200">
                {{ filledCount }} / {{ totalCells }} kombinasi terisi
            </span>
        </div>

        <!-- Matriks kamar x periode -->
        <div class="card overflow-hidden">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Tabel Harga per Kamar</h2>
                    <p class="mt-0.5 text-sm text-slate-500">Baris = kamar, kolom = periode sewa.</p>
                </div>
                <span class="hidden items-center gap-1.5 text-xs font-semibold text-slate-500 sm:inline-flex">
                    <Tags class="h-4 w-4" />
                    Klik sel untuk edit
                </span>
            </div>

            <EmptyState
                v-if="!rooms.length || !periods.length"
                :icon="CircleDollarSign"
                title="Data belum lengkap"
                :description="
                    !rooms.length
                        ? 'Tambahkan kamar terlebih dahulu di menu Master Kamar sebelum mengatur harga.'
                        : 'Tambahkan periode sewa terlebih dahulu di menu Master Periode Sewa sebelum mengatur harga.'
                "
            />

            <div v-else class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-sm">
                    <thead class="bg-slate-50/80 text-left text-xs font-bold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="sticky left-0 z-10 bg-slate-50/95 px-5 py-3 backdrop-blur">Kamar</th>
                            <th v-for="period in periods" :key="period.id" class="px-4 py-3">
                                <span class="block text-slate-700">{{ period.name }}</span>
                                <span class="block text-[11px] font-medium normal-case tracking-normal text-slate-400">
                                    {{ period.duration_months }} bulan{{ period.is_active ? '' : ' · nonaktif' }}
                                </span>
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="room in rooms" :key="room.id" class="transition hover:bg-slate-50/40">
                            <th scope="row" class="sticky left-0 z-10 bg-white/95 px-5 py-4 text-left backdrop-blur">
                                <span class="block text-base font-extrabold text-slate-900">{{ room.room_number }}</span>
                                <span class="block text-xs font-medium text-slate-500">Lantai {{ room.floor ?? '-' }}</span>
                            </th>
                            <td v-for="period in periods" :key="period.id" class="px-2 py-2">
                                <button
                                    v-if="priceByCell[room.id]?.[period.id]"
                                    type="button"
                                    class="group flex w-full items-center justify-between gap-2 rounded-xl px-3 py-2.5 text-left transition hover:bg-emerald-50/70 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500"
                                    :title="`Ubah harga kamar ${room.room_number} untuk ${period.name}`"
                                    @click="openCell(room, period)"
                                >
                                    <span class="whitespace-nowrap font-bold text-slate-800 group-hover:text-emerald-800">
                                        {{ formatRupiah(priceByCell[room.id][period.id].price) }}
                                    </span>
                                    <Pencil class="h-3.5 w-3.5 shrink-0 text-slate-300 transition group-hover:text-emerald-600" />
                                </button>
                                <button
                                    v-else
                                    type="button"
                                    class="flex w-full items-center justify-center gap-1.5 rounded-xl border border-dashed border-slate-200 px-3 py-2.5 text-xs font-semibold text-slate-400 transition hover:border-emerald-300 hover:bg-emerald-50/50 hover:text-emerald-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500"
                                    :title="`Atur harga kamar ${room.room_number} untuk ${period.name}`"
                                    @click="openCell(room, period)"
                                >
                                    <Plus class="h-3.5 w-3.5" />
                                    Belum diatur
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Modal form harga -->
        <Modal
            v-model="modal.open"
            :title="modal.editing ? 'Ubah Harga Sewa' : 'Tambah Harga Sewa'"
            :description="
                modal.editing
                    ? `Kamar ${editingRoom?.room_number ?? '-'} · Periode ${editingPeriod?.name ?? '-'}`
                    : 'Pilih kamar, periode sewa, lalu masukkan nominal harga.'
            "
            max-width="lg"
        >
            <form id="price-form" class="space-y-5" @submit.prevent="submit">
                <!-- Info kamar & periode saat edit -->
                <div v-if="modal.editing" class="flex items-center justify-between gap-3 rounded-2xl bg-slate-50 p-4">
                    <div>
                        <p class="text-xs font-medium text-slate-500">Kamar</p>
                        <p class="text-base font-extrabold text-slate-900">{{ editingRoom?.room_number ?? '-' }}</p>
                    </div>
                    <div class="text-right">
                        <p class="text-xs font-medium text-slate-500">Periode</p>
                        <p class="text-base font-extrabold text-slate-900">{{ editingPeriod?.name ?? '-' }}</p>
                    </div>
                </div>

                <template v-else>
                    <div class="grid gap-5 sm:grid-cols-2">
                        <div>
                            <label for="room_id" class="form-label">Kamar <span class="text-rose-500">*</span></label>
                            <select
                                id="room_id"
                                v-model="form.room_id"
                                class="form-input"
                                :class="{ 'form-input-error': form.errors.room_id }"
                                required
                            >
                                <option value="" disabled>Pilih kamar</option>
                                <option v-for="room in rooms" :key="room.id" :value="room.id">
                                    Kamar {{ room.room_number }} (Lantai {{ room.floor ?? '-' }})
                                </option>
                            </select>
                            <p v-if="form.errors.room_id" class="form-error">{{ form.errors.room_id }}</p>
                        </div>

                        <div>
                            <label for="rental_period_id" class="form-label">Periode sewa <span class="text-rose-500">*</span></label>
                            <select
                                id="rental_period_id"
                                v-model="form.rental_period_id"
                                class="form-input"
                                :class="{ 'form-input-error': form.errors.rental_period_id }"
                                required
                            >
                                <option value="" disabled>Pilih periode</option>
                                <option v-for="period in periods" :key="period.id" :value="period.id">
                                    {{ period.name }}{{ period.is_active ? '' : ' (nonaktif)' }}
                                </option>
                            </select>
                            <p v-if="form.errors.rental_period_id" class="form-error">{{ form.errors.rental_period_id }}</p>
                        </div>
                    </div>
                </template>

                <div>
                    <label for="price" class="form-label">Harga sewa <span class="text-rose-500">*</span></label>
                    <div class="relative">
                        <span class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-sm font-semibold text-slate-400">
                            Rp
                        </span>
                        <input
                            id="price"
                            :value="priceDisplay"
                            type="text"
                            inputmode="numeric"
                            autocomplete="off"
                            required
                            placeholder="750.000"
                            class="form-input pl-10 text-base font-bold"
                            :class="{ 'form-input-error': form.errors.price }"
                            @input="onPriceInput"
                        />
                    </div>
                    <p v-if="form.errors.price" class="form-error">{{ form.errors.price }}</p>
                    <p v-else-if="form.price" class="form-hint">
                        Nominal tersimpan: <span class="font-semibold text-slate-700">{{ formatRupiah(form.price) }}</span>
                    </p>
                    <p v-else class="form-hint">Masukkan angka tanpa titik atau koma, contoh: 750000.</p>
                </div>
            </form>

            <template #footer>
                <div class="flex w-full flex-col-reverse gap-2 sm:flex-row sm:items-center sm:justify-between">
                    <button
                        v-if="modal.editing"
                        type="button"
                        class="btn btn-sm self-start border border-rose-200 bg-white text-rose-600 hover:bg-rose-50 focus-visible:ring-rose-500"
                        :disabled="form.processing"
                        @click="askDeleteFromModal"
                    >
                        <Trash2 class="h-3.5 w-3.5" />
                        Hapus harga
                    </button>
                    <span v-else></span>

                    <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                        <button type="button" class="btn-secondary" :disabled="form.processing" @click="modal.open = false">
                            Batal
                        </button>
                        <button type="submit" form="price-form" class="btn-primary" :disabled="form.processing">
                            <Loader2 v-if="form.processing" class="h-4 w-4 animate-spin" />
                            <Save v-else class="h-4 w-4" />
                            {{ modal.editing ? 'Simpan perubahan' : 'Simpan harga' }}
                        </button>
                    </div>
                </div>
            </template>
        </Modal>

        <!-- Konfirmasi hapus -->
        <ConfirmDialog
            :model-value="!!deleteTarget"
            title="Hapus harga sewa?"
            :message="deleteMessage()"
            confirm-label="Ya, hapus harga"
            :processing="deleting"
            @update:model-value="(value) => { if (!value) deleteTarget = null; }"
            @confirm="confirmDelete"
        />
    </AuthenticatedLayout>
</template>
