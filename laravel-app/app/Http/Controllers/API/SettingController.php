<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\Setting\UpdateSettingsRequest;
use App\Models\Setting;
use Illuminate\Support\Facades\DB;

class SettingController extends Controller
{
    /** School information (needed by every signed-in user for headers and printouts). */
    public function getSettings()
    {
        return response(['settings' => Setting::allValues()], 200);
    }

    public function updateSettings(UpdateSettingsRequest $request)
    {
        DB::transaction(function () use ($request) {
            foreach ($request->validated() as $key => $value) {
                $setting = Setting::firstOrNew(['key' => $key]);
                $setting->value = $value === null ? null : (string) $value;
                $setting->save();
            }
        });

        return response(['message' => 'Settings saved.', 'settings' => Setting::allValues()], 200);
    }
}
