<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Event;

class EventApiController extends Controller
{
    public function index()
    {
        return response()->json([
            'status' => true,
            'data' => Event::orderBy('tanggal', 'asc')->get()
        ]);
    }
}
