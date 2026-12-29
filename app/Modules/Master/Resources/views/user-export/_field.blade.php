{{-- satu kolom form: Roles = Select2 multi, NIM / No Cab = Select2 (bisa ketik nilai baru), lainnya teks biasa --}}
@php
    $nilai = $nilai ?? '';
    $kelasInput = $kelasInput ?? 'mt-1 w-full rounded-xl border border-navy-950/15 bg-white px-3 py-2 text-sm text-navy-950 focus:outline-none focus:ring-2 focus:ring-navy-700/30';
@endphp
@if ($k === 'roles')
    @php $dipilih = array_values(array_filter(array_map('trim', is_array($nilai) ? $nilai : explode(',', (string) $nilai)), fn ($x) => $x !== '')); @endphp
    <select id="f_roles" name="roles[]" multiple class="js-s2 w-full" data-ph="Pilih / ketik role">
        @foreach (array_values(array_unique(array_merge($opsi['roles'], $dipilih))) as $o)
            <option value="{{ $o }}" @selected(in_array($o, $dipilih, true))>{{ $o }}</option>
        @endforeach
    </select>
@elseif (in_array($k, ['last_name', 'shipping_last_name', 'billing_last_name'], true))
    @php
        $daftar = $k === 'billing_last_name' ? $opsi['cab'] : $opsi['nim'];
        $nilai = trim((string) $nilai);
    @endphp
    <select id="f_{{ $k }}" name="{{ $k }}" class="js-s2 w-full" data-ph="{{ $k === 'billing_last_name' ? 'Pilih No Cab / ketik' : 'Pilih NIM / ketik' }}" data-tags="1" data-clear="1">
        <option value=""></option>
        @if ($nilai !== '' && ! isset($daftar[$nilai]))
            <option value="{{ $nilai }}" selected>{{ $nilai }}</option>
        @endif
        @foreach ($daftar as $v => $t)
            <option value="{{ $v }}" @selected((string) $v === $nilai)>{{ $t }}</option>
        @endforeach
    </select>
@else
    <input id="f_{{ $k }}" type="text" name="{{ $k }}" value="{{ $nilai }}" class="{{ $kelasInput }}">
@endif
