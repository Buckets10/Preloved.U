<?php
namespace App\Http;

/**
 * Request: membungkus data yang dikirim pengguna (form / JSON / query string).
 * Alur: INPUT -> REQUEST -> VALIDATION -> VALID -> DATABASE
 */
class Request
{
    private array $input;
    /** @var UploadedFile[] file upload (multipart/form-data), kunci = nama input file */
    private array $files;
    private array $auth = [];
    private string $method;
    private string $path;

    public function __construct(?string $method = null, ?string $path = null, ?array $input = null, ?array $files = null)
    {
        $this->path   = $path ?? self::pathSaatIni();
        $this->input  = $input ?? $this->bacaInput();
        $this->files  = $files ?? self::bacaFile();
        $this->method = strtoupper($method ?? $this->tentukanMethod());
    }

    public static function capture(): self
    {
        return new self();
    }

    public function method(): string
    {
        return $this->method;
    }

    public function path(): string
    {
        return $this->path;
    }

    public function all(): array
    {
        return $this->input;
    }

    public function input(string $kunci, $bawaan = null)
    {
        return $this->input[$kunci] ?? $bawaan;
    }

    /** File upload dengan nama input tertentu (mis. file('image')), atau null jika tidak dikirim. */
    public function file(string $kunci): ?UploadedFile
    {
        return $this->files[$kunci] ?? null;
    }

    /** true bila pengguna memilih file dan file itu sampai di server tanpa error upload. */
    public function hasFile(string $kunci): bool
    {
        $file = $this->file($kunci);
        return $file !== null && $file->isValid();
    }

    /**
     * true bila isi request melebihi post_max_size di php.ini. Dalam kasus ini PHP membuang
     * $_POST dan $_FILES sekaligus, sehingga token CSRF dan file tidak pernah terbaca.
     */
    public function postTerlaluBesar(): bool
    {
        if (strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST' || $_POST || $_FILES) {
            return false;
        }
        $batas  = self::keByte((string) ini_get('post_max_size'));
        $ukuran = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
        return $batas > 0 && $ukuran > $batas;
    }

    /** Memungkinkan $request->nama dan $request->deskripsi seperti di Laravel. */
    public function __get(string $kunci)
    {
        return $this->input[$kunci] ?? null;
    }

    public function __isset(string $kunci): bool
    {
        return isset($this->input[$kunci]);
    }

    public function only(array $kunci): array
    {
        return array_intersect_key($this->input, array_flip($kunci));
    }

    /** Nilai header request (nama tidak peka huruf besar/kecil), mis. header('Authorization'). */
    public function header(string $nama): ?string
    {
        $kunci = 'HTTP_' . strtoupper(str_replace('-', '_', $nama));
        $nilai = $_SERVER[$kunci] ?? $_SERVER['REDIRECT_' . $kunci] ?? null;

        if ($nilai === null && function_exists('getallheaders')) {
            foreach (getallheaders() as $k => $v) {
                if (strcasecmp($k, $nama) === 0) {
                    $nilai = $v;
                    break;
                }
            }
        }
        return $nilai !== null ? (string) $nilai : null;
    }

    /** Token dari header "Authorization: Bearer <token>". null jika header tidak ada / bukan Bearer / kosong. */
    public function bearerToken(): ?string
    {
        $header = $this->header('Authorization');
        if ($header !== null && preg_match('/^\s*Bearer\s+(\S+)\s*$/i', $header, $m)) {
            return $m[1];
        }
        return null;
    }

    /** Payload JWT user yang sedang login (diisi oleh JwtMiddleware). */
    public function auth(): array
    {
        return $this->auth;
    }

    public function setAuth(array $payload): void
    {
        $this->auth = $payload;
    }

    public function isApi(): bool
    {
        return $this->path === 'api' || strncmp($this->path, 'api/', 4) === 0;
    }

    public function expectsJson(): bool
    {
        $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
        return $this->isApi()
            || stripos($accept, 'application/json') !== false
            || strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest';
    }

    /**
     * Validasi input. Jika gagal, melempar ValidationException
     * (-> 422 untuk JSON, atau kembali ke form untuk halaman web).
     * Jika lolos, mengembalikan data yang sudah tervalidasi.
     */
    public function validate(array $rules, array $messages = []): array
    {
        // File upload ikut divalidasi bersama input teks (aturan: required|image|max:2048, dst).
        return \App\Support\Validator::make($this->input + $this->files, $rules, $messages)->validate();
    }

    private function tentukanMethod(): string
    {
        $asli = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        if ($asli === 'POST' && isset($this->input['_method'])) {
            $spoof = strtoupper((string) $this->input['_method']);
            if (in_array($spoof, ['PUT', 'PATCH', 'DELETE'], true)) {
                return $spoof;
            }
        }
        return $asli;
    }

    private function bacaInput(): array
    {
        $data = $_GET;
        $mentah = (string) file_get_contents('php://input');
        $tipe = strtolower($_SERVER['CONTENT_TYPE'] ?? '');

        if (strpos($tipe, 'application/json') !== false) {
            $json = json_decode($mentah, true);
            if (is_array($json)) {
                $data = array_merge($data, $json);
            }
        } elseif (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $data = array_merge($data, $_POST);
        } elseif ($mentah !== '') {
            // PUT / PATCH dengan form-urlencoded: PHP tidak mengisi $_POST, jadi diurai manual.
            parse_str($mentah, $form);
            $data = array_merge($data, $form);
        }

        return $data;
    }

    /** Mengubah $_FILES menjadi objek UploadedFile (hanya input file tunggal; input array diabaikan). */
    private static function bacaFile(): array
    {
        $hasil = [];
        foreach ($_FILES as $kunci => $file) {
            if (is_array($file) && isset($file['error']) && !is_array($file['error'])) {
                $hasil[(string) $kunci] = new UploadedFile($file);
            }
        }
        return $hasil;
    }

    /** "8M" / "2G" / "512K" -> byte. */
    private static function keByte(string $nilai): int
    {
        $nilai = trim($nilai);
        $angka = (int) $nilai;
        switch (strtolower(substr($nilai, -1))) {
            case 'g': $angka *= 1024;   // lanjut ke bawah
            // no break
            case 'm': $angka *= 1024;
            // no break
            case 'k': $angka *= 1024;
        }
        return $angka;
    }

    /** Path request relatif terhadap folder project, tanpa slash di awal/akhir. */
    private static function pathSaatIni(): string
    {
        $uri  = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        $uri  = rawurldecode($uri);
        $base = base_url();

        if ($base !== '' && strncmp($uri, $base, strlen($base)) === 0) {
            $uri = substr($uri, strlen($base));
        }
        $uri = trim($uri, '/');

        // index.php dianggap sama dengan "/"
        return ($uri === 'index.php') ? '' : preg_replace('#^index\.php/#', '', $uri);
    }
}
