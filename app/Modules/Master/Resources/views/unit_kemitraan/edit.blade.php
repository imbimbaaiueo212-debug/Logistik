@extends('layouts.panel')

@section('title', 'Edit Unit - ' . ($unitKemitraan->bimba_aiueo_unit ?? $unitKemitraan->no_cab))

@section('content')
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div class="min-w-0">
            <a href="{{ route('unit-kemitraan.index') }}" class="text-sm text-navy-950/55 hover:text-rust-600">&larr; Kembali</a>
            <h1 class="mt-1 text-2xl sm:text-[28px] leading-tight font-bold text-navy-950">Edit Unit</h1>
            <p class="mt-1 text-sm text-navy-950/55">{{ $unitKemitraan->bimba_aiueo_unit }} &middot; No Cab {{ $unitKemitraan->no_cab }} &middot; ID {{ $unitKemitraan->id_record }}</p>
        </div>
    </div>

    <form action="{{ route('unit-kemitraan.update', $unitKemitraan) }}" method="POST">
        @csrf
        @method('PUT')
        @include('master::unit_kemitraan._form')
        <div class="mt-5 flex items-center gap-3">
            <button type="submit" class="px-5 py-2.5 rounded-xl bg-navy-700 text-white text-sm font-semibold hover:bg-navy-800">Simpan perubahan</button>
            <a href="{{ route('unit-kemitraan.index') }}" class="text-sm text-navy-950/60 hover:text-rust-600">Batal</a>
        </div>
    </form>
@endsection
