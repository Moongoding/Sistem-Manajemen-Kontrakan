<script setup>
import { computed, onBeforeUnmount, watch } from 'vue';
import { X } from 'lucide-vue-next';

const props = defineProps({
    modelValue: { type: Boolean, default: false },
    title: { type: String, default: '' },
    description: { type: String, default: '' },
    maxWidth: { type: String, default: 'lg' },
    closeable: { type: Boolean, default: true },
});

const emit = defineEmits(['update:modelValue']);

const widths = {
    sm: 'sm:max-w-sm',
    md: 'sm:max-w-md',
    lg: 'sm:max-w-lg',
    xl: 'sm:max-w-xl',
    '2xl': 'sm:max-w-2xl',
    '3xl': 'sm:max-w-3xl',
    '4xl': 'sm:max-w-4xl',
};

const widthClass = computed(() => widths[props.maxWidth] ?? widths.lg);

function close() {
    if (props.closeable) {
        emit('update:modelValue', false);
    }
}

function onKeydown(event) {
    if (event.key === 'Escape') {
        close();
    }
}

watch(
    () => props.modelValue,
    (open) => {
        if (typeof document === 'undefined') return;

        document.body.style.overflow = open ? 'hidden' : '';

        if (open) {
            window.addEventListener('keydown', onKeydown);
        } else {
            window.removeEventListener('keydown', onKeydown);
        }
    },
);

onBeforeUnmount(() => {
    if (typeof document === 'undefined') return;
    document.body.style.overflow = '';
    window.removeEventListener('keydown', onKeydown);
});
</script>

<template>
    <Teleport to="body">
        <Transition
            enter-active-class="transition duration-150 ease-out"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition duration-100 ease-in"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div
                v-if="modelValue"
                class="fixed inset-0 z-50 flex items-end justify-center sm:items-center sm:p-4"
                role="dialog"
                aria-modal="true"
            >
                <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm" @click="close"></div>

                <div
                    class="relative z-10 flex max-h-[92vh] w-full animate-pop-in flex-col overflow-hidden rounded-t-3xl bg-white shadow-2xl sm:rounded-2xl"
                    :class="widthClass"
                >
                    <div class="flex items-start justify-between gap-4 border-b border-slate-100 px-5 py-4 sm:px-6">
                        <div class="min-w-0">
                            <h2 class="text-base font-bold text-slate-900 sm:text-lg">{{ title }}</h2>
                            <p v-if="description" class="mt-0.5 text-sm text-slate-500">{{ description }}</p>
                        </div>
                        <button
                            v-if="closeable"
                            type="button"
                            class="-mr-1 shrink-0 rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-600"
                            aria-label="Tutup"
                            @click="close"
                        >
                            <X class="h-5 w-5" />
                        </button>
                    </div>

                    <div class="thin-scroll flex-1 overflow-y-auto px-5 py-5 sm:px-6">
                        <slot />
                    </div>

                    <div
                        v-if="$slots.footer"
                        class="flex flex-col-reverse gap-2 border-t border-slate-100 bg-slate-50/70 px-5 py-4 sm:flex-row sm:justify-end sm:px-6"
                    >
                        <slot name="footer" />
                    </div>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>
