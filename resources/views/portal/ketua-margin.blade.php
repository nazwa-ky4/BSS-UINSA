<section class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
    <div>
        <p class="text-sm font-semibold text-[#168262]">Ketua BSS</p>
        <h1 class="mt-1 text-3xl font-semibold tracking-tight">Kelola Tarif Margin per Kg</h1>
        <p class="mt-2 max-w-3xl text-sm leading-6 text-[#738078]">Atur tarif margin per kilogram untuk setiap kategori atau jenis sampah. Margin ini menjadi acuan otomatis saat periode pengepulan terbentuk.</p>
    </div>
</section>

@include('portal.partials.flash')

@php
    $kategoriGroups = ($sandiList ?? collect())->groupBy('kategori');
    $kategoriNames = ['Kertas', 'Plastik', 'Logam', 'Kaca', 'Lainnya'];
@endphp

<section class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
    @foreach ($kategoriNames as $kat)
        @php
            $items = $kategoriGroups->get($kat, collect());
            $minMargin = $items->min('margin_per_kg');
            $maxMargin = $items->max('margin_per_kg');
        @endphp
        <div class="rounded-2xl border border-[#e3e9e2] bg-white p-4 shadow-sm">
            <span class="text-xs font-semibold uppercase tracking-wide text-[#78857d]">{{ $kat }}</span>
            <strong class="mt-2 block text-lg text-[#183b31]">
                @if ($items->isEmpty())
                    —
                @elseif ((float) $minMargin === (float) $maxMargin)
                    Rp {{ number_format((float) $minMargin, 0, ',', '.') }}/kg
                @else
                    Rp {{ number_format((float) $minMargin, 0, ',', '.') }} – {{ number_format((float) $maxMargin, 0, ',', '.') }}/kg
                @endif
            </strong>
            <span class="mt-1 block text-xs text-[#738078]">{{ $items->count() }} jenis sampah</span>
        </div>
    @endforeach
</section>

<section class="rounded-2xl border border-[#e3e9e2] bg-white p-5 shadow-sm">
    <h2 class="text-lg font-semibold">Atur Margin per Kategori Sampah</h2>
    <p class="mt-1 text-sm text-[#738078]">Menerapkan tarif margin (Rp/kg) sekaligus ke seluruh jenis sampah pada kategori yang dipilih.</p>
    <form method="POST" action="{{ url('/margin/kategori') }}" class="mt-4 grid gap-4 sm:grid-cols-3 sm:items-end">
        @csrf
        <label class="block text-sm font-medium">Kategori Sampah
            <select name="kategori" required class="mt-1.5 w-full rounded-xl border border-[#dce4dc] bg-white px-3 py-2.5">
                @foreach ($kategoriNames as $kat)
                    <option value="{{ $kat }}" @selected(old('kategori') === $kat)>{{ $kat }}</option>
                @endforeach
            </select>
        </label>
        <label class="block text-sm font-medium">Tarif Margin (Rp/kg)
            <input type="number" name="margin_per_kg" min="0" step="1" value="{{ old('margin_per_kg', 0) }}" required class="mt-1.5 w-full rounded-xl border border-[#dce4dc] px-3 py-2.5" placeholder="Contoh: 200">
        </label>
        <div>
            <button type="submit" class="w-full rounded-xl bg-[#087a59] px-4 py-2.5 text-sm font-semibold text-white hover:bg-[#066348]">Simpan Margin Kategori</button>
        </div>
    </form>
</section>

<section class="overflow-hidden rounded-2xl border border-[#e3e9e2] bg-white shadow-sm">
    <div class="border-b border-[#edf0eb] p-4">
        <h2 class="text-lg font-semibold">Daftar Margin per Jenis / Sandi Sampah</h2>
        <p class="mt-1 text-xs text-[#738078]">Anda juga dapat menyesuaikan tarif margin untuk masing-masing sandi secara terpisah.</p>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full min-w-[760px] text-left text-sm">
            <thead class="bg-[#f7f9f6] text-xs uppercase tracking-wide text-[#78857d]">
                <tr>
                    <th class="px-4 py-4 font-semibold">Kode</th>
                    <th class="px-4 py-4 font-semibold">Jenis Sampah</th>
                    <th class="px-4 py-4 font-semibold">Kategori</th>
                    <th class="px-4 py-4 font-semibold">Harga Acuan</th>
                    <th class="px-4 py-4 font-semibold">Margin / kg</th>
                    <th class="px-4 py-4 font-semibold">Estimasi Harga Fix</th>
                    <th class="px-4 py-4 font-semibold">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#edf0eb]">
                @forelse ($sandiList ?? [] as $s)
                    @php
                        $marginVal = (float) ($s->margin_per_kg ?? 0);
                        $acuanVal = (float) $s->harga_acuan;
                        $estFix = max(0, $acuanVal - $marginVal);
                    @endphp
                    <tr class="text-[#40554b] hover:bg-[#fbfcfa]">
                        <td class="px-4 py-4 font-semibold">{{ $s->kode }}</td>
                        <td class="px-4 py-4 font-medium">{{ $s->jenis }}</td>
                        <td class="px-4 py-4">{{ $s->kategori }}</td>
                        <td class="px-4 py-4">Rp {{ number_format($acuanVal, 0, ',', '.') }}/kg</td>
                        <td class="px-4 py-4 font-semibold text-[#087a59]">Rp {{ number_format($marginVal, 0, ',', '.') }}/kg</td>
                        <td class="px-4 py-4">Rp {{ number_format($estFix, 0, ',', '.') }}/kg</td>
                        <td class="whitespace-nowrap px-4 py-4">
                            <button type="button"
                                onclick="openEditMargin({{ $s->id }}, '{{ addslashes($s->kode) }}', '{{ addslashes($s->jenis) }}', {{ (int) $acuanVal }}, {{ (int) $marginVal }})"
                                class="rounded-lg bg-[#e8f3e9] px-3 py-1.5 text-xs font-semibold text-[#087a59] hover:bg-[#d4ecd6]">Ubah Margin</button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-8 text-center text-sm text-[#738078]">Data sandi sampah belum tersedia.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

<div id="modal-edit-margin" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/40 p-4">
    <form id="form-edit-margin" method="POST" class="w-full max-w-md space-y-4 rounded-2xl bg-white p-6 shadow-xl">
        @csrf
        @method('PUT')
        <div class="flex items-center justify-between border-b border-[#edf0eb] pb-3">
            <div>
                <p class="text-xs font-semibold text-[#168262]">Ketua BSS</p>
                <h3 id="edit-margin-title" class="text-lg font-semibold">Ubah Margin</h3>
            </div>
            <button type="button" onclick="document.getElementById('modal-edit-margin').classList.add('hidden')" class="text-sm text-[#738078]">✕</button>
        </div>
        <p id="edit-margin-info" class="text-xs text-[#738078]"></p>
        <label class="block text-sm font-medium">Tarif Margin (Rp/kg)
            <input id="edit-margin-input" type="number" name="margin_per_kg" min="0" step="1" required class="mt-1.5 w-full rounded-xl border border-[#dce4dc] px-3 py-2.5">
        </label>
        <div class="flex justify-end gap-2 pt-2">
            <button type="button" onclick="document.getElementById('modal-edit-margin').classList.add('hidden')" class="rounded-xl border border-[#dce4dc] px-4 py-2 text-sm">Batal</button>
            <button type="submit" class="rounded-xl bg-[#087a59] px-4 py-2 text-sm font-semibold text-white">Simpan Margin</button>
        </div>
    </form>
</div>

<script>
    function openEditMargin(id, kode, jenis, acuan, margin) {
        document.getElementById('form-edit-margin').action = '{{ url("/margin/sandi") }}/' + id;
        document.getElementById('edit-margin-title').textContent = 'Ubah Margin — ' + kode + ' (' + jenis + ')';
        document.getElementById('edit-margin-info').textContent = 'Harga Acuan: Rp ' + acuan.toLocaleString('id-ID') + '/kg (margin maksimal tidak boleh melebihi harga acuan).';
        const input = document.getElementById('edit-margin-input');
        input.max = acuan;
        input.value = margin;
        const m = document.getElementById('modal-edit-margin');
        m.classList.remove('hidden');
        m.classList.add('flex');
    }
</script>
