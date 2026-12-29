@extends('layouts.panel')

@section('title', 'Detail Supplier')

@section('content')
@php
    $label = fn ($k) => match ($k) {
        'kode_supplier' => 'SKU / Kode',
        'nama_supplier' => 'Nama',
        'email'         => 'Email',
        'phone', 'telepon', 'no_hp', 'no_telp' => 'Phone',
        default         => ucwords(str_replace('_', ' ', $k)),
    };
    $tipe = fn ($k) => $k === 'email' ? 'email' : 'text';
@endphp
<div class="bg-white rounded-2xl shadow p-6">

    @if(session('success'))
        <div class="mb-4 p-3 bg-green-100 text-green-700 rounded-lg">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="mb-4 p-3 bg-red-100 text-red-700 rounded-lg">{{ session('error') }}</div>
    @endif
    @if($errors->any())
        <div class="mb-4 p-3 bg-red-100 text-red-700 rounded-lg text-sm">
            @foreach($errors->all() as $e) <div>{{ $e }}</div> @endforeach
        </div>
    @endif

    <h3 class="text-xl font-semibold mb-6">Detail Supplier</h3>

    {{-- Tambah supplier --}}
    <div class="bg-gray-50 border border-gray-200 rounded-xl p-5 mb-8">
        <h4 class="font-medium mb-4">Tambah Supplier</h4>
        <form action="{{ route('supplier-detail.store') }}" method="POST">
            @csrf
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                @foreach($kolom as $k)
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">{{ $label($k) }}</label>
                        <input type="{{ $tipe($k) }}" name="{{ $k }}" value="{{ old($k) }}" autocomplete="off"
                               {{ $k === 'nama_supplier' ? 'required' : '' }}
                               class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:border-blue-500">
                    </div>
                @endforeach
            </div>
            <button class="mt-4 bg-blue-600 hover:bg-blue-700 text-white px-5 py-2 rounded-lg text-sm">Tambah</button>
        </form>
    </div>

    {{-- Daftar supplier --}}
    <table class="w-full border border-gray-200 text-sm">
        <thead class="bg-gray-50">
            <tr>
                <th class="p-3 text-left w-12">No</th>
                @foreach($kolom as $k)
                    <th class="p-3 text-left">{{ $label($k) }}</th>
                @endforeach
                <th class="p-3 text-center">Aksi</th>
            </tr>
        </thead>
        <tbody>
        @forelse($suppliers as $i => $s)
            <tr class="border-t">
                <td class="p-3">{{ $i + 1 }}</td>
                @foreach($kolom as $k)
                    <td class="p-3">
                        {{ $s->$k }}
                        @if($k === 'email' && empty($s->email))
                            <span class="text-xs text-amber-600">belum diisi</span>
                        @endif
                    </td>
                @endforeach
                <td class="p-3 text-center whitespace-nowrap">
                    <button type="button" onclick="document.getElementById('edit-{{ $s->id }}').classList.toggle('hidden')"
                            class="bg-yellow-400 hover:bg-yellow-500 text-white px-3 py-1 rounded text-xs">Edit</button>
                    <form action="{{ route('supplier-detail.destroy', $s->id) }}" method="POST" class="inline"
                          onsubmit="return confirm('Yakin ingin menghapus supplier ini?')">
                        @csrf @method('DELETE')
                        <button class="bg-red-500 hover:bg-red-600 text-white px-3 py-1 rounded text-xs">Hapus</button>
                    </form>
                </td>
            </tr>
            <tr id="edit-{{ $s->id }}" class="{{ (int) request('edit') === (int) $s->id ? '' : 'hidden' }} bg-gray-50 border-t">
                <td colspan="{{ count($kolom) + 2 }}" class="p-4">
                    <form action="{{ route('supplier-detail.update', $s->id) }}" method="POST">
                        @csrf @method('PUT')
                        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                            @foreach($kolom as $k)
                                <div>
                                    <label class="block text-xs font-medium text-gray-600 mb-1">{{ $label($k) }}</label>
                                    <input type="{{ $tipe($k) }}" name="{{ $k }}" value="{{ $s->$k }}" autocomplete="off"
                                           {{ $k === 'nama_supplier' ? 'required' : '' }}
                                           class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                                </div>
                            @endforeach
                        </div>
                        <button class="mt-3 bg-blue-600 hover:bg-blue-700 text-white px-4 py-1.5 rounded-lg text-sm">Simpan</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="{{ count($kolom) + 2 }}" class="p-4 text-center text-gray-500">Belum ada data supplier.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
