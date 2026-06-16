package com.example.tugasakhirku.ui.login

import android.content.Context
import android.content.Intent
import android.os.Bundle
import android.util.Log
import android.widget.*
import androidx.appcompat.app.AppCompatActivity
import com.example.tugasakhirku.data.Prefs
import com.example.tugasakhirku.network.LoginResponse
import com.example.tugasakhirku.MainActivity
import com.example.tugasakhirku.R
import com.example.tugasakhirku.network.*
import com.example.tugasakhirku.ui.signup.SignupActivity
import com.google.firebase.messaging.FirebaseMessaging
import retrofit2.Call
import retrofit2.Callback
import retrofit2.Response

class LoginActivity : AppCompatActivity() {

    private lateinit var etUsername: EditText
    private lateinit var etPassword: EditText
    private lateinit var btnLogin: Button
    private lateinit var tvRegister: TextView
    private lateinit var tvForgotPassword: TextView

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        setContentView(R.layout.login_activity)

        etUsername = findViewById(R.id.etUsername)
        etPassword = findViewById(R.id.etPassword)
        btnLogin = findViewById(R.id.btnLogin)
        tvRegister = findViewById(R.id.tvRegister)
        tvForgotPassword = findViewById(R.id.tvForgotPassword)

        // Logo Animation
        val logo: ImageView = findViewById(R.id.logo_login)
        val floatAnim = android.view.animation.AnimationUtils.loadAnimation(this, R.anim.float_logo)
        logo.startAnimation(floatAnim)

        // Button Touch Feedback
        val touchListener = android.view.View.OnTouchListener { view, event ->
            when (event.action) {
                android.view.MotionEvent.ACTION_DOWN -> {
                    val anim = android.view.animation.AnimationUtils.loadAnimation(this, R.anim.btn_press)
                    view.startAnimation(anim)
                }
                android.view.MotionEvent.ACTION_UP, android.view.MotionEvent.ACTION_CANCEL -> {
                    val anim = android.view.animation.AnimationUtils.loadAnimation(this, R.anim.btn_release)
                    view.startAnimation(anim)
                }
            }
            false
        }
        btnLogin.setOnTouchListener(touchListener)

        // Animasi Fade In untuk seluruh kontainer
        val loginContainer: android.view.View = findViewById(R.id.login_container)
        loginContainer.alpha = 0f
        loginContainer.animate().alpha(1f).setDuration(1200).start()

        btnLogin.setOnClickListener {
            val email = etUsername.text.toString()
            val password = etPassword.text.toString()

            if (email.isEmpty() || password.isEmpty()) {
                Toast.makeText(this, "Email dan Password tidak boleh kosong", Toast.LENGTH_SHORT).show()
                return@setOnClickListener
            }

            loginUser(email, password)
        }

        tvRegister.setOnClickListener {
            startActivity(Intent(this, SignupActivity::class.java))
        }

        tvForgotPassword.setOnClickListener {
            startActivity(Intent(this, ForgotPasswordActivity::class.java))
        }
    }

    private fun loginUser(email: String, password: String) {
        val request = LoginRequest(email, password)

        // Langsung pakai apiService dari ApiClient
        ApiClient.apiService.login(request).enqueue(object : Callback<LoginResponse> {
            override fun onResponse(call: Call<LoginResponse>, response: Response<LoginResponse>) {
                if (response.isSuccessful && response.body()?.status == true) {
                    val loginResponse = response.body()
                    val data = loginResponse?.data

                    if (data != null) {
                        val prefs = Prefs(this@LoginActivity)
                        prefs.saveToken(data.token)     // simpan token
                        prefs.saveUserId(data.id)       // simpan userId

                        prefs.saveUserName(data.name ?: data.username ?: email)

                        // 🔑 Langsung kirim FCM token ke server SEBELUM pindah halaman
                        sendFcmTokenToServer(data.token)
                    }

                    Toast.makeText(this@LoginActivity, "Login berhasil!", Toast.LENGTH_SHORT).show()

                    // Pindah ke MainActivity
                    val intent = Intent(this@LoginActivity, MainActivity::class.java)
                    intent.flags = Intent.FLAG_ACTIVITY_NEW_TASK or Intent.FLAG_ACTIVITY_CLEAR_TASK
                    startActivity(intent)
                    finish()
                } else {
                    Toast.makeText(
                        this@LoginActivity,
                        "Login gagal: ${response.body()?.message ?: "Terjadi kesalahan"}",
                        Toast.LENGTH_LONG
                    ).show()
                }

            }

            override fun onFailure(call: Call<LoginResponse>, t: Throwable) {
                Toast.makeText(this@LoginActivity, "Error: ${t.message}", Toast.LENGTH_SHORT).show()
            }
        })
    }

    /**
     * Mengirim FCM token ke server segera setelah login berhasil.
     * Ini adalah perbaikan kritis: tanpa token FCM yang tersimpan di server,
     * push notification tidak akan pernah sampai ke device pengguna ini.
     */
    private fun sendFcmTokenToServer(authToken: String) {
        FirebaseMessaging.getInstance().token.addOnSuccessListener { fcmToken ->
            Log.d("LoginActivity", "🔑 FCM Token obtained: ${fcmToken.take(20)}...")

            // Simpan ke SharedPreferences lokal
            val fcmPrefs = getSharedPreferences("fcm_prefs", Context.MODE_PRIVATE)
            fcmPrefs.edit().putString("fcm_token", fcmToken).apply()

            // Kirim ke server Laravel
            val request = FcmTokenRequest(fcm_token = fcmToken)
            ApiClient.apiService.updateFcmToken("Bearer $authToken", request)
                .enqueue(object : Callback<ApiResponse<Unit>> {
                    override fun onResponse(
                        call: Call<ApiResponse<Unit>>,
                        response: Response<ApiResponse<Unit>>
                    ) {
                        if (response.isSuccessful) {
                            Log.d("LoginActivity", "✅ FCM token berhasil dikirim ke server setelah login")
                        } else {
                            Log.e("LoginActivity", "❌ Gagal mengirim FCM token: ${response.code()}")
                        }
                    }

                    override fun onFailure(call: Call<ApiResponse<Unit>>, t: Throwable) {
                        Log.e("LoginActivity", "❌ Error mengirim FCM token: ${t.message}")
                    }
                })
        }.addOnFailureListener { e ->
            Log.e("LoginActivity", "❌ Gagal mendapatkan FCM token dari Firebase: ${e.message}")
        }
    }
}
