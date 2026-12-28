<script setup>
import { computed, ref, watch } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import {
    AlarmClock,
    BedDouble,
    CalendarRange,
    History,
    LayoutDashboard,
    Menu,
    ReceiptText,
    Tags,
    UserRound,
    Users,
    X,
} from 'lucide-vue-next';
import SidebarContent from './SidebarContent.vue';
import FlashMessages from '@/Components/Ui/FlashMessages.vue';
import { roleLabel } from '@/lib/format';

const props = defineProps({
    title: { type: String, default: '' },
});

const page = usePage();
const user = computed(() => page.props.auth.user);
const badges = computed(() => page.props.badges ?? {});
const currentPath = computed(() => (page.url || '/').split('?')[0]);

const mobileOpen = ref(false);
const logoutProcessing = ref(false);

watch(currentPath, () => {
    mobileOpen.value = false;
});

const sections = computed(() => {
    if (user.value?.role === 'pemilik') {
        const dueTotal = (badges.value.due ?? 0) + (badges.value.overdue ?? 0);

        return [
            {
                label: 'Menu Utama',
                items: [
                    { label: 'Dashboard', href: '/pemilik/dashboard', icon: LayoutDashboard },
                    {
                        label: 'Transaksi',
                        href: '/pemilik/transaksi',
                        icon: ReceiptText,
                        badge: badges.value.pending || null,
                        badgeClass: 'bg-amber-400 text-slate-950',
                    },
                    {
                        label: 'Jatuh Tempo',
                        href: '/pemilik/jatuh-tempo',
                        icon: AlarmClock,
                        badge: dueTotal || null,
                        badgeClass: badges.value.overdue ? 'bg-rose-500 text-white' : 'bg-amber-400 text-slate-950',
                    },
                    { label: 'Mapping Penyewa', href: '/pemilik/mapping', icon: Users },
                ],
            },
            {
                label: 'Master Data',
                items: [
                    { label: 'Kamar', href: '/pemilik/kamar', icon: BedDouble },
                    { label: 'Harga Sewa', href: '/pemilik/harga', icon: Tags },
                    { label: 'Periode Sewa', href: '/pemilik/periode-sewa', icon: CalendarRange },
                ],
            },
            {
                label: 'Lainnya',
                items: [
                    { label: 'Log Auto-Release', href: '/pemilik/log-auto-release', icon: History },
                    { label: 'Profil Saya', href: '/profil', icon: UserRound },
                ],
            },
        ];
    }

    return [
        {
            label: 'Menu Penyewa',
            items: [
                { label: 'Dashboard', href: '/penyewa/dashboard', icon: LayoutDashboard },
                { label: 'Transaksi & Pembayaran', href: '/penyewa/transaksi', icon: ReceiptText },
                { label: 'Profil Saya', href: '/profil', icon: UserRound },
            ],
        },
    ];
});

function logout() {
    router.post('/logout', {}, {
        onStart: () => {
            logoutProcessing.value = true;
        },
        onFinish: () => {
            logoutProcessing.value = false;
        },
    });
}
</script>

<template>
    <div class="min-h-screen bg-slate-50">
        <!-- Sidebar desktop -->
        <aside class="fixed inset-y-0 left-0 z-40 hidden w-72 bg-slate-900 lg:block">
            <SidebarContent
                :user="user"
                :sections="sections"
                :current-path="currentPath"
                :logout-processing="logoutProcessing"
                @logout="logout"
            />
        </aside>

        <!-- Drawer mobile -->
        <Transition
            enter-active-class="transition duration-200 ease-out"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition duration-150 ease-in"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div v-if="mobileOpen" class="fixed inset-0 z-50 lg:hidden">
                <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm" @click="mobileOpen = false"></div>
                <div class="absolute inset-y-0 left-0 flex w-[290px] max-w-[85vw] animate-fade-in flex-col bg-slate-900 shadow-2xl">
                    <button
                        type="button"
                        class="absolute right-3 top-4 z-10 rounded-lg p-2 text-slate-400 transition hover:bg-white/10 hover:text-white"
                        aria-label="Tutup menu"
                        @click="mobileOpen = false"
                    >
                        <X class="h-5 w-5" />
                    </button>
                    <SidebarContent
                        :user="user"
                        :sections="sections"
                        :current-path="currentPath"
                        :logout-processing="logoutProcessing"
                        @navigate="mobileOpen = false"
                        @logout="logout"
                    />
                </div>
            </div>
        </Transition>

        <!-- Konten -->
        <div class="flex min-h-screen flex-col lg:pl-72">
            <header class="sticky top-0 z-30 flex h-16 items-center gap-3 border-b border-slate-200/70 bg-white/85 px-4 backdrop-blur sm:px-6 lg:px-8">
                <button
                    type="button"
                    class="-ml-1 rounded-xl p-2 text-slate-600 transition hover:bg-slate-100 lg:hidden"
                    aria-label="Buka menu"
                    @click="mobileOpen = true"
                >
                    <Menu class="h-5 w-5" />
                </button>

                <div class="min-w-0 flex-1">
                    <p class="hidden truncate text-sm font-semibold text-slate-500 sm:block">{{ title }}</p>
                    <p class="truncate text-base font-extrabold tracking-tight text-slate-900 sm:hidden">Kontrakan</p>
                </div>

                <span class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-600">
                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                    {{ roleLabel(user.role) }}
                </span>
            </header>

            <main class="mx-auto w-full max-w-7xl flex-1 px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
                <slot />
            </main>
        </div>

        <FlashMessages />
    </div>
</template>
