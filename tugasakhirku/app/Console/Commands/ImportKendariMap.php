<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Maatwebsite\Excel\Facades\Excel;
use App\Imports\KendariMapImport;

class ImportKendariMap extends Command
{
    protected $signature = 'import:kendari-map';
    protected $description = 'Import nodes & edges Kendari from XLSX';

    public function handle()
    {
        $path = storage_path('app/import/map_kendari.xlsx');

        $this->info('Importing Kendari map...');
        Excel::import(new KendariMapImport, $path);

        $this->info('DONE ✔ Kendari map imported');
    }
}
