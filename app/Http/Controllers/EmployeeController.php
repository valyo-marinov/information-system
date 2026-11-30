<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Employee;
use App\Models\EmployeeDepartmentHistory;
use App\Models\EmployeeTraining;
use App\Models\Training;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Models\PerformanceReview;
use App\Models\AttendanceRecord;

class EmployeeController extends Controller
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

    private function isAdmin()
    {
        $account = $this->getCurrentAccount();
        return $account && strtoupper($account->role) === 'ADMIN';
    }

    private function canManageAttendanceAndReports()
    {
        $account = $this->getCurrentAccount();
        return $account && in_array(strtoupper($account->role), ['ADMIN', 'MANAGER'], true);
    }

    public function addReview(Request $request, $id)
    {
        if (!$this->isAdmin()) {
            abort(403);
        }

        $request->validate([
            'review_date' => 'required|date',
            'rating'      => 'required|integer|min:1|max:5',
            'feedback'    => 'nullable|string',
        ]);

        $account = $this->getCurrentAccount();
        $reviewerId = $account && $account->employee_id ? $account->employee_id : 4;

        PerformanceReview::create([
            'employee_id' => $id,
            'reviewer_id' => $reviewerId,
            'review_date' => $request->review_date,
            'rating'      => $request->rating,
            'feedback'    => $request->feedback,
        ]);

        return redirect()->back()->with('success', 'Годишната оценка е записана успешно!');
    }

    public function addAttendance(Request $request, $id)
    {
        if (!$this->canManageAttendanceAndReports()) {
            abort(403, 'Нямате права да отчитате присъствия.');
        }

        $request->validate([
            'date'      => 'required|date',
            'check_in'  => 'nullable',
            'check_out' => 'nullable',
            'status'    => 'required|in:OFFICE,REMOTE',
        ]);

        AttendanceRecord::create([
            'employee_id' => $id,
            'date'        => $request->date,
            'check_in'    => $request->check_in,
            'check_out'   => $request->check_out,
            'status'      => $request->status,
        ]);

        return redirect()->back()->with('success', 'Присъствието е отчетено успешно!');
    }

    // 1. Списък със служители (САМО ЗА ДИРЕКТОР / HR)
    public function index()
    {
        if (!$this->isAdmin()) {
            abort(403, 'Нямате достъп до списъка със служители.');
        }

        $employees = Employee::all();
        $departments = DB::table('departments')->get();
        $positions = DB::table('positions')->get();
        $trainings = Training::all();

        $employeeTrainings = DB::table('employee_trainings')
            ->join('trainings', 'employee_trainings.training_id', '=', 'trainings.id')
            ->select('employee_trainings.*', 'trainings.title', 'trainings.provider')
            ->get()
            ->groupBy('employee_id');

        return view('employees.index', compact(
            'employees',
            'departments',
            'positions',
            'trainings',
            'employeeTrainings'
        ));
    }

    // 2. Добавяне на нов служител (САМО ЗА ДИРЕКТОР / HR)
    public function store(Request $request)
    {
        if (!$this->isAdmin()) {
            abort(403);
        }

        $request->validate([
            'first_name'    => 'required|string|max:50',
            'surname'       => 'required|string|max:50',
            'last_name'     => 'required|string|max:50',
            'egn'           => 'required|string|max:20',
            'hire_date'     => 'required|date',
            'department_id' => 'nullable|integer',
            'position_id'   => 'nullable|integer',
            'salary'        => 'nullable|numeric',
            'contact'       => 'nullable|string|max:255',
        ]);

        $employee = Employee::create([
            'first_name'           => $request->first_name,
            'surname'              => $request->surname,
            'last_name'            => $request->last_name,
            'egn_encrypted'        => 'ENC_EGN_' . $request->egn,
            'contact'              => $request->contact,
            'hire_date'            => $request->hire_date,
            'department_id'        => $request->department_id,
            'position_id'          => $request->position_id,
            'remaining_leave_days' => 20,
            'salary'               => $request->salary,
            'is_active'            => 1,
        ]);

        if ($request->department_id) {
            EmployeeDepartmentHistory::create([
                'employee_id'   => $employee->id,
                'department_id' => $request->department_id,
                'start_date'    => $request->hire_date,
                'reason'        => 'Първоначално назначаване',
            ]);
        }

        return redirect()->back()->with('success', 'Новият служител е добавен успешно!');
    }

    // 3. Редакция на служител + автоматична история при смяна на отдел
    public function update(Request $request, $id)
    {
        if (!$this->isAdmin()) {
            abort(403);
        }

        $employee = Employee::findOrFail($id);

        if ($request->filled('department_id') && $employee->department_id != $request->department_id) {
            $lastHistory = EmployeeDepartmentHistory::where('employee_id', $employee->id)
                ->whereNull('end_date')
                ->latest('start_date')
                ->first();

            if ($lastHistory) {
                $lastHistory->end_date = Carbon::now();
                $lastHistory->save();
            }

            EmployeeDepartmentHistory::create([
                'employee_id'   => $employee->id,
                'department_id' => $request->department_id,
                'start_date'    => Carbon::now(),
                'reason'        => $request->input('change_reason', 'Промяна на отдел от HR'),
            ]);
        }

        $data = $request->only([
            'first_name', 'surname', 'last_name', 'contact',
            'department_id', 'position_id', 'salary', 'remaining_leave_days', 'is_active'
        ]);

        if (isset($data['is_active']) && $data['is_active'] == '0') {
            $data['termination_date'] = $request->input('termination_date') ?: Carbon::now()->format('Y-m-d');
        } else {
            $data['termination_date'] = null;
        }

        $employee->update($data);

        return redirect()->back()->with('success', 'Данните на служителя са обновени!');
    }

    // 4. Записване на обучение към служител (САМО ЗА ДИРЕКТОР / HR)
    public function addTraining(Request $request, $id)
    {
        if (!$this->isAdmin()) {
            abort(403);
        }

        $request->validate([
            'training_id'     => 'required|exists:trainings,id',
            'status'          => 'required|in:REGISTERED,COMPLETED',
            'completion_date' => 'nullable|date',
        ]);

        EmployeeTraining::create([
            'employee_id'     => $id,
            'training_id'     => $request->training_id,
            'status'          => $request->status,
            'completion_date' => $request->status === 'COMPLETED'
                ? ($request->completion_date ?: Carbon::now()->format('Y-m-d'))
                : null,
        ]);

        return redirect()->back()->with('success', 'Обучението е записано към профила на служителя!');
    }

    // 5. Личен профил (ДОСТЪПЕН ЗА ВСЕКИ СЛУЖИТЕЛ - САМО НЕГОВИТЕ ДАННИ)
    public function myProfile()
    {
        $user = auth()->user();
        if (!$user) {
            return redirect('/login');
        }

        $account = $this->getCurrentAccount();
        if (!$account || empty($account->employee_id)) {
            abort(404, 'Няма свързан служител с този акаунт.');
        }

        $employee = Employee::findOrFail($account->employee_id);

        $history = EmployeeDepartmentHistory::where('employee_id', $employee->id)
            ->orderBy('start_date', 'desc')
            ->get();

        $trainings = DB::table('employee_trainings')
            ->join('trainings', 'employee_trainings.training_id', '=', 'trainings.id')
            ->where('employee_trainings.employee_id', $employee->id)
            ->select(
                'employee_trainings.*',
                'trainings.title',
                'trainings.provider',
                'trainings.start_date',
                'trainings.end_date'
            )
            ->get();

        $reviews = PerformanceReview::with('reviewer')
            ->where('employee_id', $employee->id)
            ->orderBy('review_date', 'desc')
            ->get();

        $attendances = AttendanceRecord::where('employee_id', $employee->id)
            ->orderBy('date', 'desc')
            ->limit(15)
            ->get();

        return view('employees.profile', compact(
            'employee',
            'history',
            'trainings',
            'reviews',
            'attendances'
        ));
    }
}