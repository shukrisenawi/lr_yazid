<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ShippingSettingsRequest;
use App\Models\CommerceSetting;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ShippingSettingsController extends Controller
{
    public function edit(): Response
    {
        $settings = CommerceSetting::current();

        return Inertia::render('admin/Shipping', [
            'settings' => [...$settings->toArray(), 'reservation_until' => $settings->reservation_until?->toDateString()],
            'today' => today()->toDateString(),
            'timezone' => config('app.timezone'),
        ]);
    }

    public function update(ShippingSettingsRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['reservation_days'] = $data['reservation_days'] ?? null;
        $data['reservation_until'] = $data['reservation_until'] ?? null;
        CommerceSetting::updateOrCreate(['id' => 1], $data);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('shop.settings_saved')]);

        return back();
    }
}
