<?php

namespace App\Services;

class JournalValidationService
{
    /**
     * Rentang nilai mood (id_perasaan) yang diizinkan.
     * Sesuaikan min/max jika jumlah master perasaan berbeda.
     */
    public function isMoodValid(mixed $mood, int $min = 1, int $max = 5): bool
    {
        if (! is_int($mood)) {
            return false;
        }

        return $mood >= $min && $mood <= $max;
    }

    /**
     * Cek isi jurnal tidak boleh kosong atau hanya berisi spasi.
     */
    public function isContentValid(?string $content, int $maxLength = 5000): bool
    {
        if ($content === null) {
            return false;
        }

        $trimmed = trim($content);

        if ($trimmed === '') {
            return false;
        }

        return mb_strlen($trimmed) <= $maxLength;
    }

    /**
     * Cek keseluruhan input jurnal (mood & isi) valid atau tidak.
     */
    public function isValid(mixed $mood, ?string $content, int $minMood = 1, int $maxMood = 5): bool
    {
        return $this->isMoodValid($mood, $minMood, $maxMood)
            && $this->isContentValid($content);
    }
}