package com.example.tugasakhirku.adapters

import android.view.LayoutInflater
import android.view.View
import android.view.ViewGroup
import android.widget.TextView
import androidx.recyclerview.widget.RecyclerView
import com.example.tugasakhirku.R
import com.example.tugasakhirku.models.StokDarah

class StokDarahAdapter : RecyclerView.Adapter<StokDarahAdapter.ViewHolder>() {

    private var items: List<StokDarah> = listOf()

    fun setData(newItems: List<StokDarah>) {
        items = newItems
        notifyDataSetChanged()
    }

    class ViewHolder(view: View) : RecyclerView.ViewHolder(view) {
        val tvGolongan: TextView = view.findViewById(R.id.tvGolongan)
        val tvRhesus: TextView = view.findViewById(R.id.tvRhesus)
        val tvJumlah: TextView = view.findViewById(R.id.tvJumlah)
    }

    override fun onCreateViewHolder(parent: ViewGroup, viewType: Int): ViewHolder {
        val view = LayoutInflater.from(parent.context)
            .inflate(R.layout.item_stok_darah, parent, false)
        return ViewHolder(view)
    }

    override fun onBindViewHolder(holder: ViewHolder, position: Int) {
        val item = items[position]
        holder.tvGolongan.text = item.golongan_darah
        holder.tvRhesus.text = "Rhesus: ${item.rhesus}"
        holder.tvJumlah.text = item.jumlah.toString()
    }

    override fun getItemCount(): Int = items.size
}
