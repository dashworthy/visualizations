<?php

namespace Dashworthy\Visualizations\Charts\Commands;

use Illuminate\Console\GeneratorCommand;

class MakeChartCommand extends GeneratorCommand
{
    protected $signature = 'make:chart {name}';

    protected $type = 'chart';

    protected function getDefaultNamespace($rootNamespace): string
    {
        return $rootNamespace.'\Charts';
    }

    public function getStub(): string
    {
        return __DIR__.'/../../../stubs/make-chart.stub';
    }
}
