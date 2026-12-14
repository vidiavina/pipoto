<?php

namespace App\Http\Controllers;

use App\Models\Photo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PhotoController extends Controller
{
    public function index(): View
    {
        return view('history', [
            'photos' => Photo::latest()->get(),
        ]);
    }

    /**
     * Simpan hasil photobooth (PNG hasil gabungan foto + frame dari browser)
     * ke storage dan catat di database supaya muncul di halaman History.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'frame' => ['required', 'integer', 'in:'.implode(',', array_keys(config('photobooth.frames')))],
            'image' => ['required', 'string'],
        ]);

        $binary = $this->decodePngDataUrl($validated['image']);

        if ($binary === null) {
            return response()->json([
                'message' => 'Gambar tidak valid. Hasil foto harus berupa PNG.',
            ], 422);
        }

        $path = 'photos/pipoto-'.now()->format('Ymd-His').'-'.Str::random(6).'.png';
        Storage::disk('public')->put($path, $binary);

        $photo = Photo::create([
            'frame' => $validated['frame'],
            'path' => $path,
        ]);

        return response()->json([
            'message' => 'Foto tersimpan di History.',
            'id' => $photo->id,
            'url' => $photo->url,
            'history_url' => route('history'),
        ], 201);
    }

    public function download(Photo $photo): StreamedResponse
    {
        abort_unless(Storage::disk('public')->exists($photo->path), 404);

        return Storage::disk('public')->download($photo->path, basename($photo->path));
    }

    public function destroy(Photo $photo): RedirectResponse
    {
        Storage::disk('public')->delete($photo->path);
        $photo->delete();

        return redirect()->route('history')->with('success', 'Foto dihapus dari History.');
    }

    private function decodePngDataUrl(string $dataUrl): ?string
    {
        if (! Str::startsWith($dataUrl, 'data:image/png;base64,')) {
            return null;
        }

        $binary = base64_decode(Str::after($dataUrl, 'data:image/png;base64,'), true);

        // Tolak file kosong / terlalu besar (maks. 8 MB) dan yang bukan PNG asli.
        if ($binary === false || strlen($binary) === 0 || strlen($binary) > 8 * 1024 * 1024) {
            return null;
        }

        if (! Str::startsWith($binary, "\x89PNG\r\n\x1a\n")) {
            return null;
        }

        return $binary;
    }
}
