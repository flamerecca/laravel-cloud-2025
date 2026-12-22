<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind a different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function something()
{
    // ..
}

/**
 * Reads the names in a WebAssembly module's export section, so a stale module that
 * merely contains a name somewhere in its debug data is not mistaken for a real export.
 *
 * @return list<string>
 */
function wasmExports(string $binary): array
{
    $offset = 8; // magic number and version

    $leb = function () use ($binary, &$offset): int {
        $value = 0;
        $shift = 0;
        do {
            $byte = ord($binary[$offset++]);
            $value |= ($byte & 0x7F) << $shift;
            $shift += 7;
        } while ($byte & 0x80);

        return $value;
    };

    while ($offset < strlen($binary)) {
        $id = ord($binary[$offset++]);
        $size = $leb();
        $end = $offset + $size;

        if ($id !== 7) {
            $offset = $end;

            continue;
        }

        $names = [];
        for ($count = $leb(); $count > 0; $count--) {
            $length = $leb();
            $names[] = substr($binary, $offset, $length);
            $offset += $length;
            $offset++; // export kind
            $leb(); // index
        }

        return $names;
    }

    return [];
}
