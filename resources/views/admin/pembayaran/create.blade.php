@extends('layouts.admin')

@section('title', 'Tambah Pembayaran - Retribusi Sampah Kudus')
@section('page-title', 'Tambah Pembayaran Retribusi')

@section('content')
<div class="page-head">
    <div class="page-head-copy">
        <h1 class="page-title">Catat Pembayaran Baru</h1>
        <p class="page-subtitle">Input pelunasan tagihan retribusi secara manual dan sinkronkan status tagihan.</p>
    </div>
    <div class="page-actions">
        <a href="{{ route('admin.pembayaran.index') }}" class="btn btn-secondary">&larr; Kembali</a>
    </div>
</div>

@if ($errors->any())
    <div class="ui-alert ui-alert-error" style="max-inline-size: 820px;">
        <strong>Periksa kembali input Anda:</strong>
        <ul>
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="ui-card" style="max-inline-size: 820px;">
    <div class="ui-card-head">
        <h2 class="ui-card-title">Form Tambah Pembayaran</h2>
    </div>
    <div class="ui-card-body">
        <form action="{{ route('admin.pembayaran.store') }}" method="POST">
            @csrf

            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label" for="nomor_pembayaran">Nomor Pembayaran <span class="req">*</span></label>
                    <input type="text" id="nomor_pembayaran" name="nomor_pembayaran" value="{{ old('nomor_pembayaran', 'BYR-' . date('YmdHis')) }}" required class="form-control tabular">
                </div>

                <div class="form-group">
                    <label class="form-label" for="nominal_bayar">Nominal Bayar (Rp) <span class="req">*</span></label>
                    <input type="number" id="nominal_bayar" name="nominal_bayar" value="{{ old('nominal_bayar') }}" required placeholder="Contoh: 50000" class="form-control tabular" style="font-weight: 800; color: var(--brand-strong);">
                </div>

                <div class="form-group col-span-full">
                    <label class="form-label" for="tagihan_select">Pilih Tagihan <span class="req">*</span></label>
                    <select name="tagihan_id" id="tagihan_select" required class="form-select">
                        <option value="">-- Pilih Tagihan Belum Lunas --</option>
                        @foreach($tagihans as $tagihan)
                            @php
                                $nominal = $tagihan->total_tagihan ?? $tagihan->nominal_tagihan ?? $tagihan->nominal ?? 0;
                            @endphp
                            <option value="{{ $tagihan->id }}" data-nominal="{{ $nominal }}" {{ old('tagihan_id') == $tagihan->id ? 'selected' : '' }}>
                                {{ $tagihan->nomor_tagihan ?? 'TAG-' . $tagihan->id }} - {{ $tagihan->wajibRetribusi->nama_lengkap ?? 'Warga' }} (Rp {{ number_format($nominal, 0, ',', '.') }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label" for="metode_pembayaran">Metode Pembayaran <span class="req">*</span></label>
                    <select id="metode_pembayaran" name="metode_pembayaran" required class="form-select">
                        <option value="tunai" {{ old('metode_pembayaran') == 'tunai' ? 'selected' : '' }}>Tunai</option>
                        <option value="qris" {{ old('metode_pembayaran') == 'qris' ? 'selected' : '' }}>QRIS</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label" for="waktu_bayar">Waktu Bayar <span class="req">*</span></label>
                    <input type="datetime-local" id="waktu_bayar" name="waktu_bayar" value="{{ old('waktu_bayar', now()->format('Y-m-d\TH:i')) }}" required class="form-control tabular">
                </div>
            </div>

            <div class="form-actions">
                <a href="{{ route('admin.pembayaran.index') }}" class="btn btn-secondary">Batal</a>
                <button type="submit" class="btn btn-primary">Simpan Pembayaran</button>
            </div>
        </form>
    </div>
</div>

<script>
    document.getElementById('tagihan_select').addEventListener('change', function() {
        const selectedOption = this.options[this.selectedIndex];
        const nominal = selectedOption.getAttribute('data-nominal');
        if (nominal) {
            document.getElementById('nominal_bayar').value = nominal;
        }
    });
</script>
@endsection
