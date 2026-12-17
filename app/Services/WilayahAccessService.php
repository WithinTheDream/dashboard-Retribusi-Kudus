<?php

namespace App\Services;

use App\Models\PenugasanWilayah;
use App\Models\Tps;
use App\Models\User;
use App\Models\WajibRetribusi;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class WilayahAccessService
{
    public const TIPE_PENAGIHAN = 'penagihan';

    public const TIPE_PENGAMBILAN = 'pengambilan';

    public const TIPE_KEDUANYA = 'keduanya';

    public static function normalizeRw(?string $rw): ?string
    {
        if ($rw === null) {
            return null;
        }

        $trimmed = trim($rw);
        if ($trimmed === '') {
            return null;
        }

        $digits = preg_replace('/\D/', '', $trimmed);
        if ($digits === '' || $digits === null) {
            return str_pad(substr($trimmed, 0, 3), 3, '0', STR_PAD_LEFT);
        }

        return str_pad(ltrim($digits, '0') ?: '0', 3, '0', STR_PAD_LEFT);
    }

    public static function getAssignments(User $petugas, string $tipe): Collection
    {
        $allowedTypes = match ($tipe) {
            self::TIPE_PENAGIHAN => [self::TIPE_PENAGIHAN, self::TIPE_KEDUANYA],
            self::TIPE_PENGAMBILAN => [self::TIPE_PENGAMBILAN, self::TIPE_KEDUANYA],
            default => [self::TIPE_PENAGIHAN, self::TIPE_PENGAMBILAN, self::TIPE_KEDUANYA],
        };

        return PenugasanWilayah::with(['kecamatan', 'desa'])
            ->where('user_id', $petugas->id)
            ->whereIn('tipe_penugasan', $allowedTypes)
            ->get();
    }

    public static function applyToWajibRetribusiQuery(Builder $query, Collection $assignments): Builder
    {
        return $query->where(function (Builder $outer) use ($assignments) {
            foreach ($assignments as $assignment) {
                $outer->orWhere(function (Builder $sub) use ($assignment) {
                    $sub->where('kecamatan_id', $assignment->kecamatan_id);

                    if (! empty($assignment->desa_id)) {
                        $sub->where('desa_id', $assignment->desa_id);
                    }

                    $normalizedRw = self::normalizeRw($assignment->rw);
                    if ($normalizedRw !== null) {
                        $unpadded = ltrim($normalizedRw, '0') ?: '0';
                        $sub->whereIn('rw', array_values(array_unique([
                            $normalizedRw,
                            str_pad($unpadded, 2, '0', STR_PAD_LEFT),
                            $unpadded,
                        ])));
                    }
                });
            }
        });
    }

    public static function applyToTpsQuery(Builder $query, Collection $assignments): Builder
    {
        return $query->where(function (Builder $outer) use ($assignments) {
            foreach ($assignments as $assignment) {
                $outer->orWhere(function (Builder $sub) use ($assignment) {
                    $sub->where('kecamatan_id', $assignment->kecamatan_id);

                    if (! empty($assignment->desa_id)) {
                        $sub->where('desa_id', $assignment->desa_id);
                    }
                });
            }
        });
    }

    public static function canAccessWajibRetribusi(User $petugas, WajibRetribusi $wr, string $tipe): bool
    {
        $assignments = self::getAssignments($petugas, $tipe);
        if ($assignments->isEmpty()) {
            return false;
        }

        $wrRw = self::normalizeRw($wr->rw);

        foreach ($assignments as $assignment) {
            if ((int) $assignment->kecamatan_id !== (int) $wr->kecamatan_id) {
                continue;
            }

            if (! empty($assignment->desa_id) && (int) $assignment->desa_id !== (int) $wr->desa_id) {
                continue;
            }

            $assignRw = self::normalizeRw($assignment->rw);
            if ($assignRw !== null && $assignRw !== $wrRw) {
                continue;
            }

            return true;
        }

        return false;
    }

    public static function canAccessTps(User $petugas, Tps $tps): bool
    {
        $assignments = self::getAssignments($petugas, self::TIPE_PENGAMBILAN);
        if ($assignments->isEmpty()) {
            return false;
        }

        foreach ($assignments as $assignment) {
            if ((int) $assignment->kecamatan_id !== (int) $tps->kecamatan_id) {
                continue;
            }

            if (! empty($assignment->desa_id) && (int) $assignment->desa_id !== (int) $tps->desa_id) {
                continue;
            }

            return true;
        }

        return false;
    }
}
