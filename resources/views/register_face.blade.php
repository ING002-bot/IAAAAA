{{-- resources/views/register_face.blade.php --}}

@extends('layouts.app')

@section('content')
<div class="container">
    <h1>Registrar mi rostro 🤳</h1>
    <p>Inicia tu cámara y mira directamente al frente. Luego guarda.</p>
    <video id="video" width="320" height="240" autoplay muted></video>
    <canvas id="canvas" width="320" height="240" style="display:none;"></canvas>
    <button id="btn-capture" class="btn btn-primary mt-2">Capturar y registrar rostro</button>

    <form id="register-form" action="{{ route('face.register.store') }}" method="POST" style="display: none;">
        @csrf
        <input type="hidden" name="photo_base64" id="photo_input">
        <input type="hidden" name="descriptor" id="descriptor_input">
    </form>

    <x-alerts />
</div>

{{-- Carga face-api.js desde CDN sin necesidad de npm --}}
<script src="https://cdn.jsdelivr.net/npm/face-api.js@0.22.2/dist/face-api.min.js"></script>

<script>
(async () => {
    await Promise.all([
        faceapi.nets.tinyFaceDetector.loadFromUri('/models'),
        faceapi.nets.faceLandmark68Net.loadFromUri('/models'),
        faceapi.nets.faceRecognitionNet.loadFromUri('/models')
    ]);

    const video = document.getElementById('video');
    const canvas = document.getElementById('canvas');
    const context = canvas.getContext('2d');
    const captureBtn = document.getElementById('btn-capture');

    const startCamera = async () => {
        window.stream = await navigator.mediaDevices.getUserMedia({ video: true });
        video.srcObject = window.stream;
    };
    await startCamera();

    captureBtn.addEventListener('click', async () => {
        context.drawImage(video, 0, 0, canvas.width, canvas.height);
        const imageData = canvas.toDataURL('image/png');
        const detection = await faceapi
            .detectSingleFace(canvas, new faceapi.TinyFaceDetectorOptions())
            .withFaceLandmarks()
            .withFaceDescriptor();

        if (!detection) {
            alert('No se detectó sonar tu rostro. Intenta de nuevo.');
            return;
        }

        document.getElementById('photo_input').value = imageData;
        document.getElementById('descriptor_input').value = JSON.stringify(detection.descriptor);

        document.getElementById('register-form').submit();
    });
})();
</script>
@endsection
