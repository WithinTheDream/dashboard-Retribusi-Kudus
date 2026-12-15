@extends('layouts.admin')

@section('title', 'Tambah Tagihan - Retribusi Sampah Kudus')
@section('page-title', 'Tambah Tagihan Retribusi')

@section('content')
<div class="page-head">
    <div class="page-head-copy">
        <h1 class="page-title">Tambah Tagihan Baru</h1>
        <p class="page-subtitle">Nominal tagihan terisi otomatis berdasarkan master tarif aktif objek retribusi warga.</p>
    </div>
    <div class="page-actions">
        <a href="{{ route('admin.tagihan.index') }}" class="btn btn-secondary">&larr; Kembali</a>
    </div>
</div>

<div class="ui-card" style="max-inline-size: 820px;">
    <div class="ui-card-head">
        <h2 class="ui-card-title">Form Tambah Tagihan</h2>
    </div>
    <div class="ui-card-body">
        <form action="{{ route('admin.tagihan.store') }}" method="POST">
            @csrf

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
                                    data-kode="{{ $wajib->kode }}"
                                    {{ old('wajib_retribusi_id') == $wajib->id ? 'selected' : '' }}>
                                {{ $wajib->kode }} - {{ $wajib->nama_lengkap }} ({{ $jenisNama }})
                            </option>
                        @endforeach
                    </select>
                    @error('wajib_retribusi_id')<span class="form-error">{{ $message }}</span>@enderror
                    <span id="jenis_info" class="form-hint" style="display: none; color: var(--brand); font-weight: 600;">
                        Kategori Objek: <span id="jenis_nama">-</span>
                    </span>
                </div>

                <div class="form-group">
                    <label class="form-label" for="nomor_tagihan">Nomor Tagihan (Otomatis)</label>
                    <input type="text" name="nomor_tagihan" id="nomor_tagihan" value="{{ old('nomor_tagihan') }}" placeholder="Otomatis jika dikosongkan (INV-YYYYMM-XXXX)" class="form-control">
                    @error('nomor_tagihan')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="bulan">Bulan Tagihan <span class="req">*</span></label>
                    <select name="bulan" id="bulan" required class="form-select">
                        @php
                            $namaBulan = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
                        @endphp
                        @for($b = 1; $b <= 12; $b++)
                            <option value="{{ $b }}" {{ old('bulan', date('n')) == $b ? 'selected' : '' }}>
                                {{ $b }} - {{ $namaBulan[$b] }}
                            </option>
                        @endfor
                    </select>
                    @error('bulan')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="tahun">Tahun Tagihan <span class="req">*</span></label>
                    <input type="number" name="tahun" id="tahun" min="2020" max="2099" value="{{ old('tahun', date('Y')) }}" required class="form-control tabular">
                    @error('tahun')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group">
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <label class="form-label" for="nominal">Nominal Tagihan (Rp) <span class="req">*</span></label>
                        <span class="badge badge-emerald" style="font-size: 10.5px;">Otomatis Master Tarif</span>
                    </div>
                    <input type="number" name="nominal" id="nominal" value="{{ old('nominal') }}" readonly required placeholder="Pilih Wajib Retribusi dahulu" class="form-control tabular" style="background: var(--brand-soft); border-color: var(--brand-border); color: var(--brand-strong); font-weight: 800;">
                    @error('nominal')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="status">Status Pembayaran <span class="req">*</span></label>
                    <select id="status" name="status" required class="form-select">
                        @foreach(['belum_bayar', 'lunas', 'dibatalkan'] as $status)
                            <option value="{{ $status }}" {{ old('status', 'belum_bayar') == $status ? 'selected' : '' }}>
                                {{ ucwords(str_replace('_', ' ', $status)) }}
                            </option>
                        @endforeach
                    </select>
                    @error('status')<span class="form-error">{{ $message }}</span>@enderror
                </div>
            </div>

            <div class="form-actions">
                <a href="{{ route('admin.tagihan.index') }}" class="btn btn-secondary">Batal</a>
                <button type="submit" class="btn btn-primary">Simpan Tagihan</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const wrSelect = document.getElementById('wajib_retribusi_id');
        const nominalInput = document.getElementById('nominal');
        const jenisInfo = document.getElementById('jenis_info');
        const jenisNama = document.getElementById('jenis_nama');

        function updateTarifOtomatis() {
            const selected = wrSelect.options[wrSelect.selectedIndex];
            if (selected && selected.value) {
                const nominal = selected.getAttribute('data-nominal');
                const jenis = selected.getAttribute('data-jenis');

                nominalInput.value = parseInt(nominal || 0);
                jenisNama.innerText = jenis;
                jenisInfo.style.display = 'block';
            } else {
                nominalInput.value = '';
                jenisInfo.style.display = 'none';
            }
        }

        wrSelect.addEventListener('change', updateTarifOtomatis);
        if (wrSelect.value) {
            updateTarifOtomatis();
        }
    });
</script>
@endpush
