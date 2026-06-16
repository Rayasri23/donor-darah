<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use App\Models\User;
use App\Models\DataPengguna;  

class AuthController extends Controller
{
     // Tampilkan form registrasi
    public function showRegistrationForm()
    {
        return view('auth.register');
    }

    // Proses registrasi
    public function register(Request $request)
    {
        $request->validate([
        'name' => 'required|string|max:255',
        'email' => 'required|string|email|max:255|unique:users',
        'password' => [
            'required',
            'string',
            'min:8',
            'confirmed',
            'regex:/[A-Z]/',      // Minimal 1 huruf besar
            'regex:/[0-9]/',      // Minimal 1 angka
        ],
    ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => $request->password, // Cast 'hashed' di User model otomatis hash
            'role' => 'admin'
        ]);

        Auth::login($user);

        return redirect()->route('dashboard');
    }
    // Method untuk menampilkan form login
    public function showLoginForm()
    {
        return view('auth.login');
    }

    // Method untuk proses login
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        if (Auth::attempt($credentials)) {
            $user = Auth::user();

            if ($user->role !== 'admin') {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return back()->withErrors([
                    'email' => 'Akun ini bukan akun admin. Silakan gunakan aplikasi mobile untuk akun user biasa.',
                ]);
            }

            $request->session()->regenerate();
            return redirect()->intended('/dashboard');
        }

        return back()->withErrors([
            'email' => 'Email atau password salah',
        ]);
    }


     /**
     * API: Registrasi User (Mobile)
     */
    public function registerApi(Request $request)
{
    $request->validate([
        'name'          => 'required|string|max:255',
        'tanggal_lahir' => 'nullable|date',
        'jenis_kelamin' => 'nullable|string|in:laki-laki,perempuan',
        'golongan_darah'=> 'nullable|string|max:3',
        'telepon'       => 'nullable|string|max:15',
        'email'         => 'required|string|email|max:255|unique:users',
        'password'      => [
            'required',
            'string',
            'min:8',
            'confirmed',
            'regex:/[A-Z]/',
            'regex:/[0-9]/',
        ],
        'alamat'        => 'nullable|string|max:255',
        'kelurahan'       => 'nullable|string|max:255',
        'kecamatan' => 'nullable|string|max: 255',
        'kota_kab'      => 'nullable|string|max:255',
        'provinsi'      => 'nullable|string|max:255',
    ]);

    return DB::transaction(function () use ($request) {
        $user = User::create([
            'name'     => $request->name,
            'email'    => $request->email,
            'password' => $request->password, // Cast 'hashed' di User model otomatis hash
            'role'     => 'user',
        ]);

        DataPengguna::updateOrCreate(
    ['user_id' => $user->id], // kunci unik
    [
        'nama'           => $request->name,
        'email'          => $request->email,
        'jenis_kelamin'  => $request->jenis_kelamin,
        'golongan_darah' => $request->golongan_darah,
        'tanggal_lahir'  => $request->tanggal_lahir,
        'tempat_lahir' => $request->tempat_lahir,
        'alamat'         => $request->alamat,
        'kelurahan'        => $request->kelurahan,
        'kecamatan'        => $request->kecamatan,
        'kota_kab'       => $request->kota_kab,
        'provinsi'       => $request->provinsi,
        'telepon'        => $request->telepon,
    ]
);

        return response()->json([
            'status'  => true,
            'message' => 'Registrasi berhasil',
            'data'    => $user
        ], 201);
    });
}


public function updateProfileApi(Request $request, $id)
{
    $request->validate([
        'name' => 'required|string|max:255',
        'email' => 'required|string|email|max:255',
        'telepon' => 'nullable|string|max:15',
        'tempat_lahir' => 'nullable|string|max:255',
        'tanggal_lahir' => 'nullable|date',
        'jenis_kelamin' => 'nullable|string|in:laki-laki,perempuan',
        'golongan_darah' => 'nullable|string|max:3',
        'alamat' => 'nullable|string|max:255',
        'kelurahan' => 'nullable|string|max:255',
        'kecamatan' => 'nullable|string|max:255',
        'kota_kab' => 'nullable|string|max:255',
        'provinsi' => 'nullable|string|max:255',
        'password' => 'nullable|string|min:8|confirmed',
    ]);

    $user = User::findOrFail($id);
    $user->update([
        'name' => $request->name,
        'email' => $request->email,
    ]);

    DataPengguna::updateOrCreate(
        ['user_id' => $user->id],
        [
            'nama' => $request->name,
            'email' => $request->email,
            'telepon' => $request->telepon,
            'tempat_lahir' => $request->tempat_lahir,
            'tanggal_lahir' => $request->tanggal_lahir,
            'jenis_kelamin' => $request->jenis_kelamin,
            'golongan_darah' => $request->golongan_darah,
            'alamat' => $request->alamat,
            'kelurahan' => $request->kelurahan,
            'kecamatan' => $request->kecamatan,
            'kota_kab' => $request->kota_kab,
            'provinsi' => $request->provinsi,
        ]
    );

    if ($request->filled('password')) {
        $user->update(['password' => Hash::make($request->password)]);
    }

    return response()->json([
        'status'  => true,
        'message' => 'Profil berhasil diperbarui',
        'data'    => $user->load('dataPengguna')
    ]);
}


public function getProfileApi($id)
{
    $user = User::with('dataPengguna')->findOrFail($id);

    return response()->json([
        'status' => true,
        'message' => 'Data profil ditemukan',
        'data' => [
            'id'            => $user->id,
            'name'          => $user->name,
            'email'         => $user->email,
            'telepon'       => $user->dataPengguna->telepon ?? null,
            'tempat_lahir'  => $user->dataPengguna->tempat_lahir ?? null,
            'tanggal_lahir' => $user->dataPengguna->tanggal_lahir ?? null,
            'jenis_kelamin' => $user->dataPengguna->jenis_kelamin ?? null,
            'golongan_darah'=> $user->dataPengguna->golongan_darah ?? null,
            'alamat'        => $user->dataPengguna->alamat ?? null,
            'kelurahan'     => $user->dataPengguna->kelurahan ?? null,
            'kecamatan'     => $user->dataPengguna->kecamatan ?? null,
            'kota_kab'      => $user->dataPengguna->kota_kab ?? null,
            'provinsi'      => $user->dataPengguna->provinsi ?? null,
        ]
    ]);
}


    /**
     * API: Login User (Mobile)
     */
    public function loginApi(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required'
        ]);

        if (Auth::attempt($credentials)) {
            $user = Auth::user();

            // Hanya user dengan role "user" yang bisa login di mobile
            if ($user->role !== 'user') {
                return response()->json([
                    'status' => false,
                    'message' => 'Akun ini tidak dapat digunakan di aplikasi mobile. Silakan gunakan panel admin web.'
                ], 403);
            }

            $token = $user->createToken('mobile-app')->plainTextToken;

            return response()->json([
                'status' => true,
                'message' => 'Login berhasil',
                'data' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role,
                    'token' => $token  // <<--- kirim token ke Android
                ]
            ]);
        }

        return response()->json([
            'status' => false,
            'message' => 'Email atau password salah'
        ], 401);
    }

    public function getAllUsers()
{
    try {
        // Join users dengan data_pengguna untuk mendapatkan data lengkap
        $users = \App\Models\User::select(
                'users.id',
                'users.name',
                'users.email',
                'data_pengguna.golongan_darah as blood_type',
                'data_pengguna.telepon as contact',
                'data_pengguna.jenis_kelamin',
                'data_pengguna.kota_kab',
                \DB::raw("CONCAT_WS(', ', data_pengguna.alamat, data_pengguna.kelurahan, data_pengguna.kecamatan, data_pengguna.kota_kab, data_pengguna.provinsi) as location")
            )
            ->leftJoin('data_pengguna', 'users.id', '=', 'data_pengguna.user_id')
            ->get();
        
        return response()->json([
            'status' => true,
            'message' => 'Berhasil mengambil data users',
            'data' => $users
        ], 200);
    } catch (\Exception $e) {
        return response()->json([
            'status' => false,
            'message' => 'Gagal mengambil data: ' . $e->getMessage(),
            'data' => null
        ], 500);
    }
}
    // Method untuk logout (sudah ada)
    public function logout(Request $request)
{
    Auth::logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return redirect('/login')->with('status', 'Anda berhasil logout.');
}

    /**
     * API: Update FCM Token (Mobile)
     * Endpoint untuk menyimpan FCM token dari Android ke database
     */
    public function updateFcmToken(Request $request)
    {
        $request->validate([
            'fcm_token' => 'required|string'
        ]);

        $user = $request->user();
        
        if (!$user) {
            \Log::error('FCM Token Update: Unauthorized - no user found');
            return response()->json([
                'status' => false,
                'message' => 'Unauthorized'
            ], 401);
        }

        \Log::info('FCM Token Update', [
            'user_id' => $user->id,
            'user_email' => $user->email,
            'old_token' => $user->fcm_token ? substr($user->fcm_token, 0, 20) . '...' : 'NONE',
            'new_token' => substr($request->fcm_token, 0, 20) . '...'
        ]);

        // IMPORTANT: Clear this token from any OTHER user who has it
        // This prevents duplicate tokens when switching users on the same device
        $cleared = User::where('fcm_token', $request->fcm_token)
            ->where('id', '!=', $user->id)
            ->update(['fcm_token' => null]);
        
        if ($cleared > 0) {
            \Log::info("FCM Token: Cleared duplicate token from {$cleared} other user(s)");
        }

        $user->fcm_token = $request->fcm_token;
        $saved = $user->save();

        \Log::info('FCM Token Save Result', [
            'user_id' => $user->id,
            'saved' => $saved,
            'token_after_save' => $user->fresh()->fcm_token ? substr($user->fresh()->fcm_token, 0, 20) . '...' : 'NONE'
        ]);

        return response()->json([
            'status' => true,
            'message' => 'FCM token berhasil diperbarui'
        ]);
    }
}