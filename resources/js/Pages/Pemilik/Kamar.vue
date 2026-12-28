<script setup>
import { computed, reactive, ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import {
    BedDouble,
    DoorOpen,
    Info,
    Loader2,
    Pencil,
    Plus,
    Save,
    Trash2,
    Wrench,
} from 'lucide-vue-next';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/Ui/PageHeader.vue';
import Modal from '@/Components/Ui/Modal.vue';
import ConfirmDialog from '@/Components/Ui/ConfirmDialog.vue';
import EmptyState from '@/Components/Ui/EmptyState.vue';
import DueBadge from '@/Components/DueBadge.vue';
import { formatDate, formatRupiah } from '@/lib/format';

const props = defineProps({
    rooms: { type: Array, default: () => [] },
});

const summary = computed(() => ({
    total: props.rooms.length,
    terisi: props.rooms.filter((room) => room.status === 'terisi').length,
    kosong: props.rooms.filter((room) => room.status === 'kosong').length,
}));

const modal = reactive({ open: false, editing: null });
const form = useForm({
    room_number: '',
    floor: '',
    description: '',
    facilities: '',
    status: 'kosong',
});

const confirm = reactive({
    open: false,
    type: null, // 'delete' | 'empty'
    room: null,
    processing: false,
});

function openCreate() {
    modal.editing = null;
    form.clearErrors();
    form.room_number = '';
    form.floor = '';
    form.description = '';
    form.facilities = '';
    form.status = 'kosong';
    modal.open = true;
}

function openEdit(room) {
    modal.editing = room;
    form.clearErrors();
    form.room_number = room.room_number;
    form.floor = room.floor ?? '';
    form.description = room.description ?? '';
    form.facilities = (room.facilities ?? []).join(', ');
    form.status = room.status;
    modal.open = true;
}

const statusHint = computed(() => {
    const room = modal.editing;
    if (!room) return '';

    if (form.status === 'kosong' && room.tenant) {
        return `Mengubah status menjadi kosong akan melepas mapping penyewa ${room.tenant.name} dari kamar ini.`;
    }

    if (form.status === 'terisi' && room.status !== 'terisi') {
        return 'Status terisi hanya dapat diberikan jika kamar memiliki penyewa ter-mapping dan pembayaran yang sudah disetujui. Jika belum, sistem akan menolak dan menampilkan alasannya.';
    }

    return '';
});

function submit() {
    const options = {
        preserveScroll: true,
        onSuccess: () => {
            modal.open = false;
        },
    };

    if (modal.editing) {
        form.put(`/pemilik/kamar/${modal.editing.id}`, options);
    } else {
        form.post('/pemilik/kamar', options);
    }
}

function askDelete(room) {
    confirm.type = 'delete';
    confirm.room = room;
    confirm.open = true;
}

function askEmpty(room) {
    confirm.type = 'empty';
    confirm.room = room;
    confirm.open = true;
}

function confirmMessage() {
    const room = confirm.room;
    if (!room) return '';

    if (confirm.type === 'delete') {
        return `Kamar ${room.room_number} akan dihapus permanen beserta harga sewanya. Kamar yang masih memiliki penyewa ter-mapping atau riwayat transaksi tidak dapat dihapus.`;
    }

    return room.tenant
        ? `Kamar ${room.room_number} akan ditandai kosong dan mapping penyewa ${room.tenant.name} dilepas. Penyewa tersebut tidak lagi terhubung ke kamar ini. Riwayat transaksi dan pembayaran tetap tersimpan.`
        : `Kamar ${room.room_number} akan ditandai kosong.`;
}

function runConfirm() {
    const room = confirm.room;
    if (!room) return;

    confirm.processing = true;

    const options = {
        preserveScroll: true,
        onSuccess: () => {
            confirm.open = false;
        },
        onFinish: () => {
            confirm.processing = false;
        },
    };

    if (confirm.type === 'delete') {
        router.delete(`/pemilik/kamar/${room.id}`, options);
        return;
    }

    router.put(
        `/pemilik/kamar/${room.id}`,
        {
            room_number: room.room_number,
            floor: room.floor,
            description: room.description,
            facilities: room.facilities ?? [],
            status: 'kosong',
        },
        options,
    );
}
</script>

<template>
    <Head title="Master Kamar" />

    <AuthenticatedLayout title="Master Kamar">
        <PageHeader
            title="Master Kamar"
            description="Kelola data kamar, fasilitas, dan statusnya. Kamar baru selalu dimulai dari status kosong."
        >
            <template #actions>
                <button type="button" class="btn-primary" @click="openCreate">
                    <Plus class="h-4 w-4" />
                    Tambah Kamar
                </button>
            </template>
        </PageHeader>

        <!-- Ringkasan kecil -->
        <div class="mb-5 flex flex-wrap gap-2 text-sm">
            <span class="inline-flex items-center gap-1.5 rounded-full bg-white px-3.5 py-1.5 font-semibold text-slate-600 ring-1 ring-slate-200">
                <BedDouble class="h-4 w-4 text-slate-400" /> {{ summary.total }} kamar
            </span>
            <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-3.5 py-1.5 font-semibold text-emerald-700 ring-1 ring-inset ring-emerald-600/20">
                <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span> {{ summary.terisi }} terisi
            </span>
            <span class="inline-flex items-center gap-1.5 rounded-full bg-white px-3.5 py-1.5 font-semibold text-slate-600 ring-1 ring-slate-200">
                <DoorOpen class="h-4 w-4 text-slate-400" /> {{ summary.kosong }} kosong
            </span>
        </div>

        <div class="card overflow-hidden">
            <EmptyState
                v-if="!rooms.length"
                :icon="BedDouble"
                title="Belum ada kamar"
                description="Tambahkan kamar pertama Anda, lalu atur harga sewanya di menu Harga Sewa."
            >
                <button type="button" class="btn-primary" @click="openCreate">
                    <Plus class="h-4 w-4" />
                    Tambah kamar
                </button>
            </EmptyState>

            <!-- Tabel (desktop) -->
            <div v-if="rooms.length" class="hidden overflow-x-auto md:block">
                <table class="min-w-full divide-y divide-slate-100 text-sm">
                    <thead class="bg-slate-50/80 text-left text-xs font-bold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Kamar</th>
                            <th class="px-4 py-3">Fasilitas</th>
                            <th class="px-4 py-3">Penyewa &amp; Jatuh Tempo</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3">Harga Mulai</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="room in rooms" :key="room.id" class="align-top transition hover:bg-slate-50/60">
                            <td class="px-5 py-4">
                                <p class="text-base font-extrabold text-slate-900">{{ room.room_number }}</p>
                                <p class="text-xs text-slate-500">Lantai {{ room.floor ?? '-' }}</p>
                                <p v-if="room.description" class="mt-1 max-w-[220px] text-xs leading-relaxed text-slate-400">
                                    {{ room.description }}
                                </p>
                            </td>
                            <td class="px-4 py-4">
                                <div v-if="room.facilities?.length" class="flex max-w-[220px] flex-wrap gap-1">
                                    <span
                                        v-for="facility in room.facilities.slice(0, 4)"
                                        :key="facility"
                                        class="rounded-md bg-slate-100 px-1.5 py-0.5 text-[11px] font-medium text-slate-600"
                                    >
                                        {{ facility }}
                                    </span>
                                    <span
                                        v-if="room.facilities.length > 4"
                                        class="rounded-md bg-slate-100 px-1.5 py-0.5 text-[11px] font-semibold text-slate-500"
                                    >
                                        +{{ room.facilities.length - 4 }}
                                    </span>
                                </div>
                                <span v-else class="text-xs text-slate-400">Belum diisi</span>
                            </td>
                            <td class="px-4 py-4">
                                <template v-if="room.tenant">
                                    <p class="font-semibold text-slate-800">{{ room.tenant.name }}</p>
                                    <div v-if="room.tenancy" class="mt-1.5 space-y-1">
                                        <DueBadge :tenancy="room.tenancy" />
                                        <p class="text-xs text-slate-500">s.d. {{ formatDate(room.tenancy.period_end_date) }}</p>
                                    </div>
                                    <p v-else class="mt-1 text-xs text-amber-700">Menunggu pembayaran pertama</p>
                                </template>
                                <span v-else class="text-xs text-slate-400">Belum ada penyewa</span>
                            </td>
                            <td class="px-4 py-4">
                                <span
                                    class="badge"
                                    :class="
                                        room.status === 'terisi'
                                            ? 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20'
                                            : 'bg-slate-100 text-slate-600 ring-1 ring-inset ring-slate-500/10'
                                    "
                                >
                                    <span class="h-1.5 w-1.5 rounded-full" :class="room.status === 'terisi' ? 'bg-emerald-500' : 'bg-slate-400'"></span>
                                    {{ room.status === 'terisi' ? 'Terisi' : 'Kosong' }}
                                </span>
                                <p class="mt-1.5 text-xs text-slate-500">{{ room.prices?.length ?? 0 }} periode harga</p>
                            </td>
                            <td class="whitespace-nowrap px-4 py-4">
                                <template v-if="room.prices?.length">
                                    <p class="font-bold text-slate-900">{{ formatRupiah(room.prices[0].price) }}</p>
                                    <p class="text-xs text-slate-500">per {{ room.prices[0].period_name }}</p>
                                </template>
                                <span v-else class="text-xs text-amber-600">Belum diatur</span>
                            </td>
                            <td class="px-5 py-4">
                                <div class="flex flex-wrap justify-end gap-1.5">
                                    <button type="button" class="btn-secondary btn-sm" @click="openEdit(room)">
                                        <Pencil class="h-3.5 w-3.5" />
                                        Edit
                                    </button>
                                    <button
                                        v-if="room.status === 'terisi' || room.tenant"
                                        type="button"
                                        class="btn btn-sm border border-amber-200 bg-white text-amber-700 hover:bg-amber-50 focus-visible:ring-amber-500"
                                        @click="askEmpty(room)"
                                    >
                                        <DoorOpen class="h-3.5 w-3.5" />
                                        Kosongkan
                                    </button>
                                    <button
                                        type="button"
                                        class="btn btn-sm border border-rose-200 bg-white text-rose-600 hover:bg-rose-50 focus-visible:ring-rose-500"
                                        @click="askDelete(room)"
                                    >
                                        <Trash2 class="h-3.5 w-3.5" />
                                        Hapus
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Kartu (mobile) -->
            <ul v-if="rooms.length" class="divide-y divide-slate-100 md:hidden">
                <li v-for="room in rooms" :key="room.id" class="space-y-3 p-4">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="text-base font-extrabold text-slate-900">{{ room.room_number }}</p>
                            <p class="text-xs text-slate-500">Lantai {{ room.floor ?? '-' }} · {{ room.prices?.length ?? 0 }} periode harga</p>
                        </div>
                        <span
                            class="badge"
                            :class="
                                room.status === 'terisi'
                                    ? 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20'
                                    : 'bg-slate-100 text-slate-600 ring-1 ring-inset ring-slate-500/10'
                            "
                        >
                            {{ room.status === 'terisi' ? 'Terisi' : 'Kosong' }}
                        </span>
                    </div>

                    <div class="rounded-xl bg-slate-50 p-3 text-sm">
                        <template v-if="room.tenant">
                            <p class="font-semibold text-slate-800">{{ room.tenant.name }}</p>
                            <div v-if="room.tenancy" class="mt-1.5 flex flex-wrap items-center gap-2">
                                <DueBadge :tenancy="room.tenancy" />
                                <span class="text-xs text-slate-500">s.d. {{ formatDate(room.tenancy.period_end_date) }}</span>
                            </div>
                            <p v-else class="mt-1 text-xs text-amber-700">Menunggu pembayaran pertama</p>
                        </template>
                        <p v-else class="text-xs text-slate-500">Belum ada penyewa ter-mapping.</p>
                    </div>

                    <div v-if="room.facilities?.length" class="flex flex-wrap gap-1">
                        <span
                            v-for="facility in room.facilities"
                            :key="facility"
                            class="rounded-md bg-slate-100 px-1.5 py-0.5 text-[11px] font-medium text-slate-600"
                        >
                            {{ facility }}
                        </span>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        <button type="button" class="btn-secondary btn-sm" @click="openEdit(room)">
                            <Pencil class="h-3.5 w-3.5" />
                            Edit
                        </button>
                        <button
                            v-if="room.status === 'terisi' || room.tenant"
                            type="button"
                            class="btn btn-sm border border-amber-200 bg-white text-amber-700 hover:bg-amber-50"
                            @click="askEmpty(room)"
                        >
                            <DoorOpen class="h-3.5 w-3.5" />
                            Kosongkan
                        </button>
                        <button
                            type="button"
                            class="btn btn-sm border border-rose-200 bg-white text-rose-600 hover:bg-rose-50"
                            @click="askDelete(room)"
                        >
                            <Trash2 class="h-3.5 w-3.5" />
                            Hapus
                        </button>
                    </div>
                </li>
            </ul>
        </div>

        <!-- Modal form kamar -->
        <Modal
            v-model="modal.open"
            :title="modal.editing ? `Edit Kamar ${modal.editing.room_number}` : 'Tambah Kamar Baru'"
            :description="modal.editing ? 'Perbarui informasi kamar, fasilitas, atau statusnya.' : 'Kamar baru akan langsung berstatus kosong dan siap diatur harganya.'"
            max-width="2xl"
        >
            <form id="room-form" class="space-y-5" @submit.prevent="submit">
                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="room_number" class="form-label">Nomor kamar <span class="text-rose-500">*</span></label>
                        <input
                            id="room_number"
                            v-model="form.room_number"
                            type="text"
                            maxlength="20"
                            required
                            placeholder="Contoh: A-01 atau B-06"
                            class="form-input"
                            :class="{ 'form-input-error': form.errors.room_number }"
                        />
                        <p v-if="form.errors.room_number" class="form-error">{{ form.errors.room_number }}</p>
                    </div>

                    <div>
                        <label for="floor" class="form-label">Lantai <span class="font-normal text-slate-400">(opsional)</span></label>
                        <input
                            id="floor"
                            v-model="form.floor"
                            type="text"
                            maxlength="20"
                            placeholder="Contoh: 1 atau 2"
                            class="form-input"
                            :class="{ 'form-input-error': form.errors.floor }"
                        />
                        <p v-if="form.errors.floor" class="form-error">{{ form.errors.floor }}</p>
                    </div>
                </div>

                <div>
                    <label for="facilities" class="form-label">Fasilitas <span class="font-normal text-slate-400">(opsional)</span></label>
                    <input
                        id="facilities"
                        v-model="form.facilities"
                        type="text"
                        placeholder="Kasur, Lemari, AC, Kamar Mandi Dalam"
                        class="form-input"
                        :class="{ 'form-input-error': form.errors.facilities }"
                    />
                    <p class="form-hint">Pisahkan setiap fasilitas dengan koma. Maksimal 20 item.</p>
                    <p v-if="form.errors.facilities" class="form-error">{{ form.errors.facilities }}</p>
                    <p v-if="form.errors['facilities.0']" class="form-error">{{ form.errors['facilities.0'] }}</p>
                </div>

                <div>
                    <label for="description" class="form-label">Deskripsi <span class="font-normal text-slate-400">(opsional)</span></label>
                    <textarea
                        id="description"
                        v-model="form.description"
                        rows="3"
                        maxlength="1000"
                        placeholder="Deskripsi singkat kondisi kamar, orientasi, atau keunggulannya."
                        class="form-input resize-none"
                        :class="{ 'form-input-error': form.errors.description }"
                    ></textarea>
                    <p v-if="form.errors.description" class="form-error">{{ form.errors.description }}</p>
                </div>

                <div v-if="modal.editing">
                    <label for="status" class="form-label">Status kamar <span class="text-rose-500">*</span></label>
                    <select
                        id="status"
                        v-model="form.status"
                        class="form-input"
                        :class="{ 'form-input-error': form.errors.status }"
                    >
                        <option value="kosong">Kosong</option>
                        <option value="terisi" :disabled="!modal.editing.tenant && modal.editing.status !== 'terisi'">Terisi</option>
                    </select>
                    <p v-if="form.errors.status" class="form-error">{{ form.errors.status }}</p>
                    <div v-if="statusHint" class="mt-2.5 flex items-start gap-2 rounded-xl bg-amber-50 p-3 text-xs leading-relaxed text-amber-800">
                        <Info class="mt-0.5 h-4 w-4 shrink-0" />
                        <span>{{ statusHint }}</span>
                    </div>
                </div>

                <div v-else class="flex items-start gap-2 rounded-xl bg-slate-50 p-3 text-xs leading-relaxed text-slate-500">
                    <Info class="mt-0.5 h-4 w-4 shrink-0" />
                    <span>Status <span class="font-semibold text-slate-700">terisi</span> diberikan otomatis saat Anda menyetujui pembayaran penyewa.</span>
                </div>
            </form>

            <template #footer>
                <button type="button" class="btn-secondary" :disabled="form.processing" @click="modal.open = false">Batal</button>
                <button type="submit" form="room-form" class="btn-primary" :disabled="form.processing">
                    <Loader2 v-if="form.processing" class="h-4 w-4 animate-spin" />
                    <Save v-else class="h-4 w-4" />
                    {{ modal.editing ? 'Simpan perubahan' : 'Tambah kamar' }}
                </button>
            </template>
        </Modal>

        <!-- Konfirmasi hapus / kosongkan -->
        <ConfirmDialog
            v-model="confirm.open"
            :title="confirm.type === 'delete' ? 'Hapus kamar?' : 'Kosongkan kamar?'"
            :message="confirmMessage()"
            :confirm-label="confirm.type === 'delete' ? 'Ya, hapus kamar' : 'Ya, kosongkan kamar'"
            :processing="confirm.processing"
            @confirm="runConfirm"
        />
    </AuthenticatedLayout>
</template>
