<?php
// Update event coordinates dengan matching yang lebih pintar
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$events = \App\Models\Event::all();

foreach ($events as $event) {
    if (!empty($event->latitude) && !empty($event->longitude)) {
        echo "ID:{$event->id} '{$event->lokasi_nama}' - Sudah ada koordinat.\n";
        continue;
    }

    $lokasi = trim($event->lokasi ?? '');
    echo "ID:{$event->id} '{$lokasi}' - Mencari...\n";

    // Coba exact match dulu
    $node = \DB::table('road_nodes')
        ->whereNotNull('label')->where('label', '!=', '')
        ->where('label', 'like', "%{$lokasi}%")
        ->select('latitude', 'longitude', 'label')->first();

    // Coba partial match (setiap kata)
    if (!$node) {
        $words = array_filter(explode(' ', $lokasi), fn($w) => strlen($w) >= 2);
        if (count($words) > 0) {
            $query = \DB::table('road_nodes')
                ->whereNotNull('label')->where('label', '!=', '');
            foreach ($words as $w) {
                $query->where('label', 'like', "%{$w}%");
            }
            $node = $query->select('latitude', 'longitude', 'label')->first();
        }
    }

    // Coba keyword utama saja (kata terpanjang)
    if (!$node) {
        $words = array_filter(explode(' ', $lokasi), fn($w) => strlen($w) >= 3);
        usort($words, fn($a, $b) => strlen($b) - strlen($a));
        foreach ($words as $w) {
            $node = \DB::table('road_nodes')
                ->whereNotNull('label')->where('label', '!=', '')
                ->where('label', 'like', "%{$w}%")
                ->select('latitude', 'longitude', 'label')->first();
            if ($node) break;
        }
    }

    if ($node) {
        $event->latitude = (float) $node->latitude;
        $event->longitude = (float) $node->longitude;
        if (empty($event->lokasi_nama)) {
            $event->lokasi_nama = $lokasi; // Simpan teks asli
        }
        $event->lokasi = $node->latitude . ',' . $node->longitude;
        $event->save();
        echo "  ✓ Resolved: '{$node->label}' → {$node->latitude},{$node->longitude}\n";
    } else {
        echo "  ✗ Tidak ditemukan di road_nodes.\n";
    }
}

echo "\n=== Hasil Akhir ===\n";
foreach (\App\Models\Event::all() as $e) {
    $status = ($e->latitude && $e->longitude) ? '✓' : '✗';
    echo "{$status} ID:{$e->id} | {$e->nama} | lat:{$e->latitude} | lng:{$e->longitude} | nama:{$e->lokasi_nama}\n";
}
