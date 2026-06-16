package com.example.tugasakhirku.adapters

import android.view.LayoutInflater
import android.view.View
import android.view.ViewGroup
import android.widget.Button
import android.widget.TextView
import androidx.recyclerview.widget.RecyclerView
import com.example.tugasakhirku.R
import com.example.tugasakhirku.models.Event

class EventAdapter(private var events: List<Event>) :
    RecyclerView.Adapter<EventAdapter.EventViewHolder>() {

    // Interface untuk callback ketika tombol rute diklik
    interface OnRouteClickListener {
        fun onRouteClick(event: Event)
    }

    private var routeClickListener: OnRouteClickListener? = null

    fun setOnRouteClickListener(listener: OnRouteClickListener) {
        routeClickListener = listener
    }

    inner class EventViewHolder(itemView: View) : RecyclerView.ViewHolder(itemView) {
        val tvAcara: TextView = itemView.findViewById(R.id.tvAcara)
        val tvPenyelenggara: TextView = itemView.findViewById(R.id.tvPenyelenggara)
        val tvTanggal: TextView = itemView.findViewById(R.id.tvTanggal)
        val tvTempat: TextView = itemView.findViewById(R.id.tvTempat)
        val tvWaktu: TextView = itemView.findViewById(R.id.tvWaktu)
        val buttonOpenMaps: Button = itemView.findViewById(R.id.buttonOpenMaps)
    }

    override fun onCreateViewHolder(parent: ViewGroup, viewType: Int): EventViewHolder {
        val view = LayoutInflater.from(parent.context)
            .inflate(R.layout.item_event, parent, false)
        return EventViewHolder(view)
    }

    override fun onBindViewHolder(holder: EventViewHolder, position: Int) {
        val event = events[position]
        holder.tvAcara.text = event.nama
        holder.tvPenyelenggara.text = event.penyelenggara ?: ""
        holder.tvTanggal.text = event.tanggal
        holder.tvTempat.text = event.lokasi_nama ?: event.lokasi
        holder.tvWaktu.text = event.waktu

        // Set click listener untuk tombol lihat rute
        holder.buttonOpenMaps.setOnClickListener {
            routeClickListener?.onRouteClick(event)
        }
    }

    override fun getItemCount(): Int = events.size

    fun setData(newEvents: List<Event>) {
        events = newEvents
        notifyDataSetChanged()
    }
}
