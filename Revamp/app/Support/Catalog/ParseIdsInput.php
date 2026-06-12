<?php

namespace App\Support\Catalog;

final class ParseIdsInput
{
    /**
     * @param  mixed  $input
     * @return array<int, int>
     */
    public static function parse(mixed $input): array
    {
        if ($input === null || $input === '' || $input === []) {
            return [];
        }

        $values = is_array($input) ? $input : [$input];
        $ids = [];

        foreach ($values as $id) {
            $id = (int) $id;
            if ($id > 0) {
                $ids[] = $id;
            }
        }

        return $ids;
    }
}
