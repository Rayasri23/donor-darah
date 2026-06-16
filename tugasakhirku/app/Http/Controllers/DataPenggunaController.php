<?php


namespace App\Http\Controllers;

use App\Models\DataPengguna;
use Illuminate\Http\Request;

class DataPenggunaController extends Controller
{
    public function index()
    {
        $datapengguna = DataPengguna::all();
        return view('admin.datapengguna', compact('datapengguna'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama' => 'required|string|max:255',
            'email' => 'required|email|unique:data_pengguna,email',
            'jenis_kelamin' => 'required|in:Laki-laki,Perempuan',
            'golongan_darah' => 'required|in:A,B,AB,O',
            'tanggal_lahir' => 'required|date',
            'alamat' => 'required|string',
            'kelurahan' => 'required|string',
            'kecamatan' => 'required|string',
            'kota_kab' => 'required|string',
            'provinsi' => 'required|string',
            'telepon' => 'required|string'
        ]);

        DataPengguna::create($validated);
        return redirect()->route('datapengguna.index')->with('success', 'Data berhasil ditambahkan');
    }

    public function update(Request $request, DataPengguna $datapengguna)
    {
        $validated = $request->validate([
            'nama' => 'required|string|max:255',
            'email' => 'required|email|unique:data_pengguna,email,'.$datapengguna->id,
            'jenis_kelamin' => 'required|in:Laki-laki,Perempuan',
            'golongan_darah' => 'required|in:A,B,AB,O',
            'tanggal_lahir' => 'required|date',
            'alamat' => 'required|string',
            'kelurahan' => 'required|string',
            'kecamatan' => 'required|string',
            'kota_kab' => 'required|string',
            'provinsi' => 'required|string',
            'telepon' => 'required|string'
        ]);

        $datapengguna->update($validated);
        return redirect()->route('datapengguna.index')->with('success', 'Data berhasil diupdate');
    }

    public function destroy(Request $request, DataPengguna $datapengguna)
    {
        try {
            if ($datapengguna->user) {
                $datapengguna->user->delete();
            } else {
                $datapengguna->delete();
            }
            
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => true, 'message' => 'Data pengguna berhasil dihapus']);
            }
            return redirect()->back()->with('success', 'Data pengguna dan akun berhasil dihapus');
        } catch (\Exception $e) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'Gagal menghapus: '.$e->getMessage()], 500);
            }
            return redirect()->back()->with('error', 'Gagal menghapus: '.$e->getMessage());
        }
    }
}