package com.example.tugasakhirku.services

import android.app.NotificationChannel
import android.app.NotificationManager
import android.app.PendingIntent
import android.content.Context
import android.content.Intent
import android.os.Build
import android.util.Log
import androidx.core.app.NotificationCompat
import com.example.tugasakhirku.MainActivity
import com.example.tugasakhirku.R
import com.example.tugasakhirku.data.Prefs
import com.example.tugasakhirku.network.ApiClient
import com.example.tugasakhirku.network.ApiResponse
import com.example.tugasakhirku.network.FcmTokenRequest
import com.google.firebase.messaging.FirebaseMessagingService
import com.google.firebase.messaging.RemoteMessage
import retrofit2.Call
import retrofit2.Callback
import retrofit2.Response

class MyFirebaseMessagingService : FirebaseMessagingService() {

    override fun onNewToken(token: String) {
        super.onNewToken(token)
        Log.d("FCM", "🔑 New FCM Token: $token")

        // Simpan token ke SharedPreferences lokal
        val fcmPrefs = getSharedPreferences("fcm_prefs", Context.MODE_PRIVATE)
        fcmPrefs.edit().putString("fcm_token", token).apply()

        // Kirim token ke server Laravel jika user sudah login
        val userPrefs = Prefs(applicationContext)
        val authToken = userPrefs.getToken()

        if (!authToken.isNullOrEmpty()) {
            val request = FcmTokenRequest(fcm_token = token)
            ApiClient.apiService.updateFcmToken("Bearer $authToken", request).enqueue(object : Callback<ApiResponse<Unit>> {
                override fun onResponse(
                    call: Call<ApiResponse<Unit>>,
                    response: Response<ApiResponse<Unit>>
                ) {
                    if (response.isSuccessful) {
                        Log.d("FCM", "✅ FCM token (refresh) berhasil dikirim ke server")
                    } else {
                        Log.e("FCM", "❌ Gagal mengirim FCM token: ${response.code()}")
                    }
                }

                override fun onFailure(call: Call<ApiResponse<Unit>>, t: Throwable) {
                    Log.e("FCM", "❌ Error mengirim FCM token: ${t.message}")
                }
            })
        }
    }

    override fun onMessageReceived(message: RemoteMessage) {
        super.onMessageReceived(message)

        Log.d("FCM", "📨 Message received from: ${message.from}")

        // Handle data payload
        if (message.data.isNotEmpty()) {
            Log.d("FCM", "📦 Data payload: ${message.data}")

            val receiverId = message.data["receiver_id"]
            val prefs = Prefs(applicationContext)
            val currentUserId = prefs.getUserId()
            
            Log.i("FORENSIC", "FCM Received: receiver_id dari payload=${receiverId}, current_user_id=${currentUserId}")

            if (receiverId != null && currentUserId != -1 && receiverId.toInt() != currentUserId) {
                Log.w("FCM", "⚠️ Notifikasi diabaikan. Target (ID: $receiverId) != Current User (ID: $currentUserId). Kemungkinan sisa token device lama.")
                return
            }

            val type = message.data["type"]
            val requestId = message.data["request_id"]
            
            if (requestId != null) {
                if (type == "donation_response") {
                    val status = message.data["status"]
                    if (status == "accepted") {
                        showDonationAcceptedNotification(requestId.toInt())
                    }
                } else if (type == "donation_request" || type == null) {
                    // Fallback to donation_request
                    val requesterName = message.data["requester_name"]
                    val messageText = message.data["message"]
                    val location = message.data["location"]
                    val latitude = message.data["requester_lat"]
                    val longitude = message.data["requester_lng"]
                    val bloodType = message.data["donor_blood_type"]

                    showDonationRequestNotification(
                        requestId.toInt(),
                        requesterName ?: "Seseorang",
                        messageText ?: "Meminta Anda mendonor darah",
                        location ?: "Lokasi tidak tersedia",
                        latitude,
                        longitude,
                        bloodType
                    )
                }
            }
        }

        // Handle notification payload (jika ada)
        message.notification?.let {
            Log.d("FCM", "📬 Notification: ${it.title} - ${it.body}")
        }
    }

    private fun showDonationRequestNotification(
        requestId: Int,
        requesterName: String,
        message: String,
        location: String,
        latitude: String?,
        longitude: String?,
        bloodType: String?
    ) {
        val notificationManager = getSystemService(Context.NOTIFICATION_SERVICE) as NotificationManager
        val channelId = "donation_requests"

        // Create notification channel (Android 8.0+)
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.O) {
            val channel = NotificationChannel(
                channelId,
                "Permintaan Donor",
                NotificationManager.IMPORTANCE_HIGH
            ).apply {
                description = "Notifikasi permintaan donor darah"
            }
            notificationManager.createNotificationChannel(channel)
        }

        val intent = Intent(this, MainActivity::class.java).apply {
            flags = Intent.FLAG_ACTIVITY_NEW_TASK or Intent.FLAG_ACTIVITY_CLEAR_TOP
            putExtra("request_id", requestId)
            putExtra("requester_name", requesterName)
            putExtra("message", message)
            putExtra("location", location)
            putExtra("latitude", latitude)
            putExtra("longitude", longitude)
            putExtra("blood_type", bloodType)
            putExtra("show_dialog", true)
        }

        val pendingIntent = PendingIntent.getActivity(
            this,
            requestId,
            intent,
            PendingIntent.FLAG_UPDATE_CURRENT or PendingIntent.FLAG_IMMUTABLE
        )

        // Build notification
        val notification = NotificationCompat.Builder(this, channelId)
            .setSmallIcon(R.drawable.ic_launcher_foreground) // Temporary, ganti dengan ic_notification
            .setContentTitle("🩸 Permintaan Donor Darah")
            .setContentText("$requesterName meminta Anda mendonor")
            .setStyle(
                NotificationCompat.BigTextStyle()
                    .bigText("$requesterName meminta Anda untuk mendonor darah.\n\nLokasi: $location\n\nPesan: $message")
            )
            .setPriority(NotificationCompat.PRIORITY_HIGH)
            .setAutoCancel(true)
            .setContentIntent(pendingIntent)
            .build()

        notificationManager.notify(requestId, notification)
    }

    private fun showDonationAcceptedNotification(requestId: Int) {
        val notificationManager = getSystemService(Context.NOTIFICATION_SERVICE) as NotificationManager
        val channelId = "donation_responses"

        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.O) {
            val channel = NotificationChannel(
                channelId,
                "Status Permintaan Donor",
                NotificationManager.IMPORTANCE_HIGH
            ).apply {
                description = "Notifikasi status permintaan donor darah"
            }
            notificationManager.createNotificationChannel(channel)
        }

        val intent = Intent(this, MainActivity::class.java).apply {
            flags = Intent.FLAG_ACTIVITY_NEW_TASK or Intent.FLAG_ACTIVITY_CLEAR_TOP
            putExtra("donation_accepted_for_requester", true)
            putExtra("request_id", requestId)
        }

        val pendingIntent = PendingIntent.getActivity(
            this,
            requestId + 1000, // Bedakan ID pending intent
            intent,
            PendingIntent.FLAG_UPDATE_CURRENT or PendingIntent.FLAG_IMMUTABLE
        )

        val notification = NotificationCompat.Builder(this, channelId)
            .setSmallIcon(R.drawable.ic_launcher_foreground)
            .setContentTitle("🩸 Permintaan Donor Disetujui")
            .setContentText("Pendonor telah menyetujui permintaan Anda. Klik untuk melacak.")
            .setPriority(NotificationCompat.PRIORITY_HIGH)
            .setAutoCancel(true)
            .setContentIntent(pendingIntent)
            .build()

        notificationManager.notify(requestId + 1000, notification)
    }
}
