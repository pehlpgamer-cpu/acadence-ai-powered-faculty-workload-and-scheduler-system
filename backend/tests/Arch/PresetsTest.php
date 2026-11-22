<?php

use App\Providers\AppServiceProvider;

// TODO 1. configure Arch tests in its own folder "tests/Arch"
// TODO 2. not use presets to be more explicit with arch rules
describe('Built-in', function (): void {
    arch('Security')->preset()->security();
    // https://github.com/pestphp/pest/blob/3.x/src/ArchPresets/Security.php
    arch('PHP')->preset()->php();
    // https://github.com/pestphp/pest/blob/4.x/src/ArchPresets/Php.php
    // Controllers are excluded: the API splits PATCH (update) and PUT (replace) and has
    // workflow actions (archive, publish, exports), which the preset's resource-only method
    // list forbids. Controller rules live in Root/App/Http/ControllersTest instead.
    arch('Laravel')->preset()->laravel()
        ->ignoring('App\\Http\\Controllers')
        ->ignoring(AppServiceProvider::class); // *  Expecting 'App\Providers\TelescopeServiceProvider' not to be used on 'App\Providers\AppServiceProvider'
    // https://github.com/pestphp/pest/blob/3.x/src/ArchPresets/Laravel.php
});
