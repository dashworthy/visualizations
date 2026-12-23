# Changelog

All notable changes to `visualizations` will be documented in this file.

## 1.0.1 - Unreleased

### Fixed

- `Contains`, `StartsWith`, `EndsWith` and `DoesNotContain` treat `%`, `_` and `!` in a filter value as literal characters. Before, `%` and `_` were LIKE wildcards, so a search for `_` or `%` matched every row. The four operations now escape the value with `!` and end their LIKE with `ESCAPE '!'`, which reads the same on MySQL, MariaDB, SQLite and PostgreSQL whether or not backslash escapes are on. A custom operation that builds a LIKE from a user's value can call `escapeLike()` and `LIKE_ESCAPE_CLAUSE` from `Abstracts\FilterOperation`.

## 1.0.0 - 2026-12-23

The first stable release, cut from the `1.x` branch. It follows 0.5.0.

### Breaking changes

- Requires PHP 8.4 and Laravel 13 (`illuminate/contracts` ^13.0). PHP 8.3 and Laravel 11 and 12 are no longer supported.
- `FilterOperationContract` adds `rules(): array`, the validation rules for the values an operation can bind. An operation that implements the contract directly must add it. One that extends `Abstracts\FilterOperation` inherits a default that admits one scalar value or null.
- `Abstracts\FilterOperation` now implements `handle()` and declares `buildExpression()` as abstract. A custom operation that extends it must implement `buildExpression()`, and can override `buildBindings()`.
- A filter's value is now validated against the rules of the operation that binds it. A request that sends a list where an operation binds one value fails validation instead of reaching the query. `In` and `NotIn` take a list of scalar values or nulls.

### Added

- Hydrated columns. A DataGrid column can be declared with a hydrator, a `Contracts\HydratorContract` instance or class name, in place of its SQL: `Text::make(UserNotesHydrator::class, 'Notes')`. Its values are filled after the page is fetched, with one `resolve()` call for the whole page. A hydrated column is never sortable or filterable.
- The `make:hydrator` command, which generates a hydrator class.
- `Contracts\HandlesDataGridViews`. For a grid that implements it, `Route::dataGrid()` registers all six saved-view routes: list, store, update, destroy, set default and clear default. Each handler takes only the request and reads the view id with `$request->route('view')`.
- `Normalizers\RelativeDateNormalizer`, in the default `normalizers` config. A comparison filter value such as `-7 days` becomes the date of the first day of that window, today included, as `Y-m-d` in the app timezone. An application that published `config/visualizations.php` must add it to its own `normalizers` list.
- `Abstracts\Visualization`, the base class `Chart`, `DataGrid` and `Metric` now extend. It holds their route naming, schema envelope, authorization, query generation and query event.
- `VisualizationData::fromRequest()`, which reads the filter sets and sorts from any request.
- `Rules\ScalarRule` and `Data\FetchedData`.
- `FilterData`, `FilterSetData` and `SortData` implement `Arrayable`.

### Fixed

- `In` and `NotIn` keep a listed `null` inside their own condition. Before, it was added beside the set's other filters, so it matched rows those filters had excluded.
- `DoesNotContain` binds its column's bindings for both places its expression uses the column.
- A collection of filter sets or sorts serialises to the snake_case wire shape (`filter_operator`, `sort_operator`), not to camelCase public properties.
- `make:datagrid`, `make:chart`, `make:metric` and `make:hydrator` name the class by its base name when given a path, such as `Reports/SalesDataGrid`.
- The README installs with `composer require` alone. The package has no migrations, and its config publishes with the `visualizations-config` tag.

### Deprecated

- A grid that does not implement `HandlesDataGridViews` still gets the `views`, `views.store` and `views.destroy` routes when it defines `handleViews()`, `handleViewStore()` or `handleViewDestroy()`. This method detection is deprecated and will be removed in a future major release. Implement `HandlesDataGridViews` instead.

## 0.x

Releases 0.1.0 to 0.5.0 were cut from the `0.x` branch. Their notes are on their tags' GitHub releases: https://github.com/dashworthy/visualizations/releases
