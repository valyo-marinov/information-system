<!DOCTYPE html>
<html lang="bg">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Вход в системата</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light d-flex align-items-center vh-100">

<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-4">
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white text-center">
                    <h4 class="mb-0">Вход в системата</h4>
                </div>
                <div class="card-body p-4">
                    @if($errors->any())
                        <div class="alert alert-danger p-2 small">
                            {{ $errors->first() }}
                        </div>
                    @endif

                    <form action="{{ url('/login') }}" method="POST">
                        @csrf
                        <div class="mb-3">
                            <label for="login" class="form-label">Потребителско име или имейл</label>
                            <input
                                type="text"
                                name="login"
                                id="login"
                                class="form-control"
                                value="{{ old('login') }}"
                                placeholder="admin, zas или имейл@school.bg"
                                required
                                autofocus
                            >
                        </div>
                        <div class="mb-3">
                            <label for="password" class="form-label">Парола</label>
                            <input type="password" name="password" id="password" class="form-control" required>
                        </div>
                        <button type="submit" class="btn btn-primary w-100">Влез</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

</body>
</html>