<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight } from 'lucide-vue-next';

const props = defineProps({
    paginator: { type: Object, required: true },
});

// Mendukung dua bentuk payload:
// 1. LengthAwarePaginator (->through())  : { current_page, prev_page_url, next_page_url, links: [...] }
// 2. Paginated Resource Collection        : { data, links: {first,last,prev,next}, meta: { links: [...] } }
const meta = computed(() => props.paginator?.meta ?? props.paginator ?? {});
const pageLinks = computed(() => meta.value.links ?? props.paginator?.links ?? []);
const pages = computed(() => pageLinks.value.filter((link) => /^\d+$/.test(String(link.label).trim())));
const prevUrl = computed(() => props.paginator?.prev_page_url ?? pageLinks.value[0]?.url ?? null);
const nextUrl = computed(
    () => props.paginator?.next_page_url ?? pageLinks.value[pageLinks.value.length - 1]?.url ?? null,
);
const hasPages = computed(() => (meta.value.last_page ?? 1) > 1);
</script>

<template>
    <div
        v-if="hasPages"
        class="flex flex-col items-center justify-between gap-3 border-t border-slate-100 px-5 py-4 sm:flex-row"
    >
        <p class="text-xs text-slate-500">
            Menampilkan
            <span class="font-semibold text-slate-700">{{ meta.from }}–{{ meta.to }}</span>
            dari
            <span class="font-semibold text-slate-700">{{ meta.total }}</span>
            data
        </p>

        <nav class="flex items-center gap-1" aria-label="Navigasi halaman">
            <component
                :is="prevUrl ? Link : 'span'"
                :href="prevUrl || undefined"
                preserve-scroll
                class="inline-flex h-9 items-center gap-1 rounded-lg px-2.5 text-sm font-medium transition"
                :class="prevUrl ? 'text-slate-600 hover:bg-slate-100' : 'cursor-not-allowed text-slate-300'"
            >
                <ChevronLeft class="h-4 w-4" />
                <span class="hidden sm:inline">Sebelumnya</span>
            </component>

            <template v-for="(link, index) in pages" :key="index">
                <Link
                    v-if="link.url"
                    :href="link.url"
                    preserve-scroll
                    class="inline-flex h-9 min-w-9 items-center justify-center rounded-lg px-2.5 text-sm font-semibold transition"
                    :class="link.active ? 'bg-slate-900 text-white' : 'text-slate-600 hover:bg-slate-100'"
                    :aria-current="link.active ? 'page' : undefined"
                >
                    {{ link.label }}
                </Link>
                <span
                    v-else
                    class="inline-flex h-9 min-w-9 items-center justify-center px-1 text-sm text-slate-400"
                >
                    {{ link.label }}
                </span>
            </template>

            <component
                :is="nextUrl ? Link : 'span'"
                :href="nextUrl || undefined"
                preserve-scroll
                class="inline-flex h-9 items-center gap-1 rounded-lg px-2.5 text-sm font-medium transition"
                :class="nextUrl ? 'text-slate-600 hover:bg-slate-100' : 'cursor-not-allowed text-slate-300'"
            >
                <span class="hidden sm:inline">Berikutnya</span>
                <ChevronRight class="h-4 w-4" />
            </component>
        </nav>
    </div>
</template>
