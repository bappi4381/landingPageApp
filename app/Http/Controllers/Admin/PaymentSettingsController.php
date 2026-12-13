<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PaymentGateway;
use Illuminate\Http\Request;

class PaymentSettingsController extends Controller
{
    public function edit()
    {
        return view('admin.payments.edit', ['gateways' => PaymentGateway::orderBy('id')->get()]);
    }

    public function update(Request $request)
    {
        foreach (PaymentGateway::all() as $gateway) {
            $input = $request->input("gateways.{$gateway->type}", []);

            // Keep the saved secret when the field is left blank.
            $creds = $gateway->credentials ?? [];
            foreach ($gateway->fields() as $field) {
                $value = $input['credentials'][$field] ?? null;
                if (filled($value)) {
                    $creds[$field] = $value;
                }
            }

            $gateway->update([
                'credentials' => $creds,
                'mode' => ($input['mode'] ?? 'sandbox') === 'live' ? 'live' : 'sandbox',
                'is_enabled' => isset($input['is_enabled']),
            ]);
        }

        return back()->with('success', 'Payment settings saved.');
    }
}
