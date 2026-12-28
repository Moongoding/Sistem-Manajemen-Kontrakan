<script setup>
import { computed } from 'vue';
import { BedDouble, Clock3, Phone, UserRound, Wallet } from 'lucide-vue-next';
import DueBadge from './DueBadge.vue';
import { formatDate, formatRupiah } from '@/lib/format';

const props = defineProps({
    room: { type: Object, required: true },
});

const isOccupied = computed(() => props.room.status === 'terisi');
const monthlyPrice = computed(() => props.room.prices?.find((price) => price.duration_months === 1) ?? props.room.prices?.[0]);
</script>

<template>
    <article
        class="card relative flex flex-col overflow-hidden p-5 transition hover:-translate-y-0.5 hover:shadow-lg"
        :class="isOccupied ? 'border-emerald-200/80' : 'border-slate-200'"
    >
        <span
            class="absolute inset-x-0 top-0 h-1"
            :class="isOccupied ? 'bg-emerald-500' : room.tenant ? 'bg-amber-400' : 'bg-slate-200'"
        ></span>

        <div class="flex items-start justify-between gap-3">
            <div class="flex items-center gap-3">
                <div
                    class="flex h-11 w-11 items-center justify-center rounded-2xl"
                    :class="isOccupied ? 'bg-emerald-50 text-emerald-600' : 'bg-slate-100 text-slate-500'"
                >
                    <BedDouble class="h-5 w-5" />
                </div>
                <div>
                    <h3 class="text-lg font-extrabold text-slate-900">{{ room.room_number }}</h3>
                    <p class="text-xs text-slate-500">Lantai {{ room.floor ?? '-' }}</p>
                </div>
            </div>

            <span
                class="badge"
                :class="
                    isOccupied
                        ? 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20'
                        : 'bg-slate-100 text-slate-600 ring-1 ring-inset ring-slate-500/10'
                "
            >
                <span class="h-1.5 w-1.5 rounded-full" :class="isOccupied ? 'bg-emerald-500' : 'bg-slate-400'"></span>
                {{ isOccupied ? 'Terisi' : 'Kosong' }}
            </span>
        </div>

        <div class="mt-4 flex-1 space-y-3">
            <!-- Penyewa & jatuh tempo -->
            <template v-if="room.tenant">
                <div class="flex items-start gap-2.5">
                    <UserRound class="mt-0.5 h-4 w-4 shrink-0 text-slate-400" />
                    <div class="min-w-0">
                        <p class="truncate text-sm font-semibold text-slate-800">{{ room.tenant.name }}</p>
                        <p v-if="room.tenant.phone" class="flex items-center gap-1 text-xs text-slate-500">
                            <Phone class="h-3 w-3" /> {{ room.tenant.phone }}
                        </p>
                    </div>
                </div>

                <template v-if="room.tenancy">
                    <div class="flex flex-wrap items-center gap-2">
                        <DueBadge :tenancy="room.tenancy" />
                        <span
                            v-if="room.pending_transactions_count > 0"
                            class="badge bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/20"
                        >
                            <Clock3 class="h-3 w-3" />
                            {{ room.pending_transactions_count }} pembayaran menunggu
                        </span>
                    </div>
                    <p class="flex items-center gap-1.5 text-xs text-slate-500">
                        <Clock3 class="h-3.5 w-3.5" />
                        Jatuh tempo
                        <span class="font-semibold text-slate-700">{{ formatDate(room.tenancy.period_end_date) }}</span>
                    </p>
                </template>

                <p v-else class="rounded-xl bg-amber-50 px-3 py-2 text-xs font-medium leading-relaxed text-amber-800">
                    Sudah ter-mapping, menunggu pembayaran pertama yang disetujui.
                </p>
            </template>

            <p v-else class="rounded-xl bg-slate-50 px-3 py-2.5 text-sm text-slate-500">
                Belum ada penyewa. Kamar siap ditawarkan.
            </p>
        </div>

        <div class="mt-4 flex items-center justify-between border-t border-slate-100 pt-3">
            <span class="flex items-center gap-1.5 text-xs text-slate-500">
                <Wallet class="h-3.5 w-3.5" />
                {{ monthlyPrice ? `Mulai ${formatRupiah(monthlyPrice.price)} / ${monthlyPrice.duration_months} bln` : 'Harga belum diatur' }}
            </span>
        </div>
    </article>
</template>
