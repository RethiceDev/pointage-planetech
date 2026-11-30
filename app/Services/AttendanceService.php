<?php

namespace App\Services;

use App\Exceptions\AttendanceException;
use App\Models\Attendance;
use App\Models\AttendanceSetting;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

class AttendanceService
{
    /**
     * Enregistre une arrivée, un départ, ou détecte un doublon, pour la journée en cours.
     *
     * type = check_in  : première arrivée du jour enregistrée
     * type = check_out : départ enregistré (délai minimal écoulé)
     * type = duplicate : scan redondant, rien n'est modifié (arrivée déjà enregistrée / journée complète)
     *
     * @return array{type:string,status:?string,time:string,message:string}
     * @throws AttendanceException
     */
    public function record(User $user, string $method): array
    {
        $now = now();
        $today = $now->toDateString();

        try {
            // 3 tentatives : couvre un éventuel deadlock MySQL lors de deux scans simultanés
            return DB::transaction(fn () => $this->recordInTransaction($user, $method, $now, $today), 3);
        } catch (UniqueConstraintViolationException) {
            // Deux requêtes simultanées : l'autre vient de créer l'arrivée (contrainte unique user_id + date)
            $attendance = Attendance::where('user_id', $user->id)->whereDate('date', $today)->first();

            if ($attendance) {
                return $this->duplicate($attendance);
            }

            throw new AttendanceException("Impossible d'enregistrer votre pointage. Veuillez rescanner le QR code.");
        }
    }

    private function recordInTransaction(User $user, string $method, $now, string $today): array
    {
        $setting = AttendanceSetting::current();

        $attendance = Attendance::where('user_id', $user->id)
            ->whereDate('date', $today)
            ->lockForUpdate()
            ->first();

        // 1) Pas encore d'arrivée aujourd'hui -> CHECK-IN
        if (! $attendance) {
            $status = $now->format('H:i') > substr((string) $setting->late_time, 0, 5) ? 'late' : 'on_time';

            Attendance::create([
                'user_id'         => $user->id,
                'date'            => $today,
                'check_in_at'     => $now,
                'status'          => $status,
                'check_in_method' => $method,
            ]);

            return [
                'type'    => 'check_in',
                'status'  => $status,
                'time'    => $now->format('H:i'),
                'message' => 'Arrivée enregistrée à '.$now->format('H:i').' — '
                    .($status === 'late' ? 'en retard.' : "à l'heure."),
            ];
        }

        // 2) Journée déjà complète -> doublon
        if ($attendance->check_out_at) {
            return $this->duplicate($attendance);
        }

        // 3) Délai minimal avant de considérer un second scan comme un départ
        $minutes = abs($attendance->check_in_at->diffInMinutes($now));

        if ($minutes < (int) config('attendance.checkout_min_minutes')) {
            return $this->duplicate($attendance);
        }

        // 4) CHECK-OUT
        $attendance->update([
            'check_out_at'     => $now,
            'check_out_method' => $method,
        ]);

        return [
            'type'    => 'check_out',
            'status'  => $attendance->status,
            'time'    => $now->format('H:i'),
            'message' => 'Départ enregistré à '.$now->format('H:i').'. À bientôt !',
        ];
    }

    /** Scan redondant : on ne modifie rien et on renvoie l'état existant. */
    private function duplicate(Attendance $attendance): array
    {
        $message = $attendance->check_out_at
            ? 'Votre journée est déjà complète : arrivée à '.$attendance->check_in_at->format('H:i')
                .', départ à '.$attendance->check_out_at->format('H:i').'.'
            : 'Votre arrivée est déjà enregistrée à '.$attendance->check_in_at->format('H:i').'.';

        return [
            'type'    => 'duplicate',
            'status'  => $attendance->status,
            'time'    => $attendance->check_in_at->format('H:i'),
            'message' => $message,
        ];
    }
}
