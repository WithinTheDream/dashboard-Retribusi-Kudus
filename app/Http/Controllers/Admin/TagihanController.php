<?php

namespace App\Http\Controllers\Admin;

use App\Console\Commands\GenerateTagihanBulanan;
use App\Http\Controllers\Controller;
use App\Models\Tagihan;
use App\Models\Tarif;
use App\Models\WajibRetribusi;
use App\Services\AuditLogService;
use App\Services\FcmNotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Validation\Rule;

class TagihanController extends Controller
{
    public function index()
    {
        abort_if(! auth()->user()->hasPermission('tagihan.view'), 403);
        $tagihans = Tagihan::with(['wajibRetribusi.desa', 'wajibRetribusi.jenisRetribusi'])
            ->latest()
            ->paginate(10);

        return view('admin.tagihan.index', compact('tagihans'));
    }

    public function generate(Request $request)
    {
        abort_if(! auth()->user()->hasPermission('tagihan.create'), 403);

        $validated = $request->validate([
            'bulan' => ['nullable', 'integer', 'between:1,12'],
            'tahun' => ['nullable', 'integer', 'between:2020,2099'],
        ]);

        $params = [];
        if (! empty($validated['bulan'])) {
            $params['--month'] = $validated['bulan'];
        }
        if (! empty($validated['tahun'])) {
            $params['--year'] = $validated['tahun'];
        }

        Artisan::call('tagihan:generate', $params);
        $output = trim(Artisan::output());

        AuditLogService::record('generate_bulk', 'tagihan', null, null, [
            'bulan' => $validated['bulan'] ?? now()->month,
            'tahun' => $validated['tahun'] ?? now()->year,
        ]);

        return redirect()->route('admin.tagihan.index')
            ->with('success', 'Proses generate tagihan bulanan selesai. '.$output);
    }

    public function create()
    {
        abort_if(! auth()->user()->hasPermission('tagihan.create'), 403);
        $wajibRetribusis = WajibRetribusi::with([
            'jenisRetribusi.tarifs' => fn ($q) => $q->where('is_aktif', true)->orderByDesc('periode'),
            'desa',
        ])
            ->where('status_aktif', true)
            ->orderBy('nama_lengkap')
            ->get();

        return view('admin.tagihan.create', compact('wajibRetribusis'));
    }

    public function store(Request $request, FcmNotificationService $fcm)
    {
        abort_if(! auth()->user()->hasPermission('tagihan.create'), 403);

        $validated = $request->validate([
            'nomor_tagihan' => [
                'nullable', 'string', 'max:255',
                'unique:tagihans,nomor_tagihan',
            ],
            'wajib_retribusi_id' => ['required', 'exists:wajib_retribusis,id'],
            'bulan' => ['required', 'integer', 'between:1,12'],
            'tahun' => ['required', 'integer', 'min:2020', 'max:2099'],
            'status' => ['required', 'in:belum_bayar,dibatalkan'],
        ]);

        $duplicate = Tagihan::where('wajib_retribusi_id', $validated['wajib_retribusi_id'])
            ->where('bulan', $validated['bulan'])
            ->where('tahun', $validated['tahun'])
            ->exists();

        if ($duplicate) {
            return back()
                ->withErrors(['bulan' => 'Tagihan untuk Wajib Retribusi pada bulan dan tahun tersebut sudah ada.'])
                ->withInput();
        }

        $wr = WajibRetribusi::with('jenisRetribusi')->findOrFail($validated['wajib_retribusi_id']);
        $tarif = Tarif::resolveActiveTarif((int) $wr->jenis_retribusi_id, (int) $validated['tahun']);

        if (! $tarif || $tarif->nominal <= 0) {
            return back()
                ->withErrors(['wajib_retribusi_id' => 'Jenis retribusi wajib retribusi ini belum memiliki tarif aktif untuk periode tahun '.$validated['tahun'].'. Silakan atur master tarif terlebih dahulu.'])
                ->withInput();
        }

        $validated['nominal'] = $tarif->nominal;
        if (empty($validated['nomor_tagihan'])) {
            $validated['nomor_tagihan'] = GenerateTagihanBulanan::formatNomorTagihan(
                (int) $validated['tahun'],
                (int) $validated['bulan'],
                (int) $wr->id
            );
        }

        $tagihan = Tagihan::create($validated);

        AuditLogService::record('create', 'tagihan', $tagihan, null, [
            'nomor_tagihan' => $tagihan->nomor_tagihan,
            'nominal' => $tagihan->nominal,
            'bulan' => $tagihan->bulan,
            'tahun' => $tagihan->tahun,
        ]);

        if ($wr->user_id && $tagihan->status === 'belum_bayar') {
            $fcm->sendToUser(
                $wr->user_id,
                FcmNotificationService::TYPE_TAGIHAN,
                'Tagihan Retribusi Baru',
                "Tagihan {$tagihan->nomor_tagihan} sebesar Rp ".number_format($tagihan->nominal, 0, ',', '.').' telah terbit.',
                ['tagihan_id' => $tagihan->id]
            );
        }

        return redirect()
            ->route('admin.tagihan.index')
            ->with('success', 'Data tagihan berhasil ditambahkan sesuai tarif aktif.');
    }

    public function edit(Tagihan $tagihan)
    {
        abort_if(! auth()->user()->hasPermission('tagihan.update'), 403);
        $wajibRetribusis = WajibRetribusi::with([
            'jenisRetribusi.tarifs' => fn ($q) => $q->where('is_aktif', true)->orderByDesc('periode'),
            'desa',
        ])->get();

        return view('admin.tagihan.edit', compact('tagihan', 'wajibRetribusis'));
    }

    public function update(Request $request, Tagihan $tagihan)
    {
        abort_if(! auth()->user()->hasPermission('tagihan.update'), 403);

        $validated = $request->validate([
            'nomor_tagihan' => [
                'required', 'string', 'max:255',
                Rule::unique('tagihans', 'nomor_tagihan')->ignore($tagihan->id),
            ],
            'wajib_retribusi_id' => ['required', 'exists:wajib_retribusis,id'],
            'bulan' => ['required', 'integer', 'between:1,12'],
            'tahun' => ['required', 'integer', 'min:2020', 'max:2099'],
            'nominal' => ['required', 'numeric', 'min:1'],
            'status' => ['required', 'in:belum_bayar,lunas,dibatalkan'],
        ]);

        $hasValidPayment = $tagihan->pembayarans()->valid()->exists();
        if ($hasValidPayment && $validated['status'] !== 'lunas') {
            return back()
                ->withErrors(['status' => 'Tagihan yang sudah memiliki pembayaran valid tidak dapat diubah statusnya. Batalkan pembayaran terlebih dahulu.'])
                ->withInput();
        }

        $duplicate = Tagihan::where('wajib_retribusi_id', $validated['wajib_retribusi_id'])
            ->where('bulan', $validated['bulan'])
            ->where('tahun', $validated['tahun'])
            ->where('id', '!=', $tagihan->id)
            ->exists();

        if ($duplicate) {
            return back()
                ->withErrors(['bulan' => 'Tagihan untuk Wajib Retribusi pada periode tersebut sudah ada.'])
                ->withInput();
        }

        $oldValues = $tagihan->only(['nomor_tagihan', 'nominal', 'status', 'bulan', 'tahun']);
        $tagihan->update($validated);

        AuditLogService::record('update', 'tagihan', $tagihan, $oldValues, $validated);

        return redirect()
            ->route('admin.tagihan.index')
            ->with('success', 'Data tagihan berhasil diperbarui.');
    }

    public function destroy(Tagihan $tagihan)
    {
        abort_if(! auth()->user()->hasPermission('tagihan.delete'), 403);
        if ($tagihan->pembayarans()->exists() || $tagihan->midtransTransactions()->exists()) {
            return back()->with(
                'error',
                'Tagihan tidak dapat dihapus karena sudah memiliki riwayat pembayaran. Ubah status menjadi dibatalkan jika diperlukan.'
            );
        }

        $oldValues = $tagihan->only(['nomor_tagihan', 'nominal', 'status']);
        $tagihan->delete();

        AuditLogService::record('delete', 'tagihan', $tagihan, $oldValues, null);

        return redirect()
            ->route('admin.tagihan.index')
            ->with('success', 'Data tagihan berhasil dihapus.');
    }
}
