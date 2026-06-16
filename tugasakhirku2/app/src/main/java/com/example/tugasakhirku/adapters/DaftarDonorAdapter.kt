package com.example.tugasakhirku.adapters

import android.view.LayoutInflater
import android.view.ViewGroup
import androidx.recyclerview.widget.RecyclerView
import com.example.tugasakhirku.databinding.ItemDaftardonorBinding
import com.example.tugasakhirku.models.DonorModel

class DaftarDonorAdapter(
    private val donors: List<DonorModel>,
    private val onClick: (DonorModel) -> Unit
) : RecyclerView.Adapter<DaftarDonorAdapter.ViewHolder>() {

    inner class ViewHolder(val binding: ItemDaftardonorBinding) :
        RecyclerView.ViewHolder(binding.root) {
        fun bind(donor: DonorModel) {
            // Nama pendonor
            binding.tvDonorName.text = donor.name ?: "Nama tidak tersedia"

            // Golongan darah - tampilkan jika ada, jika tidak tampilkan "-"
            val bloodType = donor.blood_type?.takeIf { it.isNotEmpty() } ?: "-"
            binding.tvDonorBloodType.text = "Golongan Darah: $bloodType"

            // Lokasi - gabungkan alamat dan kota/kabupaten jika ada
            val location = buildString {
                if (!donor.location.isNullOrEmpty()) {
                    append(donor.location)
                }
                if (!donor.kota_kab.isNullOrEmpty()) {
                    if (isNotEmpty()) append(", ")
                    append(donor.kota_kab)
                }
                if (isEmpty()) {
                    append("-")
                }
            }
            binding.tvDonorLocation.text = location

            // Kontak/Telepon - tampilkan jika ada
            val contact = donor.contact?.takeIf { it.isNotEmpty() } ?: "-"
            binding.tvDonorContact.text = contact

            // Tampilkan jarak jika ada
            binding.tvDonorDistance.visibility = android.view.View.VISIBLE
            if (donor.distance != null) {
                binding.tvDonorDistance.text = String.format("%.1f km", donor.distance)
                binding.tvDonorDistance.setTextColor(android.graphics.Color.parseColor("#ED3237"))
            } else {
                binding.tvDonorDistance.text = "Jarak belum tersedia"
                binding.tvDonorDistance.setTextColor(android.graphics.Color.parseColor("#9E9E9E"))
            }

            binding.root.setOnClickListener { onClick(donor) }
        }
    }

    override fun onCreateViewHolder(parent: ViewGroup, viewType: Int): ViewHolder {
        val binding = ItemDaftardonorBinding.inflate(LayoutInflater.from(parent.context), parent, false)
        return ViewHolder(binding)
    }

    override fun getItemCount() = donors.size

    override fun onBindViewHolder(holder: ViewHolder, position: Int) {
        holder.bind(donors[position])
    }
}
