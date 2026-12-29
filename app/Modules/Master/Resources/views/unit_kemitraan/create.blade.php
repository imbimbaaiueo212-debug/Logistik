@extends('layouts.panel')

@section('title', 'Tambah Unit Baru')

@section('content')
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div class="min-w-0">
            <a href="{{ route('unit-kemitraan.index') }}" class="text-sm text-navy-950/55 hover:text-rust-600">&larr; Kembali</a>
            <h1 class="mt-1 text-2xl sm:text-[28px] leading-tight font-bold text-navy-950">Tambah Unit Baru</h1>
        </div>
    </div>

    <form action="{{ route('unit-kemitraan.store') }}" method="POST">
        @csrf
        <div class="mt-4 bg-white rounded-2xl shadow-card p-5 sm:p-6 max-w-md">
            <label for="f_id_record" class="block text-xs font-medium text-navy-950/60">ID Record (contoh: MG5400)</label>
            <input id="f_id_record" type="text" name="id_record" value="{{ old('id_record') }}" required
                   class="mt-1 w-full rounded-xl border border-navy-950/15 bg-white px-3 py-2 text-sm text-navy-950 focus:outline-none focus:ring-2 focus:ring-navy-700/30">
        </div>
        @include('master::unit_kemitraan._form')
        <div class="mt-5 flex items-center gap-3">
            <button type="submit" class="px-5 py-2.5 rounded-xl bg-navy-700 text-white text-sm font-semibold hover:bg-navy-800">Simpan</button>
            <a href="{{ route('unit-kemitraan.index') }}" class="text-sm text-navy-950/60 hover:text-rust-600">Batal</a>
        </div>
    </form>
@endsection
