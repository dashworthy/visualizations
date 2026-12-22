<?php

use Dashworthy\Visualizations\Abstracts\Visualizable;
use Dashworthy\Visualizations\Builders\FilterBuilder;
use Dashworthy\Visualizations\Data\FilterData;
use Dashworthy\Visualizations\Data\VisualizationData;
use Dashworthy\Visualizations\DataGrids\Columns\Number;
use Dashworthy\Visualizations\DataGrids\Columns\Text;
use Dashworthy\Visualizations\Enums\FilterOperator;
use Dashworthy\Visualizations\FilterOperations\Sets\In;
use Dashworthy\Visualizations\Query\GenerateVisualizationQuery;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

test('can handle', function () {
    $filter = new In;

    expect($filter->canHandle(FilterOperator::IN))->toBeTrue();
});

test('handles not null values', function () {
    $query = Mockery::mock(Builder::class);
    $visualizable = Mockery::mock(Visualizable::class);
    $filterData = new FilterData('created_at', ['value1', 'value2'], FilterOperator::IN);

    $visualizable->shouldReceive('getFilterWith')->andReturn('key');
    $visualizable->shouldReceive('isHavingRequired')->andReturn(false);
    $visualizable->shouldReceive('getFilterWithBindings')->andReturn([]);

    $query->shouldReceive('whereRaw')
        ->once()
        ->with('key IN (?,?)', ['value1', 'value2'])
        ->andReturnSelf();

    $query->shouldNotReceive('orWhereNull');

    $filter = new In;
    $result = $filter->handle($query, $visualizable, $filterData);

    expect($result)->toBe($query);
});

test('handles with null values', function () {
    $query = Mockery::mock(Builder::class);
    $visualizable = Mockery::mock(Visualizable::class);
    $filterData = new FilterData('created_at', ['value1', null], FilterOperator::IN);

    $visualizable->shouldReceive('getFilterWith')->andReturn('key');
    $visualizable->shouldReceive('isHavingRequired')->andReturn(false);
    $visualizable->shouldReceive('getFilterWithBindings')->andReturn([]);

    $query->shouldReceive('whereRaw')
        ->once()
        ->with('(key IN (?) OR key IS NULL)', ['value1'])
        ->andReturnSelf();

    $query->shouldNotReceive('orWhereNull');

    $filter = new In;
    $result = $filter->handle($query, $visualizable, $filterData);

    expect($result)->toBe($query);
});

test('binds a relative date as the date it stands for, as the default normalizers run on every value', function () {
    $this->travelTo(Carbon::parse('2026-10-05 15:30:00'));

    $query = DB::table('users');
    $visualizable = Mockery::mock(Visualizable::class);
    $filterData = new FilterData('created_at', ['-7 days', 'value'], FilterOperator::IN);

    $visualizable->shouldReceive('getFilterWith')->andReturn('created_at');
    $visualizable->shouldReceive('isHavingRequired')->andReturn(false);
    $visualizable->shouldReceive('getFilterWithBindings')->andReturn([]);

    (new In)->handle($query, $visualizable, $filterData);

    expect($query->getBindings())->toBe(['2026-09-29', 'value']);
});

/**
 * Ada, Bob and Cy; only Ada has been updated, so Bob's and Cy's updated_at hold no value.
 *
 * @param  array<int, mixed>  $columns
 * @return array<int, mixed>
 */
function namesFilteredBy(array $columns, Closure $filters): array
{
    DB::table('users')->insert([
        ['name' => 'Ada', 'email' => 'ada@example.com', 'updated_at' => '2026-01-01 00:00:00'],
        ['name' => 'Bob', 'email' => 'bob@example.com', 'updated_at' => null],
        ['name' => 'Cy', 'email' => 'cy@example.com', 'updated_at' => null],
    ]);
    $query = DB::table('users')->orderBy('users.name');

    GenerateVisualizationQuery::make()->handle(
        $query,
        collect([Text::make('users.name', 'Name'), ...$columns]),
        (new VisualizationData)->addAndFilterSet($filters),
    );

    return $query->pluck('column_Name')->all();
}

test('a null in the list keeps the other filters in its set', function () {
    // The null clause was added with orWhereNull beside the set's other filters, so it matched Cy too.
    $names = namesFilteredBy(
        [Text::make('users.updated_at', 'Updated')],
        fn (FilterBuilder $filters) => $filters->equals('column_Name', 'Bob')->in('column_Updated', [null]),
    );

    expect($names)->toBe(['Bob']);
});

test('a null in the list matches the rows of a column whose expression binds a value', function () {
    // whereNull() quoted the expression as a column name and bound none of its values.
    $names = namesFilteredBy(
        [Text::make('case when users.name = ? then users.name end', 'Nick', ['Ada'])],
        fn (FilterBuilder $filters) => $filters->in('column_Nick', ['Ada', null]),
    );

    expect($names)->toBe(['Ada', 'Bob', 'Cy']);
});

test('a zero in the list does not match rows with no value', function () {
    // in_array(null, [0]) is true, so a zero was read as a null.
    $names = namesFilteredBy(
        [Number::make('case when users.name = ? then 0 end', 'Score', ['Ada'])],
        fn (FilterBuilder $filters) => $filters->in('column_Score', [0]),
    );

    expect($names)->toBe(['Ada']);
});
