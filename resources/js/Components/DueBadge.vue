<script setup>
import { computed } from 'vue';
import { dueMeta } from '@/lib/format';

const props = defineProps({
    tenancy: { type: Object, required: true },
});

const meta = computed(() => dueMeta(props.tenancy.due_state));

const dotClass = computed(
    () =>
        ({
            rose: 'bg-rose-500',
            amber: 'bg-amber-500',
            emerald: 'bg-emerald-500',
        })[meta.value.tone] ?? 'bg-slate-400',
);

const label = computed(() => {
    const { due_state: state, days_remaining: days, days_overdue: overdue } = props.tenancy;

    if (state === 'terlambat') return `Lewat ${overdue} hari`;
    if (state === 'jatuh_tempo') return days === 0 ? 'Jatuh tempo hari ini' : `Jatuh tempo H-${days}`;

    return `Aman · sisa ${days} hari`;
});
</script>

<template>
    <span class="badge" :class="meta.badge">
        <span class="h-1.5 w-1.5 rounded-full" :class="dotClass"></span>
        {{ label }}
    </span>
</template>
