<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('permits', function (Blueprint $t) {
            if (! Schema::hasColumn('permits', 'verification')) $t->json('verification')->nullable();
            if (! Schema::hasColumn('permits', 'start_check')) $t->json('start_check')->nullable();
        });
    }

    public function down(): void {}
};
