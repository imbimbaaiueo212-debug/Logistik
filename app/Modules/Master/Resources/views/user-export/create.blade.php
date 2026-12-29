@extends('layouts.panel')

@section('title', 'Tambah User biMBA Shop')

@section('content')
    @php
        $label = [
            'user_login' => 'User Login', 'user_email' => 'User Email', 'display_name' => 'Display Name',
            'first_name' => 'First Name', 'last_name' => 'Last Name (NIM)', 'roles' => 'Roles (pisahkan dengan koma)',
            'billing_first_name' => 'Billing First Name', 'billing_last_name' => 'Billing Last Name (No Cab)',
            'billing_email' => 'Billing Email', 'billing_phone' => 'Billing Phone', 'billing_address_1' => 'Billing Address',
            'billing_city' => 'Billing City', 'shipping_first_name' => 'Shipping First Name', 'shipping_last_name' => 'Shipping Last Name', 'shipping_address_1' => 'Shipping Address',
        ];
        $kelasInput = 'mt-1 w-full rounded-xl border border-navy-950/15 bg-white px-3 py-2 text-sm text-navy-950 focus:outline-none focus:ring-2 focus:ring-navy-700/30';
    @endphp

    <a href="{{ route('user.export') }}" class="text-sm text-navy-950/55 hover:text-rust-600">&larr; Kembali</a>
    <h1 class="mt-1 text-2xl sm:text-[28px] leading-tight font-bold text-navy-950">Tambah User biMBA Shop</h1>
    <p class="mt-1 text-sm text-navy-950/55">Untuk menambah akun yang belum ada di hasil import. Isi minimal User Login.</p>

    @if ($errors->any())
        <div class="mt-4 rounded-xl border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-700">
            <div class="font-semibold">Data belum bisa disimpan:</div>
            <ul class="mt-1 list-disc pl-5">
                @foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('user-export.store') }}" method="POST" class="mt-4">
        @csrf
        <div class="bg-white rounded-2xl shadow-card p-5 sm:p-6">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div class="sm:col-span-2">
                    <label for="f_ID" class="block text-xs font-medium text-navy-950/60">ID (kosongkan = otomatis; isi bila sudah tahu ID WooCommerce-nya)</label>
                    <input id="f_ID" type="number" min="1" name="ID" value="{{ old('ID') }}" class="{{ $kelasInput }}">
                </div>
                @foreach ($kolom as $k)
                    <div class="{{ in_array($k, ['roles', 'billing_address_1', 'shipping_address_1']) ? 'sm:col-span-2' : '' }}">
                        <label for="f_{{ $k }}" class="block text-xs font-medium text-navy-950/60">{{ $label[$k] ?? $k }}</label>
                        @include('master::user-export._field', ['k' => $k, 'nilai' => old($k), 'opsi' => $opsi, 'kelasInput' => $kelasInput])
                    </div>
                @endforeach
            </div>
        </div>
        <div class="mt-5 flex items-center gap-3">
            <button type="submit" class="px-5 py-2.5 rounded-xl bg-navy-700 text-white text-sm font-semibold hover:bg-navy-800">Simpan user baru</button>
            <a href="{{ route('user.export') }}" class="text-sm text-navy-950/60 hover:text-rust-600">Batal</a>
        </div>
    </form>
@include('master::user-export._select2')
@endsection
