package com.example.tugasakhirku.ui.profil

import android.app.DatePickerDialog
import android.os.Bundle
import android.view.View
import android.widget.ArrayAdapter
import android.widget.Toast
import androidx.fragment.app.Fragment
import androidx.navigation.fragment.findNavController
import com.example.tugasakhirku.R
import com.example.tugasakhirku.data.Prefs
import com.example.tugasakhirku.databinding.FragmentUpdateProfilBinding
import com.example.tugasakhirku.network.ApiClient
import com.example.tugasakhirku.network.ProfilData
import com.example.tugasakhirku.network.ProfilRequest
import com.example.tugasakhirku.network.ProfilResponse
import retrofit2.Call
import retrofit2.Callback
import retrofit2.Response
import java.util.Calendar
import java.util.Locale

class UpdateProfilFragment : Fragment(R.layout.fragment_update_profil) {

    private var _binding: FragmentUpdateProfilBinding? = null
    private val binding get() = _binding!!
    private lateinit var prefs: Prefs

    override fun onViewCreated(view: View, savedInstanceState: Bundle?) {
        super.onViewCreated(view, savedInstanceState)
        _binding = FragmentUpdateProfilBinding.bind(view)
        prefs = Prefs(requireContext())

        setupGolonganDarahDropdown()
        setupTanggalLahirPicker()

        // Pre-fill data dari server
        loadProfilePrefill()

        binding.btnEditProfile.setOnClickListener { submitUpdate() }
    }

    private fun setupGolonganDarahDropdown() {
        val items = listOf("A", "B", "AB", "O")
        val adapter = ArrayAdapter(requireContext(), android.R.layout.simple_list_item_1, items)
        binding.etGolonganDarah.setAdapter(adapter)
    }

    /** ===== DatePicker untuk Tanggal Lahir ===== **/
    private fun setupTanggalLahirPicker() {
        binding.etTanggalLahir.setOnClickListener {
            val cal = Calendar.getInstance()
            val y = cal.get(Calendar.YEAR)
            val m = cal.get(Calendar.MONTH)
            val d = cal.get(Calendar.DAY_OF_MONTH)

            DatePickerDialog(requireContext(), { _, year, month, dayOfMonth ->
                // format ke YYYY-MM-DD
                val text = String.format(Locale.getDefault(), "%04d-%02d-%02d", year, month + 1, dayOfMonth)
                binding.etTanggalLahir.setText(text)
            }, y, m, d).show()
        }
    }

    private fun showLoading(show: Boolean) {
        binding.progress.visibility = if (show) View.VISIBLE else View.GONE
        binding.scroll.visibility = if (show) View.INVISIBLE else View.VISIBLE
    }

    private fun loadProfilePrefill() {
        val token = prefs.getToken()
        val userId = prefs.getUserId()
        if (token.isNullOrBlank() || userId <= 0) return

        showLoading(true)
        ApiClient.apiService.getProfile("Bearer $token", userId)
            .enqueue(object : Callback<ProfilResponse> {
                override fun onResponse(call: Call<ProfilResponse>, response: Response<ProfilResponse>) {
                    showLoading(false)
                    if (response.isSuccessful && response.body()?.status == true) {
                        response.body()?.data?.let { fillForm(it) }
                    } else {
                        Toast.makeText(requireContext(), "Gagal memuat profil", Toast.LENGTH_SHORT).show()
                    }
                }

                override fun onFailure(call: Call<ProfilResponse>, t: Throwable) {
                    showLoading(false)
                    Toast.makeText(requireContext(), "Error: ${t.message}", Toast.LENGTH_LONG).show()
                }
            })
    }

    private fun fillForm(d: ProfilData) = with(binding) {
        etNama.setText(d.name)
        etTempatLahir.setText(d.tempat_lahir ?: "")

        // Bersihkan format ISO (misal: 2000-12-23T00:00:00.000000Z) jadi 2000-12-23
        val rawDate = d.tanggal_lahir ?: ""
        val cleanDate = if (rawDate.contains("T")) rawDate.split("T")[0] else rawDate
        etTanggalLahir.setText(cleanDate)

        etEmail.setText(d.email)
        etTelepon.setText(d.telepon ?: "")
        etGolonganDarah.setText(d.golongan_darah ?: "", false)
        etAlamat.setText(d.alamat ?: "")
        etProvinsi.setText(d.provinsi ?: "")
        etKotaKab.setText(d.kota_kab ?: "")
        etKelurahan.setText(d.kelurahan ?: "")
        etKecamatan.setText(d.kecamatan ?: "")

        when ((d.jenis_kelamin ?: "").lowercase(Locale.getDefault())) {
            "l", "laki-laki" -> rgJenisKelamin.check(R.id.rbLaki)
            "p", "perempuan" -> rgJenisKelamin.check(R.id.rbPerempuan)
            else -> rgJenisKelamin.clearCheck()
        }
    }

    private fun submitUpdate() {
        val token = prefs.getToken()
        val userId = prefs.getUserId()
        if (token.isNullOrBlank() || userId <= 0) {
            Toast.makeText(requireContext(), "Silakan login ulang.", Toast.LENGTH_LONG).show()
            return
        }

        val name = binding.etNama.text.toString().trim()
        val email = binding.etEmail.text.toString().trim()
        if (name.isBlank()) { Toast.makeText(requireContext(), "Nama tidak boleh kosong", Toast.LENGTH_SHORT).show(); return }
        if (email.isBlank()) { Toast.makeText(requireContext(), "Email tidak boleh kosong", Toast.LENGTH_SHORT).show(); return }

        // Gabungkan kelurahan dan kecamatan jadi satu string
        val kelurahan = binding.etKelurahan.text.toString().trim()
        val kecamatan = binding.etKecamatan.text.toString().trim()
        val kelKec = if (kelurahan.isNotBlank() && kecamatan.isNotBlank()) {
            "$kelurahan, $kecamatan"
        } else if (kelurahan.isNotBlank()) {
            kelurahan
        } else if (kecamatan.isNotBlank()) {
            kecamatan
        } else null


        val body = ProfilRequest(
            name = name,
            email = email,
            telepon = binding.etTelepon.text.toString().trim().ifBlank { null },
            tempat_lahir = binding.etTempatLahir.text.toString().trim().ifBlank { null },
            tanggal_lahir = binding.etTanggalLahir.text.toString().trim().ifBlank { null }, // ← hasil DatePicker
            jenis_kelamin = when (binding.rgJenisKelamin.checkedRadioButtonId) {
                R.id.rbLaki -> "laki-laki"
                R.id.rbPerempuan -> "perempuan"
                else -> null
            },
            golongan_darah = binding.etGolonganDarah.text.toString().trim().ifBlank { null },
            alamat = binding.etAlamat.text.toString().trim().ifBlank { null },
            kelurahan = binding.etKelurahan.text.toString().trim().ifBlank { null },
            kecamatan = binding.etKecamatan.text.toString().trim().ifBlank { null },
            provinsi = binding.etProvinsi.text.toString().trim().ifBlank { null },
            kota_kab = binding.etKotaKab.text.toString().trim().ifBlank { null },
            password = binding.etPassword.text.toString().ifBlank { null },
            password_confirmation = binding.etPasswordConfirm.text.toString().ifBlank { null })

        // validasi konfirmasi password jika diisi
        if (!body.password.isNullOrBlank() || !body.password_confirmation.isNullOrBlank()) {
            if (body.password != body.password_confirmation) {
                Toast.makeText(requireContext(), "Konfirmasi password tidak sama", Toast.LENGTH_SHORT).show()
                return
            }
        }

        showLoading(true)
        ApiClient.apiService.updateProfile("Bearer $token", userId, body)
            .enqueue(object : Callback<ProfilResponse> {
                override fun onResponse(call: Call<ProfilResponse>, response: Response<ProfilResponse>) {
                    showLoading(false)

                    // 🔍 Tambahkan ini untuk debug
                    val body = response.body()
                    val errorBody = response.errorBody()?.string()
                    android.util.Log.e("UpdateProfil", "Response: ${response.code()} - ${response.message()}")
                    android.util.Log.e("UpdateProfil", "Body: $body")
                    android.util.Log.e("UpdateProfil", "ErrorBody: $errorBody")

                    if (response.isSuccessful && response.body()?.status == true) {
                        Toast.makeText(requireContext(), "Profil diperbarui", Toast.LENGTH_SHORT).show()
                        findNavController().navigateUp()
                    } else {
                        Toast.makeText(requireContext(), response.body()?.message ?: "Gagal memperbarui", Toast.LENGTH_LONG).show()
                    }
                }
                override fun onFailure(call: Call<ProfilResponse>, t: Throwable) {
                    showLoading(false)
                    Toast.makeText(requireContext(), "Error: ${t.message}", Toast.LENGTH_LONG).show()
                }
            })
    }

    override fun onDestroyView() { super.onDestroyView(); _binding = null }
}
