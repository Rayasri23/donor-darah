package com.example.tugasakhirku.services

import android.content.BroadcastReceiver
import android.content.Context
import android.content.Intent
import android.util.Log
import android.widget.Toast
import com.example.tugasakhirku.network.ApiClient
import com.example.tugasakhirku.network.DonationResponseRequest
import com.example.tugasakhirku.ui.caridonor.MapCariDonorActivity
import retrofit2.Call
import retrofit2.Callback
import retrofit2.Response
import com.google.android.gms.location.Priority

class DonationActionReceiver : BroadcastReceiver() {

    override fun onReceive(context: Context, intent: Intent) {
        val requestId = intent.getIntExtra("request_id", -1)
        val action = intent.getStringExtra("action") ?: return

        Log.d("FCM", "🔔 DonationActionReceiver: action=$action, requestId=$requestId")

        when (action) {
            "ACCEPT" -> {
                respondToDonation(context, requestId, "accepted")
                // Map will be opened after fetching fresh GPS data
            }
            "REJECT" -> {
                respondToDonation(context, requestId, "rejected")
                Toast.makeText(context, "Permintaan donor ditolak", Toast.LENGTH_SHORT).show()
            }
        }
    }

    private fun respondToDonation(context: Context, requestId: Int, status: String) {
        if (status == "accepted") {
            // Get current GPS location before accepting
            try {
                val fusedLocationClient = com.google.android.gms.location.LocationServices.getFusedLocationProviderClient(context)

                Log.d("FCM", "Requesting current location (High Accuracy) for action...")
                fusedLocationClient.getCurrentLocation(Priority.PRIORITY_HIGH_ACCURACY, null).addOnSuccessListener { location ->
                    val donorLat = location?.latitude ?: 0.0
                    val donorLng = location?.longitude ?: 0.0

                    Log.d("FCM", "📍 Donor GPS: lat=$donorLat, lng=$donorLng")

                    val request = DonationResponseRequest(
                        status = status,
                        donor_lat = donorLat,
                        donor_lng = donorLng
                    )

                    sendAcceptResponse(context, requestId, request)
                }.addOnFailureListener {
                    Log.e("FCM", "Failed to get GPS: ${it.message}")
                    // Still send without GPS
                    val request = DonationResponseRequest(status)
                    sendAcceptResponse(context, requestId, request)
                }
            } catch (e: SecurityException) {
                Log.e("FCM", "SecurityException: ${e.message}")
                // Still send without GPS
                val request = DonationResponseRequest(status)
                sendAcceptResponse(context, requestId, request)
            }
        } else {
            // Reject - no GPS needed
            val request = DonationResponseRequest(status)
            sendAcceptResponse(context, requestId, request)
        }
    }

    private fun sendAcceptResponse(context: Context, requestId: Int, request: DonationResponseRequest) {
        val token = context.getSharedPreferences("app_prefs", android.content.Context.MODE_PRIVATE).getString("token", "") ?: ""
        ApiClient.apiService.respondDonationRequest("Bearer $token", requestId, request)
            .enqueue(object : Callback<com.example.tugasakhirku.network.DonationRequestResponse> {
                override fun onResponse(
                    call: Call<com.example.tugasakhirku.network.DonationRequestResponse>,
                    response: Response<com.example.tugasakhirku.network.DonationRequestResponse>
                ) {
                    if (response.isSuccessful) {
                        Log.d("FCM", "✅ Donation request ${request.status}")

                        // Fetch fresh GPS data from server before opening map
                        if (request.status == "accepted") {
                            fetchFreshDataAndOpenMap(context, requestId)
                        }
                    } else {
                        Log.e("FCM", "❌ Failed to respond: ${response.code()}")
                        Toast.makeText(context, "Gagal merespon permintaan", Toast.LENGTH_SHORT).show()
                    }
                }

                override fun onFailure(call: Call<com.example.tugasakhirku.network.DonationRequestResponse>, t: Throwable) {
                    Log.e("FCM", "❌ Error responding: ${t.message}")
                    Toast.makeText(context, "Error: ${t.message}", Toast.LENGTH_SHORT).show()
                }
            })
    }

    private fun fetchFreshDataAndOpenMap(context: Context, requestId: Int) {
        Log.d("FCM", "📡 Fetching fresh GPS data for request $requestId")

        val token = context.getSharedPreferences("app_prefs", android.content.Context.MODE_PRIVATE).getString("token", "") ?: ""

        ApiClient.apiService.getDonationRequest(requestId, "Bearer $token")
            .enqueue(object : Callback<com.example.tugasakhirku.network.ApiResponse<com.example.tugasakhirku.network.DonationRequestDetails>> {
                override fun onResponse(
                    call: Call<com.example.tugasakhirku.network.ApiResponse<com.example.tugasakhirku.network.DonationRequestDetails>>,
                    response: Response<com.example.tugasakhirku.network.ApiResponse<com.example.tugasakhirku.network.DonationRequestDetails>>
                ) {
                    if (response.isSuccessful && response.body()?.status == true) {
                        val data = response.body()?.data
                        if (data != null) {
                            Log.d("FCM", "✅ Fresh GPS: donor=(${data.donor_lat},${data.donor_lng}), requester=(${data.requester_lat},${data.requester_lng})")

                            // Open map with fresh GPS data
                            val mapIntent = Intent(context, MapCariDonorActivity::class.java).apply {
                                flags = Intent.FLAG_ACTIVITY_NEW_TASK or Intent.FLAG_ACTIVITY_CLEAR_TOP
                                putExtra("donor_lat", data.donor_lat)
                                putExtra("donor_lng", data.donor_lng)
                                putExtra("requester_lat", data.requester_lat)
                                putExtra("requester_lng", data.requester_lng)
                                putExtra("donor_name", data.donor_name)
                                putExtra("donor_blood_type", data.donor_blood_type)
                                putExtra("donor_contact", data.donor_contact)
                                putExtra("is_requester", false)
                                putExtra("request_id", requestId)
                                putExtra("requester_name", data.requester_name)
                                putExtra("requester_contact", data.requester_contact)
                                putExtra("location", data.location)
                            }
                            context.startActivity(mapIntent)
                        } else {
                            Log.e("FCM", "❌ Fresh data is null")
                            Toast.makeText(context, "Data tidak tersedia", Toast.LENGTH_SHORT).show()
                        }
                    } else {
                        Log.e("FCM", "❌ Failed to fetch fresh data: ${response.code()}")
                        Toast.makeText(context, "Gagal memuat data terbaru", Toast.LENGTH_SHORT).show()
                    }
                }

                override fun onFailure(call: Call<com.example.tugasakhirku.network.ApiResponse<com.example.tugasakhirku.network.DonationRequestDetails>>, t: Throwable) {
                    Log.e("FCM", "❌ Error fetching fresh data: ${t.message}")
                    Toast.makeText(context, "Error: ${t.message}", Toast.LENGTH_SHORT).show()
                }
            })
    }
}
