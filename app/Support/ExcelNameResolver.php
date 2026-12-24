<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

trait ExcelNameResolver
{
    /**
     * Bangun peta lookup user berdasarkan slug, nama export, dan nama asli.
     *
     * @return array{usersBySlug: Collection, usersByExportedName: Collection, usersByName: Collection}
     */
    protected function buildUserLookupMaps(): array
    {
        $users = User::with(['jenis', 'kategorijabatan', 'kategorifungsional', 'unitKerja'])->get();

        return [
            'usersBySlug' => $users->keyBy(fn ($user) => Str::slug((string) $user->slug)),
            'usersByExportedName' => $users->groupBy(function ($user) {
                $namaExport = filled($user->nama_bersih) ? $user->nama_bersih : $user->name;

                return Str::slug(trim((string) $namaExport));
            }),
            'usersByName' => $users->groupBy(fn ($user) => Str::slug(trim((string) $user->name))),
        ];
    }

    protected function resolveUserFromExcelName(
        string $namaExcel,
        Collection $usersBySlug,
        Collection $usersByExportedName,
        Collection $usersByName
    ): ?User {
        $namaExcel = trim($namaExcel);

        if ($namaExcel === '') {
            return null;
        }

        // Bersihkan multiple prefix & gelar umum serta tanda baca
        $cleanName = preg_replace('/^((drg|dr|drs|drh|apt|H|Hj)\b[\.\,\s]*)+/i', '', $namaExcel);
        $cleanName = preg_replace('/[,.\s]+(S\.?Kep|Ns|A\.?Md|AK|M\.?M|Sp\.?\s*[a-zA-Z]+|M\.?Kes|S\.?KM|S\.?Farm|S\.?Tr\.?\s*Kes|Apt|S\.?Sos|S\.?E|S\.?Pd|SH|S\.?H|M\.?Kom)\b.*/i', '', $cleanName);
        $cleanName = preg_replace('/[.,\/]+/', ' ', $cleanName);
        $cleanName = preg_replace('/\b(Muh|Moh|Moch|Muhamad)\b/i', 'Muhammad', $cleanName);
        $cleanName = trim(preg_replace('/\s+/', ' ', $cleanName));

        $key = Str::slug($cleanName);

        if ($key === '') {
            return null;
        }

        if ($usersBySlug->has($key)) {
            return $usersBySlug->get($key);
        }

        $candidates = $usersByExportedName->get($key, collect());
        if ($candidates->count() === 1) {
            return $candidates->first();
        }

        $candidatesByName = $usersByName->get($key, collect());
        if ($candidatesByName->count() === 1) {
            return $candidatesByName->first();
        }

        $exact = $candidates->first(function ($user) use ($namaExcel) {
            $namaExport = filled($user->nama_bersih) ? $user->nama_bersih : $user->name;

            return trim((string) $namaExport) === $namaExcel
                || trim((string) $user->name) === $namaExcel;
        });

        if ($exact) {
            return $exact;
        }

        $allSlugGroups = $usersByExportedName->toBase()->merge($usersByName->toBase());
        $keyWords = explode('-', $key);
        $partialMatches = collect();

        foreach ($allSlugGroups as $exportedSlug => $group) {
            $exportedWords = explode('-', $exportedSlug);

            if (count($keyWords) > count($exportedWords)) {
                continue;
            }

            $isMatch = true;
            for ($i = 0; $i < count($keyWords); $i++) {
                $kw = $keyWords[$i];
                $ew = $exportedWords[$i];

                if ($kw === $ew) {
                    continue;
                }

                $maxDistance = max(1, (int) floor(strlen($kw) / 4));
                $distance = levenshtein($kw, $ew);
                $isLastWord = ($i === count($keyWords) - 1);
                $isPrefix = Str::startsWith($ew, $kw);

                if ($distance <= $maxDistance || ($isLastWord && $isPrefix)) {
                    continue;
                }

                $isMatch = false;
                break;
            }

            if ($isMatch) {
                $partialMatches->push($group->first());
            }
        }

        $uniqueMatches = $partialMatches->unique('id');
        if ($uniqueMatches->count() === 1) {
            return $uniqueMatches->first();
        }

        $bestMatch = null;
        $highestSimilarity = 0;
        $keyString = str_replace('-', ' ', $key);

        foreach ($allSlugGroups as $exportedSlug => $group) {
            $dbString = str_replace('-', ' ', $exportedSlug);
            similar_text($keyString, $dbString, $percent);

            if ($percent >= 70 && $percent > $highestSimilarity) {
                $highestSimilarity = $percent;
                $bestMatch = $group->first();
            }
        }

        return $bestMatch;
    }

    protected function cleanRupiah($value): string
    {
        if (is_numeric($value)) {
            return (string) round((float) $value);
        }

        $digits = preg_replace('/[^\d]/', '', (string) ($value ?? ''));

        return $digits === '' ? '0' : $digits;
    }

    protected function parseNumericCell($value): ?float
    {
        if ($value === null) {
            return null;
        }

        if (is_int($value) || is_float($value)) {
            return (float) $value;
        }

        $str = trim((string) $value);
        if ($str === '' || $str === '-' || preg_match('/^Rp\s*-\s*\*?$/i', $str)) {
            return null;
        }

        if (is_numeric($str)) {
            return (float) $str;
        }

        $cleaned = preg_replace('/[^0-9,.\-]/', '', $str);
        if ($cleaned === '' || $cleaned === '-') {
            return null;
        }

        // Tangani format "Rp9,635,878,799" atau "10.953.656.088"
        if (preg_match('/^\d{1,3}(,\d{3})+(\.\d+)?$/', $cleaned)) {
            $cleaned = str_replace(',', '', $cleaned);
        } elseif (preg_match('/^\d{1,3}(\.\d{3})+(,\d+)?$/', $cleaned)) {
            $cleaned = str_replace(['.', ','], ['', '.'], $cleaned);
        } else {
            $cleaned = str_replace(',', '.', $cleaned);
        }

        return is_numeric($cleaned) ? (float) $cleaned : null;
    }

    protected function parsePercentCell($value, bool $isSmallBudgetRate = false): float
    {
        if ($value === null || $value === '') {
            return 0.0;
        }

        $hasPercentSign = is_string($value) && str_contains($value, '%');
        $num = $this->parseNumericCell($value);

        if ($num === null) {
            return 0.0;
        }

        if ($hasPercentSign) {
            return $num;
        }

        // Excel menyimpan 0.4500% sebagai 0.0045 dan 92.0% sebagai 0.92
        if ($isSmallBudgetRate) {
            return abs($num) < 1.0 ? $num * 100 : $num;
        }

        return abs($num) <= 2.0 ? $num * 100 : $num;
    }
}
