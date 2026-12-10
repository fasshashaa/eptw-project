<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Menyamakan skema lama dengan kolom yang dipakai controller baru.
 * Per kolom: jika sudah ada -> dilewati; jika ada nama alternatif -> di-rename; jika tidak -> ditambah (nullable).
 */
return new class extends Migration {
    // kolom => [tipe, [nama lama yang mungkin]]
    private function spec(): array
    {
        return [
            'permits' => [
                'title'               => ['string',   ['job_title', 'judul', 'name', 'work_title']],
                'location'            => ['string',   ['area', 'lokasi', 'work_location']],
                'risk_level'          => ['string',   ['risk', 'tingkat_risiko']],
                'valid_until'         => ['dateTime', ['valid_to', 'expired_at', 'end_time', 'valid_until_at']],
                'safety_checklist'    => ['json',     ['checklist', 'safety_checks', 'safety_checklists']],
                'evidence_photo_path' => ['string',   ['evidence_photo', 'evidence_path', 'evidence', 'photo_path', 'photo', 'evidence_image']],
                'status'              => ['string',   ['permit_status']],
                'rejection_reason'    => ['text',     ['reject_reason', 'rejected_reason', 'reason']],
            ],
            'hazards' => [
                'title'       => ['string', ['judul']],
                'location'    => ['string', ['lokasi']],
                'category'    => ['string', ['kategori', 'type']],
                'severity'    => ['string', ['keparahan', 'level']],
                'description' => ['text',   ['deskripsi', 'details', 'chronology']],
                'photo_path'  => ['string', ['photo', 'evidence_photo', 'image_path', 'photo_evidence']],
                'status'      => ['string', ['hazard_status']],
            ],
        ];
    }

    public function up(): void
    {
        foreach ($this->spec() as $table => $cols) {
            if (! Schema::hasTable($table)) continue;

            foreach ($cols as $col => [$type, $alts]) {
                if (Schema::hasColumn($table, $col)) continue;

                $old = collect($alts)->first(fn ($a) => Schema::hasColumn($table, $a));

                Schema::table($table, function (Blueprint $t) use ($col, $type, $old) {
                    if ($old) {
                        $t->renameColumn($old, $col);
                    } else {
                        $t->{$type}($col)->nullable();
                    }
                });
            }
        }
    }

    public function down(): void {}
};
