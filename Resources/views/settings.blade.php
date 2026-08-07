<div class="panel panel-default">
    <div class="panel-heading">
        <h3 class="panel-title">{{ __('Customer Sync Integrations') }}</h3>
    </div>
    
    <div class="panel-body">
        <!-- Configuration List Selector (Buttons) -->
        <div style="display: flex; flex-wrap: wrap; gap: 8px; align-items: center; margin-bottom: 20px; padding: 10px; background: #f9f9f9; border-radius: 4px; border: 1px solid #eee;">
            <strong style="margin-right: 10px;">{{ __('Your Integrations:') }}</strong>
            @foreach ($settings['configs'] as $cfg)
                <a href="{{ route('settings', ['section' => 'customer-sync']) }}?config_id={{ $cfg->id }}" 
                   class="btn btn-sm {{ $settings['active_config']->id == $cfg->id ? 'btn-primary' : 'btn-default' }}"
                   style="margin-right: 5px;">
                    {{ $cfg->name }} (ID: {{ $cfg->id }}) @if($cfg->is_active) <span class="label label-success" style="font-size: 9px; padding: 1px 3px;">{{ __('Active') }}</span> @else <span class="label label-warning" style="font-size: 9px; padding: 1px 3px;">{{ __('Inactive') }}</span> @endif
                </a>
            @endforeach
            <a href="{{ route('settings', ['section' => 'customer-sync']) }}?config_id=new" 
               class="btn btn-sm {{ $settings['active_config']->id === 'new' ? 'btn-success' : 'btn-default' }}">
                <i class="glyphicon glyphicon-plus"></i> {{ __('Create New') }}
            </a>
        </div>

        <form class="form-horizontal" method="POST" action="{{ route('customersync.settings.save') }}">
            {{ csrf_field() }}
            <input type="hidden" name="id" value="{{ $settings['active_config']->id }}">

            <div class="form-group">
                <label class="col-sm-3 control-label">{{ __('Integration Name') }}</label>
                <div class="col-sm-6">
                    <input type="text" class="form-control" name="name" value="{{ $settings['active_config']->name ?? '' }}" placeholder="e.g. WHMCS Billing, Custom Shop" required>
                </div>
            </div>

            <div class="form-group">
                <label class="col-sm-3 control-label">{{ __('Integration Type') }}</label>
                <div class="col-sm-6">
                    <select class="form-control" name="integration_type" id="integration_type" onchange="csToggleIntegrationType(this.value)">
                        <option value="whmcs" {{ ($settings['active_config']->integration_type ?? 'whmcs') === 'whmcs' ? 'selected' : '' }}>WHMCS</option>
                        <option value="generic" {{ ($settings['active_config']->integration_type ?? '') === 'generic' ? 'selected' : '' }}>Generic / Standard PHP</option>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label class="col-sm-3 control-label">{{ __('Activate Sync') }}</label>
                <div class="col-sm-6">
                    <div class="checkbox">
                        <label>
                            <input type="checkbox" name="is_active" value="1" {{ !empty($settings['active_config']->is_active) ? 'checked' : '' }}>
                            {{ __('Enable payload sync endpoint for this integration') }}
                        </label>
                    </div>
                </div>
            </div>

            <div class="form-group">
                <label class="col-sm-3 control-label">{{ __('Overwrite Mode') }}</label>
                <div class="col-sm-6">
                    <div class="checkbox">
                        <label>
                            <input type="checkbox" name="overwrite_existing" value="1" {{ ($settings['active_config']->id === 'new' || !empty($settings['active_config']->overwrite_existing)) ? 'checked' : '' }}>
                            {{ __('Overwrite existing fields in FreeScout with incoming values') }}
                        </label>
                    </div>
                </div>
            </div>

            <div class="form-group">
                <label class="col-sm-3 control-label">{{ __('Allowed Domains') }}</label>
                <div class="col-sm-6">
                    <textarea class="form-control" name="allowed_domains" rows="3" placeholder="whmcs.yourdomain.com&#10;billing.otherdomain.com">{{ $settings['active_config']->allowed_domains ?? '' }}</textarea>
                    <p class="help-block">{{ __('Allow only requests from these domains (CORS security). One domain per line.') }}</p>
                </div>
            </div>

            <div class="form-group">
                <label class="col-sm-3 control-label">{{ __('Shared Secret Key') }}</label>
                <div class="col-sm-6">
                    <input type="text" class="form-control" name="secret_key" value="{{ $settings['active_config']->secret_key ?? str_random(32) }}" required>
                    <p class="help-block">{{ __('Used to securely sign payloads. Keep this key secret.') }}</p>
                </div>
            </div>

            <h4 class="margin-top-30">{{ __('Field Mapping') }}</h4>
            <p class="text-muted">{{ __('Define the key names that your website sends (left) and map them to FreeScout profile fields (right).') }}</p>
            <div class="alert alert-info" style="margin-bottom: 20px;">
                <i class="glyphicon glyphicon-info-sign"></i> <strong>{{ __('Identifier Note:') }}</strong> {{ __('The customer email address is always used as the unique identifier to find or create the customer, so it is synced automatically and does not need to be mapped.') }}
            </div>

            @php
                $fs_fields = [
                    'first_name' => __('First Name'),
                    'last_name'  => __('Last Name'),
                    'company'    => __('Company Name'),
                    'phone'      => __('Phone Number'),
                    'address'    => __('Address'),
                    'city'       => __('City'),
                    'state'      => __('State'),
                    'zip'        => __('ZIP Code'),
                    'country'    => __('Country')
                ];

                $crm_fields = [];
                if (\Module::isActive('crm')) {
                    try {
                        foreach (\Modules\Crm\Entities\CustomerField::getCustomerFields() as $cf) {
                            $crm_fields['cf_' . $cf->id] = $cf->name . ' (' . __('CRM Custom Field') . ')';
                        }
                    } catch (\Exception $e) {
                        // CRM module may not be fully loaded
                    }
                }

                $all_fs_targets = array_merge($fs_fields, $crm_fields);
                $field_mapping = $settings['active_config']->field_mapping ?? [];

                // Default presets for a new config
                if ($settings['active_config']->id === 'new' && empty($field_mapping)) {
                    $field_mapping = [
                        'userid'      => '',
                        'firstname'   => 'first_name',
                        'lastname'    => 'last_name',
                        'phonenumber' => 'phone',
                        'companyname' => 'company',
                        'city'        => 'city',
                        'country'     => 'country',
                    ];
                }

                $whmcs_keys = [
                    'userid'             => 'User ID (userid)',
                    'firstname'          => 'First Name (firstname)',
                    'lastname'           => 'Last Name (lastname)',
                    'phonenumber'        => 'Phone Number (phonenumber)',
                    'companyname'        => 'Company Name (companyname)',
                    'address1'           => 'Address 1 (address1)',
                    'address2'           => 'Address 2 (address2)',
                    'city'               => 'City (city)',
                    'state'              => 'State (state)',
                    'postcode'           => 'Postcode (postcode)',
                    'country'            => 'Country (country)',
                    'contactid'          => 'Contact ID (contactid)',
                ];

                $generic_keys = [
                    'first_name'         => 'First Name (first_name)',
                    'last_name'          => 'Last Name (last_name)',
                    'phone'              => 'Phone (phone)',
                    'company'            => 'Company (company)',
                    'address'            => 'Address (address)',
                    'zip'                => 'Zip/Postal Code (zip)',
                    'state_custom'       => 'State/Province (state_custom)',
                    'city_custom'        => 'City (city_custom)',
                    'country_custom'     => 'Country (country_custom)',
                ];

                // Automatically expose CRM Custom Fields as incoming parameter keys only on the left side of Generic PHP
                foreach ($crm_fields as $cf_key => $cf_label) {
                    $generic_keys[$cf_key] = $cf_label;
                }
            @endphp

            <style>
                .mapping-row { display: none; }
                .type-whmcs .mapping-whmcs { display: table-row; }
                .type-generic .mapping-generic { display: table-row; }
            </style>

            <table class="table table-striped table-bordered type-{{ $settings['active_config']->integration_type ?? 'whmcs' }}" id="mapping-table">
                <thead>
                    <tr>
                        <th>{{ __('External Parameter Key (from your Website)') }}</th>
                        <th>{{ __('Map to FreeScout Profile Field') }}</th>
                    </tr>
                </thead>
                <tbody>
                    <!-- WHMCS Group -->
                    @foreach ($whmcs_keys as $ext_key => $ext_label)
                        <tr class="mapping-row mapping-whmcs">
                            <td><strong>{{ $ext_label }}</strong></td>
                            <td>
                                <select class="form-control" name="mapping[{{ $ext_key }}]">
                                    <option value="">-- {{ __('Do not import') }} --</option>
                                    @foreach ($all_fs_targets as $fs_key => $fs_label)
                                        <option value="{{ $fs_key }}" {{ (isset($field_mapping[$ext_key]) && $field_mapping[$ext_key] === $fs_key) ? 'selected' : '' }}>{{ $fs_label }}</option>
                                    @endforeach
                                </select>
                            </td>
                        </tr>
                    @endforeach



                    <!-- Generic Group -->
                    @foreach ($generic_keys as $ext_key => $ext_label)
                        <tr class="mapping-row mapping-generic">
                            <td><strong>{{ $ext_label }}</strong></td>
                            <td>
                                <select class="form-control" name="mapping[{{ $ext_key }}]">
                                    <option value="">-- {{ __('Do not import') }} --</option>
                                    @foreach ($all_fs_targets as $fs_key => $fs_label)
                                        <option value="{{ $fs_key }}" {{ (isset($field_mapping[$ext_key]) && $field_mapping[$ext_key] === $fs_key) ? 'selected' : '' }}>{{ $fs_label }}</option>
                                    @endforeach
                                </select>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <script>
                function csToggleIntegrationType(type) {
                    var tbl = document.getElementById('mapping-table');
                    if (tbl) {
                        tbl.className = 'table table-striped table-bordered type-' + type;
                    }
                }
            </script>

            <!-- Save & Delete actions -->
            <div class="form-group margin-top-20">
                <div class="col-sm-offset-3 col-sm-6" style="display: flex; gap: 10px;">
                    <button type="submit" class="btn btn-primary">{{ __('Save Integration') }}</button>
                    
                    @if ($settings['active_config']->id !== 'new')
                        <button type="submit" form="delete-form-{{ $settings['active_config']->id }}" class="btn btn-danger" onclick="return confirm('{{ __('Are you sure you want to delete this integration?') }}');">
                            {{ __('Delete') }}
                        </button>
                    @endif
                </div>
            </div>
        </form>

        @if ($settings['active_config']->id !== 'new')
            <form id="delete-form-{{ $settings['active_config']->id }}" method="POST" action="{{ route('customersync.settings.delete', ['id' => $settings['active_config']->id]) }}">
                {{ csrf_field() }}
            </form>
        @endif

        @if ($settings['active_config']->id !== 'new')
            <hr class="margin-top-30">
            <h3>{{ __('Embed & Sync Code Snippets') }}</h3>
            
            @if (!$settings['active_config']->is_active)
                <div class="alert alert-warning" style="margin-bottom: 20px;">
                    <i class="glyphicon glyphicon-warning-sign"></i> {{ __('Note: This integration is currently inactive. Please check "Activate Sync" and save to allow FreeScout to receive incoming data.') }}
                </div>
            @endif

            <p class="text-muted">{{ __('Use these snippets to sync your external website user profiles to FreeScout.') }}</p>

            <ul class="nav nav-tabs" role="tablist">
                <li role="presentation" class="active"><a href="#tab-whmcs" aria-controls="tab-whmcs" role="tab" data-toggle="tab">WHMCS (Smarty + JS)</a></li>
                <li role="presentation"><a href="#tab-php" aria-controls="tab-php" role="tab" data-toggle="tab">General PHP</a></li>
                <li role="presentation"><a href="#tab-js" aria-controls="tab-js" role="tab" data-toggle="tab">Standard JS</a></li>
            </ul>

            <div class="tab-content" style="padding-top: 15px;">
                <div role="tabpanel" class="tab-pane active" id="tab-whmcs">
                    @include('customersync::partials.smarty_code', ['config' => $settings['active_config']])
                </div>
                <div role="tabpanel" class="tab-pane" id="tab-php">
                    @include('customersync::partials.php_code', ['config' => $settings['active_config']])
                </div>
                <div role="tabpanel" class="tab-pane" id="tab-js">
                    @include('customersync::partials.js_code', ['config' => $settings['active_config']])
                </div>
            </div>
        @endif
    </div>
</div>

