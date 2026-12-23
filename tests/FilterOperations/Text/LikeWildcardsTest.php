<?php

use Dashworthy\Visualizations\Abstracts\Visualizable;
use Dashworthy\Visualizations\Data\FilterData;
use Dashworthy\Visualizations\Enums\FilterOperator;
use Dashworthy\Visualizations\FilterOperations\Text\Contains;
use Dashworthy\Visualizations\FilterOperations\Text\DoesNotContain;
use Dashworthy\Visualizations\FilterOperations\Text\EndsWith;
use Dashworthy\Visualizations\FilterOperations\Text\StartsWith;
use Illuminate\Support\Facades\DB;

const LIKE_TEST_NAMES = ['a_b', 'axb', 'a%b', 'aXXb', 'a!b', 'a!!b', 'a!%b', 'a\\b', '_', '%', '!', 'plain', '_tail', 'head_', '%tail', 'head%', '!tail', 'head!'];

/**
 * Runs one text operation against a table of names and returns the names it keeps, in id order.
 *
 * @return array<int, string>
 */
function namesKeptBy(string $operation, FilterOperator $operator, string $value): array
{
    DB::table('users')->delete();
    DB::table('users')->insert(array_map(
        fn (string $name): array => ['name' => $name, 'email' => $name.'@example.com'],
        LIKE_TEST_NAMES,
    ));

    $query = DB::table('users');
    $visualizable = Mockery::mock(Visualizable::class);
    $visualizable->shouldReceive('getFilterWith')->andReturn('name');
    $visualizable->shouldReceive('isHavingRequired')->andReturn(false);
    $visualizable->shouldReceive('getFilterWithBindings')->andReturn([]);

    (new $operation)->handle($query, $visualizable, new FilterData('name', $value, $operator));

    return $query->orderBy('id')->pluck('name')->all();
}

dataset('like wildcard cases', [
    'contains _' => [Contains::class, FilterOperator::STRING_CONTAINS, '_', ['a_b', '_', '_tail', 'head_']],
    'contains %' => [Contains::class, FilterOperator::STRING_CONTAINS, '%', ['a%b', 'a!%b', '%', '%tail', 'head%']],
    'contains !' => [Contains::class, FilterOperator::STRING_CONTAINS, '!', ['a!b', 'a!!b', 'a!%b', '!', '!tail', 'head!']],
    'contains !%' => [Contains::class, FilterOperator::STRING_CONTAINS, '!%', ['a!%b']],
    'contains a_b' => [Contains::class, FilterOperator::STRING_CONTAINS, 'a_b', ['a_b']],
    'contains a%b' => [Contains::class, FilterOperator::STRING_CONTAINS, 'a%b', ['a%b']],
    'contains backslash' => [Contains::class, FilterOperator::STRING_CONTAINS, '\\', ['a\\b']],
    'starts with _' => [StartsWith::class, FilterOperator::STRING_STARTS_WITH, '_', ['_', '_tail']],
    'starts with %' => [StartsWith::class, FilterOperator::STRING_STARTS_WITH, '%', ['%', '%tail']],
    'starts with !' => [StartsWith::class, FilterOperator::STRING_STARTS_WITH, '!', ['!', '!tail']],
    'starts with a_' => [StartsWith::class, FilterOperator::STRING_STARTS_WITH, 'a_', ['a_b']],
    'ends with _' => [EndsWith::class, FilterOperator::STRING_ENDS_WITH, '_', ['_', 'head_']],
    'ends with %' => [EndsWith::class, FilterOperator::STRING_ENDS_WITH, '%', ['%', 'head%']],
    'ends with !' => [EndsWith::class, FilterOperator::STRING_ENDS_WITH, '!', ['!', 'head!']],
    'ends with _b' => [EndsWith::class, FilterOperator::STRING_ENDS_WITH, '_b', ['a_b']],
]);

test('a wildcard or escape character in the value matches only rows that hold it literally', function (string $operation, FilterOperator $operator, string $value, array $expected) {
    expect(namesKeptBy($operation, $operator, $value))->toBe($expected);
})->with('like wildcard cases');

test('does not contain drops only rows that hold the value literally', function (string $value) {
    $expected = array_values(array_filter(
        LIKE_TEST_NAMES,
        fn (string $name): bool => ! str_contains($name, $value),
    ));

    expect(namesKeptBy(DoesNotContain::class, FilterOperator::STRING_DOES_NOT_CONTAIN, $value))->toBe($expected);
})->with(['_', '%', '!', '!%', 'a_b', 'a%b', '\\']);

test('does not contain keeps a row whose column expression is null', function () {
    DB::table('users')->delete();
    DB::table('users')->insert([
        ['name' => 'a_b', 'email' => 'one@example.com'],
        ['name' => 'axb', 'email' => 'two@example.com'],
    ]);
    $query = DB::table('users');
    $visualizable = Mockery::mock(Visualizable::class);
    $visualizable->shouldReceive('getFilterWith')->andReturn('nullif(name, ?)');
    $visualizable->shouldReceive('isHavingRequired')->andReturn(false);
    $visualizable->shouldReceive('getFilterWithBindings')->andReturn(['axb']);

    (new DoesNotContain)->handle($query, $visualizable, new FilterData('name', '_', FilterOperator::STRING_DOES_NOT_CONTAIN));

    expect($query->orderBy('id')->pluck('name')->all())->toBe(['axb']);
});

test('the escape clause names a character that is not special in a MySQL, MariaDB or SQLite string literal', function () {
    $visualizable = Mockery::mock(Visualizable::class);
    $visualizable->shouldReceive('getFilterWith')->andReturn('name');

    foreach ([Contains::class, StartsWith::class, EndsWith::class, DoesNotContain::class] as $operation) {
        $expression = (new ReflectionMethod($operation, 'buildExpression'))->invoke(new $operation, $visualizable, new FilterData('name', 'x', FilterOperator::STRING_CONTAINS));

        expect($expression)->toContain("ESCAPE '!'");
    }
});
