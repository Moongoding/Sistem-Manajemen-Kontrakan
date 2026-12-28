<script setup>
import { computed } from 'vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { BadgeCheck, BedDouble, CalendarDays, KeyRound, Loader2, Mail, Phone, Save, UserRound } from 'lucide-vue-next';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/Ui/PageHeader.vue';
import { formatDate, roleLabel } from '@/lib/format';

const props = defineProps({
    profile: { type: Object, required: true },
});

const page = usePage();
const authUser = computed(() => page.props.auth.user);

const profileForm = useForm({
    name: props.profile.name ?? '',
    email: props.profile.email ?? '',
    phone: props.profile.phone ?? '',
});

const passwordForm = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

function saveProfile() {
    profileForm.put('/profil', { preserveScroll: true });
}

function savePassword() {
    passwordForm.put('/profil/password', {
        preserveScroll: true,
        onSuccess: () => passwordForm.reset(),
    });
}
</script>

<template>
    <Head title="Profil Saya" />

    <AuthenticatedLayout title="Profil Saya">
        <PageHeader
            title="Profil Saya"
            description="Perbarui informasi akun dan kata sandi Anda."
        />

        <div class="grid gap-6 lg:grid-cols-[1.2fr,0.8fr]">
            <!-- Form profil -->
            <form class="card" @submit.prevent="saveProfile">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">Informasi Akun</h2>
                        <p class="mt-0.5 text-sm text-slate-500">Nama dan kontak ini digunakan pemilik untuk menghubungi Anda.</p>
                    </div>
                    <span class="badge bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20">
                        {{ roleLabel(profile.role) }}
                    </span>
                </div>

                <div class="space-y-5 p-5 sm:p-6">
                    <div>
                        <label for="name" class="form-label">Nama lengkap</label>
                        <div class="relative">
                            <UserRound class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                            <input
                                id="name"
                                v-model="profileForm.name"
                                type="text"
                                class="form-input pl-10"
                                :class="{ 'form-input-error': profileForm.errors.name }"
                                required
                            />
                        </div>
                        <p v-if="profileForm.errors.name" class="form-error">{{ profileForm.errors.name }}</p>
                    </div>

                    <div class="grid gap-5 sm:grid-cols-2">
                        <div>
                            <label for="email" class="form-label">Email</label>
                            <div class="relative">
                                <Mail class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                                <input
                                    id="email"
                                    v-model="profileForm.email"
                                    type="email"
                                    class="form-input pl-10"
                                    :class="{ 'form-input-error': profileForm.errors.email }"
                                    required
                                />
                            </div>
                            <p v-if="profileForm.errors.email" class="form-error">{{ profileForm.errors.email }}</p>
                        </div>

                        <div>
                            <label for="phone" class="form-label">Nomor WhatsApp</label>
                            <div class="relative">
                                <Phone class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                                <input
                                    id="phone"
                                    v-model="profileForm.phone"
                                    type="tel"
                                    class="form-input pl-10"
                                    :class="{ 'form-input-error': profileForm.errors.phone }"
                                    placeholder="0812xxxxxxxx"
                                />
                            </div>
                            <p v-if="profileForm.errors.phone" class="form-error">{{ profileForm.errors.phone }}</p>
                        </div>
                    </div>
                </div>

                <div class="flex justify-end border-t border-slate-100 bg-slate-50/60 px-5 py-4 sm:px-6">
                    <button type="submit" class="btn-primary" :disabled="profileForm.processing">
                        <Loader2 v-if="profileForm.processing" class="h-4 w-4 animate-spin" />
                        <Save v-else class="h-4 w-4" />
                        Simpan perubahan
                    </button>
                </div>
            </form>

            <!-- Info akun -->
            <div class="space-y-6">
                <div class="card p-5 sm:p-6">
                    <h2 class="card-title">Ringkasan Akun</h2>
                    <dl class="mt-4 space-y-3.5 text-sm">
                        <div class="flex items-center gap-3">
                            <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-slate-100 text-slate-500">
                                <BadgeCheck class="h-4 w-4" />
                            </span>
                            <div>
                                <dt class="text-xs text-slate-500">Role</dt>
                                <dd class="font-semibold text-slate-800">{{ roleLabel(profile.role) }}</dd>
                            </div>
                        </div>
                        <div v-if="profile.role === 'penyewa'" class="flex items-center gap-3">
                            <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-slate-100 text-slate-500">
                                <BedDouble class="h-4 w-4" />
                            </span>
                            <div>
                                <dt class="text-xs text-slate-500">Kamar ter-mapping</dt>
                                <dd class="font-semibold text-slate-800">
                                    {{ profile.room_number ? `Kamar ${profile.room_number}` : 'Belum ada kamar' }}
                                </dd>
                            </div>
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-slate-100 text-slate-500">
                                <CalendarDays class="h-4 w-4" />
                            </span>
                            <div>
                                <dt class="text-xs text-slate-500">Terdaftar sejak</dt>
                                <dd class="font-semibold text-slate-800">{{ profile.joined_at ?? '-' }}</dd>
                            </div>
                        </div>
                    </dl>
                </div>

                <form class="card" @submit.prevent="savePassword">
                    <div class="card-header">
                        <div>
                            <h2 class="card-title">Ubah Kata Sandi</h2>
                            <p class="mt-0.5 text-sm text-slate-500">Gunakan minimal 8 karakter yang sulit ditebak.</p>
                        </div>
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-slate-100 text-slate-500">
                            <KeyRound class="h-5 w-5" />
                        </span>
                    </div>

                    <div class="space-y-4 p-5 sm:p-6">
                        <div>
                            <label for="current_password" class="form-label">Kata sandi saat ini</label>
                            <input
                                id="current_password"
                                v-model="passwordForm.current_password"
                                type="password"
                                autocomplete="current-password"
                                class="form-input"
                                :class="{ 'form-input-error': passwordForm.errors.current_password }"
                                required
                            />
                            <p v-if="passwordForm.errors.current_password" class="form-error">{{ passwordForm.errors.current_password }}</p>
                        </div>

                        <div>
                            <label for="new_password" class="form-label">Kata sandi baru</label>
                            <input
                                id="new_password"
                                v-model="passwordForm.password"
                                type="password"
                                autocomplete="new-password"
                                class="form-input"
                                :class="{ 'form-input-error': passwordForm.errors.password }"
                                required
                            />
                            <p v-if="passwordForm.errors.password" class="form-error">{{ passwordForm.errors.password }}</p>
                        </div>

                        <div>
                            <label for="new_password_confirmation" class="form-label">Ulangi kata sandi baru</label>
                            <input
                                id="new_password_confirmation"
                                v-model="passwordForm.password_confirmation"
                                type="password"
                                autocomplete="new-password"
                                class="form-input"
                                required
                            />
                        </div>
                    </div>

                    <div class="flex justify-end border-t border-slate-100 bg-slate-50/60 px-5 py-4 sm:px-6">
                        <button type="submit" class="btn-dark" :disabled="passwordForm.processing">
                            <Loader2 v-if="passwordForm.processing" class="h-4 w-4 animate-spin" />
                            <KeyRound v-else class="h-4 w-4" />
                            Perbarui kata sandi
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
