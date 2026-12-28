<script setup>
import { ref, watch } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { CheckCircle2, X, XCircle } from 'lucide-vue-next';

const page = usePage();
const toasts = ref([]);
let counter = 0;

function dismiss(id) {
    toasts.value = toasts.value.filter((toast) => toast.id !== id);
}

function push(type, message) {
    const id = ++counter;
    // Hindari toast duplikat dengan pesan yang sama.
    toasts.value = [...toasts.value.filter((toast) => toast.message !== message), { id, type, message }];
    window.setTimeout(() => dismiss(id), 6000);
}

watch(
    () => page.props.flash,
    (flash) => {
        if (!flash) return;
        if (flash.success) push('success', flash.success);
        if (flash.error) push('error', flash.error);
    },
    { immediate: true },
);
</script>

<template>
    <Teleport to="body">
        <div
            class="pointer-events-none fixed inset-x-0 top-4 z-[70] flex flex-col items-center gap-2 px-4 sm:items-end sm:px-6"
            aria-live="polite"
        >
            <TransitionGroup
                enter-active-class="transition duration-200 ease-out"
                enter-from-class="-translate-y-2 opacity-0"
                leave-active-class="transition duration-150 ease-in"
                leave-to-class="translate-y-2 opacity-0"
            >
                <div
                    v-for="toast in toasts"
                    :key="toast.id"
                    class="pointer-events-auto flex w-full max-w-md items-start gap-3 rounded-2xl border bg-white px-4 py-3 shadow-xl shadow-slate-900/10"
                    :class="toast.type === 'success' ? 'border-emerald-200' : 'border-rose-200'"
                >
                    <CheckCircle2
                        v-if="toast.type === 'success'"
                        class="mt-0.5 h-5 w-5 shrink-0 text-emerald-500"
                    />
                    <XCircle v-else class="mt-0.5 h-5 w-5 shrink-0 text-rose-500" />

                    <p class="flex-1 text-sm font-medium leading-relaxed text-slate-700">{{ toast.message }}</p>

                    <button
                        type="button"
                        class="-mr-1 rounded-lg p-1 text-slate-400 transition hover:bg-slate-100 hover:text-slate-600"
                        aria-label="Tutup notifikasi"
                        @click="dismiss(toast.id)"
                    >
                        <X class="h-4 w-4" />
                    </button>
                </div>
            </TransitionGroup>
        </div>
    </Teleport>
</template>
