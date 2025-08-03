@extends('layouts.app')

@section('content')
<div class="container py-4">

    {{-- Mensajes flash del controlador --}}
    @if(session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @elseif(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <video id="video" width="320" height="240" autoplay muted playsinline
           style="border:1px solid #ddd; border-radius:4px; display:block; margin:0 auto;"></video>
    <canvas id="canvas" width="320" height="240" style="display:none;"></canvas>

    <div id="status" class="mt-3 text-center font-weight-bold">
        Iniciando cámara… espera el reconocimiento facial
    </div>

    <div class="text-center mt-3">
        <form id="attendance-form" action="{{ route('attendance.mark') }}" method="POST" style="display:none;">
            @csrf
            <input type="hidden" name="photo_base64" id="photo_att">
            <input type="hidden" name="matched_id" id="matched_id">
            <input type="hidden" name="is_clock_out" id="is_clock_out" value="0">
            <button type="submit" id="clock-out-btn" class="btn btn-primary" style="display:none;">
                Registrar salida manualmente
            </button>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/face-api.js@0.22.2/dist/face-api.min.js"></script>
<script>
(async () => {
    let usersData = [];
    try {
        const res = await fetch('{{ route('attendance.users_with_descriptor_json') }}', {
            headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
        });
        usersData = await res.json();
    } catch (err) {
        document.getElementById('status').innerText = 'Error al cargar usuarios: ' + err.message;
        return;
    }

    await Promise.all([
        faceapi.nets.tinyFaceDetector.loadFromUri('/models'),
        faceapi.nets.faceLandmark68Net.loadFromUri('/models'),
        faceapi.nets.faceRecognitionNet.loadFromUri('/models'),
    ]).catch(e => {
        document.getElementById('status').innerText = 'Error al cargar modelos: ' + e.message;
        return;
    });

    const labeled = usersData.map(u =>
        new faceapi.LabeledFaceDescriptors(
            `${u.id}:${u.name}`,
            [new Float32Array(u.reference_descriptor)]
        )
    );
    const matcher = new faceapi.FaceMatcher(labeled, 0.6);

    const video = document.getElementById('video');
    const canvas = document.getElementById('canvas');
    const statusDiv = document.getElementById('status');
    const form = document.getElementById('attendance-form');
    const photoInput = document.getElementById('photo_att');
    const matchedInput = document.getElementById('matched_id');
    const isClockOutInput = document.getElementById('is_clock_out');
    const clockOutBtn = document.getElementById('clock-out-btn');

    try {
        const stream = await navigator.mediaDevices.getUserMedia({ video: true });
        video.srcObject = stream;
        await video.play();
    } catch (err) {
        statusDiv.innerText = 'No se pudo usar la cámara: ' + err.message;
        return;
    }

    const checkUrlBase = '{{ url('attendance/check-status') }}';

    let detectionInterval;
    video.addEventListener('play', () => {
        detectionInterval = setInterval(async () => {
            canvas.getContext('2d').drawImage(video, 0, 0, canvas.width, canvas.height);

            const det = await faceapi
                .detectSingleFace(canvas, new faceapi.TinyFaceDetectorOptions())
                .withFaceLandmarks()
                .withFaceDescriptor()
                .catch(() => null);

            if (!det) {
                statusDiv.innerText = 'No se detecta rostro. Ajústalo frente a la cámara.';
                return;
            }

            const best = matcher.findBestMatch(det.descriptor);
            if (!best.label || best.label.startsWith('undefined')) {
                statusDiv.innerHTML = '<span class="text-danger">Rostro desconocido</span>';
                return;
            }

            clearInterval(detectionInterval);
            video.pause();

            const [userId, userName] = best.label.split(':');
            statusDiv.innerText = `Hola ${userName}, verificando estado…`;

            canvas.toBlob(async blob => {
                const b64 = await new Promise(r => {
                    const fr = new FileReader();
                    fr.onloadend = () => r(fr.result);
                    fr.readAsDataURL(blob);
                });
                photoInput.value = b64;
                matchedInput.value = userId;

                let checkData = { hasClockedIn: false, hasClockedOut: false };
                try {
                    const resp = await fetch(`${checkUrlBase}`, {
                        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
                    });
                    checkData = await resp.json();
                } catch (err) {
                    console.error(err);
                }

                if (!checkData.hasClockedIn) {
                    form.submit(); // registrar entrada
                } else if (checkData.hasClockedIn && !checkData.hasClockedOut) {
                    isClockOutInput.value = "1";
                    clockOutBtn.style.display = 'inline-block';
                    form.style.display = 'inline-block';
                    statusDiv.innerText = 'Ya detectamos tu entrada. Click abajo para registrar salida.';
                } else {
                    statusDiv.innerText = 'Ya marcaste entrada y salida hoy. ¡Buen trabajo!';
                }
            }, 'image/png');
        }, 1500);
    });
})();
</script>
@endsection
