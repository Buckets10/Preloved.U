<?php
namespace App\Http\Controllers;

use App\Http\Request;
use App\Http\ValidationException;
use App\Models\Barang;
use App\Support\Storage;

/**
 * BarangApiController: RESTful API barang bekas Preloved.U (JSON), dilindungi JWT.
 *
 *   GET    /api/barang        -> index    daftar barang
 *   POST   /api/barang        -> store    tambah barang      (201 Created)
 *   GET    /api/barang/{id}   -> show     detail barang
 *   PUT    /api/barang/{id}   -> update   ubah barang
 *   DELETE /api/barang/{id}   -> destroy  hapus barang
 *
 * Route -> JWT Middleware -> Controller -> Eloquent (Barang) -> Database
 * (BarangController di folder Controller/ tetap dipakai untuk halaman utama Barang.)
 */
class BarangApiController
{
    private const KATEGORI = ['buku', 'elektronik', 'perabot'];
    private const STATUS   = ['tersedia', 'nego', 'terjual'];

    private const FOTO_FOLDER = 'barang';
    private const FOTO_MAX_KB = 2048;
    private const HARGA_MAX   = 1000000000;

    private const RULES = [
        'nama'      => 'required|string|max:100',
        'merk'      => 'required|string|max:100',
        'ukuran'    => 'required|string|max:100',
        'kondisi'   => 'required|string|max:50',
        'harga'     => 'required|numeric',
        'kategori'  => 'required|string',
        'status'    => 'required|string',
        'wa'        => 'required|string',
        'deskripsi' => 'required|string|max:1000',
<<<<<<< HEAD
        'stok'      => 'nullable|numeric',
=======
>>>>>>> a19b7838964bc33365c5c722263634ec465434bb
        'foto'      => 'nullable|image|max:' . self::FOTO_MAX_KB,
    ];

    // READ -------------------------------------------------------------------
<<<<<<< HEAD
    /** Satu penjual = satu toko: daftar hanya berisi barang milik penjual yang sedang masuk. */
    public function index(Request $request)
    {
        $saya = (int) $request->auth()['sub'];
        $milikku = array_values(array_filter(Barang::all(), function (Barang $b) use ($saya): bool {
            return (int) $b->user_id === $saya;
        }));

        return response()->json(['data' => $milikku]);
    }

    public function show(Request $request, $id)
    {
        $barang = Barang::findOrFail($id);
        if ($tolak = $this->tolakBukanPemilik($request, $barang)) {
            return $tolak;
        }
        return response()->json(['data' => $barang]);
=======
    /**
     * Daftar barang dengan paginasi + filter.
     * Query string (semua opsional):
     *   ?page=1&per_page=10&q=kata+kunci&kategori=buku&status=tersedia
     * Respons: { data: [...], meta: { page, per_page, total, total_pages } }
     */
    public function index(Request $request)
    {
        $kategori = $request->input('kategori');
        $status   = $request->input('status');
        if (!in_array($kategori, self::KATEGORI, true)) {
            $kategori = null;
        }
        if (!in_array($status, self::STATUS, true)) {
            $status = null;
        }

        $hasil = Barang::paginate(
            filters: ['kategori' => $kategori, 'status' => $status],
            search: (string) $request->input('q', ''),
            searchCols: ['nama', 'merk', 'deskripsi'],
            page: (int) $request->input('page', 1),
            perPage: (int) $request->input('per_page', 10),
        );

        return response()->json([
            'data' => $hasil['data'],
            'meta' => [
                'page'        => $hasil['page'],
                'per_page'    => $hasil['per_page'],
                'total'       => $hasil['total'],
                'total_pages' => $hasil['total_pages'],
            ],
        ]);
    }

    public function show($id)
    {
        return response()->json(['data' => Barang::findOrFail($id)]);
>>>>>>> a19b7838964bc33365c5c722263634ec465434bb
    }

    // CREATE -----------------------------------------------------------------
    public function store(Request $request)
    {
<<<<<<< HEAD
        if (($request->auth()['role'] ?? '') !== 'penjual') {
            return response()->json(['message' => 'Hanya akun penjual yang bisa menambah barang.'], 403);
        }
        $this->tolakJikaTerlaluBesar($request);
        $data = $this->validasi($request);
        $data['user_id'] = (int) $request->auth()['sub'];
=======
        $this->tolakJikaTerlaluBesar($request);
        $data = $this->validasi($request);
>>>>>>> a19b7838964bc33365c5c722263634ec465434bb

        $data['foto'] = $request->hasFile('foto')
            ? $request->file('foto')->store(self::FOTO_FOLDER)
            : null;

        $barang = Barang::create($data);

        return response()->json(['message' => 'Berhasil', 'data' => $barang], 201);
    }

    // UPDATE -----------------------------------------------------------------
    public function update(Request $request, $id)
    {
        $this->tolakJikaTerlaluBesar($request);

        $barang = Barang::findOrFail($id);
<<<<<<< HEAD
        if ($tolak = $this->tolakBukanPemilik($request, $barang)) {
            return $tolak;
        }
=======
>>>>>>> a19b7838964bc33365c5c722263634ec465434bb
        $data   = $this->validasi($request);

        $fotoLama = $barang->foto;
        if ($request->hasFile('foto')) {            // ada foto baru -> ganti
            $data['foto'] = $request->file('foto')->store(self::FOTO_FOLDER);
        }

        $barang->update($data);

        if (isset($data['foto'])) {                 // hapus file lama hanya setelah database berhasil diperbarui
            Storage::delete($fotoLama);             // foto bawaan di img/ tidak pernah ikut terhapus
        }

        return response()->json(['message' => 'Berhasil', 'data' => $barang], 200);
    }

    // DELETE -----------------------------------------------------------------
<<<<<<< HEAD
    public function destroy(Request $request, $id)
    {
        $barang = Barang::findOrFail($id);
        if ($tolak = $this->tolakBukanPemilik($request, $barang)) {
            return $tolak;
        }
=======
    public function destroy($id)
    {
        $barang = Barang::findOrFail($id);
>>>>>>> a19b7838964bc33365c5c722263634ec465434bb
        $barang->delete();
        Storage::delete($barang->foto);

        return response()->json(['message' => 'Berhasil dihapus']);
    }

    /* ------------------------------------------------------------------ */

<<<<<<< HEAD
    /** 403 bila yang mengakses bukan pemilik barang. Barang tanpa pemilik tidak bisa dikelola siapa pun lewat API. */
    private function tolakBukanPemilik(Request $request, Barang $barang): ?\App\Http\Response
    {
        $saya = (int) $request->auth()['sub'];
        if (($request->auth()['role'] ?? '') !== 'penjual' || (int) $barang->user_id !== $saya) {
            return response()->json(['message' => 'Kamu bukan pemilik barang ini.'], 403);
        }
        return null;
    }

=======
>>>>>>> a19b7838964bc33365c5c722263634ec465434bb
    /**
     * Validasi aturan dasar (Validator) + aturan tambahan yang tidak ada di Validator:
     * pilihan kategori/status, format nomor WA (62xxxxxxxxxx), dan harga (bilangan bulat 0..1 miliar).
     * @return array data bersih siap disimpan (tanpa foto)
     */
    private function validasi(Request $request): array
    {
        $errors = [];
        try {
            $request->validate(self::RULES, ['wa.required' => 'Nomor WA wajib diisi.']);
        } catch (ValidationException $e) {
            $errors = $e->errors();
        }

        $teks = fn ($nilai): string => is_string($nilai) ? trim($nilai) : '';

        $kategori = strtolower($teks($request->kategori));
        if (!isset($errors['kategori']) && !in_array($kategori, self::KATEGORI, true)) {
            $errors['kategori'][] = 'Kategori harus salah satu dari: ' . implode(', ', self::KATEGORI) . '.';
        }

        $status = strtolower($teks($request->status));
        if (!isset($errors['status']) && !in_array($status, self::STATUS, true)) {
            $errors['status'][] = 'Status harus salah satu dari: ' . implode(', ', self::STATUS) . '.';
        }

        $wa = $this->normalisasiWa($teks($request->wa));
        if (!isset($errors['wa']) && !preg_match('/^62[0-9]{8,13}$/', $wa)) {
            $errors['wa'][] = 'Nomor WA harus berformat 62 diikuti 8-13 digit, contoh 628123456789.';
        }

        $harga = $request->harga;
        if (!isset($errors['harga'])) {
            $angka = (float) $harga;
            if (!is_numeric($harga) || $angka < 0 || $angka > self::HARGA_MAX || floor($angka) !== $angka) {
                $errors['harga'][] = 'Harga harus berupa bilangan bulat rupiah antara 0 dan ' . number_format(self::HARGA_MAX, 0, ',', '.') . '.';
            }
        }

        if ($errors) {
            throw new ValidationException($errors);
        }

<<<<<<< HEAD
        $stok = $request->stok;
        if ($stok !== null && $stok !== '' && (!is_numeric($stok) || (int) $stok != $stok || $stok < 1 || $stok > 9999)) {
            throw new ValidationException(['stok' => ['Stok harus bilangan bulat 1 sampai 9999.']]);
        }

        $hasil = [
=======
        return [
>>>>>>> a19b7838964bc33365c5c722263634ec465434bb
            'nama'      => $teks($request->nama),
            'merk'      => $teks($request->merk),
            'ukuran'    => $teks($request->ukuran),
            'kondisi'   => $teks($request->kondisi),
            'harga'     => (int) $harga,
            'kategori'  => $kategori,
            'status'    => $status,
            'wa'        => $wa,
            'deskripsi' => $teks($request->deskripsi),
        ];
<<<<<<< HEAD

        if ($stok !== null && $stok !== '') {   // stok hanya diubah bila dikirim (bawaan 1 saat barang baru dibuat)
            $hasil['stok'] = (int) $stok;
        }
        return $hasil;
=======
>>>>>>> a19b7838964bc33365c5c722263634ec465434bb
    }

    /** "0812-3456 789" / "+62 812..." -> "628123456789" (hanya angka, awalan 0 diganti 62). */
    private function normalisasiWa(string $nomor): string
    {
        $angka = preg_replace('/\D+/', '', $nomor) ?? '';
        return strncmp($angka, '0', 1) === 0 ? '62' . substr($angka, 1) : $angka;
    }

    private function tolakJikaTerlaluBesar(Request $request): void
    {
        if ($request->postTerlaluBesar()) {
            throw ValidationException::fileTerlaluBesar('foto');
        }
    }
}
