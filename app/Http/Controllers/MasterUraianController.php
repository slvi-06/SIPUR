<?php

namespace App\Http\Controllers;

use App\Imports\MasterUraianImport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Facades\Excel;

class MasterUraianController extends Controller
{
    /**
     * Import uraian belanja master dari dokumen SPD (khusus admin).
     *
     * Route: POST /admin/master-uraian/import
     * Name : admin.master-uraian.import
     */
    public function import(Request $request)
    {
        abort_unless(
            Auth::check() &&
            in_array(Auth::user()->role, ['admin', 'super_admin'], true),
            403
        );

        $request->validate(
            [
                'file_uraian' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:20480'],
            ],
            [
                'file_uraian.required' => 'Pilih file SPD (.xlsx, .xls, atau .csv) terlebih dahulu.',
                'file_uraian.mimes'    => 'Format file harus .xlsx, .xls, atau .csv.',
                'file_uraian.max'      => 'Ukuran file maksimal 20 MB.',
            ]
        );

        try {

            $import = new MasterUraianImport();

            Excel::import($import, $request->file('file_uraian'));

            $hasil = $import->getResults();

        } catch (\Throwable $e) {

            Log::error('Import uraian master gagal', [
                'user_id' => Auth::id(),
                'error'   => $e->getMessage(),
            ]);

            return back()->with(
                'error',
                'Import uraian belanja gagal: ' . $e->getMessage()
            );
        }

        if ($hasil['rekening_terbaca'] === 0) {

            return back()
                ->with(
                    'error',
                    'Tidak ada baris rekening belanja yang terbaca. Pastikan baris rekening (kode diawali "5.", mis. 5.1.01.01.001.00078) berada tepat di bawah baris Sub Kegiatannya.'
                )
                ->with('import_uraian_results', $hasil);
        }

        $pesan = sprintf(
            'Uraian belanja master diimpor untuk Tahun %d Semester %s: %d baru, %d diperbarui, %d tidak berubah, %d dihapus (%d Sub Kegiatan).',
            $hasil['tahun'],
            $hasil['semester'],
            $hasil['baru'],
            $hasil['diperbarui'],
            $hasil['tidak_berubah'],
            $hasil['dihapus'],
            $hasil['sub_diproses']
        );

        $adaPeringatan = !empty($hasil['sub_tidak_ditemukan'])
            || !empty($hasil['duplikat'])
            || !empty($hasil['dilewati_tanpa_angka']);

        return back()
            ->with($adaPeringatan ? 'warning' : 'success', $pesan)
            ->with('import_uraian_results', $hasil);
    }
}