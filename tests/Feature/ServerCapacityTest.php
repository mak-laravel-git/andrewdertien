<?php

/**
 * @return array<string, int>
 */
function phpWorkerLimits(): array
{
    preg_match_all('/^pm\.(\w+)\s*=\s*(\d+)/m', file_get_contents(base_path('docker/php-fpm.conf')), $matches);

    return array_map(intval(...), array_combine($matches[1], $matches[2]));
}

test('the php worker limits are a set php-fpm will start with', function () {
    $limits = phpWorkerLimits();

    expect($limits['min_spare_servers'])->toBeGreaterThan(0)
        ->and($limits['start_servers'])->toBeGreaterThanOrEqual($limits['min_spare_servers'])
        ->and($limits['start_servers'])->toBeLessThanOrEqual($limits['max_spare_servers'])
        ->and($limits['max_spare_servers'])->toBeLessThanOrEqual($limits['max_children']);
});

test('the php workers leave the database connections to spare', function () {
    $mysqlDefaultMaxConnections = 151;

    // While a new version is released, the old and new containers run side by side.
    expect(phpWorkerLimits()['max_children'] * 2)->toBeLessThan($mysqlDefaultMaxConnections);
});

test('every font says whether it is fetched before the page needs it', function () {
    $config = file_get_contents(base_path('vite.config.ts'));

    preg_match_all("/bunny\('([^']+)', \{(.*?)\}\),/s", $config, $fonts, PREG_SET_ORDER);

    $fetchedEarly = [];

    foreach ($fonts as [, $family, $options]) {
        expect($options)->toContain('preload:');

        if (! str_contains($options, 'preload: false')) {
            $fetchedEarly[] = $family;
        }
    }

    expect($fetchedEarly)->toBe(['DM Sans', 'Press Start 2P']);
});
