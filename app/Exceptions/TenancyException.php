<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Dilempar ketika sebuah aksi melanggar aturan bisnis sewa-menyewa.
 * Pesannya aman untuk ditampilkan langsung ke pengguna.
 */
class TenancyException extends RuntimeException
{
}
