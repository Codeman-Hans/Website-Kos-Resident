<?php

namespace App\Http\Controllers;

use App\Http\Requests\KamarRequest;
use App\Models\Kamar;
use App\Models\KamarFoto;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class KamarController extends Controller
{
    public function index()
    {
        $data = Kamar::orderBy('nomor_kamar')->paginate(10);
        return view('kamar.index', compact('data'));
    }

    public function create()
    {
        return view('kamar.create');
    }

    public function store(KamarRequest $request)
    {
        $data = $request->safe()->except(['foto_kamar', 'foto_kamars', 'kategori_foto', 'keterangan_foto']);
        $kamar = Kamar::create($data);

        $this->prosesUploadFotoKamar($request, $kamar);

        return redirect()->route('kamar.index')->with('success', 'Kamar berhasil ditambahkan.');
    }

    public function show(Kamar $kamar)
    {
        return view('kamar.show', ['item' => $kamar]);
    }

    public function edit(Kamar $kamar)
    {
        return view('kamar.edit', ['item' => $kamar]);
    }

    public function update(KamarRequest $request, Kamar $kamar)
    {
        $data = $request->safe()->except(['foto_kamar', 'foto_kamars', 'kategori_foto', 'keterangan_foto']);
        $oldNomor = $kamar->nomor_kamar;
        $kamar->update($data);

        // Jika upload single foto_kamar (5C), bersihkan file 5C lama jika tidak menggunakan kamar_fotos
        if ($request->hasFile('foto_kamar')) {
            $this->hapusLegacy5CFoto($kamar, $oldNomor);
        }

        $this->prosesUploadFotoKamar($request, $kamar);

        return redirect()->route('kamar.index')->with('success', 'Kamar berhasil diperbarui.');
    }

    public function setFotoUtama(Kamar $kamar, KamarFoto $foto)
    {
        if ($foto->kamar_id !== $kamar->id) {
            abort(404);
        }

        KamarFoto::where('kamar_id', $kamar->id)->update(['is_utama' => false]);
        $foto->update(['is_utama' => true]);

        return redirect()
            ->route('kamar.edit', $kamar->id)
            ->with('success', 'Foto utama kamar berhasil diperbarui.');
    }

    public function updateUrutanFoto(Request $request, Kamar $kamar, KamarFoto $foto)
    {
        if ($foto->kamar_id !== $kamar->id) {
            abort(404);
        }

        $validated = $request->validate([
            'urutan' => ['required', 'integer', 'min:0', 'max:999'],
        ]);

        $foto->update(['urutan' => $validated['urutan']]);

        return redirect()
            ->route('kamar.edit', $kamar->id)
            ->with('success', 'Urutan foto kamar berhasil diperbarui.');
    }

    public function destroyFotoItem(Kamar $kamar, KamarFoto $foto)
    {
        if ($foto->kamar_id !== $kamar->id) {
            abort(404);
        }

        $wasUtama = $foto->is_utama;

        if (Storage::disk('public')->exists($foto->path)) {
            Storage::disk('public')->delete($foto->path);
        }

        $foto->delete();

        if ($wasUtama) {
            $nextFoto = KamarFoto::where('kamar_id', $kamar->id)
                ->orderBy('urutan')
                ->orderBy('id')
                ->first();
            if ($nextFoto) {
                $nextFoto->update(['is_utama' => true]);
            }
        }

        return redirect()
            ->route('kamar.edit', $kamar->id)
            ->with('success', 'Foto kamar berhasil dihapus.');
    }

    public function destroyFoto(Kamar $kamar)
    {
        $this->hapusLegacy5CFoto($kamar);

        return redirect()
            ->route('kamar.edit', $kamar->id)
            ->with('success', 'Foto kamar berhasil dihapus. Tampilan kembali menggunakan placeholder.');
    }

    public function destroy(Kamar $kamar)
    {
        // Proteksi relasi riwayat sewa atau pengajuan
        if ($kamar->sewa()->exists() || $kamar->pengajuan()->exists()) {
            return back()->with('error', 'Kamar tidak bisa dihapus karena sudah memiliki riwayat pengajuan atau kontrak sewa. Ubah statusnya menjadi maintenance jika tidak ingin disewakan.');
        }

        $this->hapusSemuaFotoKamar($kamar);
        $kamar->delete();
        return redirect()->route('kamar.index')->with('success', 'Kamar berhasil dihapus.');
    }

    private function prosesUploadFotoKamar(KamarRequest $request, Kamar $kamar): void
    {
        $files = [];

        if ($request->hasFile('foto_kamar')) {
            $files[] = $request->file('foto_kamar');
        }

        if ($request->hasFile('foto_kamars')) {
            foreach ($request->file('foto_kamars') as $file) {
                if ($file instanceof UploadedFile) {
                    $files[] = $file;
                }
            }
        }

        if (empty($files)) {
            return;
        }

        // Jika tabel kamar_fotos tersedia (5D), simpan multi-foto terstruktur
        if (Schema::hasTable('kamar_fotos')) {
            $kategori = $request->input('kategori_foto', 'kamar');
            $keterangan = $request->input('keterangan_foto');
            $hasUtama = KamarFoto::where('kamar_id', $kamar->id)->where('is_utama', true)->exists();
            $maxUrutan = (int) (KamarFoto::where('kamar_id', $kamar->id)->max('urutan') ?? 0);

            foreach ($files as $idx => $file) {
                $ext = $this->resolveSafeExtension($file);
                $filename = Str::uuid()->toString() . '.' . $ext;
                $path = Storage::disk('public')->putFileAs('kamar/' . $kamar->id, $file, $filename);

                // Jika masih ada single upload 5C sebelumnya (foto_kamar), set sebagai utama jika belum ada utama
                $isUtama = !$hasUtama && $idx === 0;
                if ($isUtama) {
                    $hasUtama = true;
                }

                KamarFoto::create([
                    'kamar_id'   => $kamar->id,
                    'path'       => $path,
                    'kategori'   => $kategori,
                    'keterangan' => $keterangan,
                    'is_utama'   => $isUtama,
                    'urutan'     => $maxUrutan + $idx + 1,
                ]);
            }

            return;
        }

        // Fallback jika tabel kamar_fotos belum dimigrasi: simpan pola 5C
        $firstFile = $files[0];
        $this->hapusLegacy5CFoto($kamar);
        $ext = $this->resolveSafeExtension($firstFile);
        Storage::disk('public')->putFileAs('kamar', $firstFile, $kamar->id . '.' . $ext);
    }

    private function resolveSafeExtension(UploadedFile $file): string
    {
        $ext = strtolower($file->extension() ?: $file->getClientOriginalExtension());
        return match ($ext) {
            'png'  => 'png',
            'webp' => 'webp',
            default => 'jpg',
        };
    }

    private function hapusSemuaFotoKamar(Kamar $kamar): void
    {
        if (Schema::hasTable('kamar_fotos')) {
            foreach ($kamar->fotos()->get() as $foto) {
                if (Storage::disk('public')->exists($foto->path)) {
                    Storage::disk('public')->delete($foto->path);
                }
            }
        }

        $this->hapusLegacy5CFoto($kamar);
    }

    private function hapusLegacy5CFoto(Kamar $kamar, ?string $oldNomor = null): void
    {
        $disk = Storage::disk('public');
        $candidates = [
            'kamar/' . $kamar->id . '.jpg',
            'kamar/' . $kamar->id . '.png',
            'kamar/' . $kamar->id . '.webp',
        ];

        foreach (array_filter([$kamar->nomor_kamar, $oldNomor]) as $nomor) {
            $nomorClean = preg_replace('/[^a-zA-Z0-9_-]/', '', $nomor);
            if ($nomorClean !== '') {
                $candidates[] = 'kamar/' . $nomorClean . '.jpg';
                $candidates[] = 'kamar/' . $nomorClean . '.png';
                $candidates[] = 'kamar/' . $nomorClean . '.webp';
            }
        }

        foreach (array_unique($candidates) as $path) {
            if ($disk->exists($path)) {
                $disk->delete($path);
            }
        }
    }
}
