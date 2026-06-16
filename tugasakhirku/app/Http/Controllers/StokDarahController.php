<?php

namespace App\Http\Controllers;

use App\Models\StokDarah;
use Illuminate\Http\Request;

class StokDarahController extends Controller
{
    public function index()
    {
        $stokDarah = StokDarah::all();
        return view('admin.stokdarah', compact('stokDarah'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'golongan_darah' => 'required|string|max:2',
            'rhesus' => 'required|in:+,-',
            'jumlah' => 'required|integer|min:0'
        ]);

        StokDarah::create($validated);
        return redirect()->route('stokdarah.index')->with('success', 'Stok darah berhasil ditambahkan');
    }

    public function update(Request $request, StokDarah $stok)
    {
        $validated = $request->validate([
            'golongan_darah' => 'required|string|max:2',
            'rhesus' => 'required|in:+,-',
            'jumlah' => 'required|integer|min:0'
        ]);

        $stok->update($validated);
        return redirect()->route('stokdarah.index')->with('success', 'Stok darah berhasil diupdate');
    }

    public function destroy(Request $request, StokDarah $stok)
    {
        try {
            $stok->delete();
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => true, 'message' => 'Data berhasil dihapus']);
            }
            return redirect()->back()->with('success', 'Data berhasil dihapus');
        } catch (\Exception $e) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'Gagal menghapus data: '.$e->getMessage()], 500);
            }
            return redirect()->back()->with('error', 'Gagal menghapus data: '.$e->getMessage());
        }
    }
}