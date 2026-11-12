<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ImportStudentsRequest;
use App\Services\StudentImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StudentImportController extends Controller
{
    public function __construct(private readonly StudentImportService $importService) {}

    public function create(): View
    {
        return view('admin.students.import');
    }

    public function store(ImportStudentsRequest $request): RedirectResponse
    {
        $path = $request->file('file')->store('imports');

        $result = $this->importService->import(storage_path('app/private/'.$path));

        return redirect()->route('admin.students.index')
            ->with('success', "Import selesai: {$result['imported']} siswa tersimpan.")
            ->with('import_failed', $result['failed']);
    }

    public function template(): StreamedResponse
    {
        $writer = $this->importService->writeTemplate();

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, 'template-import-siswa.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}
