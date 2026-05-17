@extends('layouts.app')
@section('title', 'Mon Dashboard')
@section('meta_description', 'Votre espace personnel sécurisé')

@section('sidebar')
<a href="{{ route('user.dashboard') }}" class="nav-link active flex items-center gap-3 px-4 py-2.5 rounded-lg text-sm text-white">
    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-4 0a1 1 0 01-1-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 01-1 1h-2z"/></svg>
    Dashboard
</a>
<a href="{{ route('user.profile') }}" class="nav-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-sm text-gray-400 hover:text-white">
    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
    Mon profil
</a>
@endsection

@section('content')
<!-- Welcome -->
<div class="mb-8">
    <h1 class="text-2xl font-bold text-white">Bonjour, {{ $user->name }} 👋</h1>
    <p class="text-gray-400 mt-1">Bienvenue dans votre espace personnel</p>
</div>

<!-- Info Cards -->
<div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
    <div class="glass rounded-xl p-6 glow-card transition-all duration-300">
        <div class="flex items-center gap-4">
            <div class="w-14 h-14 rounded-2xl bg-gradient-to-br from-brand-500 to-brand-700 flex items-center justify-center text-xl font-bold text-white shadow-lg">
                {{ strtoupper(substr($user->name, 0, 2)) }}
            </div>
            <div>
                <h2 class="text-lg font-semibold text-white">{{ $user->name }}</h2>
                <p class="text-sm text-gray-400">{{ $user->email }}</p>
            </div>
        </div>
    </div>

    <div class="glass rounded-xl p-6 glow-card transition-all duration-300">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-sm text-gray-400">Votre rôle</p>
                <p class="text-lg font-semibold text-white mt-1">{{ ucfirst($user->role) }}</p>
            </div>
            <span class="inline-flex px-3 py-1 rounded-full text-sm font-medium bg-brand-500/10 text-brand-400 ring-1 ring-brand-500/20">
                {{ ucfirst($user->role) }}
            </span>
        </div>
    </div>
</div>

<!-- Profile Details -->
<div class="glass rounded-xl glow-brand">
    <div class="px-6 py-4 border-b border-white/5">
        <h2 class="text-lg font-semibold text-white">Informations du compte</h2>
    </div>
    <div class="p-6 space-y-4">
        <div class="flex items-center justify-between py-3 border-b border-white/5">
            <span class="text-sm text-gray-400">Nom</span>
            <span class="text-sm text-white font-medium">{{ $user->name }}</span>
        </div>
        <div class="flex items-center justify-between py-3 border-b border-white/5">
            <span class="text-sm text-gray-400">Email</span>
            <span class="text-sm text-white font-medium">{{ $user->email }}</span>
        </div>
        <div class="flex items-center justify-between py-3 border-b border-white/5">
            <span class="text-sm text-gray-400">Keycloak ID</span>
            <span class="text-sm text-gray-500 font-mono">{{ $user->keycloak_id }}</span>
        </div>
        <div class="flex items-center justify-between py-3">
            <span class="text-sm text-gray-400">Membre depuis</span>
            <span class="text-sm text-white font-medium">{{ $user->created_at?->format('d/m/Y') }}</span>
        </div>
    </div>
    <div class="px-6 py-4 border-t border-white/5">
        <a href="{{ route('user.profile') }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-brand-600 hover:bg-brand-700 text-white text-sm font-medium transition-colors">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
            Modifier mon profil
        </a>
    </div>
</div>
@endsection
