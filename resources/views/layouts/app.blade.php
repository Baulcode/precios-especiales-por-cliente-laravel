<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Tienda') · Precios especiales por cliente en Laravel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body { background: #f6f7fb; }
        .navbar-brand span { color: #4f46e5; }
        .producto-icono { font-size: 2.6rem; color: #4f46e5; }
        .precio { font-weight: 700; font-size: 1.15rem; }
        .table td, .table th { vertical-align: middle; }
    </style>
</head>
<body>
<nav class="navbar navbar-expand-lg bg-white border-bottom shadow-sm mb-4">
    <div class="container">
        <a class="navbar-brand fw-bold" href="{{ route('catalogo.index') }}"><i class="bi bi-tags"></i> Tienda <span>B2B</span></a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menu"><span class="navbar-toggler-icon"></span></button>
        <div class="collapse navbar-collapse" id="menu">
            <ul class="navbar-nav me-auto">
                <li class="nav-item"><a class="nav-link" href="{{ route('catalogo.index') }}">Catálogo</a></li>
                @auth
                    <li class="nav-item"><a class="nav-link" href="{{ route('pedidos.index') }}">Mis pedidos</a></li>
                @endauth
                @can('admin')
                    <li class="nav-item"><a class="nav-link" href="{{ route('admin.clientes.index') }}"><i class="bi bi-people"></i> Clientes</a></li>
                    <li class="nav-item"><a class="nav-link" href="{{ route('admin.grupos.index') }}">Grupos</a></li>
                    <li class="nav-item"><a class="nav-link" href="{{ route('admin.simulador') }}"><i class="bi bi-calculator"></i> Simulador</a></li>
                    <li class="nav-item"><a class="nav-link" href="{{ route('admin.pedidos.index') }}">Pedidos</a></li>
                @endcan
            </ul>
            <a href="{{ route('carrito.index') }}" class="btn btn-sm btn-outline-dark me-3">
                <i class="bi bi-cart3"></i> Carrito <span class="badge text-bg-dark">{{ $cantidadCarrito }}</span>
            </a>
            @auth
                <span class="me-2 text-secondary small">
                    <i class="bi bi-person-circle"></i> {{ auth()->user()->name }}
                    @if (auth()->user()->group)<span class="badge text-bg-primary">{{ auth()->user()->group->name }}</span>@endif
                </span>
                <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn btn-sm btn-outline-secondary">Salir</button></form>
            @else
                <a class="btn btn-sm btn-primary" href="{{ route('login') }}">Iniciar sesión</a>
            @endauth
        </div>
    </div>
</nav>

<main class="container pb-5">
    @include('partials.flash')
    @yield('content')
</main>

<footer class="text-center text-secondary small pb-4">
    Proyecto de ejemplo · Precios especiales por cliente en Laravel
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
