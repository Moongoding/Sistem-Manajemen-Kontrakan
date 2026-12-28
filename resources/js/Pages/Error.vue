<script setup>
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { ArrowLeft, Home, ShieldAlert } from 'lucide-vue-next';

const props = defineProps({
    status: { type: Number, required: true },
});

const page = usePage();
const user = page.props.auth?.user ?? null;

const content = computed(() => {
    switch (props.status) {
        case 403:
            return {
                title: 'Akses ditolak',
                description:
                    'Halaman ini hanya dapat diakses oleh role tertentu. Jika Anda merasa seharusnya punya akses, silakan masuk dengan akun yang sesuai.',
            };
        case 404:
            return {
                title: 'Halaman tidak ditemukan',
                description: 'Alamat yang Anda buka tidak tersedia atau sudah dipindahkan.',
            };
        case 419:
            return {
                title: 'Sesi Anda telah berakhir',
                description: 'Muat ulang halaman lalu coba lagi. Demi keamanan, sesi yang menganggur terlalu lama akan diakhiri.',
            };
        case 429:
            return {
                title: 'Terlalu banyak permintaan',
                description: 'Tunggu beberapa saat sebelum mencoba lagi.',
            };
        default:
            return {
                title: 'Terjadi kesalahan pada server',
                description: 'Maaf, ada kendala saat memproses permintaan Anda. Silakan coba beberapa saat lagi.',
            };
    }
});

const homeLink = computed(() => {
    if (!user) return '/';
    return user.role === 'pemilik' ? '/pemilik/dashboard' : '/penyewa/dashboard';
});
</script>

<template>
    <Head :title="content.title" />

    <div class="flex min-h-screen items-center justify-center bg-slate-950 px-4 py-16 text-slate-200">
        <div class="w-full max-w-lg text-center">
            <Link href="/" class="inline-flex items-center gap-2.5">
                <span class="flex h-10 w-10 items-center justify-center rounded-2xl bg-emerald-500 text-slate-950">
                    <Home class="h-5 w-5" />
                </span>
                <span class="text-lg font-extrabold tracking-tight text-white">Kontrakan</span>
            </Link>

            <p class="mt-10 text-7xl font-extrabold tracking-tight text-emerald-400 sm:text-8xl">{{ status }}</p>
            <h1 class="mt-4 text-2xl font-extrabold tracking-tight text-white sm:text-3xl">{{ content.title }}</h1>
            <p class="mx-auto mt-3 max-w-md text-sm leading-relaxed text-slate-400 sm:text-base">
                {{ content.description }}
            </p>

            <div class="mt-8 flex flex-col justify-center gap-3 sm:flex-row">
                <Link :href="homeLink" class="btn-primary">
                    <Home class="h-4 w-4" />
                    {{ user ? 'Kembali ke dashboard' : 'Kembali ke beranda' }}
                </Link>
                <button type="button" class="btn border border-white/10 bg-white/5 text-white hover:bg-white/10" @click="history.back()">
                    <ArrowLeft class="h-4 w-4" />
                    Halaman sebelumnya
                </button>
            </div>

            <p v-if="status === 403" class="mt-8 inline-flex items-center gap-2 rounded-full border border-white/10 bg-white/5 px-4 py-2 text-xs text-slate-400">
                <ShieldAlert class="h-3.5 w-3.5 text-amber-400" />
                Role Anda saat ini: <span class="font-semibold text-slate-200">{{ user?.role === 'pemilik' ? 'Pemilik' : user ? 'Penyewa' : 'Tamu' }}</span>
            </p>
        </div>
    </div>
</template>
