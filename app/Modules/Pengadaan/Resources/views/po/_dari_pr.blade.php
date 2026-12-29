{{-- Buat PO dari Purchase Request: pilih No PR + token. Butuh: $prSiap --}}
<form action="{{ route('po.store') }}" method="POST" class="mb-6">
    @csrf

        <!-- Ambil dari Purchase Request -->
        <div class="border border-purple-200 bg-purple-50 rounded-xl p-4 mb-4">
            <div class="font-semibold text-[#162749] mb-2">Ambil dari Purchase Request</div>
            <div class="flex flex-wrap items-end gap-3">
                <div>
                    <label class="block text-xs text-gray-600 mb-1">No PR</label>
                    <select id="prPilih" class="border p-2 rounded min-w-[18rem]">
                        <option value="">-- Pilih No PR --</option>
                        @foreach($prSiap as $pr)
                            <option value="{{ $pr->id }}" @selected((string) request('pr') === (string) $pr->id)>{{ $pr->number }} - {{ $pr->suppliers->first()?->supplier?->nama_supplier ?? $pr->suppliers->first()?->supplier?->name ?? '-' }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs text-gray-600 mb-1">Token</label>
                    <input type="text" id="prToken" maxlength="6" autocomplete="off" placeholder="6 karakter" class="border p-2 rounded w-36 font-mono uppercase tracking-widest">
                </div>
                <button type="button" id="prTampil" class="bg-purple-600 text-white px-4 py-2 rounded">Tampilkan</button>
                <button type="button" id="prBatal" class="hidden border border-gray-400 text-gray-700 px-4 py-2 rounded">Batal pakai PR</button>
            </div>
            <div id="prPesan" class="text-sm text-red-600 mt-2"></div>
            @if($prSiap->isEmpty())<div class="text-xs text-gray-500 mt-2">Belum ada Purchase Request yang disetujui dan belum dibuatkan PO.</div>@endif
        </div>
        <input type="hidden" name="quotation_id" id="prId">
        <input type="hidden" name="token" id="prTokenKirim">

        <div id="prHasil" class="hidden mb-4">
            <p class="mb-2">Supplier: <b id="prSupplier"></b></p>
            <table class="w-full border mb-2">
                <thead class="bg-gray-100"><tr><th class="p-2 text-left">Product</th><th class="p-2">Harga</th><th class="p-2">Qty</th><th class="p-2">Subtotal</th></tr></thead>
                <tbody id="prBody"></tbody>
            </table>
            <h3 class="text-right font-bold mb-4">Total: Rp <span id="prTotal">0</span></h3>
            <button class="bg-green-500 text-white px-4 py-2 rounded">Simpan PO</button>
                    </div>

</form>

<script>
function formatRupiah(angka) {
    return new Intl.NumberFormat('id-ID').format(angka);
}

// =========================
// AMBIL DARI PURCHASE REQUEST (No PR + token)
// =========================
(function () {
    const el = id => document.getElementById(id);

    function modePr(aktif) {
        el('prHasil').classList.toggle('hidden', !aktif);
        el('prBatal').classList.toggle('hidden', !aktif);
        if (!aktif) { el('prId').value = ''; el('prTokenKirim').value = ''; el('prBody').innerHTML = ''; }
    }

    function tampil() {
        const id = el('prPilih').value, token = el('prToken').value.trim().toUpperCase();
        el('prPesan').textContent = '';
        modePr(false);
        if (!id || !token) { el('prPesan').textContent = 'Pilih No PR dan isi token.'; return; }

        fetch(@json(route('po.ambil-pr')), {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': @json(csrf_token()) },
            body: JSON.stringify({ quotation_id: id, token: token })
        })
        .then(r => {
            if (r.status === 429) throw new Error('Terlalu banyak percobaan. Tunggu 1 menit.');
            return r.json().then(d => { if (!r.ok) throw new Error(d.pesan || d.message || 'Gagal memuat.'); return d; });
        })
        .then(d => {
            modePr(true);
            el('prId').value = id;
            el('prTokenKirim').value = token;
            el('prSupplier').textContent = d.supplier;
            let total = 0;
            d.baris.forEach(b => {
                const tr = document.createElement('tr');
                [b.produk, formatRupiah(b.harga), formatRupiah(b.qty), formatRupiah(b.subtotal)].forEach((v, i) => {
                    const td = document.createElement('td');
                    td.className = 'p-2 border-t' + (i ? ' text-center' : '');
                    td.textContent = v;
                    tr.appendChild(td);
                });
                el('prBody').appendChild(tr);
                total += b.subtotal;
            });
            el('prTotal').textContent = formatRupiah(total);
        })
        .catch(e => { el('prPesan').textContent = e.message; });
    }

    el('prTampil').addEventListener('click', tampil);
    el('prToken').addEventListener('input', function () { if (this.value.trim().length === 6 && el('prPilih').value) tampil(); });
    el('prToken').addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); tampil(); } });
    // datang dari tombol "Buat PO" di daftar PR: No PR sudah terpilih, tinggal isi token
    if (el('prPilih').value) el('prToken').focus();
    el('prPilih').addEventListener('change', () => { el('prToken').value = ''; el('prPesan').textContent = ''; modePr(false); });
    el('prBatal').addEventListener('click', () => { el('prPilih').value = ''; el('prToken').value = ''; modePr(false); });
})();
</script>
