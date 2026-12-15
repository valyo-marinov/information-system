<!DOCTYPE html>
<html lang="bg">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HR Справки и анализи</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container mt-4 mb-5">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <h2 class="mb-0">Административни справки</h2>
        <div class="d-flex gap-2">
            <a href="{{ url('/employees') }}" class="btn btn-outline-secondary btn-sm">Служители</a>
            <a href="{{ url('/calendar') }}" class="btn btn-outline-primary btn-sm">Календар</a>
        </div>
    </div>

    <!-- Съобщения за успех / грешка -->
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="row">
    <!-- Кой е в отпуск днес -->
<div class="col-md-6 mb-4">
    <div class="card shadow-sm h-100 border-primary">
        <div class="card-header bg-primary text-white">
            В отпуск днес ({{ \Carbon\Carbon::parse($today)->format('d.m.Y') }})
        </div>
        <div class="card-body">
            <ul class="list-group list-group-flush">
                @forelse($onLeaveToday as $leave)
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        {{ $leave->first_name }} {{ $leave->last_name }}
                        <span class="badge bg-secondary">
                            {{ $leave->leave_name }} (до {{ \Carbon\Carbon::parse($leave->end_date)->format('d.m') }})
                        </span>
                    </li>
                @empty
                    <li class="list-group-item text-muted">Няма служители в отпуск днес.</li>
                @endforelse
            </ul>

            <hr class="my-3">
            <h6 class="text-muted mb-2">По вид отсъствие днес:</h6>
            <div class="row g-2">
                @foreach($onLeaveTodayByType ?? [] as $type)
                    @php
                        $lowerName = mb_strtolower($type->name);
                        $badgeClass = match (true) {
                            str_contains($lowerName, 'болничен') => 'bg-danger',
                            str_contains($lowerName, 'неплатен') => 'bg-secondary',
                            str_contains($lowerName, 'квалификац') || str_contains($lowerName, 'конференц') => 'bg-info text-dark',
                            default => 'bg-success',
                        };
                    @endphp
                    <div class="col-6">
                        <div class="border rounded p-2 d-flex justify-content-between align-items-center bg-light h-100">
                            <span class="small fw-semibold">{{ $type->name }}</span>
                            <span class="badge {{ $badgeClass }} rounded-pill">{{ $type->total }}</span>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
        <!-- Оставащи дни платен отпуск -->
        <div class="col-md-6 mb-4">
            <div class="card shadow-sm h-100 border-success">
                <div class="card-header bg-success text-white">Оставащ отпуск (Дни)</div>
                <div class="card-body" style="max-height: 300px; overflow-y: auto;">
                    <table class="table table-sm mb-0">
                        <thead><tr><th>Служител</th><th>Дни</th></tr></thead>
                        <tbody>
                            @foreach($leaveBalances as $balance)
                                <tr>
                                    <td>{{ $balance->first_name }} {{ $balance->last_name }}</td>
                                    <td>
                                        <span class="badge {{ $balance->remaining_leave_days < 5 ? 'bg-danger' : 'bg-success' }}">
                                            {{ $balance->remaining_leave_days }}
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Статистика по отдели -->
        <div class="col-md-6 mb-4">
            <div class="card shadow-sm h-100 border-info">
                <div class="card-header bg-info text-dark">Разпределение по отдели</div>
                <div class="card-body">
                    <table class="table table-sm mb-0">
                        <thead><tr><th>Отдел</th><th>Статус</th><th>Брой служители</th></tr></thead>
                        <tbody>
                            @foreach($employeesByDepartment as $dept)
                                <tr>
                                    <td>{{ $dept->dept_name ?? 'Без отдел' }}</td>
                                    <td>{!! $dept->is_active ? '<span class="text-success">Активни</span>' : '<span class="text-danger">Напуснали</span>' !!}</td>
                                    <td><strong>{{ $dept->total }}</strong></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Присъствия за месеца + Бързо отчитане (Директор / ЗАС) -->
        <div class="col-md-6 mb-4">
            <div class="card shadow-sm h-100 border-warning">
                <div class="card-header bg-warning text-dark">Присъствия за месеца</div>
                <div class="card-body">
                    @if(isset($employeesList) && count($employeesList) > 0)
                        <form action="{{ url('/employees/1/attendance') }}" method="POST" id="quickAttendanceForm" class="row g-2 mb-3 pb-3 border-bottom">
                            @csrf
                            <div class="col-md-6">
                                <label class="form-label small mb-1">Служител</label>
                                <select class="form-select form-select-sm" id="quickEmployeeSelect" required>
                                    @foreach($employeesList as $emp)
                                        <option value="{{ $emp->id }}">{{ $emp->first_name }} {{ $emp->last_name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small mb-1">Дата</label>
                                <input type="date" name="date" class="form-control form-control-sm" value="{{ date('Y-m-d') }}" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small mb-1">Влизане</label>
                                <input type="time" name="check_in" class="form-control form-control-sm" value="08:00">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small mb-1">Излизане</label>
                                <input type="time" name="check_out" class="form-control form-control-sm" value="17:00">
                            </div>
                            <div class="col-md-4">
                              <div class="col-md-6">
  <label class="form-label small mb-1">Статус</label>
    <select name="status" class="form-select form-select-sm" required>
        <option value="OFFICE">OFFICE (Присъствено)</option>
        <option value="REMOTE">REMOTE (Дистанционно)</option>
        <option value="SICK_LEAVE">SICK_LEAVE (Болничен)</option>
        <option value="LATE">LATE (Закъснение)</option>
    </select>
</div>
                            </div>
                            <div class="col-12">
                                <button type="submit" class="btn btn-warning btn-sm w-100">Запиши присъствие</button>
                            </div>
                        </form>
                    @endif

                    <div style="max-height: 220px; overflow-y: auto;">
                        <table class="table table-sm mb-0">
                            <thead>
                                <tr>
                                    <th>Служител</th>
                                    <th>Дни</th>
                                    <th>Часове</th>
                                    <th>Дистанц.</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($monthlyAttendance as $att)
                                    <tr>
                                        <td>{{ $att->first_name }} {{ $att->last_name }}</td>
                                        <td>{{ $att->days_present ?? '-' }}</td>
                                        <td>{{ $att->total_hours ?? 0 }} ч.</td>
                                        <td class="text-primary">{{ $att->remote_days ?? 0 }} д.</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="text-muted">Няма въведени присъствия за месеца.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('quickAttendanceForm');
    const select = document.getElementById('quickEmployeeSelect');
    if (form && select) {
        form.addEventListener('submit', function () {
            this.action = "{{ url('/employees') }}/" + select.value + "/attendance";
        });
    }
});
</script>
</body>
</html>