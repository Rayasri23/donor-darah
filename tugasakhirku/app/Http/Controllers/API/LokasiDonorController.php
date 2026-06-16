<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\LokasiDonor;
use Illuminate\Http\Request;

class LokasiDonorController extends Controller
{
    public function index()
    {
        return response()->json([
            'status' => true,
            'message' => 'Daftar lokasi donor berhasil diambil',
            'data' => LokasiDonor::all()
        ]);
    }
}
