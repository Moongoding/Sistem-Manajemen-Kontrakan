<script setup>
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import {
    AlarmClock,
    ArrowRight,
    BedDouble,
    CalendarClock,
    CalendarDays,
    CheckCircle2,
    Clock3,
    DoorOpen,
    Info,
    ReceiptText,
    ShieldCheck,
    TimerReset,
    AlertTriangle,
    UserRoundX,
    Wallet,
} from 'lucide-vue-next';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/Ui/PageHeader.vue';
import DueBadge from '@/Components/DueBadge.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import RoomGridCard from '@/Components/RoomGridCard.vue';
import { formatDate, formatDateTime, formatRupiah, parseDate } from '@/lib/format';

const props = defineProps({
    room: { type: Object, default: null },
    latestTransaction: { type: Object, default: null },
    pendingTransaction: { type: Object, default: null },
    availableRooms: { type: Array, default: () => [] },
    gracePeriodDays: { type: Number, default: 14 },
});

const page = usePage();
const user = computed(() => page.props.auth.user);

const tenancy = computed(() => props.room?.tenancy ?? null);

const isOverdue = computed(() => tenancy.value?.due_state === 'terlambat');
const isDueSoon = computed(() => tenancy.value?.due_state === 'jatuh_tempo');

// Progres masa sewa dalam persen (0â€“100).
const periodProgress = computed(() => {
    if (!tenancy.value) return 0;

    const start = parseDate(tenancy.value.period_start_date)?.getTime();
    const end = parseDate(tenancy.value.period_end_date)?.getTime();
    if (!start || !end || end <= start) return 0;

    const now = Date.now();
    const percent = ((now - start) / (end - start + 24 * 60 * 60 * 1000)) * 100;

    return Math.min(100, Math.max(0, Math.round(percent)));
});

// Transaksi terakhir yang ditolak (jika ada dan belum ada pengajuan baru yang pending).
const rejectedLatest = computed(() => {
    if (props.pendingTransaction) return null;

    return props.latestTransaction?.status === 'rejected' ? props.latestTransaction : null;
});

const greeting = computed(() => {
    const hour = new Date().getHours();
    if (hour < 11) return 'Selamat pagi';
    if (hour < 15) return 'Selamat siang';
    if (hour < 19) return 'Selamat sore';
    return 'Selamat malam';
});

const sortedPrices = (prices) =>
    [...(prices ?? [])].sort((a, b) => a.duration_months - b.duration_months);
</script>

<template>
    <Head title="Dashboard Penyewa" />

    <AuthenticatedLayout title="Dashboard Penyewa">
        <PageHeader
            :title="`${greeting}, ${user.name.split(' ')[0]}`"
            description="Pantau status sewa kamar Anda, tanggal jatuh tempo, dan pembayaran dalam satu halaman."
        >
            <template #actions>
                <Link href="/penyewa/transaksi" class="btn-primary">
                    <Wallet class="h-4 w-4" />
                    {{ tenancy ? 'Bayar / Perpanjang Sewa' : 'Lihat Pembayaran' }}
                </Link>
            </template>
        </PageHeader>

        <!-- ============================================================
             Belum punya kamar
             ============================================================ -->
        <template v-if="!room">
            <section class="card overflow-hidden">
                <div class="flex flex-col gap-4 bg-gradient-to-br from-slate-900 via-slate-900 to-slate-800 p-6 text-white sm:flex-row sm:items-center sm:p-8">
                    <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-amber-400/15 text-amber-300">
                        <UserRoundX class="h-7 w-7" />
                    </span>
                    <div class="flex-1">
                        <h2 class="text-xl font-extrabold tracking-tight">Akun Anda belum terhubung ke kamar</h2>
                        <p class="mt-1.5 max-w-2xl text-sm leading-relaxed text-slate-300">
                            Pemilik belum melakukan mapping kamar untuk akun <span class="font-semibold text-white">{{ user.email }}</span>.
                            Silakan hubungi pemilik dan sebutkan email Anda agar segera di-mapping. Setelah ter-mapping, Anda dapat
                            memilih periode sewa dan mengunggah bukti transfer di menu Pembayaran.
                        </p>
                    </div>
                </div>
            </section>

            <!-- Kamar tersedia + harga -->
            <section class="mt-8">
                <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <h2 class="text-lg font-extrabold tracking-tight text-slate-900">Kamar yang Tersedia</h2>
                        <p class="mt-0.5 text-sm text-slate-500">
                            {{ availableRooms.length }} kamar kosong siap disewa. Harga di bawah adalah harga resmi per periode.
                        </p>
                    </div>
                </div>

                <div v-if="availableRooms.length" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    <article v-for="item in availableRooms" :key="item.id" class="card flex flex-col overflow-hidden">
                        <div class="flex items-start justify-between gap-3 p-5 pb-0">
                            <div class="flex items-center gap-3">
                                <span class="flex h-11 w-11 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-600">
                                    <BedDouble class="h-5 w-5" />
                                </span>
                                <div>
                                    <h3 class="text-lg font-extrabold text-slate-900">{{ item.room_number }}</h3>
                                    <p class="text-xs text-slate-500">Lantai {{ item.floor ?? '-' }}</p>
                                </div>
                            </div>
                            <span class="badge bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20">
                                <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                Kosong
                            </span>
                        </div>

                        <div class="flex-1 space-y-3 p-5">
                            <p v-if="item.description" class="text-sm leading-relaxed text-slate-600">{{ item.description }}</p>

                            <div v-if="item.facilities?.length" class="flex flex-wrap gap-1.5">
                                <span
                                    v-for="facility in item.facilities"
                                    :key="facility"
                                    class="rounded-lg bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-600"
                                >
                                    {{ facility }}
                                </span>
                            </div>

                            <div>
                                <p class="mb-2 flex items-center gap-1.5 text-xs font-bold uppercase tracking-wider text-slate-500">
                                    <Wallet class="h-3.5 w-3.5" /> Harga sewa
                                </p>
                                <div v-if="item.prices?.length" class="divide-y divide-slate-100 rounded-xl border border-slate-200">
                                    <div
                                        v-for="price in sortedPrices(item.prices)"
                                        :key="price.room_price_id"
                                        class="flex items-center justify-between gap-2 px-3 py-2 text-sm"
                                    >
                                        <span class="text-slate-600">{{ price.period_name }}</span>
                                        <span class="font-bold text-slate-900">{{ formatRupiah(price.price) }}</span>
                                    </div>
                                </div>
                                <p v-else class="rounded-xl bg-amber-50 px-3 py-2 text-xs text-amber-800">
                                    Harga belum diatur pemilik.
                                </p>
                            </div>
                        </div>
                    </article>
                </div>

                <div v-else class="card">
                    <div class="flex flex-col items-center justify-center px-6 py-12 text-center">
                        <span class="mb-4 flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                            <DoorOpen class="h-7 w-7" />
                        </span>
                        <h3 class="text-base font-bold text-slate-800">Belum ada kamar kosong</h3>
                        <p class="mt-1 max-w-md text-sm text-slate-500">
                            Saat ini semua kamar sedang terisi. Silakan cek kembali nanti atau hubungi pemilik.
                        </p>
                    </div>
                </div>
            </section>
        </template>

        <!-- ============================================================
             Sudah punya kamar
             ============================================================ -->
        <template v-else>
            <!-- Peringatan utama -->
            <div
                v-if="isOverdue && tenancy"
                class="mb-6 flex flex-col gap-4 rounded-2xl border border-rose-200 bg-rose-50 p-5 text-rose-900 sm:flex-row sm:items-start"
            >
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-rose-100 text-rose-600">
                    <AlertTriangle class="h-6 w-6" />
                </span>
                <div class="flex-1">
                    <h2 class="text-base font-extrabold">Masa sewa Anda sudah lewat jatuh tempo {{ tenancy.days_overdue }} hari</h2>
                    <p class="mt-1 text-sm leading-relaxed text-rose-800">
                        Tanggal jatuh tempo adalah <span class="font-bold">{{ formatDate(tenancy.period_end_date) }}</span>.
                        <template v-if="pendingTransaction">
                            Pembayaran perpanjangan Anda sedang menunggu verifikasi pemilik, sehingga kamar belum dilepas.
                        </template>
                        <template v-else>
                            Segera kirim pembayaran perpanjangan. Kamar akan otomatis dikosongkan pada
                            <span class="font-bold">{{ formatDate(tenancy.auto_release_on) }}</span>
                            jika sampai saat itu belum ada pembayaran yang disetujui.
                        </template>
                    </p>
                    <div class="mt-3 flex flex-wrap items-center gap-2">
                        <Link
                            v-if="!pendingTransaction"
                            href="/penyewa/transaksi"
                            class="btn-primary btn-sm"
                        >
                            <Wallet class="h-3.5 w-3.5" />
                            Bayar sekarang
                        </Link>
                        <span
                            v-if="tenancy.grace_days_left !== null"
                            class="badge bg-white text-rose-700 ring-1 ring-inset ring-rose-600/20"
                        >
                            <TimerReset class="h-3 w-3" />
                            Sisa masa tenggang: {{ tenancy.grace_days_left }} hari
                        </span>
                    </div>
                </div>
            </div>

            <div
                v-else-if="isDueSoon && tenancy"
                class="mb-6 flex flex-col gap-4 rounded-2xl border border-amber-200 bg-amber-50 p-5 text-amber-950 sm:flex-row sm:items-start"
            >
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-amber-100 text-amber-700">
                    <AlarmClock class="h-6 w-6" />
                </span>
                <div class="flex-1">
                    <h2 class="text-base font-extrabold">
                        {{
                            tenancy.days_remaining === 0
                                ? 'Masa sewa Anda jatuh tempo hari ini'
                                : `Masa sewa Anda jatuh tempo ${tenancy.days_remaining === 1 ? 'besok' : `dalam ${tenancy.days_remaining} hari`}`
                        }}
                    </h2>
                    <p class="mt-1 text-sm leading-relaxed text-amber-900">
                        Tanggal jatuh tempo adalah <span class="font-bold">{{ formatDate(tenancy.period_end_date) }}</span>.
                        <template v-if="pendingTransaction">
                            Pembayaran perpanjangan Anda sedang menunggu verifikasi pemilik.
                        </template>
                        <template v-else>
                            Kirim pembayaran perpanjangan sebelum tanggal tersebut agar kamar tidak lepas. Kamu masih punya masa tenggang
                            {{ gracePeriodDays }} hari setelah jatuh tempo.
                        </template>
                    </p>
                    <div v-if="!pendingTransaction" class="mt-3">
                        <Link href="/penyewa/transaksi" class="btn-primary btn-sm">
                            <Wallet class="h-3.5 w-3.5" />
                            Perpanjang sekarang
                        </Link>
                    </div>
                </div>
            </div>

            <div class="grid gap-6 lg:grid-cols-[1.25fr,0.75fr]">
                <!-- Kartu kamar & masa sewa -->
                <section class="card overflow-hidden">
                    <div class="relative overflow-hidden bg-gradient-to-br from-slate-900 via-slate-900 to-slate-800 p-6 text-white sm:p-7">
                        <div class="pointer-events-none absolute -right-10 -top-16 h-56 w-56 rounded-full bg-emerald-500/20 blur-3xl"></div>

                        <div class="relative flex flex-wrap items-start justify-between gap-4">
                            <div class="flex items-center gap-4">
                                <span class="flex h-16 w-16 items-center justify-center rounded-2xl bg-emerald-500 text-2xl font-extrabold text-slate-950 shadow-lg shadow-emerald-500/25">
                                    {{ room.room_number }}
                                </span>
                                <div>
                                    <p class="text-xs font-semibold uppercase tracking-widest text-emerald-400">Kamar Anda</p>
                                    <h2 class="mt-0.5 text-2xl font-extrabold tracking-tight">Kamar {{ room.room_number }}</h2>
                                    <p class="text-sm text-slate-400">Lantai {{ room.floor ?? '-' }} Â· {{ room.status === 'terisi' ? 'Terisi' : 'Menunggu pembayaran pertama' }}</p>
                                </div>
                            </div>

                            <span
                                class="inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 text-xs font-bold"
                                :class="room.status === 'terisi' ? 'bg-emerald-400/15 text-emerald-300' : 'bg-amber-400/15 text-amber-300'"
                            >
                                <span class="h-1.5 w-1.5 rounded-full" :class="room.status === 'terisi' ? 'bg-emerald-400' : 'bg-amber-400'"></span>
                                {{ room.status === 'terisi' ? 'Kamar Terisi' : 'Belum Aktif' }}
                            </span>
                        </div>

                        <!-- Ringkasan masa sewa -->
                        <div v-if="tenancy" class="relative mt-7 rounded-2xl bg-white/[0.06] p-5 backdrop-blur">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div>
                                    <p class="text-xs font-medium text-slate-400">Jatuh tempo berikutnya</p>
                                    <p class="mt-1 text-2xl font-extrabold tracking-tight text-white">{{ formatDate(tenancy.period_end_date) }}</p>
                                    <p class="mt-1 text-xs text-slate-400">
                                        {{ tenancy.period_name }} Â· {{ formatDate(tenancy.period_start_date) }} â€“ {{ formatDate(tenancy.period_end_date) }}
                                    </p>
                                </div>
                                <DueBadge :tenancy="tenancy" />
                            </div>

                            <div class="mt-5">
                                <div class="flex items-center justify-between text-[11px] font-semibold text-slate-400">
                                    <span>Mulai {{ formatDate(tenancy.period_start_date, { short: true }) }}</span>
                                    <span>{{ periodProgress }}% terpakai</span>
                                    <span>Berakhir {{ formatDate(tenancy.period_end_date, { short: true }) }}</span>
                                </div>
                                <div class="mt-2 h-2.5 w-full overflow-hidden rounded-full bg-white/10">
                                    <div
                                        class="h-full rounded-full transition-all"
                                        :class="isOverdue ? 'bg-rose-400' : isDueSoon ? 'bg-amber-400' : 'bg-emerald-400'"
                                        :style="{ width: `${Math.max(periodProgress, 3)}%` }"
                                    ></div>
                                </div>
                            </div>

                            <dl class="mt-5 grid grid-cols-2 gap-3 border-t border-white/10 pt-4 text-sm sm:grid-cols-3">
                                <div>
                                    <dt class="text-[11px] font-medium text-slate-400">Biaya sewa periode ini</dt>
                                    <dd class="mt-0.5 font-bold text-white">{{ formatRupiah(tenancy.amount) }}</dd>
                                </div>
                                <div>
                                    <dt class="text-[11px] font-medium text-slate-400">Nomor invoice</dt>
                                    <dd class="mt-0.5 font-mono text-xs font-semibold text-slate-200">{{ tenancy.invoice_number }}</dd>
                                </div>
                                <div>
                                    <dt class="text-[11px] font-medium text-slate-400">Durasi</dt>
                                    <dd class="mt-0.5 font-bold text-white">{{ tenancy.period_name }}</dd>
                                </div>
                            </dl>
                        </div>

                        <div v-else class="relative mt-7 rounded-2xl bg-amber-400/10 p-5 text-sm leading-relaxed text-amber-100 ring-1 ring-inset ring-amber-400/20">
                            <p class="flex items-start gap-2.5">
                                <Info class="mt-0.5 h-5 w-5 shrink-0 text-amber-300" />
                                <span>
                                    Kamar sudah ter-mapping ke akun Anda, tetapi belum ada pembayaran yang disetujui. Pilih periode sewa dan
                                    kirim bukti transfer pertama Anda untuk mengaktifkan masa sewa.
                                </span>
                            </p>
                            <Link href="/penyewa/transaksi" class="btn-primary btn-sm mt-4">
                                <Wallet class="h-3.5 w-3.5" />
                                Kirim pembayaran pertama
                            </Link>
                        </div>
                    </div>

                    <!-- Fasilitas kamar -->
                    <div v-if="room.facilities?.length || room.description" class="grid gap-5 p-5 sm:grid-cols-2 sm:p-6">
                        <div v-if="room.description">
                            <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Tentang kamar</p>
                            <p class="mt-1.5 text-sm leading-relaxed text-slate-600">{{ room.description }}</p>
                        </div>
                        <div v-if="room.facilities?.length">
                            <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Fasilitas</p>
                            <div class="mt-2 flex flex-wrap gap-1.5">
                                <span
                                    v-for="facility in room.facilities"
                                    :key="facility"
                                    class="rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-600"
                                >
                                    {{ facility }}
                                </span>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Kolom kanan: status pembayaran -->
                <div class="space-y-6">
                    <!-- Pembayaran pending -->
                    <section v-if="pendingTransaction" class="card overflow-hidden border-amber-200/80">
                        <div class="flex items-center gap-3 border-b border-amber-100 bg-amber-50/70 px-5 py-4">
                            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-amber-100 text-amber-700">
                                <Clock3 class="h-5 w-5" />
                            </span>
                            <div>
                                <h2 class="text-base font-bold text-slate-900">Pembayaran menunggu verifikasi</h2>
                                <p class="text-xs text-slate-600">Pemilik akan memeriksa bukti transfer Anda.</p>
                            </div>
                        </div>
                        <div class="space-y-3 p-5 text-sm">
                            <div class="flex items-center justify-between gap-3">
                                <span class="text-slate-500">Invoice</span>
                                <span class="font-mono text-xs font-semibold text-slate-800">{{ pendingTransaction.invoice_number }}</span>
                            </div>
                            <div class="flex items-center justify-between gap-3">
                                <span class="text-slate-500">Periode sewa</span>
                                <span class="font-semibold text-slate-800">
                                    {{ pendingTransaction.rental_period?.name ?? '-' }}
                                </span>
                            </div>
                            <div class="flex items-center justify-between gap-3">
                                <span class="text-slate-500">Nominal</span>
                                <span class="font-bold text-slate-900">{{ formatRupiah(pendingTransaction.amount) }}</span>
                            </div>
                            <div class="flex items-center justify-between gap-3">
                                <span class="text-slate-500">Dikirim</span>
                                <span class="font-semibold text-slate-800">{{ formatDateTime(pendingTransaction.created_at) }}</span>
                            </div>
                            <div class="flex items-center justify-between gap-3">
                                <span class="text-slate-500">Status</span>
                                <StatusBadge :status="pendingTransaction.status" />
                            </div>
                            <p class="rounded-xl bg-slate-50 p-3 text-xs leading-relaxed text-slate-500">
                                Anda belum bisa mengirim pengajuan baru sampai pembayaran ini diproses oleh pemilik. Jika ditolak, alasan
                                penolakan akan tampil di sini dan Anda bisa mengunggah ulang bukti yang benar.
                            </p>
                            <Link href="/penyewa/transaksi" class="btn-secondary w-full">
                                <ReceiptText class="h-4 w-4" />
                                Lihat detail &amp; bukti
                            </Link>
                        </div>
                    </section>

                    <!-- Transaksi terakhir ditolak -->
                    <section v-else-if="rejectedLatest" class="card overflow-hidden border-rose-200/80">
                        <div class="flex items-center gap-3 border-b border-rose-100 bg-rose-50/70 px-5 py-4">
                            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-rose-100 text-rose-600">
                                <AlertTriangle class="h-5 w-5" />
                            </span>
                            <div>
                                <h2 class="text-base font-bold text-slate-900">Pembayaran terakhir ditolak</h2>
                                <p class="text-xs text-slate-600">{{ rejectedLatest.invoice_number }} Â· {{ formatRupiah(rejectedLatest.amount) }}</p>
                            </div>
                        </div>
                        <div class="space-y-3 p-5 text-sm">
                            <p class="rounded-xl bg-rose-50 p-3 text-xs leading-relaxed text-rose-800">
                                <span class="font-bold">Alasan dari pemilik:</span>
                                {{ rejectedLatest.rejection_reason ?? 'Tidak ada keterangan.' }}
                            </p>
                            <p class="text-xs leading-relaxed text-slate-500">
                                Silakan perbaiki sesuai alasan di atas lalu kirim ulang bukti pembayaran.
                            </p>
                            <Link href="/penyewa/transaksi" class="btn-primary w-full">
                                <Wallet class="h-4 w-4" />
                                Kirim ulang pembayaran
                            </Link>
                        </div>
                    </section>

                    <!-- Aksi cepat -->
                    <section v-else class="card p-5">
                        <div class="flex items-center gap-3">
                            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                                <CheckCircle2 class="h-5 w-5" />
                            </span>
                            <div>
                                <h2 class="text-base font-bold text-slate-900">Tidak ada pembayaran tertunda</h2>
                                <p class="text-xs text-slate-600">Anda bisa mengirim pembayaran kapan saja.</p>
                            </div>
                        </div>
                        <p class="mt-4 text-sm leading-relaxed text-slate-600">
                            Pilih periode sewa 1â€“12 bulan sesuai kebutuhan, transfer sesuai nominal yang tertera, lalu unggah bukti transfer
                            berupa foto atau PDF.
                        </p>
                        <Link href="/penyewa/transaksi" class="btn-primary mt-4 w-full">
                            <Wallet class="h-4 w-4" />
                            {{ tenancy ? 'Perpanjang masa sewa' : 'Kirim pembayaran' }}
                            <ArrowRight class="h-4 w-4" />
                        </Link>
                    </section>

                    <!-- Info aturan -->
                    <section class="rounded-2xl border border-slate-200 bg-white p-5 text-xs leading-relaxed text-slate-500">
                        <p class="flex items-center gap-1.5 text-sm font-bold text-slate-800">
                            <ShieldCheck class="h-4 w-4 text-emerald-600" />
                            Cara pembayaran
                        </p>
                        <ol class="mt-3 list-decimal space-y-2 pl-4">
                            <li>Buka menu <span class="font-semibold text-slate-700">Transaksi &amp; Pembayaran</span>, pilih periode sewa.</li>
                            <li>Transfer manual ke rekening pemilik sesuai nominal yang muncul.</li>
                            <li>Unggah bukti transfer (JPG, PNG, atau PDF, maksimal 2 MB) lalu kirim.</li>
                            <li>Tunggu pemilik memverifikasi. Status akan berubah menjadi Disetujui atau Ditolak beserta alasannya.</li>
                        </ol>
                        <div class="mt-4 flex items-start gap-2 rounded-xl bg-slate-50 p-3">
                            <CalendarDays class="mt-0.5 h-4 w-4 shrink-0 text-slate-400" />
                            <span>
                                Pembayaran yang disetujui memperpanjang masa sewa otomatis. Jika tidak ada pembayaran disetujui sampai
                                {{ gracePeriodDays }} hari setelah jatuh tempo, kamar dapat dilepas otomatis oleh sistem.
                            </span>
                        </div>
                    </section>
                </div>
            </div>
        </template>
    </AuthenticatedLayout>
</template>
