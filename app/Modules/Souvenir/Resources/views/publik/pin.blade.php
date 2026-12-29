@extends('souvenir::publik.layout')

@section('title', 'Masukkan PIN')

@section('content')
<div class="min-h-screen flex items-center justify-center p-4">
    <form method="POST" action="{{ route('souvenir.publik.pin', $token) }}" class="bg-white rounded-2xl shadow-card p-6 w-full max-w-sm">
        @csrf
        <h1 class="text-lg font-semibold">Serah Terima Souvenir</h1>
        <p class="text-sm text-navy-950/60 mt-1">Masukkan PIN yang diberikan oleh admin.</p>
        @if($errors->any())<div class="mt-3 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm px-3 py-2">{{ $errors->first() }}</div>@endif
        <input type="password" name="pin" inputmode="numeric" autocomplete="off" autofocus required maxlength="20"
               class="mt-4 w-full border border-navy-950/15 rounded-xl px-4 py-3 text-lg tracking-widest text-center">
        <button class="mt-4 w-full bg-navy-700 hover:bg-navy-800 text-white font-semibold rounded-xl py-3">Buka</button>
    </form>
</div>
@endsection
