<?php

use Symfony\Component\Finder\Finder;

test('the core never references a module', function (string $directory) {
    // A text search also covers strings, comments, migrations and route files,
    // which a check of class dependencies would miss.
    $files = Finder::create()->files()->name('*.php')->in(dirname(__DIR__, 2).'/'.$directory);

    expect($files)->not->toBeEmpty();

    $offenders = [];

    foreach ($files as $file) {
        // Joined from two parts, so this file does not match its own search.
        if (str_contains($file->getContents(), 'Modules'.'\\')) {
            $offenders[] = $directory.'/'.$file->getRelativePathname();
        }
    }

    expect($offenders)->toBe([]);
})->with(['app', 'database', 'routes', 'tests']);
