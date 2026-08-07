<?php

// Admin Settings & Operations
Route::group(['middleware' => ['web', 'auth', 'roles'], 'roles' => ['admin'], 'prefix' => \Helper::getSubdirectory(), 'namespace' => 'Modules\CustomerSync\Http\Controllers'], function()
{
    Route::get('/', 'CustomerSyncController@index');
    Route::post('/customersync/settings/save', 'CustomerSyncController@saveSettings')->name('customersync.settings.save');
    Route::post('/customersync/settings/delete/{id}', 'CustomerSyncController@deleteSettings')->name('customersync.settings.delete');
});

// External payload sync endpoint (CSRF bypassed)
Route::group(['middleware' => 'open', 'prefix' => \Helper::getSubdirectory(), 'namespace' => 'Modules\CustomerSync\Http\Controllers'], function()
{
    Route::match(['post', 'options'], '/customersync/sync/{id}', 'CustomerSyncController@sync')->name('customersync.sync');
});
