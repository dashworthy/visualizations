<?php

namespace Dashworthy\Visualizations\FilterOperations\Sets;

use Dashworthy\Visualizations\Abstracts\FilterOperation;
use Dashworthy\Visualizations\Abstracts\Visualizable;
use Dashworthy\Visualizations\Data\FilterData;
use Dashworthy\Visualizations\Enums\FilterOperator;
use Dashworthy\Visualizations\Rules\ScalarRule;
use Illuminate\Support\Collection;

class NotIn extends FilterOperation
{
    public function canHandle(FilterOperator $filterOperator): bool
    {
        return $filterOperator === FilterOperator::NOT_IN;
    }

    /**
     * A list of single values, each bound to its own placeholder.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'value' => ['present', 'list'],
            'value.*' => ['nullable', new ScalarRule],
        ];
    }

    /**
     * The listed values are left out. A null in the list leaves out the rows with no value as well, in the same
     * condition, so it never reaches past the filter's own clause into the rest of its set.
     */
    protected function buildExpression(Visualizable $visualizable, FilterData $filterData): string
    {
        $column = $visualizable->getFilterWith();
        $values = $this->getValuesBesidesNull($filterData);
        // You MUST have one parameter per item in the array
        $notListed = $column.' NOT IN ('.implode(',', array_fill(0, count($values), '?')).')';

        if (! $this->listsNull($filterData)) {
            return $notListed;
        }

        return $values === [] ? $column.' IS NOT NULL' : '('.$notListed.' AND '.$column.' IS NOT NULL)';
    }

    /**
     * The column's bindings for each time the expression references it, with the listed values after the first.
     */
    protected function buildBindings(Visualizable $visualizable, FilterData $filterData): array
    {
        $columnBindings = $visualizable->getFilterWithBindings();
        $values = $this->getValuesBesidesNull($filterData);

        if (! $this->listsNull($filterData)) {
            return [...$columnBindings, ...$values];
        }

        return $values === [] ? $columnBindings : [...$columnBindings, ...$values, ...$columnBindings];
    }

    private function listsNull(FilterData $filterData): bool
    {
        return in_array(null, $this->getNormalizedValues($filterData), true);
    }

    /**
     * @return array<int, mixed>
     */
    private function getValuesBesidesNull(FilterData $filterData): array
    {
        return array_values(array_filter($this->getNormalizedValues($filterData), fn (mixed $value): bool => $value !== null));
    }

    /**
     * @return array<int, mixed>
     */
    private function getNormalizedValues(FilterData $filterData): array
    {
        return Collection::wrap($filterData->value)->map(fn ($value): mixed => $this->getNormalizedValue($value))->toArray();
    }
}
