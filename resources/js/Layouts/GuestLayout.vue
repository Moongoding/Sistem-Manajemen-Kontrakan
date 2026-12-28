<script setup>
import { Link } from '@inertiajs/vue3';
import { ArrowLeft, BedDouble, CalendarClock, ShieldCheck, Wallet } from 'lucide-vue-next';
import FlashMessages from '@/Components/Ui/FlashMessages.vue';

defineProps({
    title: { type: String, default: '' },
    subtitle: { type: String, default: '' },
});

const perks = [
    {
        icon: ShieldCheck,
        title: 'Verifikasi manual yang transparan',
        text: 'Unggah bukti transfer, pemilik memeriksa, status langsung terlihat.',
    },
    {
        icon: CalendarClock,
        title: 'Pengingat jatuh tempo H-7',
        text: 'Tidak ada lagi kontrakan yang lupa diperpanjang atau telat dibayar.',
    },
    {
        icon: Wallet,
        title: 'Tanpa payment gateway',
        text: 'Tetap pakai transfer bank biasa, pencatatan rapi dan otomatis.',
    },
];
</script>

<template>
    <div class="flex min-h-screen bg-slate-50">
        <!-- Panel kiri (desktop) -->
        <div class="relative hidden w-[46%] flex-col justify-between overflow-hidden bg-slate-950 p-10 text-white lg:flex xl:p-14">
            <div class="pointer-events-none absolute -left-24 top-1/3 h-96 w-96 rounded-full bg-emerald-500/20 blur-3xl"></div>
            <div class="pointer-events-none absolute -right-24 -top-24 h-80 w-80 rounded-full bg-teal-400/10 blur-3xl"></div>

            <Link href="/" class="relative flex items-center gap-3">
                <span class="flex h-11 w-11 items-center justify-center rounded-2xl bg-emerald-500 text-slate-950 shadow-lg shadow-emerald-500/30">
                    <BedDouble class="h-6 w-6" />
                </span>
                <div class="leading-tight">
                    <p class="text-lg font-extrabold tracking-tight">Kontrakan</p>
                    <p class="text-[11px] font-medium uppercase tracking-wider text-slate-400">Sistem Manajemen</p>
                </div>
            </Link>

            <div class="relative max-w-md">
                <p class="text-sm font-semibold uppercase tracking-widest text-emerald-400">Kelola kontrakan tanpa ribet</p>
                <h1 class="mt-4 text-3xl font-extrabold leading-tight tracking-tight xl:text-4xl">
                    Semua kamar, penyewa, dan pembayaran dalam satu tempat.
                </h1>

                <ul class="mt-10 space-y-5">
                    <li v-for="perk in perks" :key="perk.title" class="flex gap-4">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white/10 text-emerald-300">
                            <component :is="perk.icon" class="h-5 w-5" />
                        </span>
                        <div>
                            <p class="text-sm font-bold text-white">{{ perk.title }}</p>
                            <p class="mt-0.5 text-sm leading-relaxed text-slate-400">{{ perk.text }}</p>
                        </div>
                    </li>
                </ul>
            </div>

            <p class="relative text-xs text-slate-500">
                © {{ new Date().getFullYear() }} Sistem Manajemen Kontrakan · Proyek portofolio Laravel + Vue
            </p>
        </div>

        <!-- Panel kanan (form) -->
        <div class="flex flex-1 flex-col">
            <div class="flex items-center justify-between px-5 py-5 sm:px-8">
                <Link href="/" class="inline-flex items-center gap-2 text-sm font-semibold text-slate-500 transition hover:text-slate-800">
                    <ArrowLeft class="h-4 w-4" />
                    Kembali ke beranda
                </Link>
                <Link href="/" class="flex items-center gap-2 lg:hidden">
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-500 text-slate-950">
                        <BedDouble class="h-5 w-5" />
                    </span>
                    <span class="text-base font-extrabold tracking-tight text-slate-900">Kontrakan</span>
                </Link>
            </div>

            <div class="flex flex-1 items-center justify-center px-5 pb-10 sm:px-8">
                <div class="w-full max-w-md">
                    <h2 class="text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">{{ title }}</h2>
                    <p class="mt-2 text-sm leading-relaxed text-slate-500">{{ subtitle }}</p>

                    <div class="mt-8">
                        <slot />
                    </div>
                </div>
            </div>
        </div>

        <FlashMessages />
    </div>
</template>
