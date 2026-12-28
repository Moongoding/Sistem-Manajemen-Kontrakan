<script setup>
import { computed, reactive, ref, watch } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import {
    Check,
    CheckCircle2,
    Eye,
    Loader2,
    ReceiptText,
    Search,
    Wallet,
    X,
    XCircle,
} from 'lucide-vue-next';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/Ui/PageHeader.vue';
import Pagination from '@/Components/Ui/Pagination.vue';
import EmptyState from '@/Components/Ui/EmptyState.vue';
import Modal from '@/Components/Ui/Modal.vue';
import ConfirmDialog from '@/Components/Ui/ConfirmDialog.vue';
import ProofModal from '@/Components/Ui/ProofModal.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import { formatDate, formatDateTime, formatRupiah } from '@/lib/format';

const props = defineProps({
    transactions: { type: Object, required: true },
    filters: { type: Object, default: () => ({ status: null, q: '' }) },
    counts: { type: Object, default: () => ({ all: 0, pending: 0, approved: 0, rejected: 0 }) },
});

const rows = computed(() => props.transactions?.data ?? []);

const tabs = computed(() => [
    { key: 'all', label: 'Semua', count: props.counts.all },
    { key: 'pending', label: 'Menunggu', count: props.counts.pending },
    { key: 'approved', label: 'Disetujui', count: props.counts.approved },
    { key: 'rejected', label: 'Ditolak', count: props.counts.rejected },
]);

const activeStatus = computed(() => props.filters.status ?? 'all');
const search = ref(props.filters.q ?? '');
const loading = ref(false);

watch(
    () => props.filters.q,
    (value) => {
        search.value = value ?? '';
    },
);

function reload(params = {}) {
    const status = params.status !== undefined ? params.status : props.filters.status;
    const q = params.q !== undefined ? params.q : search.value;

    router.get(
        '/pemilik/transaksi',
        {
            status: status && status !== 'all' ? status : undefined,
            q: q?.trim() ? q.trim() : undefined,
        },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
            only: ['transactions', 'filters', 'counts'],
            onStart: () => {
                loading.value = true;
            },
            onFinish: () => {
                loading.value = false;
            },
        },
    );
}

function selectTab(key) {
    if (activeStatus.value === key) return;
    reload({ status: key });
}

function submitSearch() {
    reload({ q: search.value });
}

/* ------------------------- Modal bukti pembayaran ------------------------- */
const proof = reactive({ open: false, transaction: null });

function openProof(transaction) {
    proof.transaction = transaction;
    proof.open = true;
}

/* ------------------------------ Aksi terima ------------------------------ */
const approve = reactive({ open: false, transaction: null, processing: false });

function askApprove(transaction) {
    approve.transaction = transaction;
    approve.open = true;
}

function confirmApprove() {
    if (!approve.transaction) return;
    approve.processing = true;

    router.post(
        `/pemilik/transaksi/${approve.transaction.id}/approve`,
        {},
        {
            preserveScroll: true,
            onSuccess: () => {
                approve.open = false;
            },
            onFinish: () => {
                approve.processing = false;
            },
        },
    );
}

/* ------------------------------ Aksi tolak ------------------------------- */
const reject = reactive({ open: false, transaction: null });
const rejectForm = useForm({ rejection_reason: '' });

const quickReasons = [
    'Nominal transfer tidak sesuai dengan harga sewa.',
    'Bukti transfer tidak jelas atau terpotong.',
    'Dana belum masuk ke rekening pemilik.',
    'Bukti transfer duplikat dari pembayaran sebelumnya.',
];

function askReject(transaction) {
    reject.transaction = transaction;
    rejectForm.reset();
    rejectForm.clearErrors();
    reject.open = true;
}

function confirmReject() {
    if (!reject.transaction) return;

    rejectForm.post(`/pemilik/transaksi/${reject.transaction.id}/reject`, {
        preserveScroll: true,
        onSuccess: () => {
            reject.open = false;
            rejectForm.reset();
        },
    });
}

function approveMessage(transaction) {
    if (!transaction) return '';
    return `Setujui pembayaran ${transaction.invoice_number} dari ${transaction.user?.name ?? 'penyewa'} sebesar ${formatRupiah(transaction.amount)}? Kamar ${transaction.room?.room_number ?? ''} akan otomatis berstatus terisi dan tanggal jatuh tempo dihitung dari periode sewa yang dipilih.`;
}
</script>

<template>
    <Head title="Transaksi & Verifikasi" />

    <AuthenticatedLayout title="Transaksi & Verifikasi">
        <PageHeader
            title="Transaksi & Verifikasi"
            description="Periksa bukti transfer manual dari penyewa, lalu terima atau tolak pembayaran. Status kamar dan jatuh tempo diperbarui otomatis saat pembayaran disetujui."
        />

        <!-- Tab status + pencarian -->
        <div class="card overflow-hidden">
            <div class="flex flex-col gap-4 border-b border-slate-100 p-4 sm:p-5 lg:flex-row lg:items-center lg:justify-between">
                <div class="thin-scroll -mx-1 flex gap-1.5 overflow-x-auto px-1 pb-1">
                    <button
                        v-for="tab in tabs"
                        :key="tab.key"
                        type="button"
                        class="inline-flex shrink-0 items-center gap-2 rounded-xl px-3.5 py-2 text-sm font-semibold transition"
                        :class="
                            activeStatus === tab.key
                                ? 'bg-slate-900 text-white shadow-sm'
                                : 'text-slate-600 hover:bg-slate-100'
                        "
                        @click="selectTab(tab.key)"
                    >
                        {{ tab.label }}
                        <span
                            class="inline-flex min-w-[22px] items-center justify-center rounded-full px-1.5 py-0.5 text-[11px] font-bold"
                            :class="
                                activeStatus === tab.key
                                    ? 'bg-white/15 text-white'
                                    : tab.key === 'pending' && tab.count > 0
                                      ? 'bg-amber-100 text-amber-800'
                                      : 'bg-slate-100 text-slate-500'
                            "
                        >
                            {{ tab.count }}
                        </span>
                    </button>
                </div>

                <form class="relative w-full lg:w-72" @submit.prevent="submitSearch">
                    <Search class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                    <input
                        v-model="search"
                        type="search"
                        placeholder="Cari invoice, penyewa, kamar..."
                        class="form-input py-2 pl-10 text-sm"
                        aria-label="Cari transaksi"
                    />
                </form>
            </div>

            <div v-if="loading" class="flex items-center justify-center gap-2 px-5 py-4 text-sm text-slate-500">
                <Loader2 class="h-4 w-4 animate-spin" /> Memuat data transaksi...
            </div>

            <EmptyState
                v-if="!rows.length"
                :icon="ReceiptText"
                title="Belum ada transaksi"
                :description="
                    filters.q || activeStatus !== 'all'
                        ? 'Tidak ada transaksi yang cocok dengan filter atau kata kunci pencarian.'
                        : 'Pengajuan pembayaran dari penyewa akan muncul di sini untuk Anda verifikasi.'
                "
            />

            <!-- Tabel (desktop) -->
            <div v-else class="hidden overflow-x-auto md:block">
                <table class="min-w-full divide-y divide-slate-100 text-sm">
                    <thead class="bg-slate-50/80 text-left text-xs font-bold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Transaksi</th>
                            <th class="px-4 py-3">Penyewa</th>
                            <th class="px-4 py-3">Periode Sewa</th>
                            <th class="px-4 py-3">Nominal</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="trx in rows" :key="trx.id" class="align-top transition hover:bg-slate-50/60">
                            <td class="px-5 py-4">
                                <p class="font-mono text-xs font-semibold text-slate-500">{{ trx.invoice_number }}</p>
                                <p class="mt-1 text-xs text-slate-500">Dikirim {{ formatDateTime(trx.created_at) }}</p>
                            </td>
                            <td class="px-4 py-4">
                                <p class="font-semibold text-slate-800">{{ trx.user?.name ?? '-' }}</p>
                                <p class="mt-0.5 text-xs text-slate-500">Kamar {{ trx.room?.room_number ?? '-' }}</p>
                                <p v-if="trx.user?.phone" class="text-xs text-slate-400">{{ trx.user.phone }}</p>
                            </td>
                            <td class="px-4 py-4">
                                <p class="font-semibold text-slate-800">{{ trx.rental_period?.name ?? '-' }}</p>
                                <p class="mt-0.5 whitespace-nowrap text-xs text-slate-500">
                                    {{ formatDate(trx.period_start_date, { short: true }) }} – {{ formatDate(trx.period_end_date, { short: true }) }}
                                </p>
                            </td>
                            <td class="whitespace-nowrap px-4 py-4 font-bold text-slate-900">{{ formatRupiah(trx.amount) }}</td>
                            <td class="px-4 py-4">
                                <StatusBadge :status="trx.status" />
                                <p v-if="trx.verified_at" class="mt-1.5 whitespace-nowrap text-xs text-slate-500">
                                    {{ trx.verifier?.name ? `oleh ${trx.verifier.name}` : '' }}
                                    {{ formatDateTime(trx.verified_at) }}
                                </p>
                                <p v-if="trx.status === 'rejected' && trx.rejection_reason" class="mt-1.5 max-w-[220px] text-xs leading-relaxed text-rose-600">
                                    {{ trx.rejection_reason }}
                                </p>
                            </td>
                            <td class="px-5 py-4">
                                <div class="flex flex-wrap justify-end gap-1.5">
                                    <button type="button" class="btn-secondary btn-sm" @click="openProof(trx)">
                                        <Eye class="h-3.5 w-3.5" />
                                        Bukti
                                    </button>
                                    <template v-if="trx.status === 'pending'">
                                        <button type="button" class="btn-primary btn-sm" @click="askApprove(trx)">
                                            <Check class="h-3.5 w-3.5" />
                                            Terima
                                        </button>
                                        <button
                                            type="button"
                                            class="btn btn-sm border border-rose-200 bg-white text-rose-600 hover:bg-rose-50 focus-visible:ring-rose-500"
                                            @click="askReject(trx)"
                                        >
                                            <X class="h-3.5 w-3.5" />
                                            Tolak
                                        </button>
                                    </template>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Kartu (mobile) -->
            <ul v-if="rows.length" class="divide-y divide-slate-100 md:hidden">
                <li v-for="trx in rows" :key="trx.id" class="space-y-3 p-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="font-mono text-[11px] font-semibold text-slate-500">{{ trx.invoice_number }}</p>
                            <p class="mt-0.5 truncate text-sm font-bold text-slate-900">{{ trx.user?.name ?? '-' }}</p>
                            <p class="text-xs text-slate-500">
                                Kamar {{ trx.room?.room_number ?? '-' }} · {{ trx.rental_period?.name ?? '-' }}
                            </p>
                        </div>
                        <StatusBadge :status="trx.status" />
                    </div>

                    <div class="grid grid-cols-2 gap-2 rounded-xl bg-slate-50 p-3 text-xs">
                        <div>
                            <p class="text-slate-500">Nominal</p>
                            <p class="mt-0.5 font-bold text-slate-900">{{ formatRupiah(trx.amount) }}</p>
                        </div>
                        <div>
                            <p class="text-slate-500">Dikirim</p>
                            <p class="mt-0.5 font-semibold text-slate-700">{{ formatDateTime(trx.created_at) }}</p>
                        </div>
                        <div class="col-span-2">
                            <p class="text-slate-500">Periode sewa</p>
                            <p class="mt-0.5 font-semibold text-slate-700">
                                {{ formatDate(trx.period_start_date) }} – {{ formatDate(trx.period_end_date) }}
                            </p>
                        </div>
                    </div>

                    <p v-if="trx.status === 'rejected' && trx.rejection_reason" class="rounded-xl bg-rose-50 p-3 text-xs leading-relaxed text-rose-700">
                        <span class="font-bold">Alasan penolakan:</span> {{ trx.rejection_reason }}
                    </p>

                    <div class="flex flex-wrap gap-2">
                        <button type="button" class="btn-secondary btn-sm" @click="openProof(trx)">
                            <Eye class="h-3.5 w-3.5" />
                            Lihat Bukti
                        </button>
                        <template v-if="trx.status === 'pending'">
                            <button type="button" class="btn-primary btn-sm" @click="askApprove(trx)">
                                <Check class="h-3.5 w-3.5" />
                                Terima
                            </button>
                            <button
                                type="button"
                                class="btn btn-sm border border-rose-200 bg-white text-rose-600 hover:bg-rose-50"
                                @click="askReject(trx)"
                            >
                                <X class="h-3.5 w-3.5" />
                                Tolak
                            </button>
                        </template>
                    </div>
                </li>
            </ul>

            <Pagination v-if="rows.length" :paginator="transactions" />
        </div>

        <!-- Modal bukti -->
        <ProofModal v-model="proof.open" :transaction="proof.transaction" />

        <!-- Konfirmasi terima -->
        <ConfirmDialog
            v-model="approve.open"
            title="Terima pembayaran ini?"
            :message="approveMessage(approve.transaction)"
            confirm-label="Ya, terima pembayaran"
            tone="primary"
            :processing="approve.processing"
            @confirm="confirmApprove"
        />

        <!-- Modal tolak -->
        <Modal
            v-model="reject.open"
            title="Tolak Pembayaran"
            :description="reject.transaction ? `${reject.transaction.invoice_number} · ${reject.transaction.user?.name ?? ''} · ${formatRupiah(reject.transaction.amount)}` : ''"
            max-width="lg"
        >
            <form id="reject-form" class="space-y-4" @submit.prevent="confirmReject">
                <div class="flex items-start gap-3 rounded-2xl bg-rose-50 p-4 text-sm leading-relaxed text-rose-700">
                    <XCircle class="mt-0.5 h-5 w-5 shrink-0" />
                    <p>Penyewa akan melihat alasan penolakan ini di riwayat transaksinya dan dapat mengirim ulang bukti pembayaran yang benar.</p>
                </div>

                <div>
                    <label for="rejection_reason" class="form-label">Alasan penolakan <span class="text-rose-500">*</span></label>
                    <textarea
                        id="rejection_reason"
                        v-model="rejectForm.rejection_reason"
                        rows="4"
                        maxlength="500"
                        required
                        placeholder="Contoh: Nominal transfer kurang Rp50.000 dari harga sewa yang tertera."
                        class="form-input resize-none"
                        :class="{ 'form-input-error': rejectForm.errors.rejection_reason }"
                    ></textarea>
                    <div class="mt-1.5 flex items-center justify-between gap-3">
                        <p v-if="rejectForm.errors.rejection_reason" class="form-error !mt-0">{{ rejectForm.errors.rejection_reason }}</p>
                        <p v-else class="form-hint !mt-0">Wajib diisi, minimal 5 karakter.</p>
                        <span class="shrink-0 text-xs text-slate-400">{{ rejectForm.rejection_reason.length }}/500</span>
                    </div>
                </div>

                <div>
                    <p class="mb-2 text-xs font-semibold uppercase tracking-wider text-slate-500">Alasan cepat</p>
                    <div class="flex flex-wrap gap-2">
                        <button
                            v-for="reason in quickReasons"
                            :key="reason"
                            type="button"
                            class="rounded-full border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium text-slate-600 transition hover:border-rose-300 hover:bg-rose-50 hover:text-rose-700"
                            @click="rejectForm.rejection_reason = reason"
                        >
                            {{ reason }}
                        </button>
                    </div>
                </div>
            </form>

            <template #footer>
                <button type="button" class="btn-secondary" :disabled="rejectForm.processing" @click="reject.open = false">Batal</button>
                <button type="submit" form="reject-form" class="btn-danger" :disabled="rejectForm.processing">
                    <Loader2 v-if="rejectForm.processing" class="h-4 w-4 animate-spin" />
                    <XCircle v-else class="h-4 w-4" />
                    Tolak pembayaran
                </button>
            </template>
        </Modal>
    </AuthenticatedLayout>
</template>
