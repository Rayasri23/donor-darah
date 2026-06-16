<?php

namespace Database\Seeders;

use App\Imports\EdgesImport;
use App\Imports\NodesImport;
use Illuminate\Database\Seeder;
use Maatwebsite\Excel\Facades\Excel;

class RoadSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $nodesPath = database_path('data/nodes.csv');
        $edgesPath = database_path('data/edges.csv');

        if (file_exists($nodesPath)) {
            $this->command->info('Importing Nodes...');
            Excel::import(new NodesImport, $nodesPath);
        } else {
            $this->command->error('Nodes CSV not found at ' . $nodesPath);
        }

        if (file_exists($edgesPath)) {
            $this->command->info('Importing Edges...');
            Excel::import(new EdgesImport, $edgesPath);
        } else {
            $this->command->error('Edges CSV not found at ' . $edgesPath);
        }
    }
}
