<?php

namespace App\Models\Concerns;

use App\Models\ActivityLog;

trait LogsActivity
{
    public function activities() { return $this->morphMany(ActivityLog::class, 'subject'); }

    public function logActivity(string $action, ?string $note = null): void
    {
        $this->activities()->create(['user_id' => auth()->id(), 'action' => $action, 'note' => $note]);
    }
}
