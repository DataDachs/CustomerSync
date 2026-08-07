<?php

namespace Modules\CustomerSync\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Database\Eloquent\Factory;

define('CUSTOMERSYNC_MODULE', 'customersync');

class CustomerSyncServiceProvider extends ServiceProvider
{
    /**
     * Indicates if loading of the provider is deferred.
     *
     * @var bool
     */
    protected $defer = false;

    /**
     * Boot the application events.
     *
     * @return void
     */
    public function boot()
    {
        $this->registerConfig();
        $this->registerViews();
        $this->registerFactories();
        $this->loadMigrationsFrom(__DIR__ . '/../Database/Migrations');
        $this->hooks();
    }

    /**
     * Module hooks.
     */
    public function hooks()
    {
        // Add item to settings sections.
        \Eventy::addFilter('settings.sections', function($sections) {
            $sections['customer-sync'] = ['title' => __('Customer Sync'), 'icon' => 'transfer', 'order' => 280];

            return $sections;
        }, 20);

        // Section settings
        \Eventy::addFilter('settings.section_settings', function($settings, $section) {
           
            if ($section != 'customer-sync') {
                return $settings;
            }

            $configs = [];
            try {
                $configs = \Modules\CustomerSync\Entities\CustomerSyncConfig::all();
            } catch (\Exception $e) {
                // Table doesn't exist yet
            }

            $selectedId = request()->query('config_id') ?? request()->get('config_id') ?? $_GET['config_id'] ?? null;
            $activeConfig = null;

            if ($selectedId === 'new') {
                $activeConfig = new \Modules\CustomerSync\Entities\CustomerSyncConfig();
                $activeConfig->id = 'new';
                $activeConfig->name = '';
                $activeConfig->is_active = false;
                $activeConfig->overwrite_existing = true;
                $activeConfig->field_mapping = [];
                $activeConfig->secret_key = str_random(32);
            } elseif ($selectedId) {
                try {
                    $activeConfig = \Modules\CustomerSync\Entities\CustomerSyncConfig::find((int)$selectedId);
                } catch (\Exception $e) {
                    // Fail-safe
                }
            }

            // Fallback to first config if it exists
            if (!$activeConfig && count($configs) > 0) {
                $activeConfig = $configs->first();
            }

            // If still nothing, default to 'new' mode
            if (!$activeConfig) {
                $activeConfig = new \Modules\CustomerSync\Entities\CustomerSyncConfig();
                $activeConfig->id = 'new';
                $activeConfig->name = '';
                $activeConfig->is_active = false;
                $activeConfig->overwrite_existing = true;
                $activeConfig->field_mapping = [];
                $activeConfig->secret_key = str_random(32);
            }

            $settings['configs'] = $configs;
            $settings['active_config'] = $activeConfig;

            return $settings;
        }, 20, 2);

        // Section parameters.
        \Eventy::addFilter('settings.section_params', function($params, $section) {
           
            if ($section != 'customer-sync') {
                return $params;
            }

            $params = [
                'settings' => [],
            ];

            return $params;
        }, 20, 2);

        // Settings view name
        \Eventy::addFilter('settings.view', function($view, $section) {
            if ($section != 'customer-sync') {
                return $view;
            } else {
                return 'customersync::settings';
            }
        }, 20, 2);
    }

    /**
     * Register the service provider.
     *
     * @return void
     */
    public function register()
    {
        $this->registerTranslations();
    }

    /**
     * Register config.
     *
     * @return void
     */
    protected function registerConfig()
    {
        $this->publishes([
            __DIR__.'/../Config/config.php' => config_path('customersync.php'),
        ], 'config');
        $this->mergeConfigFrom(
            __DIR__.'/../Config/config.php', 'customersync'
        );
    }

    /**
     * Register views.
     *
     * @return void
     */
    public function registerViews()
    {
        $viewPath = resource_path('views/modules/customersync');

        $sourcePath = __DIR__.'/../Resources/views';

        $this->publishes([
            $sourcePath => $viewPath
        ],'views');

        $this->loadViewsFrom(array_merge(array_map(function ($path) {
            return $path . '/modules/customersync';
        }, \Config::get('view.paths')), [$sourcePath]), 'customersync');
    }

    /**
     * Register translations.
     *
     * @return void
     */
    public function registerTranslations()
    {
        $this->loadJsonTranslationsFrom(__DIR__ .'/../Resources/lang');
    }

    /**
     * Register an additional directory of factories.
     */
    public function registerFactories()
    {
        if (! app()->environment('production')) {
            app(Factory::class)->load(__DIR__ . '/../Database/factories');
        }
    }

    /**
     * Get the services provided by the provider.
     *
     * @return array
     */
    public function provides()
    {
        return [];
    }
}
