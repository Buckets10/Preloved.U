<?php
/**
 * Model/Barang.php
 * MODEL (MVC): data barang + akses data (barang.json) + aturan bisnis.
 * Tidak ada HTML di sini, dan tidak tahu apa-apa soal $_GET / tampilan.
 */

class Barang implements JsonSerializable {
    public const FILE = __DIR__ . '/../barang.json';

    public const STATUS = [
        'tersedia' => 'Tersedia',
        'nego'     => 'Nego',
        'terjual'  => 'Terjual',
    ];

    public const KATEGORI = [
        'semua'      => ['label' => 'Semua',       'emoji' => ''],
        'buku'       => ['label' => 'Buku',        'emoji' => '📚'],
        'elektronik' => ['label' => 'Elektronik',  'emoji' => '🔌'],
        'perabot'    => ['label' => 'Perabot Kos', 'emoji' => '🪑'],
        'favorit'    => ['label' => 'Favorit',     'emoji' => '♥'],
    ];

    private int $id;
    private string $nama;
    private float $harga;
    private string $kategori;
    private string $status;
    private string $wa;
    private string $merk;
    private string $ukuran;
    private string $kondisi;
    private string $deskripsi;
    private string $foto;
<<<<<<< HEAD
    private int $stok;
    private int $penjualId;
    private string $penjualNama;
=======
>>>>>>> a19b7838964bc33365c5c722263634ec465434bb

    public function __construct(array $data = []) {
        $this->id        = (int) ($data['id'] ?? 0);
        $this->nama      = (string) ($data['nama'] ?? '');
        $this->harga     = (float) ($data['harga'] ?? 0);
        $this->kategori  = (string) ($data['kategori'] ?? 'buku');
        $this->status    = (string) ($data['status'] ?? 'tersedia');
        $this->wa        = (string) ($data['wa'] ?? '');
        $this->merk      = (string) ($data['merk'] ?? '-');
        $this->ukuran    = (string) ($data['ukuran'] ?? '-');
        $this->kondisi   = (string) ($data['kondisi'] ?? '-');
        $this->deskripsi = (string) ($data['deskripsi'] ?? '');
        $this->foto      = (string) ($data['foto'] ?? '');
<<<<<<< HEAD
        $this->stok      = max(0, (int) ($data['stok'] ?? 1));   // barang preloved: umumnya 1 unit; 0 = habis
        $this->penjualId   = (int) ($data['penjual_id'] ?? 0);
        $this->penjualNama = (string) ($data['penjual_nama'] ?? '');
=======
>>>>>>> a19b7838964bc33365c5c722263634ec465434bb
    }

    public function getId(): int          { return $this->id; }
    public function getNama(): string     { return $this->nama; }
    public function getHarga(): float     { return $this->harga; }
    public function getKategori(): string { return $this->kategori; }
    public function getStatus(): string   { return $this->status; }
    public function getWa(): string       { return $this->wa; }
    public function getMerk(): string     { return $this->merk; }
    public function getUkuran(): string   { return $this->ukuran; }
    public function getKondisi(): string  { return $this->kondisi; }
    public function getDeskripsi(): string { return $this->deskripsi; }
    public function getFoto(): string     { return $this->foto; }

<<<<<<< HEAD
    public function getStok(): int        { return $this->stok; }
    public function getPenjualId(): int   { return $this->penjualId; }
    public function getPenjualNama(): string { return $this->penjualNama; }

    /** Potongan URL ramah SEO, mis. "meja-belajar-lipat" (dipakai di /barang/5-meja-belajar-lipat). */
    public function getSlug(): string {
        $slug = trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower($this->nama)), '-');
        return $slug !== '' ? $slug : 'barang';
    }

=======
>>>>>>> a19b7838964bc33365c5c722263634ec465434bb
    public function hasFoto(): bool {
        return trim($this->foto) !== '';
    }

    /** Teks alternatif foto (SEO + aksesibilitas): menyebut nama barang dan kondisinya. */
    public function getAltFoto(): string {
        $alt = 'Foto ' . $this->nama . ' bekas';
        if (trim($this->kondisi) !== '' && $this->kondisi !== '-') {
            $alt .= ', kondisi ' . strtolower($this->kondisi);
        }
        return $alt;
    }

    public function isTerjual(): bool {
        return strtolower($this->status) === 'terjual';
    }

    public function getLabelStatus(): string {
        return self::STATUS[$this->status] ?? ucfirst($this->status);
    }

    public function getLabelKategori(): string {
        return self::KATEGORI[$this->kategori]['label'] ?? ucfirst($this->kategori);
    }

    public function getEmojiKategori(): string {
        return self::KATEGORI[$this->kategori]['emoji'] ?? '📦';
    }

    public function getLinkWa(string $customMessage = ''): string {
        if ($customMessage === '') {
            $customMessage = "Halo, saya tertarik dengan \"{$this->nama}\" di Preloved.U. Apakah masih tersedia?";
        }
        return 'https://wa.me/' . $this->wa . '?text=' . rawurlencode($customMessage);
    }

    public function cocok(string $q, string $kategori): bool {
        $teks = $this->nama . ' ' . $this->deskripsi . ' ' . $this->getLabelKategori();

        $cocokKata     = ($q === '') || (stripos($teks, $q) !== false);
        $cocokKategori = in_array($kategori, ['semua', 'favorit'], true)
            || ($this->kategori === $kategori);

        return $cocokKata && $cocokKategori;
    }

    public static function semua(): ?array {
<<<<<<< HEAD
        // Sumber utama: database (barang milik penjual terdaftar). barang.json hanya cadangan bila database tidak tersedia.
        $dariDb = self::dariDatabase();
        if ($dariDb !== null) {
            return $dariDb;
        }

=======
>>>>>>> a19b7838964bc33365c5c722263634ec465434bb
        if (!is_readable(self::FILE)) {
            return null;
        }

        $data = json_decode((string) file_get_contents(self::FILE), true);

        if (json_last_error() !== JSON_ERROR_NONE || !is_array($data)) {
            return null;
        }

        $daftar = [];
        foreach ($data as $item) {
            if (is_array($item)) {
                $daftar[] = new Barang($item);
            }
        }
        return $daftar;
    }

<<<<<<< HEAD
    /** Barang dari tabel `barang` (lihat database/migrations). null bila database tidak bisa dibuka. */
    private static function dariDatabase(): ?array {
        if (!class_exists(\App\Database\Connection::class)) {
            return null;
        }
        try {
            $baris = \App\Database\Connection::get()->query(
                'SELECT b.*, u.name AS penjual_nama FROM barang b LEFT JOIN users u ON u.id = b.user_id ORDER BY b.id ASC'
            )->fetchAll();
        } catch (\Throwable $e) {
            return null;
        }

        $daftar = [];
        foreach ($baris as $r) {
            $foto = trim((string) ($r['foto'] ?? ''));
            // "img/..." = foto bawaan (file statis); "barang/..." = unggahan di storage, disajikan lewat /storage/...
            $r['foto'] = ($foto === '' || strncmp($foto, 'img/', 4) === 0) ? $foto : 'storage/' . $foto;
            $r['penjual_id'] = (int) ($r['user_id'] ?? 0);
            $daftar[] = new Barang($r);
        }
        return $daftar;
    }

=======
>>>>>>> a19b7838964bc33365c5c722263634ec465434bb
    public static function saring(array $daftar, string $q, string $kategori): array {
        $hasil = [];
        foreach ($daftar as $item) {
            if ($item instanceof Barang && $item->cocok($q, $kategori)) {
                $hasil[] = $item;
            }
        }
        return $hasil;
    }

<<<<<<< HEAD
    /** Satu barang berdasarkan id, atau null. */
    public static function cari(int $id): ?Barang {
        foreach (self::semua() ?? [] as $item) {
            if ($item->getId() === $id) {
                return $item;
            }
        }
        return null;
    }

    public const URUTAN = [
        'relevan'   => 'Paling sesuai',
        'terbaru'   => 'Terbaru',
        'termurah'  => 'Harga terendah',
        'termahal'  => 'Harga tertinggi',
        'nama'      => 'Nama A-Z',
    ];

    /** Kondisi yang bisa dipilih di filter (standar + yang muncul di data). */
    public static function daftarKondisi(array $daftar): array {
        $kondisi = ['Seperti baru', 'Bagus', 'Layak pakai', 'Ada minus'];
        foreach ($daftar as $item) {
            $k = trim($item->getKondisi());
            if ($k !== '' && $k !== '-' && !in_array($k, $kondisi, true)) {
                $kondisi[] = $k;
            }
        }
        return $kondisi;
    }

    /**
     * Filter lanjutan: kata kunci + kategori + rentang harga + kondisi + hanya tersedia + bisa nego.
     * $f: q, kategori, min (int|null), max (int|null), kondisi (string[]), ada (bool), nego (bool)
     */
    public static function saringLanjut(array $daftar, array $f): array {
        $hasil = [];
        foreach ($daftar as $item) {
            if (!($item instanceof Barang) || !$item->cocok((string) ($f['q'] ?? ''), (string) ($f['kategori'] ?? 'semua'))) {
                continue;
            }
            if (isset($f['min']) && $item->getHarga() < $f['min']) { continue; }
            if (isset($f['max']) && $item->getHarga() > $f['max']) { continue; }
            if (!empty($f['kondisi']) && !in_array($item->getKondisi(), $f['kondisi'], true)) { continue; }
            if (!empty($f['ada']) && $item->isTerjual()) { continue; }
            if (!empty($f['nego']) && $item->getStatus() !== 'nego') { continue; }
            $hasil[] = $item;
        }
        return $hasil;
    }

    /** Urutkan daftar: relevan (urutan data), terbaru (id terbesar), termurah, termahal, nama. */
    public static function urutkan(array $daftar, string $urut): array {
        $cmp = [
            'terbaru'  => fn ($a, $b) => $b->getId() <=> $a->getId(),
            'termurah' => fn ($a, $b) => $a->getHarga() <=> $b->getHarga(),
            'termahal' => fn ($a, $b) => $b->getHarga() <=> $a->getHarga(),
            'nama'     => fn ($a, $b) => strcasecmp($a->getNama(), $b->getNama()),
        ][$urut] ?? null;

        if ($cmp !== null) {
            usort($daftar, $cmp);
        }
        return $daftar;
    }

=======
>>>>>>> a19b7838964bc33365c5c722263634ec465434bb
    public function toArray(): array {
        return [
            'id'        => $this->id,
            'nama'      => $this->nama,
            'harga'     => $this->harga,
            'kategori'  => $this->kategori,
            'status'    => $this->status,
            'wa'        => $this->wa,
            'merk'      => $this->merk,
            'ukuran'    => $this->ukuran,
            'kondisi'   => $this->kondisi,
            'deskripsi' => $this->deskripsi,
            'foto'      => $this->foto,
<<<<<<< HEAD
            'stok'      => $this->stok,
            'penjual_id' => $this->penjualId,
=======
>>>>>>> a19b7838964bc33365c5c722263634ec465434bb
        ];
    }

    public function jsonSerialize(): array {
        return $this->toArray();
    }
}
