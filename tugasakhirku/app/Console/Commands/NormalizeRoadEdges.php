<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class NormalizeRoadEdges extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'route:normalize-edges';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Normalize road edges to separate road_name and highway_type';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info("Starting normalization of road edges...");

        // Definisi OSM standard highway types
        $standardHighwayTypes = [
            'motorway', 'motorway_link', 'trunk', 'trunk_link',
            'primary', 'primary_link', 'secondary', 'secondary_link',
            'tertiary', 'tertiary_link', 'unclassified', 'residential',
            'living_street', 'service', 'pedestrian', 'track',
            'bus_guideway', 'escape', 'raceway', 'road', 'busway',
            'footway', 'bridleway', 'steps', 'corridor', 'path', 'cycleway'
        ];

        // Definisi manual fallbacks / mapping untuk jalan utama Kendari yang sering tersesat menjadi nama jalan
        // Ini memastikan jalan utama tetap diprioritaskan
        $mainRoadsMapping = [
            'jalan tapak kuda' => 'primary',
            'jalan buburanda' => 'primary',
            'jalan jenderal ahmad yani' => 'primary',
            'jalan m.t. haryono' => 'primary',
            'jalan mas tirtodarmo haryono' => 'primary',
            'jalan mayjend siswondo parman' => 'primary',
            'jalan mayjen s. parman' => 'primary',
            'jalan nasional' => 'primary',
            'jalan pembangunan' => 'primary',
            'jalan brigjen m. yoenoes' => 'primary',
            'jalan edi sabara' => 'primary',
            'jalan insinyur haji alala' => 'primary',
            'jalan jenderal sudirman' => 'primary',
            'jalan dr. moh. hatta' => 'secondary',
            'jalan dr mohammad hatta' => 'secondary',
            'jalan saranani' => 'secondary',
            'jalan syech yusuf' => 'secondary',
            'jalan laute' => 'secondary',
            'jalan malik raya' => 'secondary',
            'jalan bunggasi' => 'secondary',
            'jalan martandu' => 'secondary',
            'jalan poros kendari-toronipa' => 'primary',
            'jalan lingkar kota kendari' => 'primary',
        ];

        $edges = \Illuminate\Support\Facades\DB::table('road_edges')->get();
        $total = count($edges);
        $this->info("Found {$total} edges to process.");

        $processed = 0;
        $unknown = 0;
        
        foreach ($edges as $edge) {
            $label = strtolower(trim($edge->label ?? ''));
            
            if (empty($label)) {
                \Illuminate\Support\Facades\DB::table('road_edges')->where('id', $edge->id)->update([
                    'highway_type' => 'unknown',
                    'road_name' => null
                ]);
                $unknown++;
            } elseif (in_array($label, $standardHighwayTypes)) {
                // Kasus 1: Label murni highway_type
                \Illuminate\Support\Facades\DB::table('road_edges')->where('id', $edge->id)->update([
                    'highway_type' => $label,
                    'road_name' => null
                ]);
            } else {
                // Kasus 2: Label adalah nama jalan
                $highwayType = 'unknown';
                $roadName = $edge->label; // Preserve original case
                
                // Cari apakah ada di manual mapping
                foreach ($mainRoadsMapping as $key => $type) {
                    if (str_contains($label, $key)) {
                        $highwayType = $type;
                        break;
                    }
                }
                
                // Heuristik tambahan (contoh lorong = residential)
                if ($highwayType === 'unknown') {
                    if (str_starts_with($label, 'lorong ') || str_starts_with($label, 'gang ') || str_starts_with($label, 'blok ')) {
                        $highwayType = 'residential';
                    } elseif (str_starts_with($label, 'jalan ')) {
                        // Secara moderat anggap jalan yang tidak terdaftar sebagai residential / unclassified
                        $highwayType = 'residential';
                    }
                }

                \Illuminate\Support\Facades\DB::table('road_edges')->where('id', $edge->id)->update([
                    'highway_type' => $highwayType,
                    'road_name' => $roadName
                ]);
                
                if ($highwayType === 'unknown') {
                    $unknown++;
                }
            }
            
            $processed++;
            if ($processed % 5000 === 0) {
                $this->info("Processed {$processed} / {$total} edges...");
            }
        }

        $this->info("DONE! Normalized {$processed} edges. Found {$unknown} completely unknown labels.");
    }
}
