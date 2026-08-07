@php
    $sync_url = rtrim(config('app.url'), '/') . '/customersync/sync/' . $config->id;
    $secret = $config->secret_key ?? '';
    $mapping = $config->field_mapping ?? [];
    $active_keys = array_keys(array_filter($mapping));
@endphp

<h5 class="margin-top-20"><strong>{{ __('General PHP Integration (cURL)') }}</strong></h5>
<p class="text-muted">{{ __('For any custom PHP site, use this helper function to submit customer data securely:') }}</p>

<pre class="well" style="max-height: 400px; overflow-y: auto; white-space: pre-wrap; word-wrap: break-word;">&lt;?php

function syncCustomerToFreeScout($customerData) {
    $syncUrl = '{{ $sync_url }}';
    $secretKey = '{{ $secret }}';

    // Prepare payload
    $customerData['timestamp'] = time();
    $payload = base64_encode(json_encode($customerData));
    $signature = hash_hmac('sha256', $payload, $secretKey);

    $postData = json_encode([
        'payload'   => $payload,
        'signature' => $signature
    ]);

    // Send HTTP POST request
    $ch = curl_init($syncUrl);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");
    curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 5);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Content-Length: ' . strlen($postData)
    ]);

    $result = curl_exec($ch);
    curl_close($ch);
    
    return json_decode($result, true);
}

// Example usage:
// syncCustomerToFreeScout([
//     'email' => 'client@domain.com',
//     'userid' => '12345',
//     'firstname' => 'John',
//     'lastname' => 'Doe',
//     'companyname' => 'Acme Corp'
// ]);
</pre>
