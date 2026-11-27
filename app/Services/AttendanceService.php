<?php

namespace App\Services;

use App\Exceptions\AttendanceException;
use App\Models\Attendance;
use App\Models\AttendanceSetting;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class AttendanceService
{
    /**
     * Enregistre une arrivée ou un départ pour la journée en cours.
     *
     * @return array{type:string,status:?string,time:string,message:string}
     */
    public function record(User $user, string $method, ?float $distance = null): array
    {
        $setting = AttendanceSetting::current();
        $now = now();
        $today = $now->toDateString();

        return DB::transaction(function () use ($user, $method, $distance, $setting, $now, $today) {
            $attendance = Attendance::where('user_id', $user->id)
                ->whereDate('date', $today)
                ->lockForUpdate()
                ->first();

            // 1) Pas encore d'arrivée aujourd'hui -> CHECK-IN
            if (! $attendance) {
                $status = $now->format('H:i') > substr($setting->late_time, 0, 5) ? 'late' : 'on_time';

                Attendance::create([
                    'user_id'           => $user->id,
                    'date'              => $today,
                    'check_in_at'       => $now,
                    'status'            => $status,
                    'check_in_method'   => $method,
                    'check_in_distance' => $distance,
                ]);

                return [
                    'type'    => 'check_in',
                    'status'  => $status,
                    'time'    => $now->format('H:i'),
                    'message' => 'Arrivée enregistrée à '.$now->format('H:i').' — '
                        .($status === 'late' ? 'en retard.' : "à l'heure."),
                ];
            }

            // 2) Journée déjà complète
            if ($attendance->check_out_at) {
                throw new AttendanceException(
                    'Votre journée est déjà complète (arrivée '.$attendance->check_in_at->format('H:i')
                    .', départ '.$attendance->check_out_at->format('H:i').').'
                );
            }

            // 3) Anti double-scan : délai minimal entre arrivée et départ
            $minutes = abs($attendance->check_in_at->diffInMinutes($now));
            if ($minutes < config('attendance.min_minutes_between_scans')) {
                throw new AttendanceException(
                    'Arrivée déjà enregistrée à '.$attendance->check_in_at->format('H:i')
                    .'. Le départ ne peut être pointé que quelques minutes plus tard.'
                );
            }

            // 4) CHECK-OUT
            $attendance->update([
                'check_out_at'       => $now,
                'check_out_method'   => $method,
                'check_out_distance' => $distance,
            ]);

            return [
                'type'    => 'check_out',
                'status'  => $attendance->status,
                'time'    => $now->format('H:i'),
                'message' => 'Départ enregistré à '.$now->format('H:i').'. À bientôt !',
            ];
        });
    }
}
