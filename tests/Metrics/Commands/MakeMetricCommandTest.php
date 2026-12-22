<?php

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

afterEach(function () {
    $path = app_path('Metrics');
    if (File::isDirectory($path)) {
        File::deleteDirectory($path);
    }
});

it('creates a metric class in the Metrics directory', function () {
    $this->artisan('make:metric', ['name' => 'RevenueMetric'])
        ->assertExitCode(0);

    expect(file_exists(app_path('Metrics/RevenueMetric.php')))->toBeTrue();
});

it('generates a class that extends Metric', function () {
    $this->artisan('make:metric', ['name' => 'RevenueMetric'])
        ->assertExitCode(0);

    $contents = file_get_contents(app_path('Metrics/RevenueMetric.php'));

    expect($contents)
        ->toContain('class RevenueMetric extends Metric')
        ->toContain('use Dashworthy\Visualizations\Metrics\Abstracts\Metric;');
});

it('generates a class with getValue and getQuery methods', function () {
    $this->artisan('make:metric', ['name' => 'RevenueMetric'])
        ->assertExitCode(0);

    $contents = file_get_contents(app_path('Metrics/RevenueMetric.php'));

    expect($contents)
        ->toContain('public function getValue(): Value')
        ->toContain('public function getQuery(): Builder');
});

it('places the class in the App\Metrics namespace', function () {
    $this->artisan('make:metric', ['name' => 'RevenueMetric'])
        ->assertExitCode(0);

    $contents = file_get_contents(app_path('Metrics/RevenueMetric.php'));

    expect($contents)->toContain('namespace App\Metrics;');
});

it('replaces the METRIC_NAME placeholder with the provided name', function () {
    $this->artisan('make:metric', ['name' => 'SalesMetric'])
        ->assertExitCode(0);

    $contents = file_get_contents(app_path('Metrics/SalesMetric.php'));

    expect($contents)
        ->toContain('class SalesMetric extends Metric')
        ->not->toContain('METRIC_NAME');
});

it('names the class by its base name and the namespace by its path', function (string $name, string $path, string $namespace, string $class) {
    $generated = app_path($path);
    expect($generated)->not->toBeFile();

    try {
        $this->artisan('make:metric', ['name' => $name])
            ->assertExitCode(0);

        expect($generated)->toBeFile();

        $content = file_get_contents($generated);
        // Stops before \r too: a Windows checkout can give the stub CRLF line endings.
        preg_match('/^namespace [^\r\n]*/m', $content, $namespaceLine);
        preg_match('/^class [^\r\n]*/m', $content, $classLine);

        expect($namespaceLine[0] ?? null)->toBe("namespace {$namespace};")
            ->and($classLine[0] ?? null)->toBe("class {$class} extends Metric");
    } finally {
        File::deleteDirectory(app_path(Str::before($path, '/')));
    }
})->with([
    'a plain name' => ['RevenueMetric', 'Metrics/RevenueMetric.php', 'App\Metrics', 'RevenueMetric'],
    'a path under the default namespace' => ['Reports/RevenueMetric', 'Metrics/Reports/RevenueMetric.php', 'App\Metrics\Reports', 'RevenueMetric'],
    'a nested path with slashes' => ['App/Domains/Sales/Metrics/RevenueMetric', 'Domains/Sales/Metrics/RevenueMetric.php', 'App\Domains\Sales\Metrics', 'RevenueMetric'],
    'a fully qualified name with backslashes' => ['App\Domains\Sales\Metrics\RevenueMetric', 'Domains/Sales/Metrics/RevenueMetric.php', 'App\Domains\Sales\Metrics', 'RevenueMetric'],
]);
