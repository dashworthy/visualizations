<?php

use Dashworthy\Visualizations\Abstracts\Visualizable;
use Dashworthy\Visualizations\Builders\FilterBuilder;
use Dashworthy\Visualizations\Data\FilterData;
use Dashworthy\Visualizations\Data\VisualizationData;
use Dashworthy\Visualizations\DataGrids\Columns\Text;
use Dashworthy\Visualizations\Enums\FilterOperator;
use Dashworthy\Visualizations\FilterOperations\Sets\NotIn;
use Dashworthy\Visualizations\Query\GenerateVisualizationQuery;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

test('can handle', function () {
    $filter = new NotIn;

    expect($filter->canHandle(FilterOperator::NOT_IN))->toBeTrue();
});

test('handles without nulls', function () {
    $query = Mockery::mock(Builder::class);
    $visualizable = Mockery::mock(Visualizable::class);
    $filterData = new FilterData('key', ['value1', 'value2'], FilterOperator::NOT_IN);

    $visualizable->shouldReceive('getFilterWith')->andReturn('key');
    $visualizable->shouldReceive('isHavingRequired')->andReturn(false);
    $visualizable->shouldReceive('getFilterWithBindings')->andReturn([]);

    $query->shouldNotReceive('orWhereNotNull');

    $query->shouldReceive('whereRaw')
        ->once()
        ->with('key NOT IN (?,?)', ['value1', 'value2'])
        ->andReturnSelf();

    $filter = new NotIn;
    $result = $filter->handle($query, $visualizable, $filterData);

    expect($result)->toBe($query);
});

test('handles with nulls', function () {
    $query = Mockery::mock(Builder::class);
    $visualizable = Mockery::mock(Visualizable::class);
    $filterData = new FilterData('key', ['value1', null], FilterOperator::NOT_IN);

    $visualizable->shouldReceive('getFilterWith')->andReturn('key');
    $visualizable->shouldReceive('isHavingRequired')->andReturn(false);
    $visualizable->shouldReceive('getFilterWithBindings')->andReturn([]);

    $query->shouldReceive('whereRaw')
        ->once()
        ->with('(key NOT IN (?) AND key IS NOT NULL)', ['value1'])
        ->andReturnSelf();

    $query->shouldNotReceive('orWhereNotNull');

    $filter = new NotIn;
    $result = $filter->handle($query, $visualizable, $filterData);

    expect($result)->toBe($query);
});

test('binds a relative date as the date it stands for, as the default normalizers run on every value', function () {
    $this->travelTo(Carbon::parse('2026-10-05 15:30:00'));

    $query = DB::table('users');
    $visualizable = Mockery::mock(Visualizable::class);
    $filterData = new FilterData('created_at', ['-7 days', 'value'], FilterOperator::NOT_IN);

    $visualizable->shouldReceive('getFilterWith')->andReturn('created_at');
    $visualizable->shouldReceive('isHavingRequired')->andReturn(false);
    $visualizable->shouldReceive('getFilterWithBindings')->andReturn([]);

    (new NotIn)->handle($query, $visualizable, $filterData);

    expect($query->getBindings())->toBe(['2026-09-29', 'value']);
});

/**
 * Ada and Bob have been updated, on different days; Cy has not, so Cy's updated_at holds no value.
 *
 * @return array<int, mixed>
 */
function namesNotIn(Closure $filters): array
{
    DB::table('users')->insert([
        ['name' => 'Ada', 'email' => 'ada@example.com', 'updated_at' => '2026-01-01 00:00:00'],
        ['name' => 'Bob', 'email' => 'bob@example.com', 'updated_at' => '2026-02-01 00:00:00'],
        ['name' => 'Cy', 'email' => 'cy@example.com', 'updated_at' => null],
    ]);
    $query = DB::table('users')->orderBy('users.name');

    GenerateVisualizationQuery::make()->handle(
        $query,
        collect([Text::make('users.name', 'Name'), Text::make('users.updated_at', 'Updated')]),
        (new VisualizationData)->addAndFilterSet($filters),
    );

    return $query->pluck('column_Name')->all();
}

test('a null in the list keeps the other filters in its set', function () {
    // The null clause was added with orWhereNotNull beside the set's other filters, so it matched Bob too.
    $names = namesNotIn(fn (FilterBuilder $filters) => $filters->equals('column_Name', 'Ada')->notIn('column_Updated', [null]));

    expect($names)->toBe(['Ada']);
});

test('a null in the list still leaves out the other values listed', function () {
    // NOT IN with a null in its list is never true, so only the IS NOT NULL clause decided, and Ada was kept.
    $names = namesNotIn(fn (FilterBuilder $filters) => $filters->notIn('column_Updated', ['2026-01-01 00:00:00', null]));

    expect($names)->toBe(['Bob']);
});
