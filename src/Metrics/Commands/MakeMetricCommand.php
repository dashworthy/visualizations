<?php

namespace Dashworthy\Visualizations\Metrics\Commands;

use Illuminate\Console\GeneratorCommand;

class MakeMetricCommand extends GeneratorCommand
{
    protected $signature = 'make:metric {name}';

    protected $type = 'metric';

    protected function getDefaultNamespace($rootNamespace): string
    {
        return $rootNamespace.'\Metrics';
    }

    public function getStub(): string
    {
        return __DIR__.'/../../../stubs/make-metric.stub';
    }
}
