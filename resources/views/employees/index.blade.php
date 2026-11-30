<!DOCTYPE html>
<html lang="bg">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Управление на служители - HR</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container mt-4 mb-5 bg-white p-4 rounded shadow-sm">
    <!-- Навигация -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 pb-3 border-bottom gap-2">
        <div>
            <h2 class="mb-0">Служители и Човешки ресурси</h2>
            <small class="text-muted">Пълен административен достъп (HR / Директор)</small>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('calendar.index') }}" class="btn btn-outline-primary btn-sm">Календар отпуски</a>
            <a href="{{ route('reports.index') }}" class="btn btn-outline-info btn-sm">Справки</a>
            <a href="{{ route('employees.profile') }}" class="btn btn-outline-secondary btn-sm">Моят профил</a>
            <button class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#addEmployeeModal">
                + Нов служител
            </button>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Таблица със служители -->
    <div class="table-responsive">
        <table class="table table-bordered table-hover align-middle">
            <thead class="table-dark">
                <tr>
                    <th>ID</th>
                    <th>Трите имена</th>
                    <th>ЕГН / Контакт</th>
                    <th>Отдел / Длъжност</th>
                    <th>Заплата</th>
                    <th>Отпуск</th>
                    <th>Обучения</th>
                    <th>Статус</th>
                    <th>Действия</th>
                </tr>
            </thead>
            <tbody>
                @foreach($employees as $emp)
                <tr>
                    <td>{{ $emp->id }}</td>
                    <td>
                        <strong>{{ $emp->first_name }} {{ $emp->surname }} {{ $emp->last_name }}</strong><br>
                        <small class="text-muted">Постъпил: {{ $emp->hire_date }}</small>
                    </td>
                    <td>
                        <small class="d-block text-muted">{{ $emp->egn_encrypted }}</small>
                        <span>{{ $emp->contact ?? '-' }}</span>
                    </td>
                    <td>
                        Отдел #{{ $emp->department_id ?? '-' }}<br>
                        <small class="text-muted">Длъжност #{{ $emp->position_id ?? '-' }}</small>
                    </td>
                    <td>{{ $emp->salary ? number_format($emp->salary, 2) . ' лв.' : '-' }}</td>
                    <td><span class="badge bg-info text-dark">{{ $emp->remaining_leave_days ?? 20 }} д.</span></td>
                    <td>
                        @php $empTr = $employeeTrainings[$emp->id] ?? collect(); @endphp
                        @forelse($empTr as $tr)
                            <div class="small mb-1">
                                <span class="badge {{ $tr->status === 'COMPLETED' ? 'bg-success' : 'bg-warning text-dark' }}">
                                    {{ $tr->status === 'COMPLETED' ? 'Завършен' : 'Записан' }}
                                </span>
                                {{ $tr->title }}
                            </div>
                        @empty
                            <small class="text-muted">Няма</small>
                        @endforelse
                    </td>
                    <td>
                        @if($emp->is_active ?? 1)
                            <span class="badge bg-success">Активен</span>
                        @else
                            <span class="badge bg-danger">Напуснал</span>
                            <small class="d-block text-muted">{{ $emp->termination_date }}</small>
                        @endif
                    </td>
                    <td>
                        <button class="btn btn-sm btn-primary mb-1"
                                data-bs-toggle="modal"
                                data-bs-target="#editEmployeeModal{{ $emp->id }}">
                            Редакция
                        </button>
                        <button class="btn btn-sm btn-outline-dark mb-1"
                                data-bs-toggle="modal"
                                data-bs-target="#trainingModal{{ $emp->id }}">
                            + Обучение
                        </button>
                        <button class="btn btn-sm btn-outline-success mb-1"
                                data-bs-toggle="modal"
                                data-bs-target="#reviewModal{{ $emp->id }}">
                            + Оценка
                        </button>
                        <button class="btn btn-sm btn-outline-info mb-1"
                                data-bs-toggle="modal"
                                data-bs-target="#attendanceModal{{ $emp->id }}">
                            + Присъствие / Време
                        </button>
                        @if($emp->is_active ?? 1)
                            <button class="btn btn-sm btn-outline-danger mb-1"
                                    data-bs-toggle="modal"
                                    data-bs-target="#terminateModal{{ $emp->id }}">
                                Напускане
                            </button>
                        @endif
                    </td>
                </tr>

                <!-- Модал за редакция на служител -->
                <div class="modal fade" id="editEmployeeModal{{ $emp->id }}" tabindex="-1">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <form action="{{ route('employees.update', $emp->id) }}" method="POST">
                                @csrf
                                <div class="modal-header">
                                    <h5 class="modal-title">Редакция: {{ $emp->first_name }} {{ $emp->last_name }}</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body">
                                    <div class="row g-2 mb-2">
                                        <div class="col">
                                            <label class="form-label">Име</label>
                                            <input type="text" name="first_name" class="form-control" value="{{ $emp->first_name }}" required>
                                        </div>
                                        <div class="col">
                                            <label class="form-label">Презиме</label>
                                            <input type="text" name="surname" class="form-control" value="{{ $emp->surname }}" required>
                                        </div>
                                        <div class="col">
                                            <label class="form-label">Фамилия</label>
                                            <input type="text" name="last_name" class="form-control" value="{{ $emp->last_name }}" required>
                                        </div>
                                    </div>
                                    <div class="mb-2">
                                        <label class="form-label">Контакт (телефон/имейл)</label>
                                        <input type="text" name="contact" class="form-control" value="{{ $emp->contact }}">
                                    </div>
                                    <div class="row g-2 mb-2">
                                        <div class="col">
                                            <label class="form-label">Отдел</label>
                                            <select name="department_id" class="form-select">
                                                @foreach($departments as $dept)
                                                    <option value="{{ $dept->id }}" {{ $emp->department_id == $dept->id ? 'selected' : '' }}>
                                                        {{ $dept->name ?? $dept->title ?? 'Отдел #' . $dept->id }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col">
                                            <label class="form-label">Длъжност</label>
                                            <select name="position_id" class="form-select">
                                                @foreach($positions as $pos)
                                                    <option value="{{ $pos->id }}" {{ $emp->position_id == $pos->id ? 'selected' : '' }}>
                                                        {{ $pos->name ?? $pos->title ?? 'Длъжност #' . $pos->id }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                    <div class="mb-2">
                                        <label class="form-label">Причина при смяна на отдел</label>
                                        <input type="text" name="change_reason" class="form-control" placeholder="Напр. Повишение / Преназначаване">
                                    </div>
                                    <div class="row g-2 mb-2">
                                        <div class="col">
                                            <label class="form-label">Заплата (лв.)</label>
                                            <input type="number" step="0.01" name="salary" class="form-control" value="{{ $emp->salary }}">
                                        </div>
                                        <div class="col">
                                            <label class="form-label">Оставащ отпуск (дни)</label>
                                            <input type="number" name="remaining_leave_days" class="form-control" value="{{ $emp->remaining_leave_days ?? 20 }}">
                                        </div>
                                    </div>
                                    <div class="row g-2">
                                        <div class="col">
                                            <label class="form-label">Статус</label>
                                            <select name="is_active" class="form-select">
                                                <option value="1" {{ ($emp->is_active ?? 1) == 1 ? 'selected' : '' }}>Активен</option>
                                                <option value="0" {{ ($emp->is_active ?? 1) == 0 ? 'selected' : '' }}>Прекратен (Напуснал)</option>
                                            </select>
                                        </div>
                                        <div class="col">
                                            <label class="form-label">Дата на напускане</label>
                                            <input type="date" name="termination_date" class="form-control" value="{{ $emp->termination_date }}">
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

                <!-- Модал за отбелязване на напускане с дата -->
                <div class="modal fade" id="terminateModal{{ $emp->id }}" tabindex="-1">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <form action="{{ route('employees.terminate', $emp->id) }}" method="POST">
                                @csrf
                                <div class="modal-header">
                                    <h5 class="modal-title">Прекратяване на работа: {{ $emp->first_name }} {{ $emp->last_name }}</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body">
                                    <div class="mb-3">
                                        <label class="form-label">Дата на напускане *</label>
                                        <input type="date" name="termination_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Основание / Бележка</label>
                                        <input type="text" name="reason" class="form-control" placeholder="Напр. По взаимно съгласие / По собствено желание">
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Отказ</button>
                                    <button type="submit" class="btn btn-danger">Потвърди напускането</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Модал за добавяне на обучение -->
                <div class="modal fade" id="trainingModal{{ $emp->id }}" tabindex="-1">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <form action="{{ route('employees.trainings', $emp->id) }}" method="POST">
                                @csrf
                                <div class="modal-header">
                                    <h5 class="modal-title">Обучение за {{ $emp->first_name }} {{ $emp->last_name }}</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body">
                                    <div class="mb-3">
                                        <label class="form-label">Изберете обучение / курс</label>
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
                                        <label class="form-label">Дата на завършване (ако е завършен)</label>
                                        <input type="date" name="completion_date" class="form-control">
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Отказ</button>
                                    <button type="submit" class="btn btn-success">Запиши обучението</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Модал за добавяне на оценка на представянето -->
                <div class="modal fade" id="reviewModal{{ $emp->id }}" tabindex="-1">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <form action="{{ route('employees.reviews', $emp->id) }}" method="POST">
                                @csrf
                                <div class="modal-header">
                                    <h5 class="modal-title">Оценка за {{ $emp->first_name }} {{ $emp->last_name }}</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body">
                                    <div class="mb-3">
                                        <label class="form-label">Дата на оценката</label>
                                        <input type="date" name="review_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Оценка (от 1 до 5)</label>
                                        <select name="rating" class="form-select" required>
                                            <option value="5">5 - Отлично представяне</option>
                                            <option value="4">4 - Много добро представяне</option>
                                            <option value="3">3 - Задоволително</option>
                                            <option value="2">2 - Има нужда от подобрение</option>
                                            <option value="1">1 - Незадоволително</option>
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Коментар / Препоръки</label>
                                        <textarea name="feedback" class="form-control" rows="3" placeholder="Въведете обратна връзка..."></textarea>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Отказ</button>
                                    <button type="submit" class="btn btn-success">Запази оценката</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Модал за регистриране на присъствие, болничен, закъснение и извънреден труд -->
                <div class="modal fade" id="attendanceModal{{ $emp->id }}" tabindex="-1">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <form action="{{ route('employees.attendance', $emp->id) }}" method="POST">
                                @csrf
                                <div class="modal-header">
                                    <h5 class="modal-title">Присъствие / Време: {{ $emp->first_name }} {{ $emp->last_name }}</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body">
                                    <div class="mb-3">
                                        <label class="form-label">Дата *</label>
                                        <input type="date" name="date" class="form-control" value="{{ date('Y-m-d') }}" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Тип запис</label>
                                        <select name="status" class="form-select" required>
                                            <option value="OFFICE">В училище / офис (OFFICE)</option>
                                            <option value="REMOTE">Дистанционно (REMOTE)</option>
                                            <option value="SICK_LEAVE">Болничен (SICK_LEAVE)</option>
                                            <option value="LATE">Закъснение (LATE)</option>
                                        </select>
                                    </div>
                                    <div class="row g-2 mb-3">
                                        <div class="col">
                                            <label class="form-label">Отработени часове</label>
                                            <input type="number" step="0.5" min="0" max="24" name="hours_worked" class="form-control" value="8">
                                        </div>
                                        <div class="col">
                                            <label class="form-label">Извънредни часове</label>
                                            <input type="number" step="0.5" min="0" max="16" name="overtime_hours" class="form-control" value="0">
                                        </div>
                                        <div class="col">
                                            <label class="form-label">Закъснение (мин)</label>
                                            <input type="number" min="0" max="480" name="late_minutes" class="form-control" value="0">
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Бележка (напр. № на болничен лист / причина)</label>
                                        <input type="text" name="notes" class="form-control" placeholder="По желание...">
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Отказ</button>
                                    <button type="submit" class="btn btn-primary">Запиши</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

<!-- Модал за добавяне на нов служител -->
<div class="modal fade" id="addEmployeeModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="{{ route('employees.store') }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">Добавяне на нов служител</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-2 mb-2">
                        <div class="col">
                            <label class="form-label">Име *</label>
                            <input type="text" name="first_name" class="form-control" required>
                        </div>
                        <div class="col">
                            <label class="form-label">Презиме *</label>
                            <input type="text" name="surname" class="form-control" required>
                        </div>
                        <div class="col">
                            <label class="form-label">Фамилия *</label>
                            <input type="text" name="last_name" class="form-control" required>
                        </div>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col">
                            <label class="form-label">ЕГН *</label>
                            <input type="text" name="egn" class="form-control" required>
                        </div>
                        <div class="col">
                            <label class="form-label">Дата на постъпване *</label>
                            <input type="date" name="hire_date" class="form-control" required>
                        </div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Контакт</label>
                        <input type="text" name="contact" class="form-control">
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col">
                            <label class="form-label">Отдел</label>
                            <select name="department_id" class="form-select">
                                @foreach($departments as $dept)
                                    <option value="{{ $dept->id }}">{{ $dept->name ?? $dept->title ?? 'Отдел #' . $dept->id }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col">
                            <label class="form-label">Длъжност</label>
                            <select name="position_id" class="form-select">
                                @foreach($positions as $pos)
                                    <option value="{{ $pos->id }}">{{ $pos->name ?? $pos->title ?? 'Длъжност #' . $pos->id }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Начална заплата (лв.)</label>
                        <input type="number" step="0.01" name="salary" class="form-control">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Отказ</button>
                    <button type="submit" class="btn btn-success">Създай служител</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>  