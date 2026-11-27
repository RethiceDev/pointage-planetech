@extends('layouts.app')
@section('title', 'Connexion')

@section('content')
<main class="max-w-sm mx-auto p-6 min-h-screen flex flex-col justify-center">
    <form method="POST" action="{{ url('/login') }}" class="bg-white rounded-2xl shadow-lg p-6 space-y-4">
        @csrf
        <h1 class="text-xl font-bold text-center">Connexion</h1>

        @error('email')
            <p class="text-sm text-red-600 bg-red-50 rounded p-2">{{ $message }}</p>
        @enderror

        <div>
            <label class="block text-sm font-medium mb-1" for="email">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus
                   class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
        </div>
        <div>
            <label class="block text-sm font-medium mb-1" for="password">Mot de passe</label>
            <input id="password" name="password" type="password" required
                   class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
        </div>
        <button class="w-full rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2.5">Se connecter</button>
    </form>
</main>
@endsection
