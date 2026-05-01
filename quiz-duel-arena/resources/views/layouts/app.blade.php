<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'Quiz Duel Arena') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="min-h-screen bg-stone-950 text-stone-100 relative overflow-x-hidden">
    <div class="animated-bg fixed inset-0 w-full h-full -z-10"></div>
    <div class="animated-bg-gradient"></div>
    <nav class="border-b border-white/10 bg-stone-950/80 p-4 backdrop-blur mb-8">
        <div class="container mx-auto flex justify-between items-center gap-4">
            <a href="{{ auth()->check() ? route('lobby') : route('login') }}" class="font-bold text-xl tracking-wide">Quiz Duel Arena</a>
            <div>
                @auth
                    <span class="mr-4 text-sm text-stone-300">{{ Auth::user()->name }}</span>
                    <form action="{{ route('logout') }}" method="POST" class="inline">
                        @csrf
                        <button type="submit" class="rounded-full border border-white/15 px-4 py-1.5 text-sm hover:bg-white/10">Logout</button>
                    </form>
                @endauth
            </div>
        </div>
    </nav>
    <div class="container mx-auto">
        @if($errors->any())
            <div class="mx-auto mb-6 max-w-3xl rounded-2xl border border-red-500/30 bg-red-500/10 px-4 py-3 text-sm text-red-100">
                <ul class="space-y-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if(session('status'))
            <div class="mx-auto mb-6 max-w-3xl rounded-2xl border border-emerald-500/30 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-100">
                {{ session('status') }}
            </div>
        @endif

        @yield('content')
    </div>
    @include('components.ui.sound-toggle')
    @include('components.ui.settings-modal')
    @stack('scripts')
</body>
</html>
