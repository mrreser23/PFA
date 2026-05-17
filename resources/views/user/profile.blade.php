@extends('layouts.app')
@section('title', 'Mon Profil')

@section('sidebar')
<a href="{{ route('user.dashboard') }}" class="nav-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-sm text-gray-400 hover:text-white">
    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-4 0a1 1 0 01-1-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 01-1 1h-2z"/></svg>
    Dashboard
</a>
<a href="{{ route('user.profile') }}" class="nav-link active flex items-center gap-3 px-4 py-2.5 rounded-lg text-sm text-white">
    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
    Mon profil
</a>
@endsection

@section('content')
<div class="max-w-2xl">
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-white">Mon profil</h1>
        <p class="text-gray-400 mt-1">Gérez vos informations personnelles</p>
    </div>

    <div class="glass rounded-xl p-6">
        <form method="POST" action="{{ route('user.profile.update') }}" class="space-y-5">
            @csrf @method('PUT')
            <div>
                <label for="name" class="block text-sm font-medium text-gray-300 mb-1.5">Nom complet</label>
                <input type="text" id="name" name="name" value="{{ old('name', $user->name) }}" required
                    class="w-full px-4 py-3 rounded-xl bg-white/5 border border-white/10 text-white focus:border-brand-500 focus:ring-1 focus:ring-brand-500 outline-none transition">
                @error('name')<p class="text-red-400 text-xs mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-300 mb-1.5">Email</label>
                <input type="email" value="{{ $user->email }}" disabled
                    class="w-full px-4 py-3 rounded-xl bg-white/5 border border-white/10 text-gray-500 cursor-not-allowed">
                <p class="text-xs text-gray-500 mt-1">L'email est géré par Keycloak et ne peut pas être modifié ici.</p>
            </div>
            <div class="pt-2">
                <button type="submit" class="px-6 py-3 rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-semibold transition-colors">
                    Mettre à jour
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
