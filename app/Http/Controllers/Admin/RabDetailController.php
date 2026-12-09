<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\RabDetail;
use Illuminate\Http\Request;

class RabDetailController extends Controller
{
    public function show(RabDetail $rabDetail)
    {
        $rabDetail->load('rab', 'correctedBy');

        return view('admin.rab-details.show', compact('rabDetail'));
    }

    public function update(Request $request, RabDetail $rabDetail)
    {
        $validated = $request->validate([
            'kode_rekening' => 'nullable|string|max:255',
            'uraian' => 'required|string|max:500',
            'anggaran' => 'required|numeric|min:0',
            'akumulasi_spj_sebelumnya' => 'required|numeric|min:0',
            'jumlah_spj_periode_ini' => 'required|numeric|min:0',
            'correction_note' => 'nullable|string|max:1000',
        ]);

        // sisa_anggaran dihitung ulang otomatis, bukan input manual
        $validated['sisa_anggaran'] = $validated['anggaran']
            - $validated['akumulasi_spj_sebelumnya']
            - $validated['jumlah_spj_periode_ini'];

        $validated['corrected_by'] = auth()->id();
        $validated['corrected_at'] = now();

        $rabDetail->update($validated);

        return redirect()
            ->route('admin.rab-details.show', $rabDetail)
            ->with('success', 'Data RAB detail berhasil diperbarui.');
    }
}