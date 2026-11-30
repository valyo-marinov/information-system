<!DOCTYPE html>
<html lang="bg">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Календар за отпуски - HR Система</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.10/index.global.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@fullcalendar/core@6.1.10/locales/bg.global.min.js"></script>
</head>
<body class="bg-light">

@php
    // Взимаме текущо влезлия потребител от сесията на Laravel (таблица users)
    $user = auth()->user();

    // Търсим съответния акаунт в user_accounts само по email (без $user->name)
    $account = ($user && !empty($user->email))
        ? \Illuminate\Support\Facades\DB::table('user_accounts')
            ->whereRaw('LOWER(email) = ?', [mb_strtolower($user->email)])
            ->first()
        : null;

    // Проверка на ролите: ADMIN (директор) и MANAGER (вкл. ЗАС)
    $role = $account ? strtoupper($account->role) : '';
    $isAdmin = $role === 'ADMIN';
    $isManager = $role === 'MANAGER';
    $canManageAttendanceAndReports = in_array($role, ['ADMIN', 'MANAGER'], true);

    // Връзка към профила на служителя в таблица employees
    $employee = ($account && !empty($account->employee_id))
        ? \App\Models\Employee::find($account->employee_id)
        : null;

    // Безопасно име за показване (без $user->name)
    $displayName = $employee
        ? trim(($employee->first_name ?? '') . ' ' . ($employee->last_name ?? ''))
        : ($account->username ?? ($user->email ?? 'Потребител'));

    // Текущ филтър за статус (по подразбиране 'all')
    $currentStatus = $status ?? 'all';
@endphp

<div class="container mt-4 mb-5 bg-white p-4 rounded shadow-sm">
    <!-- 1. Горна лента -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 pb-3 border-bottom gap-2">
        <div>
            <h2 class="mb-1">Календар за заявление на отпуск</h2>
            <div class="text-muted small">
                Влезли сте като: <strong>{{ $displayName }}</strong>
                <span class="badge {{ $isAdmin ? 'bg-primary' : ($isManager ? 'bg-info text-dark' : 'bg-secondary') }} ms-1">
                    {{ $isAdmin ? 'Директор / HR' : ($isManager ? 'Ръководител (ЗАС)' : 'Служител') }}
                </span>
                @if($employee && isset($employee->remaining_leave_days))
                    <span class="ms-2 badge bg-info text-dark">
                        Оставащ платен отпуск: <strong>{{ $employee->remaining_leave_days }}</strong> дни
                    </span>
                @endif
            </div>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2">
            <a href="{{ route('employees.profile') }}" class="btn btn-outline-secondary btn-sm">Моят профил</a>
            @if($isAdmin)
                <a href="{{ route('employees.index') }}" class="btn btn-outline-primary btn-sm">Служители</a>
            @endif
            @if($canManageAttendanceAndReports)
                <a href="{{ route('reports.index') }}" class="btn btn-outline-success btn-sm">Справки</a>
            @endif
            <form method="POST" action="{{ route('logout') }}" class="m-0">
                @csrf
                <button type="submit" class="btn btn-outline-danger btn-sm px-3">Изход</button>
            </form>
        </div>
    </div>

    <!-- 2. Съобщения -->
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

    <!-- 3. Филтри и бутон за нова молба -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <div class="btn-group" role="group" id="statusFilterButtons">
            <a href="{{ url('/calendar?status=all') }}"
               class="btn btn-outline-secondary {{ $currentStatus === 'all' ? 'active' : '' }}">
               Всички
            </a>
            <a href="{{ url('/calendar?status=pending') }}"
               class="btn btn-outline-warning text-dark {{ $currentStatus === 'pending' ? 'active' : '' }}">
               Чакащи
            </a>
            <a href="{{ url('/calendar?status=approved') }}"
               class="btn btn-outline-success {{ $currentStatus === 'approved' ? 'active' : '' }}">
               Одобрени
            </a>
            <a href="{{ url('/calendar?status=rejected') }}"
               class="btn btn-outline-danger {{ $currentStatus === 'rejected' ? 'active' : '' }}">
               Отказани
            </a>
        </div>

        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#leaveModal">
            + Нова молба за отпуск
        </button>
    </div>

    <!-- 4. Календар -->
    <div id="calendar"></div>
</div>

<!-- МОДАЛ 1: Подаване на нова молба -->
<div class="modal fade" id="leaveModal" tabindex="-1" aria-labelledby="leaveModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="{{ route('leaves.store') }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title" id="leaveModalLabel">Подаване на молба за отпуск</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="leave_type_id" class="form-label">Вид отпуск</label>
                        <select class="form-select" id="leave_type_id" name="leave_type_id" required>
                            <option value="" disabled selected>-- Изберете вид отпуск --</option>
                            @foreach($leaveTypes as $type)
                                <option value="{{ $type->id }}">
                                    {{ $type->name }} ({{ $type->is_paid ? 'Платен' : 'Неплатен' }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="start_date" class="form-label">Начална дата</label>
                        <input type="date" class="form-control" id="start_date" name="start_date" required>
                    </div>

                    <div class="mb-3">
                        <label for="end_date" class="form-label">Крайна дата</label>
                        <input type="date" class="form-control" id="end_date" name="end_date" required>
                    </div>

                    <div class="mb-3">
                        <label for="reason" class="form-label">Причина / Бележка</label>
                        <textarea class="form-control" id="reason" name="reason" rows="3" placeholder="Въведете причина (по желание)..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Отказ</button>
                    <button type="submit" class="btn btn-primary">Изпрати молбата</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- МОДАЛ 2: Преглед, отмяна (за служител) и одобрение/отказ (за директор) -->
<div class="modal fade" id="approveLeaveModal" tabindex="-1" aria-labelledby="approveLeaveModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="approveLeaveModalLabel">Детайли за молба за отпуск</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="mb-2"><strong>Служител:</strong> <span id="modal-employee-name"></span></p>
                <p class="mb-2"><strong>Вид отпуск:</strong> <span id="modal-leave-type"></span></p>
                <p class="mb-2"><strong>Период:</strong> <span id="modal-period"></span></p>
                <p class="mb-2"><strong>Статус:</strong> <span id="modal-status" class="badge"></span></p>
                <p class="mb-0"><strong>Причина:</strong> <span id="modal-reason"></span></p>
                <input type="hidden" id="modal-leave-id">
            </div>
            <div class="modal-footer d-flex justify-content-between">
                <div>
                    <button type="button" id="btn-cancel-leave" class="btn btn-outline-danger d-none" onclick="cancelLeave()">
                        Отмени молбата
                    </button>
                </div>
                <div class="d-flex gap-2">
                    @if($isAdmin)
                        <button type="button" class="btn btn-danger" onclick="submitStatus('rejected')">Откажи</button>
                        <button type="button" class="btn btn-success" onclick="submitStatus('approved')">Одобри</button>
                    @else
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Затвори</button>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var calendarEl = document.getElementById('calendar');
    var leaveModal = new bootstrap.Modal(document.getElementById('leaveModal'));
    var approveModal = new bootstrap.Modal(document.getElementById('approveLeaveModal'));

    var calendar = new FullCalendar.Calendar(calendarEl, {
        initialView: 'dayGridMonth',
        locale: 'bg',
        firstDay: 1,
        selectable: true,
        events: @json($events),

        select: function(info) {
            let startDate = info.startStr;
            let endDate = new Date(info.end);
            endDate.setDate(endDate.getDate() - 1);
            let formattedEnd = endDate.toISOString().split('T')[0];

            if (formattedEnd < startDate) {
                formattedEnd = startDate;
            }

            document.getElementById('start_date').value = startDate;
            document.getElementById('end_date').value = formattedEnd;
            document.getElementById('reason').value = '';
            leaveModal.show();
        },

        eventClick: function(info) {
            let eventObj = info.event;
            let status = eventObj.extendedProps.status || 'pending';

            let startStr = eventObj.startStr;
            let endStr = startStr;
            if (eventObj.end) {
                let endDate = new Date(eventObj.end);
                endDate.setDate(endDate.getDate() - 1);
                endStr = endDate.toISOString().split('T')[0];
            }

            document.getElementById('modal-employee-name').innerText = eventObj.title;
            document.getElementById('modal-leave-type').innerText = eventObj.extendedProps.leave_type || 'Няма данни';
            document.getElementById('modal-period').innerText = (startStr === endStr) ? startStr : (startStr + ' до ' + endStr);
            document.getElementById('modal-reason').innerText = eventObj.extendedProps.reason || 'Няма посочена';
            document.getElementById('modal-leave-id').value = eventObj.id;

            let statusBadge = document.getElementById('modal-status');
            statusBadge.className = 'badge';
            if (status === 'approved') {
                statusBadge.classList.add('bg-success');
                statusBadge.innerText = 'Одобрена';
            } else if (status === 'rejected') {
                statusBadge.classList.add('bg-danger');
                statusBadge.innerText = 'Отказана';
            } else {
                statusBadge.classList.add('bg-warning', 'text-dark');
                statusBadge.innerText = 'Чакаща';
            }

            // Показваме бутона "Отмени молбата" само ако служителят е подател и статусът е pending
            let cancelBtn = document.getElementById('btn-cancel-leave');
            if (eventObj.extendedProps.can_cancel) {
                cancelBtn.classList.remove('d-none');
            } else {
                cancelBtn.classList.add('d-none');
            }

            approveModal.show();
        }
    });

    calendar.render();
});

// Одобрение или отказ от Директор
function submitStatus(newStatus) {
    let leaveId = document.getElementById('modal-leave-id').value;

    fetch("{{ url('/leaves') }}/" + leaveId + "/status", {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
        },
        body: JSON.stringify({ status: newStatus })
    })
    .then(async res => {
        let data = await res.json();
        if (!res.ok) {
            throw new Error(data.error || 'Възникна грешка при обновяване на статуса.');
        }
        return data;
    })
    .then(data => {
        alert(data.message || 'Статусът е обновен успешно!');
        location.reload();
    })
    .catch(err => {
        alert(err.message);
    });
}

// Отмяна на собствена чакаща молба от служителя
function cancelLeave() {
    if (!confirm('Сигурни ли сте, че искате да отмените тази молба?')) {
        return;
    }

    let leaveId = document.getElementById('modal-leave-id').value;

    fetch("{{ url('/leaves') }}/" + leaveId + "/cancel", {
        method: 'DELETE',
        headers: {
            'Accept': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
        }
    })
    .then(async res => {
        let data = await res.json();
        if (!res.ok) {
            throw new Error(data.error || 'Грешка при отмяна на молбата.');
        }
        return data;
    })
    .then(data => {
        alert(data.message || 'Молбата е отменена успешно!');
        location.reload();
    })
    .catch(err => {
        alert(err.message);
    });
}
</script>

</body>
</html>