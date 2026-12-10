<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\HazardReport;
use Illuminate\Http\Request;

class HazardReportController extends Controller
{
    public function index()
    {
        $reports = HazardReport::with('reporter:id,name,role')
            ->latest()
            ->get();

        return response()->json([
            'message' => 'Daftar laporan potensi bahaya berhasil diambil',
            'data' => $reports,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'location' => 'required|string|max:255',
            'category' => 'required|in:Unsafe Condition,Unsafe Act,Near Miss',
            'severity' => 'required|in:Low,Medium,High,Critical',
            'description' => 'required|string|min:5',
            'photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:3072',
        ]);

        $photoPath = null;
        if ($request->hasFile('photo')) {
            $photoPath = $request->file('photo')->store('hazards/evidence', 'public');
        }

        $report = HazardReport::create([
            'user_id' => $request->user()->id,
            'title' => $validated['title'],
            'location' => $validated['location'],
            'category' => $validated['category'],
            'severity' => $validated['severity'],
            'description' => $validated['description'],
            'photo_path' => $photoPath,
            'status' => 'open',
        ]);

        $report->load('reporter:id,name,role');

        return response()->json([
            'message' => 'Laporan potensi bahaya berhasil dikirim',
            'data' => $report,
        ], 201);
    }

    public function updateStatus(Request $request, HazardReport $hazard)
    {
        if ($request->user()->role !== 'safety_officer') {
            return response()->json([
                'message' => 'Hanya role Safety Officer yang boleh memperbarui status tindak lanjut.',
            ], 403);
        }

        $validated = $request->validate([
            'status' => 'required|in:open,in_progress,resolved',
        ]);

        $hazard->update([
            'status' => $validated['status'],
        ]);

        return response()->json([
            'message' => 'Status laporan potensi bahaya diperbarui',
            'data' => $hazard,
        ]);
    }
}