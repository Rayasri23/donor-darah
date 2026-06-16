<?php

namespace App\Imports;

use App\Models\RoadNode;
use Maatwebsite\Excel\Concerns\ToModel;

class NodesImport implements ToModel
{
    public function model(array $row)
    {
        // skip header
        if (trim($row[0]) === 'node_code') return null;

        return new RoadNode([
            'node_code' => trim($row[0]),
            'latitude'  => (float) $row[1],
            'longitude' => (float) $row[2],
            'label'     => $row[4] ?? null, // row[3] is highway, row[4] is name
        ]);
    }
}
