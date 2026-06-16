<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\OsmLocation;
use Illuminate\Support\Facades\DB;

class OsmLocationSeeder extends Seeder
{
    public function run(): void
    {
        $this->command->info('=== Importing OSM Locations ===');

        // Truncate dulu agar bisa re-run tanpa duplikat
        OsmLocation::truncate();

        $totalImported = 0;

        // STEP 1: Import Places (Places_kendari.csv)
        $totalImported += $this->importPlaces();

        // STEP 2: Import Streets (streets_kendari.csv)
        $totalImported += $this->importStreets();

        $this->command->info("=== Total imported: {$totalImported} lokasi ===");
    }

    private function importPlaces(): int
    {
        $this->command->info('[1/2] Importing places...');

        $csvPath = base_path('places_kendari.csv');
        if (!file_exists($csvPath)) {
            $this->command->warn("   SKIP — File not found: {$csvPath}");
            return 0;
        }

        $count = 0;
        $handle = fopen($csvPath, 'r');
        $header = fgetcsv($handle); // skip header: name, latitude, longitude, category, subcategory

        $batch = [];
        while (($row = fgetcsv($handle)) !== false) {
            if (count($row) < 5) continue;

            $name = trim($row[0]);
            $lat = (float) $row[1];
            $lng = (float) $row[2];
            $category = trim($row[3]);
            $subcategory = trim($row[4]);

            if ($lat == 0 || $lng == 0 || empty($name)) continue;

            // Mapping kategori (bisa disesuaikan dengan kebutuhan app)
            // Di csv, category contoh: "Kesehatan", subcategory "hospital"
            // Kita simpan category sebagai category, dan subcategory sebagai amenity
            $batch[] = [
                'name'      => $name,
                'category'  => $category,
                'amenity'   => $subcategory,
                'latitude'  => $lat,
                'longitude' => $lng,
                'address'   => 'Kota Kendari',
                'created_at'=> now(),
                'updated_at'=> now(),
            ];

            $count++;

            if (count($batch) >= 100) {
                OsmLocation::insert($batch);
                $batch = [];
            }
        }

        if (!empty($batch)) {
            OsmLocation::insert($batch);
        }

        fclose($handle);
        $this->command->info("   OK — {$count} places imported");
        return $count;
    }

    private function importStreets(): int
    {
        $this->command->info('[2/2] Importing road names...');

        $csvPath = base_path('streets_kendari.csv');
        if (!file_exists($csvPath)) {
            $this->command->warn("   SKIP — File not found: {$csvPath}");
            return 0;
        }

        $count = 0;
        $handle = fopen($csvPath, 'r');
        $header = fgetcsv($handle); // skip header: name, latitude, longitude, highway_type

        $batch = [];
        while (($row = fgetcsv($handle)) !== false) {
            if (count($row) < 4) continue;

            $name = trim($row[0]);
            $lat = (float) $row[1];
            $lng = (float) $row[2];
            $highway_type = trim($row[3]);

            if ($lat == 0 || $lng == 0 || empty($name)) continue;

            // Skip label yang terlalu pendek atau hanya berupa "Blok"
            if (strlen($name) < 3) continue;
            if (preg_match('/^Blok\s/i', $name)) continue;

            // Cek duplikat dengan places (biar tidak tumpang tindih namanya jika ada tempat bernama sama)
            // Atau cukup insert langsung
            $batch[] = [
                'name'      => $name,
                'category'  => 'Jalan',
                'amenity'   => $highway_type,
                'latitude'  => $lat,
                'longitude' => $lng,
                'address'   => 'Kota Kendari',
                'created_at'=> now(),
                'updated_at'=> now(),
            ];

            $count++;

            if (count($batch) >= 100) {
                OsmLocation::insert($batch);
                $batch = [];
            }
        }

        if (!empty($batch)) {
            OsmLocation::insert($batch);
        }

        fclose($handle);
        $this->command->info("   OK — {$count} streets imported");
        return $count;
    }
}
