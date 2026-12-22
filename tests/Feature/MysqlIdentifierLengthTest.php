<?php

/*
|--------------------------------------------------------------------------
| MySQL identifier length guard
|--------------------------------------------------------------------------
|
| MySQL caps every identifier (index, unique, foreign key) at 64 chars.
| SQLite — our test database — does not, so an over-long Laravel-generated
| constraint name passes every test here and then kills `php artisan
| migrate` on a real MySQL/Laragon install with error 1059. (This exact
| failure hit the Hospital project with a 73-char unique name.)
|
| This test statically parses every migration, regenerates each constraint
| name the way Laravel does ({table}_{columns}_{type}), and asserts that
| every generated or explicit name fits in 64 chars. New module migrations
| are covered automatically.
|
*/

function freshHarvestIdentifierViolations(): array
{
    $violations = [];
    $checked = 0;

    $record = function (string $name, string $file) use (&$violations, &$checked) {
        $checked++;
        if (strlen($name) > 64) {
            $violations[] = $file.': "'.$name.'" is '.strlen($name).' chars (MySQL max 64)';
        }
    };

    $columnTypes = 'string|integer|bigInteger|unsignedBigInteger|foreignId|foreignUlid|foreignUuid|boolean|date|dateTime|timestamp|text|decimal|enum|json|uuid|ulid|char|float|double|tinyInteger|smallInteger|mediumInteger|time|year|binary|ipAddress|macAddress';

    foreach (glob(database_path('migrations/*.php')) as $path) {
        $file = basename($path);
        $content = file_get_contents($path);

        preg_match_all("/Schema::(?:create|table)\\(\\s*'([^']+)'/", $content, $tableMatches, PREG_OFFSET_CAPTURE);

        foreach ($tableMatches[1] as $i => $match) {
            $table = $match[0];
            $start = $tableMatches[0][$i][1];
            $end = $tableMatches[0][$i + 1][1] ?? strlen($content);
            $segment = substr($content, $start, $end - $start);

            foreach (explode(';', $segment) as $statement) {
                if (preg_match_all("/->(unique|index|primary)\\(\\s*\\[(.*?)\\]\\s*(?:,\\s*'([^']+)')?\\s*\\)/s", $statement, $composites, PREG_SET_ORDER)) {
                    foreach ($composites as $composite) {
                        [, $type, $columnsRaw, $explicit] = array_pad($composite, 4, null);

                        if ($explicit) {
                            $record($explicit, $file);
                        } elseif (! str_contains($columnsRaw, '$')) {
                            // Variable column lists (Spatie permission migration)
                            // cannot be resolved statically; that package's
                            // names are MySQL-safe.
                            preg_match_all("/'([^']+)'/", $columnsRaw, $cols);
                            $record($table.'_'.implode('_', $cols[1]).'_'.$type, $file);
                        }
                    }
                }

                $column = null;
                if (preg_match('/\$(?:table|t)->(?:'.$columnTypes.")\\(\\s*'([^']+)'/", $statement, $colMatch)) {
                    $column = $colMatch[1];
                }

                if (preg_match_all("/->(unique|index|primary)\\(\\s*(?:'([^']+)')?\\s*\\)/", $statement, $singles, PREG_SET_ORDER)) {
                    foreach ($singles as $single) {
                        [, $type, $arg] = array_pad($single, 3, null);

                        if ($column !== null) {
                            $record($arg ?: $table.'_'.$column.'_'.$type, $file);
                        } elseif ($arg !== null) {
                            $record($table.'_'.$arg.'_'.$type, $file);
                        }
                    }
                }

                if ($column !== null && str_contains($statement, '->constrained(')) {
                    $record($table.'_'.$column.'_foreign', $file);
                }
                if (preg_match("/->foreign\\(\\s*'([^']+)'\\s*(?:,\\s*'([^']+)')?\\s*\\)/", $statement, $fk)) {
                    $record($fk[2] ?? $table.'_'.$fk[1].'_foreign', $file);
                }
                if (preg_match("/->foreign\\(\\s*\\[(.*?)\\]\\s*(?:,\\s*'([^']+)')?\\s*\\)/s", $statement, $fkComposite)) {
                    if (! empty($fkComposite[2])) {
                        $record($fkComposite[2], $file);
                    } elseif (! str_contains($fkComposite[1], '$')) {
                        preg_match_all("/'([^']+)'/", $fkComposite[1], $cols);
                        $record($table.'_'.implode('_', $cols[1]).'_foreign', $file);
                    }
                }
            }
        }
    }

    return [$violations, $checked];
}

test('every migration constraint name fits MySQL 64-char identifier limit', function () {
    [$violations, $checked] = freshHarvestIdentifierViolations();

    // Guard against the parser silently matching nothing. The foundation
    // migrations yield 14 named constraints (Spatie's variable lists are
    // skipped); this count grows as module migrations are added.
    expect($checked)->toBeGreaterThan(10)
        ->and($violations)->toBeEmpty();
});

test('foundation migrations use explicit short constraint names', function () {
    $settings = file_get_contents(database_path('migrations/2026_12_21_180000_create_settings_table.php'));
    $isActive = file_get_contents(database_path('migrations/2026_12_21_180100_add_is_active_to_users_table.php'));

    expect($settings)->toContain("unique('settings_key_unique')")
        ->and($settings)->toContain('hasTable')
        ->and($isActive)->toContain("index('users_is_active_index')")
        ->and($isActive)->toContain('hasColumn');
});
