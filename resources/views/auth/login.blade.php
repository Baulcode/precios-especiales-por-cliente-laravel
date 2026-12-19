@extends('layouts.app')
@section('title', 'Iniciar sesión')
@section('content')
<div class="row justify-content-center">
    <div class="col-md-5">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <h1 class="h4 mb-3">Iniciar sesión</h1>
                <form method="POST" action="{{ url('/login') }}">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label" for="email">Email</label>
                        <input type="email" class="form-control" id="email" name="email" value="{{ old('email') }}" required autofocus>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="password">Contraseña</label>
                        <input type="password" class="form-control" id="password" name="password" required>
                    </div>
                    <button class="btn btn-primary w-100">Entrar</button>
                </form>
            </div>
        </div>
        <div class="card mt-3 border-info">
            <div class="card-body small">
                <strong>Usuarios de prueba</strong> (contraseña <code>password</code>):
                <ul class="mb-0 mt-1">
                    <li><code>admin@ejemplo.com</code> · administrador</li>
                    <li><code>distribuidor@ejemplo.com</code> · grupo Distribuidor + precios propios</li>
                    <li><code>mayorista@ejemplo.com</code> · grupo Mayorista</li>
                    <li><code>cliente@ejemplo.com</code> · sin grupo (precio de lista)</li>
                </ul>
            </div>
        </div>
    </div>
</div>
@endsection
