<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\Employee;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class LeaveCalendarController extends Controller
{
    private function getCurrentAccount()
    {
        $user = auth()->user();
        if (!$user || empty($user->email)) {
            return null;
        }

        return DB::table('user_accounts')
            ->whereRaw('LOWER(email) = ?', [mb_strtolower($user->email)])
            ->first();
    }

    public function index(Request $request)
    {
        $status = $request->input('status', 'all');
        $account = $this->getCurrentAccount();
        $currentEmployeeId = $account ? (int) $account->employee_id : 0;
        $isAdmin = $account && strtoupper($account->role) === 'ADMIN';
        $query = LeaveRequest::with(['employee', 'leaveType']);

        if ($status !== 'all') {
            $query->where('status', $status);
        }

        $leaves = $query->get();

$events = $leaves->map(function ($leave) use ($currentEmployeeId, $isAdmin) {
            $color = match ($leave->status) {
                'approved' => 'green',
                'rejected' => 'red',
                default => 'orange',
            };

            return [
                'id' => $leave->id,
                'title' => $leave->employee ? $leave->employee->first_name . ' ' . $leave->employee->last_name : 'Неизвестен',
                'start' => $leave->start_date,
                'end' => date('Y-m-d', strtotime($leave->end_date . ' +1 day')),
                'color' => $color,
                'extendedProps' => [
                    'status' => $leave->status,
                    'reason' => $leave->reason,
                    'leave_type' => $leave->leaveType ? $leave->leaveType->name : 'Няма данни',
                    'can_cancel' => $isAdmin || ($leave->status === 'pending' && (int) $leave->employee_id === $currentEmployeeId)
                ]
            ];
        });

        $leaveTypes = LeaveType::all();

        return view('calendar.index', compact('events', 'leaveTypes', 'status'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'leave_type_id' => 'required|exists:leave_types,id',
            'start_date'    => 'required|date',
            'end_date'      => 'required|date|after_or_equal:start_date',
            'reason'        => 'nullable|string|max:500',
        ]);

        $account = $this->getCurrentAccount();
        if (!$account || empty($account->employee_id)) {
            return redirect()->back()->with('error', 'Не е намерен свързан профил на служител.');
        }

        $employee = Employee::findOrFail($account->employee_id);
        $leaveType = LeaveType::findOrFail($request->leave_type_id);

        // Изчисляваме само работните дни (без събота и неделя)
        $start = Carbon::parse($request->start_date);
        $end = Carbon::parse($request->end_date);
        $daysRequested = $start->diffInWeekdays($end) + 1;
        if ($start->isWeekend()) {
            $daysRequested--;
        }

        if ($daysRequested <= 0) {
            return redirect()->back()->with('error', 'Избраният период съдържа 0 работни дни.');
        }

        // Проверка на наличните дни ОЩЕ при подаване на молбата (ако отпускът е платен)
        if ($leaveType->is_paid) {
            if ((int) $employee->remaining_leave_days < $daysRequested) {
                return redirect()->back()->with(
                    'error',
                    "Нямате достатъчно платен отпуск! Заявени: {$daysRequested} раб. дни, налични: {$employee->remaining_leave_days} дни."
                );
            }
        }

        $leave = new LeaveRequest();
        $leave->employee_id   = $employee->id;
        $leave->leave_type_id = $leaveType->id;
        $leave->start_date    = $request->start_date;
        $leave->end_date      = $request->end_date;
        $leave->reason        = $request->reason;
        $leave->status        = 'pending';
        $leave->save();

        return redirect()->back()->with('success', "Молбата за {$daysRequested} раб. дни е изпратена успешно!");
    }

    public function updateStatus(Request $request, $id)
    {
        $account = $this->getCurrentAccount();
        if (!$account || strtoupper($account->role) !== 'ADMIN') {
            return response()->json(['error' => 'Само директорът може да одобрява или отказва молби.'], 403);
        }

        $leave = LeaveRequest::with(['employee', 'leaveType'])->findOrFail($id);
        $newStatus = $request->status;

        if ($leave->status !== 'approved' && $newStatus === 'approved') {
            if ($leave->leaveType && $leave->leaveType->is_paid) {
                $start = Carbon::parse($leave->start_date);
                $end = Carbon::parse($leave->end_date);
                $daysRequested = $start->diffInWeekdays($end) + 1;
                if ($start->isWeekend()) {
                    $daysRequested--;
                }

                if ($leave->employee && (int) $leave->employee->remaining_leave_days >= $daysRequested) {
                    $leave->employee->remaining_leave_days -= $daysRequested;
                    $leave->employee->save();
                } else {
                    return response()->json([
                        'error' => "Служителят няма достатъчно дни платен отпуск (искани: {$daysRequested}, налични: {$leave->employee->remaining_leave_days})."
                    ], 400);
                }
            }
        }

        $leave->status = $newStatus;
        $leave->save();

        return response()->json(['message' => 'Статусът е обновен успешно!']);
    }

   public function cancel($id)
{
    $account = $this->getCurrentAccount();
    if (!$account) {
        return response()->json(['error' => 'Невалиден потребителски профил.'], 403);
    }

    $isAdmin = strtoupper($account->role) === 'ADMIN';
    $leave = LeaveRequest::with(['employee', 'leaveType'])->findOrFail($id);

    // Обикновен служител може да трие само СВОЯ ЧАКАЩА молба
    if (!$isAdmin) {
        if ((int) $leave->employee_id !== (int) $account->employee_id) {
            return response()->json(['error' => 'Можете да отменяте само собствените си молби.'], 403);
        }
        if (strtolower($leave->status) !== 'pending') {
            return response()->json(['error' => 'Могат да се отменят само чакащи молби.'], 400);
        }
    }

    // Ако ADMIN трие вече ОДОБРЕН платен отпуск -> връщаме дните обратно
    if (strtolower($leave->status) === 'approved' && $leave->leaveType && $leave->leaveType->is_paid && $leave->employee) {
        $start = Carbon::parse($leave->start_date);
        $end = Carbon::parse($leave->end_date);
        $daysToRestore = $start->diffInWeekdays($end) + 1;

        $leave->employee->remaining_leave_days += $daysToRestore;
        $leave->employee->save();
    }

    $leave->delete();

    return response()->json(['message' => 'Молбата е изтрита успешно!']);
}
}