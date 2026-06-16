<?php

namespace App\Imports;

use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class KendariMapImport implements WithMultipleSheets
{
    public function sheets(): array
    {
        return [
            'nodes' => new NodesImport(),
            'edges' => new EdgesImport(),
        ];
    }
}
