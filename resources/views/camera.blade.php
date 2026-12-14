@extends('layouts.app')

@section('title', 'Pipoto Camera')
@section('body-class', 'page-camera')

@section('content')
    <section
        class="camera-page"
        id="photobooth"
        data-frames='@json($frames)'
        data-store-url="{{ route('photos.store') }}"
    >
        <div class="stage-wrap">
            <div class="stage" id="stage">
                <video id="cameraVideo" autoplay playsinline muted></video>

                <div class="stage-placeholder" id="stagePlaceholder">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9.2 4.5 7.7 6H5.5A2.5 2.5 0 0 0 3 8.5v8A2.5 2.5 0 0 0 5.5 19h13a2.5 2.5 0 0 0 2.5-2.5v-8A2.5 2.5 0 0 0 18.5 6h-2.2l-1.5-1.5a2 2 0 0 0-1.4-.6H10.6a2 2 0 0 0-1.4.6ZM12 17a4.25 4.25 0 1 1 0-8.5 4.25 4.25 0 0 1 0 8.5Zm0-2a2.25 2.25 0 1 0 0-4.5 2.25 2.25 0 0 0 0 4.5Z"/></svg>
                    <p id="cameraMessage">Kamera belum menyala.</p>
                    <button type="button" class="btn btn-pink" id="startCameraBtn">Nyalakan Kamera</button>
                </div>

                <div class="countdown" id="countdown" hidden>3</div>
                <div class="flash" id="flash"></div>

                <div class="shot-dots" id="shotDots" aria-label="Progres foto">
                    <span></span><span></span><span></span>
                </div>
            </div>
        </div>

        <p class="status" id="status" role="status" aria-live="polite">
            Pilih frame, lalu tekan tombol kamera untuk mulai. Kamu akan difoto 3 kali.
        </p>

        <div class="panel" id="framePanel" hidden>
            <h2>Choose Frame</h2>
            <div class="frame-list" role="radiogroup" aria-label="Pilihan frame">
                @foreach ($frames as $id => $frame)
                    <button
                        type="button"
                        class="frame-option"
                        role="radio"
                        aria-checked="false"
                        data-frame-id="{{ $id }}"
                    >
                        <img src="{{ asset($frame['image']) }}" alt="Frame {{ $frame['name'] }}">
                        <span>{{ $frame['name'] }}</span>
                    </button>
                @endforeach
            </div>
        </div>

        <div class="panel panel-settings" id="settingsPanel" hidden>
            <h2>Settings</h2>
            <label class="check">
                <input type="checkbox" id="settingMirror" checked>
                <span class="check-box" aria-hidden="true"></span>
                Mirror
            </label>
            <label class="check">
                <input type="checkbox" id="settingFlash" checked>
                <span class="check-box" aria-hidden="true"></span>
                Flash
            </label>
            <label class="check">
                <input type="checkbox" id="settingSquare">
                <span class="check-box" aria-hidden="true"></span>
                Square
            </label>
            <label class="timer-label">
                Timer
                <select id="settingTimer">
                    <option value="3" selected>3 detik</option>
                    <option value="5">5 detik</option>
                    <option value="10">10 detik</option>
                </select>
            </label>
        </div>

        <div class="camera-controls">
            <button type="button" class="btn btn-square" id="settingsBtn" aria-expanded="false" aria-controls="settingsPanel" title="Settings">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M19.4 13a7.6 7.6 0 0 0 0-2l2-1.6-2-3.4-2.4 1a7.7 7.7 0 0 0-1.7-1L14.9 3h-4l-.4 2.6a7.7 7.7 0 0 0-1.7 1l-2.4-1-2 3.4L6.4 11a7.6 7.6 0 0 0 0 2l-2 1.6 2 3.4 2.4-1a7.7 7.7 0 0 0 1.7 1l.4 2.6h4l.4-2.6a7.7 7.7 0 0 0 1.7-1l2.4 1 2-3.4-2-1.6ZM12 15.5A3.5 3.5 0 1 1 12 8.5a3.5 3.5 0 0 1 0 7Z"/></svg>
                <span class="sr-only">Settings</span>
            </button>

            <button type="button" class="btn btn-choose" id="chooseFrameBtn" aria-expanded="false" aria-controls="framePanel">
                Choose Frame
            </button>

            <button type="button" class="btn btn-shutter" id="shutterBtn" title="Ambil foto" disabled>
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9.2 4.5 7.7 6H5.5A2.5 2.5 0 0 0 3 8.5v8A2.5 2.5 0 0 0 5.5 19h13a2.5 2.5 0 0 0 2.5-2.5v-8A2.5 2.5 0 0 0 18.5 6h-2.2l-1.5-1.5a2 2 0 0 0-1.4-.6H10.6a2 2 0 0 0-1.4.6ZM12 17a4.25 4.25 0 1 1 0-8.5 4.25 4.25 0 0 1 0 8.5Zm0-2a2.25 2.25 0 1 0 0-4.5 2.25 2.25 0 0 0 0 4.5ZM6.4 9.6a1 1 0 1 0 0-2 1 1 0 0 0 0 2Z"/></svg>
                <span class="sr-only">Ambil foto</span>
            </button>
        </div>

        <div class="upload-row">
            <span>Nggak bisa pakai kamera?</span>
            <label class="upload-link" for="uploadInput">Upload 3 foto</label>
            <input type="file" id="uploadInput" accept="image/*" multiple hidden>
        </div>

        <section class="result" id="result" hidden>
            <h2>Hasilnya jadi!</h2>
            <img id="resultImage" alt="Hasil strip photobooth kamu">
            <div class="result-actions">
                <a class="btn btn-pink" id="downloadBtn" href="#" download="pipoto.png">Download PNG</a>
                <button type="button" class="btn btn-brown" id="saveBtn">Simpan ke History</button>
                <button type="button" class="btn btn-soft" id="retakeBtn">Foto Lagi</button>
            </div>
            <p class="status" id="saveStatus" role="status" aria-live="polite"></p>
        </section>
    </section>
@endsection

@push('scripts')
    <script src="{{ asset('js/photobooth.js') }}?v={{ @filemtime(public_path('js/photobooth.js')) ?: 1 }}" defer></script>
@endpush
