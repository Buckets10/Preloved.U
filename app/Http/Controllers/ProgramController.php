<?php
namespace App\Http\Controllers;

use App\Http\Request;
use App\Http\ValidationException;
use App\Models\Program;
use App\Support\Storage;

/**
 * ProgramController: memproses request CRUD Program.
 *
 * Task 01 - Move CRUD into Controller : index, create, store, edit, update, destroy
 * Task 02 - Add Request & Validation  : validate() di store() dan update()
 * Task 03 - Build RESTful Program API : controller yang sama melayani /api/programs (JSON)
 * Upload  - Add Image Field/File Upload/File Validation/Display Uploaded Image:
 *           input file `image` (multipart/form-data) -> validasi -> storage -> path di database
 *
 * Route -> Controller -> Eloquent (Program) -> Database
 */
class ProgramController
{
    /** Aturan validasi teks dipakai bersama oleh store() dan update(). */
    private const RULES = [
        'nama'      => 'required|max:100',
        'deskripsi' => 'required',
    ];

    /** Batas ukuran gambar dalam KB (2048 KB = 2 MB). */
    private const IMAGE_MAX_KB = 2048;

    /** Folder tujuan di storage/app/public. */
    private const IMAGE_FOLDER = 'programs';

    /** Pesan validasi gambar yang mudah dipahami pengguna. */
    private const IMAGE_MESSAGES = [
        'image.required' => 'Gambar wajib dipilih. Silakan pilih file gambar terlebih dahulu.',
        'image.image'    => 'File yang dipilih bukan gambar. Gunakan file JPG, PNG, GIF, WEBP, atau BMP.',
        'image.max'      => 'Ukuran gambar terlalu besar. Maksimal 2 MB (2048 KB), silakan pilih gambar yang lebih kecil.',
    ];

    /**
     * Aturan lengkap termasuk gambar.
     * - Form web, tambah data : gambar WAJIB.
     * - Form web, edit        : boleh kosong (gambar lama dipertahankan); kalau diisi tetap divalidasi.
     * - API (JSON)            : boleh kosong supaya klien API yang lama tetap berjalan; kalau dikirim tetap divalidasi.
     */
    private function rules(bool $gambarWajib): array
    {
        return self::RULES + [
            'image' => ($gambarWajib ? 'required' : 'nullable') . '|image|max:' . self::IMAGE_MAX_KB,
        ];
    }

    // READ -------------------------------------------------------------------
    public function index()
    {
        $programs = Program::all();

        if (request()->expectsJson()) {            // GET /api/programs
            return response()->json(['data' => $programs]);
        }

        return view('programs.index', compact('programs'));
    }

    // FORM -------------------------------------------------------------------
    public function create()
    {
        return view('programs.create');
    }

    // CREATE -----------------------------------------------------------------
    public function store(Request $request)
    {
        $this->tolakJikaTerlaluBesar($request);

        // validasi (teks + file)
        $request->validate($this->rules(!$request->isApi()), self::IMAGE_MESSAGES);

        // simpan file ke storage, lalu simpan path-nya ke database
        $path = $request->hasFile('image')
            ? $request->file('image')->store(self::IMAGE_FOLDER)
            : null;

        $program = Program::create([
            'nama'      => $request->nama,
            'deskripsi' => $request->deskripsi,
            'image'     => $path,
        ]);

        if ($request->expectsJson()) {             // POST /api/programs -> 201 Created
            return response()->json(['message' => 'Berhasil', 'data' => $program], 201);
        }

        return redirect('programs')->with('sukses', 'Program berhasil ditambahkan.');
    }

    // DETAIL (dipakai API: GET /api/programs/{id}) -------------------------------
    public function show($id)
    {
        $program = Program::findOrFail($id);

        return response()->json(['data' => $program]);
    }

    // FORM EDIT --------------------------------------------------------------
    public function edit($id)
    {
        $program = Program::findOrFail($id);

        return view('programs.edit', compact('program'));
    }

    // UPDATE -----------------------------------------------------------------
    public function update(Request $request, $id)
    {
        $this->tolakJikaTerlaluBesar($request);

        // validasi
        $request->validate($this->rules(false), self::IMAGE_MESSAGES);

        // update data
        $program = Program::findOrFail($id);
        $data = [
            'nama'      => $request->nama,
            'deskripsi' => $request->deskripsi,
        ];

        $gambarLama = $program->image;
        if ($request->hasFile('image')) {          // ada gambar baru -> ganti
            $data['image'] = $request->file('image')->store(self::IMAGE_FOLDER);
        }

        $program->update($data);

        if (isset($data['image'])) {               // hapus file lama hanya setelah database berhasil diperbarui
            Storage::delete($gambarLama);
        }

        if ($request->expectsJson()) {             // PUT/PATCH /api/programs/{id}
            return response()->json(['message' => 'Berhasil', 'data' => $program], 200);
        }

        return redirect('programs')->with('sukses', 'Program berhasil diperbarui.');
    }

    // DELETE -----------------------------------------------------------------
    public function destroy($id)
    {
        $program = Program::findOrFail($id);
        $program->delete();
        Storage::delete($program->image);          // file gambar ikut dibersihkan dari storage

        if (request()->expectsJson()) {            // DELETE /api/programs/{id}
            return response()->json(['message' => 'Berhasil dihapus']);
        }

        return redirect('programs')->with('sukses', 'Program berhasil dihapus.');
    }

    /**
     * Jika total isi request melebihi post_max_size (php.ini), PHP membuang seluruh input sehingga
     * form tampak "kosong". Tampilkan pesan ukuran file yang jelas, bukan pesan CSRF/kosong.
     */
    private function tolakJikaTerlaluBesar(Request $request): void
    {
        if ($request->postTerlaluBesar()) {
            throw ValidationException::fileTerlaluBesar();
        }
    }
}
