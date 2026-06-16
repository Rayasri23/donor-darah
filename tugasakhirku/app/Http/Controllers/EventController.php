<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Event;

class EventController extends Controller
{
    public function index()
    {
        $events = Event::orderBy('tanggal', 'asc')->get();
        return view('admin.event', compact('events'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'nama'           => 'required|string|max:255',
            'penyelenggara'  => 'required|string|max:255',
            'tanggal'        => 'required|date',
            'waktu'          => 'required',
            'lokasi'         => 'required|string',
            'latitude'       => 'required|numeric|between:-90,90',
            'longitude'      => 'required|numeric|between:-180,180',
        ]);

        $data = $request->only(['nama', 'penyelenggara', 'tanggal', 'waktu', 'lokasi', 'latitude', 'longitude']);

        // Simpan nama lokasi asli (teks) di lokasi_nama
        $data['lokasi_nama'] = $data['lokasi'];

        // Latitude & longitude disimpan apa adanya dari input admin
        // TIDAK di-snap ke road node — snapping hanya dilakukan saat routing oleh GraphController

        Event::create($data);

        return redirect()->route('event.index')->with('success', 'Event berhasil ditambahkan.');
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'nama'           => 'required|string|max:255',
            'penyelenggara'  => 'required|string|max:255',
            'tanggal'        => 'required|date',
            'waktu'          => 'required',
            'lokasi'         => 'required|string',
            'latitude'       => 'required|numeric|between:-90,90',
            'longitude'      => 'required|numeric|between:-180,180',
        ]);

        $data = $request->only(['nama', 'penyelenggara', 'tanggal', 'waktu', 'lokasi', 'latitude', 'longitude']);

        // Simpan nama lokasi asli (teks) di lokasi_nama
        $data['lokasi_nama'] = $data['lokasi'];

        $event = Event::findOrFail($id);
        $event->update($data);

        return redirect()->route('event.index')->with('success', 'Event berhasil diperbarui.');
    }

    public function destroy(Request $request, $id)
    {
        try {
            $event = Event::findOrFail($id);
            $event->delete();
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => true, 'message' => 'Event berhasil dihapus.']);
            }
            return redirect()->route('event.index')->with('success', 'Event berhasil dihapus.');
        } catch (\Exception $e) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'Gagal menghapus: '.$e->getMessage()], 500);
            }
            return redirect()->route('event.index')->with('error', 'Gagal menghapus: '.$e->getMessage());
        }
    }
}
