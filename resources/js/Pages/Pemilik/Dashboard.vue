<script setup>
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import {
    AlarmClock,
    ArrowRight,
    BedDouble,
    Building2,
    CheckCircle2,
    DoorOpen,
    Phone,
    ReceiptText,
} from 'lucide-vue-next';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/Ui/PageHeader.vue';
import StatCard from '@/Components/Ui/StatCard.vue';
import EmptyState from '@/Components/Ui/EmptyState.vue';
import RoomGridCard from '@/Components/RoomGridCard.vue';
import DueBadge from '@/Components/DueBadge.vue';
import { formatDate, formatDateTime, formatRupiah } from '@/lib/format';

const props = defineProps({
    stats: { type: Object, required: true },
    rooms: { type: Array, default: () => [] },
    dueRooms: { type: Array, default: () => [] },
    pendingTransactions: { type: Array, default: () => [] },
});

const todayLabel = computed(() =>
    new Intl.DateTimeFormat('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }).format(new Date()),
);

const occupancyRate = computed(() => {
    if (!props.stats.total_rooms) return 0;
    return Math.round((props.stats.occupied_rooms / props.stats.total_rooms) * 100);
});

function waLink(phone) {
    const digits = String(phone ?? '').replace(/\D/g, '').replace(/^0/, '62');
    return `https://wa.me/${digits}`;
}
</script>

<template>
    <Head title="Dashboard Pemilik" />

    <AuthenticatedLayout title="Dashboard Pemilik">
        <PageHeader
            title="Dashboard"
            :description="`Ringkasan kondisi kontrakan per ${todayLabel}. Pantau kamar, pembayaran, dan jatuh tempo dalam satu tampilan.`"
        >
            <template #actions>
                <Link href="/pemilik/transaksi?status=pending" class="btn-secondary">
                    <ReceiptText class="h-4 w-4" />
                    Verifikasi Pembayaran
                    <span
                        v-if="stats.pending_transactions"
                        class="ml-0.5 inline-flex min-w-[20px] items-center justify-center rounded-full bg-amber-400 px-1.5 py-0.5 text-[11px] font-extrabold text-slate-950"
                    >
                        {{ stats.pending_transactions }}
                    </span>
                </Link>
            </template>
        </PageHeader>

        <!-- Kartu ringkasan -->
        <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-5" aria-label="Ringkasan">
            <StatCard
                label="Total Kamar"
                :value="stats.total_rooms"
                :hint="`${stats.mapped_tenants} penyewa sudah ter-mapping`"
                :icon="Building2"
                tone="slate"
                href="/pemilik/kamar"
            />
            <StatCard
                label="Kamar Terisi"
                :value="stats.occupied_rooms"
                :hint="`Tingkat hunian ${occupancyRate}%`"
                :icon="BedDouble"
                tone="emerald"
                href="/pemilik/kamar"
            />
            <StatCard
                label="Kamar Kosong"
                :value="stats.available_rooms"
                hint="Siap ditawarkan ke penyewa baru"
                :icon="DoorOpen"
                tone="indigo"
                href="/pemilik/kamar"
            />
            <StatCard
                label="Menunggu Verifikasi"
                :value="stats.pending_transactions"
                hint="Bukti transfer perlu diperiksa"
                :icon="ReceiptText"
                tone="amber"
                href="/pemilik/transaksi?status=pending"
            />
            <StatCard
                label="Jatuh Tempo H-7"
                :value="stats.due_soon"
                :hint="stats.overdue ? `${stats.overdue} kamar sudah lewat jatuh tempo` : 'Tidak ada yang lewat jatuh tempo'"
                :icon="AlarmClock"
                :tone="stats.overdue ? 'rose' : 'amber'"
                href="/pemilik/jatuh-tempo"
            />
        </section>

        <!-- Peringatan jatuh tempo -->
        <section v-if="dueRooms.length" class="card mt-6 overflow-hidden border-amber-200/80">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-amber-100 bg-amber-50/70 px-5 py-4">
                <div class="flex items-center gap-3">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-amber-100 text-amber-700">
                        <AlarmClock class="h-5 w-5" />
                    </span>
                    <div>
                        <h2 class="text-base font-bold text-slate-900">Perlu perhatian: jatuh tempo</h2>
                        <p class="text-sm text-slate-600">
                            {{ stats.due_soon }} kamar jatuh tempo dalam 7 hari ke depan<span v-if="stats.overdue">, {{ stats.overdue }} sudah lewat jatuh tempo</span>.
                        </p>
                    </div>
                </div>
                <Link href="/pemilik/jatuh-tempo" class="btn-secondary btn-sm">
                    Lihat semua
                    <ArrowRight class="h-3.5 w-3.5" />
                </Link>
            </div>

            <ul class="divide-y divide-slate-100">
                <li
                    v-for="room in dueRooms"
                    :key="room.id"
                    class="flex flex-col gap-3 px-5 py-3.5 sm:flex-row sm:items-center sm:justify-between"
                >
                    <div class="flex min-w-0 items-center gap-3">
                        <span
                            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl text-sm font-extrabold"
                            :class="
                                room.tenancy.due_state === 'terlambat'
                                    ? 'bg-rose-50 text-rose-600'
                                    : 'bg-amber-50 text-amber-700'
                            "
                        >
                            {{ room.room_number }}
                        </span>
                        <div class="min-w-0">
                            <p class="truncate text-sm font-bold text-slate-800">{{ room.tenant?.name ?? 'Tanpa penyewa' }}</p>
                            <p class="text-xs text-slate-500">
                                Jatuh tempo {{ formatDate(room.tenancy.period_end_date) }} · {{ room.tenancy.period_name }}
                            </p>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <DueBadge :tenancy="room.tenancy" />
                        <a
                            v-if="room.tenant?.phone"
                            :href="waLink(room.tenant.phone)"
                            target="_blank"
                            rel="noopener"
                            class="btn-secondary btn-sm"
                        >
                            <Phone class="h-3.5 w-3.5" />
                            Hubungi
                        </a>
                    </div>
                </li>
            </ul>
        </section>

        <!-- Pembayaran menunggu verifikasi -->
        <section class="card mt-6 overflow-hidden">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Pembayaran Menunggu Verifikasi</h2>
                    <p class="mt-0.5 text-sm text-slate-500">5 pengajuan terbaru yang perlu Anda periksa.</p>
                </div>
                <Link href="/pemilik/transaksi" class="text-sm font-bold text-emerald-700 transition hover:text-emerald-800">
                    Semua transaksi →
                </Link>
            </div>

            <EmptyState
                v-if="!pendingTransactions.length"
                :icon="CheckCircle2"
                title="Tidak ada pembayaran yang menunggu"
                description="Semua pengajuan pembayaran dari penyewa sudah diverifikasi. Kerja bagus!"
            />

            <ul v-else class="divide-y divide-slate-100">
                <li
                    v-for="transaction in pendingTransactions"
                    :key="transaction.id"
                    class="flex flex-col gap-3 px-5 py-4 sm:flex-row sm:items-center sm:justify-between"
                >
                    <div class="flex min-w-0 items-start gap-3">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-600">
                            <ReceiptText class="h-5 w-5" />
                        </span>
                        <div class="min-w-0">
                            <p class="truncate text-sm font-bold text-slate-800">
                                {{ transaction.user?.name ?? '-' }}
                                <span class="font-medium text-slate-400">· Kamar {{ transaction.room?.room_number ?? '-' }}</span>
                            </p>
                            <p class="mt-0.5 truncate text-xs text-slate-500">
                                {{ transaction.rental_period?.name }} · {{ formatRupiah(transaction.amount) }} · dikirim {{ formatDateTime(transaction.created_at) }}
                            </p>
                        </div>
                    </div>
                    <div class="flex shrink-0 items-center gap-2 pl-[52px] sm:pl-0">
                        <span class="font-mono text-xs text-slate-400">{{ transaction.invoice_number }}</span>
                        <Link href="/pemilik/transaksi?status=pending" class="btn-primary btn-sm">Periksa</Link>
                    </div>
                </li>
            </ul>
        </section>

        <!-- Grid kamar -->
        <section class="mt-8">
            <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h2 class="text-lg font-extrabold tracking-tight text-slate-900">Status Seluruh Kamar</h2>
                    <p class="mt-0.5 text-sm text-slate-500">
                        {{ stats.occupied_rooms }} terisi · {{ stats.available_rooms }} kosong dari {{ stats.total_rooms }} kamar
                    </p>
                </div>
                <Link href="/pemilik/kamar" class="btn-secondary btn-sm">
                    Kelola kamar
                    <ArrowRight class="h-3.5 w-3.5" />
                </Link>
            </div>

            <div v-if="rooms.length" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                <RoomGridCard v-for="room in rooms" :key="room.id" :room="room" />
            </div>
            <div v-else class="card">
                <EmptyState
                    :icon="Building2"
                    title="Belum ada kamar"
                    description="Tambahkan kamar pertama Anda melalui menu Master Kamar."
                >
                    <Link href="/pemilik/kamar" class="btn-primary">Tambah kamar</Link>
                </EmptyState>
            </div>
        </section>
    </AuthenticatedLayout>
</template>
