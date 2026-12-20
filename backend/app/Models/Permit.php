<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;

class Permit extends Model
{
    use LogsActivity;

    public const OPEN_STATUSES = ['pending', 'approved', 'active'];

    protected $fillable = [
        'user_id', 'title', 'location', 'permit_type', 'risk_level', 'valid_until', 'safety_checklist',
        'evidence_photo_path', 'status', 'rejection_reason', 'approved_by', 'started_at', 'closed_at',
        'closing_note', 'revoked_at', 'revoked_by', 'revoke_reason', 'extension_request', 'verification', 'start_check',
    ];

    protected $casts = [
        'valid_until' => 'datetime', 'started_at' => 'datetime', 'closed_at' => 'datetime', 'revoked_at' => 'datetime',
        'safety_checklist' => 'array', 'extension_request' => 'array', 'verification' => 'array', 'start_check' => 'array',
    ];

    protected $hidden = ['evidence_photo_path'];
    protected $appends = ['evidence_photo_url', 'start_photo_url'];

    public function getEvidencePhotoUrlAttribute(): ?string
    {
        return $this->evidence_photo_path ? asset('storage/' . $this->evidence_photo_path) : null;
    }

    public function getStartPhotoUrlAttribute(): ?string
    {
        $p = $this->start_check['photo_path'] ?? null;
        return $p ? asset('storage/' . $p) : null;
    }

    public function user() { return $this->belongsTo(User::class)->select('id', 'name'); }
    public function approver() { return $this->belongsTo(User::class, 'approved_by')->select('id', 'name'); }
}
