<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;

class Hazard extends Model
{
    use LogsActivity;

    protected $fillable = [
        'user_id', 'title', 'location', 'category', 'severity', 'description', 'photo_path', 'status',
        'pic', 'due_date', 'corrective_action', 'after_photo_path', 'resolved_at',
    ];

    protected $casts = ['due_date' => 'date:Y-m-d', 'resolved_at' => 'datetime'];
    protected $hidden = ['photo_path', 'after_photo_path'];
    protected $appends = ['photo_url', 'after_photo_url'];

    public function getPhotoUrlAttribute(): ?string { return $this->photo_path ? asset('storage/' . $this->photo_path) : null; }
    public function getAfterPhotoUrlAttribute(): ?string { return $this->after_photo_path ? asset('storage/' . $this->after_photo_path) : null; }

    public function reporter() { return $this->belongsTo(User::class, 'user_id')->select('id', 'name'); }
}
