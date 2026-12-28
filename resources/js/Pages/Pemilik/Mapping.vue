<script setup>
import { computed, reactive } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import {
    BedDouble,
    Clock3,
    DoorOpen,
    Info,
    Loader2,
    Mail,
    Phone,
    UserPlus,
    Users,
    UserRound,
    UserRoundX,
    Wallet,
} from 'lucide-vue-next';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/Ui/PageHeader.vue';
import StatCard from '@/Components/Ui/StatCard.vue';
import Modal from '@/Components/Ui/Modal.vue';
import ConfirmDialog from '@/Components/Ui/ConfirmDialog.vue';
import EmptyState from '@/Components/Ui/EmptyState.vue';
import DueBadge from '@/Components/DueBadge.vue';
import { formatDate, formatRupiah, initials } from '@/lib/format';

const props = defineProps({
    tenants: { type: Array, default: () => [] },
    availableRooms: { type: Array, default: () => [] },
});

const summary = computed(() => ({
    total: props.tenants.length,
    mapped: props.tenants.filter((tenant) => tenant.room).length,
    unmapped: props.tenants.filter((tenant) => !tenant.room).length,
}));

const assign = reactive({ open: false, tenant: null });
const assignForm = useForm({ user_id: '', room_id: '' });

const selectedRoom = computed(() =>
    props.availableRooms.find((room) => room.id === assignForm.room_id) ?? null,
);

function openAssign(tenant) {
    assign.tenant = tenant;
    assignForm.clearErrors();
    assignForm.user_id = tenant.id;
    assignForm.room_id = props.availableRooms[0]?.id ?? '';
    assign.open = true;
}

function submitAssign() {
    assignForm.post('/pemilik/mapping', {
        preserveScroll: true,
        onSuccess: () => {
            assign.open = false;
            assignForm.reset('room_id');
        },
    });
}

const unassign = reactive({ open: false, tenant: null, processing: false });

function askUnassign(tenant) {
    unassign.tenant = tenant;
    unassign.open = true;
}

function confirmUnassign() {
    if (!unassign.tenant) return;

    unassign.processing = true;
    router.delete(`/pemilik/mapping/${unassign.tenant.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            unassign.open = false;
        },
        onFinish: () => {
            unassign.processing = false;
        },
    });
}

function unassignMessage() {
    const tenant = unassign.tenant;
    if (!tenant?.room) return '';

    const extra = tenant.room.status === 'terisi'
        ? ` Kamar ${tenant.room.room_number} akan berubah menjadi kosong.`
        : '';

    return `Lepas mapping ${tenant.name} dari kamar ${tenant.room.room_number}? Penyewa tidak lagi terhubung ke kamar ini dan tidak bisa mengirim pembayaran baru. Riwayat transaksi tetap tersimpan.${extra}`;
}
</script>

<template>
    <Head title="Mapping Penyewa" />

    <AuthenticatedLayout title="Mapping Penyewa">
        <PageHeader
            title="Mapping Penyewa ke Kamar"
            description="Hubungkan akun penyewa dengan kamar yang ditempatinya. Satu kamar hanya untuk satu penyewa, dan penyewa hanya bisa menempati satu kamar."
        />

        <!-- Ringkasan -->
        <section class="grid gap-4 sm:grid-cols-3">
            <StatCard label="Total Penyewa" :value="summary.total" hint="Akun dengan role penyewa" :icon="Users" tone="slate" />
            <StatCard label="Sudah Ter-mapping" :value="summary.mapped" hint="Penyewa yang menempati kamar" :icon="UserRound" tone="emerald" />
            <StatCard label="Belum Punya Kamar" :value="summary.unmapped" hint="Menunggu di-mapping pemilik" :icon="UserRoundX" tone="amber" />
        </section>

        <!-- Info aturan -->
        <div class="mt-6 flex flex-col gap-3 rounded-2xl border border-sky-200/70 bg-sky-50/70 p-4 text-sm leading-relaxed text-sky-900 sm:flex-row">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-sky-100 text-sky-700">
                <Info class="h-5 w-5" />
            </span>
            <div class="space-y-1">
                <p>
                    <span class="font-bold">Hanya kamar berstatus kosong</span> yang bisa dipilih saat mapping. Setelah ter-mapping, penyewa dapat
                    mengirim pembayaran; kamar otomatis berstatus <span class="font-semibold">terisi</span> begitu pembayaran pertama disetujui.
                </p>
                <p>
                    Melepas mapping akan mengosongkan kamar bila sedang terisi. Jika penyewa sudah punya pembayaran yang menunggu verifikasi, sebaiknya
                    proses pembayaran tersebut terlebih dahulu.
                </p>
            </div>
        </div>

        <!-- Daftar penyewa -->
        <div class="card mt-6 overflow-hidden">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Daftar Penyewa</h2>
                    <p class="mt-0.5 text-sm text-slate-500">{{ summary.total }} akun penyewa terdaftar.</p>
                </div>
            </div>

            <EmptyState
                v-if="!tenants.length"
                :icon="Users"
                title="Belum ada akun penyewa"
                description="Penyewa dapat mendaftar sendiri melalui halaman pendaftaran, lalu akun mereka akan muncul di sini untuk di-mapping."
            />

            <!-- Tabel (desktop) -->
            <div v-if="tenants.length" class="hidden overflow-x-auto md:block">
                <table class="min-w-full divide-y divide-slate-100 text-sm">
                    <thead class="bg-slate-50/80 text-left text-xs font-bold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Penyewa</th>
                            <th class="px-4 py-3">Kontak</th>
                            <th class="px-4 py-3">Kamar</th>
                            <th class="px-4 py-3">Masa Sewa</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="tenant in tenants" :key="tenant.id" class="transition hover:bg-slate-50/60">
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-3">
                                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-xs font-extrabold text-slate-600">
                                        {{ initials(tenant.name) }}
                                    </span>
                                    <div class="min-w-0">
                                        <p class="truncate font-semibold text-slate-900">{{ tenant.name }}</p>
                                        <p class="flex items-center gap-1 truncate text-xs text-slate-500">
                                            <Mail class="h-3 w-3 shrink-0" /> {{ tenant.email }}
                                        </p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-4">
                                <p v-if="tenant.phone" class="flex items-center gap-1.5 whitespace-nowrap text-slate-700">
                                    <Phone class="h-3.5 w-3.5 text-slate-400" /> {{ tenant.phone }}
                                </p>
                                <span v-else class="text-xs text-slate-400">Belum diisi</span>
                            </td>
                            <td class="px-4 py-4">
                                <template v-if="tenant.room">
                                    <div class="flex items-center gap-2">
                                        <span class="flex h-8 min-w-8 items-center justify-center rounded-lg bg-emerald-50 px-2 text-xs font-extrabold text-emerald-700">
                                            {{ tenant.room.room_number }}
                                        </span>
                                        <span
                                            class="badge"
                                            :class="
                                                tenant.room.status === 'terisi'
                                                    ? 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20'
                                                    : 'bg-slate-100 text-slate-600 ring-1 ring-inset ring-slate-500/10'
                                            "
                                        >
                                            {{ tenant.room.status === 'terisi' ? 'Terisi' : 'Kosong' }}
                                        </span>
                                    </div>
                                    <p class="mt-1 text-xs text-slate-500">Lantai {{ tenant.room.floor ?? '-' }}</p>
                                </template>
                                <span
                                    v-else
                                    class="badge bg-amber-50 text-amber-800 ring-1 ring-inset ring-amber-600/25"
                                >
                                    <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                                    Belum ada kamar
                                </span>
                            </td>
                            <td class="px-4 py-4">
                                <template v-if="tenant.tenancy?.due_state">
                                    <DueBadge :tenancy="{ ...tenant.tenancy, days_overdue: tenant.tenancy.days_remaining < 0 ? Math.abs(tenant.tenancy.days_remaining) : 0 }" />
                                    <p class="mt-1 text-xs text-slate-500">Jatuh tempo {{ formatDate(tenant.tenancy.due_date) }}</p>
                                </template>
                                <span v-else-if="tenant.room" class="text-xs text-slate-500">Menunggu pembayaran pertama</span>
                                <span v-else class="text-xs text-slate-400">–</span>
                                <p v-if="tenant.has_pending_payment" class="mt-1.5 inline-flex items-center gap-1 rounded-full bg-amber-50 px-2 py-0.5 text-[11px] font-semibold text-amber-700">
                                    <Clock3 class="h-3 w-3" /> Ada pembayaran menunggu
                                </p>
                            </td>
                            <td class="px-5 py-4">
                                <div class="flex justify-end gap-1.5">
                                    <button
                                        v-if="!tenant.room"
                                        type="button"
                                        class="btn-primary btn-sm"
                                        :disabled="!availableRooms.length"
                                        :title="!availableRooms.length ? 'Tidak ada kamar kosong yang tersedia' : ''"
                                        @click="openAssign(tenant)"
                                    >
                                        <UserPlus class="h-3.5 w-3.5" />
                                        Mapping ke Kamar
                                    </button>
                                    <button
                                        v-else
                                        type="button"
                                        class="btn btn-sm border border-rose-200 bg-white text-rose-600 hover:bg-rose-50 focus-visible:ring-rose-500"
                                        @click="askUnassign(tenant)"
                                    >
                                        <UserRoundX class="h-3.5 w-3.5" />
                                        Lepas Mapping
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Kartu (mobile) -->
            <ul v-if="tenants.length" class="divide-y divide-slate-100 md:hidden">
                <li v-for="tenant in tenants" :key="tenant.id" class="space-y-3 p-4">
                    <div class="flex items-start gap-3">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-xs font-extrabold text-slate-600">
                            {{ initials(tenant.name) }}
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-bold text-slate-900">{{ tenant.name }}</p>
                            <p class="truncate text-xs text-slate-500">{{ tenant.email }}</p>
                            <p v-if="tenant.phone" class="text-xs text-slate-500">{{ tenant.phone }}</p>
                        </div>
                    </div>

                    <div class="rounded-xl bg-slate-50 p-3 text-sm">
                        <template v-if="tenant.room">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-extrabold text-slate-900">Kamar {{ tenant.room.room_number }}</span>
                                <span
                                    class="badge"
                                    :class="
                                        tenant.room.status === 'terisi'
                                            ? 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20'
                                            : 'bg-slate-200 text-slate-600'
                                    "
                                >
                                    {{ tenant.room.status === 'terisi' ? 'Terisi' : 'Kosong' }}
                                </span>
                            </div>
                            <div v-if="tenant.tenancy?.due_state" class="mt-2 flex flex-wrap items-center gap-2">
                                <DueBadge :tenancy="{ ...tenant.tenancy, days_overdue: tenant.tenancy.days_remaining < 0 ? Math.abs(tenant.tenancy.days_remaining) : 0 }" />
                                <span class="text-xs text-slate-500">s.d. {{ formatDate(tenant.tenancy.due_date) }}</span>
                            </div>
                            <p v-else class="mt-1.5 text-xs text-slate-500">Menunggu pembayaran pertama disetujui.</p>
                        </template>
                        <span v-else class="text-xs font-semibold text-amber-700">Belum ter-mapping ke kamar mana pun.</span>
                        <p v-if="tenant.has_pending_payment" class="mt-2 inline-flex items-center gap-1 rounded-full bg-amber-50 px-2 py-0.5 text-[11px] font-semibold text-amber-700">
                            <Clock3 class="h-3 w-3" /> Ada pembayaran menunggu verifikasi
                        </p>
                    </div>

                    <button
                        v-if="!tenant.room"
                        type="button"
                        class="btn-primary btn-sm"
                        :disabled="!availableRooms.length"
                        @click="openAssign(tenant)"
                    >
                        <UserPlus class="h-3.5 w-3.5" />
                        Mapping ke Kamar
                    </button>
                    <button
                        v-else
                        type="button"
                        class="btn btn-sm border border-rose-200 bg-white text-rose-600 hover:bg-rose-50"
                        @click="askUnassign(tenant)"
                    >
                        <UserRoundX class="h-3.5 w-3.5" />
                        Lepas Mapping
                    </button>
                </li>
            </ul>
        </div>

        <!-- Modal mapping -->
        <Modal
            v-model="assign.open"
            title="Mapping Penyewa ke Kamar"
            :description="assign.tenant ? `Pilih kamar kosong untuk ${assign.tenant.name}.` : ''"
            max-width="xl"
        >
            <form id="assign-form" class="space-y-5" @submit.prevent="submitAssign">
                <div class="flex items-center gap-3 rounded-2xl bg-slate-50 p-4">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-white text-sm font-extrabold text-slate-700 ring-1 ring-slate-200">
                        {{ initials(assign.tenant?.name ?? '') }}
                    </span>
                    <div class="min-w-0">
                        <p class="truncate font-bold text-slate-900">{{ assign.tenant?.name }}</p>
                        <p class="truncate text-xs text-slate-500">{{ assign.tenant?.email }}</p>
                    </div>
                </div>

                <div v-if="!availableRooms.length" class="flex items-start gap-3 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm leading-relaxed text-amber-800">
                    <DoorOpen class="mt-0.5 h-5 w-5 shrink-0" />
                    <p>
                        Tidak ada kamar kosong yang bisa dipilih. Tambahkan kamar baru di menu <span class="font-bold">Master Kamar</span> atau
                        kosongkan kamar yang sudah tidak ditempati terlebih dahulu.
                    </p>
                </div>

                <template v-else>
                    <div>
                        <label for="assign_room" class="form-label">Kamar tujuan <span class="text-rose-500">*</span></label>
                        <select
                            id="assign_room"
                            v-model="assignForm.room_id"
                            class="form-input"
                            :class="{ 'form-input-error': assignForm.errors.room_id }"
                            required
                        >
                            <option value="" disabled>Pilih kamar kosong</option>
                            <option v-for="room in availableRooms" :key="room.id" :value="room.id">
                                Kamar {{ room.room_number }} · Lantai {{ room.floor ?? '-' }}
                            </option>
                        </select>
                        <p v-if="assignForm.errors.room_id" class="form-error">{{ assignForm.errors.room_id }}</p>
                        <p v-if="assignForm.errors.user_id" class="form-error">{{ assignForm.errors.user_id }}</p>
                    </div>

                    <!-- Ringkasan kamar terpilih -->
                    <div v-if="selectedRoom" class="rounded-2xl border border-slate-200 p-4">
                        <div class="flex items-center justify-between gap-3">
                            <div class="flex items-center gap-2.5">
                                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                                    <BedDouble class="h-5 w-5" />
                                </span>
                                <div>
                                    <p class="font-extrabold text-slate-900">Kamar {{ selectedRoom.room_number }}</p>
                                    <p class="text-xs text-slate-500">Lantai {{ selectedRoom.floor ?? '-' }}</p>
                                </div>
                            </div>
                            <span class="badge bg-slate-100 text-slate-600 ring-1 ring-inset ring-slate-500/10">
                                <span class="h-1.5 w-1.5 rounded-full bg-slate-400"></span>
                                Kosong
                            </span>
                        </div>

                        <div class="mt-4">
                            <p class="mb-2 flex items-center gap-1.5 text-xs font-bold uppercase tracking-wider text-slate-500">
                                <Wallet class="h-3.5 w-3.5" /> Harga sewa kamar ini
                            </p>
                            <div v-if="selectedRoom.prices?.length" class="grid gap-2 sm:grid-cols-2">
                                <div
                                    v-for="price in selectedRoom.prices"
                                    :key="price.room_price_id"
                                    class="flex items-center justify-between gap-2 rounded-xl bg-slate-50 px-3 py-2 text-sm"
                                >
                                    <span class="text-slate-600">{{ price.period_name }}</span>
                                    <span class="font-bold text-slate-900">{{ formatRupiah(price.price) }}</span>
                                </div>
                            </div>
                            <p v-else class="rounded-xl bg-amber-50 px-3 py-2 text-xs text-amber-800">
                                Harga kamar ini belum diatur. Penyewa belum bisa mengirim pembayaran sampai Anda mengisi harga di menu Harga Sewa.
                            </p>
                            <p v-if="!selectedRoom.prices?.length" class="mt-1.5 text-xs text-slate-500">
                                Anda tetap bisa melakukan mapping sekarang, lalu melengkapi harga nanti.
                            </p>
                        </div>
                    </div>

                    <div class="flex items-start gap-2.5 rounded-xl bg-slate-50 p-3 text-xs leading-relaxed text-slate-500">
                        <Info class="mt-0.5 h-4 w-4 shrink-0" />
                        <span>
                            Setelah mapping, <span class="font-semibold text-slate-700">{{ assign.tenant?.name }}</span> dapat memilih periode sewa dan
                            mengunggah bukti transfer. Kamar tetap berstatus kosong sampai pembayaran pertamanya Anda setujui.
                        </span>
                    </div>
                </template>
            </form>

            <template #footer>
                <button type="button" class="btn-secondary" :disabled="assignForm.processing" @click="assign.open = false">
                    Batal
                </button>
                <button
                    type="submit"
                    form="assign-form"
                    class="btn-primary"
                    :disabled="assignForm.processing || !availableRooms.length"
                >
                    <Loader2 v-if="assignForm.processing" class="h-4 w-4 animate-spin" />
                    <UserPlus v-else class="h-4 w-4" />
                    Mapping sekarang
                </button>
            </template>
        </Modal>

        <!-- Konfirmasi lepas mapping -->
        <ConfirmDialog
            v-model="unassign.open"
            title="Lepas mapping penyewa?"
            :message="unassignMessage()"
            confirm-label="Ya, lepas mapping"
            :processing="unassign.processing"
            @confirm="confirmUnassign"
        />
    </AuthenticatedLayout>
</template>
