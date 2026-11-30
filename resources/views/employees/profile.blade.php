<!DOCTYPE html>
<html lang="bg">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Моят профил</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container mt-5 mb-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Моят профил</h2>
        <div class="d-flex gap-2">
            <a href="{{ url('/calendar') }}" class="btn btn-outline-primary">Към календара</a>
            <form action="{{ url('/logout') }}" method="POST" class="d-inline">
                @csrf
                <button type="submit" class="btn btn-outline-danger">Изход</button>
            </form>
        </div>
    </div>

    <!-- Основна информация -->
    <div class="card mb-4 shadow-sm">
        <div class="card-body">
            <h4 class="card-title">{{ $employee->first_name }} {{ $employee->surname }} {{ $employee->last_name }}</h4>
            <hr>
            <div class="row">
                <div class="col-md-6">
                    <p><strong>Дата на постъпване:</strong> {{ $employee->hire_date }}</p>
                    <p><strong>Контакт:</strong> {{ $employee->contact ?? 'Не е въведен' }}</p>
                    <p><strong>Отдел:</strong> Отдел #{{ $employee->department_id }}</p>
                    <p><strong>Длъжност:</strong> Длъжност #{{ $employee->position_id }}</p>
                </div>
                <div class="col-md-6">
                    <p><strong>Текуща заплата:</strong>
                        {{ $employee->salary ? number_format($employee->salary, 2) . ' лв.' : 'Не е посочена' }}
                    </p>
                    <p><strong>Оставащ платен отпуск:</strong>
                        <span class="badge bg-success">{{ $employee->remaining_leave_days ?? 20 }} дни</span>
                    </p>
                    <p><strong>Статус:</strong>
                        @if($employee->is_active ?? 1)
                            <span class="text-success fw-bold">Активен</span>
                        @else
                            <span class="text-danger fw-bold">Напуснал (от {{ $employee->termination_date }})</span>
                        @endif
                    </p>
                </div>
            </div>
        </div>
    </div>

    <!-- Преминати и записани обучения -->
    <h4>Преминати и записани обучения</h4>
    <div class="table-responsive bg-white shadow-sm p-3 rounded mb-4">
        <table class="table table-striped align-middle mb-0">
            <thead class="table-dark">
                <tr>
                    <th>Обучение</th>
                    <th>Организатор</th>
                    <th>Статус</th>
                    <th>Дата на завършване</th>
                </tr>
            </thead>
            <tbody>
                @forelse($trainings as $tr)
                    <tr>
                        <td><strong>{{ $tr->title }}</strong></td>
                        <td>{{ $tr->provider ?? '-' }}</td>
                        <td>
                            @if($tr->status === 'COMPLETED')
                                <span class="badge bg-success">Завършен</span>
                            @else
                                <span class="badge bg-warning text-dark">Записан</span>
                            @endif
                        </td>
                        <td>{{ $tr->completion_date ? \Carbon\Carbon::parse($tr->completion_date)->format('d.m.Y') : '-' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="text-center text-muted">Няма записани обучения.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Оценки на представянето -->
    <h4>Оценки на представянето</h4>
    <div class="table-responsive bg-white shadow-sm p-3 rounded mb-4">
        <table class="table table-striped align-middle mb-0">
            <thead class="table-dark">
                <tr>
                    <th>Дата</th>
                    <th>Оценка</th>
                    <th>Оценител</th>
                    <th>Обратна връзка</th>
                </tr>
            </thead>
            <tbody>
                @forelse($reviews ?? [] as $rev)
                    {{-- @var \App\Models\PerformanceReview $rev --}}
                    <tr>
                        <td>{{ \Carbon\Carbon::parse($rev->review_date)->format('d.m.Y') }}</td>
                        <td><span class="badge bg-primary">{{ $rev->rating }} / 5</span></td>
                        <td>{{ $rev->reviewer?->first_name }} {{ $rev->reviewer?->last_name }}</td>
                        <td>{{ $rev->feedback ?? '-' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="text-center text-muted">Няма записани оценки.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Регистрирани присъствия -->
    <h4>Регистрирани присъствия</h4>
    <div class="table-responsive bg-white shadow-sm p-3 rounded mb-4">
        <table class="table table-striped align-middle mb-0">
            <thead class="table-dark">
                <tr>
                    <th>Дата</th>
                    <th>Влизане</th>
                    <th>Излизане</th>
                    <th>Статус</th>
                </tr>
            </thead>
            <tbody>
                @forelse($attendances ?? [] as $att)
                    {{-- @var \App\Models\AttendanceRecord $att --}}
                    <tr>
                        <td>{{ \Carbon\Carbon::parse($att->date)->format('d.m.Y') }}</td>
                        <td>{{ $att->check_in ?? '-' }}</td>
                        <td>{{ $att->check_out ?? '-' }}</td>
                        <td><span class="badge bg-secondary">{{ $att->status }}</span></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="text-center text-muted">Няма регистрирани присъствия.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- История на назначенията -->
    <h4>История на назначенията</h4>
    <div class="table-responsive bg-white shadow-sm p-3 rounded">
        <table class="table table-striped align-middle mb-0">
            <thead class="table-dark">
                <tr>
                    <th>Отдел</th>
                    <th>Начална дата</th>
                    <th>Крайна дата</th>
                    <th>Причина</th>
                </tr>
            </thead>
            <tbody>
                @forelse($history as $record)
                    <tr>
                        <td>Отдел #{{ $record->department_id }}</td>
                        <td>{{ \Carbon\Carbon::parse($record->start_date)->format('d.m.Y') }}</td>
                        <td>{{ $record->end_date ? \Carbon\Carbon::parse($record->end_date)->format('d.m.Y') : 'Текущ' }}</td>
                        <td>{{ $record->reason ?? '-' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="text-center text-muted">Няма данни за история на назначенията.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
</body>
</html>