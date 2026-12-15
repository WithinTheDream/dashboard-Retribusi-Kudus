<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PengajuanWajibRetribusi;
use App\Models\DokumenPengajuan;
use App\Models\HistoriPengajuan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class PengajuanController extends Controller
{
    // 1. Menampilkan daftar pengajuan (untuk Admin atau riwayat Warga)
    public function index(Request $request)
    {
        $query = PengajuanWajibRetribusi::with(['jenisRetribusi', 'kecamatan', 'desa', 'dokumen']);

        $userId = $request->user()?->id ?? $request->user_id;
        if ($userId) {
            $query->where('user_id', $userId);
        }

        $data = $query->latest()->get();

        return response()->json([
            'success' => true,
            'message' => 'List data pengajuan retribusi',
            'data' => $data
        ], 200);
    }

    // 2. Status pengajuan warga (endpoint khusus warga)
    public function status(Request $request)
    {
        $userId = $request->user()?->id ?? $request->user_id;

        if (!$userId) {
            return response()->json([
                'success' => false,
                'message' => 'User tidak terautentikasi'
            ], 401);
        }

        $data = PengajuanWajibRetribusi::with(['jenisRetribusi', 'kecamatan', 'desa', 'dokumen'])
            ->where('user_id', $userId)
            ->latest()
            ->get();

        return response()->json([
            'success' => true,
            'data' => $data
        ], 200);
    }

    // 3. Menyimpan pengajuan baru dari warga
    public function store(Request $request)
    {
        $userId = $request->user()?->id ?? $request->user_id;

        if (!$userId) {
            return response()->json([
                'success' => false,
                'message' => 'User tidak terautentikasi'
            ], 401);
        }

        if ($request->filled('koordinat') && (!$request->filled('lat') || !$request->filled('lokasi_long'))) {
            $parts = preg_split('/[,\s]+/', trim($request->input('koordinat')));
            if (count($parts) >= 2) {
                $request->merge([
                    'lat' => $parts[0],
                    'lokasi_long' => $parts[1],
                ]);
            }
        }

        $validator = Validator::make($request->all(), [
            'jenis_retribusi_id' => 'required|exists:jenis_retribusis,id',
            'nik' => 'required|string|size:16',
            'nama_lengkap' => 'required|string|max:255',
            'nama_usaha' => 'nullable|string|max:255',
            'npwp' => 'nullable|string|max:50',
            'nib' => 'nullable|string|max:50',
            'kecamatan_id' => 'required|exists:kecamatans,id',
            'desa_id' => 'required|exists:desas,id',
            'alamat' => 'required|string',
            'rt' => 'required|string|max:3',
            'rw' => 'required|string|max:3',
            'no_hp' => 'required|string|max:20',
            'lat' => 'required|numeric',
            'lokasi_long' => 'required|numeric',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors' => $validator->errors()
            ], 422);
        }

        // Cek apakah masih ada pengajuan aktif
        $existing = PengajuanWajibRetribusi::where('user_id', $userId)
            ->whereIn('status_pengajuan', ['menunggu', 'perbaikan', 'survey'])
            ->first();

        if ($existing) {
            return response()->json([
                'success' => false,
                'message' => 'Anda masih memiliki pengajuan aktif yang sedang diproses.'
            ], 400);
        }

        DB::beginTransaction();
        try {
            $tanggal = date('Ymd');
            $count = PengajuanWajibRetribusi::whereDate('created_at', today())->count() + 1;
            $nomorPengajuan = 'REG-' . $tanggal . '-' . str_pad($count, 4, '0', STR_PAD_LEFT);

            $pengajuan = PengajuanWajibRetribusi::create([
                'nomor_pengajuan' => $nomorPengajuan,
                'user_id' => $userId,
                'jenis_retribusi_id' => $request->jenis_retribusi_id,
                'nik' => $request->nik,
                'nama_lengkap' => $request->nama_lengkap,
                'nama_usaha' => $request->nama_usaha ?: null,
                'npwp' => $request->npwp ?: null,
                'nib' => $request->nib ?: null,
                'kecamatan_id' => $request->kecamatan_id,
                'desa_id' => $request->desa_id,
                'alamat' => $request->alamat,
                'rt' => $request->rt,
                'rw' => $request->rw,
                'lokasi_long' => $request->lokasi_long,
                'lat' => $request->lat,
                'no_hp' => $request->no_hp,
                'status_pengajuan' => 'menunggu',
            ]);

            // Handle Upload Dokumen jika ada (KTP, NIB, dll) ke disk public agar dapat diakses admin
            if ($request->hasFile('dokumen')) {
                foreach ($request->file('dokumen') as $jenis => $file) {
                    $path = $file->store('dokumen_pengajuan', 'public');
                    $url = 'storage/' . $path;

                    DokumenPengajuan::create([
                        'pengajuan_id' => $pengajuan->id,
                        'jenis_dokumen' => $jenis, // Misal: KTP / NIB
                        'file_path' => $url,
                    ]);
                }
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Pengajuan berhasil dikirim dan sedang menunggu verifikasi admin.',
                'data' => $pengajuan->load('dokumen')
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan pada server',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    // 4. Perbaikan & pengajuan ulang oleh warga (saat status 'perbaikan' atau 'ditolak')
    public function update(Request $request, $id)
    {
        $userId = $request->user()?->id;
        if (!$userId) {
            return response()->json([
                'success' => false,
                'message' => 'User tidak terautentikasi',
            ], 401);
        }

        $pengajuan = PengajuanWajibRetribusi::where('id', $id)
            ->where('user_id', $userId)
            ->first();

        if (!$pengajuan) {
            return response()->json([
                'success' => false,
                'message' => 'Data pengajuan tidak ditemukan.',
            ], 404);
        }

        if (!in_array($pengajuan->status_pengajuan, ['perbaikan', 'ditolak'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'Hanya pengajuan berstatus Perbaikan atau Ditolak yang dapat diajukan ulang.',
            ], 400);
        }

        if ($request->filled('koordinat') && (!$request->filled('lat') || !$request->filled('lokasi_long'))) {
            $parts = preg_split('/[,\s]+/', trim($request->input('koordinat')));
            if (count($parts) >= 2) {
                $request->merge([
                    'lat' => $parts[0],
                    'lokasi_long' => $parts[1],
                ]);
            }
        }

        $validator = Validator::make($request->all(), [
            'jenis_retribusi_id' => 'required|exists:jenis_retribusis,id',
            'nik' => 'required|string|size:16',
            'nama_lengkap' => 'required|string|max:255',
            'nama_usaha' => 'nullable|string|max:255',
            'npwp' => 'nullable|string|max:50',
            'nib' => 'nullable|string|max:50',
            'kecamatan_id' => 'required|exists:kecamatans,id',
            'desa_id' => 'required|exists:desas,id',
            'alamat' => 'required|string',
            'rt' => 'required|string|max:3',
            'rw' => 'required|string|max:3',
            'no_hp' => 'required|string|max:20',
            'lat' => 'required|numeric',
            'lokasi_long' => 'required|numeric',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors' => $validator->errors(),
            ], 422);
        }

        DB::beginTransaction();
        try {
            $pengajuan->update([
                'jenis_retribusi_id' => $request->jenis_retribusi_id,
                'nik' => $request->nik,
                'nama_lengkap' => $request->nama_lengkap,
                'nama_usaha' => $request->nama_usaha ?: null,
                'npwp' => $request->npwp ?: null,
                'nib' => $request->nib ?: null,
                'kecamatan_id' => $request->kecamatan_id,
                'desa_id' => $request->desa_id,
                'alamat' => $request->alamat,
                'rt' => $request->rt,
                'rw' => $request->rw,
                'lokasi_long' => $request->lokasi_long,
                'lat' => $request->lat,
                'no_hp' => $request->no_hp,
                'status_pengajuan' => 'menunggu',
            ]);

            if ($request->hasFile('dokumen')) {
                foreach ($request->file('dokumen') as $jenis => $file) {
                    $path = $file->store('dokumen_pengajuan', 'public');
                    $url = 'storage/' . $path;

                    DokumenPengajuan::updateOrCreate(
                        [
                            'pengajuan_id' => $pengajuan->id,
                            'jenis_dokumen' => $jenis,
                        ],
                        [
                            'file_path' => $url,
                        ]
                    );
                }
            }

            HistoriPengajuan::create([
                'pengajuan_id' => $pengajuan->id,
                'status' => 'menunggu',
                'catatan' => 'Berkas diperbaiki dan diajukan ulang oleh warga melalui aplikasi mobile.',
                'user_id' => $userId,
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Perbaikan pengajuan berhasil dikirim ulang dan sedang menunggu verifikasi admin.',
                'data' => $pengajuan->fresh(['jenisRetribusi', 'kecamatan', 'desa', 'dokumen']),
            ], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan pada server',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
