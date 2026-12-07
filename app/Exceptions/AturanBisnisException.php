<?php

namespace App\Exceptions;

use DomainException;

/**
 * Pelanggaran aturan bisnis PRD (AB-xx / AK-xx). Dirender sebagai HTTP 422 (lihat bootstrap/app.php).
 */
class AturanBisnisException extends DomainException
{
    public function __construct(string $pesan, public readonly string $kode = '')
    {
        parent::__construct($pesan);
    }
}
