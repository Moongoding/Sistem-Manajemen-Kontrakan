<script setup>
import { computed } from 'vue';
import { statusMeta } from '@/lib/format';

const props = defineProps({
    status: { type: String, required: true },
});

const meta = computed(() => statusMeta(props.status));
</script>

<template>
    <span class="badge" :class="meta.badge">
        <span class="h-1.5 w-1.5 rounded-full" :class="meta.dot"></span>
        {{ meta.label }}
    </span>
</template>
