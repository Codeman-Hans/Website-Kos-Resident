<?php

namespace Tests\Feature\Admin;

use App\Helpers\KamarFotoHelper;
use App\Models\Kamar;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class KamarFotoManagementTest extends TestCase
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

    public function test_admin_can_upload_valid_photo_when_creating_kamar(): void
    {
        Storage::fake('public');

        $file = UploadedFile::fake()->image('kamar-baru.jpg', 800, 600);

        $response = $this->actingAs($this->admin)->post(route('kamar.store'), [
            'nomor_kamar'     => 'D01',
            'tipe_kamar'      => 'Standar AC',
            'fasilitas'       => 'Kasur, Lemari, AC',
            'harga_per_bulan' => 850000,
            'status_kamar'    => 'tersedia',
            'foto_kamar'      => $file,
        ]);

        $response->assertRedirect(route('kamar.index'));

        $kamar = Kamar::where('nomor_kamar', 'D01')->firstOrFail();
        $fotoRow = \App\Models\KamarFoto::where('kamar_id', $kamar->id)->firstOrFail();
        Storage::disk('public')->assertExists($fotoRow->path);

        $foto = KamarFotoHelper::getFotoUtama($kamar);
        $this->assertTrue($foto['has_foto']);
        $this->assertTrue($foto['is_asli']);
        $this->assertStringContainsString('/storage/' . $fotoRow->path, $foto['url']);
    }

    public function test_invalid_non_image_file_or_oversized_file_is_rejected(): void
    {
        Storage::fake('public');

        $kamar = Kamar::create([
            'nomor_kamar'     => 'D02',
            'tipe_kamar'      => 'Standar',
            'fasilitas'       => 'Kasur, Lemari',
            'harga_per_bulan' => 600000,
            'status_kamar'    => 'tersedia',
        ]);

        $pdfFile = UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf');
        $responsePdf = $this->actingAs($this->admin)->put(route('kamar.update', $kamar->id), [
            'nomor_kamar'     => 'D02',
            'tipe_kamar'      => 'Standar',
            'fasilitas'       => 'Kasur, Lemari',
            'harga_per_bulan' => 600000,
            'status_kamar'    => 'tersedia',
            'foto_kamar'      => $pdfFile,
        ]);
        $responsePdf->assertSessionHasErrors('foto_kamar');
        Storage::disk('public')->assertMissing('kamar/' . $kamar->id . '.jpg');

        $bigImage = UploadedFile::fake()->image('besar.jpg', 1200, 900)->size(2500);
        $responseBig = $this->actingAs($this->admin)->put(route('kamar.update', $kamar->id), [
            'nomor_kamar'     => 'D02',
            'tipe_kamar'      => 'Standar',
            'fasilitas'       => 'Kasur, Lemari',
            'harga_per_bulan' => 600000,
            'status_kamar'    => 'tersedia',
            'foto_kamar'      => $bigImage,
        ]);
        $responseBig->assertSessionHasErrors('foto_kamar');
    }

    public function test_replacing_photo_removes_old_file_and_saves_new_file(): void
    {
        Storage::fake('public');

        $kamar = Kamar::create([
            'nomor_kamar'     => 'D03',
            'tipe_kamar'      => 'VIP',
            'fasilitas'       => 'Kasur, AC',
            'harga_per_bulan' => 1200000,
            'status_kamar'    => 'tersedia',
        ]);

        // Upload foto pertama (.jpg)
        $this->actingAs($this->admin)->put(route('kamar.update', $kamar->id), [
            'nomor_kamar'     => 'D03',
            'tipe_kamar'      => 'VIP',
            'fasilitas'       => 'Kasur, AC',
            'harga_per_bulan' => 1200000,
            'status_kamar'    => 'tersedia',
            'foto_kamar'      => UploadedFile::fake()->image('awal.jpg', 800, 600),
        ])->assertRedirect(route('kamar.index'));

        $fotoAwal = \App\Models\KamarFoto::where('kamar_id', $kamar->id)->firstOrFail();
        Storage::disk('public')->assertExists($fotoAwal->path);

        // Hapus foto pertama dan unggah foto baru (.png)
        $this->actingAs($this->admin)->delete(route('kamar.foto.item.destroy', [$kamar->id, $fotoAwal->id]));
        Storage::disk('public')->assertMissing($fotoAwal->path);

        $this->actingAs($this->admin)->put(route('kamar.update', $kamar->id), [
            'nomor_kamar'     => 'D03',
            'tipe_kamar'      => 'VIP',
            'fasilitas'       => 'Kasur, AC',
            'harga_per_bulan' => 1200000,
            'status_kamar'    => 'tersedia',
            'foto_kamar'      => UploadedFile::fake()->image('baru.png', 800, 600),
        ])->assertRedirect(route('kamar.index'));

        $fotoBaru = \App\Models\KamarFoto::where('kamar_id', $kamar->id)->firstOrFail();
        Storage::disk('public')->assertExists($fotoBaru->path);
    }

    public function test_deleting_photo_restores_professional_placeholder_on_public_pages(): void
    {
        Storage::fake('public');

        $kamar = Kamar::create([
            'nomor_kamar'     => 'D04',
            'tipe_kamar'      => 'Standar AC',
            'fasilitas'       => 'Kasur, AC',
            'harga_per_bulan' => 750000,
            'status_kamar'    => 'tersedia',
        ]);

        Storage::disk('public')->put('kamar/' . $kamar->id . '.jpg', 'fake-image-content');
        $this->assertTrue(KamarFotoHelper::getFotoUtama($kamar)['has_foto']);

        $response = $this->actingAs($this->admin)->delete(route('kamar.foto.destroy', $kamar->id));
        $response->assertRedirect(route('kamar.edit', $kamar->id));

        Storage::disk('public')->assertMissing('kamar/' . $kamar->id . '.jpg');

        $fotoAfterDelete = KamarFotoHelper::getFotoUtama($kamar);
        $this->assertFalse($fotoAfterDelete['has_foto']);
        $this->assertFalse($fotoAfterDelete['is_asli']);

        // Katalog & detail kamar menampilkan placeholder profesional
        $this->get(route('public.kamar'))
            ->assertOk()
            ->assertSee('Dokumentasi foto asli kamar belum tersedia');

        $this->get(route('public.kamar.detail', $kamar->id))
            ->assertOk()
            ->assertSee('Dokumentasi foto asli kamar belum tersedia');
    }

    public function test_non_admin_roles_cannot_upload_or_delete_kamar_photo(): void
    {
        Storage::fake('public');

        $kamar = Kamar::create([
            'nomor_kamar'     => 'D05',
            'tipe_kamar'      => 'Standar',
            'fasilitas'       => 'Kasur',
            'harga_per_bulan' => 550000,
            'status_kamar'    => 'tersedia',
        ]);

        foreach ([$this->penghuni, $this->pemilik] as $user) {
            $this->actingAs($user)
                ->post(route('kamar.store'), [
                    'nomor_kamar'     => 'D99',
                    'tipe_kamar'      => 'Standar',
                    'harga_per_bulan' => 500000,
                    'status_kamar'    => 'tersedia',
                    'foto_kamar'      => UploadedFile::fake()->image('test.jpg'),
                ])
                ->assertForbidden();

            $this->actingAs($user)
                ->put(route('kamar.update', $kamar->id), [
                    'nomor_kamar'     => 'D05',
                    'tipe_kamar'      => 'Standar',
                    'harga_per_bulan' => 550000,
                    'status_kamar'    => 'tersedia',
                    'foto_kamar'      => UploadedFile::fake()->image('test.jpg'),
                ])
                ->assertForbidden();

            $this->actingAs($user)
                ->delete(route('kamar.foto.destroy', $kamar->id))
                ->assertForbidden();
        }
    }
}
