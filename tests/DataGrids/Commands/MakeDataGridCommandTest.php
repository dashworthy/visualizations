<?php

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

test('make datagrid command creates file', function () {
    $this->artisan('make:datagrid', ['name' => 'TestDataGrid'])
        ->assertExitCode(0);

    $expectedPath = app_path('DataGrids/TestDataGrid.php');
    expect($expectedPath)->toBeFile();

    $content = file_get_contents($expectedPath);
    expect($content)->toContain('class TestDataGrid extends DataGrid');
    expect($content)->toContain('namespace App\DataGrids;');
    expect($content)->toContain('use Dashworthy\Visualizations\DataGrids\Abstracts\DataGrid;');
    expect($content)->toContain('getColumns()');
    expect($content)->toContain('getQuery()');

    unlink($expectedPath);
    if (is_dir(app_path('DataGrids'))) {
        File::deleteDirectory(app_path('DataGrids'));
    }
});

test('make datagrid command names the class by its base name and the namespace by its path', function (string $name, string $path, string $namespace, string $class) {
    $generated = app_path($path);
    expect($generated)->not->toBeFile();

    try {
        $this->artisan('make:datagrid', ['name' => $name])
            ->assertExitCode(0);

        expect($generated)->toBeFile();

        $content = file_get_contents($generated);
        // Stops before \r too: a Windows checkout can give the stub CRLF line endings.
        preg_match('/^namespace [^\r\n]*/m', $content, $namespaceLine);
        preg_match('/^class [^\r\n]*/m', $content, $classLine);

        expect($namespaceLine[0] ?? null)->toBe("namespace {$namespace};")
            ->and($classLine[0] ?? null)->toBe("class {$class} extends DataGrid");
    } finally {
        File::deleteDirectory(app_path(Str::before($path, '/')));
    }
})->with([
    'a plain name' => ['PersonDataGrid', 'DataGrids/PersonDataGrid.php', 'App\DataGrids', 'PersonDataGrid'],
    'a path under the default namespace' => ['Reports/SalesDataGrid', 'DataGrids/Reports/SalesDataGrid.php', 'App\DataGrids\Reports', 'SalesDataGrid'],
    'a nested path with slashes' => ['App/Domains/Access/People/DataGrids/PersonDataGrid', 'Domains/Access/People/DataGrids/PersonDataGrid.php', 'App\Domains\Access\People\DataGrids', 'PersonDataGrid'],
    'a fully qualified name with backslashes' => ['App\Domains\Access\People\DataGrids\PersonDataGrid', 'Domains/Access/People/DataGrids/PersonDataGrid.php', 'App\Domains\Access\People\DataGrids', 'PersonDataGrid'],
]);

test('make datagrid command replaces name placeholder', function () {
    $this->artisan('make:datagrid', ['name' => 'OrderDataGrid'])
        ->assertExitCode(0);

    $expectedPath = app_path('DataGrids/OrderDataGrid.php');
    expect($expectedPath)->toBeFile();

    $content = file_get_contents($expectedPath);
    expect($content)->not->toContain('DATA_GRID_NAME');
    expect($content)->toContain('class OrderDataGrid extends DataGrid');

    unlink($expectedPath);
    if (is_dir(app_path('DataGrids'))) {
        File::deleteDirectory(app_path('DataGrids'));
    }
});
