<?php
namespace App\Http\Middleware;

class PenjualMiddleware extends PeranMiddleware
{
    protected function peran(): string { return 'penjual'; }
}
