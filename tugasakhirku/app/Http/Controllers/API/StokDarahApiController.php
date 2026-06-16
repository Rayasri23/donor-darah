<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\StokDarah;

class StokDarahApiController extends Controller
{
    public function index()
    {
        return response()->json([
            'status' => true,
            'data' => StokDarah::all()
        ]);
    }
}
