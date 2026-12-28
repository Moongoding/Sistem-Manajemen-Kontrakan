<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import { BedDouble, LogOut, ShieldCheck } from 'lucide-vue-next';
import { initials } from '@/lib/format';

const props = defineProps({
    user: { type: Object, required: true },
    sections: { type: Array, required: true },
    currentPath: { type: String, default: '/' },
    logoutProcessing: { type: Boolean, default: false },
});

const emit = defineEmits(['navigate', 'logout']);

function isActive(item) {
    if (item.exact) return props.currentPath === item.href;
    return props.currentPath === item.href || props.currentPath.startsWith(item.href + '/');
}

const roleDescription = computed(() =>
    props.user.role === 'pemilik' ? 'Pemilik Kontrakan' : 'Penyewa',
);
</script>

<template>
    <div class="flex h-full flex-col">
        <!-- Brand -->
        <div class="flex h-16 shrink-0 items-center gap-3 px-5">
            <span class="flex h-10 w-10 items-center justify-center rounded-2xl bg-emerald-500 text-slate-950 shadow-lg shadow-emerald-500/25">
                <BedDouble class="h-5 w-5" />
            </span>
            <div class="leading-tight">
                <p class="text-base font-extrabold tracking-tight text-white">Kontrakan</p>
                <p class="text-[11px] font-medium uppercase tracking-wider text-slate-400">Sistem Manajemen</p>
            </div>
        </div>

        <!-- Navigasi -->
        <nav class="thin-scroll flex-1 space-y-6 overflow-y-auto px-3 py-4">
            <div v-for="section in sections" :key="section.label">
                <p class="mb-2 px-3 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                    {{ section.label }}
                </p>
                <ul class="space-y-1">
                    <li v-for="item in section.items" :key="item.href">
                        <Link
                            :href="item.href"
                            class="group flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold transition"
                            :class="
                                isActive(item)
                                    ? 'bg-emerald-500/15 text-emerald-300 ring-1 ring-inset ring-emerald-400/20'
                                    : 'text-slate-300 hover:bg-white/5 hover:text-white'
                            "
                            :aria-current="isActive(item) ? 'page' : undefined"
                            @click="emit('navigate')"
                        >
                            <component
                                :is="item.icon"
                                class="h-[18px] w-[18px] shrink-0"
                                :class="isActive(item) ? 'text-emerald-300' : 'text-slate-400 group-hover:text-slate-200'"
                            />
                            <span class="flex-1 truncate">{{ item.label }}</span>
                            <span
                                v-if="item.badge"
                                class="inline-flex min-w-[22px] items-center justify-center rounded-full px-1.5 py-0.5 text-[11px] font-bold"
                                :class="item.badgeClass || 'bg-amber-400/90 text-slate-950'"
                            >
                                {{ item.badge }}
                            </span>
                        </Link>
                    </li>
                </ul>
            </div>
        </nav>

        <!-- Akun -->
        <div class="shrink-0 border-t border-white/10 p-3">
            <div class="flex items-center gap-3 rounded-2xl bg-white/5 p-3">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-500/20 text-sm font-bold text-emerald-300">
                    {{ initials(user.name) }}
                </span>
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-semibold text-white">{{ user.name }}</p>
                    <p class="flex items-center gap-1 truncate text-xs text-slate-400">
                        <ShieldCheck class="h-3 w-3 shrink-0" />
                        {{ roleDescription }}
                    </p>
                </div>
                <button
                    type="button"
                    class="rounded-lg p-2 text-slate-400 transition hover:bg-white/10 hover:text-rose-300 disabled:opacity-50"
                    title="Keluar"
                    aria-label="Keluar dari akun"
                    :disabled="logoutProcessing"
                    @click="emit('logout')"
                >
                    <LogOut class="h-4 w-4" />
                </button>
            </div>
        </div>
    </div>
</template>
