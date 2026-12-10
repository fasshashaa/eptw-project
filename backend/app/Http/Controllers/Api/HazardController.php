<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Hazard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class HazardController extends Controller
{
    public function index(Request $r)
    {
        $q = Hazard::with('reporter')->latest();
        if ($r->user()->role === 'worker') $q->where('user_id', $r->user()->id);
        return response()->json(['data' => $q->get()]);
    }

    public function store(Request $r)
    {
        $v = $r->validate([
            'title' => 'required|string|max:150',
            'location' => 'required|string|max:150',
            'category' => 'required|in:Unsafe Condition,Unsafe Act,Near Miss',
            'severity' => 'required|in:Low,Medium,High,Critical',
            'description' => 'required|string|max:2000',
            'photo' => 'nullable|image|mimes:png,jpg,jpeg,webp|max:3072',
        ]);

        $h = DB::transaction(function () use ($r, $v) {
            $h = Hazard::create([
                'user_id' => $r->user()->id,
                'title' => $v['title'], 'location' => $v['location'], 'category' => $v['category'],
                'severity' => $v['severity'], 'description' => $v['description'], 'status' => 'open',
                'photo_path' => $r->hasFile('photo') ? $r->file('photo')->store('hazards', 'public') : null,
            ]);
            $h->logActivity('created');
            return $h;
        });

        return response()->json(['message' => 'Laporan potensi bahaya terkirim.', 'data' => $h->load('reporter')], 201);
    }

    /** Resolved hanya sah bila ada tindakan korektif dan foto sesudah perbaikan. */
    private function assertResolvable(Hazard $h, ?string $action, bool $hasNewPhoto): void
    {
        abort_unless(filled($action ?? $h->corrective_action) && ($hasNewPhoto || $h->after_photo_path), 422,
            'Status Resolved memerlukan tindakan korektif dan foto sesudah perbaikan.');
    }

    public function updateStatus(Request $r, Hazard $hazard)
    {
        $v = $r->validate(['status' => 'required|in:open,in_progress,resolved']);
        if ($v['status'] === 'resolved') $this->assertResolvable($hazard, null, false);

        $old = $hazard->status;
        $hazard->update(['status' => $v['status'], 'resolved_at' => $v['status'] === 'resolved' ? now() : null]);
        $hazard->logActivity('status_changed', "{$old} → {$v['status']}");
        return response()->json(['data' => $hazard->load('reporter')]);
    }

    public function followup(Request $r, Hazard $hazard)
    {
        $v = $r->validate([
            'pic' => 'required|string|max:100',
            'due_date' => 'required|date',
            'corrective_action' => 'nullable|string|max:2000',
            'status' => 'required|in:open,in_progress,resolved',
            'after_photo' => 'nullable|image|mimes:png,jpg,jpeg,webp|max:3072',
        ]);
        if ($v['status'] === 'resolved') $this->assertResolvable($hazard, $v['corrective_action'] ?? null, $r->hasFile('after_photo'));

        $attrs = [
            'pic' => $v['pic'], 'due_date' => $v['due_date'], 'corrective_action' => $v['corrective_action'] ?? $hazard->corrective_action,
            'status' => $v['status'], 'resolved_at' => $v['status'] === 'resolved' ? now() : null,
        ];
        if ($r->hasFile('after_photo')) $attrs['after_photo_path'] = $r->file('after_photo')->store('hazards/after', 'public');

        DB::transaction(function () use ($hazard, $attrs, $v) {
            $hazard->update($attrs);
            $hazard->logActivity('followup_updated', "PIC: {$v['pic']} · status: {$v['status']}");
        });
        return response()->json(['message' => 'Tindak lanjut disimpan.', 'data' => $hazard->fresh()->load('reporter')]);
    }
}
