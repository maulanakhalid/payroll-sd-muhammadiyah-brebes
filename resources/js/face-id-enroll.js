import { loadFaceModels, detectFace, averageDescriptors } from './face-recognition';
import { alertError } from './alerts';

const TARGET_FRAMES = 5;
const CAPTURE_INTERVAL_MS = 700;

document.addEventListener('DOMContentLoaded', () => {
    const video = document.getElementById('enroll-camera');
    const placeholder = document.getElementById('enroll-placeholder');
    const oval = document.getElementById('enroll-oval');
    const status = document.getElementById('enroll-status');
    const progress = document.getElementById('enroll-progress');
    const errorBox = document.getElementById('enroll-error');
    const form = document.getElementById('enroll-form');
    const descriptorInput = document.getElementById('enroll-descriptor');
    const submitButton = document.getElementById('enroll-submit');

    if (! video) {
        return;
    }

    const collected = [];
    let cameraReady = false;
    let modelsReady = false;
    let captureTimer = null;

    const showError = message => {
        errorBox.textContent = message;
        errorBox.classList.remove('hidden');
        alertError('Terjadi kendala', message);
    };

    const setOvalState = state => {
        oval.classList.remove('ring-white/25', 'ring-emerald-400/70', 'ring-amber-400/70');
        oval.classList.add({
            idle: 'ring-white/25',
            good: 'ring-emerald-400/70',
            warn: 'ring-amber-400/70',
        }[state]);
    };

    const maybeStart = () => {
        if (cameraReady && modelsReady) {
            placeholder.classList.add('hidden');
            captureTimer = window.setInterval(captureTick, CAPTURE_INTERVAL_MS);
        }
    };

    navigator.mediaDevices?.getUserMedia({ video: { facingMode: 'user', width: { ideal: 640 } }, audio: false })
        .then(stream => {
            video.srcObject = stream;
            video.onloadedmetadata = () => {
                cameraReady = true;
                maybeStart();
            };
        })
        .catch(() => showError('Kamera tidak dapat diakses. Izinkan akses kamera pada browser, lalu muat ulang halaman.'));

    loadFaceModels()
        .then(() => {
            modelsReady = true;
            maybeStart();
        })
        .catch(() => showError('Model pengenalan wajah gagal dimuat. Muat ulang halaman untuk mencoba lagi.'));

    async function captureTick() {
        const result = await detectFace(video);

        if (result.status === 'none') {
            setOvalState('warn');
            status.textContent = 'Wajah belum terdeteksi, dekatkan ke kamera';
            return;
        }

        if (result.status === 'multiple') {
            setOvalState('warn');
            status.textContent = 'Hanya boleh satu wajah dalam bingkai';
            return;
        }

        setOvalState('good');
        collected.push(result.descriptor);
        progress.style.width = Math.round((collected.length / TARGET_FRAMES) * 100) + '%';
        status.textContent = `Merekam wajah... (${collected.length}/${TARGET_FRAMES})`;

        if (collected.length >= TARGET_FRAMES) {
            window.clearInterval(captureTimer);
            finalizeCapture();
        }
    }

    function finalizeCapture() {
        const average = averageDescriptors(collected);
        descriptorInput.value = JSON.stringify(average);
        status.textContent = 'Wajah berhasil direkam. Tekan tombol di bawah untuk menyelesaikan.';
        submitButton.disabled = false;

        video.srcObject?.getTracks().forEach(track => track.stop());
    }

    form.addEventListener('submit', () => {
        submitButton.disabled = true;
        submitButton.textContent = 'Menyimpan...';
    });
});
