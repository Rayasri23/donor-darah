package com.example.tugasakhirku.ui.caridonor

import android.graphics.Color
import android.view.LayoutInflater
import android.view.View
import android.view.ViewGroup
import android.widget.TextView
import androidx.recyclerview.widget.RecyclerView
import com.example.tugasakhirku.R
import com.example.tugasakhirku.network.DonationRequestItem
import java.text.SimpleDateFormat
import java.util.Locale
import java.util.TimeZone

class PermintaanMasukAdapter(
    private val requestList: List<DonationRequestItem>,
    private val listener: OnItemClickListener
) : RecyclerView.Adapter<PermintaanMasukAdapter.ViewHolder>() {

    interface OnItemClickListener {
        fun onItemClick(request: DonationRequestItem)
    }

    class ViewHolder(itemView: View) : RecyclerView.ViewHolder(itemView) {
        val tvRequesterName: TextView = itemView.findViewById(R.id.tvRequesterName)
        val tvStatus: TextView = itemView.findViewById(R.id.tvStatus)
        val tvLokasi: TextView = itemView.findViewById(R.id.tvLokasi)
        val tvPesan: TextView = itemView.findViewById(R.id.tvPesan)
        val tvWaktu: TextView = itemView.findViewById(R.id.tvWaktu)
    }

    override fun onCreateViewHolder(parent: ViewGroup, viewType: Int): ViewHolder {
        val view = LayoutInflater.from(parent.context)
            .inflate(R.layout.item_permintaan_masuk, parent, false)
        return ViewHolder(view)
    }

    override fun onBindViewHolder(holder: ViewHolder, position: Int) {
        val request = requestList[position]

        // Nama Peminta (Ambil dari relasi requester, fallback ke default)
        val requesterName = request.requester?.data_pengguna?.nama 
            ?: request.requester?.name 
            ?: "Seseorang"
            
        holder.tvRequesterName.text = requesterName
        
        // Lokasi dan Pesan
        holder.tvLokasi.text = request.location ?: "Lokasi tidak diketahui"
        holder.tvPesan.text = if (request.message.isNullOrEmpty()) "Tidak ada pesan" else "\"${request.message}\""

        // Status
        holder.tvStatus.text = request.status.uppercase()
        when (request.status.lowercase()) {
            "pending" -> {
                holder.tvStatus.setBackgroundColor(Color.parseColor("#FF9800")) // Orange
                holder.tvStatus.setTextColor(Color.WHITE)
            }
            "accepted" -> {
                holder.tvStatus.setBackgroundColor(Color.parseColor("#4CAF50")) // Green
                holder.tvStatus.setTextColor(Color.WHITE)
            }
            "rejected" -> {
                holder.tvStatus.setBackgroundColor(Color.parseColor("#F44336")) // Red
                holder.tvStatus.setTextColor(Color.WHITE)
            }
            "completed" -> {
                holder.tvStatus.setBackgroundColor(Color.parseColor("#2196F3")) // Blue
                holder.tvStatus.setTextColor(Color.WHITE)
            }
            else -> {
                holder.tvStatus.setBackgroundColor(Color.parseColor("#9E9E9E")) // Grey
                holder.tvStatus.setTextColor(Color.WHITE)
            }
        }

        // Format waktu (Time Ago)
        holder.tvWaktu.text = formatTimeAgo(request.created_at)

        // Klik Item
        holder.itemView.setOnClickListener {
            listener.onItemClick(request)
        }
    }

    override fun getItemCount(): Int = requestList.size

    private fun formatTimeAgo(dateString: String?): String {
        if (dateString == null) return "Baru saja"
        try {
            val format = SimpleDateFormat("yyyy-MM-dd'T'HH:mm:ss.SSSSSS'Z'", Locale.getDefault())
            format.timeZone = TimeZone.getTimeZone("UTC")
            val past = format.parse(dateString) ?: return "Baru saja"
            
            val now = java.util.Date()
            val seconds = (now.time - past.time) / 1000

            return when {
                seconds < 60 -> "Baru saja"
                seconds < 3600 -> "${seconds / 60} menit yang lalu"
                seconds < 86400 -> "${seconds / 3600} jam yang lalu"
                seconds < 2592000 -> "${seconds / 86400} hari yang lalu"
                else -> {
                    val displayFormat = SimpleDateFormat("dd MMM yyyy", Locale("id", "ID"))
                    displayFormat.format(past)
                }
            }
        } catch (e: Exception) {
            // Fallback to simpler format if microseconds are missing
            try {
                val format = SimpleDateFormat("yyyy-MM-dd'T'HH:mm:ss'Z'", Locale.getDefault())
                format.timeZone = TimeZone.getTimeZone("UTC")
                val past = format.parse(dateString) ?: return ""
                val displayFormat = SimpleDateFormat("dd MMM yyyy", Locale("id", "ID"))
                return displayFormat.format(past)
            } catch (ex: Exception) {
                return ""
            }
        }
    }
}
