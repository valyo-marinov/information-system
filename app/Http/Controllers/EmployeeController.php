<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Employee;
use App\Models\EmployeeDepartmentHistory;
use App\Models\EmployeeTraining;
use App\Models\Training;
use App\Models\PerformanceReview;
use App\Models\AttendanceRecord;
use App\Models\SchoolClass;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;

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

    // 1. Списък със служители (САМО ЗА ДИРЕКТОР / HR)
    public function index()
    {
        if (!$this->isAdmin()) {
            abort(403, 'Нямате достъп до списъка със служители.');
        }

        $employees = Employee::with('schoolClass')->get();
        $departments = DB::table('departments')->get();
        $positions = DB::table('positions')->get();
        $classes = SchoolClass::orderBy('grade')->orderBy('section')->get();
        $trainings = Training::all();
        $accountsByEmployee = DB::table('user_accounts')->get()->keyBy('employee_id');

        $employeeTrainings = DB::table('employee_trainings')
            ->join('trainings', 'employee_trainings.training_id', '=', 'trainings.id')
            ->select('employee_trainings.*', 'trainings.title', 'trainings.provider')
            ->get()
            ->groupBy('employee_id');

        return view('employees.index', compact(
            'employees',
            'departments',
            'positions',
            'classes',
            'trainings',
            'employeeTrainings',
            'accountsByEmployee'
        ));
    }

    // 2. Добавяне на нов служител + клас + акаунт за вход
    public function store(Request $request)
    {
        if (!$this->isAdmin()) {
            abort(403);
        }

        $request->validate([
            'first_name'      => 'required|string|max:50',
            'surname'         => 'required|string|max:50',
            'last_name'       => 'required|string|max:50',
            'egn'             => 'required|string|max:20',
            'hire_date'       => 'required|date',
            'department_id'   => 'nullable|integer',
            'school_class_id' => 'nullable|exists:school_classes,id',
            'position_id'     => 'nullable|integer',
            'salary'          => 'nullable|numeric',
            'contact'         => 'nullable|string|max:255',
            'email'           => 'nullable|email|max:150',
        ]);

        $employee = Employee::create([
            'first_name'           => $request->first_name,
            'surname'              => $request->surname,
            'last_name'            => $request->last_name,
            'egn_encrypted'        => 'ENC_EGN_' . $request->egn,
            'contact'              => $request->contact,
            'hire_date'            => $request->hire_date,
            'department_id'        => $request->department_id,
            'school_class_id'      => $request->school_class_id,
            'position_id'          => $request->position_id,
            'remaining_leave_days' => 20,
            'salary'               => $request->salary,
            'is_active'            => 1,
        ]);

        // Свързваме учителя като класен ръководител в school_classes
        if ($request->filled('school_class_id')) {
            // Ако друг учител е бил класен на този клас, освобождаваме го
            Employee::where('school_class_id', $request->school_class_id)
                ->where('id', '!=', $employee->id)
                ->update(['school_class_id' => null]);

            SchoolClass::where('id', $request->school_class_id)
                ->update(['class_teacher_id' => $employee->id]);
        }

        if ($request->department_id || $request->school_class_id) {
            $className = $request->filled('school_class_id')
                ? SchoolClass::where('id', $request->school_class_id)->value('name')
                : null;

            EmployeeDepartmentHistory::create([
                'employee_id'   => $employee->id,
                'department_id' => $request->department_id ?: 4,
                'start_date'    => $request->hire_date,
                'reason'        => $className
                    ? "Първоначално назначаване (Класен ръководител на {$className})"
                    : 'Първоначално назначаване',
            ]);
        }

        if ($request->filled('email')) {
            $email = mb_strtolower(trim($request->email));
            $username = explode('@', $email)[0] . '_' . $employee->id;
            $hashed = Hash::make('password');

            DB::table('user_accounts')->insert([
                'employee_id'   => $employee->id,
                'username'      => $username,
                'email'         => $email,
                'password_hash' => $hashed,
                'role'          => 'EMPLOYEE',
                'is_active'     => 1,
                'created_at'    => now(),
                'updated_at'    => now(),
            ]);

            DB::table('users')->insert([
                'email'      => $email,
                'password'   => $hashed,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return redirect()->back()->with('success', 'Новият служител е добавен успешно!');
    }

    // 3. Редакция на служител + автоматична история при смяна на отдел, длъжност или клас
    public function update(Request $request, $id)
    {
        if (!$this->isAdmin()) {
            abort(403);
        }

        $employee = Employee::findOrFail($id);

        $deptChanged  = $request->filled('department_id') && (int) $employee->department_id !== (int) $request->department_id;
        $posChanged   = $request->filled('position_id') && (int) $employee->position_id !== (int) $request->position_id;
        $classChanged = $request->has('school_class_id') && (int) $employee->school_class_id !== (int) $request->school_class_id;

        if ($deptChanged || $posChanged || $classChanged) {
            $lastHistory = EmployeeDepartmentHistory::where('employee_id', $employee->id)
                ->whereNull('end_date')
                ->latest('start_date')
                ->first();

            if ($lastHistory) {
                $lastHistory->end_date = Carbon::now()->format('Y-m-d');
                $lastHistory->save();
            }

            $newClassName = $request->filled('school_class_id')
                ? SchoolClass::where('id', $request->school_class_id)->value('name')
                : null;

            $newPositionTitle = $request->filled('position_id')
                ? DB::table('positions')->where('id', $request->position_id)->value('title')
                : null;

            if ($classChanged) {
                $defaultReason = $newClassName
                    ? "Назначен за класен ръководител на {$newClassName}"
                    : 'Освободен от класно ръководство';
            } elseif ($posChanged) {
                $defaultReason = 'Промяна на длъжност: ' . ($newPositionTitle ?? 'нова позиция');
            } else {
                $defaultReason = 'Преместване в друг отдел';
            }

            EmployeeDepartmentHistory::create([
                'employee_id'   => $employee->id,
                'department_id' => $request->department_id ?: ($employee->department_id ?: 4),
                'start_date'    => Carbon::now()->format('Y-m-d'),
                'reason'        => $request->input('change_reason') ?: $defaultReason,
            ]);
        }

        // Синхронизираме class_teacher_id в school_classes при промяна на класа
        if ($classChanged) {
            SchoolClass::where('class_teacher_id', $employee->id)
                ->update(['class_teacher_id' => null]);

            if ($request->filled('school_class_id')) {
                // Освобождаваме предишния класен на избрания клас (ако има такъв)
                Employee::where('school_class_id', $request->school_class_id)
                    ->where('id', '!=', $employee->id)
                    ->update(['school_class_id' => null]);

                SchoolClass::where('id', $request->school_class_id)
                    ->update(['class_teacher_id' => $employee->id]);
            }
        }

        $data = $request->only([
            'first_name', 'surname', 'last_name', 'contact',
            'department_id', 'school_class_id', 'position_id',
            'salary', 'remaining_leave_days', 'is_active'
        ]);

        if (isset($data['is_active']) && $data['is_active'] == '0') {
            $data['termination_date'] = $request->input('termination_date') ?: Carbon::now()->format('Y-m-d');
            $data['school_class_id'] = null;
            SchoolClass::where('class_teacher_id', $employee->id)
                ->update(['class_teacher_id' => null]);
        } else {
            $data['termination_date'] = null;
        }

        $employee->update($data);

        return redirect()->back()->with('success', 'Данните на служителя са обновени!');
    }

    // 4. Прекратяване на работа (напускане с дата)
    public function terminate(Request $request, $id)
    {
        if (!$this->isAdmin()) {
            abort(403);
        }

        $employee = Employee::findOrFail($id);
        $termDate = $request->input('termination_date') ?: Carbon::now()->format('Y-m-d');
        $reason = $request->input('termination_reason')
            ?: $request->input('reason')
            ?: 'Прекратяване на трудово правоотношение';

        $employee->is_active = 0;
        $employee->termination_date = $termDate;
        $employee->school_class_id = null;
        $employee->save();

        // Освобождаваме класа в school_classes
        SchoolClass::where('class_teacher_id', $employee->id)
            ->update(['class_teacher_id' => null]);

        // Затваряме активния запис в историята
        $lastHistory = EmployeeDepartmentHistory::where('employee_id', $employee->id)
            ->whereNull('end_date')
            ->latest('start_date')
            ->first();

        if ($lastHistory) {
            $lastHistory->end_date = $termDate;
            $lastHistory->reason = $lastHistory->reason . ' | Напуснал: ' . $reason;
            $lastHistory->save();
        }

        // Деактивираме и потребителския акаунт
        DB::table('user_accounts')
            ->where('employee_id', $employee->id)
            ->update(['is_active' => 0, 'updated_at' => now()]);

        return redirect()->back()->with('success', "Договорът на {$employee->first_name} {$employee->last_name} е прекратен считано от {$termDate}.");
    }

    // 5. Назначаване / прекратяване на ВРЕМЕНЕН ДИРЕКТОР
    public function toggleActingDirector($id)
    {
        if (!$this->isAdmin()) {
            abort(403);
        }

        $employee = Employee::findOrFail($id);
        $targetAccount = DB::table('user_accounts')->where('employee_id', $employee->id)->first();

        if (!$targetAccount) {
            return redirect()->back()->with('error', 'Този служител няма потребителски акаунт за вход в системата.');
        }

        if ((int) $employee->id === 4) {
            return redirect()->back()->with('error', 'Титулярният директор не може да бъде променян.');
        }

        if (strtoupper($targetAccount->role) !== 'ADMIN') {
            DB::table('user_accounts')
                ->where('id', $targetAccount->id)
                ->update(['role' => 'ADMIN', 'updated_at' => now()]);

            EmployeeDepartmentHistory::create([
                'employee_id'   => $employee->id,
                'department_id' => $employee->department_id ?: 4,
                'start_date'    => Carbon::now()->format('Y-m-d'),
                'reason'        => 'Назначен за временен директор (заместващ)',
            ]);

            return redirect()->back()->with('success', "{$employee->first_name} {$employee->last_name} е назначен(а) за ВРЕМЕНЕН ДИРЕКТОР!");
        } else {
            $previousRole = in_array((int) $employee->position_id, [5, 6, 12], true) ? 'MANAGER' : 'EMPLOYEE';

            DB::table('user_accounts')
                ->where('id', $targetAccount->id)
                ->update(['role' => $previousRole, 'updated_at' => now()]);

            EmployeeDepartmentHistory::create([
                'employee_id'   => $employee->id,
                'department_id' => $employee->department_id ?: 4,
                'start_date'    => Carbon::now()->format('Y-m-d'),
                'reason'        => 'Прекратено временно заместване на директор',
            ]);

            return redirect()->back()->with('success', "Правата на временен директор за {$employee->first_name} {$employee->last_name} са прекратени.");
        }
    }

    // 6. Обучения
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

    // 7. Годишни оценки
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

    // 8. Присъствия / Болнични / Закъснения (Директор и ЗАС/Зам.-директор)
    public function addAttendance(Request $request, $id)
    {
        if (!$this->canManageAttendanceAndReports()) {
            abort(403, 'Нямате права да отчитате присъствия.');
        }

        $request->validate([
            'date'      => 'required|date',
            'check_in'  => 'nullable',
            'check_out' => 'nullable',
            'status'    => 'required|in:OFFICE,REMOTE,SICK_LEAVE,LATE,ABSENT',
        ]);

        AttendanceRecord::create([
            'employee_id' => $id,
            'date'        => $request->date,
            'check_in'    => $request->status === 'SICK_LEAVE' ? null : $request->check_in,
            'check_out'   => $request->status === 'SICK_LEAVE' ? null : $request->check_out,
            'status'      => $request->status,
        ]);

        return redirect()->back()->with('success', 'Записът за присъствие/болничен е отчетен успешно!');
    }

    // 9. Личен профил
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

        $employee = Employee::with('schoolClass')->findOrFail($account->employee_id);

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