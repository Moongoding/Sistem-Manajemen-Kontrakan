<script setup>
import { reactive, ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { CalendarRange, Loader2, Pencil, Plus, Save, Trash2 } from 'lucide-vue-next';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/Ui/PageHeader.vue';
import Modal from '@/Components/Ui/Modal.vue';
import ConfirmDialog from '@/Components/Ui/ConfirmDialog.vue';
import EmptyState from '@/Components/Ui/EmptyState.vue';

defineProps({
    periods: { type: Array, default: () => [] },
});

const presets = [1, 3, 6, 12];

const modal = reactive({ open: false, editing: null });
const form = useForm({
    name: '',
    duration_months: 1,
    is_active: true,
});

const deleteTarget = ref(null);
const deleting = ref(false);

function openCreate() {
    modal.editing = null;
    form.clearErrors();
    form.name = '1 Bulan';
    form.duration_months = 1;
    form.is_active = true;
    modal.open = true;
}

function openEdit(period) {
    modal.editing = period;
    form.clearErrors();
    form.name = period.name;
    form.duration_months = period.duration_months;
    form.is_active = period.is_active;
    modal.open = true;
}

function applyPreset(months) {
    form.duration_months = months;
    if (!form.name || /^\d+\s*Bulan$/i.test(form.name.trim())) {
        form.name = `${months} Bulan`;
    }
}

function syncNameFromDuration() {
    const months = Number(form.duration_months);
    if (form.name && !/^\d+\s*Bulan$/i.test(form.name.trim())) return;
    if (months >= 1 && months <= 12) form.name = `${months} Bulan`;
}

function submit() {
    const options = {
        preserveScroll: true,
        onSuccess: () => {
            modal.open = false;
        },
    };

    if (modal.editing) {
        form.put(`/pemilik/periode-sewa/${modal.editing.id}`, options);
    } else {
        form.post('/pemilik/periode-sewa', options);
    }
}

function confirmDelete() {
    if (!deleteTarget.value) return;

    deleting.value = true;
    router.delete(`/pemilik/periode-sewa/${deleteTarget.value.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            deleteTarget.value = null;
        },
        onFinish: () => {
            deleting.value = false;
        },
    });
}
</script>

<template>
    <Head title="Master Periode Sewa" />

    <AuthenticatedLayout title="Master Periode Sewa">
        <PageHeader
            title="Master Periode Sewa"
            description="Atur pilihan durasi sewa mulai dari 1 sampai 12 bulan. Periode yang nonaktif tidak muncul di formulir pembayaran penyewa, tetapi riwayat transaksi lama tetap tersimpan."
        >
            <template #actions>
                <button type="button" class="btn-primary" @click="openCreate">
                    <Plus class="h-4 w-4" />
                    Tambah Periode
                </button>
            </template>
        </PageHeader>

        <div class="card overflow-hidden">
            <EmptyState
                v-if="!periods.length"
                :icon="CalendarRange"
                title="Belum ada periode sewa"
                description="Tambahkan minimal satu periode, misalnya 1 Bulan, agar harga kamar bisa diatur."
            >
                <button type="button" class="btn-primary" @click="openCreate">
                    <Plus class="h-4 w-4" />
                    Tambah periode pertama
                </button>
            </EmptyState>

            <div v-else class="overflow-x-auto">
                <table class="min-w-[680px] w-full divide-y divide-slate-100 text-sm">
                    <thead class="bg-slate-50/80 text-left text-xs font-bold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Nama Periode</th>
                            <th class="px-4 py-3">Durasi</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3">Dipakai Harga</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="period in periods" :key="period.id" class="transition hover:bg-slate-50/60">
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-3">
                                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50 text-sm font-extrabold text-emerald-700">
                                        {{ period.duration_months }}
                                    </span>
                                    <div>
                                        <p class="font-bold text-slate-900">{{ period.name }}</p>
                                        <p class="text-xs text-slate-500">Periode sewa {{ period.duration_months }} bulan</p>
                                    </div>
                                </div>
                            </td>
                            <td class="whitespace-nowrap px-4 py-4 text-slate-700">{{ period.duration_months }} bulan</td>
                            <td class="px-4 py-4">
                                <span
                                    class="badge"
                                    :class="
                                        period.is_active
                                            ? 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20'
                                            : 'bg-slate-100 text-slate-500 ring-1 ring-inset ring-slate-500/10'
                                    "
                                >
                                    <span class="h-1.5 w-1.5 rounded-full" :class="period.is_active ? 'bg-emerald-500' : 'bg-slate-400'"></span>
                                    {{ period.is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="whitespace-nowrap px-4 py-4 text-slate-600">{{ period.prices_count }} kamar</td>
                            <td class="px-5 py-4">
                                <div class="flex justify-end gap-1.5">
                                    <button type="button" class="btn-secondary btn-sm" @click="openEdit(period)">
                                        <Pencil class="h-3.5 w-3.5" />
                                        Edit
                                    </button>
                                    <button
                                        type="button"
                                        class="btn btn-sm border border-rose-200 bg-white text-rose-600 hover:bg-rose-50 focus-visible:ring-rose-500"
                                        @click="deleteTarget = period"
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
        </div>

        <!-- Modal form -->
        <Modal
            v-model="modal.open"
            :title="modal.editing ? 'Edit Periode Sewa' : 'Tambah Periode Sewa'"
            description="Durasi dibatasi 1–12 bulan dan tidak boleh kembar antar periode."
            max-width="lg"
        >
            <form id="period-form" class="space-y-5" @submit.prevent="submit">
                <div>
                    <label for="duration_months" class="form-label">Durasi (bulan) <span class="text-rose-500">*</span></label>
                    <input
                        id="duration_months"
                        v-model.number="form.duration_months"
                        type="number"
                        min="1"
                        max="12"
                        step="1"
                        required
                        class="form-input"
                        :class="{ 'form-input-error': form.errors.duration_months }"
                        @input="syncNameFromDuration"
                    />
                    <p v-if="form.errors.duration_months" class="form-error">{{ form.errors.duration_months }}</p>
                    <div class="mt-2.5 flex flex-wrap gap-2">
                        <button
                            v-for="preset in presets"
                            :key="preset"
                            type="button"
                            class="rounded-full border px-3 py-1 text-xs font-semibold transition"
                            :class="
                                Number(form.duration_months) === preset
                                    ? 'border-emerald-500 bg-emerald-50 text-emerald-700'
                                    : 'border-slate-200 bg-white text-slate-600 hover:border-slate-300 hover:bg-slate-50'
                            "
                            @click="applyPreset(preset)"
                        >
                            {{ preset }} bulan
                        </button>
                    </div>
                </div>

                <div>
                    <label for="name" class="form-label">Nama periode <span class="text-rose-500">*</span></label>
                    <input
                        id="name"
                        v-model="form.name"
                        type="text"
                        maxlength="50"
                        required
                        placeholder="Contoh: 3 Bulan"
                        class="form-input"
                        :class="{ 'form-input-error': form.errors.name }"
                    />
                    <p class="form-hint">Nama ini yang akan tampil di pilihan periode pada formulir penyewa.</p>
                    <p v-if="form.errors.name" class="form-error">{{ form.errors.name }}</p>
                </div>

                <label class="flex cursor-pointer items-start gap-3 rounded-2xl border border-slate-200 bg-slate-50/70 p-4">
                    <input
                        v-model="form.is_active"
                        type="checkbox"
                        class="mt-0.5 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500"
                    />
                    <span>
                        <span class="block text-sm font-bold text-slate-800">Periode aktif</span>
                        <span class="mt-0.5 block text-xs leading-relaxed text-slate-500">
                            Nonaktifkan jika periode ini tidak ingin dipilih penyewa untuk pembayaran baru. Data harga dan transaksi lama tidak terhapus.
                        </span>
                    </span>
                </label>
                <p v-if="form.errors.is_active" class="form-error">{{ form.errors.is_active }}</p>
            </form>

            <template #footer>
                <button type="button" class="btn-secondary" :disabled="form.processing" @click="modal.open = false">Batal</button>
                <button type="submit" form="period-form" class="btn-primary" :disabled="form.processing">
                    <Loader2 v-if="form.processing" class="h-4 w-4 animate-spin" />
                    <Save v-else class="h-4 w-4" />
                    {{ modal.editing ? 'Simpan perubahan' : 'Tambah periode' }}
                </button>
            </template>
        </Modal>

        <!-- Konfirmasi hapus -->
        <ConfirmDialog
            :model-value="!!deleteTarget"
            title="Hapus periode sewa?"
            :message="
                deleteTarget
                    ? `Periode “${deleteTarget.name}” akan dihapus permanen. Penghapusan hanya berhasil jika periode belum dipakai oleh harga kamar atau transaksi apa pun.`
                    : ''
            "
            confirm-label="Ya, hapus periode"
            :processing="deleting"
            @update:model-value="(value) => { if (!value) deleteTarget = null; }"
            @confirm="confirmDelete"
        />
    </AuthenticatedLayout>
</template>
