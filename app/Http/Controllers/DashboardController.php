<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\AttendanceSetting;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'date'        => 'nullable|date',
            'employee_id' => 'nullable|integer|exists:users,id',
        ]);

        $date = Carbon::parse($request->query('date', today()->toDateString()))->toDateString();
        $employeeId = $request->query('employee_id');

        $employees = User::where('role', 'employee')->orderBy('name')->get();
        $attendances = Attendance::whereDate('date', $date)->get()->keyBy('user_id');

        $stats = [
            'total'   => $employees->count(),
            'present' => $employees->filter(fn ($u) => $attendances->has($u->id))->count(),
            'late'    => $employees->filter(fn ($u) => $attendances->get($u->id)?->status === 'late')->count(),
        ];
        $stats['absent'] = $stats['total'] - $stats['present'];

        $rows = $employees
            ->when($employeeId, fn ($c) => $c->where('id', (int) $employeeId))
            ->map(fn ($u) => ['user' => $u, 'attendance' => $attendances->get($u->id)])
            ->values();

        return view('dashboard', [
            'date'       => $date,
            'isToday'    => $date === today()->toDateString(),
            'employeeId' => $employeeId,
            'employees'  => $employees,
            'rows'       => $rows,
            'stats'      => $stats,
            'setting'    => AttendanceSetting::current(),
        ]);
    }

    public function updateSettings(Request $request)
    {
        $data = $request->validate([
            'office_latitude'  => 'required|numeric|between:-90,90',
            'office_longitude' => 'required|numeric|between:-180,180',
            'radius_m'         => 'required|integer|min:10|max:5000',
            'max_accuracy_m'   => 'required|integer|min:10|max:500',
            'late_time'        => 'required|date_format:H:i',
        ]);

        $data['late_time'] .= ':00';

        AttendanceSetting::current()->update($data);

        return back()->with('status', 'Paramètres enregistrés.');
    }
}
