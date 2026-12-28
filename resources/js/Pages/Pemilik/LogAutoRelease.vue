<script setup>
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import {
    AlarmClock,
    CalendarX2,
    History,
    Info,
    Terminal,
    TimerReset,
} from 'lucide-vue-next';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/Ui/PageHeader.vue';
import Pagination from '@/Components/Ui/Pagination.vue';
import EmptyState from '@/Components/Ui/EmptyState.vue';
import { formatDate, formatDateTime } from '@/lib/format';

const props = defineProps({
    logs: { type: Object, required: true },
    gracePeriodDays: { type: Number, default: 14 },
    releaseThresholdDays: { type: Number, default: 15 },
});

const rows = computed(() => props.logs?.data ?? []);
const total = computed(() => props.logs?.total ?? rows.value.length);
</script>

<template>
    <Head title="Log Auto-Release" />

    <AuthenticatedLayout title="Log Auto-Release">
        <PageHeader
            title="Log Auto-Release"
            description="Catatan kamar yang dilepas otomatis oleh sistem karena masa sewa berakhir dan tidak ada pembayaran yang disetujui selama masa tenggang."
        >
            <template #actions>
                <Link href="/pemilik/jatuh-tempo" class="btn-secondary">
                    <AlarmClock class="h-4 w-4" />
                    Lihat Jatuh Tempo
                </Link>
            </template>
        </PageHeader>

        <!-- Penjelasan aturan & cara menjalankan -->
        <section class="grid gap-4 lg:grid-cols-[1.15fr,0.85fr]">
            <div class="flex flex-col gap-3 rounded-2xl border border-emerald-200/70 bg-emerald-50/60 p-5 text-sm leading-relaxed text-emerald-950 sm:flex-row">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-100 text-emerald-700">
                    <TimerReset class="h-5 w-5" />
                </span>
                <div class="space-y-1.5">
                    <p class="font-bold">Bagaimana auto-release bekerja?</p>
                    <p>
                        Kamar ditempati penyewa yang masa sewanya sudah berakhir. Sistem memberi masa tenggang
                        <span class="font-semibold">{{ gracePeriodDays }} hari</span> setelah tanggal jatuh tempo. Jika sampai akhir masa tenggang
                        tidak ada pembayaran berstatus <span class="font-semibold">approved</span>, maka pada
                        <span class="font-semibold">H+{{ releaseThresholdDays }}</span> kamar diubah menjadi kosong, penyewa dilepas dari kamar,
                        dan kejadiannya dicatat di halaman ini.
                    </p>
                    <p class="text-emerald-900/80">
                        Pembayaran yang masih <span class="font-semibold">pending</span> atau <span class="font-semibold">ditolak</span> tidak
                        menghentikan auto-release. Setujui pembayaran sebelum masa tenggang berakhir untuk mempertahankan penyewa di kamar.
                    </p>
                </div>
            </div>

            <div class="card p-5">
                <div class="flex items-start gap-3">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-900 text-emerald-300">
                        <Terminal class="h-5 w-5" />
                    </span>
                    <div class="min-w-0">
                        <p class="font-bold text-slate-900">Menjalankan manual</p>
                        <p class="mt-0.5 text-sm leading-relaxed text-slate-500">
                            Command dijadwalkan otomatis setiap hari pukul 00.10. Anda juga bisa menjalankannya kapan saja:
                        </p>
                    </div>
                </div>
                <div class="mt-4 space-y-2">
                    <code class="block overflow-x-auto rounded-xl bg-slate-950 px-3.5 py-2.5 font-mono text-xs text-emerald-300">
                        php artisan rooms:auto-release
                    </code>
                    <code class="block overflow-x-auto rounded-xl bg-slate-100 px-3.5 py-2.5 font-mono text-xs text-slate-600">
                        php artisan rooms:auto-release --dry-run
                    </code>
                    <p class="flex items-start gap-1.5 text-xs leading-relaxed text-slate-500">
                        <Info class="mt-0.5 h-3.5 w-3.5 shrink-0" />
                        <span><span class="font-semibold text-slate-700">--dry-run</span> hanya menampilkan kamar yang akan dilepas tanpa mengubah data.</span>
                    </p>
                </div>
            </div>
        </section>

        <!-- Statistik singkat -->
        <div class="mt-6 flex flex-wrap items-center gap-2 text-sm">
            <span class="inline-flex items-center gap-1.5 rounded-full bg-white px-3.5 py-1.5 font-semibold text-slate-600 ring-1 ring-slate-200">
                <History class="h-4 w-4 text-slate-400" />
                {{ total }} kamar pernah dilepas otomatis
            </span>
            <span class="inline-flex items-center gap-1.5 rounded-full bg-white px-3.5 py-1.5 font-semibold text-slate-600 ring-1 ring-slate-200">
                <CalendarX2 class="h-4 w-4 text-slate-400" />
                Masa tenggang {{ gracePeriodDays }} hari
            </span>
        </div>

        <!-- Daftar log -->
        <div class="card mt-4 overflow-hidden">
            <EmptyState
                v-if="!rows.length"
                :icon="History"
                title="Belum ada kamar yang dilepas otomatis"
                description="Selama semua penyewa memperpanjang atau masih dalam masa tenggang, log ini akan tetap kosong. Jalankan `php artisan rooms:auto-release` untuk memeriksa kamar yang sudah melewati masa tenggang."
            />

            <!-- Tabel (desktop) -->
            <div v-if="rows.length" class="hidden overflow-x-auto md:block">
                <table class="min-w-full divide-y divide-slate-100 text-sm">
                    <thead class="bg-slate-50/80 text-left text-xs font-bold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Kamar &amp; Penyewa</th>
                            <th class="px-4 py-3">Jatuh Tempo</th>
                            <th class="px-4 py-3">Keterlambatan</th>
                            <th class="px-4 py-3">Alasan</th>
                            <th class="px-5 py-3">Waktu Dilepas</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="log in rows" :key="log.id" class="align-top transition hover:bg-slate-50/60">
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-3">
                                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-900 text-xs font-extrabold text-white">
                                        {{ log.room_number }}
                                    </span>
                                    <div class="min-w-0">
                                        <p class="font-semibold text-slate-900">{{ log.tenant_name }}</p>
                                        <p class="text-xs text-slate-500">Penyewa yang dilepas</p>
                                    </div>
                                </div>
                            </td>
                            <td class="whitespace-nowrap px-4 py-4 text-slate-700">{{ formatDate(log.due_date) }}</td>
                            <td class="whitespace-nowrap px-4 py-4">
                                <span class="badge bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-600/20">
                                    <span class="h-1.5 w-1.5 rounded-full bg-rose-500"></span>
                                    {{ log.days_overdue }} hari lewat
                                </span>
                            </td>
                            <td class="max-w-[340px] px-4 py-4 text-xs leading-relaxed text-slate-600">{{ log.reason }}</td>
                            <td class="whitespace-nowrap px-5 py-4 text-slate-700">{{ formatDateTime(log.released_at) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Kartu (mobile) -->
            <ul v-if="rows.length" class="divide-y divide-slate-100 md:hidden">
                <li v-for="log in rows" :key="log.id" class="space-y-3 p-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-900 text-xs font-extrabold text-white">
                                {{ log.room_number }}
                            </span>
                            <div>
                                <p class="font-bold text-slate-900">{{ log.tenant_name }}</p>
                                <p class="text-xs text-slate-500">Dilepas {{ formatDateTime(log.released_at) }}</p>
                            </div>
                        </div>
                        <span class="badge shrink-0 bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-600/20">
                            {{ log.days_overdue }} hari
                        </span>
                    </div>
                    <p class="rounded-xl bg-slate-50 p-3 text-xs leading-relaxed text-slate-600">{{ log.reason }}</p>
                    <p class="text-xs text-slate-500">
                        Jatuh tempo: <span class="font-semibold text-slate-700">{{ formatDate(log.due_date) }}</span>
                    </p>
                </li>
            </ul>

            <Pagination v-if="rows.length" :paginator="logs" />
        </div>
    </AuthenticatedLayout>
</template>
