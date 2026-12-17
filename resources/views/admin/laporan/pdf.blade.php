<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Retribusi - {{ $namaBulan[$bulan] ?? $bulan }} {{ $tahun }}</title>
    <style>
        @page { margin: 20px 25px 25px 25px; }
        body { font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif; font-size: 10.5px; color: #1e293b; line-height: 1.4; }
        .kop-header { text-align: center; border-bottom: 2.5px solid #065f46; padding-bottom: 8px; margin-bottom: 14px; }
        .kop-header h4 { font-size: 10.5px; font-weight: 600; margin: 0; text-transform: uppercase; letter-spacing: 0.5px; color: #334155; }
        .kop-header h2 { font-size: 13.5px; font-weight: 800; margin: 2px 0; text-transform: uppercase; letter-spacing: 0.5px; color: #0f172a; }
        .kop-header p { font-size: 9px; margin: 2px 0 0; color: #64748b; }
        .title-doc { text-align: center; margin-bottom: 14px; }
        .title-doc h3 { font-size: 12.5px; font-weight: 700; margin: 0; text-transform: uppercase; text-decoration: underline; color: #0f172a; }
        .title-doc span { font-size: 10px; color: #475569; font-weight: 600; }
        .summary-table { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        .summary-box { padding: 7px 9px; border: 1px solid #cbd5e1; background: #f8fafc; }
        .summary-label { font-size: 8.5px; color: #64748b; text-transform: uppercase; font-weight: 600; }
        .summary-val { font-size: 11.5px; font-weight: 700; color: #0f172a; margin-top: 2px; }
        .data-table { width: 100%; border-collapse: collapse; margin-bottom: 18px; }
        .data-table th { background: #065f46; color: #ffffff; font-size: 9px; font-weight: 700; padding: 6px 7px; text-align: left; text-transform: uppercase; border: 1px solid #065f46; }
        .data-table td { padding: 5px 7px; font-size: 9px; border: 1px solid #cbd5e1; color: #334155; }
        .data-table tr:nth-child(even) { background: #f8fafc; }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .font-bold { font-weight: bold; }
        .footer-meta { font-size: 8.5px; color: #64748b; margin-top: 12px; }
    </style>
</head>
<body>
    <div class="kop-header">
        <h4>Pemerintah Kabupaten Kudus</h4>
        <h2>{{ $instansi['nama'] }}</h2>
        <p>
            {{ $instansi['alamat'] }}
            @if(!empty($instansi['email'])) &bull; Email: {{ $instansi['email'] }} @endif
            @if(!empty($instansi['wa'])) &bull; WA: +{{ $instansi['wa'] }} @endif
        </p>
    </div>

    <div class="title-doc">
        <h3>Laporan Rekapitulasi Tagihan &amp; Pembayaran Retribusi Persampahan</h3>
        <span>Periode: {{ $namaBulan[$bulan] ?? $bulan }} {{ $tahun }}</span>
    </div>

    <table class="summary-table">
        <tr>
            <td style="width: 25%; padding-right: 4px;">
                <div class="summary-box">
                    <div class="summary-label">Tagihan Aktif</div>
                    <div class="summary-val">{{ number_format($rekap['total_tagihan'], 0, ',', '.') }} Tagihan</div>
                </div>
            </td>
            <td style="width: 25%; padding: 0 4px;">
                <div class="summary-box">
                    <div class="summary-label">Tagihan Lunas</div>
                    <div class="summary-val" style="color: #047857;">{{ number_format($rekap['total_tagihan_lunas'], 0, ',', '.') }} Lunas</div>
                </div>
            </td>
            <td style="width: 25%; padding: 0 4px;">
                <div class="summary-box">
                    <div class="summary-label">Total Nominal Tagihan</div>
                    <div class="summary-val">Rp {{ number_format($rekap['total_nominal_tagihan'], 0, ',', '.') }}</div>
                </div>
            </td>
            <td style="width: 25%; padding-left: 4px;">
                <div class="summary-box">
                    <div class="summary-label">Total Realisasi Bayar ({{ $rekap['total_pembayaran'] }})</div>
                    <div class="summary-val" style="color: #065f46;">Rp {{ number_format($rekap['total_nominal_bayar'], 0, ',', '.') }}</div>
                </div>
            </td>
        </tr>
    </table>

    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 5%;" class="text-center">No</th>
                <th style="width: 17%;">No. Pembayaran</th>
                <th style="width: 16%;">No. Tagihan</th>
                <th style="width: 22%;">Wajib Retribusi</th>
                <th style="width: 11%;">Metode</th>
                <th style="width: 14%;" class="text-right">Nominal (Rp)</th>
                <th style="width: 15%;">Waktu Bayar (WIB)</th>
            </tr>
        </thead>
        <tbody>
            @forelse($pembayarans as $index => $item)
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td>{{ $item->nomor_pembayaran }}</td>
                    <td>{{ $item->tagihan?->nomor_tagihan ?? '-' }}</td>
                    <td class="font-bold">{{ $item->tagihan?->wajibRetribusi?->nama_lengkap ?? '-' }}</td>
                    <td>{{ strtoupper($item->metode_pembayaran ?? 'TUNAI') }}</td>
                    <td class="text-right font-bold">{{ number_format($item->nominal_bayar, 0, ',', '.') }}</td>
                    <td>{{ $item->waktu_bayar ? $item->waktu_bayar->copy()->timezone('Asia/Jakarta')->format('d/m/Y H:i') : '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="text-center">Belum ada transaksi pembayaran valid pada periode ini.</td>
                </tr>
            @endforelse
            @if($pembayarans->count() > 0)
                <tr>
                    <td colspan="5" class="text-right font-bold" style="background: #ecfdf5;">TOTAL REALISASI PEMBAYARAN VALID</td>
                    <td class="text-right font-bold" style="background: #ecfdf5; color: #065f46;">Rp {{ number_format($rekap['total_nominal_bayar'], 0, ',', '.') }}</td>
                    <td style="background: #ecfdf5;"></td>
                </tr>
            @endif
        </tbody>
    </table>

    <div class="footer-meta">
        Dicetak pada: {{ now('Asia/Jakarta')->format('d/m/Y H:i') }} WIB &bull; Sumber data: Portal Administrasi Retribusi Sampah Kabupaten Kudus (hanya mencakup tagihan aktif dan pembayaran valid).
    </div>
</body>
</html>
