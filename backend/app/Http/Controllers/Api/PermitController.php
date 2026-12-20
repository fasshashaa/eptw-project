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

        // Validasi checklist di server: tiap butir wajib terpenuhi; nilai terukur harus dalam batas aman.
        $checklist = $this->validateChecklist($types[$v['permit_type']]['items'], json_decode($v['safety_checklist'], true) ?: []);

        $permit = DB::transaction(function () use ($r, $v, $checklist) {
            $p = Permit::create([
                'user_id' => $r->user()->id,
                'title' => $v['title'], 'location' => $v['location'], 'permit_type' => $v['permit_type'],
                'risk_level' => $v['risk_level'], 'valid_until' => $v['valid_until'],
                'safety_checklist' => $checklist,
                'evidence_photo_path' => $r->file('evidence_photo')->store('evidence', 'public'),
                'status' => 'pending',
            ]);
            $p->logActivity('created');
            return $p;
        });

        return response()->json(['message' => 'Izin kerja berhasil diajukan.', 'data' => $this->load($permit)], 201);
    }

    public function types()
    {
        return response()->json(['data' => config('ptw.types')]);
    }

    private function validateChecklist(array $items, array $sent): array
    {
        $by = collect($sent)->keyBy('key');
        $out = [];
        $err = [];
        foreach ($items as $it) {
            $val = ($by->get($it['key']) ?? [])['value'] ?? null;
            if ($it['type'] === 'check') {
                if ($val !== true) $err[] = "\"{$it['label']}\" wajib dipenuhi.";
                $val = true;
            } elseif ($it['type'] === 'number') {
                if (! is_numeric($val)) $err[] = "\"{$it['label']}\" wajib diisi angka.";
                elseif ($val < $it['min'] || $val > $it['max']) $err[] = "{$it['label']}: {$val} {$it['unit']} di luar batas aman ({$it['min']}-{$it['max']}). Pekerjaan tidak boleh diajukan.";
                else $val = 0 + $val;
            } else {
                $val = trim((string) $val);
                if (mb_strlen($val) < 2) $err[] = "\"{$it['label']}\" wajib diisi.";
            }
            $out[] = ['key' => $it['key'], 'label' => $it['label'], 'type' => $it['type'], 'unit' => $it['unit'] ?? null, 'value' => $val];
        }
        if ($err) throw ValidationException::withMessages(['safety_checklist' => implode(' ', $err)]);
        return $out;
    }

    public function approve(Request $r, Permit $permit)
    {
        abort_if($permit->valid_until->isPast(), 422, 'Masa berlaku izin sudah lewat.');
        abort_if($permit->user_id === $r->user()->id, 403, 'Anda tidak dapat memverifikasi izin yang Anda ajukan sendiri.');
        $v = $r->validate([
            'verification' => 'required|array',
            'verification.note' => 'required|string|min:3|max:1000',
            'verification.items' => 'required|array',
        ]);

        $items = config("ptw.types.{$permit->permit_type}.items") ?? config('ptw.types.general.items');
        $sent = $v['verification']['items'];
        $out = [];
        $err = [];
        foreach ($items as $it) {
            $s = $sent[$it['key']] ?? [];
            if (empty($s['ok'])) { $err[] = "\"{$it['label']}\" belum diverifikasi di lokasi."; continue; }
            $row = ['ok' => true];
            if ($it['type'] === 'number') {
                $m = $s['value'] ?? null;
                if (! is_numeric($m)) { $err[] = "Hasil ukur \"{$it['label']}\" wajib diisi."; continue; }
                if ($m < $it['min'] || $m > $it['max']) { $err[] = "Hasil ukur {$it['label']} ({$m} {$it['unit']}) di luar batas aman. Tolak izin ini."; continue; }
                $row['value'] = 0 + $m;
            }
            $out[$it['key']] = $row;
        }
        if ($err) throw ValidationException::withMessages(['verification' => implode(' ', $err)]);

        $ver = ['verified_by' => $r->user()->id, 'verified_by_name' => $r->user()->name, 'verified_at' => now()->toDateTimeString(),
                'note' => $v['verification']['note'], 'items' => $out];

        return response()->json(['data' => $this->move($permit, ['pending'],
            ['status' => 'approved', 'approved_by' => $r->user()->id, 'verification' => $ver], 'approved', 'Diverifikasi di lokasi: ' . $v['verification']['note'])]);
    }

    private function distanceM(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $a = sin(deg2rad($lat2 - $lat1) / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin(deg2rad($lng2 - $lng1) / 2) ** 2;
        return 6371000 * 2 * asin(min(1, sqrt($a)));
    }

    public function start(Request $r, Permit $permit)
    {
        $this->ownerOnly($r, $permit);
        abort_if($permit->valid_until->isPast(), 422, 'Masa berlaku izin sudah lewat.');
        $v = $r->validate([
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'start_photo' => 'required|image|mimes:png,jpg,jpeg,webp|max:3072',
        ]);

        // Persetujuan yang terlalu lama tidak otomatis berlaku: kembali ke pending untuk diverifikasi ulang.
        $hours = config('ptw.start_window_hours');
        $at = $permit->verification['verified_at'] ?? null;
        if ($hours && $permit->status === 'approved' && $at && \Carbon\Carbon::parse($at)->addHours($hours)->isPast()) {
            $permit->update(['status' => 'pending', 'verification' => null]);
            $permit->logActivity('reverification_required', "Persetujuan lebih dari {$hours} jam sebelum dimulai.");
            return response()->json(['message' => "Persetujuan sudah lebih dari {$hours} jam. Izin dikembalikan ke Pending untuk diverifikasi ulang Safety Officer."], 422);
        }

        $dist = null;
        $site = config('ptw.site');
        if ($site['lat'] !== null && $site['lng'] !== null) {
            $dist = (int) round($this->distanceM((float) $v['latitude'], (float) $v['longitude'], (float) $site['lat'], (float) $site['lng']));
            abort_if($dist > $site['radius_m'], 422, "Anda berada {$dist} m dari lokasi kerja (maksimal {$site['radius_m']} m). Mulai kerja hanya bisa dilakukan di lokasi.");
        }

        $check = ['lat' => (float) $v['latitude'], 'lng' => (float) $v['longitude'], 'distance_m' => $dist, 'at' => now()->toDateTimeString(),
                  'photo_path' => $r->file('start_photo')->store('start-checks', 'public')];

        return response()->json(['data' => $this->move($permit, ['approved'], ['status' => 'active', 'started_at' => now(), 'start_check' => $check], 'started',
            $dist !== null ? "GPS terverifikasi ({$dist} m dari lokasi)" : 'GPS dan foto tercatat')]);
    }

    public function reject(Request $r, Permit $permit)
    {
        $v = $r->validate(['rejection_reason' => 'required|string|min:3|max:500']);
        return response()->json(['data' => $this->move($permit, ['pending'], ['status' => 'rejected', 'rejection_reason' => $v['rejection_reason']], 'rejected', $v['rejection_reason'])]);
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
