<?php

namespace App\Services;

class IndonesianDate {
    public static function words(int $n): string {
        $s = ['', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas'];
        if ($n < 12) {
            return $s[$n];
        }
        if ($n < 20) {
            return self::words($n - 10) . ' belas';
        }
        if ($n < 100) {
            return self::words(intdiv($n, 10)) . ' puluh ' . self::words($n % 10);
        }
        if ($n < 200) {
            return 'seratus ' . self::words($n - 100);
        }
        if ($n < 1000) {
            return self::words(intdiv($n, 100)) . ' ratus ' . self::words($n % 100);
        }
        if ($n < 2000) {
            return 'seribu ' . self::words($n - 1000);
        }

        return self::words(intdiv($n, 1000)) . ' ribu ' . self::words($n % 1000);
    }

    public static function full($d): string {
        return $d->locale('id')->translatedFormat('l') .
            ' tanggal ' .
            ucwords(trim(self::words($d->day))) .
            ' bulan ' .
            $d->locale('id')->translatedFormat('F') .
            ' tahun ' .
            ucwords(trim(self::words($d->year)));
    }
}
