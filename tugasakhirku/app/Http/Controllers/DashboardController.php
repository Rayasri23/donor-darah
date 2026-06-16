<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;
use App\Models\StokDarah;
use App\Models\Event;
use App\Models\User;
use App\Models\DataPengguna;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        // Hitung total stok darah (semua golongan)
        $totalStokDarah = StokDarah::sum('jumlah');

        // Hitung jumlah event
        $totalEvent = Event::count();

        // Hitung jumlah pengguna
        $totalPengguna = User::count();

        // Statistik Golongan Darah
        $stokPerGolongan = StokDarah::select('golongan_darah', DB::raw('SUM(jumlah) as total'))
            ->groupBy('golongan_darah')
            ->get()
            ->pluck('total', 'golongan_darah');

        $golonganDarah = ['A', 'B', 'AB', 'O'];
        $statsGolongan = [];
        foreach ($golonganDarah as $gol) {
            $jumlah = $stokPerGolongan->get($gol, 0);
            $statsGolongan[] = [
                'gol' => $gol,
                'jumlah' => $jumlah,
                'persen' => $totalStokDarah > 0 ? round(($jumlah / $totalStokDarah) * 100) : 0
            ];
        }

        // Aktivitas Terbaru (Gabungan User, Event, dan Stok Darah)
        $recentUsers = User::latest()->take(3)->get()->map(function($item) {
            return [
                'type' => 'Pengguna Baru',
                'title' => $item->name,
                'time' => $item->created_at,
                'icon' => 'fas fa-user-plus',
                'color' => 'text-primary'
            ];
        });

        $recentEvents = Event::latest()->take(2)->get()->map(function($item) {
            return [
                'type' => 'Event Baru',
                'title' => $item->nama,
                'time' => $item->created_at,
                'icon' => 'fas fa-calendar-check',
                'color' => 'text-success'
            ];
        });

        $recentStok = StokDarah::latest('updated_at')->take(2)->get()->map(function($item) {
            return [
                'type' => 'Update Stok',
                'title' => 'Golongan ' . $item->golongan_darah . ' diperbarui',
                'time' => $item->updated_at,
                'icon' => 'fas fa-tint',
                'color' => 'text-danger'
            ];
        });

        $recentActivities = $recentUsers->concat($recentEvents)->concat($recentStok)
            ->sortByDesc('time')
            ->take(5);

        // Upcoming Events
        $upcomingEvents = Event::where('tanggal', '>=', Carbon::today())
            ->orderBy('tanggal', 'asc')
            ->take(4)
            ->get();

        // Dashboard Insights
        $totalDonorBulanIni = User::whereMonth('created_at', Carbon::now()->month)->count(); // Placeholder for actual donor logs if they exist
        $stokTertinggi = StokDarah::orderBy('jumlah', 'desc')->first();
        $eventAktif = Event::where('tanggal', '>=', Carbon::today())->count();

        return view('admin.dashboard', compact(
            'totalStokDarah',
            'totalEvent',
            'totalPengguna',
            'statsGolongan',
            'recentActivities',
            'upcomingEvents',
            'totalDonorBulanIni',
            'stokTertinggi',
            'eventAktif'
        ));
    }
}
