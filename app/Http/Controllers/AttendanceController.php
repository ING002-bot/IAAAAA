<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use App\Models\Attendance;
use App\Models\User;
use Carbon\Carbon;

class AttendanceController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth')->only([
            'showFaceRegister',
            'storeFaceRegister',
            'showMarker',
            'mark',
            'checkStatus',
        ]);
    }

    public function showFaceRegister()
    {
        return view('attendance.register_face');
    }

    public function storeFaceRegister(Request $request)
    {
        $request->validate([
            'photo_base64' => 'required|string',
            'descriptor'   => 'required',
        ]);

        $user = $request->user();
        $img = base64_decode(
            preg_replace('#^data:image/\w+;base64,#i', '', $request->photo_base64)
        );
        $filename = 'references/' . $user->id . '_' . time() . '.png';
        Storage::disk('public')->put($filename, $img);

        $user->update([
            'reference_image'      => $filename,
            'reference_descriptor' => json_decode($request->descriptor, true),
        ]);

        return redirect()->route('attendance.marker')
                         ->with('success', 'Rostro registrado correctamente.');
    }

    public function showMarker()
    {
        return view('attendance.marker');
    }

    public function mark(Request $request)
    {
        $request->validate([
            'photo_base64' => 'required|string',
            'matched_id'   => 'required|exists:users,id',
        ]);

        $userId = (int) $request->matched_id;
        $today = Carbon::today()->toDateString();

        $existing = Attendance::where('user_id', $userId)
            ->whereDate('clock_in_at', $today)
            ->latest('clock_in_at')
            ->first();

        $img = base64_decode(
            preg_replace('#^data:image/\w+;base64,#i', '', $request->photo_base64)
        );
        $filename = 'attendance/' . $userId . '_' . time() . '.png';
        Storage::disk('public')->put($filename, $img);

        if (!$existing) {
            Attendance::create([
                'user_id'     => $userId,
                'clock_in_at' => now(),
                'photo_path'  => $filename,
            ]);

            return redirect()->route('attendance.marker')
                             ->with('success', '¡Entrada registrada correctamente!');
        }

        if (!$existing->clock_out_at) {
            $existing->update(['clock_out_at' => now()]);
            return redirect()->route('attendance.marker')
                             ->with('success', '¡Salida registrada correctamente!');
        }

        return redirect()->route('attendance.marker')
                         ->with('error', 'Ya registraste entrada y salida hoy.');
    }

    /**
     * Endpoint JSON para que JS diga si el usuario ya marcó entrada/salida.
     * Laravel automáticamente resuelve {user} a modelo User gracias a Route Model Binding
     * (como en docs oficiales Laravel: basta con usar "{user}" y tipificar como User)
     * :contentReference[oaicite:1]{index=1}
     */
    public function checkStatus(Request $request)
    {
        $user = $request->user(); // obtenemos el usuario autenticado
        $today = Carbon::today()->toDateString();

        $att = Attendance::where('user_id', $user->id)
            ->whereDate('clock_in_at', $today)
            ->latest('clock_in_at')
            ->first();

        return response()->json([
        'hasClockedIn'  => (bool) $att,
        'hasClockedOut' => (bool) ($att && $att->clock_out_at),
        'status' => $att ? ($att->clock_out_at ? 'both_done' : 'awaiting_clock_out') : 'not_marked',
        ]);
    }


    /**
     * Data JSON para face-api: solo usuarios con descriptor registrado.
     */
    public function getUsersWithDescriptor()
    {
        $users = User::whereNotNull('reference_descriptor')
            ->select(['id', 'name', 'reference_descriptor'])
            ->get();

        // Laravel serializa automáticamente a JSON
        return $users;
    }
}
