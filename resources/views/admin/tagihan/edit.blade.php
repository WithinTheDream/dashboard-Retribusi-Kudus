@extends('layouts.admin')

@section('title', 'Edit Tagihan - Retribusi Sampah Kudus')
@section('page-title', 'Edit Tagihan Retribusi')

@section('content')
<div class="page-head">
    <div class="page-head-copy">
        <h1 class="page-title">Edit Tagihan</h1>
        <p class="page-subtitle">Perbarui periode, nominal, atau status pelunasan tagihan <strong class="tabular">{{ $tagihan->nomor_tagihan }}</strong>.</p>
    </div>
    <div class="page-actions">
        <a href="{{ route('admin.tagihan.index') }}" class="btn btn-secondary">&larr; Kembali</a>
    </div>
</div>

<div class="ui-card" style="max-inline-size: 820px;">
    <div class="ui-card-head">
        <h2 class="ui-card-title">Form Edit Tagihan</h2>
    </div>
    <div class="ui-card-body">
        <form action="{{ route('admin.tagihan.update', $tagihan) }}" method="POST">
            @csrf
            @method('PUT')

            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label" for="wajib_retribusi_id">Wajib Retribusi <span class="req">*</span></label>
                    <select name="wajib_retribusi_id" id="wajib_retribusi_id" required class="form-select">
                        <option value="">-- Pilih Wajib Retribusi --</option>
                        @foreach($wajibRetribusis as $wajib)
                            @php
                                $tarifMaster = $wajib->jenisRetribusi?->tarifs?->first()?->nominal ?? 0;
                                $jenisNama = $wajib->jenisRetribusi?->nama ?? '-';
                            @endphp
                            <option value="{{ $wajib->id }}"
                                    data-nominal="{{ $tarifMaster }}"
                                    data-jenis="{{ $jenisNama }}"
                                    {{ old('wajib_retribusi_id', $tagihan->wajib_retribusi_id) == $wajib->id ? 'selected' : '' }}>
                                {{ $wajib->kode }} - {{ $wajib->nama_lengkap }} ({{ $jenisNama }})
                            </option>
                        @endforeach
                    </select>
                    @error('wajib_retribusi_id')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="nomor_tagihan">Nomor Tagihan <span class="req">*</span></label>
                    <input type="text" id="nomor_tagihan" name="nomor_tagihan" value="{{ old('nomor_tagihan', $tagihan->nomor_tagihan) }}" required class="form-control tabular">
                    @error('nomor_tagihan')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="bulan">Bulan <span class="req">*</span></label>
                    <select id="bulan" name="bulan" required class="form-select">
                        @php
                            $namaBulan = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
                        @endphp
                        @for($b = 1; $b <= 12; $b++)
                            <option value="{{ $b }}" {{ old('bulan', $tagihan->bulan) == $b ? 'selected' : '' }}>
                                {{ $b }} - {{ $namaBulan[$b] }}
                            </option>
                        @endfor
                    </select>
                    @error('bulan')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="tahun">Tahun <span class="req">*</span></label>
                    <input type="number" id="tahun" name="tahun" min="2020" max="2099" value="{{ old('tahun', $tagihan->tahun) }}" required class="form-control tabular">
                    @error('tahun')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="nominal">Nominal Tagihan (Rp) <span class="req">*</span></label>
                    <input type="number" name="nominal" id="nominal" value="{{ old('nominal', (int)$tagihan->nominal) }}" required class="form-control tabular" style="font-weight: 800; color: var(--brand-strong);">
                    @error('nominal')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="status">Status <span class="req">*</span></label>
                    <select id="status" name="status" required class="form-select">
                        @foreach(['belum_bayar', 'lunas', 'dibatalkan'] as $status)
                            <option value="{{ $status }}" {{ old('status', $tagihan->status) == $status ? 'selected' : '' }}>
                                {{ ucwords(str_replace('_', ' ', $status)) }}
                            </option>
                        @endforeach
                    </select>
                    @error('status')<span class="form-error">{{ $message }}</span>@enderror
                </div>
            </div>

            <div class="form-actions">
                <a href="{{ route('admin.tagihan.index') }}" class="btn btn-secondary">Batal</a>
                <button type="submit" class="btn btn-primary">Update Tagihan</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.getElementById('wajib_retribusi_id').addEventListener('change', function() {
        const selected = this.options[this.selectedIndex];
        if (selected && selected.value) {
            const nominal = selected.getAttribute('data-nominal');
            if (nominal) {
                document.getElementById('nominal').value = parseInt(nominal);
            }
        }
    });
</script>
@endpush
