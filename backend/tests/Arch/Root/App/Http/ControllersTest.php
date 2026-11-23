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

/*
 * Scramble reads query parameters from method attributes, so every listing (index)
 * documents its own. Exempt only listings that take no query parameters at all.
 */
test('Attributes: every index method documents its query parameters', function () use ($namespace): void {
    $exempt = [
        App\Http\Controllers\Api\V1\CurriculumVersionController::class, // versions are scoped by the program path parameter
        App\Http\Controllers\Api\V1\SectionOfferingController::class, // the section path parameter supplies the preview scope
        App\Http\Controllers\Api\V1\FacultyDesignationController::class, // returns the whole small catalog
    ];
    $root = dirname(__DIR__, 5).'/app/Http/Controllers';
    $missing = [];

    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS)) as $file) {
        if ($file->getExtension() !== 'php') {
            continue;
        }
        $relative = str_replace('/', '\\', substr(str_replace('\\', '/', $file->getPathname()), strlen(str_replace('\\', '/', $root)) + 1, -4));
        $class = $namespace.'\\'.$relative;
        if (! class_exists($class) || ! method_exists($class, 'index') || in_array($class, $exempt, true)) {
            continue;
        }
        if ((new ReflectionMethod($class, 'index'))->getAttributes(Dedoc\Scramble\Attributes\QueryParameter::class) === []) {
            $missing[] = $class;
        }
    }

    expect($missing)->toBe([]);
});
