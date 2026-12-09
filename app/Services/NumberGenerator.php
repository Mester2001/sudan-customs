<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/** يولّد أرقاماً تسلسلية سنوية مثل IM-2026-000001 أو RC-2026-000001 */
class NumberGenerator
{
    public static function next(string $table, string $column, string $prefix): string
    {
        $base = $prefix.'-'.now()->year.'-';
        $last = DB::table($table)->where($column, 'like', $base.'%')->orderByDesc($column)->value($column);
        $seq = $last ? ((int) substr($last, strlen($base))) + 1 : 1;

        return $base.str_pad((string) $seq, 6, '0', STR_PAD_LEFT);
    }
}
