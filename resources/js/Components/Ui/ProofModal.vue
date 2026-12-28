<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { ExternalLink, FileText, Image as ImageIcon, Loader2 } from 'lucide-vue-next';
import Modal from './Modal.vue';
import { formatDateTime, formatRupiah } from '@/lib/format';

const props = defineProps({
    modelValue: { type: Boolean, default: false },
    transaction: { type: Object, default: null },
});

const emit = defineEmits(['update:modelValue']);

const loading = ref(true);
const failed = ref(false);
let fallbackTimer = null;

const isPdf = computed(() => props.transaction?.proof_type === 'pdf');
const fileName = computed(() => {
    if (!props.transaction) return 'bukti';
    return `bukti-${props.transaction.invoice_number}.${isPdf.value ? 'pdf' : 'jpg'}`;
});

function resetPreview() {
    loading.value = true;
    failed.value = false;

    if (fallbackTimer) window.clearTimeout(fallbackTimer);
    // Sebagian browser tidak memicu event load pada iframe PDF; jangan biarkan overlay menggantung.
    fallbackTimer = window.setTimeout(() => {
        loading.value = false;
    }, 4000);
}

function onLoaded() {
    loading.value = false;
    if (fallbackTimer) window.clearTimeout(fallbackTimer);
}

function onFailed() {
    loading.value = false;
    failed.value = true;
    if (fallbackTimer) window.clearTimeout(fallbackTimer);
}

watch(
    () => [props.modelValue, props.transaction?.id],
    ([open]) => {
        if (open) resetPreview();
    },
);

onBeforeUnmount(() => {
    if (fallbackTimer) window.clearTimeout(fallbackTimer);
});
</script>

<template>
    <Modal
        :model-value="modelValue"
        :title="`Bukti Pembayaran ${transaction?.invoice_number ?? ''}`"
        description="Pastikan nominal, tujuan transfer, dan tanggal sesuai dengan pengajuan."
        max-width="3xl"
        @update:model-value="emit('update:modelValue', $event)"
    >
        <div v-if="transaction" class="space-y-5">
            <!-- Ringkasan transaksi -->
            <dl class="grid grid-cols-2 gap-3 rounded-2xl bg-slate-50 p-4 text-sm sm:grid-cols-4">
                <div>
                    <dt class="text-xs font-medium text-slate-500">Penyewa</dt>
                    <dd class="mt-0.5 font-semibold text-slate-800">{{ transaction.user?.name ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-slate-500">Kamar</dt>
                    <dd class="mt-0.5 font-semibold text-slate-800">{{ transaction.room?.room_number ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-slate-500">Periode</dt>
                    <dd class="mt-0.5 font-semibold text-slate-800">{{ transaction.rental_period?.name ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-slate-500">Nominal</dt>
                    <dd class="mt-0.5 font-semibold text-emerald-700">{{ formatRupiah(transaction.amount) }}</dd>
                </div>
                <div class="col-span-2">
                    <dt class="text-xs font-medium text-slate-500">Periode sewa yang diajukan</dt>
                    <dd class="mt-0.5 font-semibold text-slate-800">
                        {{ formatDateTime(transaction.period_start_date).split(',')[0] }} –
                        {{ formatDateTime(transaction.period_end_date).split(',')[0] }}
                    </dd>
                </div>
                <div class="col-span-2">
                    <dt class="text-xs font-medium text-slate-500">Dikirim pada</dt>
                    <dd class="mt-0.5 font-semibold text-slate-800">{{ formatDateTime(transaction.created_at) }}</dd>
                </div>
            </dl>

            <!-- Preview bukti -->
            <div class="relative overflow-hidden rounded-2xl border border-slate-200 bg-slate-100">
                <div
                    v-if="loading"
                    class="absolute inset-0 z-10 flex items-center justify-center bg-slate-100/80"
                >
                    <Loader2 class="h-7 w-7 animate-spin text-emerald-600" />
                </div>

                <div
                    v-if="failed"
                    class="flex flex-col items-center justify-center gap-2 px-6 py-16 text-center"
                >
                    <component :is="isPdf ? FileText : ImageIcon" class="h-10 w-10 text-slate-400" />
                    <p class="text-sm font-semibold text-slate-700">Pratinjau tidak dapat ditampilkan di sini.</p>
                    <p class="text-xs text-slate-500">
                        File tetap tersimpan dengan aman. Gunakan tombol di bawah untuk membukanya di tab baru.
                    </p>
                </div>

                <img
                    v-else-if="!isPdf"
                    :key="transaction.proof_url"
                    :src="transaction.proof_url"
                    :alt="`Bukti pembayaran ${transaction.invoice_number}`"
                    class="mx-auto max-h-[60vh] w-auto object-contain"
                    @load="onLoaded"
                    @error="onFailed"
                />

                <iframe
                    v-else
                    :key="transaction.proof_url"
                    :src="transaction.proof_url"
                    :title="`Bukti pembayaran ${transaction.invoice_number}`"
                    class="h-[60vh] w-full bg-white"
                    @load="onLoaded"
                ></iframe>
            </div>

            <p v-if="isPdf && !failed" class="text-xs text-slate-500">
                Jika dokumen PDF tidak tampil pada perangkat Anda, klik
                <span class="font-semibold text-slate-700">Buka di tab baru</span> di bawah ini.
            </p>
        </div>

        <template #footer>
            <a
                v-if="transaction"
                :href="transaction.proof_url"
                target="_blank"
                rel="noopener"
                class="btn-secondary"
            >
                <ExternalLink class="h-4 w-4" />
                Buka di tab baru
            </a>
            <button type="button" class="btn-dark" @click="emit('update:modelValue', false)">Tutup</button>
        </template>
    </Modal>
</template>
