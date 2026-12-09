@extends('layouts.admin')

@section('content')
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5>Detail RAB — {{ $rabDetail->rab->nama ?? '' }}</h5>

        @if($rabDetail->isCorrected())
            <span class="badge bg-warning text-dark">
                Dikoreksi admin: {{ $rabDetail->correctedBy->name ?? '-' }}
                pada {{ $rabDetail->corrected_at->format('d M Y H:i') }}
            </span>
        @endif
    </div>

    <div class="card-body">
        @if(session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        <form action="{{ route('admin.rab-details.update', $rabDetail) }}" method="POST">
            @csrf
            @method('PUT')

            <div class="mb-3">
                <label>Kode Rekening</label>
                <input type="text" name="kode_rekening" class="form-control"
                       value="{{ old('kode_rekening', $rabDetail->kode_rekening) }}">
            </div>

            <div class="mb-3">
                <label>Uraian</label>
                <textarea name="uraian" class="form-control" required>{{ old('uraian', $rabDetail->uraian) }}</textarea>
            </div>

            <div class="row">
                <div class="col-md-4 mb-3">
                    <label>Anggaran</label>
                    <input type="number" step="0.01" name="anggaran" class="form-control"
                           value="{{ old('anggaran', $rabDetail->anggaran) }}" required>
                </div>
                <div class="col-md-4 mb-3">
                    <label>Akumulasi SPJ Sebelumnya</label>
                    <input type="number" step="0.01" name="akumulasi_spj_sebelumnya" class="form-control"
                           value="{{ old('akumulasi_spj_sebelumnya', $rabDetail->akumulasi_spj_sebelumnya) }}" required>
                </div>
                <div class="col-md-4 mb-3">
                    <label>Jumlah SPJ Periode Ini</label>
                    <input type="number" step="0.01" name="jumlah_spj_periode_ini" class="form-control"
                           value="{{ old('jumlah_spj_periode_ini', $rabDetail->jumlah_spj_periode_ini) }}" required>
                </div>
            </div>

            <div class="mb-3">
                <label>Sisa Anggaran (otomatis)</label>
                <input type="text" class="form-control" value="{{ number_format($rabDetail->sisa_anggaran, 2) }}" disabled>
            </div>

            <div class="mb-3">
                <label>Catatan Koreksi (opsional)</label>
                <textarea name="correction_note" class="form-control" placeholder="Contoh: typo nominal, seharusnya 5.000.000">{{ old('correction_note', $rabDetail->correction_note) }}</textarea>
            </div>

            @error('uraian') <div class="text-danger small">{{ $message }}</div> @enderror
            @error('anggaran') <div class="text-danger small">{{ $message }}</div> @enderror

            <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
        </form>
    </div>
</div>
@endsection