@php
    $sync_url = rtrim(config('app.url'), '/') . '/customersync/sync/' . $config->id;
    $secret = $config->secret_key ?? '';
    $mapping = $config->field_mapping ?? [];
    $active_keys = array_keys(array_filter($mapping));
@endphp

<h5 class="margin-top-20"><strong>{{ __('1. WHMCS Hook File') }}</strong></h5>
<p class="text-muted">{{ __('Save this code as') }} <code>includes/hooks/spFreescoutHook.php</code> {{ __('in your WHMCS directory:') }}</p>

<pre class="well" style="max-height: 400px; overflow-y: auto; white-space: pre-wrap; word-wrap: break-word;">&lt;?php

if (!defined('WHMCS')) {
    die('This file cannot be accessed directly');
}

add_hook('ClientAreaPage', 1, function ($vars) {
    $client = $vars['clientsdetails'] ?? [];

    if (empty($client['email'])) {
        return [];
    }
@if (in_array('phonenumber', $active_keys))

    $phonecc = $client['phonecc'] ?? '';
    $phonenumber = $client['phonenumber'] ?? '';
    if (!empty($phonecc)) {
        $phonenumber = ltrim($phonenumber, '0');
        $full_phone = '+' . $phonecc . $phonenumber;
    } else {
        $full_phone = $phonenumber;
    }
@endif

    $data = [
@foreach ($active_keys as $wkey)
@if ($wkey === 'phonenumber')
        'phonenumber' => $full_phone,
@else
        '{{ $wkey }}' => $client['{{ $wkey }}'] ?? '',
@endif
@endforeach
        'email'     => $client['email'] ?? '',
        'timestamp' => time(),
    ];

    $payload   = base64_encode(json_encode($data));
    $signature = hash_hmac('sha256', $payload, '{{ $secret }}');

    return [
        'freescout_payload'   => $payload,
        'freescout_signature' => $signature,
    ];
});
</pre>

<h5 class="margin-top-20"><strong>{{ __('2. WHMCS Template Integration') }}</strong></h5>
<p class="text-muted">{{ __('Add this Javascript code block to your WHMCS template footer (e.g. footer.tpl):') }}</p>

<pre class="well" style="max-height: 400px; overflow-y: auto; white-space: pre-wrap; word-wrap: break-word;">{if $smarty.session.adminid > 0}
    &lt;!-- admin is logged in --&gt;
{else}
    {if $freescout_payload}
        &lt;script&gt;
            (function() {
                fetch("{{ $sync_url }}", {
                        method: "POST",
                        headers: { "Content-Type": "application/json" },
                        body: JSON.stringify({
                            payload: "{$freescout_payload}",
                            signature: "{$freescout_signature}"
                        })
                    })
                    .catch(function(e) {});
            })();
        &lt;/script&gt;
    {/if}
{/if}
</pre>
