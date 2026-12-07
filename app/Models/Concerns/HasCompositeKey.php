<?php

namespace App\Models\Concerns;

/**
 * Dukungan composite primary key untuk entitas lemah
 * (rincian_rab, telepon_vendor, telepon_sponsor, detail_reimbursement, realisasi_rab).
 *
 * Model pemakai wajib mendefinisikan:
 *   protected array $compositeKeys = ['kolom_1', 'kolom_2'];
 *   public $incrementing = false;
 *   protected $primaryKey = 'kolom_1';
 */
trait HasCompositeKey
{
    /** @return list<string> */
    public function getKeyNames(): array
    {
        return $this->compositeKeys;
    }

    protected function setKeysForSelectQuery($query)
    {
        return $this->terapkanKunciKomposit($query);
    }

    protected function setKeysForSaveQuery($query)
    {
        return $this->terapkanKunciKomposit($query);
    }

    private function terapkanKunciKomposit($query)
    {
        foreach ($this->compositeKeys as $kunci) {
            $query->where($kunci, '=', $this->original[$kunci] ?? $this->getAttribute($kunci));
        }

        return $query;
    }
}
