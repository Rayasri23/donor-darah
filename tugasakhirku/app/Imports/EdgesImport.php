<?php

namespace App\Imports;

use App\Models\RoadEdge;
use Maatwebsite\Excel\Concerns\ToModel;

class EdgesImport implements ToModel
{
    public function model(array $row)
    {
        // skip header
        if (trim($row[0]) === 'from_node_code') return null;

        // format CSV/XLSX (new format):
        // from_node_code | to_node_code | length_m | one_way | weight | label | highway | name | geometry

        return new RoadEdge([
            'from_node_code' => trim($row[0]),
            'to_node_code'   => trim($row[1]),
            'length_m'       => (float) $row[2],
            'one_way'        => filter_var($row[3], FILTER_VALIDATE_BOOLEAN),
            'weight'         => (float) filter_var($row[4], FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION),
            'label'          => $row[5] ?? null,
            'highway_type'   => $row[6] ?? 'unknown',
            'road_name'      => $row[7] ?? null,
            'geometry'       => $row[8] ?? '[]',
        ]);
    }
}
