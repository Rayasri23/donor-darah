package com.example.tugasakhirku.ui.caridonor

import android.Manifest
import android.content.pm.PackageManager
import android.os.Bundle
import android.util.Log
import android.view.View
import android.widget.Toast
import androidx.appcompat.app.AlertDialog
import androidx.appcompat.app.AppCompatActivity
import androidx.core.app.ActivityCompat
import androidx.core.content.ContextCompat
import androidx.recyclerview.widget.LinearLayoutManager
import com.example.tugasakhirku.adapters.DaftarDonorAdapter
import com.example.tugasakhirku.databinding.ActivityDaftardonorBinding
import com.example.tugasakhirku.models.DonorModel
import com.example.tugasakhirku.network.*
import retrofit2.Call
import retrofit2.Callback
import retrofit2.Response
import com.google.android.gms.location.Priority

class DaftardonorActivity : AppCompatActivity() {

    private lateinit var binding: ActivityDaftardonorBinding
    private lateinit var adapter: DaftarDonorAdapter
    private val donorList = mutableListOf<DonorModel>()

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        binding = ActivityDaftardonorBinding.inflate(layoutInflater)
        setContentView(binding.root)

        setupRecyclerView()
        loadDonors()
    }

    private fun setupRecyclerView() {
        adapter = DaftarDonorAdapter(donorList) { donor ->
            showConfirmDialog(donor)
        }
        binding.recyclerViewDonors.layoutManager = LinearLayoutManager(this)
        binding.recyclerViewDonors.adapter = adapter
    }

    private fun loadDonors() {
        showLoading(true)
        val currentUserId = com.example.tugasakhirku.data.Prefs(this).getUserId()

        // 1. Check if we have pre-loaded list from previous screen
        val preloadedList = intent.getSerializableExtra("donorList") as? ArrayList<DonorModel>
        if (preloadedList != null && preloadedList.isNotEmpty()) {
            Log.d("DaftarDonor", "✅ Path 1: Using preloaded list (${preloadedList.size} donors)")
            showLoading(false)
            val filtered = preloadedList.filter { it.id != currentUserId }
            donorList.clear()
            donorList.addAll(filtered)
            adapter.notifyDataSetChanged()
            return
        }

        // 2. Check if we have destination coordinates to search nearby
        val destLat = intent.getDoubleExtra("destination_lat", 0.0)
        val destLng = intent.getDoubleExtra("destination_lng", 0.0)
        Log.d("DaftarDonor", "📍 destination_lat=$destLat, destination_lng=$destLng")

        if (destLat != 0.0 && destLng != 0.0) {
            Log.d("DaftarDonor", "🔎 Path 2: Calling getDonorsNearby($destLat, $destLng)")
            // Fetch nearby donors sorted by distance
            ApiClient.apiService.getDonorsNearby(destLat, destLng)
                .enqueue(object : Callback<ApiResponse<List<DonorModel>>> {
                    override fun onResponse(
                        call: Call<ApiResponse<List<DonorModel>>>,
                        response: Response<ApiResponse<List<DonorModel>>>
                    ) {
                        showLoading(false)
                        Log.d("DaftarDonor", "📥 Response code: ${response.code()}")
                        Log.d("DaftarDonor", "📥 Response body: ${response.body()}")
                        if (response.isSuccessful && response.body()?.status == true) {
                            val data = response.body()?.data ?: emptyList()
                            val filtered = data.filter { it.id != currentUserId }
                            Log.d("DaftarDonor", "✅ Got ${filtered.size} donors (after filter)")
                            donorList.clear()
                            donorList.addAll(filtered)
                            adapter.notifyDataSetChanged()

                            if (donorList.isEmpty()) {
                                toast("Belum ada pendonor terdaftar")
                            }
                        } else {
                            Log.e("DaftarDonor", "❌ API error: ${response.body()?.message}")
                            Log.e("DaftarDonor", "❌ Error body: ${response.errorBody()?.string()}")
                            toast(response.body()?.message ?: "Gagal memuat donor terdekat")
                        }
                    }

                    override fun onFailure(
                        call: Call<ApiResponse<List<DonorModel>>>,
                        t: Throwable
                    ) {
                        showLoading(false)
                        Log.e("DaftarDonor", "❌ Network failure: ${t.message}", t)
                        toast("Error fetching nearby: ${t.message}")
                    }
                })
        } else {
            // 3. Fallback: Load all donors (no distance sorting)
            Log.d("DaftarDonor", "🔎 Path 3: Calling getAllDonors()")
            ApiClient.apiService.getAllDonors()
                .enqueue(object : Callback<ApiResponse<List<DonorModel>>> {
                    override fun onResponse(
                        call: Call<ApiResponse<List<DonorModel>>>,
                        response: Response<ApiResponse<List<DonorModel>>>
                    ) {
                        showLoading(false)
                        Log.d("DaftarDonor", "📥 getAllDonors response: ${response.code()}")
                        if (response.isSuccessful && response.body()?.status == true) {
                            val data = response.body()?.data ?: emptyList()
                            val filtered = data.filter { it.id != currentUserId }
                            donorList.clear()
                            donorList.addAll(filtered)
                            Log.d("DaftarDonor", "✅ Got ${donorList.size} donors (after filter)")
                            adapter.notifyDataSetChanged()
                        } else {
                            toast(response.body()?.message ?: "Gagal memuat donor")
                        }
                    }

                    override fun onFailure(
                        call: Call<ApiResponse<List<DonorModel>>>,
                        t: Throwable
                    ) {
                        showLoading(false)
                        Log.e("DaftarDonor", "❌ getAllDonors failure: ${t.message}", t)
                        toast("Error: ${t.message}")
                    }
                })
        }
    }

    /* ================= DONATION REQUEST ================= */

    private fun showConfirmDialog(donor: DonorModel) {
        val location = intent.getStringExtra("location") ?: "Lokasi saya"

        if (donor.latitude == null || donor.longitude == null) {
            AlertDialog.Builder(this)
                .setTitle("Peringatan")
                .setMessage("Target donor belum memperbarui lokasi GPS mereka. Sistem tidak dapat membuat rute untuk donor ini. Tetap kirim permintaan?")
                .setPositiveButton("Tetap Kirim") { _, _ ->
                    sendDonationRequest(donor, location)
                }
                .setNegativeButton("Batal", null)
                .show()
        } else {
            AlertDialog.Builder(this)
                .setTitle("Kirim Permintaan Donor")
                .setMessage(
                    "Kirim permintaan donor ke ${donor.name}?\n\nLokasi: $location"
                )
                .setPositiveButton("Kirim") { _, _ ->
                    sendDonationRequest(donor, location)
                }
                .setNegativeButton("Batal", null)
                .show()
        }
    }

    private fun sendDonationRequest(donor: DonorModel, location: String) {
        Log.d("DaftarDonor", "Sending donation request to donor: ${donor.name}")

        // Check location permission first
        if (ContextCompat.checkSelfPermission(this, Manifest.permission.ACCESS_FINE_LOCATION) != PackageManager.PERMISSION_GRANTED) {
            Log.e("DaftarDonor", "Location permission not granted")
            toast("❌ Izin lokasi diperlukan. Aktifkan di pengaturan aplikasi.")
            ActivityCompat.requestPermissions(this, arrayOf(Manifest.permission.ACCESS_FINE_LOCATION), 1001)
            return
        }

        showLoading(true)

        // Get current GPS location
        val fusedLocationClient = com.google.android.gms.location.LocationServices.getFusedLocationProviderClient(this)

        try {
            Log.d("DaftarDonor", "Requesting current location with High Accuracy...")
            fusedLocationClient.getCurrentLocation(Priority.PRIORITY_HIGH_ACCURACY, null).addOnSuccessListener { currentLocation ->
                if (currentLocation != null) {
                    Log.d("DaftarDonor", "GPS Location: lat=${currentLocation.latitude}, lng=${currentLocation.longitude}")
                    Log.d("DaftarDonor", "Donor Location: lat=${donor.latitude}, lng=${donor.longitude}")

                    // Get destination coordinates from Intent (RS/hospital location)
                    val destinationLat = intent.getDoubleExtra("destination_lat", 0.0)
                    val destinationLng = intent.getDoubleExtra("destination_lng", 0.0)

                    Log.d("DaftarDonor", "Destination (RS): lat=$destinationLat, lng=$destinationLng")

                    // Use destination as route endpoint (where donor needs to go)
                    // If destination not set, fallback to current GPS
                    val finalDestLat = if (destinationLat != 0.0) destinationLat else currentLocation.latitude
                    val finalDestLng = if (destinationLng != 0.0) destinationLng else currentLocation.longitude

                    val request = DonationRequest(
                        donor_id = donor.id,
                        message = "Saya membutuhkan donor darah golongan ${donor.blood_type ?: "-"}",
                        location = location,
                        requester_lat = finalDestLat,  // Destination/RS location (where donor goes)
                        requester_lng = finalDestLng,
                        donor_lat = donor.latitude ?: 0.0,
                        donor_lng = donor.longitude ?: 0.0
                    )

                    val prefs = com.example.tugasakhirku.data.Prefs(this@DaftardonorActivity)
                    Log.i("FORENSIC", "DaftardonorActivity: Mengirim Request Donor -> Sender UserID: ${prefs.getUserId()}, Target DonorID: ${donor.id}")

                    sendRequestToServer(request)
                } else {
                    showLoading(false)
                    Log.e("DaftarDonor", "currentLocation is null - GPS might be off")
                    toast("❌ Gagal mendapatkan lokasi GPS. Pastikan GPS aktif dan coba lagi.")
                }
            }.addOnFailureListener {
                showLoading(false)
                Log.e("DaftarDonor", "Failed to get location: ${it.message}", it)
                toast("❌ Gagal mendapatkan lokasi: ${it.message}")
            }
        } catch (e: SecurityException) {
            showLoading(false)
            Log.e("DaftarDonor", "SecurityException: ${e.message}", e)
            toast("❌ Izin lokasi diperlukan untuk mengirim permintaan donor")
        }
    }

    private fun sendRequestToServer(request: DonationRequest) {
        val token = getSharedPreferences("app_prefs", android.content.Context.MODE_PRIVATE).getString("token", "") ?: ""
        ApiClient.apiService.createDonationRequest("Bearer $token", request)
            .enqueue(object : Callback<DonationRequestResponse> {

                override fun onResponse(
                    call: Call<DonationRequestResponse>,
                    response: Response<DonationRequestResponse>
                ) {
                    showLoading(false)

                    if (response.isSuccessful && response.body()?.status == true) {
                        toast("✅ Permintaan donor berhasil dikirim. Menunggu konfirmasi pendonor...")
                    } else {
                        toast(response.body()?.message ?: "❌ Gagal mengirim permintaan")
                    }
                }

                override fun onFailure(
                    call: Call<DonationRequestResponse>,
                    t: Throwable
                ) {
                    showLoading(false)
                    toast("❌ Network error: ${t.message}")
                }
            })
    }

    /* ================= UTIL ================= */

    private fun showLoading(isLoading: Boolean) {
        binding.recyclerViewDonors.visibility =
            if (isLoading) View.GONE else View.VISIBLE
    }

    private fun toast(msg: String) {
        Toast.makeText(this, msg, Toast.LENGTH_SHORT).show()
    }
}
