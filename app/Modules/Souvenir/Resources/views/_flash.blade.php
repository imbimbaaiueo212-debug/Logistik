@if(session('success'))
    <div class="mt-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm px-4 py-3 flex items-center justify-between gap-3 flex-wrap">
        <span>{{ session('success') }}</span>
        @if(session('batch_baru'))
            <a href="{{ route('souvenir.bukti', session('batch_baru')) }}" target="_blank" class="font-semibold underline">Cetak bukti serah terima</a>
        @endif
    </div>
@endif
@if(session('error'))
    <div class="mt-4 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm px-4 py-3">{{ session('error') }}</div>
@endif
@if($errors->any())
    <div class="mt-4 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm px-4 py-3">
        @foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach
    </div>
@endif
