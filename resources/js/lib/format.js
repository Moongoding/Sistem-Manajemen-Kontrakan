const MONTHS = [
    'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
    'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
];

const MONTHS_SHORT = [
    'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
    'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des',
];

/**
 * Ubah "2026-12-28" / "2026-12-28 10:00:00" menjadi Date lokal (tanpa pergeseran zona waktu).
 */
export function parseDate(value) {
    if (!value) return null;
    if (value instanceof Date) return value;

    const normalized = String(value).replace(' ', 'T');
    const date = new Date(normalized);

    return Number.isNaN(date.getTime()) ? null : date;
}

/** Rp 750.000 */
export function formatRupiah(value) {
    const number = Number(value ?? 0);

    return 'Rp ' + new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(number);
}

/** 28 Desember 2026 */
export function formatDate(value, { short = false } = {}) {
    const date = parseDate(value);
    if (!date) return '-';

    const months = short ? MONTHS_SHORT : MONTHS;

    return `${date.getDate()} ${months[date.getMonth()]} ${date.getFullYear()}`;
}

/** 28 Des 2026, 10:15 */
export function formatDateTime(value, { short = true } = {}) {
    const date = parseDate(value);
    if (!date) return '-';

    const months = short ? MONTHS_SHORT : MONTHS;
    const hours = String(date.getHours()).padStart(2, '0');
    const minutes = String(date.getMinutes()).padStart(2, '0');

    return `${date.getDate()} ${months[date.getMonth()]} ${date.getFullYear()}, ${hours}:${minutes}`;
}

/** Label hari yang ramah dibaca: "hari ini", "besok", "3 hari lagi", "5 hari lalu". */
export function relativeDays(days) {
    if (days === null || days === undefined) return '-';
    if (days === 0) return 'hari ini';
    if (days === 1) return 'besok';
    if (days > 1) return `${days} hari lagi`;
    if (days === -1) return '1 hari lalu';

    return `${Math.abs(days)} hari lalu`;
}

/** "1 Bulan" untuk 1, "3 Bulan" untuk 3, dst. */
export function periodLabel(months) {
    return `${months} Bulan`;
}

export function initials(name) {
    if (!name) return '?';

    return name
        .split(' ')
        .filter(Boolean)
        .slice(0, 2)
        .map((part) => part[0].toUpperCase())
        .join('');
}

export function roleLabel(role) {
    return role === 'pemilik' ? 'Pemilik' : 'Penyewa';
}

/** Kelas & label untuk status transaksi. */
export function statusMeta(status) {
    switch (status) {
        case 'approved':
            return {
                label: 'Disetujui',
                badge: 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20',
                dot: 'bg-emerald-500',
            };
        case 'rejected':
            return {
                label: 'Ditolak',
                badge: 'bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-600/20',
                dot: 'bg-rose-500',
            };
        case 'pending':
        default:
            return {
                label: 'Menunggu Verifikasi',
                badge: 'bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/20',
                dot: 'bg-amber-500',
            };
    }
}

/** Kelas & label untuk kondisi jatuh tempo. */
export function dueMeta(state) {
    switch (state) {
        case 'terlambat':
            return {
                label: 'Lewat jatuh tempo',
                badge: 'bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-600/20',
                tone: 'rose',
            };
        case 'jatuh_tempo':
            return {
                label: 'Jatuh tempo dekat',
                badge: 'bg-amber-50 text-amber-800 ring-1 ring-inset ring-amber-600/25',
                tone: 'amber',
            };
        case 'aman':
        default:
            return {
                label: 'Aman',
                badge: 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20',
                tone: 'emerald',
            };
    }
}
