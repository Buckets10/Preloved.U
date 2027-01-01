<?php
namespace App\Http\Middleware;

class PembeliMiddleware extends PeranMiddleware
{
    protected function peran(): string { return 'pembeli'; }
}
