<?php

namespace App\Http\Controllers;

use App\Models\WorkshopSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class WorkshopStatusController extends Controller
{
    public function index()
    {
        $setting = Schema::hasTable('workshop_settings')
            ? WorkshopSetting::query()->firstOrCreate(['id' => 1], ['is_open' => true])
            : null;

        return view('be.workshop.index', [
            'title' => 'Workshop',
            'setting' => $setting,
            'workshopStatus' => workshop_status(),
        ]);
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'is_open' => ['required', 'boolean'],
            'open_time' => ['required', 'date_format:H:i'],
            'close_time' => ['required', 'date_format:H:i'],
        ]);

        $setting = WorkshopSetting::query()->firstOrCreate(['id' => 1], ['is_open' => true]);
        $setting->is_open = (bool) $validated['is_open'];
        $setting->open_time = $validated['open_time'];
        $setting->close_time = $validated['close_time'];
        $setting->updated_by = backend_user()?->id;
        $setting->save();

        return redirect()
            ->route('admin.workshop.index', ['ctx' => backend_guard()])
            ->with('success', 'Status bengkel dan jam operasional berhasil diperbarui.');
    }
}
