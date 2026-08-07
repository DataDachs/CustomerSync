<?php

namespace Modules\CustomerSync\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Modules\CustomerSync\Entities\CustomerSyncConfig;

class CustomerSyncController extends Controller
{
    /**
     * Redirect to settings page.
     */
    public function index()
    {
        return redirect()->route('settings', ['section' => 'customer-sync']);
    }

    /**
     * Save the integration settings.
     */
    public function saveSettings(Request $request)
    {
        $id = $request->input('id');

        if ($id === 'new' || empty($id)) {
            $config = new CustomerSyncConfig();
        } else {
            $config = CustomerSyncConfig::findOrFail((int)$id);
        }

        $config->name                = $request->input('name', 'My Integration');
        $config->integration_type    = $request->input('integration_type', 'whmcs');
        $config->is_active           = $request->has('is_active');
        $config->overwrite_existing  = $request->has('overwrite_existing');
        $config->allowed_domains     = $request->input('allowed_domains', '');
        $config->secret_key          = $request->input('secret_key', str_random(32));

        // Build field mapping (strip empty mappings)
        $mapping = $request->input('mapping', []);
        $config->field_mapping = array_filter($mapping, function ($v) {
            return !empty($v);
        });

        $config->save();

        \Session::flash('flash_success_floating', __('Integration settings saved.'));

        return redirect()->route('settings', ['section' => 'customer-sync', 'config_id' => $config->id]);
    }

    /**
     * Delete an integration configuration.
     */
    public function deleteSettings($id)
    {
        $config = CustomerSyncConfig::findOrFail((int)$id);
        $config->delete();

        \Session::flash('flash_success_floating', __('Integration deleted.'));

        return redirect()->route('settings', ['section' => 'customer-sync']);
    }

    /**
     * Sync endpoint for receiving signed payloads from WHMCS, WP or general PHP sites.
     */
    public function sync(Request $request, $id)
    {
        $config = CustomerSyncConfig::where('id', (int)$id)->first();

        // 1. Determine CORS headers
        $origin = $request->header('Origin') ?? $request->header('Referer') ?? '';
        if (preg_match('#^(https?://[^/]+)#i', $origin, $matches)) {
            $origin = $matches[1];
        } else {
            $origin = '*';
        }

        $cors_headers = [
            'Access-Control-Allow-Origin'      => $origin,
            'Access-Control-Allow-Methods'     => 'POST, OPTIONS',
            'Access-Control-Allow-Headers'     => 'Content-Type, X-Requested-With, X-Auth-Token',
            'Access-Control-Allow-Credentials' => 'true',
        ];

        // 2. Handle OPTIONS preflight request
        if ($request->isMethod('options')) {
            return response('', 200)->withHeaders($cors_headers);
        }

        // 3. Verify configuration activity
        if (!$config || !$config->is_active) {
            \Log::warning('CustomerSync: Integration not active for ID: ' . $id);
            return response()->json(['status' => 'error', 'message' => 'Integration not active.'], 403)->withHeaders($cors_headers);
        }

        // 4. Validate CORS / Origin
        if (!empty($config->allowed_domains)) {
            $domains = array_filter(array_map('trim', explode("\n", $config->allowed_domains)));
            if (!empty($domains)) {
                $allowed = false;
                foreach ($domains as $domain) {
                    if (stripos($origin, $domain) !== false) {
                        $allowed = true;
                        break;
                    }
                }
                if (!$allowed) {
                    \Log::warning('CustomerSync: Origin not allowed: "' . $origin . '". Allowed domains: ' . implode(', ', $domains));
                    return response()->json(['status' => 'error', 'message' => 'Origin not allowed.'], 403)->withHeaders($cors_headers);
                }
            }
        }

        $payload   = (string)$request->input('payload', '');
        $signature = (string)$request->input('signature', '');

        // 5. Verify signature
        $secretKey = (string)($config->secret_key ?? '');
        $expected = hash_hmac('sha256', $payload, $secretKey);
        if (!hash_equals($expected, $signature)) {
            \Log::warning('CustomerSync: Invalid signature. Expected: "' . $expected . '", got: "' . $signature . '" using key: "' . $config->secret_key . '"');
            return response()->json(['status' => 'error', 'message' => 'Invalid signature.'], 403)->withHeaders($cors_headers);
        }

        // 6. Decode payload
        $data = json_decode(base64_decode($payload), true);
        if (!$data || empty($data['email'])) {
            \Log::warning('CustomerSync: Invalid payload or missing email. Payload: "' . $payload . '"');
            return response()->json(['status' => 'error', 'message' => 'Invalid payload or missing email.'], 400)->withHeaders($cors_headers);
        }

        // 7. Check timestamp freshness (30 min window to allow server clock drifts)
        if (isset($data['timestamp']) && abs(time() - (int)$data['timestamp']) > 1800) {
            \Log::warning('CustomerSync: Payload expired. Server time: ' . time() . ', Payload time: ' . $data['timestamp']);
            return response()->json(['status' => 'error', 'message' => 'Payload expired.'], 403)->withHeaders($cors_headers);
        }

        // Find or create customer via the emails table
        $sanitizedEmail = \App\Email::sanitizeEmail($data['email']);
        $emailRecord = \App\Email::where('email', $sanitizedEmail)->first();
        $customer = $emailRecord ? $emailRecord->customer : null;
        $isNew = false;

        if (!$customer) {
            $customer = new \App\Customer();
            $customer->save(); // Save to generate an ID

            $emailRecord = new \App\Email();
            $emailRecord->email = \App\Email::sanitizeLength($sanitizedEmail);
            $emailRecord->customer()->associate($customer);
            $emailRecord->save();

            $isNew = true;
        }

        $mapping = $config->field_mapping ?? [];
        $overwrite = $config->overwrite_existing;

        // Map standard fields
        $standard_fields = ['first_name', 'last_name', 'company', 'phone', 'address', 'city', 'state', 'zip', 'country'];

        foreach ($mapping as $sourceKey => $fsField) {
            if (!isset($data[$sourceKey]) || !in_array($fsField, $standard_fields)) {
                continue;
            }

            $value = trim($data[$sourceKey]);
            
            \Log::info('CustomerSync: Key="' . $sourceKey . '", Target="' . $fsField . '", Value="' . $value . '", isNew=' . ($isNew ? 'yes' : 'no') . ', overwrite=' . ($overwrite ? 'yes' : 'no'));

            if (empty($value)) {
                continue;
            }

            if ($fsField === 'phone') {
                if ($isNew || $overwrite || empty($customer->phones)) {
                    $cleanedPhone = $value;
                    if (strpos($value, '.') !== false) {
                        $parts = explode('.', $value);
                        $countryCode = trim($parts[0]);
                        $number = trim($parts[1]);
                        
                        if (strpos($countryCode, '+') !== 0) {
                            $countryCode = '+' . $countryCode;
                        }
                        $cleanedPhone = $countryCode . $number;
                    }
                    \Log::info('CustomerSync: Raw Phone: "' . $value . '", Cleaned: "' . $cleanedPhone . '"');
                    $customer->setPhones([$cleanedPhone]);
                }
            } else {
                if ($isNew || $overwrite || empty($customer->{$fsField})) {
                    $customer->{$fsField} = $value;
                }
            }
        }

        $customer->save();

        // Map CRM custom fields (if CRM module is active)
        if (\Module::isActive('crm')) {
            try {
                foreach ($mapping as $sourceKey => $fsField) {
                    if (!isset($data[$sourceKey]) || strpos($fsField, 'cf_') !== 0) {
                        continue;
                    }

                    $cfId = (int)str_replace('cf_', '', $fsField);
                    $value = trim($data[$sourceKey]);

                    if (empty($value)) {
                        continue;
                    }

                    $existing = \Modules\Crm\Entities\CustomerCustomerField::where('customer_id', $customer->id)
                        ->where('customer_field_id', $cfId)
                        ->first();

                    if (!$existing) {
                        \Modules\Crm\Entities\CustomerCustomerField::create([
                            'customer_id'       => $customer->id,
                            'customer_field_id' => $cfId,
                            'value'             => $value,
                        ]);
                    } elseif ($overwrite || empty(trim($existing->value))) {
                        $existing->value = $value;
                        $existing->save();
                    }
                }
            } catch (\Exception $e) {
                \Log::error('CustomerSync CRM mapping error: ' . $e->getMessage());
            }
        }

        return response()->json(['status' => 'ok', 'customer_id' => $customer->id])->withHeaders($cors_headers);
    }
}
