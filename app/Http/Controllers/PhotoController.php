<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * History Pipoto disimpan sebagai file gambar di storage/app/private/photos.
 *
 * Sengaja TIDAK memakai database dan TIDAK memakai symlink storage:link,
 * karena dua hal itu yang paling sering membuat foto gagal tersimpan /
 * gagal muncul di XAMPP (lupa migrasi, symlink tidak terbentuk di Windows).
 * Nama file menyimpan waktu + frame, contoh:
 *   pipoto-20261214-201530-f2-AbC123.jpg
 */
class PhotoController extends Controller
{
    private const DIRECTORY = 'photos';

    private const FILENAME_PATTERN = '/^pipoto-(\d{8})-(\d{6})-f(\d+)-[A-Za-z0-9]{6}\.(jpg|png)$/';

    public function index(): View
    {
        $photos = collect(Storage::disk('local')->files(self::DIRECTORY))
            ->map(fn (string $path) => basename($path))
            ->filter(fn (string $filename) => preg_match(self::FILENAME_PATTERN, $filename))
            ->sortDesc()
            ->values()
            ->map(fn (string $filename) => $this->describe($filename));

        return view('history', ['photos' => $photos]);
    }

    /**
     * Simpan hasil photobooth yang dikirim browser sebagai file gambar
     * (multipart). JPEG hasil kompres canvas ukurannya kecil, jadi tidak
     * menabrak batas post_max_size PHP di XAMPP seperti data URL PNG.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'frame' => ['required', 'integer', 'in:'.implode(',', array_keys(config('photobooth.frames')))],
            'image' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png', 'max:8192'],
        ]);

        $extension = $validated['image']->getMimeType() === 'image/png' ? 'png' : 'jpg';
        $filename = sprintf(
            'pipoto-%s-f%d-%s.%s',
            now()->format('Ymd-His'),
            $validated['frame'],
            Str::random(6),
            $extension
        );

        $validated['image']->storeAs(self::DIRECTORY, $filename, 'local');

        return response()->json([
            'message' => 'Foto tersimpan di History.',
            'filename' => $filename,
            'url' => route('photos.show', $filename),
            'history_url' => route('history'),
        ], 201);
    }

    /**
     * Tampilkan gambar History lewat route ini, bukan lewat symlink
     * public/storage, supaya gambar selalu muncul di semua setup.
     */
    public function show(string $filename): BinaryFileResponse
    {
        $path = $this->pathOrAbort($filename);

        return response()->file(Storage::disk('local')->path($path), [
            'Content-Type' => str_ends_with($filename, '.png') ? 'image/png' : 'image/jpeg',
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }

    public function download(string $filename): StreamedResponse
    {
        $path = $this->pathOrAbort($filename);

        return Storage::disk('local')->download($path, $filename);
    }

    public function destroy(string $filename): RedirectResponse
    {
        Storage::disk('local')->delete($this->pathOrAbort($filename));

        return redirect()->route('history')->with('success', 'Foto dihapus dari History.');
    }

    private function describe(string $filename): object
    {
        preg_match(self::FILENAME_PATTERN, $filename, $matches);
        $frame = (int) $matches[3];

        return (object) [
            'filename' => $filename,
            'frame' => $frame,
            'frame_name' => config("photobooth.frames.{$frame}.name", 'Frame '.$frame),
            'created_at' => Carbon::createFromFormat('YmdHis', $matches[1].$matches[2]),
            'url' => route('photos.show', $filename),
        ];
    }

    private function pathOrAbort(string $filename): string
    {
        abort_unless(preg_match(self::FILENAME_PATTERN, $filename), 404);

        $path = self::DIRECTORY.'/'.$filename;
        abort_unless(Storage::disk('local')->exists($path), 404);

        return $path;
    }
}
