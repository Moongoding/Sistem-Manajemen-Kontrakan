<script setup>
import { AlertTriangle, Loader2 } from 'lucide-vue-next';
import Modal from './Modal.vue';

defineProps({
    modelValue: { type: Boolean, default: false },
    title: { type: String, default: 'Konfirmasi' },
    message: { type: String, default: '' },
    confirmLabel: { type: String, default: 'Ya, lanjutkan' },
    cancelLabel: { type: String, default: 'Batal' },
    tone: { type: String, default: 'danger' },
    processing: { type: Boolean, default: false },
});

const emit = defineEmits(['update:modelValue', 'confirm']);
</script>

<template>
    <Modal
        :model-value="modelValue"
        :title="title"
        max-width="md"
        :closeable="!processing"
        @update:model-value="emit('update:modelValue', $event)"
    >
        <div class="flex gap-4">
            <div
                class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl"
                :class="tone === 'danger' ? 'bg-rose-50 text-rose-600' : 'bg-amber-50 text-amber-600'"
            >
                <AlertTriangle class="h-5 w-5" />
            </div>
            <p class="pt-1 text-sm leading-relaxed text-slate-600">{{ message }}</p>
        </div>

        <template #footer>
            <button
                type="button"
                class="btn-secondary"
                :disabled="processing"
                @click="emit('update:modelValue', false)"
            >
                {{ cancelLabel }}
            </button>
            <button
                type="button"
                :class="tone === 'danger' ? 'btn-danger' : 'btn-primary'"
                :disabled="processing"
                @click="emit('confirm')"
            >
                <Loader2 v-if="processing" class="h-4 w-4 animate-spin" />
                {{ confirmLabel }}
            </button>
        </template>
    </Modal>
</template>
