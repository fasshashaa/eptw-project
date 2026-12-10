<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        /* ---------- PERMITS ---------- */
        if (! Schema::hasTable('permits')) {
            Schema::create('permits', function (Blueprint $t) {
                $t->id();
                $t->foreignId('user_id')->constrained()->cascadeOnDelete();
                $t->string('title', 150);
                $t->string('location', 150);
                $t->string('permit_type', 30)->default('general');
                $t->string('risk_level', 20)->default('High');
                $t->dateTime('valid_until');
                $t->json('safety_checklist')->nullable();
                $t->string('evidence_photo_path')->nullable();
                $t->string('status', 20)->default('pending');
                $t->text('rejection_reason')->nullable();
                $t->unsignedBigInteger('approved_by')->nullable();
                $t->timestamp('started_at')->nullable();
                $t->timestamp('closed_at')->nullable();
                $t->text('closing_note')->nullable();
                $t->timestamp('revoked_at')->nullable();
                $t->unsignedBigInteger('revoked_by')->nullable();
                $t->text('revoke_reason')->nullable();
                $t->json('extension_request')->nullable();
                $t->timestamps();
            });
        } else {
            Schema::table('permits', function (Blueprint $t) {
                $add = [
                    'permit_type'       => fn () => $t->string('permit_type', 30)->default('general'),
                    'approved_by'       => fn () => $t->unsignedBigInteger('approved_by')->nullable(),
                    'started_at'        => fn () => $t->timestamp('started_at')->nullable(),
                    'closed_at'         => fn () => $t->timestamp('closed_at')->nullable(),
                    'closing_note'      => fn () => $t->text('closing_note')->nullable(),
                    'revoked_at'        => fn () => $t->timestamp('revoked_at')->nullable(),
                    'revoked_by'        => fn () => $t->unsignedBigInteger('revoked_by')->nullable(),
                    'revoke_reason'     => fn () => $t->text('revoke_reason')->nullable(),
                    'extension_request' => fn () => $t->json('extension_request')->nullable(),
                ];
                foreach ($add as $col => $fn) {
                    if (! Schema::hasColumn('permits', $col)) $fn();
                }
            });
        }

        /* ---------- HAZARDS ---------- */
        if (! Schema::hasTable('hazards')) {
            Schema::create('hazards', function (Blueprint $t) {
                $t->id();
                $t->foreignId('user_id')->constrained()->cascadeOnDelete();
                $t->string('title', 150);
                $t->string('location', 150);
                $t->string('category', 30);
                $t->string('severity', 20)->default('Medium');
                $t->text('description');
                $t->string('photo_path')->nullable();
                $t->string('status', 20)->default('open');
                $t->string('pic', 100)->nullable();
                $t->date('due_date')->nullable();
                $t->text('corrective_action')->nullable();
                $t->string('after_photo_path')->nullable();
                $t->timestamp('resolved_at')->nullable();
                $t->timestamps();
            });
        } else {
            Schema::table('hazards', function (Blueprint $t) {
                $add = [
                    'pic'               => fn () => $t->string('pic', 100)->nullable(),
                    'due_date'          => fn () => $t->date('due_date')->nullable(),
                    'corrective_action' => fn () => $t->text('corrective_action')->nullable(),
                    'after_photo_path'  => fn () => $t->string('after_photo_path')->nullable(),
                    'resolved_at'       => fn () => $t->timestamp('resolved_at')->nullable(),
                ];
                foreach ($add as $col => $fn) {
                    if (! Schema::hasColumn('hazards', $col)) $fn();
                }
            });
        }

        /* ---------- ACTIVITY LOGS ---------- */
        if (! Schema::hasTable('activity_logs')) {
            Schema::create('activity_logs', function (Blueprint $t) {
                $t->id();
                $t->morphs('subject');
                $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
                $t->string('action', 40);
                $t->text('note')->nullable();
                $t->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
    }
};