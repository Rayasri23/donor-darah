package com.example.tugasakhirku.ui.profil

import android.os.Bundle
import android.view.View
import android.widget.ArrayAdapter
import android.widget.Toast
import androidx.fragment.app.Fragment
import androidx.navigation.fragment.findNavController
import com.example.tugasakhirku.R
import com.example.tugasakhirku.data.Prefs
import com.example.tugasakhirku.databinding.FragmentProfilBinding
import com.example.tugasakhirku.network.ApiClient
import com.example.tugasakhirku.network.ProfilResponse
import com.example.tugasakhirku.network.ProfilData
import retrofit2.Call
import retrofit2.Callback
import retrofit2.Response
import java.text.SimpleDateFormat
import java.util.Locale

class ProfilFragment : Fragment(R.layout.fragment_profil) {

    private var _binding: FragmentProfilBinding? = null
    private val binding get() = _binding!!
    private lateinit var prefs: Prefs

    override fun onViewCreated(view: View, savedInstanceState: Bundle?) {
        super.onViewCreated(view, savedInstanceState)
        _binding = FragmentProfilBinding.bind(view)
        prefs = Prefs(requireContext())

        // Dropdown golongan darah (readonly, hanya untuk tampilan)
        val darah = listOf("A", "B", "AB", "O")
        binding.etGolonganDarah.setAdapter(
            ArrayAdapter(requireContext(), android.R.layout.simple_list_item_1, darah)
        )

        makeReadOnly()
        loadProfile()

        binding.btnEditProfile.setOnClickListener {
            // pastikan id action sesuai di nav_graph.xml (lihat catatan di bawah)
            findNavController().navigate(R.id.action_profilFragment_to_updateProfilFragment)
        }
    }

    private fun makeReadOnly() = with(binding) {
        val fields = listOf(
            etNama, etTempatLahir, /* etTanggalLahir, */ etJenisKelamin,
            etGolonganDarah, etEmail, etTelepon
        )
        fields.forEach { et ->
            et.isFocusable = false
            et.isClickable = false
            et.isLongClickable = false
            et.keyListener = null
        }
        etGolonganDarah.setOnClickListener(null)
    }


    private fun showLoading(show: Boolean) {
        binding.progress.visibility = if (show) View.VISIBLE else View.GONE
        binding.scroll.visibility = if (show) View.INVISIBLE else View.VISIBLE
    }

    private fun loadProfile() {
        val token = prefs.getToken()
        val userId = prefs.getUserId()
        if (token.isNullOrBlank() || userId <= 0) {
            Toast.makeText(requireContext(), "Silakan login ulang.", Toast.LENGTH_LONG).show()
            return
        }

        showLoading(true)
        ApiClient.apiService.getProfile("Bearer $token", userId)
            .enqueue(object : Callback<ProfilResponse> {
                override fun onResponse(call: Call<ProfilResponse>, response: Response<ProfilResponse>) {
                    showLoading(false)
                    val body = response.body()
                    if (response.isSuccessful && body?.status == true && body.data != null) {
                        fillForm(body.data)
                    } else {
                        Toast.makeText(requireContext(), body?.message ?: "Gagal memuat profil", Toast.LENGTH_SHORT).show()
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

        val formattedDate = formatDate(d.tanggal_lahir)
        etTempatLahir.setText("${d.tempat_lahir ?: ""}, $formattedDate")

        etJenisKelamin.setText(d.jenis_kelamin ?: "")
        etGolonganDarah.setText(d.golongan_darah ?: "", false)
        etEmail.setText(d.email)
        etTelepon.setText(d.telepon ?: "")
        etAlamat.setText(d.alamat ?: "")
        etKelurahan.setText(d.kelurahan ?: "")
        etKecamatan.setText(d.kecamatan ?: "")
        etProvinsi.setText(d.provinsi ?: "")
        etKotaKab.setText(d.kota_kab ?: "")
    }

    private fun formatDate(dateStr: String?): String {
        if (dateStr.isNullOrEmpty()) return ""
        return try {
            // Ambil bagian yyyy-MM-dd saja
            val datePart = if (dateStr.contains("T")) dateStr.split("T")[0] else dateStr
            val inputFormat = SimpleDateFormat("yyyy-MM-dd", Locale.getDefault())
            val date = inputFormat.parse(datePart)
            val outputFormat = SimpleDateFormat("dd MMMM yyyy", Locale("id", "ID"))
            outputFormat.format(date!!)
        } catch (e: Exception) {
            dateStr ?: ""
        }
    }


    override fun onDestroyView() {
        super.onDestroyView()
        _binding = null
    }
}
