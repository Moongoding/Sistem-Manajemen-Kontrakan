<script setup>
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import {
    AlarmClock,
    BadgeAlert,
    CalendarClock,
    CheckCircle2,
    History,
    Info,
    Phone,
    TimerReset,
    Users,
} from 'lucide-vue-next';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/Ui/PageHeader.vue';
import StatCard from '@/Components/Ui/StatCard.vue';
import EmptyState from '@/Components/Ui/EmptyState.vue';
import DueBadge from '@/Components/DueBadge.vue';
import { formatDate, formatDateTime, formatRupiah } from '@/lib/format';

const props = defineProps({
    overdue: { type: Array, default: () => [] },
    dueSoon: { type: Array, default: () => [] },
    autoReleaseCandidates: { type: Array, default: () => [] },
    gracePeriodDays: { type: Number, default: 14 },
    dueSoonDays: { type: Number, default: 7 },
});

const candidateIds = computed(() => new Set(props.autoReleaseCandidates.map((room) => room.id)));

function waLink(phone) {
    const digits = String(phone ?? '').replace(/\D/g, '').replace(/^0/, '62');
    return `https://wa.me/${digits}`;
}
</script>

<template>
    <Head title="Jatuh Tempo" />

    <AuthenticatedLayout title="Jatuh Tempo">
        <PageHeader
            title="Peringatan Jatuh Tempo"
            :description="`Pantau penyewa yang akan jatuh tempo dalam ${dueSoonDays} hari ke depan dan yang sudah melewati jatuh tempo. Kamar yang telat lebih dari ${gracePeriodDays} hari tanpa pembayaran disetujui menjadi kandidat auto-release.`"
        />

        <!-- Ringkasan -->
        <section class="grid gap-4 sm:grid-cols-3">
            <StatCard
                label="Lewat Jatuh Tempo"
                :value="overdue.length"
                hint="Perlu segera ditagih atau ditindaklanjuti"
                :icon="BadgeAlert"
                tone="rose"
            />
            <StatCard
                label="Jatuh Tempo ≤ 7 Hari"
                :value="dueSoon.length"
                hint="Ingatkan penyewa untuk memperpanjang"
                :icon="AlarmClock"
                tone="amber"
            />
            <StatCard
                label="Kandidat Auto-Release"
                :value="autoReleaseCandidates.length"
                :hint="`Telat lebih dari ${gracePeriodDays} hari tanpa pembayaran disetujui`"
                :icon="TimerReset"
                tone="slate"
                href="/pemilik/log-auto-release"
            />
        </section>

        <!-- Info aturan -->
        <div class="mt-6 flex flex-col gap-3 rounded-2xl border border-sky-200/70 bg-sky-50/70 p-5 text-sm leading-relaxed text-sky-900 sm:flex-row">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-sky-100 text-sky-700">
                <Info class="h-5 w-5" />
            </span>
            <div class="space-y-1.5">
                <p>
                    <span class="font-bold">Alert H-7:</span> penyewa dengan jatuh tempo dalam {{ dueSoonDays }} hari ke depan ditandai kuning.
                    Yang sudah melewati tanggal jatuh tempo ditandai merah.
                </p>
                <p>
                    <span class="font-bold">Auto-release {{ gracePeriodDays }} hari:</span>
                    kamar yang lewat jatuh tempo lebih dari {{ gracePeriodDays }} hari (H+{{ gracePeriodDays + 1 }}) tanpa pembayaran
                    <span class="font-semibold">approved</span> akan otomatis dikosongkan dan penyewanya dilepas oleh
                    <code class="rounded bg-white/70 px-1.5 py-0.5 text-xs font-semibold">php artisan rooms:auto-release</code>
                    yang dijadwalkan berjalan setiap hari. Riwayatnya tersimpan di menu Log Auto-Release.
                </p>
            </div>
        </div>

        <!-- Lewat jatuh tempo -->
        <section class="card mt-6 overflow-hidden">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Lewat Jatuh Tempo ({{ overdue.length }})</h2>
                    <p class="mt-0.5 text-sm text-slate-500">Masa sewa sudah berakhir namun belum ada perpanjangan yang disetujui.</p>
                </div>
            </div>

            <EmptyState
                v-if="!overdue.length"
                :icon="CheckCircle2"
                title="Tidak ada tunggakan"
                description="Semua kamar terisi masih dalam masa sewa aktif."
            />

            <ul v-else class="divide-y divide-slate-100">
                <li
                    v-for="room in overdue"
                    :key="room.id"
                    class="flex flex-col gap-4 px-5 py-4 lg:flex-row lg:items-center lg:justify-between"
                >
                    <div class="flex min-w-0 items-start gap-3">
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-rose-50 text-sm font-extrabold text-rose-600">
                            {{ room.room_number }}
                        </span>
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="font-bold text-slate-900">{{ room.tenant?.name ?? 'Tanpa penyewa' }}</p>
                                <DueBadge :tenancy="room.tenancy" />
                                <span
                                    v-if="candidateIds.has(room.id)"
                                    class="badge bg-slate-900 text-white"
                                >
                                    <TimerReset class="h-3 w-3" />
                                    Kandidat auto-release
                                </span>
                            </div>
                            <p class="mt-1 text-sm text-slate-500">
                                Jatuh tempo <span class="font-semibold text-slate-700">{{ formatDate(room.tenancy.period_end_date) }}</span>
                                · {{ room.tenancy.period_name }} · {{ formatRupiah(room.tenancy.amount) }}
                            </p>
                            <p class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-slate-500">
                                <span>
                                    Sisa masa tenggang:
                                    <span class="font-semibold" :class="room.tenancy.grace_days_left > 0 ? 'text-amber-700' : 'text-rose-600'">
                                        {{ room.tenancy.grace_days_left > 0 ? `${room.tenancy.grace_days_left} hari` : 'habis' }}
                                    </span>
                                </span>
                                <span v-if="room.tenancy.auto_release_on">
                                    · Akan dilepas otomatis pada <span class="font-semibold text-slate-700">{{ formatDate(room.tenancy.auto_release_on) }}</span>
                                </span>
                            </p>
                        </div>
                    </div>

                    <div class="flex shrink-0 flex-wrap items-center gap-2 pl-14 lg:pl-0">
                        <a
                            v-if="room.tenant?.phone"
                            :href="waLink(room.tenant.phone)"
                            target="_blank"
                            rel="noopener"
                            class="btn-secondary btn-sm"
                        >
                            <Phone class="h-3.5 w-3.5" />
                            Hubungi {{ room.tenant.phone }}
                        </a>
                        <Link href="/pemilik/transaksi" class="btn-secondary btn-sm">Cek pembayaran</Link>
                    </div>
                </li>
            </ul>
        </section>

        <!-- Jatuh tempo H-7 -->
        <section class="card mt-6 overflow-hidden">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Akan Jatuh Tempo dalam {{ dueSoonDays }} Hari ({{ dueSoon.length }})</h2>
                    <p class="mt-0.5 text-sm text-slate-500">Saatnya mengingatkan penyewa agar memperpanjang sebelum jatuh tempo.</p>
                </div>
            </div>

            <EmptyState
                v-if="!dueSoon.length"
                :icon="CalendarClock"
                title="Tidak ada jatuh tempo dalam waktu dekat"
                description="Tidak ada kamar yang jatuh tempo dalam 7 hari ke depan."
            />

            <ul v-else class="divide-y divide-slate-100">
                <li
                    v-for="room in dueSoon"
                    :key="room.id"
                    class="flex flex-col gap-4 px-5 py-4 sm:flex-row sm:items-center sm:justify-between"
                >
                    <div class="flex min-w-0 items-start gap-3">
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-sm font-extrabold text-amber-700">
                            {{ room.room_number }}
                        </span>
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="font-bold text-slate-900">{{ room.tenant?.name ?? 'Tanpa penyewa' }}</p>
                                <DueBadge :tenancy="room.tenancy" />
                                <span
                                    v-if="room.pending_transactions_count > 0"
                                    class="badge bg-sky-50 text-sky-700 ring-1 ring-inset ring-sky-600/20"
                                >
                                    Pembayaran menunggu verifikasi
                                </span>
                            </div>
                            <p class="mt-1 text-sm text-slate-500">
                                Jatuh tempo <span class="font-semibold text-slate-700">{{ formatDate(room.tenancy.period_end_date) }}</span>
                                · {{ room.tenancy.period_name }} · {{ formatRupiah(room.tenancy.amount) }}
                            </p>
                        </div>
                    </div>

                    <div class="flex shrink-0 flex-wrap items-center gap-2 pl-14 sm:pl-0">
                        <a
                            v-if="room.tenant?.phone"
                            :href="waLink(room.tenant.phone)"
                            target="_blank"
                            rel="noopener"
                            class="btn-secondary btn-sm"
                        >
                            <Phone class="h-3.5 w-3.5" />
                            Ingatkan via WhatsApp
                        </a>
                        <Link
                            v-if="room.pending_transactions_count > 0"
                            href="/pemilik/transaksi?status=pending"
                            class="btn-primary btn-sm"
                        >
                            Verifikasi
                        </Link>
                    </div>
                </li>
            </ul>
        </section>
    </AuthenticatedLayout>
</template>
