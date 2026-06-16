package com.example.tugasakhirku.ui.login

import android.os.Bundle
import android.view.View
import android.widget.Toast
import androidx.appcompat.app.AppCompatActivity
import com.example.tugasakhirku.databinding.ActivityForgotPasswordBinding
import com.example.tugasakhirku.network.ApiClient
import com.example.tugasakhirku.network.ForgotPasswordRequest
import com.example.tugasakhirku.network.ApiResponse
import retrofit2.Call
import retrofit2.Callback
import retrofit2.Response

class ForgotPasswordActivity : AppCompatActivity() {

    private lateinit var binding: ActivityForgotPasswordBinding

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        binding = ActivityForgotPasswordBinding.inflate(layoutInflater)
        setContentView(binding.root)

        setupListeners()
    }

    private fun setupListeners() {
        binding.btnSubmit.setOnClickListener {
            val email = binding.etEmail.text.toString().trim()
            
            if (email.isEmpty()) {
                binding.etEmail.error = "Email tidak boleh kosong"
                return@setOnClickListener
            }
            
            if (!android.util.Patterns.EMAIL_ADDRESS.matcher(email).matches()) {
                binding.etEmail.error = "Format email tidak valid"
                return@setOnClickListener
            }
            
            sendForgotPasswordRequest(email)
        }

        binding.tvBackToLogin.setOnClickListener {
            finish()
        }
    }

    private fun sendForgotPasswordRequest(email: String) {
        showLoading(true)
        
        val request = ForgotPasswordRequest(email)
        
        ApiClient.apiService.forgotPassword(request)
            .enqueue(object : Callback<ApiResponse<Unit>> {
                override fun onResponse(
                    call: Call<ApiResponse<Unit>>,
                    response: Response<ApiResponse<Unit>>
                ) {
                    showLoading(false)
                    
                    if (response.isSuccessful && response.body()?.status == true) {
                        Toast.makeText(
                            this@ForgotPasswordActivity,
                            "Link reset password telah dikirim ke email Anda",
                            Toast.LENGTH_LONG
                        ).show()
                        finish()
                    } else {
                        val message = response.body()?.message ?: "Gagal mengirim permintaan"
                        Toast.makeText(this@ForgotPasswordActivity, message, Toast.LENGTH_SHORT).show()
                    }
                }

                override fun onFailure(call: Call<ApiResponse<Unit>>, t: Throwable) {
                    showLoading(false)
                    Toast.makeText(
                        this@ForgotPasswordActivity,
                        "Error: ${t.message}",
                        Toast.LENGTH_SHORT
                    ).show()
                }
            })
    }

    private fun showLoading(isLoading: Boolean) {
        binding.btnSubmit.isEnabled = !isLoading
        binding.btnSubmit.text = if (isLoading) "Mengirim..." else "Kirim"
        binding.etEmail.isEnabled = !isLoading
    }
}
