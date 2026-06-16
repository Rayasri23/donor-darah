<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\RoadNode;
use App\Models\RoadEdge;

class ImportKendariMapCsv extends Command
{
    protected $signature = 'import:kendari-csv';
    protected $description = 'Import Kendari map from CSV files';

    public function handle()
    {
        $this->info('Importing nodes...');
        $nodeMap = [];

        if (($handle = fopen(storage_path('app/import/nodes_kendari.csv'), 'r')) !== false) {
            $header = fgetcsv($handle);
            while (($row = fgetcsv($handle)) !== false) {
                $data = array_combine($header, $row);

                $node = RoadNode::create([
                    'node_code' => $data['node_code'],
                    'latitude'  => $data['latitude'],
                    'longitude' => $data['longitude'],
                    'label'     => $data['label'] ?: null,
                ]);

                $nodeMap[$data['node_code']] = $node->id;
            }
            fclose($handle);
        }

        $this->info('Importing edges...');

        if (($handle = fopen(storage_path('app/import/edges_kendari.csv'), 'r')) !== false) {
            $header = fgetcsv($handle);
            while (($row = fgetcsv($handle)) !== false) {
                $data = array_combine($header, $row);

                if (!isset($nodeMap[$data['from_node_code']], $nodeMap[$data['to_node_code']])) {
                    continue;
                }

                RoadEdge::create([
                    'from_node_id' => $nodeMap[$data['from_node_code']],
                    'to_node_id'   => $nodeMap[$data['to_node_code']],
                    'length_m'     => $data['length_m'],
                    'one_way'      => (bool)$data['one_way'],
                    'weight'       => $data['weight'],
                    'label'        => $data['label'] ?: null,
                ]);
            }
            fclose($handle);
        }

        $this->info('DONE ✔ Kendari map imported from CSV');
    }
}
