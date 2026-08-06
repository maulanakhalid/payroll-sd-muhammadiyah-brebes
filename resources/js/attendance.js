import { loadFaceModels, detectFace, detectEyes, eyeAspectRatio, euclideanDistance } from './face-recognition';
import { alertError } from './alerts';

const EAR_CLOSED = 0.23;
const EAR_OPEN = 0.30;
const LIVENESS_INTERVAL_MS = 300;

document.addEventListener('DOMContentLoaded', () => {
    const video = document.getElementById('camera');
    const form = document.getElementById('attendance-form');
    const canvas = document.getElementById('canvas');
    const preview = document.getElementById('preview');
    const capture = document.getElementById('capture-button');
    const retake = document.getElementById('retake-button');
    const submit = document.getElementById('submit-button');
    const placeholder = document.getElementById('camera-placeholder');
    const locationStatus = document.getElementById('location-status');
    const errorBox = document.getElementById('device-error');

    if (! video) {
        return;
    }

    const registeredDescriptor = JSON.parse(form.dataset.faceDescriptor || 'null');
    const faceThreshold = parseFloat(form.dataset.faceThreshold || '0.5');
    const livenessStatus = document.getElementById('liveness-status');

    let cameraReady = false;
    let locationReady = false;
    let modelsReady = false;
    let blinkVerified = false;
    let eyesWereClosed = false;
    let livenessTimer = null;
    let livenessBusy = false;

    const updateReady = () => {
        capture.disabled = ! (cameraReady && locationReady && modelsReady && blinkVerified);
        if (! modelsReady) {
            capture.textContent = 'Menyiapkan validasi wajah...';
        } else if (! blinkVerified) {
            capture.textContent = 'Kedipkan mata untuk verifikasi';
        } else {
            capture.textContent = 'Ambil foto';
        }
    };
    const showError = message => {
        errorBox.textContent = message;
        errorBox.classList.remove('hidden');
    };
    const setLiveness = (tone, label) => {
        const colors = { wait: 'bg-amber-400 animate-pulse', ok: 'bg-emerald-400', bad: 'bg-red-400' };
        livenessStatus.innerHTML = `<span class="size-2 rounded-full ${colors[tone]}"></span> ${label}`;
    };

    const maybeStartLiveness = () => {
        if (! cameraReady || ! modelsReady || livenessTimer) {
            return;
        }

        setLiveness('wait', 'Kedipkan mata Anda...');
        livenessTimer = window.setInterval(async () => {
            if (livenessBusy) {
                return;
            }

            livenessBusy = true;
            try {
                const eyes = await detectEyes(video);

                if (! eyes) {
                    setLiveness('wait', 'Arahkan wajah ke kamera...');
                    return;
                }

                const ear = (eyeAspectRatio(eyes.leftEye) + eyeAspectRatio(eyes.rightEye)) / 2;

                if (ear < EAR_CLOSED) {
                    eyesWereClosed = true;
                } else if (eyesWereClosed && ear > EAR_OPEN) {
                    blinkVerified = true;
                    window.clearInterval(livenessTimer);
                    setLiveness('ok', 'Verifikasi kedipan berhasil');
                    updateReady();
                } else if (! eyesWereClosed) {
                    setLiveness('wait', 'Kedipkan mata Anda...');
                }
            } finally {
                livenessBusy = false;
            }
        }, LIVENESS_INTERVAL_MS);
    };

    updateReady();

    navigator.mediaDevices?.getUserMedia({ video: { facingMode: 'user', width: { ideal: 960 } }, audio: false })
        .then(stream => {
            video.srcObject = stream;
            video.onloadedmetadata = () => {
                cameraReady = true;
                placeholder.classList.add('hidden');
                updateReady();
                maybeStartLiveness();
            };
        })
        .catch(() => showError('Kamera tidak dapat diakses. Izinkan akses kamera pada browser, lalu muat ulang halaman.'));

    loadFaceModels()
        .then(() => {
            modelsReady = true;
            updateReady();
            maybeStartLiveness();
        })
        .catch(() => {
            setLiveness('bad', 'Verifikasi tidak tersedia');
            showError('Model validasi wajah gagal dimuat. Muat ulang halaman untuk mencoba lagi.');
        });

    navigator.geolocation?.getCurrentPosition(position => {
        document.getElementById('latitude').value = position.coords.latitude;
        document.getElementById('longitude').value = position.coords.longitude;
        locationReady = true;
        locationStatus.innerHTML = '<span class="size-2 rounded-full bg-emerald-400"></span> Lokasi ditemukan';
        updateReady();
    }, () => {
        locationStatus.innerHTML = '<span class="size-2 rounded-full bg-red-400"></span> Lokasi tidak tersedia';
        showError('Lokasi tidak dapat diakses. Aktifkan GPS dan izin lokasi, lalu muat ulang halaman.');
    }, { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 });

    capture.addEventListener('click', async () => {
        capture.disabled = true;
        errorBox.classList.add('hidden');

        const result = await detectFace(video);

        if (result.status === 'none') {
            alertError('Wajah tidak terdeteksi', 'Pastikan wajah menghadap kamera dengan pencahayaan cukup, lalu coba lagi.');
            capture.disabled = false;
            return;
        }

        if (result.status === 'multiple') {
            alertError('Lebih dari satu wajah', 'Pastikan hanya wajah Anda yang berada di depan kamera.');
            capture.disabled = false;
            return;
        }

        if (registeredDescriptor && euclideanDistance(registeredDescriptor, result.descriptor) > faceThreshold) {
            alertError('Wajah tidak cocok', 'Wajah yang terdeteksi tidak cocok dengan Face ID terdaftar. Presensi hanya dapat dilakukan oleh pemilik akun.');
            capture.disabled = false;
            return;
        }

        canvas.width = video.videoWidth;
        canvas.height = video.videoHeight;
        canvas.getContext('2d').drawImage(video, 0, 0);
        const photo = canvas.toDataURL('image/jpeg', .78);
        document.getElementById('photo').value = photo;
        document.getElementById('face_descriptor').value = JSON.stringify(result.descriptor);
        preview.src = photo;
        video.classList.add('hidden');
        preview.classList.remove('hidden');
        capture.classList.add('hidden');
        retake.classList.remove('hidden');
        submit.classList.remove('hidden');
        submit.disabled = false;
    });

    retake.addEventListener('click', () => {
        document.getElementById('photo').value = '';
        document.getElementById('face_descriptor').value = '';
        preview.classList.add('hidden');
        video.classList.remove('hidden');
        capture.classList.remove('hidden');
        capture.disabled = false;
        retake.classList.add('hidden');
        submit.classList.add('hidden');
    });
});
