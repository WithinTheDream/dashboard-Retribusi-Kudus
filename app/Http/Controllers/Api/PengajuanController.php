<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DokumenPengajuan;
use App\Models\HistoriPengajuan;
use App\Models\PengajuanWajibRetribusi;
use App\Services\AuditLogService;
use App\Services\WilayahAccessService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PengajuanController extends Controller
{
    public function status(Request $request)
    {
        $user = $request->user();

        $data = PengajuanWajibRetribusi::with(['jenisRetribusi', 'kecamatan', 'desa', 'dokumen', 'histori'])
            ->where('user_id', $user->id)
            ->latest()
            ->get()
            ->map(function (PengajuanWajibRetribusi $pengajuan) {
                $arr = $pengajuan->toArray();
                $arr['dokumen'] = $pengajuan->dokumen->map(fn (DokumenPengajuan $doc) => [
                    'id' => $doc->id,
                    'jenis_dokumen' => $doc->jenis_dokumen,
                    'preview_url' => url("/api/mobile/warga/pengajuan/dokumen/{$doc->id}"),
                ])->values();

                return $arr;
            });

        return response()->json([
            'success' => true,
            'data' => $data,
        ], 200);
    }

    public function store(Request $request)
    {
        $user = $request->user();

        // Terima latitude/longitude standar, atau fallback kompatibel dari koordinat / lat+lokasi_long
        if ($request->filled('koordinat') && (! $request->filled('latitude') || ! $request->filled('longitude'))) {
            $parts = preg_split('/[,\s]+/', trim((string) $request->input('koordinat')));
            if (count($parts) >= 2) {
                $request->merge([
                    'latitude' => $parts[0],
                    'longitude' => $parts[1],
                ]);
            }
        }

        if (! $request->filled('latitude') && $request->filled('lat')) {
            $request->merge(['latitude' => $request->input('lat')]);
        }
        if (! $request->filled('longitude') && $request->filled('lokasi_long')) {
            $request->merge(['longitude' => $request->input('lokasi_long')]);
        }

        $validator = Validator::make($request->all(), [
            'jenis_retribusi_id' => ['required', 'exists:jenis_retribusis,id'],
            'nik' => ['required', 'digits:16'],
            'nama_lengkap' => ['required', 'string', 'max:255'],
            'nama_usaha' => ['nullable', 'string', 'max:255'],
            'kecamatan_id' => ['required', 'exists:kecamatans,id'],
            'desa_id' => [
                'required',
                Rule::exists('desas', 'id')->where('kec_id', $request->input('kecamatan_id')),
            ],
            'alamat' => ['required', 'string', 'max:1000'],
            'rt' => ['required', 'string', 'max:3', 'regex:/^[0-9]+$/'],
            'rw' => ['required', 'string', 'max:3', 'regex:/^[0-9]+$/'],
            'no_hp' => ['required', 'string', 'min:10', 'max:20', 'regex:/^[0-9+\-\s]+$/'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'dokumen' => ['required', 'array', 'min:1'],
            'dokumen.*' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ], [
            'nik.digits' => 'NIK harus terdiri dari 16 digit angka.',
            'desa_id.exists' => 'Desa yang dipilih tidak sesuai dengan Kecamatan.',
            'rt.regex' => 'RT hanya boleh berisi angka.',
            'rw.regex' => 'RW hanya boleh berisi angka.',
            'dokumen.required' => 'Dokumen KTP wajib diunggah.',
            'dokumen.*.mimes' => 'Dokumen harus berformat JPG, JPEG, PNG, atau PDF.',
            'dokumen.*.max' => 'Ukuran dokumen maksimal 5 MB.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $validated = $validator->validated();

        try {
            $result = DB::transaction(function () use ($request, $user, $validated) {
                $existing = PengajuanWajibRetribusi::where('user_id', $user->id)
                    ->whereIn('status_pengajuan', ['menunggu', 'perbaikan', 'survey'])
                    ->lockForUpdate()
                    ->first();

                if ($existing) {
                    return ['conflict' => true];
                }

                $nomorPengajuan = 'REG-'.date('Ymd').'-'.strtoupper(Str::random(6));

                $pengajuan = PengajuanWajibRetribusi::create([
                    'nomor_pengajuan' => $nomorPengajuan,
                    'user_id' => $user->id,
                    'jenis_retribusi_id' => $validated['jenis_retribusi_id'],
                    'nik' => $validated['nik'],
                    'nama_lengkap' => trim($validated['nama_lengkap']),
                    'nama_usaha' => ! empty($validated['nama_usaha']) ? trim($validated['nama_usaha']) : null,
                    'kecamatan_id' => $validated['kecamatan_id'],
                    'desa_id' => $validated['desa_id'],
                    'alamat' => trim($validated['alamat']),
                    'rt' => WilayahAccessService::normalizeRw($validated['rt']),
                    'rw' => WilayahAccessService::normalizeRw($validated['rw']),
                    'latitude' => (float) $validated['latitude'],
                    'longitude' => (float) $validated['longitude'],
                    'no_hp' => preg_replace('/\s+/', '', $validated['no_hp']),
                    'status_pengajuan' => 'menunggu',
                ]);

                // Simpan dokumen identitas ke private storage ('local' disk)
                foreach ($request->file('dokumen', []) as $jenis => $file) {
                    $cleanJenis = strtoupper(preg_replace('/[^A-Za-z0-9_\-]/', '', (string) $jenis) ?: 'KTP');
                    $extension = strtolower($file->getClientOriginalExtension() ?: 'jpg');
                    $filename = 'doc_'.$pengajuan->id.'_'.Str::uuid().'.'.$extension;
                    $storedPath = $file->storeAs('private_dokumen_pengajuan', $filename, 'local');

                    DokumenPengajuan::create([
                        'pengajuan_id' => $pengajuan->id,
                        'jenis_dokumen' => substr($cleanJenis, 0, 50),
                        'file_path' => $storedPath,
                    ]);
                }

                HistoriPengajuan::create([
                    'pengajuan_id' => $pengajuan->id,
                    'status' => 'menunggu',
                    'catatan' => 'Pengajuan diajukan oleh warga melalui aplikasi mobile.',
                    'user_id' => $user->id,
                ]);

                return ['pengajuan' => $pengajuan->load(['dokumen', 'jenisRetribusi', 'kecamatan', 'desa'])];
            });

            if (! empty($result['conflict'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda masih memiliki pengajuan aktif yang sedang diproses.',
                ], 400);
            }

            return response()->json([
                'success' => true,
                'message' => 'Pengajuan berhasil dikirim dan sedang menunggu verifikasi admin.',
                'data' => $result['pengajuan'],
            ], 201);
        } catch (\Throwable $e) {
            $payload = [
                'success' => false,
                'message' => 'Terjadi kesalahan saat memproses pengajuan.',
            ];
            if (config('app.debug')) {
                $payload['error'] = $e->getMessage();
            }

            return response()->json($payload, 500);
        }
    }

    public function perbaiki(Request $request, PengajuanWajibRetribusi $pengajuan)
    {
        $user = $request->user();

        if ((int) $pengajuan->user_id !== (int) $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki izin untuk memperbaiki pengajuan ini.',
            ], 403);
        }

        if (! in_array($pengajuan->status_pengajuan, ['perbaikan', 'ditolak'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'Hanya pengajuan berstatus perbaikan atau ditolak yang dapat diajukan ulang.',
            ], 422);
        }

        if ($request->filled('koordinat') && (! $request->filled('latitude') || ! $request->filled('longitude'))) {
            $parts = preg_split('/[,\s]+/', trim((string) $request->input('koordinat')));
            if (count($parts) >= 2) {
                $request->merge([
                    'latitude' => $parts[0],
                    'longitude' => $parts[1],
                ]);
            }
        }
        if (! $request->filled('latitude') && $request->filled('lat')) {
            $request->merge(['latitude' => $request->input('lat')]);
        }
        if (! $request->filled('longitude') && $request->filled('lokasi_long')) {
            $request->merge(['longitude' => $request->input('lokasi_long')]);
        }

        $validator = Validator::make($request->all(), [
            'jenis_retribusi_id' => ['required', 'exists:jenis_retribusis,id'],
            'nik' => ['required', 'digits:16'],
            'nama_lengkap' => ['required', 'string', 'max:255'],
            'nama_usaha' => ['nullable', 'string', 'max:255'],
            'kecamatan_id' => ['required', 'exists:kecamatans,id'],
            'desa_id' => [
                'required',
                Rule::exists('desas', 'id')->where('kec_id', $request->input('kecamatan_id')),
            ],
            'alamat' => ['required', 'string', 'max:1000'],
            'rt' => ['required', 'string', 'max:3', 'regex:/^[0-9]+$/'],
            'rw' => ['required', 'string', 'max:3', 'regex:/^[0-9]+$/'],
            'no_hp' => ['required', 'string', 'min:10', 'max:20', 'regex:/^[0-9+\-\s]+$/'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'dokumen' => ['nullable', 'array'],
            'dokumen.*' => ['file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ], [
            'nik.digits' => 'NIK harus terdiri dari 16 digit angka.',
            'desa_id.exists' => 'Desa yang dipilih tidak sesuai dengan Kecamatan.',
            'rt.regex' => 'RT hanya boleh berisi angka.',
            'rw.regex' => 'RW hanya boleh berisi angka.',
            'dokumen.*.mimes' => 'Dokumen harus berformat JPG, JPEG, PNG, atau PDF.',
            'dokumen.*.max' => 'Ukuran dokumen maksimal 5 MB.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi perbaikan gagal.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $hasNewFiles = ! empty($request->file('dokumen', []));
        if (! $hasNewFiles && ! $pengajuan->dokumen()->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Dokumen KTP wajib diunggah.',
                'errors' => ['dokumen' => ['Dokumen KTP wajib diunggah.']],
            ], 422);
        }

        $validated = $validator->validated();
        $oldStatus = $pengajuan->status_pengajuan;
        $filesToDeleteAfterCommit = [];

        $updated = DB::transaction(function () use ($request, $user, $pengajuan, $validated, $oldStatus, &$filesToDeleteAfterCommit) {
            $pengajuan->update([
                'jenis_retribusi_id' => $validated['jenis_retribusi_id'],
                'nik' => $validated['nik'],
                'nama_lengkap' => trim($validated['nama_lengkap']),
                'nama_usaha' => ! empty($validated['nama_usaha']) ? trim($validated['nama_usaha']) : null,
                'kecamatan_id' => $validated['kecamatan_id'],
                'desa_id' => $validated['desa_id'],
                'alamat' => trim($validated['alamat']),
                'rt' => WilayahAccessService::normalizeRw($validated['rt']),
                'rw' => WilayahAccessService::normalizeRw($validated['rw']),
                'latitude' => (float) $validated['latitude'],
                'longitude' => (float) $validated['longitude'],
                'no_hp' => preg_replace('/\s+/', '', $validated['no_hp']),
                'status_pengajuan' => 'menunggu',
                'catatan_admin' => null,
            ]);

            foreach ($request->file('dokumen', []) as $jenis => $file) {
                $cleanJenis = substr(strtoupper(preg_replace('/[^A-Za-z0-9_\-]/', '', (string) $jenis) ?: 'KTP'), 0, 50);
                $extension = strtolower($file->getClientOriginalExtension() ?: 'jpg');
                $filename = 'doc_'.$pengajuan->id.'_'.Str::uuid().'.'.$extension;
                $storedPath = $file->storeAs('private_dokumen_pengajuan', $filename, 'local');

                $existingDoc = DokumenPengajuan::where('pengajuan_id', $pengajuan->id)
                    ->where('jenis_dokumen', $cleanJenis)
                    ->first();

                if ($existingDoc) {
                    if ($existingDoc->file_path) {
                        $filesToDeleteAfterCommit[] = $existingDoc->file_path;
                    }
                    $existingDoc->update(['file_path' => $storedPath]);
                } else {
                    DokumenPengajuan::create([
                        'pengajuan_id' => $pengajuan->id,
                        'jenis_dokumen' => $cleanJenis,
                        'file_path' => $storedPath,
                    ]);
                }
            }

            HistoriPengajuan::create([
                'pengajuan_id' => $pengajuan->id,
                'status' => 'menunggu',
                'catatan' => "Pengajuan diperbaiki dan diajukan ulang oleh warga (status sebelumnya: {$oldStatus}).",
                'user_id' => $user->id,
            ]);

            AuditLogService::record('resubmit', 'pengajuan', $pengajuan, [
                'status_pengajuan' => $oldStatus,
            ], [
                'status_pengajuan' => 'menunggu',
                'dokumen_replaced' => count($filesToDeleteAfterCommit) > 0,
            ], $user->id);

            return $pengajuan->fresh(['dokumen', 'jenisRetribusi', 'kecamatan', 'desa', 'histori']);
        });

        foreach ($filesToDeleteAfterCommit as $oldPath) {
            if (Storage::disk('local')->exists($oldPath)) {
                Storage::disk('local')->delete($oldPath);
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Perbaikan pengajuan berhasil dikirim ulang dan sedang menunggu verifikasi admin.',
            'data' => $updated,
        ], 200);
    }

    public function previewDokumen(Request $request, DokumenPengajuan $dokumen)
    {
        $dokumen->load('pengajuan');

        if (! $dokumen->pengajuan || (int) $dokumen->pengajuan->user_id !== (int) $request->user()->id) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki izin untuk mengakses dokumen ini.',
            ], 403);
        }

        if (! Storage::disk('local')->exists($dokumen->file_path)) {
            return response()->json([
                'success' => false,
                'message' => 'File dokumen tidak ditemukan.',
            ], 404);
        }

        return Storage::disk('local')->response($dokumen->file_path);
    }
}
