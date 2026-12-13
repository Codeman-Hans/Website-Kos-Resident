<?php

namespace App\Helpers;

use App\Models\GaleriProperti;
use App\Models\Kamar;
use App\Models\KamarFoto;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class KamarFotoHelper
{
    public static function resolveFoto(?Kamar $kamar): array
    {
        return self::getFotoUtama($kamar);
    }

    public static function getFotoUtama(?Kamar $kamar): array
    {
        if (!$kamar) {
            return self::placeholderData();
        }

        // 1. Cek galeri multi-foto pada tabel kamar_fotos (Prioritas 5D)
        if (self::hasTable('kamar_fotos')) {
            $fotos = $kamar->relationLoaded('fotos')
                ? $kamar->fotos
                : $kamar->fotos()->get();

            foreach ($fotos as $foto) {
                if (self::publicFileExists($foto->path)) {
                    $kategoriLabel = KamarFoto::KATEGORI_LABELS[$foto->kategori] ?? 'Foto Kamar';
                    return [
                        'has_foto' => true,
                        'url'      => asset('storage/' . $foto->path),
                        'caption'  => $foto->keterangan ?: ('Foto ' . $kategoriLabel . ' - Kamar ' . $kamar->nomor_kamar),
                        'is_asli'  => true,
                        'badge'    => 'Foto Asli Kamar',
                        'label'    => 'Foto Asli Kamar',
                        'kategori' => $kategoriLabel,
                    ];
                }
            }
        }

        // 2. Fallback kompatibilitas Prioritas 5C (storage/app/public/kamar/{id|nomor}.{jpg|png|webp})
        $legacy = self::findLegacy5CFoto($kamar);
        if ($legacy !== null) {
            return $legacy;
        }

        // 3. Opsi A: Placeholder profesional jika foto asli belum tersedia
        return self::placeholderData();
    }

    /**
     * Dapatkan galeri foto khusus unit kamar untuk halaman detail kamar.
     */
    public static function getGaleriFoto(Kamar $kamar): array
    {
        $galeri = [];

        if (self::hasTable('kamar_fotos')) {
            $fotos = $kamar->relationLoaded('fotos')
                ? $kamar->fotos
                : $kamar->fotos()->get();

            foreach ($fotos as $foto) {
                if (self::publicFileExists($foto->path)) {
                    $kategoriLabel = KamarFoto::KATEGORI_LABELS[$foto->kategori] ?? 'Foto Kamar';
                    $galeri[] = [
                        'id'       => $foto->id,
                        'has_foto' => true,
                        'url'      => asset('storage/' . $foto->path),
                        'caption'  => $foto->keterangan ?: ($kategoriLabel . ' - Kamar ' . $kamar->nomor_kamar),
                        'is_asli'  => true,
                        'is_utama' => (bool) $foto->is_utama,
                        'badge'    => $foto->is_utama ? 'Foto Utama Kamar' : ('Foto Asli • ' . $kategoriLabel),
                        'kategori' => $kategoriLabel,
                    ];
                }
            }
        }

        // Fallback kompatibilitas foto lama Prioritas 5C jika kamar_fotos belum ada/kosong
        if (empty($galeri)) {
            $legacy = self::findLegacy5CFoto($kamar);
            if ($legacy !== null) {
                $galeri[] = $legacy;
            }
        }

        if (empty($galeri)) {
            $galeri[] = self::placeholderData();
        }

        return $galeri;
    }

    /**
     * Dapatkan foto utama properti untuk hero halaman publik.
     */
    public static function getFotoPropertiHero(): array
    {
        if (self::hasTable('galeri_properti')) {
            $hero = GaleriProperti::properti()
                ->orderByDesc('is_utama')
                ->orderBy('urutan')
                ->orderBy('id')
                ->get()
                ->first(fn ($item) => self::publicFileExists($item->path));

            if ($hero) {
                return [
                    'has_foto' => true,
                    'url'      => asset('storage/' . $hero->path),
                    'caption'  => $hero->judul ?: 'Bangunan Kos Residen',
                    'is_asli'  => true,
                    'badge'    => 'Foto Asli Properti',
                ];
            }
        }

        return [
            'has_foto' => false,
            'url'      => null,
            'caption'  => 'Dokumentasi foto asli bangunan properti belum tersedia',
            'is_asli'  => false,
            'badge'    => 'Belum Ada Foto Asli Properti',
        ];
    }

    /**
     * Dapatkan daftar foto tambahan properti (selain hero atau seluruh galeri properti).
     */
    public static function getGaleriProperti(): array
    {
        if (!self::hasTable('galeri_properti')) {
            return [];
        }

        return GaleriProperti::properti()
            ->orderByDesc('is_utama')
            ->orderBy('urutan')
            ->orderBy('id')
            ->get()
            ->filter(fn ($item) => self::publicFileExists($item->path))
            ->map(fn ($item) => [
                'id'       => $item->id,
                'url'      => asset('storage/' . $item->path),
                'judul'    => $item->judul ?: (GaleriProperti::KATEGORI_PROPERTI[$item->kategori] ?? 'Foto Properti'),
                'kategori' => GaleriProperti::KATEGORI_PROPERTI[$item->kategori] ?? 'Properti',
                'is_utama' => (bool) $item->is_utama,
                'badge'    => $item->is_utama ? 'Foto Utama Properti' : 'Foto Asli Properti',
            ])
            ->values()
            ->all();
    }

    /**
     * Dapatkan galeri foto fasilitas bersama (terpisah dari galeri kamar).
     */
    public static function getGaleriFasilitasBersama(): array
    {
        if (!self::hasTable('galeri_properti')) {
            return [];
        }

        return GaleriProperti::fasilitasBersama()
            ->orderBy('urutan')
            ->orderBy('id')
            ->get()
            ->filter(fn ($item) => self::publicFileExists($item->path))
            ->map(fn ($item) => [
                'id'       => $item->id,
                'url'      => asset('storage/' . $item->path),
                'judul'    => $item->judul ?: (GaleriProperti::KATEGORI_FASILITAS[$item->kategori] ?? 'Fasilitas Bersama'),
                'kategori' => GaleriProperti::KATEGORI_FASILITAS[$item->kategori] ?? 'Fasilitas Bersama',
                'badge'    => 'Foto Asli Fasilitas Bersama',
            ])
            ->values()
            ->all();
    }

    public static function publicFileExists(?string $diskPath): bool
    {
        if (!$diskPath) {
            return false;
        }

        return Storage::disk('public')->exists($diskPath);
    }

    private static function findLegacy5CFoto(Kamar $kamar): ?array
    {
        $nomorClean = preg_replace('/[^a-zA-Z0-9_-]/', '', $kamar->nomor_kamar);
        $candidateFiles = array_unique([
            'kamar/' . $kamar->id . '.jpg',
            'kamar/' . $kamar->id . '.png',
            'kamar/' . $kamar->id . '.webp',
            'kamar/' . $nomorClean . '.jpg',
            'kamar/' . $nomorClean . '.png',
            'kamar/' . $nomorClean . '.webp',
        ]);

        foreach ($candidateFiles as $diskPath) {
            if (self::publicFileExists($diskPath)) {
                return [
                    'has_foto' => true,
                    'url'      => asset('storage/' . $diskPath),
                    'caption'  => 'Foto Fisik Kamar ' . $kamar->nomor_kamar,
                    'is_asli'  => true,
                    'is_utama' => true,
                    'badge'    => 'Foto Asli Kamar',
                    'label'    => 'Foto Asli Kamar',
                ];
            }
        }

        return null;
    }

    private static function placeholderData(): array
    {
        return [
            'has_foto' => false,
            'url'      => null,
            'caption'  => 'Dokumentasi foto asli kamar belum tersedia',
            'is_asli'  => false,
            'badge'    => 'Belum Ada Foto Asli',
            'label'    => 'Foto Belum Tersedia',
        ];
    }

    private static function hasTable(string $table): bool
    {
        try {
            return Schema::hasTable($table);
        } catch (\Throwable) {
            return false;
        }
    }
}
