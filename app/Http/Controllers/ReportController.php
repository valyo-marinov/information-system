<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Employee;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class ReportController extends Controller
{
    public function index()
    {
        // Проверка за достъп (ADMIN и MANAGER / ЗАС)
        $user = auth()->user();
        $account = ($user && !empty($user->email))
            ? DB::table('user_accounts')->whereRaw('LOWER(email) = ?', [mb_strtolower($user->email)])->first()
            : null;

        if (!$account || !in_array(strtoupper($account->role), ['ADMIN', 'MANAGER'], true)) {
            abort(403, 'Нямате достъп до справките.');
        }

        $today = Carbon::today()->format('Y-m-d');
        $currentMonth = Carbon::now()->month;
        $currentYear = Carbon::now()->year;

        // 1. Кой е в отпуск днес
        $onLeaveToday = DB::table('leave_requests')
            ->join('employees', 'leave_requests.employee_id', '=', 'employees.id')
            ->join('leave_types', 'leave_requests.leave_type_id', '=', 'leave_types.id')
            ->where('leave_requests.status', 'APPROVED')
            ->where('start_date', '<=', $today)
            ->where('end_date', '>=', $today)
            ->select('employees.first_name', 'employees.last_name', 'leave_types.name as leave_name', 'end_date')
            ->get();
          // Разбивка на отсъстващите днес по всички видове от leave_types
$onLeaveTodayByType = DB::table('leave_types')
    ->leftJoin('leave_requests', function ($join) use ($today) {
        $join->on('leave_types.id', '=', 'leave_requests.leave_type_id')
            ->whereRaw('LOWER(leave_requests.status) = ?', ['approved'])
            ->where('leave_requests.start_date', '<=', $today)
            ->where('leave_requests.end_date', '>=', $today);
    })
    ->select('leave_types.name', DB::raw('COUNT(leave_requests.id) as total'))
    ->groupBy('leave_types.id', 'leave_types.name')
    ->orderBy('leave_types.id')
    ->get();
        // 2. Оставащи дни платен отпуск по служители
        $leaveBalances = Employee::select('first_name', 'last_name', 'remaining_leave_days')
            ->where('is_active', 1)
            ->orderBy('remaining_leave_days', 'asc')
            ->get();

        // 3. Списък на служителите по отдел и статус + брой
        $employeesByDepartment = DB::table('employees')
            ->leftJoin('departments', 'employees.department_id', '=', 'departments.id')
            ->select('departments.name as dept_name', 'employees.is_active', DB::raw('count(*) as total'))
            ->groupBy('departments.name', 'employees.is_active')
            ->get();

        // 4. Месечна справка за присъствия (текущ месец)
        $monthlyAttendance = DB::table('attendance_records')
            ->join('employees', 'attendance_records.employee_id', '=', 'employees.id')
            ->whereMonth('attendance_records.date', $currentMonth)
            ->whereYear('attendance_records.date', $currentYear)
            ->select(
                'employees.first_name',
                'employees.last_name',
                DB::raw('COUNT(attendance_records.id) as days_present'),
                DB::raw('ROUND(COALESCE(SUM(TIMESTAMPDIFF(MINUTE, check_in, check_out)), 0) / 60, 1) as total_hours'),
                DB::raw("SUM(CASE WHEN attendance_records.status = 'REMOTE' THEN 1 ELSE 0 END) as remote_days")
            )
            ->groupBy('employees.id', 'employees.first_name', 'employees.last_name')
            ->get();

        // 5. Активни служители за формата за бързо отчитане на присъствие
        $employeesList = Employee::select('id', 'first_name', 'last_name')
            ->where('is_active', 1)
            ->orderBy('first_name')
            ->get();

    return view('reports.index', compact(
    'onLeaveToday',
    'onLeaveTodayByType',
    'leaveBalances',
    'employeesByDepartment',
    'monthlyAttendance',
    'employeesList',
    'today'
));
    }
}