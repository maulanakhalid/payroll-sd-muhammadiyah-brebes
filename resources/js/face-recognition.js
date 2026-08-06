import * as faceapi from '@vladmandic/face-api';

const MODEL_URL = '/models';
let modelsLoaded = null;

export function loadFaceModels() {
    if (! modelsLoaded) {
        modelsLoaded = Promise.all([
            faceapi.nets.tinyFaceDetector.loadFromUri(MODEL_URL),
            faceapi.nets.faceLandmark68Net.loadFromUri(MODEL_URL),
            faceapi.nets.faceRecognitionNet.loadFromUri(MODEL_URL),
        ]);
    }

    return modelsLoaded;
}

/**
 * Detects faces in a media element (video or canvas) and returns a result
 * describing how many faces were found, plus the 128-length descriptor
 * when exactly one face is present.
 */
export async function detectFace(mediaElement) {
    const detections = await faceapi
        .detectAllFaces(mediaElement, new faceapi.TinyFaceDetectorOptions())
        .withFaceLandmarks()
        .withFaceDescriptors();

    if (detections.length === 0) {
        return { status: 'none' };
    }

    if (detections.length > 1) {
        return { status: 'multiple' };
    }

    return { status: 'ok', descriptor: Array.from(detections[0].descriptor) };
}

/**
 * Lightweight per-frame detection for liveness: only detector + landmarks,
 * without the (heavier) recognition descriptor.
 */
export async function detectEyes(mediaElement) {
    const detection = await faceapi
        .detectSingleFace(mediaElement, new faceapi.TinyFaceDetectorOptions())
        .withFaceLandmarks();

    if (! detection) {
        return null;
    }

    return {
        leftEye: detection.landmarks.getLeftEye(),
        rightEye: detection.landmarks.getRightEye(),
    };
}

/**
 * Eye Aspect Ratio — drops sharply when the eye closes (a blink).
 */
export function eyeAspectRatio(eye) {
    const dist = (a, b) => Math.hypot(a.x - b.x, a.y - b.y);

    return (dist(eye[1], eye[5]) + dist(eye[2], eye[4])) / (2 * dist(eye[0], eye[3]));
}

export function euclideanDistance(a, b) {
    let sum = 0;

    for (let i = 0; i < a.length; i++) {
        sum += (a[i] - b[i]) ** 2;
    }

    return Math.sqrt(sum);
}

export function averageDescriptors(descriptors) {
    const length = descriptors[0].length;
    const average = new Array(length).fill(0);

    for (const descriptor of descriptors) {
        for (let i = 0; i < length; i++) {
            average[i] += descriptor[i] / descriptors.length;
        }
    }

    return average;
}
