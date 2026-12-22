<?php

namespace Dashworthy\Visualizations\DataGrids\Commands;

use Illuminate\Console\GeneratorCommand;

class MakeDataGridCommand extends GeneratorCommand
{
    protected $signature = 'make:datagrid {name}';

    protected $type = 'data-grid';

    protected function getDefaultNamespace($rootNamespace): string
    {
        return $rootNamespace.'\DataGrids';
    }

    public function getStub(): string
    {
        return __DIR__.'/../../../stubs/make-data-grid.stub';
    }
}
