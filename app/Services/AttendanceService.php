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
    /** Délai minimal (en minutes) entre l'arrivée et l'enregistrement du départ. */
    public const DEFAULT_CHECKOUT_MIN_MINUTES = 60;

    /**
     * Enregistre l'arrivée au 1er scan de la journée, le départ après le délai minimal,
     * ou bloque un double scan trop rapide / redondant.
     *
     * type = check_in  : 1er scan de la journée -> arrivée enregistrée
     * type = check_out : départ enregistré après le délai minimal
     * type = duplicate : scan trop proche de l'arrivée ou journée déjà complète
     *
     * @return array{type:string,status:?string,time:string,message:string}
     * @throws AttendanceException
     */
    public function record(User $user, string $method): array
    {
        $now = now();
        $today = $now->toDateString();

        try {
            return DB::transaction(fn () => $this->recordInTransaction($user, $method, $now, $today), 3);
        } catch (UniqueConstraintViolationException) {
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

        // 1) 1er scan de la journée : pas encore d'arrivée -> CHECK-IN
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

        // 2) Départ déjà enregistré aujourd'hui -> doublon
        if ($attendance->check_out_at) {
            return $this->duplicate($attendance);
        }

        // 3) Vérifier le décalage minimal entre l'arrivée et le départ
        $minMinutes = (int) (config('attendance.checkout_min_minutes') ?? self::DEFAULT_CHECKOUT_MIN_MINUTES);
        $elapsedMinutes = abs($attendance->check_in_at->diffInMinutes($now));

        if ($elapsedMinutes < $minMinutes) {
            $remaining = max(1, $minMinutes - $elapsedMinutes);

            return [
                'type'    => 'duplicate',
                'status'  => $attendance->status,
                'time'    => $attendance->check_in_at->format('H:i'),
                'message' => 'Arrivée déjà enregistrée à '.$attendance->check_in_at->format('H:i')
                    .". Le départ ne peut pas être enregistré tout de suite (réessayez dans {$remaining} min).",
            ];
        }

        // 4) Décalage respecté -> CHECK-OUT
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

    /** Scan redondant : journée déjà complète ou arrivée déjà enregistrée. */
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
