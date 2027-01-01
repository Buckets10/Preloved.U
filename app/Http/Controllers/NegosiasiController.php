<?php
namespace App\Http\Controllers;

use App\Database\Connection;
use App\Http\Request;
use App\Services\NegosiasiService;

/**
 * NegosiasiController: negosiasi harga dua arah pembeli <-> penjual (JWT). Aturan ada di NegosiasiService.
 *
 *   POST /api/negosiasi                 (pembeli) { barang_id, harga }   ajukan nego
 *   GET  /api/negosiasi[?barang_id=]    daftar negosiasi milikku (pembeli maupun penjual)
 *   GET  /api/negosiasi/belum-dibaca    lencana: { jumlah (kejadian baru), menunggu_saya }
 *   GET  /api/negosiasi/{id}            detail + riwayat (peserta saja; selain itu 404)
 *   POST /api/negosiasi/{id}/tawar      { harga }  tawaran balik (penjual) / harga baru (pembeli), hanya saat gilirannya
 *   POST /api/negosiasi/{id}/terima     { harga? } terima tawaran terakhir lawan (harga = konfirmasi angka yang dilihat)
 *   POST /api/negosiasi/{id}/tolak      tolak tawaran terakhir lawan
 *   POST /api/negosiasi/{id}/hentikan   akhiri negosiasi
 * Checkout dengan harga kesepakatan: POST /api/pesanan dengan items[].negosiasi_id (lihat PesananController).
 */
class NegosiasiController
{
    private function layanan(): NegosiasiService
    {
        return new NegosiasiService(Connection::get());
    }

    private function saya(Request $request): int
    {
        return (int) ($request->auth()['sub'] ?? 0);
    }

    public function store(Request $request)
    {
        if (($request->auth()['role'] ?? '') !== 'pembeli') {
            return response()->json(['message' => 'Hanya akun pembeli yang bisa mengajukan nego.'], 403);
        }
        $data = $this->layanan()->mulai($this->saya($request), (int) $request->barang_id, $request->harga);
        return response()->json(['data' => $data], 201);
    }

    public function index(Request $request)
    {
        $barang = (int) $request->input('barang_id', 0);
        return response()->json(['data' => $this->layanan()->daftar($this->saya($request), $barang > 0 ? $barang : null)]);
    }

    public function belumDibaca(Request $request)
    {
        return response()->json($this->layanan()->belumDibaca($this->saya($request)));
    }

    public function show(Request $request, $id)
    {
        return response()->json(['data' => $this->layanan()->ambil($this->saya($request), (int) $id)]);
    }

    public function tawar(Request $request, $id)
    {
        return response()->json(['data' => $this->layanan()->tawar($this->saya($request), (int) $id, $request->harga)]);
    }

    public function terima(Request $request, $id)
    {
        return response()->json(['data' => $this->layanan()->terima($this->saya($request), (int) $id, $request->harga)]);
    }

    public function tolak(Request $request, $id)
    {
        return response()->json(['data' => $this->layanan()->tolak($this->saya($request), (int) $id)]);
    }

    public function hentikan(Request $request, $id)
    {
        return response()->json(['data' => $this->layanan()->hentikan($this->saya($request), (int) $id)]);
    }
}
