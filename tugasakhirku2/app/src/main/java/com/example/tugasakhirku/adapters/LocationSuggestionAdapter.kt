package com.example.tugasakhirku.adapters

import android.view.LayoutInflater
import android.view.ViewGroup
import androidx.recyclerview.widget.RecyclerView
import com.example.tugasakhirku.databinding.ItemLocationSuggestionBinding
import com.example.tugasakhirku.models.LocationSuggestion

class LocationSuggestionAdapter(
    private val suggestions: List<LocationSuggestion>,
    private val onSuggestionClick: (LocationSuggestion) -> Unit
) : RecyclerView.Adapter<LocationSuggestionAdapter.ViewHolder>() {

    inner class ViewHolder(val binding: ItemLocationSuggestionBinding) :
        RecyclerView.ViewHolder(binding.root) {
        fun bind(suggestion: LocationSuggestion) {
            binding.tvLocationName.text = suggestion.name
            binding.tvLocationAddress.text = suggestion.address

            // Set click listener
            binding.root.setOnClickListener {
                onSuggestionClick(suggestion)
            }
        }
    }

    override fun onCreateViewHolder(parent: ViewGroup, viewType: Int): ViewHolder {
        val binding = ItemLocationSuggestionBinding.inflate(
            LayoutInflater.from(parent.context),
            parent,
            false
        )
        return ViewHolder(binding)
    }

    override fun getItemCount(): Int = suggestions.size

    override fun onBindViewHolder(holder: ViewHolder, position: Int) {
        holder.bind(suggestions[position])
    }
}


