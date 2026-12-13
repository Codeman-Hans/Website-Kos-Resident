<?php

namespace App\Http\Controllers;

use App\Http\Requests\GaleriPropertiRequest;
use App\Models\GaleriProperti;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class GaleriPropertiController extends Controller
{
    public function index()
    {
        $fotoProperti = GaleriProperti::properti()
            ->orderByDesc('is_utama')
            ->orderBy('urutan')
            ->orderBy('id')
            ->get();

        $fotoFasilitas = GaleriProperti::fasilitasBersama()
            ->orderBy('urutan')
            ->orderBy('id')
            ->get();

        return view('admin.galeri-properti.index', compact('fotoProperti', 'fotoFasilitas'));
    }

    public function store(GaleriPropertiRequest $request)
    {
        $tipe = $request->input('tipe');
        $kategori = $request->input('kategori');
        $judul = $request->input('judul');
        $setUtama = $tipe === 'properti' && $request->boolean('is_utama');

        $folder = $tipe === 'properti' ? 'properti' : 'fasilitas';
        $hasUtama = $tipe === 'properti'
            ? GaleriProperti::properti()->where('is_utama', true)->exists()
            : false;

        if ($setUtama) {
            GaleriProperti::properti()->update(['is_utama' => false]);
            $hasUtama = false;
        }

        $maxUrutan = (int) (GaleriProperti::where('tipe', $tipe)->max('urutan') ?? 0);

        foreach ($request->file('fotos') as $idx => $file) {
            if (!($file instanceof UploadedFile)) {
                continue;
            }

            $ext = strtolower($file->extension() ?: $file->getClientOriginalExtension());
            $safeExt = match ($ext) {
                'png'  => 'png',
                'webp' => 'webp',
                default => 'jpg',
            };

            $filename = Str::uuid()->toString() . '.' . $safeExt;
            $path = Storage::disk('public')->putFileAs($folder, $file, $filename);

            $isUtama = $tipe === 'properti' && !$hasUtama && $idx === 0;
            if ($isUtama) {
                $hasUtama = true;
            }

            GaleriProperti::create([
                'tipe'     => $tipe,
                'kategori' => $kategori,
                'judul'    => $judul,
                'path'     => $path,
                'is_utama' => $isUtama,
                'urutan'   => $maxUrutan + $idx + 1,
            ]);
        }

        return redirect()
            ->route('galeri_properti.index')
            ->with('success', 'Foto berhasil diunggah ke galeri.');
    }

    public function setUtama(GaleriProperti $galeri)
    {
        if ($galeri->tipe !== 'properti') {
            abort(404);
        }

        GaleriProperti::properti()->update(['is_utama' => false]);
        $galeri->update(['is_utama' => true]);

        return redirect()
            ->route('galeri_properti.index')
            ->with('success', 'Foto utama bangunan properti berhasil diperbarui.');
    }

    public function updateUrutan(Request $request, GaleriProperti $galeri)
    {
        $validated = $request->validate([
            'urutan' => ['required', 'integer', 'min:0', 'max:999'],
        ]);

        $galeri->update(['urutan' => $validated['urutan']]);

        return redirect()
            ->route('galeri_properti.index')
            ->with('success', 'Urutan foto berhasil diperbarui.');
    }

    public function destroy(GaleriProperti $galeri)
    {
        $wasUtamaProperti = $galeri->tipe === 'properti' && $galeri->is_utama;

        if (Storage::disk('public')->exists($galeri->path)) {
            Storage::disk('public')->delete($galeri->path);
        }

        $galeri->delete();

        if ($wasUtamaProperti) {
            $next = GaleriProperti::properti()
                ->orderBy('urutan')
                ->orderBy('id')
                ->first();
            if ($next) {
                $next->update(['is_utama' => true]);
            }
        }

        return redirect()
            ->route('galeri_properti.index')
            ->with('success', 'Foto berhasil dihapus dari galeri.');
    }
}
