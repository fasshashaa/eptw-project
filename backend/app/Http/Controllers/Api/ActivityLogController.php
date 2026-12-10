<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Hazard;
use App\Models\Permit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class ActivityLogController extends Controller
{
    private function list(Model $subject)
    {
        return response()->json(['data' => $subject->activities()->with('user')->orderBy('created_at')->orderBy('id')->get()]);
    }

    private function printed(Request $r, Model $subject)
    {
        $r->validate(['action' => 'required|in:printed']); // klien hanya boleh mencatat "dicetak"
        $subject->logActivity('printed');
        return response()->json(['message' => 'Tercatat.'], 201);
    }

    private function canSee(Request $r, Model $s): void
    {
        abort_if($r->user()->role === 'worker' && $s->user_id !== $r->user()->id, 403, 'Tidak berhak melihat data ini.');
    }

    public function permit(Request $r, Permit $permit) { $this->canSee($r, $permit); return $this->list($permit); }
    public function hazard(Request $r, Hazard $hazard) { $this->canSee($r, $hazard); return $this->list($hazard); }
    public function printPermit(Request $r, Permit $permit) { $this->canSee($r, $permit); return $this->printed($r, $permit); }
    public function printHazard(Request $r, Hazard $hazard) { $this->canSee($r, $hazard); return $this->printed($r, $hazard); }
}
