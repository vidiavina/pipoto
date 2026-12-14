(() => {
    const root = document.getElementById('photobooth');
    if (!root) return;

    const frames = JSON.parse(root.dataset.frames);
    const storeUrl = root.dataset.storeUrl;
    const assetBase = document.currentScript.src.replace(/js\/photobooth\.js.*$/, '');
    const csrfToken = document.querySelector('meta[name="csrf-token"]').content;

    const stage = document.getElementById('stage');
    const video = document.getElementById('cameraVideo');
    const placeholder = document.getElementById('stagePlaceholder');
    const cameraMessage = document.getElementById('cameraMessage');
    const startCameraBtn = document.getElementById('startCameraBtn');
    const countdownEl = document.getElementById('countdown');
    const flashEl = document.getElementById('flash');
    const shotDots = [...document.querySelectorAll('#shotDots span')];
    const statusEl = document.getElementById('status');
    const framePanel = document.getElementById('framePanel');
    const settingsPanel = document.getElementById('settingsPanel');
    const chooseFrameBtn = document.getElementById('chooseFrameBtn');
    const settingsBtn = document.getElementById('settingsBtn');
    const shutterBtn = document.getElementById('shutterBtn');
    const uploadInput = document.getElementById('uploadInput');
    const resultSection = document.getElementById('result');
    const resultImage = document.getElementById('resultImage');
    const downloadBtn = document.getElementById('downloadBtn');
    const saveBtn = document.getElementById('saveBtn');
    const retakeBtn = document.getElementById('retakeBtn');
    const saveStatus = document.getElementById('saveStatus');

    const settingMirror = document.getElementById('settingMirror');
    const settingFlash = document.getElementById('settingFlash');
    const settingSquare = document.getElementById('settingSquare');
    const settingTimer = document.getElementById('settingTimer');

    const savedSettings = JSON.parse(localStorage.getItem('pipoto-settings') || '{}');
    settingMirror.checked = savedSettings.mirror !== false;
    settingFlash.checked = savedSettings.flash !== false;
    settingSquare.checked = savedSettings.square === true;
    settingTimer.value = String(savedSettings.timer || 3);

    let selectedFrameId = localStorage.getItem('pipoto-frame') || '1';
    if (!frames[selectedFrameId]) selectedFrameId = '1';

    let stream = null;
    let capturing = false;
    let resultDataUrl = null;
    let resultCanvas = null;
    let savedResult = false;

    const wait = (ms) => new Promise((resolve) => setTimeout(resolve, ms));

    function setStatus(message) {
        statusEl.textContent = message;
    }

    function saveSettings() {
        localStorage.setItem('pipoto-settings', JSON.stringify({
            mirror: settingMirror.checked,
            flash: settingFlash.checked,
            square: settingSquare.checked,
            timer: Number(settingTimer.value),
        }));
    }

    function applySettings() {
        video.classList.toggle('mirrored', settingMirror.checked);
        stage.classList.toggle('square', settingSquare.checked);
        saveSettings();
    }

    [settingMirror, settingFlash, settingSquare, settingTimer].forEach((input) => {
        input.addEventListener('change', applySettings);
    });
    applySettings();

    /* ---------- Pilih frame ---------- */

    function selectFrame(id, announce = true) {
        selectedFrameId = String(id);
        localStorage.setItem('pipoto-frame', selectedFrameId);

        document.querySelectorAll('.frame-option').forEach((option) => {
            const isSelected = option.dataset.frameId === selectedFrameId;
            option.classList.toggle('selected', isSelected);
            option.setAttribute('aria-checked', String(isSelected));
        });

        if (announce) {
            setStatus(`Frame "${frames[selectedFrameId].name}" dipilih. Tekan tombol kamera kalau sudah siap.`);
        }
    }

    document.querySelectorAll('.frame-option').forEach((option) => {
        option.addEventListener('click', () => selectFrame(option.dataset.frameId));
    });
    selectFrame(selectedFrameId, false);

    /* ---------- Panel ---------- */

    function togglePanel(panel, button, otherPanel, otherButton) {
        const willOpen = panel.hidden;
        panel.hidden = !willOpen;
        button.setAttribute('aria-expanded', String(willOpen));
        if (willOpen) {
            otherPanel.hidden = true;
            otherButton.setAttribute('aria-expanded', 'false');
        }
    }

    chooseFrameBtn.addEventListener('click', () =>
        togglePanel(framePanel, chooseFrameBtn, settingsPanel, settingsBtn));
    settingsBtn.addEventListener('click', () =>
        togglePanel(settingsPanel, settingsBtn, framePanel, chooseFrameBtn));

    /* ---------- Kamera ---------- */

    async function startCamera() {
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            cameraMessage.textContent =
                'Browser ini tidak mendukung kamera, atau halaman dibuka bukan dari localhost/HTTPS. Kamu tetap bisa upload 3 foto di bawah.';
            return;
        }

        try {
            stream = await navigator.mediaDevices.getUserMedia({
                video: { facingMode: 'user', width: { ideal: 1280 }, height: { ideal: 960 } },
                audio: false,
            });
            video.srcObject = stream;
            placeholder.hidden = true;
            shutterBtn.disabled = false;
            setStatus('Kamera menyala. Pilih frame, lalu tekan tombol kamera untuk mulai foto 3 kali.');
        } catch (error) {
            placeholder.hidden = false;
            shutterBtn.disabled = true;
            cameraMessage.textContent =
                'Kamera tidak bisa diakses. Izinkan akses kamera di browser, lalu coba lagi — atau upload 3 foto saja.';
        }
    }

    startCameraBtn.addEventListener('click', startCamera);
    startCamera();

    /* ---------- Ambil foto ---------- */

    function capturePhoto(slot) {
        const [slotX, slotY, slotW, slotH] = slot;
        const aspect = settingSquare.checked ? 1 : slotW / slotH;

        const canvas = document.createElement('canvas');
        canvas.width = 1080;
        canvas.height = Math.round(1080 / aspect);
        const ctx = canvas.getContext('2d');

        const sourceW = video.videoWidth;
        const sourceH = video.videoHeight;
        let cropW = sourceW;
        let cropH = sourceW / aspect;
        if (cropH > sourceH) {
            cropH = sourceH;
            cropW = sourceH * aspect;
        }
        const cropX = (sourceW - cropW) / 2;
        const cropY = (sourceH - cropH) / 2;

        if (settingFlash.checked) {
            ctx.filter = 'brightness(1.12) saturate(1.06)';
        }
        if (settingMirror.checked) {
            ctx.translate(canvas.width, 0);
            ctx.scale(-1, 1);
        }
        ctx.drawImage(video, cropX, cropY, cropW, cropH, 0, 0, canvas.width, canvas.height);

        return canvas;
    }

    async function runCountdown(seconds) {
        countdownEl.hidden = false;
        for (let n = seconds; n >= 1; n--) {
            countdownEl.textContent = n;
            countdownEl.classList.remove('pop');
            void countdownEl.offsetWidth; // restart animasi
            countdownEl.classList.add('pop');
            await wait(1000);
        }
        countdownEl.hidden = true;
    }

    function doFlash() {
        if (!settingFlash.checked) return;
        flashEl.classList.remove('go');
        void flashEl.offsetWidth;
        flashEl.classList.add('go');
    }

    function markDots(doneCount) {
        shotDots.forEach((dot, index) => dot.classList.toggle('done', index < doneCount));
    }

    shutterBtn.addEventListener('click', async () => {
        if (capturing || !stream) return;
        capturing = true;
        shutterBtn.disabled = true;
        resultSection.hidden = true;
        markDots(0);

        const frame = frames[selectedFrameId];
        const photos = [];

        try {
            for (let i = 0; i < 3; i++) {
                setStatus(`Foto ${i + 1} dari 3 — siap-siap, senyum!`);
                await runCountdown(Number(settingTimer.value));
                doFlash();
                photos.push(capturePhoto(frame.slots[i]));
                markDots(i + 1);
                await wait(650);
            }

            setStatus('Menggabungkan foto dengan frame…');
            await showResult(photos);
            setStatus('Jadi! Download hasilnya atau simpan ke History.');
        } finally {
            capturing = false;
            shutterBtn.disabled = false;
        }
    });

    /* ---------- Upload foto (alternatif tanpa kamera) ---------- */

    uploadInput.addEventListener('change', async () => {
        const files = [...uploadInput.files].slice(0, 3);
        if (files.length < 3) {
            setStatus('Pilih tepat 3 foto ya, biar strip-nya penuh.');
            uploadInput.value = '';
            return;
        }

        setStatus('Menggabungkan foto dengan frame…');
        const photos = await Promise.all(files.map(loadImageFile));
        markDots(3);
        await showResult(photos);
        setStatus('Jadi! Download hasilnya atau simpan ke History.');
        uploadInput.value = '';
    });

    function loadImageFile(file) {
        return new Promise((resolve, reject) => {
            const img = new Image();
            img.onload = () => {
                URL.revokeObjectURL(img.src);
                resolve(img);
            };
            img.onerror = reject;
            img.src = URL.createObjectURL(file);
        });
    }

    /* ---------- Gabungkan foto + frame ---------- */

    function loadImage(src) {
        return new Promise((resolve, reject) => {
            const img = new Image();
            img.onload = () => resolve(img);
            img.onerror = reject;
            img.src = src;
        });
    }

    function drawCover(ctx, image, x, y, w, h) {
        const sourceW = image.videoWidth || image.naturalWidth || image.width;
        const sourceH = image.videoHeight || image.naturalHeight || image.height;
        const scale = Math.max(w / sourceW, h / sourceH);
        const drawW = sourceW * scale;
        const drawH = sourceH * scale;
        ctx.drawImage(image, x + (w - drawW) / 2, y + (h - drawH) / 2, drawW, drawH);
    }

    async function showResult(photos) {
        const frame = frames[selectedFrameId];
        const canvas = document.createElement('canvas');
        canvas.width = 600;
        canvas.height = 1800;
        const ctx = canvas.getContext('2d');

        ctx.fillStyle = '#ffffff';
        ctx.fillRect(0, 0, canvas.width, canvas.height);

        frame.slots.forEach((slot, index) => {
            const [x, y, w, h] = slot;
            ctx.save();
            ctx.beginPath();
            ctx.rect(x, y, w, h);
            ctx.clip();
            drawCover(ctx, photos[index], x, y, w, h);
            ctx.restore();
        });

        const overlay = await loadImage(assetBase + frame.overlay);
        ctx.drawImage(overlay, 0, 0, canvas.width, canvas.height);

        resultCanvas = canvas;
        resultDataUrl = canvas.toDataURL('image/png');
        savedResult = false;
        saveBtn.disabled = false;
        saveBtn.textContent = 'Simpan ke History';
        saveStatus.textContent = '';

        resultImage.src = resultDataUrl;
        const stamp = new Date().toISOString().slice(0, 19).replace(/[:T]/g, '-');
        downloadBtn.href = resultDataUrl;
        downloadBtn.download = `pipoto-${stamp}.png`;

        resultSection.hidden = false;
        resultSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    /* ---------- Simpan & ulangi ---------- */

    saveBtn.addEventListener('click', async () => {
        if (!resultCanvas || savedResult) return;
        saveBtn.disabled = true;
        saveStatus.textContent = 'Menyimpan…';

        try {
            // Kirim sebagai file JPEG terkompres (multipart), bukan data URL
            // PNG raksasa, supaya tidak menabrak batas upload PHP di XAMPP.
            const blob = await new Promise((resolve) =>
                resultCanvas.toBlob(resolve, 'image/jpeg', 0.88));
            if (!blob) throw new Error('Browser gagal membuat file gambar.');

            const formData = new FormData();
            formData.append('frame', selectedFrameId);
            formData.append('image', blob, 'pipoto.jpg');

            const response = await fetch(storeUrl, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: formData,
            });

            const data = await response.json().catch(() => ({}));
            if (!response.ok) {
                throw new Error(data.message || `Server menjawab ${response.status}.`);
            }

            savedResult = true;
            saveBtn.textContent = 'Tersimpan ✓';
            saveStatus.innerHTML =
                `Foto tersimpan. Lihat di <a href="${data.history_url}">History</a>.`;
        } catch (error) {
            saveBtn.disabled = false;
            saveStatus.textContent = `Gagal menyimpan: ${error.message} Coba lagi ya.`;
        }
    });

    retakeBtn.addEventListener('click', () => {
        resultSection.hidden = true;
        markDots(0);
        setStatus('Siap foto lagi. Tekan tombol kamera untuk mulai.');
        stage.scrollIntoView({ behavior: 'smooth', block: 'center' });
    });
})();
