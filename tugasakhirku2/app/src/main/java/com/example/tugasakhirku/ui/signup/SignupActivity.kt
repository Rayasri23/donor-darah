package com.example.tugasakhirku.ui.signup

import android.app.DatePickerDialog
import android.content.Intent
import android.os.Bundle
import android.widget.*
import androidx.appcompat.app.AppCompatActivity
import com.example.tugasakhirku.R
import com.example.tugasakhirku.network.ApiClient
import com.example.tugasakhirku.network.RegisterRequest
import com.example.tugasakhirku.network.RegisterResponse
import com.example.tugasakhirku.ui.login.LoginActivity
import retrofit2.Call
import retrofit2.Callback
import retrofit2.Response
import java.util.*

class SignupActivity : AppCompatActivity() {

    private lateinit var etNama: EditText
    private lateinit var etTempatLahir: EditText
    private lateinit var etTanggal: EditText
    private lateinit var jenis_kelamin: RadioGroup
    private lateinit var golongan_darah: Spinner
    private lateinit var etEmail: EditText
    private lateinit var etTelp: EditText
    private lateinit var etAlamat: EditText
    private lateinit var etKelurahan: EditText
    private lateinit var etKecamatan: EditText
    private lateinit var etProvinsi: EditText
    private lateinit var etKotaKab: EditText
    private lateinit var etPassword: EditText
    private lateinit var etConfirm: EditText
    private lateinit var btnSignup: Button

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        setContentView(R.layout.activity_signup)

        // Inisialisasi View (harus sama persis dengan id di XML)
        etNama = findViewById(R.id.nama_user)
        etTempatLahir = findViewById(R.id.etTempatLahir)
        etTanggal = findViewById(R.id.etTanggal)
        jenis_kelamin = findViewById(R.id.jenis_kelamin)
        golongan_darah = findViewById(R.id.golongan_darah)
        etEmail = findViewById(R.id.email)
        etTelp = findViewById(R.id.telpon)
        etAlamat = findViewById(R.id.etAlamat)
        etKelurahan = findViewById(R.id.etKelurahan)
        etKecamatan = findViewById(R.id.etKecamatan)
        etProvinsi = findViewById(R.id.etProvinsi)
        etKotaKab = findViewById(R.id.etKotaKab)
        etPassword = findViewById(R.id.password)
        etConfirm = findViewById(R.id.confirmPassword)
        btnSignup = findViewById(R.id.btnSignup)

        // Spinner Golongan Darah
        val darahList = listOf("A", "B", "AB", "O")
        val adapter = ArrayAdapter(this, R.layout.spinner_item, darahList)
        adapter.setDropDownViewResource(android.R.layout.simple_spinner_dropdown_item)
        golongan_darah.adapter = adapter

        // Date Picker untuk Tanggal Lahir
        etTanggal.setOnClickListener {
            val calendar = Calendar.getInstance()
            DatePickerDialog(
                this,
                { _, year, month, dayOfMonth ->
                    val tanggal = "$year-${month + 1}-$dayOfMonth"
                    etTanggal.setText(tanggal)
                },
                calendar.get(Calendar.YEAR),
                calendar.get(Calendar.MONTH),
                calendar.get(Calendar.DAY_OF_MONTH)
            ).show()
        }

        // Animations
        val container: LinearLayout = findViewById(R.id.signup_container)
        val logo: ImageView = findViewById(R.id.logo_signup)

        // Float animation for logo
        val floatAnim = android.view.animation.AnimationUtils.loadAnimation(this, R.anim.float_logo)
        logo.startAnimation(floatAnim)

        // Fade in for the whole container
        container.alpha = 0f
        container.animate().alpha(1f).setDuration(800).start()

        // Touch effect for button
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
        btnSignup.setOnTouchListener(touchListener)

        // Tombol Daftar
        btnSignup.setOnClickListener {
            registerUser()
        }
    }

    private fun registerUser() {
        val selectedJKId = jenis_kelamin.checkedRadioButtonId
        if (selectedJKId == -1) {
            Toast.makeText(this, "Pilih jenis kelamin", Toast.LENGTH_SHORT).show()
            return
        }

        val selectedGenderText = findViewById<RadioButton>(selectedJKId).text.toString()
        val jenisKelamin = if (selectedGenderText.equals("Laki-laki", ignoreCase = true)) {
            "laki-laki"
        } else {
            "perempuan"
        }

        // Validasi sederhana
        if (etPassword.text.toString() != etConfirm.text.toString()) {
            Toast.makeText(this, "Password dan konfirmasi tidak sama", Toast.LENGTH_SHORT).show()
            return
        }

        if (etNama.text.isNullOrBlank() || etEmail.text.isNullOrBlank() || etPassword.text.isNullOrBlank()) {
            Toast.makeText(this, "Isi semua field wajib", Toast.LENGTH_SHORT).show()
            return
        }

        // Membuat request ke API
        val request = RegisterRequest(
            name = etNama.text.toString(),
            tempat_lahir = etTempatLahir.text.toString(),
            tanggal_lahir = etTanggal.text.toString(),
            jenis_kelamin = jenisKelamin,
            golongan_darah = golongan_darah.selectedItem.toString(),
            email = etEmail.text.toString(),
            telepon = etTelp.text.toString(),
            alamat = etAlamat.text.toString(),
            kelurahan = etKelurahan.text.toString(),
            kecamatan = etKecamatan.text.toString(),
            provinsi = etProvinsi.text.toString(),
            kota_kab = etKotaKab.text.toString(),
            password = etPassword.text.toString(),
            password_confirmation = etConfirm.text.toString()
        )

        // Panggilan API Retrofit
        ApiClient.apiService.register(request).enqueue(object : Callback<RegisterResponse> {
            override fun onResponse(call: Call<RegisterResponse>, response: Response<RegisterResponse>) {
                if (response.isSuccessful) {
                    val body = response.body()
                    if (body != null && body.status) {
                        Toast.makeText(this@SignupActivity, body.message, Toast.LENGTH_SHORT).show()
                        startActivity(Intent(this@SignupActivity, LoginActivity::class.java))
                        finish()
                    } else {
                        Toast.makeText(
                            this@SignupActivity,
                            "Gagal daftar: ${body?.message ?: "Terjadi kesalahan"}",
                            Toast.LENGTH_LONG
                        ).show()
                    }
                } else {
                    val errorMsg = response.errorBody()?.string()
                    Toast.makeText(this@SignupActivity, "Error: $errorMsg", Toast.LENGTH_LONG).show()
                }
            }

            override fun onFailure(call: Call<RegisterResponse>, t: Throwable) {
                Toast.makeText(this@SignupActivity, "Error: ${t.message}", Toast.LENGTH_SHORT).show()
            }
        })
    }
}
