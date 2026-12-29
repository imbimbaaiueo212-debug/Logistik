@php
    $u = $unitKemitraan ?? null;
    $nilai = fn ($k) => old($k, $u?->{$k});
    $tgl = fn ($k) => old($k, ($u?->{$k}) instanceof \DateTimeInterface ? $u->{$k}->format('Y-m-d') : null);
    $opsPilihan = ['Active', 'Closed'];
    $jenisPilihan = ['MK', 'MK Rinda', 'MKU', 'MM', 'MMU', 'Unit Aktif', 'E-biMBA Aktif', 'E-biMBA Pasif', 'Unit Pasif'];
    $bagian = [
        'Identitas Unit' => [
            ['no_cab', 'No Cab', 'text'], ['bimba_aiueo_unit', 'biMBA AIUEO Unit', 'text'], ['status', 'Jenis Unit', 'jenis'],
            ['ops', 'Status Operasional', 'ops'], ['status_pengelolaan', 'Status Pengelolaan', 'sp'], ['mitra_pengelolaan', 'Mitra Pengelolaan', 'text'],
            ['no_telp_unit', 'No Telp Unit', 'text'], ['email_unit', 'Email Unit', 'email'],
        ],
        'Alamat Unit' => [
            ['alamat_unit', 'Alamat', 'textarea'], ['rt', 'RT', 'text'], ['rw', 'RW', 'text'], ['kel_desa', 'Kel/Desa', 'text'],
            ['kecamatan', 'Kecamatan', 'text'], ['kab_kota', 'Kab/Kota', 'text'], ['provinsi', 'Provinsi', 'text'], ['kode_pos', 'Kode Pos', 'text'],
        ],
        'Data Mitra' => [
            ['no_induk_mitra', 'No Induk Mitra', 'text'], ['nama_mitra', 'Nama Mitra', 'text'], ['email', 'Email Mitra', 'email'], ['no_hp', 'No HP Mitra', 'text'],
        ],
        'Vendor / Stokis' => [
            ['vendor_stokis_1', 'Vendor Stokis 1', 'text'], ['vendor_stokis_2', 'Vendor Stokis 2', 'text'],
        ],
        'Kontrak & Lisensi' => [
            ['nilai_lisensi', 'Nilai Lisensi', 'number'], ['persen_mitra', '% Mitra', 'number'], ['persen_ypai', '% YPAI', 'number'],
            ['awal', 'Awal', 'date'], ['akhir', 'Akhir', 'date'], ['tutup', 'Tutup', 'date'],
        ],
        'Rekening' => [
            ['bank', 'Bank', 'text'], ['no_rekening', 'No Rekening', 'text'], ['atas_nama', 'Atas Nama', 'text'],
        ],
        'Catatan' => [
            ['marketing', 'Marketing', 'text'], ['detail', 'Detail', 'textarea'], ['note', 'Note', 'textarea'],
        ],
    ];
    $kelasInput = 'mt-1 w-full rounded-xl border border-navy-950/15 bg-white px-3 py-2 text-sm text-navy-950 focus:outline-none focus:ring-2 focus:ring-navy-700/30';
@endphp

@if ($errors->any())
    <div class="mt-4 rounded-xl border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-700">
        <div class="font-semibold">Data belum bisa disimpan:</div>
        <ul class="mt-1 list-disc pl-5">
            @foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach
        </ul>
    </div>
@endif

<div class="mt-4 grid grid-cols-1 xl:grid-cols-2 gap-4">
    @foreach ($bagian as $judul => $kolom)
        <div class="bg-white rounded-2xl shadow-card p-5 sm:p-6">
            <h2 class="text-sm font-semibold text-navy-950">{{ $judul }}</h2>
            <div class="mt-3 grid grid-cols-1 sm:grid-cols-2 gap-3">
                @foreach ($kolom as [$nama, $label, $tipe])
                    <div class="{{ $tipe === 'textarea' ? 'sm:col-span-2' : '' }}">
                        <label for="f_{{ $nama }}" class="block text-xs font-medium text-navy-950/60">{{ $label }}</label>
                        @if ($tipe === 'textarea')
                            <textarea id="f_{{ $nama }}" name="{{ $nama }}" rows="2" class="{{ $kelasInput }}">{{ $nilai($nama) }}</textarea>
                        @elseif ($tipe === 'ops')
                            <select id="f_{{ $nama }}" name="{{ $nama }}" class="{{ $kelasInput }}">
                                <option value="">-</option>
                                @foreach ($opsPilihan as $o)
                                    <option value="{{ $o }}" @selected(strcasecmp((string) $nilai($nama), $o) === 0)>{{ $o }}</option>
                                @endforeach
                            </select>
                        @elseif ($tipe === 'jenis')
                            @php $j = (string) $nilai($nama); @endphp
                            <select id="f_{{ $nama }}" name="{{ $nama }}" class="{{ $kelasInput }}">
                                <option value="">-</option>
                                @foreach (array_unique(array_filter(array_merge($jenisPilihan, [$j]))) as $o)
                                    <option value="{{ $o }}" @selected($j === $o)>{{ $o }}</option>
                                @endforeach
                            </select>
                        @elseif ($tipe === 'sp')
                            @php $sp = (string) $nilai($nama); @endphp
                            <select id="f_{{ $nama }}" name="{{ $nama }}" class="{{ $kelasInput }}">
                                <option value="" @selected($sp === '')>Otomatis dari Jenis Unit</option>
                                <option value="Unit Aktif" @selected($sp === 'Unit Aktif')>Unit Aktif</option>
                                <option value="Unit Pasif" @selected($sp === 'Unit Pasif')>Unit Pasif</option>
                            </select>
                        @elseif ($tipe === 'date')
                            <input id="f_{{ $nama }}" type="date" name="{{ $nama }}" value="{{ $tgl($nama) }}" class="{{ $kelasInput }}">
                        @elseif ($tipe === 'number')
                            <input id="f_{{ $nama }}" type="number" step="any" name="{{ $nama }}" value="{{ $nilai($nama) }}" class="{{ $kelasInput }}">
                        @else
                            <input id="f_{{ $nama }}" type="{{ $tipe === 'email' ? 'email' : 'text' }}" name="{{ $nama }}" value="{{ $nilai($nama) }}" class="{{ $kelasInput }}">
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    @endforeach
</div>
