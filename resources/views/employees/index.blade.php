<!DOCTYPE html>
<html lang="bg">
<head>
    <meta charset="UTF-8">
    <title>Управление на служители</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

@php
    $departmentsMap = $departments->keyBy('id');
    $positionsMap = $positions->keyBy('id');
@endphp

<div class="container-fluid px-4 mt-4 mb-5">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <h2>Управление на служителите</h2>
        <div class="d-flex flex-wrap gap-2">
            <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addEmployeeModal">
                + Нов служител
            </button>
            <a href="{{ route('reports.index') }}" class="btn btn-outline-success btn-sm">Справки</a>
            <a href="{{ route('calendar.index') }}" class="btn btn-outline-secondary btn-sm">Календар</a>
            <a href="{{ route('employees.profile') }}" class="btn btn-outline-dark btn-sm">Моят профил</a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card shadow-sm">
        <div class="card-body table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-dark">
                    <tr>
                        <th>ID</th>
                        <th>Служител</th>
                        <th>Отдел / Клас</th>
                        <th>Длъжност</th>
                        <th>Заплата</th>
                        <th>Отпуск</th>
                        <th>Статус</th>
                        <th>Действия</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($employees as $emp)
                        @php
                            $empAccount = $accountsByEmployee[$emp->id] ?? null;
                            $isActing = $empAccount && strtoupper($empAccount->role) === 'ADMIN';
                        @endphp
                        <tr class="{{ !$emp->is_active ? 'table-secondary text-muted' : '' }}">
                            <td>{{ $emp->id }}</td>
                            <td>
                                <strong>{{ $emp->first_name }} {{ $emp->surname }} {{ $emp->last_name }}</strong>
                                @if($isActing && $emp->id != 4)
                                    <span class="badge bg-warning text-dark ms-1">Вр. директор</span>
                                @endif
                                <div class="small text-muted">{{ $emp->contact ?? 'Няма контакт' }}</div>
                            </td>
                            <td>
                                <div>{{ $departmentsMap[$emp->department_id]->name ?? 'Без отдел' }}</div>
                                @if($emp->schoolClass)
                                    <span class="badge bg-info text-dark mt-1">
                                        Класен: {{ $emp->schoolClass->name }}
                                    </span>
                                @endif
                            </td>
                            <td>{{ $positionsMap[$emp->position_id]->title ?? 'Няма длъжност' }}</td>
                            <td>{{ $emp->salary ? number_format($emp->salary, 2) . ' лв.' : '-' }}</td>
                            <td>
                                <span class="badge {{ $emp->remaining_leave_days < 5 ? 'bg-danger' : 'bg-success' }}">
                                    {{ $emp->remaining_leave_days }} дни
                                </span>
                            </td>
                            <td>
                                @if($emp->is_active)
                                    <span class="badge bg-success">Активен</span>
                                @else
                                    <span class="badge bg-danger">Напуснал ({{ $emp->termination_date }})</span>
                                @endif
                            </td>
                            <td>
                                <button class="btn btn-sm btn-outline-primary mb-1"
                                        data-bs-toggle="modal"
                                        data-bs-target="#editModal{{ $emp->id }}">
                                    Редакция
                                </button>

                                <button class="btn btn-sm btn-outline-info mb-1"
                                        data-bs-toggle="modal"
                                        data-bs-target="#trainingModal{{ $emp->id }}">
                                    + Обучение
                                </button>

                                <button class="btn btn-sm btn-outline-warning text-dark mb-1"
                                        data-bs-toggle="modal"
                                        data-bs-target="#reviewModal{{ $emp->id }}">
                                    + Оценка
                                </button>

                                <button class="btn btn-sm btn-outline-success mb-1"
                                        data-bs-toggle="modal"
                                        data-bs-target="#attendanceModal{{ $emp->id }}">
                                    + Присъствие
                                </button>

                                @if($emp->is_active)
                                    <button class="btn btn-sm btn-outline-danger mb-1"
                                            data-bs-toggle="modal"
                                            data-bs-target="#terminateModal{{ $emp->id }}">
                                        Напускане
                                    </button>
                                @endif

                                @if($emp->is_active && $emp->id != 4 && $empAccount)
                                    <form action="{{ route('employees.actingDirector', $emp->id) }}" method="POST" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-sm {{ $isActing ? 'btn-warning' : 'btn-outline-dark' }} mb-1">
                                            {{ $isActing ? 'Свали вр. директор' : 'Временен директор' }}
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- МОДАЛ: Нов служител -->
<div class="modal fade" id="addEmployeeModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form action="{{ route('employees.store') }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">Добавяне на нов служител</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">Име</label>
                            <input type="text" name="first_name" class="form-control" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Презиме</label>
                            <input type="text" name="surname" class="form-control" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Фамилия</label>
                            <input type="text" name="last_name" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">ЕГН</label>
                            <input type="text" name="egn" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Дата на постъпване</label>
                            <input type="date" name="hire_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Отдел</label>
                            <select name="department_id" class="form-select">
                                <option value="">-- Избери отдел --</option>
                                @foreach($departments as $dept)
                                    <option value="{{ $dept->id }}">{{ $dept->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Клас (за класен ръководител)</label>
                            <select name="school_class_id" class="form-select">
                                <option value="">-- Без клас --</option>
                                @foreach($classes as $cls)
                                    <option value="{{ $cls->id }}">{{ $cls->name }} ({{ $cls->profile }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Длъжност</label>
                            <select name="position_id" class="form-select">
                                <option value="">-- Избери длъжност --</option>
                                @foreach($positions as $pos)
                                    <option value="{{ $pos->id }}">{{ $pos->title }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Основна заплата (лв.)</label>
                            <input type="number" step="0.01" name="salary" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Служебен имейл (за вход с парола password)</label>
                            <input type="email" name="email" class="form-control" placeholder="teacher@school.bg">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Телефон / Контакт</label>
                            <input type="text" name="contact" class="form-control">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Отказ</button>
                    <button type="submit" class="btn btn-primary">Запази служителя</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- МОДАЛИ ЗА ВСЕКИ СЛУЖИТЕЛ -->
@foreach($employees as $emp)
    <!-- 1. Модал: Редакция и преместване в друг отдел/клас -->
    <div class="modal fade" id="editModal{{ $emp->id }}" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form action="{{ route('employees.update', $emp->id) }}" method="POST">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title">Редакция: {{ $emp->first_name }} {{ $emp->last_name }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label">Име</label>
                                <input type="text" name="first_name" class="form-control" value="{{ $emp->first_name }}" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Презиме</label>
                                <input type="text" name="surname" class="form-control" value="{{ $emp->surname }}">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Фамилия</label>
                                <input type="text" name="last_name" class="form-control" value="{{ $emp->last_name }}" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Отдел</label>
                                <select name="department_id" class="form-select">
                                    <option value="">-- Без отдел --</option>
                                    @foreach($departments as $dept)
                                        <option value="{{ $dept->id }}" {{ $emp->department_id == $dept->id ? 'selected' : '' }}>
                                            {{ $dept->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Клас (класно ръководство)</label>
                                <select name="school_class_id" class="form-select">
                                    <option value="">-- Без клас --</option>
                                    @foreach($classes as $cls)
                                        <option value="{{ $cls->id }}" {{ $emp->school_class_id == $cls->id ? 'selected' : '' }}>
                                            {{ $cls->name }} ({{ $cls->profile }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Длъжност</label>
                                <select name="position_id" class="form-select">
                                    <option value="">-- Без длъжност --</option>
                                    @foreach($positions as $pos)
                                        <option value="{{ $pos->id }}" {{ $emp->position_id == $pos->id ? 'selected' : '' }}>
                                            {{ $pos->title }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Заплата (лв.)</label>
                                <input type="number" step="0.01" name="salary" class="form-control" value="{{ $emp->salary }}">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Оставащ отпуск</label>
                                <input type="number" name="remaining_leave_days" class="form-control" value="{{ $emp->remaining_leave_days }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Контакт</label>
                                <input type="text" name="contact" class="form-control" value="{{ $emp->contact }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Статус</label>
                                <select name="is_active" class="form-select">
                                    <option value="1" {{ $emp->is_active ? 'selected' : '' }}>Активен</option>
                                    <option value="0" {{ !$emp->is_active ? 'selected' : '' }}>Напуснал</option>
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Причина за промяната (записва се в историята при смяна на отдел/клас)</label>
                                <input type="text" name="change_reason" class="form-control" placeholder="Напр. Поемане на 8А клас след випуск 12А">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Отказ</button>
                        <button type="submit" class="btn btn-primary">Запази промените</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- 2. Модал: Обучение -->
    <div class="modal fade" id="trainingModal{{ $emp->id }}" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form action="{{ route('employees.trainings', $emp->id) }}" method="POST">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title">Обучение: {{ $emp->first_name }} {{ $emp->last_name }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Курс / Квалификация</label>
                            <select name="training_id" class="form-select" required>
                                @foreach($trainings as $tr)
                                    <option value="{{ $tr->id }}">{{ $tr->title }} ({{ $tr->provider }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Статус</label>
                            <select name="status" class="form-select" required>
                                <option value="REGISTERED">Записан (REGISTERED)</option>
                                <option value="COMPLETED">Завършен (COMPLETED)</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Дата на завършване</label>
                            <input type="date" name="completion_date" class="form-control">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Отказ</button>
                        <button type="submit" class="btn btn-info">Запиши обучение</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- 3. Модал: Годишна оценка -->
    <div class="modal fade" id="reviewModal{{ $emp->id }}" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form action="{{ route('employees.reviews', $emp->id) }}" method="POST">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title">Годишна оценка: {{ $emp->first_name }} {{ $emp->last_name }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Дата на атестация</label>
                            <input type="date" name="review_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Оценка (1 до 5)</label>
                            <select name="rating" class="form-select" required>
                                <option value="5">5 - Отлично представяне</option>
                                <option value="4">4 - Много добро представяне</option>
                                <option value="3">3 - Добро представяне</option>
                                <option value="2">2 - Задоволително</option>
                                <option value="1">1 - Незадоволително</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Обратна връзка / Коментар</label>
                            <textarea name="feedback" class="form-control" rows="3"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Отказ</button>
                        <button type="submit" class="btn btn-warning">Запиши оценка</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- 4. Модал: Присъствие / Болничен / Закъснение -->
    <div class="modal fade" id="attendanceModal{{ $emp->id }}" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form action="{{ route('employees.attendance', $emp->id) }}" method="POST">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title">Присъствие: {{ $emp->first_name }} {{ $emp->last_name }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Дата</label>
                            <input type="date" name="date" class="form-control" value="{{ date('Y-m-d') }}" required>
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col">
                                <label class="form-label">Час на влизане</label>
                                <input type="time" name="check_in" class="form-control" value="08:00">
                            </div>
                            <div class="col">
                                <label class="form-label">Час на излизане</label>
                                <input type="time" name="check_out" class="form-control" value="17:00">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Режим / Статус</label>
                            <select name="status" class="form-select" required>
                                <option value="OFFICE">В училище / офис (OFFICE)</option>
                                <option value="REMOTE">Дистанционно (REMOTE)</option>
                                <option value="SICK_LEAVE">Болничен (SICK_LEAVE)</option>
                                <option value="LATE">Закъснение (LATE)</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Отказ</button>
                        <button type="submit" class="btn btn-primary">Запиши присъствие</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- 5. Модал: Прекратяване на работа (Напускане) -->
    <div class="modal fade" id="terminateModal{{ $emp->id }}" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form action="{{ route('employees.terminate', $emp->id) }}" method="POST">
                    @csrf
                    <div class="modal-header bg-danger text-white">
                        <h5 class="modal-title">Прекратяване на договор: {{ $emp->first_name }} {{ $emp->last_name }}</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Дата на напускане</label>
                            <input type="date" name="termination_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Причина за прекратяване</label>
                            <input type="text" name="termination_reason" class="form-control" placeholder="Напр. По взаимно съгласие" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Отказ</button>
                        <button type="submit" class="btn btn-danger">Потвърди напускане</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endforeach

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>