package com.example.tugasakhirku

import android.os.Bundle
import android.widget.Toast
import android.content.Intent
import com.google.android.material.bottomnavigation.BottomNavigationView
import androidx.appcompat.app.AppCompatActivity
import androidx.navigation.findNavController
import androidx.navigation.ui.AppBarConfiguration
import androidx.navigation.ui.setupActionBarWithNavController
import androidx.navigation.ui.setupWithNavController
import com.example.tugasakhirku.databinding.ActivityMainBinding
import com.example.tugasakhirku.network.ApiClient
import com.example.tugasakhirku.network.DonationResponseRequest
import com.example.tugasakhirku.network.DonationRequestResponse
import com.example.tugasakhirku.network.ApiResponse
import com.example.tugasakhirku.network.FcmTokenRequest
import com.google.firebase.messaging.FirebaseMessaging
import android.content.Context
import android.util.Log
import retrofit2.Call
import retrofit2.Callback
import retrofit2.Response
import android.Manifest
import android.content.pm.PackageManager
import android.os.Build
import androidx.core.app.ActivityCompat
import com.google.android.gms.location.LocationServices
import com.google.android.gms.location.Priority

class MainActivity : AppCompatActivity() {

    private lateinit var binding: ActivityMainBinding

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)

        binding = ActivityMainBinding.inflate(layoutInflater)
        setContentView(binding.root)

        val navView: BottomNavigationView = binding.navView

        val navController = findNavController(R.id.nav_host_fragment_activity_main)
        // Passing each menu ID as a set of Ids because each
        // menu should be considered as top level destinations.
        val appBarConfiguration = AppBarConfiguration(
            setOf(
                R.id.navigation_home, R.id.navigation_caridonor, R.id.navigation_Event, R.id.navigation_Stokdarah, R.id.navigation_Profil
            )
        )

        navView.setupWithNavController(navController)

        // Handle notification intent
        handleNotificationIntent()

        // Sync FCM token to backend on every app launch if user is logged in
        syncFcmToken()

        // Sync Location to backend silently if permission is already granted
        syncUserLocation()

        // Request notification permission for Android 13+
        requestNotificationPermission()
    }

    private fun requestNotificationPermission() {
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.TIRAMISU) {
            if (ActivityCompat.checkSelfPermission(
                    this,
                    Manifest.permission.POST_NOTIFICATIONS
                ) != PackageManager.PERMISSION_GRANTED
            ) {
                ActivityCompat.requestPermissions(
                    this,
                    arrayOf(Manifest.permission.POST_NOTIFICATIONS),
                    101
                )
            }
        }
    }

    override fun onNewIntent(intent: Intent) {
        super.onNewIntent(intent)
        setIntent(intent)
        handleNotificationIntent()
    }

    private fun handleNotificationIntent() {
        val showDialog = intent.getBooleanExtra("show_dialog", false)
        val donationAccepted = intent.getBooleanExtra("donation_accepted_for_requester", false)

        if (showDialog) {
            val requestId = intent.getIntExtra("request_id", -1)
            val requesterName = intent.getStringExtra("requester_name") ?: "Seseorang"
            val message = intent.getStringExtra("message") ?: "Meminta Anda mendonor darah"
            val location = intent.getStringExtra("location") ?: "Lokasi tidak tersedia"
            val latitudeStr = intent.getStringExtra("latitude")
            val longitudeStr = intent.getStringExtra("longitude")
            val bloodType = intent.getStringExtra("blood_type")

            if (requestId != -1) {
                showDonationRequestDialog(requestId, requesterName, message, location, latitudeStr, longitudeStr, bloodType)
                // Clear the flag so dialog doesn't show again on rotation
                intent.putExtra("show_dialog", false)
            }
        } else if (donationAccepted) {
            val requestId = intent.getIntExtra("request_id", -1)
            if (requestId != -1) {
                intent.putExtra("donation_accepted_for_requester", false)
                fetchAndOpenRequesterMap(requestId)
            }
        }
    }

    private fun fetchAndOpenRequesterMap(requestId: Int) {
        val prefs = com.example.tugasakhirku.data.Prefs(this)
        val token = prefs.getToken()

        if (token.isNullOrEmpty()) {
            Toast.makeText(this, "Silakan login ulang", Toast.LENGTH_SHORT).show()
            return
        }

        Toast.makeText(this, "Memuat data pendonor...", Toast.LENGTH_SHORT).show()

        ApiClient.apiService.getDonationRequest(requestId, "Bearer $token")
            .enqueue(object : Callback<com.example.tugasakhirku.network.ApiResponse<com.example.tugasakhirku.network.DonationRequestDetails>> {
                override fun onResponse(
                    call: Call<com.example.tugasakhirku.network.ApiResponse<com.example.tugasakhirku.network.DonationRequestDetails>>,
                    response: Response<com.example.tugasakhirku.network.ApiResponse<com.example.tugasakhirku.network.DonationRequestDetails>>
                ) {
                    if (response.isSuccessful && response.body()?.status == true) {
                        val data = response.body()?.data
                        if (data != null) {
                            val mapIntent = Intent(this@MainActivity, com.example.tugasakhirku.ui.caridonor.MapCariDonorActivity::class.java).apply {
                                putExtra("is_requester", true)
                                putExtra("request_id", requestId)
                                putExtra("requester_lat", data.requester_lat)
                                putExtra("requester_lng", data.requester_lng)
                                putExtra("donor_lat", data.donor_lat)
                                putExtra("donor_lng", data.donor_lng)
                                putExtra("donor_name", data.donor_name)
                                putExtra("blood_type", data.donor_blood_type)
                                putExtra("contact", data.donor_contact)
                                putExtra("location", data.location)
                            }
                            startActivity(mapIntent)
                        } else {
                            Toast.makeText(this@MainActivity, "Data pendonor kosong", Toast.LENGTH_SHORT).show()
                        }
                    } else {
                        Toast.makeText(this@MainActivity, "Gagal mengambil data", Toast.LENGTH_SHORT).show()
                    }
                }

                override fun onFailure(call: Call<com.example.tugasakhirku.network.ApiResponse<com.example.tugasakhirku.network.DonationRequestDetails>>, t: Throwable) {
                    Toast.makeText(this@MainActivity, "Error jaringan: ${t.message}", Toast.LENGTH_SHORT).show()
                }
            })
    }


    private fun showDonationRequestDialog(
        requestId: Int, 
        requesterName: String, 
        message: String, 
        location: String,
        latitudeStr: String?,
        longitudeStr: String?,
        bloodType: String?
    ) {
        val dialogView = android.view.LayoutInflater.from(this).inflate(R.layout.dialog_donation_request, null)

        val dialog = android.app.AlertDialog.Builder(this)
            .setView(dialogView)
            .setCancelable(false)
            .create()

        // Set transparent background for the dialog window so CardView corners show
        dialog.window?.setBackgroundDrawable(android.graphics.drawable.ColorDrawable(android.graphics.Color.TRANSPARENT))

        val tvTitle = dialogView.findViewById<android.widget.TextView>(R.id.tvTitle)
        val tvMessage = dialogView.findViewById<android.widget.TextView>(R.id.tvMessage)
        val btnAccept = dialogView.findViewById<android.widget.Button>(R.id.btnAccept)
        val btnReject = dialogView.findViewById<android.widget.Button>(R.id.btnReject)

        // Format message to show location if available, or generic message
        tvMessage.text = "Lokasi : $location"

        // Optional: Show message in title or another textview if needed
        // tvTitle.text = "Permintaan dari $requesterName"

        btnAccept.setOnClickListener {
            respondToDonationRequest(requestId, "accepted", requesterName, location, latitudeStr, longitudeStr, bloodType)
            dialog.dismiss()
        }

        btnReject.setOnClickListener {
            respondToDonationRequest(requestId, "rejected", requesterName, location, latitudeStr, longitudeStr, bloodType)
            dialog.dismiss()
        }

        dialog.show()
    }

    /**
     * Sinkronisasi token FCM ke server saat aplikasi dibuka.
     * Hal ini mengatasi isu token FCM gagal terkirim pada saat registrasi/login
     * yang seringkali selesai setelah Activity dihancurkan.
     * Dilengkapi retry otomatis jika pengiriman gagal.
     */
    private fun syncFcmToken() {
        val prefs = com.example.tugasakhirku.data.Prefs(applicationContext)
        val token = prefs.getToken()

        if (token.isNullOrEmpty()) {
            return // User belum login
        }

        FirebaseMessaging.getInstance().token.addOnCompleteListener { task ->
            if (!task.isSuccessful) {
                Log.w("MainActivity", "Fetching FCM registration token failed", task.exception)
                return@addOnCompleteListener
            }

            val fcmToken = task.result
            Log.d("MainActivity", "🔑 FCM Token from MainActivity: $fcmToken")
            Log.i("FORENSIC", "MainActivity: Current User ID: ${prefs.getUserId()}")
            Log.i("FORENSIC", "MainActivity: Syncing FCM Token for User ${prefs.getUserId()}: $fcmToken")

            // Simpan token ke SharedPreferences lokal
            val fcmPrefs = getSharedPreferences("fcm_prefs", Context.MODE_PRIVATE)
            fcmPrefs.edit().putString("fcm_token", fcmToken).apply()

            sendFcmTokenWithRetry(token, fcmToken, retryCount = 0)
        }
    }

    /**
     * Mengirim FCM token ke server dengan mekanisme retry otomatis (maks 3x, interval 5 detik).
     */
    private fun sendFcmTokenWithRetry(authToken: String, fcmToken: String, retryCount: Int) {
        val maxRetries = 3

        val request = FcmTokenRequest(fcm_token = fcmToken)
        ApiClient.apiService.updateFcmToken("Bearer $authToken", request).enqueue(object : Callback<ApiResponse<Unit>> {
            override fun onResponse(
                call: Call<ApiResponse<Unit>>,
                response: Response<ApiResponse<Unit>>
            ) {
                if (response.isSuccessful) {
                    Log.d("MainActivity", "✅ FCM token berhasil disinkronkan ke server")
                } else {
                    Log.e("MainActivity", "❌ Gagal mensinkronkan FCM token: ${response.code()}")
                    retryIfNeeded(authToken, fcmToken, retryCount, maxRetries)
                }
            }

            override fun onFailure(call: Call<ApiResponse<Unit>>, t: Throwable) {
                Log.e("MainActivity", "❌ Error mensinkronkan FCM token: ${t.message}")
                retryIfNeeded(authToken, fcmToken, retryCount, maxRetries)
            }
        })
    }

    private fun retryIfNeeded(authToken: String, fcmToken: String, retryCount: Int, maxRetries: Int) {
        if (retryCount < maxRetries) {
            Log.w("MainActivity", "⏳ Retry FCM token sync (${retryCount + 1}/$maxRetries) dalam 5 detik...")
            android.os.Handler(mainLooper).postDelayed({
                sendFcmTokenWithRetry(authToken, fcmToken, retryCount + 1)
            }, 5000)
        } else {
            Log.e("MainActivity", "❌ FCM token sync gagal setelah $maxRetries percobaan. Token mungkin NULL di server!")
        }
    }

    /**
     * Sinkronisasi lokasi pengguna secara diam-diam jika izin lokasi sudah pernah diberikan.
     * Mencegah bug "Jarak belum tersedia" dan "Gagal memuat rute" bagi akun baru.
     */
    private fun syncUserLocation() {
        val prefs = com.example.tugasakhirku.data.Prefs(applicationContext)
        val token = prefs.getToken()

        if (token.isNullOrEmpty()) {
            return // User belum login
        }

        // Cek apakah izin lokasi sudah diberikan
        if (ActivityCompat.checkSelfPermission(
                this,
                Manifest.permission.ACCESS_FINE_LOCATION
            ) == PackageManager.PERMISSION_GRANTED ||
            ActivityCompat.checkSelfPermission(
                this,
                Manifest.permission.ACCESS_COARSE_LOCATION
            ) == PackageManager.PERMISSION_GRANTED
        ) {
            val fusedLocationClient = LocationServices.getFusedLocationProviderClient(this)
            Log.d("MainActivity", "Requesting current location (High Accuracy) for background sync...")
            fusedLocationClient.getCurrentLocation(Priority.PRIORITY_HIGH_ACCURACY, null).addOnSuccessListener { loc ->
                if (loc != null) {
                    ApiClient.apiService.saveUserLocation("Bearer $token", loc.latitude, loc.longitude)
                        .enqueue(object : Callback<ApiResponse<Unit>> {
                            override fun onResponse(
                                call: Call<ApiResponse<Unit>>,
                                response: Response<ApiResponse<Unit>>
                            ) {
                                if (response.isSuccessful) {
                                    Log.d("MainActivity", "✅ Lokasi pengguna berhasil disinkronkan ke server")
                                } else {
                                    Log.e("MainActivity", "❌ Gagal sinkronisasi lokasi: ${response.code()}")
                                }
                            }

                            override fun onFailure(call: Call<ApiResponse<Unit>>, t: Throwable) {
                                Log.e("MainActivity", "❌ Error sinkronisasi lokasi: ${t.message}")
                            }
                        })
                }
            }.addOnFailureListener { e ->
                Log.e("MainActivity", "❌ Gagal mendapatkan lokasi di background: ${e.message}")
            }
        } else {
            Log.d("MainActivity", "Izin lokasi belum diberikan, lewati sinkronisasi lokasi otomatis.")
        }
    }

    private fun respondToDonationRequest(
        requestId: Int, 
        status: String,
        requesterName: String? = null,
        location: String? = null,
        latitudeStr: String? = null,
        longitudeStr: String? = null,
        bloodType: String? = null
    ) {
        android.util.Log.d("MainActivity", "📤 Responding to request $requestId with status: $status")

        val response = DonationResponseRequest(status = status)
        val prefs = com.example.tugasakhirku.data.Prefs(this)
        val token = prefs.getToken()

        if (token.isNullOrEmpty()) {
            android.util.Log.e("MainActivity", "❌ Token kosong! Gagal menerima donor.")
            Toast.makeText(this, "Silakan login ulang", Toast.LENGTH_SHORT).show()
            return
        }


        ApiClient.apiService.respondDonationRequest(
            bearer = "Bearer $token",
            requestId = requestId,
            response = response
        )
            .enqueue(object : Callback<DonationRequestResponse> {
                override fun onResponse(
                    call: Call<DonationRequestResponse>,
                    response: Response<DonationRequestResponse>
                ) {
                    if (response.isSuccessful && response.body()?.status == true) {
                        Toast.makeText(
                            this@MainActivity,
                            if (status == "accepted")
                                "Permintaan diterima"
                            else
                                "Permintaan ditolak",
                            Toast.LENGTH_LONG
                        ).show()

                        if (status == "accepted") {
                            val mapIntent = Intent(this@MainActivity, com.example.tugasakhirku.ui.caridonor.MapCariDonorActivity::class.java).apply {
                                putExtra("request_id", requestId)
                                putExtra("requester_name", requesterName)
                                putExtra("location", location)
                                putExtra("latitude", latitudeStr)
                                putExtra("longitude", longitudeStr)
                                putExtra("blood_type", bloodType)
                                putExtra("is_requester", false)
                            }
                            startActivity(mapIntent)
                        }
                    } else {
                        val errorBody = response.errorBody()?.string()
                        android.util.Log.e("MainActivity", "❌ Gagal merespon: HTTP ${response.code()} - $errorBody")
                        Toast.makeText(
                            this@MainActivity,
                            response.body()?.message ?: "Gagal mengirim respon",
                            Toast.LENGTH_SHORT
                        ).show()
                    }
                }

                override fun onFailure(call: Call<DonationRequestResponse>, t: Throwable) {
                    android.util.Log.e("MainActivity", "❌ Network error: ${t.message}", t)
                    Toast.makeText(
                        this@MainActivity,
                        "Network error: ${t.message}",
                        Toast.LENGTH_SHORT
                    ).show()
                }
            })

    }
}