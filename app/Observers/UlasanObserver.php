<?php

namespace App\Observers;

use App\Models\Ulasan;

class UlasanObserver
{
    /**
     * Hitung ulang profil_advokat.rating_rata setiap kali ulasan disimpan (create / update).
     */
    public function saved(Ulasan $ulasan): void
    {
        if ($ulasan->advokat_id) {
            Ulasan::sinkronkanRatingAdvokat((int) $ulasan->advokat_id);
        }

        if ($ulasan->wasChanged('advokat_id')) {
            $advokatLama = $ulasan->getOriginal('advokat_id');
            if ($advokatLama && (int) $advokatLama !== (int) $ulasan->advokat_id) {
                Ulasan::sinkronkanRatingAdvokat((int) $advokatLama);
            }
        }
    }

    /**
     * Hitung ulang profil_advokat.rating_rata saat ulasan dihapus.
     */
    public function deleted(Ulasan $ulasan): void
    {
        if ($ulasan->advokat_id) {
            Ulasan::sinkronkanRatingAdvokat((int) $ulasan->advokat_id);
        }
    }
}
