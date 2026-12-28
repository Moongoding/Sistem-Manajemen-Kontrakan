<script setup>
import { ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import {
    AlarmClock,
    ArrowRight,
    BedDouble,
    CalendarClock,
    Check,
    ClipboardList,
    Copy,
    History,
    LayoutDashboard,
    Lock,
    ReceiptText,
    ShieldCheck,
    Sparkles,
    Upload,
    Users,
    Wallet,
} from 'lucide-vue-next';

const copied = ref('');

const features = [
    {
        icon: LayoutDashboard,
        title: 'Dashboard monitoring',
        text: 'Ringkasan total kamar, kamar terisi/kosong, pembayaran menunggu verifikasi, dan daftar jatuh tempo dalam satu layar.',
    },
    {
        icon: ReceiptText,
        title: 'Verifikasi manual',
        text: 'Penyewa mengunggah bukti transfer (JPG, PNG, atau PDF maks. 2 MB), pemilik memeriksa lalu menerima atau menolak dengan alasan.',
    },
    {
        icon: AlarmClock,
        title: 'Alert jatuh tempo H-7',
        text: 'Penyewa yang akan jatuh tempo dalam 7 hari ke depan langsung ditandai, begitu pula yang sudah melewati jatuh tempo.',
    },
    {
        icon: ClipboardList,
        title: 'Master data lengkap',
        text: 'Periode sewa 1–12 bulan, kamar, harga per kamar per periode, hingga mapping penyewa ke kamar — semuanya bisa diatur dari UI.',
    },
    {
        icon: History,
        title: 'Auto-release 14 hari',
        text: 'Kamar yang lewat jatuh tempo lebih dari 14 hari tanpa pembayaran disetujui otomatis dikosongkan dan dicatat di log.',
    },
    {
        icon: ShieldCheck,
        title: 'Aman & berbasis role',
        text: 'Dua role (pemilik & penyewa) dipisahkan middleware. Bukti pembayaran hanya bisa diakses oleh pihak yang berhak.',
    },
];

const steps = [
    { title: 'Pemilik menyiapkan data', text: 'Atur periode sewa, kamar, harga tiap kamar, lalu mapping penyewa ke kamar yang tersedia.' },
    { title: 'Penyewa mengirim pembayaran', text: 'Pilih periode sewa, nominal muncul otomatis dari master harga, unggah bukti transfer.' },
    { title: 'Pemilik memverifikasi', text: 'Periksa bukti transfer, lalu terima (kamar otomatis terisi + jatuh tempo terhitung) atau tolak dengan alasan.' },
    { title: 'Sistem menjaga otomatis', text: 'Alert H-7 mengingatkan perpanjangan; kamar yang telat lebih dari 14 hari dilepas otomatis oleh scheduler.' },
];

const demoAccounts = [
    {
        role: 'Pemilik (Admin)',
        email: 'pemilik@kontrakan.test',
        password: 'password',
        description: 'Akses dashboard monitoring, verifikasi pembayaran, jatuh tempo, master data, dan mapping penyewa.',
        accent: 'emerald',
    },
    {
        role: 'Penyewa (Tenant)',
        email: 'penyewa@kontrakan.test',
        password: 'password',
        description: 'Akun Andi Pratama — kamar A-01, masa sewa aktif dengan jatuh tempo H-5 untuk mencoba alert.',
        accent: 'sky',
    },
];

async function copy(text, key) {
    try {
        await navigator.clipboard.writeText(text);
        copied.value = key;
        window.setTimeout(() => {
            if (copied.value === key) copied.value = '';
        }, 1800);
    } catch {
        copied.value = '';
    }
}
</script>

<template>
    <Head title="Sistem Manajemen Kontrakan" />

    <div class="min-h-screen bg-slate-950 text-slate-200">
        <!-- Navigasi -->
        <header class="sticky top-0 z-40 border-b border-white/5 bg-slate-950/80 backdrop-blur">
            <div class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-4 px-4 sm:px-6">
                <a href="#atas" class="flex items-center gap-2.5">
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-500 text-slate-950">
                        <BedDouble class="h-5 w-5" />
                    </span>
                    <span class="text-base font-extrabold tracking-tight text-white">Kontrakan</span>
                </a>

                <nav class="hidden items-center gap-7 text-sm font-medium text-slate-400 md:flex">
                    <a href="#fitur" class="transition hover:text-white">Fitur</a>
                    <a href="#alur" class="transition hover:text-white">Cara Kerja</a>
                    <a href="#demo" class="transition hover:text-white">Akun Demo</a>
                </nav>

                <div class="flex items-center gap-2">
                    <Link
                        href="/login"
                        class="rounded-xl px-3.5 py-2 text-sm font-semibold text-slate-200 transition hover:bg-white/5 hover:text-white"
                    >
                        Masuk
                    </Link>
                    <Link
                        href="/register"
                        class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-500 px-3.5 py-2 text-sm font-bold text-slate-950 transition hover:bg-emerald-400"
                    >
                        Daftar
                        <ArrowRight class="h-4 w-4" />
                    </Link>
                </div>
            </div>
        </header>

        <main id="atas">
            <!-- Hero -->
            <section class="relative overflow-hidden">
                <div class="pointer-events-none absolute -left-32 top-0 h-96 w-96 rounded-full bg-emerald-500/20 blur-3xl"></div>
                <div class="pointer-events-none absolute -right-24 top-40 h-96 w-96 rounded-full bg-sky-500/10 blur-3xl"></div>

                <div class="relative mx-auto grid max-w-6xl items-center gap-14 px-4 pb-20 pt-14 sm:px-6 lg:grid-cols-[1.05fr,0.95fr] lg:pb-28 lg:pt-20">
                    <div>
                        <span class="inline-flex items-center gap-2 rounded-full border border-emerald-400/20 bg-emerald-400/10 px-3 py-1.5 text-xs font-semibold text-emerald-300">
                            <Sparkles class="h-3.5 w-3.5" />
                            Proyek Portofolio · Laravel 11 + Vue 3 + Inertia
                        </span>

                        <h1 class="mt-6 text-4xl font-extrabold leading-[1.1] tracking-tight text-white sm:text-5xl lg:text-[3.4rem]">
                            Kelola kontrakan rapi,
                            <span class="text-emerald-400">tanpa payment gateway.</span>
                        </h1>

                        <p class="mt-6 max-w-xl text-base leading-relaxed text-slate-400 sm:text-lg">
                            Sistem manajemen kontrakan untuk pemilik dan penyewa: pantau kamar, verifikasi bukti
                            transfer manual, ingatkan jatuh tempo H-7, dan lepas kamar telat bayar secara otomatis
                            setelah 14 hari.
                        </p>

                        <div class="mt-8 flex flex-col gap-3 sm:flex-row">
                            <Link href="/login" class="btn-primary h-12 px-6 text-base">
                                Masuk ke aplikasi
                                <ArrowRight class="h-4 w-4" />
                            </Link>
                            <a href="#demo" class="btn h-12 border border-white/10 bg-white/5 px-6 text-base text-white hover:bg-white/10">
                                Lihat akun demo
                            </a>
                        </div>

                        <dl class="mt-10 grid max-w-lg grid-cols-3 gap-4">
                            <div class="rounded-2xl border border-white/10 bg-white/[0.03] px-4 py-3.5">
                                <dt class="text-2xl font-extrabold text-white">2</dt>
                                <dd class="mt-0.5 text-xs text-slate-400">Role pengguna</dd>
                            </div>
                            <div class="rounded-2xl border border-white/10 bg-white/[0.03] px-4 py-3.5">
                                <dt class="text-2xl font-extrabold text-white">10</dt>
                                <dd class="mt-0.5 text-xs text-slate-400">Kamar data demo</dd>
                            </div>
                            <div class="rounded-2xl border border-white/10 bg-white/[0.03] px-4 py-3.5">
                                <dt class="text-2xl font-extrabold text-white">14</dt>
                                <dd class="mt-0.5 text-xs text-slate-400">Hari masa tenggang</dd>
                            </div>
                        </dl>
                    </div>

                    <!-- Mock UI -->
                    <div class="relative mx-auto w-full max-w-lg">
                        <div class="absolute -inset-4 rounded-[2rem] bg-gradient-to-tr from-emerald-500/20 via-transparent to-sky-500/10 blur-2xl"></div>

                        <div class="relative rounded-3xl border border-white/10 bg-slate-900/90 p-5 shadow-2xl shadow-black/40 backdrop-blur">
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Dashboard Pemilik</p>
                                    <p class="mt-0.5 text-sm font-bold text-white">Ringkasan Hari Ini</p>
                                </div>
                                <span class="rounded-full bg-emerald-400/10 px-2.5 py-1 text-[11px] font-bold text-emerald-300">Live</span>
                            </div>

                            <div class="mt-4 grid grid-cols-2 gap-3">
                                <div class="rounded-2xl bg-white/[0.04] p-3.5">
                                    <p class="text-[11px] text-slate-400">Kamar terisi</p>
                                    <p class="mt-1 text-2xl font-extrabold text-emerald-400">6<span class="text-sm font-semibold text-slate-500">/10</span></p>
                                </div>
                                <div class="rounded-2xl bg-white/[0.04] p-3.5">
                                    <p class="text-[11px] text-slate-400">Menunggu verifikasi</p>
                                    <p class="mt-1 text-2xl font-extrabold text-amber-400">3</p>
                                </div>
                            </div>

                            <div class="mt-4 space-y-2.5">
                                <div class="flex items-center gap-3 rounded-2xl border border-amber-400/20 bg-amber-400/[0.07] p-3">
                                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-amber-400/15 text-amber-300">
                                        <AlarmClock class="h-4 w-4" />
                                    </span>
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate text-xs font-bold text-white">A-01 · Andi Pratama</p>
                                        <p class="text-[11px] text-amber-200/80">Jatuh tempo H-5 · 17 Jan 2027</p>
                                    </div>
                                    <span class="rounded-full bg-amber-400 px-2 py-0.5 text-[10px] font-extrabold text-slate-950">H-5</span>
                                </div>

                                <div class="flex items-center gap-3 rounded-2xl border border-white/5 bg-white/[0.03] p-3">
                                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-emerald-400/10 text-emerald-300">
                                        <Upload class="h-4 w-4" />
                                    </span>
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate text-xs font-bold text-white">Siti Rahmawati · Perpanjangan 3 bulan</p>
                                        <p class="text-[11px] text-slate-400">Bukti transfer PDF · Rp 2.280.000</p>
                                    </div>
                                    <span class="rounded-full bg-white/10 px-2 py-0.5 text-[10px] font-bold text-slate-200">Pending</span>
                                </div>

                                <div class="flex items-center gap-3 rounded-2xl border border-rose-400/20 bg-rose-400/[0.06] p-3">
                                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-rose-400/10 text-rose-300">
                                        <History class="h-4 w-4" />
                                    </span>
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate text-xs font-bold text-white">A-05 · Agus Setiawan</p>
                                        <p class="text-[11px] text-rose-200/80">Telat 20 hari · siap di-auto-release</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Fitur -->
            <section id="fitur" class="border-t border-white/5 bg-slate-900/40 py-20">
                <div class="mx-auto max-w-6xl px-4 sm:px-6">
                    <div class="max-w-2xl">
                        <p class="text-sm font-bold uppercase tracking-widest text-emerald-400">Fitur utama</p>
                        <h2 class="mt-3 text-3xl font-extrabold tracking-tight text-white sm:text-4xl">
                            Semua yang dibutuhkan pengelola kontrakan kecil
                        </h2>
                        <p class="mt-4 text-base leading-relaxed text-slate-400">
                            Masalah nyata yang diselesaikan: pencatatan sewa yang masih manual di buku tulis atau
                            chat WhatsApp, bukti transfer yang tercecer, dan kamar telat bayar yang lupa ditagih.
                        </p>
                    </div>

                    <div class="mt-12 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                        <article
                            v-for="feature in features"
                            :key="feature.title"
                            class="rounded-2xl border border-white/10 bg-white/[0.03] p-6 transition hover:border-emerald-400/30 hover:bg-white/[0.05]"
                        >
                            <span class="flex h-11 w-11 items-center justify-center rounded-2xl bg-emerald-400/10 text-emerald-300">
                                <component :is="feature.icon" class="h-5 w-5" />
                            </span>
                            <h3 class="mt-4 text-base font-bold text-white">{{ feature.title }}</h3>
                            <p class="mt-2 text-sm leading-relaxed text-slate-400">{{ feature.text }}</p>
                        </article>
                    </div>
                </div>
            </section>

            <!-- Cara kerja -->
            <section id="alur" class="py-20">
                <div class="mx-auto max-w-6xl px-4 sm:px-6">
                    <div class="max-w-2xl">
                        <p class="text-sm font-bold uppercase tracking-widest text-emerald-400">Alur bisnis</p>
                        <h2 class="mt-3 text-3xl font-extrabold tracking-tight text-white sm:text-4xl">
                            Dari transfer manual sampai kamar siap disewa lagi
                        </h2>
                    </div>

                    <ol class="mt-12 grid gap-5 md:grid-cols-2 lg:grid-cols-4">
                        <li
                            v-for="(step, index) in steps"
                            :key="step.title"
                            class="relative rounded-2xl border border-white/10 bg-slate-900/60 p-6"
                        >
                            <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-500 text-sm font-extrabold text-slate-950">
                                {{ index + 1 }}
                            </span>
                            <h3 class="mt-4 text-base font-bold text-white">{{ step.title }}</h3>
                            <p class="mt-2 text-sm leading-relaxed text-slate-400">{{ step.text }}</p>
                        </li>
                    </ol>

                    <div class="mt-8 flex flex-col gap-3 rounded-2xl border border-emerald-400/20 bg-emerald-400/[0.06] p-5 text-sm leading-relaxed text-emerald-100/90 sm:flex-row sm:items-center">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-400/15 text-emerald-300">
                            <CalendarClock class="h-5 w-5" />
                        </span>
                        <p>
                            <span class="font-bold text-white">Aturan auto-release:</span>
                            kamar dilepas otomatis pada H+15 setelah jatuh tempo (masa tenggang 14 hari terlewati)
                            jika tidak ada pembayaran berstatus <span class="font-semibold text-white">approved</span>.
                            Command <code class="rounded bg-slate-950/60 px-1.5 py-0.5 text-xs text-emerald-300">php artisan rooms:auto-release</code>
                            dijadwalkan berjalan setiap hari.
                        </p>
                    </div>
                </div>
            </section>

            <!-- Akun demo -->
            <section id="demo" class="border-t border-white/5 bg-slate-900/40 py-20">
                <div class="mx-auto max-w-6xl px-4 sm:px-6">
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                        <div class="max-w-2xl">
                            <p class="text-sm font-bold uppercase tracking-widest text-emerald-400">Coba langsung</p>
                            <h2 class="mt-3 text-3xl font-extrabold tracking-tight text-white sm:text-4xl">Akun demo</h2>
                            <p class="mt-3 text-base leading-relaxed text-slate-400">
                                Jalankan <code class="rounded bg-white/5 px-1.5 py-0.5 text-sm text-emerald-300">php artisan migrate:fresh --seed</code>
                                terlebih dahulu, lalu masuk dengan salah satu akun berikut.
                            </p>
                        </div>
                        <Link href="/login" class="btn-primary shrink-0">
                            Buka halaman masuk
                            <ArrowRight class="h-4 w-4" />
                        </Link>
                    </div>

                    <div class="mt-10 grid gap-5 md:grid-cols-2">
                        <article
                            v-for="account in demoAccounts"
                            :key="account.email"
                            class="rounded-2xl border border-white/10 bg-slate-900/70 p-6"
                        >
                            <div class="flex items-center gap-3">
                                <span
                                    class="flex h-11 w-11 items-center justify-center rounded-2xl"
                                    :class="account.accent === 'emerald' ? 'bg-emerald-400/10 text-emerald-300' : 'bg-sky-400/10 text-sky-300'"
                                >
                                    <Users v-if="account.accent === 'emerald'" class="h-5 w-5" />
                                    <Wallet v-else class="h-5 w-5" />
                                </span>
                                <h3 class="text-lg font-bold text-white">{{ account.role }}</h3>
                            </div>
                            <p class="mt-3 text-sm leading-relaxed text-slate-400">{{ account.description }}</p>

                            <dl class="mt-5 space-y-2.5">
                                <div class="flex items-center justify-between gap-3 rounded-xl bg-white/[0.04] px-4 py-2.5">
                                    <div class="min-w-0">
                                        <dt class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Email</dt>
                                        <dd class="truncate font-mono text-sm text-white">{{ account.email }}</dd>
                                    </div>
                                    <button
                                        type="button"
                                        class="inline-flex shrink-0 items-center gap-1.5 rounded-lg px-2.5 py-1.5 text-xs font-semibold text-slate-300 transition hover:bg-white/10 hover:text-white"
                                        @click="copy(account.email, account.email)"
                                    >
                                        <component :is="copied === account.email ? Check : Copy" class="h-3.5 w-3.5" />
                                        {{ copied === account.email ? 'Tersalin' : 'Salin' }}
                                    </button>
                                </div>
                                <div class="flex items-center justify-between gap-3 rounded-xl bg-white/[0.04] px-4 py-2.5">
                                    <div>
                                        <dt class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Kata sandi</dt>
                                        <dd class="font-mono text-sm text-white">{{ account.password }}</dd>
                                    </div>
                                    <span class="inline-flex items-center gap-1.5 text-xs text-slate-500">
                                        <Lock class="h-3.5 w-3.5" /> sama untuk semua akun demo
                                    </span>
                                </div>
                            </dl>
                        </article>
                    </div>

                    <p class="mt-6 text-xs leading-relaxed text-slate-500">
                        Akun penyewa lain untuk menguji skenario: <span class="text-slate-300">siti@</span>,
                        <span class="text-slate-300">rudi@</span>, <span class="text-slate-300">dewi@</span>,
                        <span class="text-slate-300">agus@</span>, <span class="text-slate-300">nabila@</span>, dan
                        <span class="text-slate-300">bayu@kontrakan.test</span> (belum punya kamar) — semua dengan kata sandi
                        <span class="font-mono text-slate-300">password</span>.
                    </p>
                </div>
            </section>
        </main>

        <footer class="border-t border-white/5 py-8">
            <div class="mx-auto flex max-w-6xl flex-col items-center justify-between gap-3 px-4 text-sm text-slate-500 sm:flex-row sm:px-6">
                <p>© {{ new Date().getFullYear() }} Sistem Manajemen Kontrakan · Proyek portofolio.</p>
                <p class="flex items-center gap-2">
                    <span>Laravel 11</span><span>·</span><span>Vue 3</span><span>·</span><span>Inertia</span><span>·</span><span>Tailwind CSS</span><span>·</span><span>MySQL</span>
                </p>
            </div>
        </footer>
    </div>
</template>
