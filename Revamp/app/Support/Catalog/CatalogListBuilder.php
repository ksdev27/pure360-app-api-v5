<?php

namespace App\Support\Catalog;

class CatalogListBuilder
{
    /**
     * Pivot multi-language detail rows into aggregated catalog items.
     *
     * @param  array<int, array<string, mixed>>  $rows
     * @param  array<int, string>  $languageCodes
     * @param  array<string, array<string, string>>  $allowedFields
     * @param  array<int, string>  $need
     * @return array<int, array<string, mixed>>
     */
    public function build(array $rows, array $languageCodes, array $allowedFields, array $need = []): array
    {
        $list = [];

        foreach ($rows as $item) {
            $id = (int) $item['id'];

            if (! isset($list[$id])) {
                $list[$id] = ['id' => $id];

                foreach ($allowedFields as $type => $fieldList) {
                    if ($type === 'array') {
                        continue;
                    }

                    foreach ($fieldList as $key => $val) {
                        if ($need !== [] && ! in_array($key, $need, true)) {
                            continue;
                        }

                        $list[$id][$key] = match ($type) {
                            'string' => (string) ($item[$val] ?? ''),
                            'int' => (int) ($item[$val] ?? 0),
                            'double' => (float) ($item[$val] ?? 0),
                            'boolean' => (bool) ($item[$val] ?? false),
                            default => $item[$val] ?? null,
                        };
                    }
                }

                foreach ($allowedFields['array'] ?? [] as $key => $val) {
                    if ($need === [] || in_array($key, $need, true)) {
                        $list[$id][$key] = [];
                    }
                }
            }

            $languageId = (int) ($item['language_id'] ?? 0);
            if ($languageId && isset($languageCodes[$languageId])) {
                $code = $languageCodes[$languageId];
                foreach ($allowedFields['array'] ?? [] as $key => $val) {
                    if (isset($list[$id][$key]) && is_array($list[$id][$key])) {
                        $list[$id][$key][$code] = $item[$val] ?? '';
                    }
                }
            }
        }

        return array_values($list);
    }
}
