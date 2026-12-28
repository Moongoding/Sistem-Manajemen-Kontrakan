<?php

namespace Database\Seeders;

use App\Models\RentalPeriod;
use App\Models\Room;
use App\Models\RoomPrice;
use App\Models\RoomReleaseLog;
use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Seeder data demo realistis dalam Bahasa Indonesia.
 *
 * Skenario yang dibangun (relatif terhadap tanggal hari ini):
 *  - 10 kamar: 6 terisi (A-01..A-05, B-01) dan 4 kosong (B-02..B-05).
 *  - A-01 (Andi)   : jatuh tempo H-5  -> memicu alert H-7.
 *  - A-02 (Siti)   : jatuh tempo H-20, ada pembayaran pending (bukti PDF) untuk diperpanjang 3 bulan.
 *  - A-03 (Rudi)   : jatuh tempo H-2, ada pembayaran pending perpanjangan 1 bulan.
 *  - A-04 (Dewi)   : lewat jatuh tempo 5 hari, ada pembayaran pending -> belum kena auto-release.
 *  - A-05 (Agus)   : lewat jatuh tempo 20 hari tanpa pembayaran disetujui -> kandidat auto-release.
 *  - B-01 (Nabila) : jatuh tempo H-7 (batas akhir alert).
 *  - Bayu          : penyewa baru yang belum punya kamar (untuk demo mapping).
 */
class DatabaseSeeder extends Seeder
{
    /** @var array<string, array<int, int>> [nomor kamar][durasi bulan] => harga */
    private array $prices = [];

    private int $invoiceSequence = 0;

    private int $proofSequence = 0;

    public function run(): void
    {
        $this->prepareProofDirectory();

        // Bersihkan riwayat transaksi agar seeder aman dijalankan ulang.
        RoomReleaseLog::query()->delete();
        Transaction::query()->delete();
        User::query()->where('role', User::ROLE_PENYEWA)->update(['room_id' => null]);

        $owner = User::updateOrCreate(
            ['email' => 'pemilik@kontrakan.test'],
            [
                'name' => 'Budi Santoso',
                'phone' => '081234567890',
                'password' => Hash::make('password'),
                'role' => User::ROLE_PEMILIK,
                'email_verified_at' => now(),
            ]
        );

        /* -------------------------------------------------------------
         | Master periode sewa
         * ----------------------------------------------------------- */
        $periods = collect([
            ['name' => '1 Bulan', 'duration_months' => 1],
            ['name' => '3 Bulan', 'duration_months' => 3],
            ['name' => '6 Bulan', 'duration_months' => 6],
            ['name' => '12 Bulan', 'duration_months' => 12],
        ])->mapWithKeys(function (array $data) {
            $period = RentalPeriod::updateOrCreate(
                ['duration_months' => $data['duration_months']],
                ['name' => $data['name'], 'is_active' => true]
            );

            return [$data['duration_months'] => $period];
        });

        /* -------------------------------------------------------------
         | Master kamar & harga
         * ----------------------------------------------------------- */
        $roomDefinitions = [
            ['room_number' => 'A-01', 'floor' => '1', 'base' => 750000, 'description' => 'Kamar sudut lantai 1 dekat area parkir, ventilasi dua sisi dan cukup terang.', 'facilities' => ['Kasur Springbed 120x200', 'Lemari Pakaian', 'Meja Belajar', 'Kipas Angin', 'Kamar Mandi Dalam']],
            ['room_number' => 'A-02', 'floor' => '1', 'base' => 800000, 'description' => 'Kamar lantai 1 menghadap taman kecil, cocok untuk pekerja kantoran.', 'facilities' => ['Kasur Springbed 120x200', 'Lemari Pakaian', 'Meja & Kursi', 'Kipas Angin', 'Kamar Mandi Dalam', 'WiFi']],
            ['room_number' => 'A-03', 'floor' => '1', 'base' => 850000, 'description' => 'Kamar lantai 1 dengan jendela besar dan colokan listrik di tiap sisi tempat tidur.', 'facilities' => ['Kasur Springbed 160x200', 'Lemari Pakaian', 'Meja Kerja', 'Kipas Angin', 'Kamar Mandi Dalam', 'WiFi']],
            ['room_number' => 'A-04', 'floor' => '1', 'base' => 900000, 'description' => 'Kamar lantai 1 paling dekat dengan dapur bersama dan area jemuran.', 'facilities' => ['Kasur Springbed 160x200', 'Lemari Pakaian', 'Meja Rias', 'AC 3/4 PK', 'Kamar Mandi Dalam', 'WiFi']],
            ['room_number' => 'A-05', 'floor' => '1', 'base' => 800000, 'description' => 'Kamar lantai 1 dekat pintu masuk, ideal untuk yang sering beraktivitas pagi.', 'facilities' => ['Kasur Springbed 120x200', 'Lemari Pakaian', 'Meja Belajar', 'Kipas Angin', 'Kamar Mandi Luar (dipakai 2 kamar)']],
            ['room_number' => 'B-01', 'floor' => '2', 'base' => 1000000, 'description' => 'Kamar lantai 2 dengan balkon kecil menghadap ke jalan, udara lebih sejuk.', 'facilities' => ['Kasur Springbed 160x200', 'Lemari Pakaian', 'Meja Kerja', 'AC 1 PK', 'Kamar Mandi Dalam', 'Water Heater', 'Balkon']],
            ['room_number' => 'B-02', 'floor' => '2', 'base' => 1100000, 'description' => 'Kamar lantai 2 paling luas, cocok untuk pasangan muda atau pekerja remote.', 'facilities' => ['Kasur Springbed 180x200', 'Lemari Pakaian 3 Pintu', 'Meja Kerja Besar', 'AC 1 PK', 'Kamar Mandi Dalam', 'Water Heater', 'WiFi']],
            ['room_number' => 'B-03', 'floor' => '2', 'base' => 1000000, 'description' => 'Kamar lantai 2 dengan jendela menghadap taman belakang, tenang dan tidak bising.', 'facilities' => ['Kasur Springbed 160x200', 'Lemari Pakaian', 'Meja Belajar', 'AC 3/4 PK', 'Kamar Mandi Dalam', 'WiFi']],
            ['room_number' => 'B-04', 'floor' => '2', 'base' => 1200000, 'description' => 'Kamar premium lantai 2 dengan area kerja terpisah dan balkon pribadi.', 'facilities' => ['Kasur Springbed 180x200', 'Lemari Pakaian 3 Pintu', 'Meja & Kursi Kerja', 'AC 1,5 PK', 'Kamar Mandi Dalam', 'Water Heater', 'Balkon', 'WiFi']],
            ['room_number' => 'B-05', 'floor' => '2', 'base' => 1150000, 'description' => 'Kamar lantai 2 dekat tangga dengan pencahayaan alami sepanjang hari.', 'facilities' => ['Kasur Springbed 160x200', 'Lemari Pakaian', 'Meja Kerja', 'AC 1 PK', 'Kamar Mandi Dalam', 'WiFi']],
        ];

        $rooms = collect();

        foreach ($roomDefinitions as $definition) {
            $room = Room::updateOrCreate(
                ['room_number' => $definition['room_number']],
                [
                    'floor' => $definition['floor'],
                    'description' => $definition['description'],
                    'facilities' => $definition['facilities'],
                    'status' => Room::STATUS_KOSONG,
                ]
            );
            $rooms->put($room->room_number, $room);

            // Harga per periode: 1 bulan = harga dasar, periode lebih panjang mendapat diskon.
            $discounts = [1 => 0, 3 => 0.05, 6 => 0.08, 12 => 0.12];

            foreach ($discounts as $months => $discount) {
                $raw = $definition['base'] * $months * (1 - $discount);
                $price = (int) (floor($raw / 1000) * 1000);

                RoomPrice::updateOrCreate(
                    ['room_id' => $room->id, 'rental_period_id' => $periods[$months]->id],
                    ['price' => $price]
                );

                $this->prices[$room->room_number][$months] = $price;
            }
        }

        /* -------------------------------------------------------------
         | Akun penyewa
         * ----------------------------------------------------------- */
        $tenants = [
            'andi' => ['name' => 'Andi Pratama', 'email' => 'penyewa@kontrakan.test', 'phone' => '081234567801'],
            'siti' => ['name' => 'Siti Rahmawati', 'email' => 'siti@kontrakan.test', 'phone' => '081234567802'],
            'rudi' => ['name' => 'Rudi Hartono', 'email' => 'rudi@kontrakan.test', 'phone' => '081234567803'],
            'dewi' => ['name' => 'Dewi Lestari', 'email' => 'dewi@kontrakan.test', 'phone' => '081234567804'],
            'agus' => ['name' => 'Agus Setiawan', 'email' => 'agus@kontrakan.test', 'phone' => '081234567805'],
            'nabila' => ['name' => 'Nabila Putri', 'email' => 'nabila@kontrakan.test', 'phone' => '081234567806'],
            'bayu' => ['name' => 'Bayu Nugroho', 'email' => 'bayu@kontrakan.test', 'phone' => '081234567807'],
        ];

        $users = [];

        foreach ($tenants as $key => $data) {
            $users[$key] = User::updateOrCreate(
                ['email' => $data['email']],
                [
                    'name' => $data['name'],
                    'phone' => $data['phone'],
                    'password' => Hash::make('password'),
                    'role' => User::ROLE_PENYEWA,
                    'email_verified_at' => now(),
                ]
            );
        }

        // Mapping penyewa ke kamar (users.room_id).
        $users['andi']->update(['room_id' => $rooms['A-01']->id]);
        $users['siti']->update(['room_id' => $rooms['A-02']->id]);
        $users['rudi']->update(['room_id' => $rooms['A-03']->id]);
        $users['dewi']->update(['room_id' => $rooms['A-04']->id]);
        $users['agus']->update(['room_id' => $rooms['A-05']->id]);
        $users['nabila']->update(['room_id' => $rooms['B-01']->id]);
        // Bayu sengaja dibiarkan tanpa kamar (belum di-mapping).

        $today = today();

        /* -------------------------------------------------------------
         | Transaksi — Andi (A-01), jatuh tempo H-5
         * ----------------------------------------------------------- */
        $andiCurrentEnd = $today->copy()->addDays(5);
        $andiCurrentStart = $this->periodStart($andiCurrentEnd, 1);

        // Riwayat lama: pernah ditolak karena nominal kurang.
        $andiRejectedStart = $andiCurrentStart->copy()->subMonthNoOverflow();
        $this->createTransaction($users['andi'], $rooms['A-01'], $periods[1], [
            'status' => Transaction::STATUS_REJECTED,
            'period_start_date' => $andiRejectedStart->toDateString(),
            'period_end_date' => $this->periodEnd($andiRejectedStart, 1)->toDateString(),
            'created_at' => $andiRejectedStart->copy()->subDays(2)->setTime(19, 12),
            'verified_at' => $andiRejectedStart->copy()->subDay()->setTime(8, 5),
            'verified_by' => $owner->id,
            'rejection_reason' => 'Nominal transfer kurang Rp50.000 dari harga sewa yang tertera. Mohon transfer sesuai nominal lalu unggah ulang bukti pembayaran.',
        ]);

        // Masa sewa lama (sudah lunas).
        $andiOldEnd = $andiCurrentStart->copy()->subDay();
        $andiOldStart = $this->periodStart($andiOldEnd, 1);
        $this->createTransaction($users['andi'], $rooms['A-01'], $periods[1], [
            'status' => Transaction::STATUS_APPROVED,
            'period_start_date' => $andiOldStart->toDateString(),
            'period_end_date' => $andiOldEnd->toDateString(),
            'created_at' => $andiOldStart->copy()->subDays(2)->setTime(9, 40),
            'verified_at' => $andiOldStart->copy()->subDay()->setTime(8, 15),
            'verified_by' => $owner->id,
        ]);

        // Masa sewa aktif: 1 bulan, jatuh tempo H-5.
        $this->createTransaction($users['andi'], $rooms['A-01'], $periods[1], [
            'status' => Transaction::STATUS_APPROVED,
            'period_start_date' => $andiCurrentStart->toDateString(),
            'period_end_date' => $andiCurrentEnd->toDateString(),
            'created_at' => $andiCurrentStart->copy()->subDays(2)->setTime(10, 5),
            'verified_at' => $andiCurrentStart->copy()->subDay()->setTime(8, 30),
            'verified_by' => $owner->id,
        ]);

        /* -------------------------------------------------------------
         | Transaksi — Siti (A-02), aktif 3 bulan (H-20) + pending perpanjangan 3 bulan (PDF)
         * ----------------------------------------------------------- */
        $sitiEnd = $today->copy()->addDays(20);
        $sitiStart = $this->periodStart($sitiEnd, 3);

        $this->createTransaction($users['siti'], $rooms['A-02'], $periods[3], [
            'status' => Transaction::STATUS_APPROVED,
            'period_start_date' => $sitiStart->toDateString(),
            'period_end_date' => $sitiEnd->toDateString(),
            'created_at' => $sitiStart->copy()->subDay()->setTime(13, 20),
            'verified_at' => $sitiStart->copy()->setTime(8, 45),
            'verified_by' => $owner->id,
        ]);

        $this->createTransaction($users['siti'], $rooms['A-02'], $periods[3], [
            'status' => Transaction::STATUS_PENDING,
            'period_start_date' => $sitiEnd->copy()->addDay()->toDateString(),
            'period_end_date' => $this->periodEnd($sitiEnd->copy()->addDay(), 3)->toDateString(),
            'created_at' => $today->copy()->subDay()->setTime(20, 10),
            'proof_format' => 'pdf',
        ]);

        /* -------------------------------------------------------------
         | Transaksi — Rudi (A-03), aktif 1 bulan (H-2) + pending perpanjangan 1 bulan
         * ----------------------------------------------------------- */
        $rudiEnd = $today->copy()->addDays(2);
        $rudiStart = $this->periodStart($rudiEnd, 1);

        $this->createTransaction($users['rudi'], $rooms['A-03'], $periods[1], [
            'status' => Transaction::STATUS_APPROVED,
            'period_start_date' => $rudiStart->toDateString(),
            'period_end_date' => $rudiEnd->toDateString(),
            'created_at' => $rudiStart->copy()->subDays(2)->setTime(15, 0),
            'verified_at' => $rudiStart->copy()->subDay()->setTime(9, 10),
            'verified_by' => $owner->id,
        ]);

        $this->createTransaction($users['rudi'], $rooms['A-03'], $periods[1], [
            'status' => Transaction::STATUS_PENDING,
            'period_start_date' => $rudiEnd->copy()->addDay()->toDateString(),
            'period_end_date' => $this->periodEnd($rudiEnd->copy()->addDay(), 1)->toDateString(),
            'created_at' => $today->copy()->subDays(1)->setTime(18, 35),
        ]);

        /* -------------------------------------------------------------
         | Transaksi — Dewi (A-04), lewat jatuh tempo 5 hari + pending perpanjangan
         * ----------------------------------------------------------- */
        $dewiEnd = $today->copy()->subDays(5);
        $dewiStart = $this->periodStart($dewiEnd, 1);

        $this->createTransaction($users['dewi'], $rooms['A-04'], $periods[1], [
            'status' => Transaction::STATUS_APPROVED,
            'period_start_date' => $dewiStart->toDateString(),
            'period_end_date' => $dewiEnd->toDateString(),
            'created_at' => $dewiStart->copy()->subDays(2)->setTime(11, 25),
            'verified_at' => $dewiStart->copy()->subDay()->setTime(8, 20),
            'verified_by' => $owner->id,
        ]);

        // Pembayaran perpanjangan dikirim setelah jatuh tempo; belum diverifikasi.
        $this->createTransaction($users['dewi'], $rooms['A-04'], $periods[1], [
            'status' => Transaction::STATUS_PENDING,
            'period_start_date' => $this->periodStart($today, 1)->toDateString(),
            'period_end_date' => $this->periodEnd($today, 1)->toDateString(),
            'created_at' => $today->copy()->subDay()->setTime(19, 50),
        ]);

        /* -------------------------------------------------------------
         | Transaksi — Agus (A-05), lewat jatuh tempo 20 hari -> kandidat auto-release
         * ----------------------------------------------------------- */
        $agusEnd = $today->copy()->subDays(20);
        $agusStart = $this->periodStart($agusEnd, 1);

        $this->createTransaction($users['agus'], $rooms['A-05'], $periods[1], [
            'status' => Transaction::STATUS_APPROVED,
            'period_start_date' => $agusStart->toDateString(),
            'period_end_date' => $agusEnd->toDateString(),
            'created_at' => $agusStart->copy()->subDays(2)->setTime(14, 40),
            'verified_at' => $agusStart->copy()->subDay()->setTime(9, 0),
            'verified_by' => $owner->id,
        ]);

        // Sudah mengirim perpanjangan setelah jatuh tempo, tetapi ditolak karena nominal salah.
        $agusRetryStart = $agusEnd->copy()->addDay();
        $this->createTransaction($users['agus'], $rooms['A-05'], $periods[1], [
            'status' => Transaction::STATUS_REJECTED,
            'period_start_date' => $agusRetryStart->toDateString(),
            'period_end_date' => $this->periodEnd($agusRetryStart, 1)->toDateString(),
            'created_at' => $agusEnd->copy()->addDays(4)->setTime(16, 15),
            'verified_at' => $agusEnd->copy()->addDays(5)->setTime(8, 10),
            'verified_by' => $owner->id,
            'rejection_reason' => 'Nominal transfer tidak sesuai dengan harga sewa periode yang dipilih. Silakan cek ulang rincian harga lalu unggah bukti baru.',
        ]);

        /* -------------------------------------------------------------
         | Transaksi — Nabila (B-01), aktif 12 bulan dengan jatuh tempo H-7 (batas alert)
         * ----------------------------------------------------------- */
        $nabilaEnd = $today->copy()->addDays(7);
        $nabilaStart = $this->periodStart($nabilaEnd, 12);

        $this->createTransaction($users['nabila'], $rooms['B-01'], $periods[12], [
            'status' => Transaction::STATUS_APPROVED,
            'period_start_date' => $nabilaStart->toDateString(),
            'period_end_date' => $nabilaEnd->toDateString(),
            'created_at' => $nabilaStart->copy()->subDay()->setTime(10, 30),
            'verified_at' => $nabilaStart->copy()->setTime(9, 5),
            'verified_by' => $owner->id,
        ]);

        // Set status kamar yang ditempati menjadi "terisi", sisanya kosong.
        $occupiedRoomIds = collect(['andi', 'siti', 'rudi', 'dewi', 'agus', 'nabila'])
            ->map(fn (string $key) => $users[$key]->room_id)
            ->all();

        Room::query()->whereIn('id', $occupiedRoomIds)->update(['status' => Room::STATUS_TERISI]);
        Room::query()->whereNotIn('id', $occupiedRoomIds)->update(['status' => Room::STATUS_KOSONG]);
    }

    /* =================================================================
     | Helper
     * ================================================================= */

    private function periodStart(Carbon $end, int $months): Carbon
    {
        return $end->copy()->subMonthsNoOverflow($months)->addDay();
    }

    private function periodEnd(Carbon $start, int $months): Carbon
    {
        return $start->copy()->addMonthsNoOverflow($months)->subDay();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createTransaction(User $tenant, Room $room, RentalPeriod $period, array $attributes): Transaction
    {
        ++$this->invoiceSequence;

        $createdAt = $attributes['created_at'];
        $invoiceNumber = 'INV-'.$createdAt->format('Ymd').'-'.str_pad((string) $this->invoiceSequence, 4, '0', STR_PAD_LEFT);
        $amount = $this->prices[$room->room_number][$period->duration_months];
        $status = $attributes['status'];

        $proofFormat = $attributes['proof_format'] ?? 'png';
        $proofName = sprintf('bukti-%02d-%s.%s', $this->proofSequence + 1, Str::slug($tenant->name), $proofFormat);
        ++$this->proofSequence;

        $proofPath = $proofFormat === 'pdf'
            ? $this->generateProofPdf($proofName, $tenant->name, $room->room_number, $period->name, $amount, $createdAt, $invoiceNumber)
            : $this->generateProofPng($proofName, $tenant->name, $room->room_number, $period->name, $amount, $createdAt, $invoiceNumber);

        $transaction = new Transaction([
            'invoice_number' => $invoiceNumber,
            'user_id' => $tenant->id,
            'room_id' => $room->id,
            'rental_period_id' => $period->id,
            'amount' => $amount,
            'period_start_date' => $attributes['period_start_date'],
            'period_end_date' => $attributes['period_end_date'],
            'payment_proof_path' => $proofPath,
            'status' => $status,
            'rejection_reason' => $attributes['rejection_reason'] ?? null,
            'verified_by' => $attributes['verified_by'] ?? null,
            'verified_at' => $attributes['verified_at'] ?? null,
        ]);

        $transaction->created_at = $createdAt;
        $transaction->updated_at = $attributes['verified_at'] ?? $createdAt;
        $transaction->save();

        return $transaction;
    }

    private function prepareProofDirectory(): void
    {
        $directory = storage_path('app/public/payment-proofs');

        if (File::isDirectory($directory)) {
            File::deleteDirectory($directory);
        }

        File::ensureDirectoryExists($directory);
    }

    /**
     * Buat gambar bukti transfer tiruan (PNG) agar fitur preview benar-benar bisa dicoba.
     */
    private function generateProofPng(
        string $fileName,
        string $senderName,
        string $roomNumber,
        string $periodName,
        int $amount,
        Carbon $date,
        string $invoiceNumber
    ): string {
        $width = 760;
        $height = 1000;
        $image = imagecreatetruecolor($width, $height);

        $bg = imagecolorallocate($image, 241, 245, 249);
        $white = imagecolorallocate($image, 255, 255, 255);
        $navy = imagecolorallocate($image, 15, 23, 42);
        $emerald = imagecolorallocate($image, 5, 150, 105);
        $slate = imagecolorallocate($image, 71, 85, 105);
        $lightSlate = imagecolorallocate($image, 148, 163, 184);
        $line = imagecolorallocate($image, 226, 232, 240);
        $mint = imagecolorallocate($image, 236, 253, 245);

        imagefilledrectangle($image, 0, 0, $width, $height, $bg);
        imagefilledrectangle($image, 36, 36, $width - 36, $height - 36, $white);
        imagefilledrectangle($image, 36, 36, $width - 36, 168, $navy);

        $this->drawText($image, 76, 68, 'BANK NUSANTARA', 3, [255, 255, 255]);
        $this->drawText($image, 76, 112, 'BUKTI TRANSFER', 2, [148, 163, 184]);

        $this->drawText($image, 76, 216, 'TRANSFER BERHASIL', 3, [5, 150, 105]);
        imagefilledellipse($image, 640, 228, 46, 46, $emerald);
        $this->drawText($image, 628, 219, 'OK', 2, [255, 255, 255]);

        $this->drawText($image, 76, 290, 'Nominal Transfer', 1, [100, 116, 139]);
        $this->drawText($image, 76, 318, 'Rp '.number_format($amount, 0, ',', '.'), 4, [15, 23, 42]);

        imagefilledrectangle($image, 76, 388, $width - 76, 390, $line);

        $rows = [
            ['Pengirim', $senderName],
            ['Bank Tujuan', 'Bank Nusantara (Demo)'],
            ['No. Rekening', '123-00-0987654-3'],
            ['Penerima', 'Budi Santoso'],
            ['Kamar / Periode', "Kamar {$roomNumber} - {$periodName}"],
            ['Tanggal', $date->format('d/m/Y H:i').' WIB'],
            ['No. Referensi', $invoiceNumber],
        ];

        $y = 410;
        foreach ($rows as [$label, $value]) {
            $this->drawText($image, 76, $y, $label, 1, [100, 116, 139]);
            $this->drawText($image, 290, $y - 4, $value, 2, [30, 41, 59]);
            imagefilledrectangle($image, 76, $y + 32, $width - 76, $y + 33, $line);
            $y += 54;
        }

        imagefilledrectangle($image, 76, $y + 18, $width - 76, $y + 134, $mint);
        $this->drawText($image, 100, $y + 38, 'Catatan', 2, [5, 120, 87]);
        $this->drawText($image, 100, $y + 76, 'Bukti transfer contoh untuk keperluan demo aplikasi.', 1, [71, 85, 105]);
        $this->drawText($image, 100, $y + 100, 'Bukan dokumen transaksi yang sebenarnya.', 1, [71, 85, 105]);

        $this->drawText($image, 76, $height - 30, 'Dokumen dibuat otomatis oleh Sistem Manajemen Kontrakan (data seeder).', 1, [148, 163, 184]);

        $path = storage_path('app/public/payment-proofs/'.$fileName);
        imagepng($image, $path);
        imagedestroy($image);

        return 'payment-proofs/'.$fileName;
    }

    /**
     * Gambar teks dengan efek "diperbesar" memakai font bawaan GD (tanpa perlu file TTF).
     *
     * @param  \GdImage  $image
     * @param  array{0: int, 1: int, 2: int}  $rgb
     */
    private function drawText($image, int $x, int $y, string $text, int $scale, array $rgb): void
    {
        $font = 5;
        $textWidth = imagefontwidth($font) * strlen($text);
        $textHeight = imagefontheight($font);

        $temp = imagecreatetruecolor($textWidth, $textHeight);
        $key = imagecolorallocate($temp, 255, 0, 255);
        imagefill($temp, 0, 0, $key);
        $color = imagecolorallocate($temp, $rgb[0], $rgb[1], $rgb[2]);
        imagestring($temp, $font, 0, 0, $text, $color);
        imagecolortransparent($temp, $key);

        imagecopyresized($image, $temp, $x, $y, 0, 0, $textWidth * $scale, $textHeight * $scale, $textWidth, $textHeight);
        imagedestroy($temp);
    }

    /**
     * Buat bukti transfer tiruan berformat PDF (dokumen PDF 1.4 minimal, teks Helvetica).
     */
    private function generateProofPdf(
        string $fileName,
        string $senderName,
        string $roomNumber,
        string $periodName,
        int $amount,
        Carbon $date,
        string $invoiceNumber
    ): string {
        $lines = [
            ['BANK NUSANTARA', 22],
            ['BUKTI TRANSFER (DEMO)', 12],
            ['', 8],
            ['Status            : TRANSFER BERHASIL', 13],
            ['Nominal           : Rp '.number_format($amount, 0, ',', '.'), 16],
            ['', 8],
            ['Pengirim          : '.$senderName, 12],
            ['Bank Tujuan       : Bank Nusantara (Demo)', 12],
            ['No. Rekening      : 123-00-0987654-3', 12],
            ['Penerima          : Budi Santoso', 12],
            ['Kamar / Periode   : Kamar '.$roomNumber.' - '.$periodName, 12],
            ['Tanggal           : '.$date->copy()->locale('id')->translatedFormat('d F Y, H:i').' WIB', 12],
            ['No. Referensi     : '.$invoiceNumber, 12],
            ['', 10],
            ['Dokumen ini dibuat otomatis oleh Sistem Manajemen Kontrakan', 10],
            ['untuk keperluan demo. Bukan dokumen transaksi sebenarnya.', 10],
        ];

        $stream = "BT\n";
        $y = 770;
        foreach ($lines as [$text, $size]) {
            $stream .= "/F1 {$size} Tf\n1 0 0 1 70 {$y} Tm\n(".addcslashes($text, '()\\').") Tj\n";
            $y -= $size + 14;
        }
        $stream .= "ET";

        $objects = [
            "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n",
            "2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n",
            "3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>\nendobj\n",
            "4 0 obj\n<< /Length ".strlen($stream)." >>\nstream\n{$stream}\nendstream\nendobj\n",
            "5 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>\nendobj\n",
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [];

        foreach ($objects as $object) {
            $offsets[] = strlen($pdf);
            $pdf .= $object;
        }

        $xrefPosition = strlen($pdf);
        $pdf .= 'xref'."\n".'0 '.(count($objects) + 1)."\n".'0000000000 65535 f '."\n";

        foreach ($offsets as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }

        $pdf .= 'trailer'."\n".'<< /Size '.(count($objects) + 1).' /Root 1 0 R >>'."\n";
        $pdf .= 'startxref'."\n".$xrefPosition."\n".'%%EOF';

        $path = storage_path('app/public/payment-proofs/'.$fileName);
        file_put_contents($path, $pdf);

        return 'payment-proofs/'.$fileName;
    }
}
