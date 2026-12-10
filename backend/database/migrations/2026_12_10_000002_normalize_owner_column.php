<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Menyeragamkan kolom pemilik/pelapor menjadi `user_id`.
 * Jika tabel lama memakai nama lain (worker_id, created_by, dst), kolom itu di-rename
 * sehingga data lama tetap terhubung. Jika tidak ada kandidat, user_id nullable ditambahkan.
 */
return new class extends Migration {
    private array $candidates = [
        'permits' => ['worker_id', 'created_by', 'requested_by', 'requester_id', 'applicant_id', 'submitted_by', 'pemohon_id', 'employee_id'],
        'hazards' => ['reporter_id', 'reported_by', 'created_by', 'worker_id', 'pelapor_id'],
    ];

    public function up(): void
    {
        foreach ($this->candidates as $table => $names) {
            if (! Schema::hasTable($table) || Schema::hasColumn($table, 'user_id')) continue;

            $found = collect($names)->first(fn ($c) => Schema::hasColumn($table, $c));

            Schema::table($table, function (Blueprint $t) use ($found) {
                if ($found) $t->renameColumn($found, 'user_id');
                else $t->unsignedBigInteger('user_id')->nullable();
            });
        }
    }

    public function down(): void {}
};
