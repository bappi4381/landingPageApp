<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DeliveryArea;
use App\Models\Setting;
use Illuminate\Http\Request;

class SettingsController extends Controller
{
    public function edit()
    {
        return view('admin.settings.edit', [
            'areas' => DeliveryArea::orderBy('name')->get(),
            'settings' => [
                'monthly_target' => Setting::get('monthly_target', 500000),
                'default_pixel_id' => Setting::get('default_pixel_id'),
                'capi_token' => Setting::get('capi_token'),
                'capi_test_code' => Setting::get('capi_test_code'),
                'shop_name' => Setting::get('shop_name', config('app.name')),
            ],
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'monthly_target' => ['required', 'numeric', 'min:0'],
            'default_pixel_id' => ['nullable', 'string', 'max:40'],
            'capi_token' => ['nullable', 'string', 'max:500'],
            'capi_test_code' => ['nullable', 'string', 'max:40'],
            'shop_name' => ['nullable', 'string', 'max:80'],
        ]);
        foreach ($data as $key => $value) {
            Setting::put($key, $value);
        }

        return back()->with('success', 'Settings saved.');
    }

    public function storeArea(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80', 'unique:delivery_areas,name'],
            'charge' => ['required', 'numeric', 'min:0'],
        ]);
        DeliveryArea::create($data);

        return back()->with('success', 'Delivery area added.');
    }

    public function destroyArea(DeliveryArea $area)
    {
        $area->delete();

        return back()->with('success', 'Delivery area removed.');
    }
}
