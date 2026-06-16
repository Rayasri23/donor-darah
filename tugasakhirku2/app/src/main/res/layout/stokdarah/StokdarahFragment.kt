package com.example.skripsiraya.ui.stokdarah

import android.os.Bundle
import android.view.LayoutInflater
import android.view.View
import android.view.ViewGroup
import android.widget.TextView
import androidx.fragment.app.Fragment
import androidx.lifecycle.ViewModelProvider
import com.example.skripsiraya.databinding.FragmentStokdarahBinding

class StokdarahFragment : Fragment() {

    private var _binding: FragmentStokdarahBinding? = null

    // This property is only valid between onCreateView and
    // onDestroyView.
    private val binding get() = _binding!!

    override fun onCreateView(
        inflater: LayoutInflater,
        container: ViewGroup?,
        savedInstanceState: Bundle?
    ): View {
        val stokdarahViewModel =
            ViewModelProvider(this).get(StokdarahViewModel::class.java)

        _binding = FragmentStokdarahBinding.inflate(inflater, container, false)
        val root: View = binding.root

        val textView: TextView = binding.textStokdarah
        stokdarahViewModel.text.observe(viewLifecycleOwner) { text ->
            textView.text = text
        }
        return root
    }

    override fun onDestroyView() {
        super.onDestroyView()
        _binding = null
    }
}
