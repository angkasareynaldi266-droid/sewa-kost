// Registrasi wajah online: ambil 5 pose via webcam, kirim ke server (PHP -> Face Service).
(function () {
    const POSES = [
        { key: 'depan',       label: 'Menghadap Depan',     hint: 'Tatap kamera lurus, wajah penuh.' },
        { key: 'kiri',        label: 'Menengok Kiri 45°',   hint: 'Putar kepala ke kiri ~45°.' },
        { key: 'kanan',       label: 'Menengok Kanan 45°',  hint: 'Putar kepala ke kanan ~45°.' },
        { key: 'senyum',      label: 'Tersenyum',           hint: 'Menghadap depan sambil tersenyum.' },
        { key: 'pencahayaan', label: 'Pencahayaan Berbeda', hint: 'Menghadap depan, ubah sedikit pencahayaan.' },
    ];

    const root     = document.querySelector('.reg-grid');
    if (!root) return;
    const bookingId = root.dataset.booking;
    const csrf      = root.dataset.csrf;

    const video    = document.getElementById('reg-video');
    const canvas   = document.getElementById('reg-canvas');
    const camMsg   = document.getElementById('reg-cam-msg');
    const progress = document.getElementById('reg-progress');
    const poseLabel = document.getElementById('reg-pose-label');
    const poseHint = document.getElementById('reg-pose-hint');
    const statusEl = document.getElementById('reg-status');
    const btnStart = document.getElementById('reg-start');
    const btnCap   = document.getElementById('reg-capture');
    const btnRetake = document.getElementById('reg-retake');
    const thumbs   = document.getElementById('reg-thumbs');
    const doneBox  = document.getElementById('reg-done');

    let index = 0;
    let stream = null;
    let busy = false;

    function setStatus(msg, type) {
        statusEl.textContent = msg || '';
        statusEl.className = 'reg-status' + (type ? ' reg-status--' + type : '');
    }

    function showPose() {
        if (index >= POSES.length) return finish();
        const p = POSES[index];
        progress.textContent = index + ' / ' + POSES.length;
        poseLabel.textContent = (index + 1) + '. ' + p.label;
        poseHint.textContent = p.hint;
    }

    async function start() {
        try {
            stream = await navigator.mediaDevices.getUserMedia({ video: { width: 640, height: 480 }, audio: false });
            video.srcObject = stream;
            camMsg.hidden = true;
            btnStart.hidden = true;
            btnCap.hidden = false;
            showPose();
        } catch (err) {
            setStatus('Tidak dapat mengakses kamera: ' + err.message +
                ' (pastikan akses via localhost dan izinkan kamera).', 'error');
        }
    }

    function capture() {
        if (busy || index >= POSES.length) return;
        const w = video.videoWidth || 640, h = video.videoHeight || 480;
        canvas.width = w; canvas.height = h;
        canvas.getContext('2d').drawImage(video, 0, 0, w, h);
        const dataUrl = canvas.toDataURL('image/jpeg', 0.9);
        upload(POSES[index].key, dataUrl);
    }

    function upload(pose, dataUrl) {
        busy = true;
        btnCap.disabled = true;
        setStatus('Memproses foto...', 'info');

        const fd = new FormData();
        fd.append('_csrf', csrf);
        fd.append('booking_id', bookingId);
        fd.append('pose', pose);
        fd.append('image_base64', dataUrl);

        fetch('index.php?r=face_register', { method: 'POST', body: fd })
            .then(function (r) { return r.json(); })
            .then(function (res) {
                busy = false; btnCap.disabled = false;
                if (res && res.success) {
                    addThumb(dataUrl, POSES[index].label);
                    index++;
                    setStatus('Foto tersimpan.', 'success');
                    showPose();
                } else {
                    setStatus((res && res.message) ? res.message : 'Gagal menyimpan foto. Coba lagi.', 'error');
                    btnRetake.hidden = false;
                }
            })
            .catch(function () {
                busy = false; btnCap.disabled = false;
                setStatus('Gagal menghubungi server. Coba lagi.', 'error');
                btnRetake.hidden = false;
            });
    }

    function addThumb(dataUrl, label) {
        const li = document.createElement('li');
        const img = document.createElement('img');
        img.src = dataUrl; img.alt = label;
        li.appendChild(img);
        const span = document.createElement('span'); span.textContent = label;
        li.appendChild(span);
        thumbs.appendChild(li);
    }

    function finish() {
        progress.textContent = POSES.length + ' / ' + POSES.length;
        poseLabel.textContent = 'Selesai';
        poseHint.textContent = '';
        btnCap.hidden = true;
        btnRetake.hidden = true;
        setStatus('');
        doneBox.hidden = false;
        if (stream) stream.getTracks().forEach(function (t) { t.stop(); });
    }

    btnStart.addEventListener('click', start);
    btnCap.addEventListener('click', capture);
    btnRetake.addEventListener('click', function () { btnRetake.hidden = true; setStatus(''); });
})();
