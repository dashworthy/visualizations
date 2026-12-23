<?php

use Dashworthy\Visualizations\Abstracts\FilterOperation;
use Dashworthy\Visualizations\Data\FilterData;
use Dashworthy\Visualizations\DataGrids\Columns\Text;
use Dashworthy\Visualizations\Enums\FilterOperator;
use Dashworthy\Visualizations\FilterOperations\Text\Contains;
use Dashworthy\Visualizations\FilterOperations\Text\DoesNotContain;
use Dashworthy\Visualizations\FilterOperations\Text\EndsWith;
use Dashworthy\Visualizations\FilterOperations\Text\StartsWith;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    // Each name but `axb` holds a character a LIKE pattern can read as special: the wildcards `_` and `%`, the `!`
    // the text filters escape with, and the `\` that MySQL, MariaDB and PostgreSQL escape with by default.
    foreach (['axb', 'a_b', 'a%b', 'a!b', 'a\\b'] as $name) {
        DB::table('users')->insert(['name' => $name, 'email' => 'user@example.com']);
    }
});

test('contains, starts with and ends with match a _, %, ! or \\ in the value only where the name holds it', function (FilterOperation $operation, FilterOperator $operator, string $value, array $names) {
    $query = DB::table('users')->orderBy('id');

    $operation->handle($query, Text::make('users.name', 'Name'), new FilterData('name', $value, $operator));

    expect($query->pluck('name')->all())->toBe($names);
})->with([
    'contains _' => [new Contains, FilterOperator::STRING_CONTAINS, '_', ['a_b']],
    'contains %' => [new Contains, FilterOperator::STRING_CONTAINS, '%', ['a%b']],
    'contains !' => [new Contains, FilterOperator::STRING_CONTAINS, '!', ['a!b']],
    'contains \\' => [new Contains, FilterOperator::STRING_CONTAINS, '\\', ['a\\b']],
    'starts with a_' => [new StartsWith, FilterOperator::STRING_STARTS_WITH, 'a_', ['a_b']],
    'starts with a%' => [new StartsWith, FilterOperator::STRING_STARTS_WITH, 'a%', ['a%b']],
    'starts with a!' => [new StartsWith, FilterOperator::STRING_STARTS_WITH, 'a!', ['a!b']],
    'starts with a\\' => [new StartsWith, FilterOperator::STRING_STARTS_WITH, 'a\\', ['a\\b']],
    'ends with _b' => [new EndsWith, FilterOperator::STRING_ENDS_WITH, '_b', ['a_b']],
    'ends with %b' => [new EndsWith, FilterOperator::STRING_ENDS_WITH, '%b', ['a%b']],
    'ends with !b' => [new EndsWith, FilterOperator::STRING_ENDS_WITH, '!b', ['a!b']],
    'ends with \\b' => [new EndsWith, FilterOperator::STRING_ENDS_WITH, '\\b', ['a\\b']],
]);

test('does not contain drops only the name that holds the _, %, ! or \\ in the value', function (string $value, array $names) {
    $query = DB::table('users')->orderBy('id');

    (new DoesNotContain)->handle($query, Text::make('users.name', 'Name'), new FilterData('name', $value, FilterOperator::STRING_DOES_NOT_CONTAIN));

    expect($query->pluck('name')->all())->toBe($names);
})->with([
    '_' => ['_', ['axb', 'a%b', 'a!b', 'a\\b']],
    '%' => ['%', ['axb', 'a_b', 'a!b', 'a\\b']],
    '!' => ['!', ['axb', 'a_b', 'a%b', 'a\\b']],
    '\\' => ['\\', ['axb', 'a_b', 'a%b', 'a!b']],
]);
