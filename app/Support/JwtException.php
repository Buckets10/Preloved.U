<?php
namespace App\Support;

/** Token tidak bisa dipakai. getMessage() berisi 'invalid' atau 'expired'. */
class JwtException extends \RuntimeException
{
}
