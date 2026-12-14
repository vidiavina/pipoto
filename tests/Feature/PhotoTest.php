<?php

namespace Tests\Feature;

use App\Models\Photo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PhotoTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_camera_and_history_pages_load(): void
    {
        $this->get('/')->assertOk()->assertSee('Welcome!');
        $this->get('/camera')->assertOk()->assertSee('Choose Frame');
        $this->get('/history')->assertOk()->assertSee('Photo History');
    }

    public function test_photo_can_be_saved_to_history(): void
    {
        Storage::fake('public');

        // PNG 1x1 transparan.
        $png = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8Xw8AAwMCAO+ip1sAAAAASUVORK5CYII=';

        $response = $this->postJson('/photos', [
            'frame' => 2,
            'image' => $png,
        ]);

        $response->assertCreated()->assertJsonPath('message', 'Foto tersimpan di History.');

        $photo = Photo::first();
        $this->assertNotNull($photo);
        $this->assertSame(2, $photo->frame);
        Storage::disk('public')->assertExists($photo->path);
    }

    public function test_invalid_image_is_rejected(): void
    {
        Storage::fake('public');

        $this->postJson('/photos', [
            'frame' => 1,
            'image' => 'data:image/png;base64,'.base64_encode('bukan gambar'),
        ])->assertUnprocessable();

        $this->assertDatabaseCount('photos', 0);
    }

    public function test_photo_can_be_deleted_from_history(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('photos/contoh.png', 'isi');

        $photo = Photo::create(['frame' => 1, 'path' => 'photos/contoh.png']);

        $this->delete("/photos/{$photo->id}")->assertRedirect('/history');

        $this->assertDatabaseCount('photos', 0);
        Storage::disk('public')->assertMissing('photos/contoh.png');
    }
}
