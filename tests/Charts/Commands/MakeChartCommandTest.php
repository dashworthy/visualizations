<?php

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

afterEach(function () {
    $path = app_path('Charts');
    if (File::isDirectory($path)) {
        File::deleteDirectory($path);
    }
});

it('creates a chart class in the Charts directory', function () {
    $this->artisan('make:chart', ['name' => 'RevenueChart'])
        ->assertExitCode(0);

    expect(file_exists(app_path('Charts/RevenueChart.php')))->toBeTrue();
});

it('generates a class that extends Chart', function () {
    $this->artisan('make:chart', ['name' => 'RevenueChart'])
        ->assertExitCode(0);

    $contents = file_get_contents(app_path('Charts/RevenueChart.php'));

    expect($contents)
        ->toContain('class RevenueChart extends Chart')
        ->toContain('use Dashworthy\Visualizations\Charts\Abstracts\Chart;');
});

it('generates a class with getLabel, getDatasets, and getQuery methods', function () {
    $this->artisan('make:chart', ['name' => 'RevenueChart'])
        ->assertExitCode(0);

    $contents = file_get_contents(app_path('Charts/RevenueChart.php'));

    expect($contents)
        ->toContain('public function getLabel(): Label')
        ->toContain('public function getDatasets(): Collection')
        ->toContain('public function getQuery(): Builder');
});

it('places the class in the App\Charts namespace', function () {
    $this->artisan('make:chart', ['name' => 'RevenueChart'])
        ->assertExitCode(0);

    $contents = file_get_contents(app_path('Charts/RevenueChart.php'));

    expect($contents)->toContain('namespace App\Charts;');
});

it('replaces the CHART_NAME placeholder with the provided name', function () {
    $this->artisan('make:chart', ['name' => 'SalesChart'])
        ->assertExitCode(0);

    $contents = file_get_contents(app_path('Charts/SalesChart.php'));

    expect($contents)
        ->toContain('class SalesChart extends Chart')
        ->not->toContain('CHART_NAME');
});

it('names the class by its base name and the namespace by its path', function (string $name, string $path, string $namespace, string $class) {
    $generated = app_path($path);
    expect($generated)->not->toBeFile();

    try {
        $this->artisan('make:chart', ['name' => $name])
            ->assertExitCode(0);

        expect($generated)->toBeFile();

        $content = file_get_contents($generated);
        // Stops before \r too: a Windows checkout can give the stub CRLF line endings.
        preg_match('/^namespace [^\r\n]*/m', $content, $namespaceLine);
        preg_match('/^class [^\r\n]*/m', $content, $classLine);

        expect($namespaceLine[0] ?? null)->toBe("namespace {$namespace};")
            ->and($classLine[0] ?? null)->toBe("class {$class} extends Chart");
    } finally {
        File::deleteDirectory(app_path(Str::before($path, '/')));
    }
})->with([
    'a plain name' => ['RevenueChart', 'Charts/RevenueChart.php', 'App\Charts', 'RevenueChart'],
    'a path under the default namespace' => ['Reports/RevenueChart', 'Charts/Reports/RevenueChart.php', 'App\Charts\Reports', 'RevenueChart'],
    'a nested path with slashes' => ['App/Domains/Sales/Charts/RevenueChart', 'Domains/Sales/Charts/RevenueChart.php', 'App\Domains\Sales\Charts', 'RevenueChart'],
    'a fully qualified name with backslashes' => ['App\Domains\Sales\Charts\RevenueChart', 'Domains/Sales/Charts/RevenueChart.php', 'App\Domains\Sales\Charts', 'RevenueChart'],
]);
