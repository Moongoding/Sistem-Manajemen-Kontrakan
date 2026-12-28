<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Satu kamar hanya boleh ter-mapping ke satu penyewa (unique),
            // dan satu penyewa hanya memiliki satu kamar (kolom ada di tabel users).
            $table->foreignId('room_id')
                ->nullable()
                ->unique()
                ->after('role')
                ->constrained('rooms')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['room_id']);
            $table->dropUnique(['room_id']);
            $table->dropColumn('room_id');
        });
    }
};
