<script setup>
import { ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Eye, EyeOff, Loader2, Lock, Mail, Phone, UserPlus, UserRound } from 'lucide-vue-next';
import GuestLayout from '@/Layouts/GuestLayout.vue';

const form = useForm({
    name: '',
    email: '',
    phone: '',
    password: '',
    password_confirmation: '',
});

const showPassword = ref(false);

function submit() {
    form.post('/register', {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
}
</script>

<template>
    <Head title="Daftar Penyewa" />

    <GuestLayout
        title="Daftar sebagai penyewa"
        subtitle="Buat akun untuk mengirim pembayaran sewa. Setelah terdaftar, pemilik akan melakukan mapping kamar ke akun Anda."
    >
        <form class="space-y-5" @submit.prevent="submit">
            <div>
                <label for="name" class="form-label">Nama lengkap</label>
                <div class="relative">
                    <UserRound class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                    <input
                        id="name"
                        v-model="form.name"
                        type="text"
                        name="name"
                        autocomplete="name"
                        required
                        autofocus
                        placeholder="Contoh: Bayu Nugroho"
                        class="form-input pl-10"
                        :class="{ 'form-input-error': form.errors.name }"
                    />
                </div>
                <p v-if="form.errors.name" class="form-error">{{ form.errors.name }}</p>
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="email" class="form-label">Email</label>
                    <div class="relative">
                        <Mail class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                        <input
                            id="email"
                            v-model="form.email"
                            type="email"
                            name="email"
                            autocomplete="email"
                            required
                            placeholder="nama@email.com"
                            class="form-input pl-10"
                            :class="{ 'form-input-error': form.errors.email }"
                        />
                    </div>
                    <p v-if="form.errors.email" class="form-error">{{ form.errors.email }}</p>
                </div>

                <div>
                    <label for="phone" class="form-label">Nomor WhatsApp</label>
                    <div class="relative">
                        <Phone class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                        <input
                            id="phone"
                            v-model="form.phone"
                            type="tel"
                            name="phone"
                            autocomplete="tel"
                            required
                            placeholder="0812xxxxxxxx"
                            class="form-input pl-10"
                            :class="{ 'form-input-error': form.errors.phone }"
                        />
                    </div>
                    <p v-if="form.errors.phone" class="form-error">{{ form.errors.phone }}</p>
                </div>
            </div>

            <div>
                <label for="password" class="form-label">Kata sandi</label>
                <div class="relative">
                    <Lock class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                    <input
                        id="password"
                        v-model="form.password"
                        :type="showPassword ? 'text' : 'password'"
                        name="password"
                        autocomplete="new-password"
                        required
                        placeholder="Minimal 8 karakter"
                        class="form-input pl-10 pr-11"
                        :class="{ 'form-input-error': form.errors.password }"
                    />
                    <button
                        type="button"
                        class="absolute right-2 top-1/2 -translate-y-1/2 rounded-lg p-2 text-slate-400 transition hover:bg-slate-100 hover:text-slate-600"
                        :aria-label="showPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                        @click="showPassword = !showPassword"
                    >
                        <component :is="showPassword ? EyeOff : Eye" class="h-4 w-4" />
                    </button>
                </div>
                <p v-if="form.errors.password" class="form-error">{{ form.errors.password }}</p>
            </div>

            <div>
                <label for="password_confirmation" class="form-label">Ulangi kata sandi</label>
                <div class="relative">
                    <Lock class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                    <input
                        id="password_confirmation"
                        v-model="form.password_confirmation"
                        :type="showPassword ? 'text' : 'password'"
                        name="password_confirmation"
                        autocomplete="new-password"
                        required
                        placeholder="Ketik ulang kata sandi"
                        class="form-input pl-10"
                    />
                </div>
            </div>

            <button type="submit" class="btn-primary h-12 w-full text-base" :disabled="form.processing">
                <Loader2 v-if="form.processing" class="h-4 w-4 animate-spin" />
                <UserPlus v-else class="h-4 w-4" />
                Buat akun penyewa
            </button>
        </form>

        <p class="mt-6 text-center text-sm text-slate-500">
            Sudah punya akun?
            <Link href="/login" class="font-bold text-emerald-700 transition hover:text-emerald-800">Masuk di sini</Link>
        </p>
    </GuestLayout>
</template>
