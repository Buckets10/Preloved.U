<?php
namespace App\Support;

use App\Http\UploadedFile;
use App\Http\ValidationException;

/**
 * Validator sederhana dengan aturan bergaya Laravel: 'required|max:100'.
 * Aturan yang didukung: required, nullable, string, numeric, integer, email, min:n, max:n,
 * file, image. Untuk file upload, max:n / min:n berarti ukuran dalam KB (max:2048 = 2 MB).
 * Pesan error diambil dari resources/lang/validation.php.
 */
class Validator
{
    private array $data;
    private array $rules;
    private array $customMessages;

    public static function make(array $data, array $rules, array $messages = []): self
    {
        $v = new self();
        $v->data = $data;
        $v->rules = $rules;
        $v->customMessages = $messages;
        return $v;
    }

    /** @return array data tervalidasi; melempar ValidationException bila ada yang gagal */
    public function validate(): array
    {
        $errors = [];
        $valid  = [];

        foreach ($this->rules as $field => $aturan) {
            $aturanList = is_array($aturan) ? $aturan : explode('|', $aturan);
            $nilai = $this->data[$field] ?? null;

            // File yang gagal diunggah (mis. melebihi batas ukuran server) dijelaskan dulu dengan pesan
            // yang tepat, supaya tidak salah dilaporkan sebagai "bukan gambar".
            if ($nilai instanceof UploadedFile && ($pesanUpload = $this->galatUpload($field, $nilai, $aturanList)) !== null) {
                $errors[$field][] = $pesanUpload;
                continue;
            }

            foreach ($aturanList as $aturanItem) {
                [$nama, $param] = array_pad(explode(':', (string) $aturanItem, 2), 2, null);

                if (!$this->lolos($nama, $nilai, $param)) {
                    $errors[$field][] = $this->pesan($field, $nama, $param);
                    break; // satu pesan per field sudah cukup, sama seperti bail
                }
            }

            if (!isset($errors[$field]) && array_key_exists($field, $this->data)) {
                $valid[$field] = $nilai;
            }
        }

        if ($errors) {
            throw new ValidationException($errors);
        }

        return $valid;
    }

    private function kosong($nilai): bool
    {
        if ($nilai instanceof UploadedFile) {
            return $nilai->isEmpty();       // tidak ada file yang dipilih
        }
        return $nilai === null || (is_string($nilai) && trim($nilai) === '') || $nilai === [];
    }

    private function lolos(string $aturan, $nilai, ?string $param): bool
    {
        // Aturan selain "required" dilewati kalau field-nya memang kosong.
        if ($aturan !== 'required' && $this->kosong($nilai)) {
            return true;
        }

        switch ($aturan) {
            case 'required':
                return !$this->kosong($nilai);
            case 'nullable':
                return true;                // hanya penanda: boleh kosong (aturan lain dilewati saat kosong)
            case 'file':
                return $nilai instanceof UploadedFile && $nilai->isValid();
            case 'image':
                return $nilai instanceof UploadedFile && $nilai->isValid() && $nilai->isImage();
            case 'string':
                return is_string($nilai);
            case 'numeric':
                return is_numeric($nilai);
            case 'email':
                return is_string($nilai) && filter_var($nilai, FILTER_VALIDATE_EMAIL) !== false;
            case 'integer':
                return filter_var($nilai, FILTER_VALIDATE_INT) !== false;
            case 'max':
                return $this->ukuran($nilai) <= (float) $param;
            case 'min':
                return $this->ukuran($nilai) >= (float) $param;
        }

        throw new \InvalidArgumentException("Aturan validasi [$aturan] tidak dikenal.");
    }

    private function ukuran($nilai): float
    {
        if ($nilai instanceof UploadedFile) {
            return $nilai->getSize() / 1024;    // KB
        }
        return is_numeric($nilai) && !is_string($nilai) ? (float) $nilai : (float) mb_strlen((string) $nilai);
    }

    private function pesan(string $field, string $aturan, ?string $param): string
    {
        // max/min pada file berarti KB, bukan karakter.
        if (in_array($aturan, ['max', 'min'], true) && ($this->data[$field] ?? null) instanceof UploadedFile) {
            $aturan .= '_file';
        }

        $kunciKhusus = "$field." . preg_replace('/_file$/', '', $aturan);
        if (isset($this->customMessages[$kunciKhusus])) {
            return $this->customMessages[$kunciKhusus];
        }

        $bahasa = require base_path('resources/lang/validation.php');
        $atribut = $bahasa['attributes'][$field] ?? ucfirst(str_replace('_', ' ', $field));
        $templat = $bahasa['messages'][$aturan] ?? ':attribute tidak valid.';

        return str_replace([':attribute', ':max', ':min'], [$atribut, (string) $param, (string) $param], $templat);
    }

    /**
     * Pesan untuk file yang gagal diunggah oleh PHP (null bila upload baik-baik saja atau tidak ada file).
     * Melebihi upload_max_filesize diperlakukan sebagai pelanggaran aturan max, agar pesannya sama.
     */
    private function galatUpload(string $field, UploadedFile $file, array $aturanList): ?string
    {
        if ($file->isEmpty() || $file->getError() === UPLOAD_ERR_OK) {
            return null;
        }

        if ($file->exceedsServerLimit()) {
            foreach ($aturanList as $item) {
                [$nama, $param] = array_pad(explode(':', (string) $item, 2), 2, null);
                if ($nama === 'max') {
                    return $this->pesan($field, 'max', $param);
                }
            }
        }

        return $this->pesan($field, 'upload_gagal', null);
    }
}
