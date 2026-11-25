<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
 * Add permissions that were introduced after installation (existing role assignments are kept).
 * Run after upgrading: php artisan app:sync-permissions
 */
Artisan::command('app:sync-permissions', function () {
    $added = 0;
    foreach (\App\Support\Permissions::ALL as $slug => [$group, $name]) {
        $permission = \App\Models\Permission::firstOrNew(['slug' => $slug]);
        $added += $permission->exists ? 0 : 1;
        $permission->fill(['group_name' => $group, 'name' => $name])->save();
    }
    $this->info("Permissions synchronised ({$added} added).");
})->purpose('Synchronise the permission catalogue with the application');
