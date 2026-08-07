@php
    $sync_url = rtrim(config('app.url'), '/') . '/customersync/sync/' . $config->id;
    $secret = $config->secret_key ?? '';
    $mapping = $config->field_mapping ?? [];
    $active_keys = array_keys(array_filter($mapping));
@endphp

<h5 class="margin-top-20"><strong>{{ __('Standard Javascript (Fetch)') }}</strong></h5>
<p class="text-muted">{{ __('Use this Javascript function to send custom payloads to FreeScout.') }}</p>

<div class="alert alert-warning">
    <strong>{{ __('Security Warning:') }}</strong> {{ __('To protect your Shared Secret Key, payloads should be generated and signed on your backend (PHP) before passing them to the frontend Javascript.') }}
</div>

<pre class="well" style="max-height: 400px; overflow-y: auto; white-space: pre-wrap; word-wrap: break-word;">// 1. Generate and sign the payload on your server (PHP example):
/*
&lt;?php
$data = [
    'email' => 'customer@domain.com',
    'timestamp' => time(),
    'firstname' => 'John',
    'lastname' => 'Doe'
];
$payload = base64_encode(json_encode($data));
$signature = hash_hmac('sha256', $payload, '{{ $secret }}');
?&gt;
*/

// 2. Fetch the signed payload in Javascript and POST it to FreeScout:
var payload = "&lt;?php echo $payload; ?&gt;";
var signature = "&lt;?php echo $signature; ?&gt;";

fetch("{{ $sync_url }}", {
    method: "POST",
    headers: {
        "Content-Type": "application/json"
    },
    body: JSON.stringify({
        payload: payload,
        signature: signature
    })
})
.then(response => response.json())
.then(data => console.log("Success:", data))
.catch(error => console.error("Error:", error));
</pre>
