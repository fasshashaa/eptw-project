<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Permit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PermitController extends Controller
{
    private function load(Permit $p): Permit { return $p->load('user', 'approver'); }

    private function ownerOnly(Request $r, Permit $p): void
    {
        abort_unless($p->user_id === $r->user()->id, 403, 'Hanya pemilik izin yang dapat melakukan aksi ini.');
    }

    /** Transisi status atomik: kunci baris, cek status asal, ubah, catat log. */
    private function move(Permit $permit, array $from, array $attrs, string $action, ?string $note = null): Permit
    {
        return DB::transaction(function () use ($permit, $from, $attrs, $action, $note) {
            $p = Permit::whereKey($permit->id)->lockForUpdate()->firstOrFail();
            abort_unless(in_array($p->status, $from, true), 422, "Aksi tidak dapat dilakukan pada izin berstatus \"{$p->status}\".");
            $p->update($attrs);
            $p->logActivity($action, $note);
            return $this->load($p->fresh());
        });
    }

    public function index(Request $r)
    {
        $q = Permit::with('user', 'approver')->latest();
        if ($r->user()->role === 'worker') $q->where('user_id', $r->user()->id);
        return response()->json(['data' => $q->get()]);
    }

    public function store(Request $r)
    {
        $types = config('ptw.types');
        $v = $r->validate([
            'title' => 'required|string|max:150',
            'location' => 'required|string|max:150',
            'permit_type' => ['required', Rule::in(array_keys($types))],
            'risk_level' => 'required|in:Low,Medium,High',
            'valid_until' => 'required|date|after:now',
            'safety_checklist' => 'required|json',
            'evidence_photo' => 'required|image|mimes:png,jpg,jpeg,webp|max:3072',
        ]);

        // Validasi checklist di server: semua butir jenis izin wajib ada dan tercentang.
        $sent = collect(json_decode($v['safety_checklist'], true) ?: [])->filter(fn ($c) => ! empty($c['checked']))->pluck('item')->all();
        $missing = array_diff($types[$v['permit_type']], $sent);
        if ($missing) throw ValidationException::withMessages(['safety_checklist' => 'Checklist belum lengkap: ' . implode(', ', $missing)]);

        $permit = DB::transaction(function () use ($r, $v) {
            $p = Permit::create([
                'user_id' => $r->user()->id,
                'title' => $v['title'], 'location' => $v['location'], 'permit_type' => $v['permit_type'],
                'risk_level' => $v['risk_level'], 'valid_until' => $v['valid_until'],
                'safety_checklist' => json_decode($v['safety_checklist'], true),
                'evidence_photo_path' => $r->file('evidence_photo')->store('evidence', 'public'),
                'status' => 'pending',
            ]);
            $p->logActivity('created');
            return $p;
        });

        return response()->json(['message' => 'Izin kerja berhasil diajukan.', 'data' => $this->load($permit)], 201);
    }

    public function approve(Permit $permit)
    {
        abort_if($permit->valid_until->isPast(), 422, 'Masa berlaku izin sudah lewat.');
        return response()->json(['data' => $this->move($permit, ['pending'], ['status' => 'approved', 'approved_by' => auth()->id()], 'approved')]);
    }

    public function reject(Request $r, Permit $permit)
    {
        $v = $r->validate(['rejection_reason' => 'required|string|min:3|max:500']);
        return response()->json(['data' => $this->move($permit, ['pending'], ['status' => 'rejected', 'rejection_reason' => $v['rejection_reason']], 'rejected', $v['rejection_reason'])]);
    }

    public function start(Request $r, Permit $permit)
    {
        $this->ownerOnly($r, $permit);
        abort_if($permit->valid_until->isPast(), 422, 'Masa berlaku izin sudah lewat.');
        return response()->json(['data' => $this->move($permit, ['approved'], ['status' => 'active', 'started_at' => now()], 'started')]);
    }

    public function close(Request $r, Permit $permit)
    {
        $this->ownerOnly($r, $permit);
        $v = $r->validate(['closing_note' => 'required|string|min:3|max:1000']);
        return response()->json(['data' => $this->move($permit, ['active'], ['status' => 'closed', 'closed_at' => now(), 'closing_note' => $v['closing_note']], 'closed', $v['closing_note'])]);
    }

    public function revoke(Request $r, Permit $permit)
    {
        $v = $r->validate(['reason' => 'required|string|min:3|max:500']);
        return response()->json(['data' => $this->move($permit, ['approved', 'active'],
            ['status' => 'revoked', 'revoked_at' => now(), 'revoked_by' => $r->user()->id, 'revoke_reason' => $v['reason']], 'revoked', $v['reason'])]);
    }

    public function extend(Request $r, Permit $permit)
    {
        $this->ownerOnly($r, $permit);
        $v = $r->validate([
            'valid_until' => ['required', 'date', 'after:now', 'after:' . $permit->valid_until->toDateTimeString()],
            'reason' => 'required|string|min:3|max:500',
        ]);
        abort_if(($permit->extension_request['status'] ?? null) === 'pending', 422, 'Masih ada permintaan perpanjangan yang menunggu.');
        $ext = ['valid_until' => \Carbon\Carbon::parse($v['valid_until'])->toDateTimeString(), 'reason' => $v['reason'], 'status' => 'pending', 'requested_at' => now()->toDateTimeString()];
        return response()->json(['data' => $this->move($permit, ['approved', 'active'], ['extension_request' => $ext], 'extension_requested', $v['reason'])]);
    }

    public function approveExtension(Permit $permit)
    {
        $ext = $permit->extension_request;
        abort_unless(($ext['status'] ?? null) === 'pending', 422, 'Tidak ada permintaan perpanjangan yang menunggu.');
        return response()->json(['data' => $this->move($permit, ['approved', 'active'],
            ['valid_until' => $ext['valid_until'], 'extension_request' => array_merge($ext, ['status' => 'approved'])], 'extension_approved')]);
    }

    public function rejectExtension(Request $r, Permit $permit)
    {
        $v = $r->validate(['reason' => 'required|string|min:3|max:500']);
        $ext = $permit->extension_request;
        abort_unless(($ext['status'] ?? null) === 'pending', 422, 'Tidak ada permintaan perpanjangan yang menunggu.');
        return response()->json(['data' => $this->move($permit, ['approved', 'active'],
            ['extension_request' => array_merge($ext, ['status' => 'rejected', 'reject_reason' => $v['reason']])], 'extension_rejected', $v['reason'])]);
    }
}
