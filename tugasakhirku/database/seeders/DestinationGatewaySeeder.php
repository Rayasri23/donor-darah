<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\DestinationGateway;

class DestinationGatewaySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $gateways = [
            [
                'destination_name' => 'Universitas Halu Oleo',
                'latitude' => -4.0054326,
                'longitude' => 122.5229000,
                'node_code' => '13725403718' // Gateway UHO (Main Entrance)
            ],
            [
                'destination_name' => 'Universitas Muhammadiyah Kendari',
                'latitude' => -3.974,
                'longitude' => 122.541,
                'node_code' => '8157329282' // Gateway UMK
            ],
            [
                'destination_name' => 'RSUD Bahteramas',
                'latitude' => -4.0380215,
                'longitude' => 122.5018716,
                'node_code' => '11221656611' // Gateway RSUD Bahteramas (Main Entrance)
            ],
            [
                'destination_name' => 'RSUD Kota Kendari',
                'latitude' => -4.0147322,
                'longitude' => 122.5061765,
                'node_code' => '5572527501' // Gateway RSUD Kota Kendari (Main Entrance)
            ],
            [
                'destination_name' => 'Terminal Puuwatu',
                'latitude' => -3.9568680,
                'longitude' => 122.4860516,
                'node_code' => '6103693205' // Gateway Terminal Puuwatu
            ],
            [
                'destination_name' => 'Pelabuhan Nusantara',
                'latitude' => -3.9672083,
                'longitude' => 122.5803296,
                'node_code' => '5603401439' // Gateway Pelabuhan
            ],
            [
                'destination_name' => 'The Park Kendari',
                'latitude' => -3.9836355,
                'longitude' => 122.5364359,
                'node_code' => '5563820024' // Gateway The Park
            ],
            [
                'destination_name' => 'Kantor Kejaksaan Tinggi Sultra',
                'latitude' => -3.9870470,
                'longitude' => 122.5319888,
                'node_code' => '5563820040' // Gateway Kejaksaan Tinggi
            ]
        ];

        foreach ($gateways as $gw) {
            $gateway = DestinationGateway::updateOrCreate(
                ['destination_name' => $gw['destination_name']],
                [
                    'latitude' => $gw['latitude'],
                    'longitude' => $gw['longitude'],
                    'node_code' => $gw['node_code']
                ]
            );
            
            // Seed aliases based on name
            $aliases = [];
            if ($gw['destination_name'] === 'Universitas Halu Oleo') $aliases = ['UHO'];
            if ($gw['destination_name'] === 'Universitas Muhammadiyah Kendari') $aliases = ['UM Kendari'];
            if ($gw['destination_name'] === 'RSUD Bahteramas') $aliases = ['Rumah Sakit Bahteramas'];
            if ($gw['destination_name'] === 'RSUD Kota Kendari') $aliases = ['Rumah Sakit Kota Kendari'];
            if ($gw['destination_name'] === 'Pelabuhan Nusantara') $aliases = ['Pelabuhan Nusantara Kendari'];
            if ($gw['destination_name'] === 'The Park Kendari') $aliases = ['Mall The Park'];
            if ($gw['destination_name'] === 'Terminal Puuwatu') $aliases = ['Terminal Baruga'];
            
            foreach ($aliases as $alias) {
                \App\Models\DestinationGatewayAlias::updateOrCreate(
                    ['alias_name' => $alias],
                    ['gateway_id' => $gateway->id]
                );
            }
        }
    }
}
