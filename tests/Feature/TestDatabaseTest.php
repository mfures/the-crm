<?php

use Illuminate\Support\Facades\DB;

test('tests run against the MySQL testing database', function () {
    expect(DB::connection()->getDriverName())->toBe('mysql')
        ->and(DB::scalar('select database()'))->toBe('testing');
});
