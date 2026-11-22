<?php

$namespace = 'App\Http\Controllers';

arch('Naming Conventions')
    ->expect($namespace)
    ->toHaveSuffix('Controller');

arch("Only External Validation")
    ->expect($namespace)
    ->toUse('App\Http\Requests\*')
    ->toBeClasses()
    ->not->toUse('App\Http\Request');

arch('NOT a readonly class')
    ->expect($namespace)
    ->toBeClasses()
    ->not->toBeReadonly();

arch('Attributes')
    ->expect($namespace)
    ->toHaveAttribute('Dedoc\Scramble\Attributes\QueryParameter');
