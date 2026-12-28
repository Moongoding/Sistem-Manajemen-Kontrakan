<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';

const props = defineProps({
    label: { type: String, required: true },
    value: { type: [Number, String], required: true },
    hint: { type: String, default: '' },
    icon: { type: [Object, Function], default: null },
    tone: { type: String, default: 'slate' },
    href: { type: String, default: null },
});

const tones = {
    emerald: { icon: 'bg-emerald-50 text-emerald-600', accent: 'text-emerald-600' },
    slate: { icon: 'bg-slate-100 text-slate-600', accent: 'text-slate-900' },
    amber: { icon: 'bg-amber-50 text-amber-600', accent: 'text-amber-600' },
    rose: { icon: 'bg-rose-50 text-rose-600', accent: 'text-rose-600' },
    indigo: { icon: 'bg-indigo-50 text-indigo-600', accent: 'text-indigo-600' },
};

const tone = computed(() => tones[props.tone] ?? tones.slate);
</script>

<template>
    <component
        :is="href ? Link : 'div'"
        :href="href"
        class="card group flex flex-col gap-4 p-5 transition"
        :class="href ? 'hover:-translate-y-0.5 hover:border-slate-300 hover:shadow-lg' : ''"
    >
        <div class="flex items-start justify-between gap-3">
            <p class="text-sm font-semibold text-slate-500">{{ label }}</p>
            <span
                v-if="icon"
                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl"
                :class="tone.icon"
            >
                <component :is="icon" class="h-5 w-5" />
            </span>
        </div>
        <div>
            <p class="text-3xl font-extrabold tracking-tight" :class="tone.accent">{{ value }}</p>
            <p v-if="hint" class="mt-1 text-xs leading-relaxed text-slate-500">{{ hint }}</p>
        </div>
    </component>
</template>
