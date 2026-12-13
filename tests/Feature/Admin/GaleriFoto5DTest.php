<?php

namespace Tests\Feature\Admin;

use App\Helpers\KamarFotoHelper;
use App\Models\GaleriProperti;
use App\Models\Kamar;
use App\Models\KamarFoto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GaleriFoto5DTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $penghuni;
    private User $pemilik;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role'                  => 'admin',
            'is_active'             => true,
            'force_change_password' => false,
        ]);

        $this->penghuni = User::factory()->create([
            'role'                  => 'penghuni',
            'is_active'             => true,
            'force_change_password' => false,
        ]);

        $this->pemilik = User::factory()->create([
            'role'                  => 'pemilik',
            'is_active'             => true,
            'force_change_password' => false,
        ]);
    }

    public function test_admin_can_upload_multiple_room_photos_set_utama_reorder_and_delete_individually(): void
    {
        Storage::fake('public');

        $kamar = Kamar::create([
            'nomor_kamar'     => 'E01',
            'tipe_kamar'      => 'VIP',
            'fasilitas'       => 'Kasur, Lemari, AC, Kamar mandi dalam',
            'harga_per_bulan' => 1200000,
            'status_kamar'    => 'tersedia',
        ]);

        // Upload 2 foto sekaligus (termasuk webp)
        $this->actingAs($this->admin)->put(route('kamar.update', $kamar->id), [
            'nomor_kamar'     => 'E01',
            'tipe_kamar'      => 'VIP',
            'fasilitas'       => 'Kasur, Lemari, AC, Kamar mandi dalam',
            'harga_per_bulan' => 1200000,
            'status_kamar'    => 'tersedia',
            'kategori_foto'   => 'kamar',
            'keterangan_foto' => 'Ruangan Utama',
            'foto_kamars'     => [
                UploadedFile::fake()->image('satu.jpg', 800, 600),
                UploadedFile::fake()->image('dua.webp', 800, 600),
            ],
        ])->assertRedirect(route('kamar.index'));

        $fotos = KamarFoto::where('kamar_id', $kamar->id)->orderBy('urutan')->get();
        $this->assertCount(2, $fotos);
        $this->assertTrue($fotos[0]->is_utama);
        $this->assertFalse($fotos[1]->is_utama);
        Storage::disk('public')->assertExists($fotos[0]->path);
        Storage::disk('public')->assertExists($fotos[1]->path);

        // Upload foto tambahan tidak menimpa foto utama
        $this->actingAs($this->admin)->put(route('kamar.update', $kamar->id), [
            'nomor_kamar'     => 'E01',
            'tipe_kamar'      => 'VIP',
            'fasilitas'       => 'Kasur, Lemari, AC, Kamar mandi dalam',
            'harga_per_bulan' => 1200000,
            'status_kamar'    => 'tersedia',
            'kategori_foto'   => 'kamar_mandi',
            'foto_kamars'     => [
                UploadedFile::fake()->image('tiga.png', 800, 600),
            ],
        ])->assertRedirect(route('kamar.index'));

        $this->assertCount(3, KamarFoto::where('kamar_id', $kamar->id)->get());
        $this->assertTrue($fotos[0]->fresh()->is_utama);

        // Ubah foto utama ke foto kedua
        $this->actingAs($this->admin)
            ->patch(route('kamar.foto.utama', [$kamar->id, $fotos[1]->id]))
            ->assertRedirect(route('kamar.edit', $kamar->id));

        $this->assertFalse($fotos[0]->fresh()->is_utama);
        $this->assertTrue($fotos[1]->fresh()->is_utama);

        // Ubah urutan foto pertama
        $this->actingAs($this->admin)
            ->patch(route('kamar.foto.urutan', [$kamar->id, $fotos[0]->id]), ['urutan' => 99])
            ->assertRedirect(route('kamar.edit', $kamar->id));

        $this->assertSame(99, $fotos[0]->fresh()->urutan);

        // Ubah status kamar ke terisi & maintenance: foto TIDAK terhapus
        foreach (['terisi', 'maintenance'] as $statusBaru) {
            $this->actingAs($this->admin)->put(route('kamar.update', $kamar->id), [
                'nomor_kamar'     => 'E01',
                'tipe_kamar'      => 'VIP',
                'fasilitas'       => 'Kasur, Lemari, AC, Kamar mandi dalam',
                'harga_per_bulan' => 1200000,
                'status_kamar'    => $statusBaru,
            ])->assertRedirect(route('kamar.index'));

            $this->assertCount(3, KamarFoto::where('kamar_id', $kamar->id)->get());
        }

        // Hapus 1 foto individu tanpa memengaruhi foto lain
        $this->actingAs($this->admin)
            ->delete(route('kamar.foto.item.destroy', [$kamar->id, $fotos[1]->id]))
            ->assertRedirect(route('kamar.edit', $kamar->id));

        Storage::disk('public')->assertMissing($fotos[1]->path);
        $remaining = KamarFoto::where('kamar_id', $kamar->id)->get();
        $this->assertCount(2, $remaining);
        $this->assertTrue($remaining->contains('is_utama', true));

        // Halaman detail kamar menampilkan galeri multi-foto
        $this->get(route('public.kamar.detail', $kamar->id))
            ->assertOk()
            ->assertSee('2 Foto Tersedia');
    }

    public function test_admin_can_manage_properti_hero_and_fasilitas_bersama_separately(): void
    {
        Storage::fake('public');

        $kamar = Kamar::create([
            'nomor_kamar'     => 'E02',
            'tipe_kamar'      => 'Standar',
            'fasilitas'       => 'Kasur, Lemari',
            'harga_per_bulan' => 500000,
            'status_kamar'    => 'tersedia',
        ]);

        // Sebelum ada foto properti, hero menampilkan placeholder jujur
        $this->get(route('public.kamar'))
            ->assertOk()
            ->assertSee('Dokumentasi foto asli properti belum tersedia');

        // Upload foto utama properti
        $this->actingAs($this->admin)->post(route('galeri_properti.store'), [
            'tipe'     => 'properti',
            'kategori' => 'bangunan_utama',
            'judul'    => 'Gedung Kos Residen',
            'is_utama' => '1',
            'fotos'    => [UploadedFile::fake()->image('gedung.jpg', 1200, 800)],
        ])->assertRedirect(route('galeri_properti.index'));

        $properti = GaleriProperti::properti()->firstOrFail();
        $this->assertTrue($properti->is_utama);
        Storage::disk('public')->assertExists($properti->path);

        // Upload foto fasilitas bersama (terpisah dari galeri kamar)
        $this->actingAs($this->admin)->post(route('galeri_properti.store'), [
            'tipe'     => 'fasilitas_bersama',
            'kategori' => 'parkir',
            'judul'    => 'Area Parkir Motor',
            'fotos'    => [UploadedFile::fake()->image('parkir.png', 800, 600)],
        ])->assertRedirect(route('galeri_properti.index'));

        $fasilitas = GaleriProperti::fasilitasBersama()->firstOrFail();
        Storage::disk('public')->assertExists($fasilitas->path);

        // Hero menampilkan foto properti & fasilitas bersama tampil di halaman publik
        $this->get(route('public.kamar'))
            ->assertOk()
            ->assertSee('Foto Asli Properti')
            ->assertSee('Area Parkir Motor');

        // Foto fasilitas bersama TIDAK bercampur ke galeri pribadi kamar E02
        $galeriKamar = KamarFotoHelper::getGaleriFoto($kamar);
        $this->assertCount(1, $galeriKamar);
        $this->assertFalse($galeriKamar[0]['has_foto']);

        // Hapus foto properti & fasilitas
        $this->actingAs($this->admin)->delete(route('galeri_properti.destroy', $properti->id))
            ->assertRedirect(route('galeri_properti.index'));
        Storage::disk('public')->assertMissing($properti->path);
    }

    public function test_non_admin_cannot_access_galeri_properti_or_multi_photo_endpoints(): void
    {
        Storage::fake('public');

        $kamar = Kamar::create([
            'nomor_kamar'     => 'E03',
            'tipe_kamar'      => 'Standar',
            'harga_per_bulan' => 500000,
            'status_kamar'    => 'tersedia',
        ]);
        $foto = KamarFoto::create([
            'kamar_id' => $kamar->id,
            'path'     => 'kamar/' . $kamar->id . '/sample.jpg',
            'is_utama' => true,
        ]);

        foreach ([$this->penghuni, $this->pemilik] as $user) {
            $this->actingAs($user)->get(route('galeri_properti.index'))->assertForbidden();
            $this->actingAs($user)->post(route('galeri_properti.store'), [
                'tipe'  => 'properti',
                'fotos' => [UploadedFile::fake()->image('x.jpg')],
            ])->assertForbidden();
            $this->actingAs($user)->patch(route('kamar.foto.utama', [$kamar->id, $foto->id]))->assertForbidden();
            $this->actingAs($user)->delete(route('kamar.foto.item.destroy', [$kamar->id, $foto->id]))->assertForbidden();
        }
    }
}
