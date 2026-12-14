<?php
    namespace App\Traits;

use App\Models\FormDatabaseTableColumn;
use App\Models\ThirdType;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

    trait ThirdUtils
    {
        public function getThirdTypes($third) {
            $tnsThirdTypeColumns = ThirdType::with('tnsThirdTypeColumns')->get();
            $thirdTypes = [];
            foreach ($tnsThirdTypeColumns as $type) {
                $columns = $type->tnsThirdTypeColumns->pluck('column');
                $status = collect($columns)->every(function ($column) use ($third) {
                    return isset($third->{$column}) && $third->{$column} === 'S';
                });
                if($status === true) {
                    $thirdTypes[] = $type->id;
                }
            }
            return $thirdTypes;
        }

        public function fillFormDatas($tnsThird, $formId, $elements) {
            $queryFormTables = FormDatabaseTableColumn::from('forms_database_table_columns as fdtc')
            ->select(
                'dtc.column_name as columnName',
                'dtc.connection as connection',
                'dtc.third_key as thirdKey',
                'dtc.table_name as tableName',
                'dtc.default_on_null as defaultOnNull',
                'fdtc.element as element'
            )
            ->join('database_table_columns as dtc', 'fdtc.database_table_column', 'dtc.id')
            ->where('fdtc.form', $formId)
            ->whereIn('fdtc.element', $elements)
            ->get();
 
            if($queryFormTables->isNotEmpty()) {
                $databaseTables = collect($queryFormTables)
                ->groupBy(fn ($item) =>
                    $item['connection'] . '|' .
                    $item['tableName'] . '|' .
                    $item['thirdKey']
                )
                ->map(function ($items) {
                    $first = $items->first();
                    $aliases = $items->values()->mapWithKeys(
                        fn ($item, $index) => [
                            'f' . $index => $item['element']
                        ]
                    );
                    return [
                        'table' => $first['tableName'],
                        'connection' => $first['connection'],
                        'thirdKey' => $first['thirdKey'],
                        'columns' => $items->values()->map(
                           fn ($item, $index) =>
                            'COALESCE(' .
                            $item['columnName'] . ', ' .
                            $this->formatDefaultOnNull($item['defaultOnNull']) .
                            ') as f' . $index
                        )->toArray(),
                        'aliases' => $aliases->toArray(),
                    ];
                })
                ->values()
                ->toArray();

                if(count($databaseTables) > 0) {
                    $arrayData = [];
                    foreach ($databaseTables as $item) {
                        $query = DB::connection($item['connection'])
                            ->table($item['table'])
                            ->selectRaw(implode(', ', $item['columns']))
                            ->where($item['thirdKey'], $tnsThird)
                            ->first();

                        if (!empty($query)) {

                            $filtered = array_filter(
                                (array) $query,
                                fn ($value) => $value !== null && trim((string) $value) !== ''
                            );

                            foreach ($filtered as $key => $value) {
                                $key = strtolower($key);
                                $originalKey = $item['aliases'][$key];

                                $arrayData[$originalKey] = $value;
                            }
                        }
                    }
                    return $arrayData;
                } else {
                    return [];
                }
            } else {
                return [];
            }
        }

        function formatDefaultOnNull($value)
        {
            if ($value === null) {
                return 'NULL';
            }
            if (is_bool($value)) {
                return $value ? '1' : '0';
            }
            if (is_numeric($value)) {
                return $value;
            }
            return "'" . str_replace("'", "''", $value) . "'";
        }
    }  
?>