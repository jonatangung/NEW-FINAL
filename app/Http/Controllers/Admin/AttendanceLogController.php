<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AttendanceLog;
use Illuminate\Http\Request;

class AttendanceLogController extends Controller
{
    // Daftar log scan: filter tanggal & hasil, urut terbaru, dengan pagination
    public function index(Request $request)
    {
        $logs = AttendanceLog::query()
            ->with('student')
            ->when($request->filled('tanggal'), fn ($q) => $q->whereDate('created_at', $request->input('tanggal')))
            ->when($request->filled('result'), fn ($q) => $q->where('result', $request->input('result')))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.attendance-logs.index', [
            'logs' => $logs,
            'results' => AttendanceLog::RESULT_LABELS,
        ]);
    }
}
