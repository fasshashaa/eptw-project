<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ActivityLog extends Model
{
    protected $fillable = ['subject_type', 'subject_id', 'user_id', 'action', 'note'];

    public function user() { return $this->belongsTo(User::class)->select('id', 'name'); }
}
