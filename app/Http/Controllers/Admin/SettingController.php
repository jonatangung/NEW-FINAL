<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SettingRequest;
use App\Http\Requests\Staff\ScanLimitSettingRequest;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function index(Request $request): RedirectResponse
    {
        if ($request->user()->hasRole('admin')) {
            return redirect()->route('admin.settings.edit');
        }

        return redirect()->route('staff.settings.scan-limit.edit');
    }

    public function editScanLimit(): View
    {
        return view('staff.settings.scan-limit', [
            'batasScan' => Setting::get('batas_scan'),
            'batasTerlambat' => Setting::get('batas_terlambat'),
        ]);
    }

    public function updateScanLimit(ScanLimitSettingRequest $request): RedirectResponse
    {
        Setting::set('batas_scan', $request->validated()['batas_scan']);

        return redirect()
            ->route('staff.settings.scan-limit.edit')
            ->with('success', 'Batas scan berhasil disimpan.');
    }

    public function edit(): View
    {
        $values = [];

        foreach (array_keys(Setting::DEFAULTS) as $key) {
            $values[$key] = Setting::get($key);
        }

        return view('admin.settings.edit', ['settings' => $values]);
    }

    public function update(SettingRequest $request): RedirectResponse
    {
        foreach ($request->validated() as $key => $value) {
            Setting::set($key, (string) $value);
        }

        return redirect()->route('admin.settings.edit')->with('success', 'Pengaturan berhasil disimpan.');
    }
}
