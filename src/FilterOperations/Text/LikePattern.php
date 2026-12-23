<?php

namespace Dashworthy\Visualizations\FilterOperations\Text;

/**
 * Escapes a text filter's value for its LIKE pattern, so a `%` or `_` in the value matches only itself.
 *
 * @internal
 */
final class LikePattern
{
    /**
     * Follows each `LIKE ?` whose pattern holds an escaped value. The escape is `!` because no one way of writing a
     * backslash here reads the same on every engine: MySQL and MariaDB read it by their NO_BACKSLASH_ESCAPES mode.
     */
    public const ESCAPE_CLAUSE = "ESCAPE '!'";

    public static function escape(mixed $value): string
    {
        return strtr((string) $value, ['!' => '!!', '%' => '!%', '_' => '!_']);
    }
}
