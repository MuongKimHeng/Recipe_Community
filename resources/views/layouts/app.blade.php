<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Home') | {{ config('app.name') }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .recipe-card-img { height: 180px; object-fit: cover; }
        .recipe-placeholder { height: 180px; background: #e9ecef; }
        .star { color: #f5a623; }

        /* Clickable rating stars (grey by default, gold when active) */
        .star-btn { background: none; border: 0; padding: 0 .1rem; font-size: 1.9rem; line-height: 1; color: #ccc; cursor: pointer; }
        .star-btn.active { color: #f5a623; }
        .star-btn:focus-visible { outline: 2px solid #0d6efd; border-radius: 4px; }
    </style>
    @stack('styles')
</head>
<body class="bg-light d-flex flex-column min-vh-100">

<nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4">
    <div class="container">
        <a class="navbar-brand" href="{{ route('recipes.index') }}">{{ config('app.name') }}</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav"
                aria-controls="mainNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav me-auto">
                <li class="nav-item">
                    <a @class(['nav-link', 'active' => request()->routeIs('recipes.index')]) href="{{ route('recipes.index') }}">Recipes</a>
                </li>
                @auth
                    <li class="nav-item">
                        <a @class(['nav-link', 'active' => request()->routeIs('recipes.create')]) href="{{ route('recipes.create') }}">New recipe</a>
                    </li>
                    <li class="nav-item">
                        <a @class(['nav-link', 'active' => request()->routeIs('favorites.index')]) href="{{ route('favorites.index') }}">My favorites</a>
                    </li>
                @endauth
            </ul>

            <ul class="navbar-nav">
                @auth
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            {{ auth()->user()->name }}
                            @if (auth()->user()->isAdmin())
                                <span class="badge text-bg-warning">admin</span>
                            @endif
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li>
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="dropdown-item">Log out</button>
                                </form>
                            </li>
                        </ul>
                    </li>
                @else
                    <li class="nav-item"><a class="nav-link" href="{{ route('login') }}">Log in</a></li>
                    <li class="nav-item"><a class="nav-link" href="{{ route('register') }}">Register</a></li>
                @endauth
            </ul>
        </div>
    </div>
</nav>

<main class="container flex-grow-1">
    @include('partials.flash')
    @yield('content')
</main>

<footer class="text-center text-muted small py-4 mt-4">
    {{ config('app.name') }} &middot; Topic E &ndash; Recipe Community
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
@stack('scripts')
</body>
</html>