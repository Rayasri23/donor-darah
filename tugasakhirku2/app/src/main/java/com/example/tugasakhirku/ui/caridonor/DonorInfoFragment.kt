package com.example.tugasakhirku.ui.caridonor

import android.os.Bundle
import android.view.View
import android.widget.LinearLayout
import androidx.fragment.app.Fragment
import com.example.tugasakhirku.R

class DonorInfoFragment : Fragment(R.layout.fragment_donor_info) {

    private lateinit var expandableContent: LinearLayout
    private var isExpanded = false

    override fun onViewCreated(view: View, savedInstanceState: Bundle?) {
        super.onViewCreated(view, savedInstanceState)

        expandableContent = view.findViewById(R.id.expandable_content)
        val divider = view.findViewById<View>(R.id.view_divider)

        // Set click listener on the divider to expand/collapse the content
        divider.setOnClickListener {
            toggleExpandableContent()
        }
    }

    private fun toggleExpandableContent() {
        isExpanded = !isExpanded
        expandableContent.visibility = if (isExpanded) View.VISIBLE else View.GONE
    }
}
