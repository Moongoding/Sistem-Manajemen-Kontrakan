<script setup>
import { computed, onBeforeUnmount, reactive, ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import {
    Banknote,
    CalendarClock,
    CheckCircle2,
    Clock3,
    CloudUpload,
    Eye,
    FileText,
    Image as ImageIcon,
    Info,
    Loader2,
    ReceiptText,
    ShieldCheck,
    Trash2,
    AlertTriangle,
    UserRoundX,
    Wallet,
} from 'lucide-vue-next';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/Ui/PageHeader.vue';
import Pagination from '@/Components/Ui/Pagination.vue';
import EmptyState from '@/Components/Ui/EmptyState.vue';
import ProofModal from '@/Components/Ui/ProofModal.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import { formatDate, formatDateTime, formatRupiah } from '@/lib/format';

const props = defineProps({
    room: { type: Object, default: null },
    periods: { type: Array, default: () => [] },
    pendingTransaction: { type: Object, default: null },
    transactions: { type: Object, required: true },
    canSubmit: { type: Boolean, default: false },
});

const MAX_SIZE = 2 * 1024 * 1024;
const ACCEPTED_MIME = ['image/jpeg', 'image/png', 'application/pdf'];
const ACCEPTED_EXT = ['jpg', 'jpeg', 'png', 'pdf'];

const rows = computed(() => props.transactions?.data ?? []);

/* ------------------------------ Form pembayaran ------------------------------ */
const form = useForm({
    rental_period_id: '',
    payment_proof: null,
});

const fileInput = ref(null);
const localFileError = ref('');
const previewUrl = ref(null);
const dragActive = ref(false);

const selectedPeriod = computed(
    () => props.periods.find((period) => period.id === form.rental_period_id) ?? null,
);

const availablePeriods = computed(() =>
    [...props.periods].sort((a, b) => a.duration_months - b.duration_months),
);

const hasPrice = computed(() => props.periods.some((period) => period.price !== null));

const selectedPrice = computed(() => selectedPeriod.value?.price ?? null);

const fileIsImage = computed(
    () => !!form.payment_proof && String(form.payment_proof.type).startsWith('image/'),
);
const fileIsPdf = computed(
    () => !!form.payment_proof && form.payment_proof.type === 'application/pdf',
);

const fileSizeLabel = computed(() => {
    const size = form.payment_proof?.size ?? 0;
    if (size < 1024) return `${size} B`;
    if (size < 1024 * 1024) return `${Math.round(size / 1024)} KB`;
    return `${(size / (1024 * 1024)).toFixed(2)} MB`;
});

function clearPreview() {
    if (previewUrl.value) {
        URL.revokeObjectURL(previewUrl.value);
        previewUrl.value = null;
    }
}

function resetForm() {
    form.reset('rental_period_id', 'payment_proof');
    form.clearErrors();
    localFileError.value = '';
    clearPreview();
    if (fileInput.value) fileInput.value.value = '';
}

function validateFile(file) {
    if (!file) return 'File tidak ditemukan. Silakan pilih ulang.';

    const ext = String(file.name).split('.').pop()?.toLowerCase() ?? '';
    const mimeOk = ACCEPTED_MIME.includes(file.type) || ext === 'pdf';
    const extOk = ACCEPTED_EXT.includes(ext);

    if (!mimeOk || !extOk) {
        return 'Format file harus JPG, JPEG, PNG, atau PDF.';
    }

    if (file.size > MAX_SIZE) {
        return 'Ukuran file maksimal 2 MB. Kompres atau perkecil bukti transfer terlebih dahulu.';
    }

    return '';
}

function setFile(file) {
    localFileError.value = '';
    form.clearErrors('payment_proof');

    const error = validateFile(file);
    if (error) {
        localFileError.value = error;
        form.payment_proof = null;
        clearPreview();
        if (fileInput.value) fileInput.value.value = '';
        return;
    }

    clearPreview();
    form.payment_proof = file;

    if (String(file.type).startsWith('image/')) {
        previewUrl.value = URL.createObjectURL(file);
    }
}

function onFileChange(event) {
    setFile(event.target.files?.[0] ?? null);
}

function onDrop(event) {
    dragActive.value = false;
    setFile(event.dataTransfer?.files?.[0] ?? null);
}

function removeFile() {
    form.payment_proof = null;
    localFileError.value = '';
    form.clearErrors('payment_proof');
    clearPreview();
    if (fileInput.value) fileInput.value.value = '';
}

function openFilePicker() {
    fileInput.value?.click();
}

function submit() {
    // Pastikan periode punya harga sebelum dikirim.
    if (!selectedPeriod.value || selectedPeriod.value.price === null) {
        form.setError('rental_period_id', 'Pilih periode sewa yang tersedia terlebih dahulu.');
        return;
    }

    if (!form.payment_proof) {
        localFileError.value = 'Bukti pembayaran wajib diunggah.';
        return;
    }

    form.post('/penyewa/transaksi', {
        preserveScroll: true,
        forceFormData: true,
        onSuccess: () => {
            resetForm();
        },
    });
}

/* ------------------------------ Riwayat transaksi ------------------------------ */
const proof = reactive({ open: false, transaction: null });

function openProof(transaction) {
    proof.transaction = transaction;
    proof.open = true;
}

onBeforeUnmount(clearPreview);
</script>

<template>
    <Head title="Transaksi & Pembayaran" />

    <AuthenticatedLayout title="Transaksi & Pembayaran">
        <PageHeader
            title="Transaksi & Pembayaran"
            description="Pilih periode sewa, transfer sesuai nominal, lalu unggah bukti transfer untuk diverifikasi pemilik."
        />

        <!-- Belum ter-mapping ke kamar -->
        <section v-if="!room" class="card overflow-hidden">
            <div class="flex flex-col gap-4 p-6 sm:flex-row sm:items-center sm:p-8">
                <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-amber-50 text-amber-600">
                    <UserRoundX class="h-7 w-7" />
                </span>
                <div class="flex-1">
                    <h2 class="text-lg font-extrabold tracking-tight text-slate-900">Akun Anda belum terhubung ke kamar</h2>
                    <p class="mt-1 max-w-2xl text-sm leading-relaxed text-slate-500">
                        Pembayaran sewa hanya dapat dikirim setelah pemilik melakukan mapping kamar ke akun Anda. Hubungi pemilik dan
                        sebutkan email terdaftar Anda, lalu muat ulang halaman ini.
                    </p>
                </div>
                <Link href="/penyewa/dashboard" class="btn-secondary shrink-0">Kembali ke dashboard</Link>
            </div>
        </section>

        <template v-else>
            <div class="grid gap-6 xl:grid-cols-[1.15fr,0.85fr]">
                <!-- =====================================================
                     Form pembayaran / status pembayaran yang menunggu
                     ===================================================== -->
                <div class="space-y-6">
                    <!-- Pembayaran masih menunggu verifikasi -->
                    <section v-if="pendingTransaction" class="card overflow-hidden border-amber-200/80">
                        <div class="flex items-center gap-3 border-b border-amber-100 bg-amber-50/70 px-5 py-4 sm:px-6">
                            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-amber-100 text-amber-700">
                                <Clock3 class="h-5 w-5" />
                            </span>
                            <div>
                                <h2 class="text-base font-bold text-slate-900">Pembayaran sedang menunggu verifikasi</h2>
                                <p class="text-sm text-slate-600">
                                    Anda belum dapat mengirim pengajuan baru sampai pemilik memproses pembayaran ini.
                                </p>
                            </div>
                        </div>

                        <div class="space-y-4 p-5 sm:p-6">
                            <dl class="grid gap-3 rounded-2xl bg-slate-50 p-4 text-sm sm:grid-cols-2">
                                <div>
                                    <dt class="text-xs font-medium text-slate-500">Nomor invoice</dt>
                                    <dd class="mt-0.5 font-mono text-sm font-bold text-slate-900">{{ pendingTransaction.invoice_number }}</dd>
                                </div>
                                <div>
                                    <dt class="text-xs font-medium text-slate-500">Status</dt>
                                    <dd class="mt-1"><StatusBadge :status="pendingTransaction.status" /></dd>
                                </div>
                                <div>
                                    <dt class="text-xs font-medium text-slate-500">Kamar</dt>
                                    <dd class="mt-0.5 font-bold text-slate-900">
                                        Kamar {{ pendingTransaction.room?.room_number ?? room.room_number }}
                                    </dd>
                                </div>
                                <div>
                                    <dt class="text-xs font-medium text-slate-500">Periode sewa</dt>
                                    <dd class="mt-0.5 font-bold text-slate-900">{{ pendingTransaction.rental_period?.name ?? '-' }}</dd>
                                </div>
                                <div>
                                    <dt class="text-xs font-medium text-slate-500">Nominal transfer</dt>
                                    <dd class="mt-0.5 text-base font-extrabold text-emerald-700">{{ formatRupiah(pendingTransaction.amount) }}</dd>
                                </div>
                                <div>
                                    <dt class="text-xs font-medium text-slate-500">Dikirim pada</dt>
                                    <dd class="mt-0.5 font-semibold text-slate-800">{{ formatDateTime(pendingTransaction.created_at) }}</dd>
                                </div>
                                <div class="sm:col-span-2">
                                    <dt class="text-xs font-medium text-slate-500">Rencana masa sewa (final saat disetujui)</dt>
                                    <dd class="mt-0.5 font-semibold text-slate-800">
                                        {{ formatDate(pendingTransaction.period_start_date) }} â€“ {{ formatDate(pendingTransaction.period_end_date) }}
                                    </dd>
                                </div>
                            </dl>

                            <div class="flex flex-col gap-2 sm:flex-row">
                                <button type="button" class="btn-secondary sm:flex-1" @click="openProof(pendingTransaction)">
                                    <Eye class="h-4 w-4" />
                                    Lihat bukti yang dikirim
                                </button>
                                <Link href="/penyewa/dashboard" class="btn-dark sm:flex-1">
                                    <CalendarClock class="h-4 w-4" />
                                    Kembali ke dashboard
                                </Link>
                            </div>

                            <p class="flex items-start gap-2 rounded-xl bg-amber-50 p-3 text-xs leading-relaxed text-amber-800">
                                <Info class="mt-0.5 h-4 w-4 shrink-0" />
                                <span>
                                    Jika pembayaran ditolak, alasannya akan tampil di riwayat di bawah dan Anda bisa langsung mengunggah ulang
                                    bukti pembayaran yang benar.
                                </span>
                            </p>
                        </div>
                    </section>

                    <!-- Form pembayaran baru -->
                    <section v-else class="card overflow-hidden">
                        <div class="card-header">
                            <div>
                                <h2 class="card-title">Kirim Pembayaran Sewa</h2>
                                <p class="mt-0.5 text-sm text-slate-500">
                                    Kamar {{ room.room_number }} Â· Lantai {{ room.floor ?? '-' }}
                                </p>
                            </div>
                            <span class="badge bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20">
                                <ShieldCheck class="h-3.5 w-3.5" />
                                Transfer manual
                            </span>
                        </div>

                        <form class="space-y-7 p-5 sm:p-6" @submit.prevent="submit">
                            <!-- 1. Pilih periode -->
                            <div>
                                <p class="mb-1 flex items-center gap-2 text-sm font-bold text-slate-900">
                                    <span class="flex h-6 w-6 items-center justify-center rounded-full bg-slate-900 text-xs font-extrabold text-white">1</span>
                                    Pilih periode sewa
                                </p>
                                <p class="mb-3 text-xs text-slate-500">Harga muncul otomatis sesuai kamar Anda dan periode yang dipilih.</p>

                                <div v-if="!availablePeriods.length" class="rounded-xl border border-dashed border-slate-300 p-6 text-center text-sm text-slate-500">
                                    Belum ada periode sewa aktif. Silakan hubungi pemilik.
                                </div>

                                <div v-else class="grid gap-3 sm:grid-cols-2">
                                    <label
                                        v-for="period in availablePeriods"
                                        :key="period.id"
                                        class="relative flex cursor-pointer flex-col gap-1.5 rounded-2xl border-2 p-4 transition"
                                        :class="[
                                            period.price === null
                                                ? 'cursor-not-allowed border-slate-100 bg-slate-50 opacity-60'
                                                : form.rental_period_id === period.id
                                                  ? 'border-emerald-500 bg-emerald-50/60 shadow-sm'
                                                  : 'border-slate-200 bg-white hover:border-slate-300 hover:bg-slate-50/60',
                                        ]"
                                    >
                                        <input
                                            v-model="form.rental_period_id"
                                            type="radio"
                                            name="rental_period_id"
                                            :value="period.id"
                                            :disabled="period.price === null"
                                            class="sr-only"
                                        />
                                        <span class="flex items-start justify-between gap-2">
                                            <span class="text-sm font-extrabold text-slate-900">{{ period.name }}</span>
                                            <span
                                                class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full border-2 transition"
                                                :class="
                                                    form.rental_period_id === period.id
                                                        ? 'border-emerald-500 bg-emerald-500 text-white'
                                                        : 'border-slate-300 bg-white text-transparent'
                                                "
                                            >
                                                <CheckCircle2 class="h-3.5 w-3.5" />
                                            </span>
                                        </span>
                                        <span v-if="period.price !== null" class="text-lg font-extrabold tracking-tight text-emerald-700">
                                            {{ formatRupiah(period.price) }}
                                        </span>
                                        <span v-else class="text-xs font-semibold text-amber-700">Harga belum diatur pemilik</span>
                                        <span class="text-xs text-slate-500">Durasi {{ period.duration_months }} bulan</span>
                                    </label>
                                </div>
                                <p v-if="form.errors.rental_period_id" class="form-error">{{ form.errors.rental_period_id }}</p>
                                <p v-if="!hasPrice" class="mt-2 text-xs leading-relaxed text-amber-700">
                                    Harga sewa kamar Anda belum diatur. Hubungi pemilik untuk melengkapi harga di menu Harga Sewa.
                                </p>
                            </div>

                            <!-- 2. Ringkasan nominal & tujuan transfer -->
                            <div>
                                <p class="mb-1 flex items-center gap-2 text-sm font-bold text-slate-900">
                                    <span class="flex h-6 w-6 items-center justify-center rounded-full bg-slate-900 text-xs font-extrabold text-white">2</span>
                                    Transfer sesuai nominal
                                </p>
                                <p class="mb-3 text-xs text-slate-500">Lakukan transfer manual dari bank/e-wallet mana pun ke rekening pemilik.</p>

                                <div class="overflow-hidden rounded-2xl border border-slate-200">
                                    <div class="flex flex-col gap-3 bg-slate-900 p-5 text-white sm:flex-row sm:items-center sm:justify-between">
                                        <div>
                                            <p class="text-xs font-medium text-slate-400">Total yang harus ditransfer</p>
                                            <p class="mt-1 text-3xl font-extrabold tracking-tight">
                                                {{ selectedPrice !== null ? formatRupiah(selectedPrice) : 'Rp â€”' }}
                                            </p>
                                            <p class="mt-1 text-xs text-slate-400">
                                                {{ selectedPeriod ? `Kamar ${room.room_number} Â· ${selectedPeriod.name}` : 'Pilih periode terlebih dahulu' }}
                                            </p>
                                        </div>
                                        <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-emerald-500/15 text-emerald-300">
                                            <Banknote class="h-6 w-6" />
                                        </span>
                                    </div>
                                    <div class="space-y-2.5 bg-white p-4 text-sm">
                                        <div class="flex items-center justify-between gap-3">
                                            <span class="text-slate-500">Bank tujuan</span>
                                            <span class="font-bold text-slate-900">Bank Nusantara (contoh)</span>
                                        </div>
                                        <div class="flex items-center justify-between gap-3">
                                            <span class="text-slate-500">Nomor rekening</span>
                                            <span class="font-mono font-bold text-slate-900">123-00-0987654-3</span>
                                        </div>
                                        <div class="flex items-center justify-between gap-3">
                                            <span class="text-slate-500">Atas nama</span>
                                            <span class="font-bold text-slate-900">Budi Santoso</span>
                                        </div>
                                        <p class="rounded-xl bg-slate-50 p-3 text-xs leading-relaxed text-slate-500">
                                            Nominal harus sama persis dengan total di atas. Konfirmasi nomor rekening terbaru ke pemilik sebelum
                                            transfer bila ada keraguan.
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <!-- 3. Unggah bukti -->
                            <div>
                                <p class="mb-1 flex items-center gap-2 text-sm font-bold text-slate-900">
                                    <span class="flex h-6 w-6 items-center justify-center rounded-full bg-slate-900 text-xs font-extrabold text-white">3</span>
                                    Unggah bukti transfer
                                </p>
                                <p class="mb-3 text-xs text-slate-500">
                                    Format JPG, JPEG, PNG, atau PDF Â· maksimal 2 MB. Pastikan nominal dan tujuan transfer terbaca jelas.
                                </p>

                                <input
                                    ref="fileInput"
                                    type="file"
                                    accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf"
                                    class="sr-only"
                                    aria-label="Pilih bukti pembayaran"
                                    @change="onFileChange"
                                />

                                <!-- Belum ada file -->
                                <div
                                    v-if="!form.payment_proof"
                                    class="flex cursor-pointer flex-col items-center justify-center rounded-2xl border-2 border-dashed px-5 py-9 text-center transition"
                                    :class="
                                        dragActive
                                            ? 'border-emerald-500 bg-emerald-50/70'
                                            : localFileError || form.errors.payment_proof
                                              ? 'border-rose-300 bg-rose-50/40'
                                              : 'border-slate-300 bg-slate-50/60 hover:border-emerald-400 hover:bg-emerald-50/40'
                                    "
                                    role="button"
                                    tabindex="0"
                                    @click="openFilePicker"
                                    @keydown.enter.prevent="openFilePicker"
                                    @keydown.space.prevent="openFilePicker"
                                    @dragover.prevent="dragActive = true"
                                    @dragleave.prevent="dragActive = false"
                                    @drop.prevent="onDrop"
                                >
                                    <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-white text-emerald-600 shadow-sm ring-1 ring-slate-200">
                                        <CloudUpload class="h-6 w-6" />
                                    </span>
                                    <p class="mt-3 text-sm font-bold text-slate-800">
                                        <span class="text-emerald-700 underline decoration-emerald-300 underline-offset-2">Klik untuk memilih file</span>
                                        atau seret ke sini
                                    </p>
                                    <p class="mt-1 text-xs text-slate-500">JPG, JPEG, PNG, atau PDF Â· maksimal 2 MB</p>
                                </div>

                                <!-- File sudah dipilih -->
                                <div v-else class="overflow-hidden rounded-2xl border border-emerald-200 bg-emerald-50/40">
                                    <div class="flex items-center gap-3 p-4">
                                        <div
                                            v-if="fileIsImage && previewUrl"
                                            class="h-16 w-16 shrink-0 overflow-hidden rounded-xl border border-emerald-200 bg-white"
                                        >
                                            <img :src="previewUrl" alt="Pratinjau bukti pembayaran" class="h-full w-full object-cover" />
                                        </div>
                                        <span
                                            v-else
                                            class="flex h-16 w-16 shrink-0 items-center justify-center rounded-xl border border-emerald-200 bg-white text-emerald-600"
                                        >
                                            <FileText v-if="fileIsPdf" class="h-7 w-7" />
                                            <ImageIcon v-else class="h-7 w-7" />
                                        </span>

                                        <div class="min-w-0 flex-1">
                                            <p class="truncate text-sm font-bold text-slate-900">{{ form.payment_proof.name }}</p>
                                            <p class="mt-0.5 flex flex-wrap items-center gap-x-2 text-xs text-slate-500">
                                                <span>{{ fileSizeLabel }}</span>
                                                <span>Â·</span>
                                                <span class="uppercase">{{ form.payment_proof.name.split('.').pop() }}</span>
                                                <span>Â·</span>
                                                <span class="font-semibold text-emerald-700">Siap dikirim</span>
                                            </p>
                                        </div>

                                        <button
                                            type="button"
                                            class="shrink-0 rounded-lg p-2 text-slate-400 transition hover:bg-white hover:text-rose-600"
                                            aria-label="Hapus file bukti"
                                            @click="removeFile"
                                        >
                                            <Trash2 class="h-4 w-4" />
                                        </button>
                                    </div>

                                    <div v-if="fileIsImage && previewUrl" class="border-t border-emerald-100 bg-white p-3">
                                        <img
                                            :src="previewUrl"
                                            alt="Pratinjau bukti pembayaran"
                                            class="mx-auto max-h-72 w-auto rounded-xl object-contain"
                                        />
                                    </div>

                                    <div class="flex items-center justify-between gap-2 border-t border-emerald-100 px-4 py-2.5">
                                        <span class="text-xs text-slate-500">Bukan file ini?</span>
                                        <button
                                            type="button"
                                            class="text-xs font-bold text-emerald-700 transition hover:text-emerald-800"
                                            @click="openFilePicker"
                                        >
                                            Ganti file
                                        </button>
                                    </div>
                                </div>

                                <p v-if="localFileError || form.errors.payment_proof" class="form-error">
                                    {{ localFileError || form.errors.payment_proof }}
                                </p>
                            </div>

                            <!-- Tombol kirim -->
                            <div class="space-y-3 border-t border-slate-100 pt-5">
                                <button
                                    type="submit"
                                    class="btn-primary h-12 w-full text-base"
                                    :disabled="form.processing || !form.payment_proof || selectedPrice === null"
                                >
                                    <Loader2 v-if="form.processing" class="h-5 w-5 animate-spin" />
                                    <Wallet v-else class="h-5 w-5" />
                                    {{ form.processing ? 'Mengirim pengajuan...' : 'Kirim Pengajuan Pembayaran' }}
                                </button>
                                <p class="flex items-start justify-center gap-1.5 text-center text-xs leading-relaxed text-slate-500">
                                    <Info class="mt-0.5 h-3.5 w-3.5 shrink-0" />
                                    <span>
                                        Tanggal mulai dan jatuh tempo dihitung otomatis saat pemilik menyetujui pembayaran: melanjutkan dari akhir
                                        masa sewa aktif, atau mulai hari ini bila masa sewa sudah berakhir.
                                    </span>
                                </p>
                            </div>
                        </form>
                    </section>
                </div>

                <!-- =====================================================
                     Riwayat transaksi
                     ===================================================== -->
                <div class="space-y-4">
                    <div class="flex items-end justify-between gap-3">
                        <div>
                            <h2 class="text-lg font-extrabold tracking-tight text-slate-900">Riwayat Transaksi</h2>
                            <p class="mt-0.5 text-sm text-slate-500">Semua pembayaran yang pernah Anda kirim.</p>
                        </div>
                    </div>

                    <div class="card overflow-hidden">
                        <EmptyState
                            v-if="!rows.length"
                            :icon="ReceiptText"
                            title="Belum ada transaksi"
                            description="Pengajuan pembayaran pertama Anda akan muncul di sini beserta status verifikasinya."
                        />

                        <ul v-else class="divide-y divide-slate-100">
                            <li v-for="trx in rows" :key="trx.id" class="space-y-3 p-5">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="font-mono text-[11px] font-semibold text-slate-500">{{ trx.invoice_number }}</p>
                                        <p class="mt-1 text-lg font-extrabold tracking-tight text-slate-900">{{ formatRupiah(trx.amount) }}</p>
                                        <p class="text-xs text-slate-500">
                                            {{ trx.rental_period?.name ?? '-' }} Â· Kamar {{ trx.room?.room_number ?? '-' }}
                                        </p>
                                    </div>
                                    <StatusBadge :status="trx.status" />
                                </div>

                                <dl class="grid grid-cols-2 gap-2 rounded-xl bg-slate-50 p-3 text-xs">
                                    <div>
                                        <dt class="text-slate-500">Dikirim</dt>
                                        <dd class="mt-0.5 font-semibold text-slate-700">{{ formatDateTime(trx.created_at) }}</dd>
                                    </div>
                                    <div>
                                        <dt class="text-slate-500">Diverifikasi</dt>
                                        <dd class="mt-0.5 font-semibold text-slate-700">
                                            {{ trx.verified_at ? formatDateTime(trx.verified_at) : 'Belum' }}
                                        </dd>
                                    </div>
                                    <div class="col-span-2">
                                        <dt class="text-slate-500">Rencana masa sewa</dt>
                                        <dd class="mt-0.5 font-semibold text-slate-700">
                                            {{ formatDate(trx.period_start_date) }} â€“ {{ formatDate(trx.period_end_date) }}
                                        </dd>
                                    </div>
                                </dl>

                                <p
                                    v-if="trx.status === 'rejected' && trx.rejection_reason"
                                    class="flex items-start gap-2 rounded-xl bg-rose-50 p-3 text-xs leading-relaxed text-rose-700"
                                >
                                    <AlertTriangle class="mt-0.5 h-4 w-4 shrink-0" />
                                    <span><span class="font-bold">Alasan penolakan:</span> {{ trx.rejection_reason }}</span>
                                </p>

                                <p
                                    v-else-if="trx.status === 'pending'"
                                    class="flex items-start gap-2 rounded-xl bg-amber-50 p-3 text-xs leading-relaxed text-amber-800"
                                >
                                    <Clock3 class="mt-0.5 h-4 w-4 shrink-0" />
                                    <span>Sedang menunggu diperiksa oleh pemilik. Anda akan melihat status terbaru di halaman ini.</span>
                                </p>

                                <button type="button" class="btn-secondary btn-sm w-full" @click="openProof(trx)">
                                    <Eye class="h-3.5 w-3.5" />
                                    Lihat bukti pembayaran
                                </button>
                            </li>
                        </ul>

                        <Pagination v-if="rows.length" :paginator="transactions" />
                    </div>
                </div>
            </div>
        </template>

        <!-- Modal bukti -->
        <ProofModal v-model="proof.open" :transaction="proof.transaction" />
    </AuthenticatedLayout>
</template>
