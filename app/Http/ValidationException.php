<?php
namespace App\Http;

class ValidationException extends \RuntimeException
{
    private array $errors;

    public function __construct(array $errors)
    {
        parent::__construct('The given data was invalid.');
        $this->errors = $errors;
    }

    /** Error standar untuk upload yang melebihi batas ukuran request di server (post_max_size). */
    public static function fileTerlaluBesar(string $field = 'image'): self
    {
        return new self([$field => ['Ukuran gambar terlalu besar. Maksimal 2 MB (2048 KB), silakan pilih gambar yang lebih kecil.']]);
    }

    public function errors(): array
    {
        return $this->errors;
    }
}
