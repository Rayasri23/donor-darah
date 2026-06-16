<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DonorController extends Controller
{
    // GET /api/donors/nearby?lat=&lng=
    // Returns ALL registered users, sorted by distance to given coordinates.
    // Users with location data appear first (sorted by nearest), others at the end.
    public function nearby(Request $request)
    {
        $lat = (float) $request->query('lat');
        $lng = (float) $request->query('lng');

        if (!$lat || !$lng) {
            return response()->json(['status'=>false,'message'=>'lat & lng required'], 400);
        }

        $haversine = "(6371 * acos(
            cos(radians($lat)) * cos(radians(user_locations.latitude)) *
            cos(radians(user_locations.longitude) - radians($lng)) +
            sin(radians($lat)) * sin(radians(user_locations.latitude))
        ))";

        try {
            // Primary table: users (all registered users)
            // LEFT JOIN data_pengguna for profile details
            // LEFT JOIN user_locations for optional coordinates
            $donors = DB::table('users')
                ->leftJoin('data_pengguna', 'users.id', '=', 'data_pengguna.user_id')
                ->leftJoin('user_locations', 'users.id', '=', 'user_locations.user_id')
                ->selectRaw("
                    users.id,
                    users.name,
                    users.email,
                    data_pengguna.golongan_darah as blood_type,
                    data_pengguna.telepon as contact,
                    data_pengguna.jenis_kelamin,
                    data_pengguna.kota_kab,
                    user_locations.latitude,
                    user_locations.longitude,
                    CONCAT_WS(', ', data_pengguna.alamat, data_pengguna.kelurahan, data_pengguna.kecamatan, data_pengguna.kota_kab, data_pengguna.provinsi) as location,
                    CASE
                        WHEN user_locations.latitude IS NOT NULL AND user_locations.longitude IS NOT NULL
                        THEN {$haversine}
                        ELSE NULL
                    END as distance
                ")
                ->orderByRaw('distance IS NULL ASC, distance ASC')
                ->limit(100)
                ->get();

            \Log::info('DonorController::nearby - lat=' . $lat . ' lng=' . $lng . ' results=' . $donors->count());

            return response()->json(['status'=>true,'data'=>$donors]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Error: ' . $e->getMessage()
            ], 200);
        }
    }

    // POST /api/user-location (auth required)
    // Saves or updates the authenticated user's GPS coordinates
    public function saveLocation(Request $request)
    {
        $request->validate([
            'lat' => 'required|numeric',
            'lng' => 'required|numeric',
        ]);

        try {
            DB::table('user_locations')->updateOrInsert(
                ['user_id' => $request->user()->id],
                [
                    'latitude'   => $request->lat,
                    'longitude'  => $request->lng,
                    'is_donor'   => true,
                    'is_primary' => true,
                    'label'      => 'GPS',
                    'updated_at' => now(),
                    'created_at' => DB::raw('COALESCE(created_at, NOW())'),
                ]
            );

            return response()->json(['status' => true, 'message' => 'Location saved']);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Error: ' . $e->getMessage()
            ], 200);
        }
    }
}
