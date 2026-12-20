<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\PermitController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\HazardReportController;
use App\Http\Controllers\Api\ActivityLogController;
use App\Http\Controllers\Api\HazardController;


Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::get('/permits', [PermitController::class, 'index']);
    Route::post('/permits', [PermitController::class, 'store']);
    Route::patch('/permits/{permit}/approve', [PermitController::class, 'approve']);
    Route::patch('/permits/{permit}/reject', [PermitController::class, 'reject']);
    Route::get('/users', [UserController::class, 'index']);
    Route::post('/users', [UserController::class, 'store']);

    Route::get('/hazards', [HazardReportController::class, 'index']);
    Route::post('/hazards', [HazardReportController::class, 'store']);
    Route::patch('/hazards/{hazard}/status', [HazardReportController::class, 'updateStatus']);

    Route::get('/permit-types', [PermitController::class, 'types']);

// ---- Izin kerja ----
Route::get('/permits', [PermitController::class, 'index']);
Route::post('/permits', [PermitController::class, 'store'])->middleware('role:worker');
Route::patch('/permits/{permit}/approve', [PermitController::class, 'approve'])->middleware('role:safety_officer');
Route::patch('/permits/{permit}/reject', [PermitController::class, 'reject'])->middleware('role:safety_officer');
Route::patch('/permits/{permit}/revoke', [PermitController::class, 'revoke'])->middleware('role:safety_officer');
Route::post('/permits/{permit}/start', [PermitController::class, 'start'])->middleware('role:worker');
Route::patch('/permits/{permit}/close', [PermitController::class, 'close'])->middleware('role:worker');
Route::post('/permits/{permit}/extend', [PermitController::class, 'extend'])->middleware('role:worker');
Route::patch('/permits/{permit}/extension/approve', [PermitController::class, 'approveExtension'])->middleware('role:safety_officer');
Route::patch('/permits/{permit}/extension/reject', [PermitController::class, 'rejectExtension'])->middleware('role:safety_officer');
Route::get('/permits/{permit}/logs', [ActivityLogController::class, 'permit']);
Route::post('/permits/{permit}/logs', [ActivityLogController::class, 'printPermit']);

// ---- Potensi bahaya ----
Route::get('/hazards', [HazardController::class, 'index']);
Route::post('/hazards', [HazardController::class, 'store'])->middleware('role:worker,safety_officer');
Route::patch('/hazards/{hazard}/status', [HazardController::class, 'updateStatus'])->middleware('role:safety_officer');
Route::post('/hazards/{hazard}/followup', [HazardController::class, 'followup'])->middleware('role:safety_officer');
Route::get('/hazards/{hazard}/logs', [ActivityLogController::class, 'hazard']);
Route::post('/hazards/{hazard}/logs', [ActivityLogController::class, 'printHazard']);

});