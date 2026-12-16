<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

class CodeGenerator
{
    /**
     * Generate the next sequential code based on the highest existing numeric suffix in DB.
     */
    public static function next(string $table, string $column, string $prefix, int $pad = 2, int $startFrom = 1): string
    {
        $codes = DB::table($table)->pluck($column);
        $maxNum = $startFrom - 1;

        foreach ($codes as $code) {
            if (is_string($code) && preg_match('/(\d+)$/', trim($code), $m)) {
                $num = (int) $m[1];
                if ($num > $maxNum) {
                    $maxNum = $num;
                }
            }
        }

        $nextNum = $maxNum + 1;
        return $prefix . str_pad((string) $nextNum, $pad, '0', STR_PAD_LEFT);
    }
}
