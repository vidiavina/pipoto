<?php

namespace Tests\Feature;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PhotoTest extends TestCase
{
    public function test_home_camera_and_history_pages_load(): void
    {
        Storage::fake('local');

        $this->get('/')->assertOk()->assertSee('Welcome!');
        $this->get('/camera')->assertOk()->assertSee('Choose Frame');
        $this->get('/history')->assertOk()->assertSee('Photo History');
    }

    public function test_photo_can_be_saved_shown_and_listed_in_history(): void
    {
        Storage::fake('local');

        $response = $this->post('/photos', [
            'frame' => 2,
            'image' => UploadedFile::fake()->image('strip.jpg', 600, 1800),
        ], ['Accept' => 'application/json']);

        $response->assertCreated()->assertJsonPath('message', 'Foto tersimpan di History.');

        $filename = $response->json('filename');
        $this->assertMatchesRegularExpression('/^pipoto-\d{8}-\d{6}-f2-[A-Za-z0-9]{6}\.jpg$/', $filename);
        Storage::disk('local')->assertExists('photos/'.$filename);

        // Gambar tampil lewat route (tanpa storage:link) dan muncul di History.
        $this->get("/photos/{$filename}")->assertOk();
        $this->get('/history')->assertOk()->assertSee($filename);
        $this->get("/photos/{$filename}/download")->assertOk();
    }

    public function test_invalid_image_is_rejected(): void
    {
        Storage::fake('local');

        $this->post('/photos', [
            'frame' => 1,
            'image' => UploadedFile::fake()->create('bukan-gambar.txt', 10, 'text/plain'),
        ], ['Accept' => 'application/json'])->assertUnprocessable();

        $this->assertSame([], Storage::disk('local')->files('photos'));
    }

    public function test_photo_can_be_deleted_from_history(): void
    {
        Storage::fake('local');
        $filename = 'pipoto-20261214-201530-f1-AbC123.jpg';
        Storage::disk('local')->put('photos/'.$filename, 'isi');

        $this->delete("/photos/{$filename}")->assertRedirect('/history');

        Storage::disk('local')->assertMissing('photos/'.$filename);
    }

    public function test_unknown_or_unsafe_filename_is_not_found(): void
    {
        Storage::fake('local');

        $this->get('/photos/pipoto-20261214-201530-f1-AbC123.jpg')->assertNotFound();
        $this->get('/photos/..%2F..%2F.env')->assertNotFound();
    }
}
