<section class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
    <div>
        <p class="text-sm font-semibold text-[#168262]">{{ $role['label'] }}</p>
        <h1 class="mt-1 text-3xl font-semibold tracking-tight">Sandi dan Harga</h1>
        <p class="mt-2 max-w-3xl text-sm leading-6 text-[#738078]">
            @if ($roleKey === 'admin')
                Kelola jenis, kategori, kode, dan harga acuan sampah. Perubahan harga acuan hanya berlaku untuk setoran baru.
            @else
                Daftar jenis, kategori, kode, dan harga acuan sampah. Harga acuan adalah estimasi dan bukan harga final pengepul.
            @endif
        </p>
    </div>
    @if ($roleKey === 'admin')
        <button type="button" onclick="document.getElementById('modal-tambah-sandi').classList.remove('hidden'); document.getElementById('modal-tambah-sandi').classList.add('flex');" class="rounded-xl bg-[#087a59] px-4 py-3 text-sm font-semibold text-white hover:bg-[#066348]">+ Tambah Sandi</button>
    @endif
</section>

@include('portal.partials.flash')

<section class="overflow-hidden rounded-2xl border border-[#e3e9e2] bg-white shadow-sm">
    <form method="GET" class="flex flex-col gap-3 border-b border-[#edf0eb] p-4 sm:flex-row sm:items-center sm:justify-between">
        <input type="text" name="q" value="{{ request('q') }}" class="w-full rounded-xl border border-[#dce4dc] px-3 py-2.5 text-sm sm:w-80" placeholder="Cari kode atau jenis sampah...">
        <div class="flex flex-wrap items-center gap-2">
            <select name="kategori" class="rounded-xl border border-[#dce4dc] bg-white px-3 py-2.5 text-sm">
                <option value="">Semua kategori</option>
                @foreach (['Kertas', 'Plastik', 'Logam', 'Kaca', 'Lainnya'] as $kat)
                    <option value="{{ $kat }}" @selected(request('kategori') === $kat)>{{ $kat }}</option>
                @endforeach
            </select>
            <button type="submit" class="rounded-xl bg-[#087a59] px-4 py-2.5 text-sm font-semibold text-white">Filter</button>
        </div>
    </form>

    <div class="overflow-x-auto">
        <table class="w-full min-w-[680px] text-left text-sm">
            <thead class="bg-[#f7f9f6] text-xs uppercase tracking-wide text-[#78857d]">
                <tr>
                    <th class="px-4 py-4 font-semibold">Jenis</th>
                    <th class="px-4 py-4 font-semibold">Kategori</th>
                    <th class="px-4 py-4 font-semibold">Kode</th>
                    <th class="px-4 py-4 font-semibold">Harga Acuan</th>
                    <th class="px-4 py-4 font-semibold">Status</th>
                    <th class="px-4 py-4 font-semibold">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#edf0eb]">
                @forelse ($sandiList ?? [] as $s)
                    <tr class="text-[#40554b] hover:bg-[#fbfcfa]">
                        <td class="px-4 py-4 font-medium">{{ $s->jenis }}</td>
                        <td class="px-4 py-4">{{ $s->kategori }}</td>
                        <td class="px-4 py-4 font-semibold">{{ $s->kode }}</td>
                        <td class="px-4 py-4">Rp {{ number_format((float) $s->harga_acuan, 0, ',', '.') }}/kg</td>
                        <td class="px-4 py-4">
                            <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $s->is_active ? 'bg-[#e7f2e9] text-[#28704f]' : 'bg-[#f4f4f5] text-[#71717a]' }}">
                                {{ $s->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </td>
                        <td class="whitespace-nowrap px-4 py-4">
                            @php
                                $sandiDetail = [
                                    ['label' => 'Kode', 'value' => $s->kode],
                                    ['label' => 'Jenis', 'value' => $s->jenis],
                                    ['label' => 'Kategori', 'value' => $s->kategori],
                                    ['label' => 'Harga Acuan', 'value' => 'Rp ' . number_format((float) $s->harga_acuan, 0, ',', '.') . '/kg'],
                                    ['label' => 'Status', 'value' => $s->is_active ? 'Aktif' : 'Nonaktif'],
                                ];
                            @endphp
                            <div class="flex items-center gap-3">
                                <button type="button" class="lihat-detail-btn text-xs font-semibold text-[#087a59] hover:underline"
                                    data-title="Sandi {{ $s->kode }} — {{ $s->jenis }}"
                                    data-detail='@json($sandiDetail)'>Lihat detail</button>
                                @if ($roleKey === 'admin')
                                    <button type="button"
                                        onclick="openEditSandi({{ $s->id }}, '{{ addslashes($s->kode) }}', '{{ addslashes($s->jenis) }}', '{{ addslashes($s->kategori) }}', '{{ (int) $s->harga_acuan }}', {{ $s->is_active ? 'true' : 'false' }})"
                                        class="text-xs font-semibold text-[#1d4ed8] hover:underline">Edit</button>
                                    @if ($s->is_active)
                                        <form method="POST" action="{{ url('/sandi/' . $s->id) }}" onsubmit="return confirm('Nonaktifkan sandi {{ $s->kode }}?')" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-xs font-semibold text-[#b42318] hover:underline">Nonaktifkan</button>
                                        </form>
                                    @endif
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-8 text-center text-sm text-[#738078]">Data sandi belum tersedia.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

@if ($roleKey === 'admin')
    <div id="modal-tambah-sandi" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/40 p-4">
        <form method="POST" action="{{ url('/sandi/simpan') }}" class="w-full max-w-md space-y-4 rounded-2xl bg-white p-6 shadow-xl">
            @csrf
            <div class="flex items-center justify-between">
                <h3 class="text-lg font-semibold">Tambah Sandi Baru</h3>
                <button type="button" onclick="document.getElementById('modal-tambah-sandi').classList.add('hidden')" class="text-sm text-[#738078]">✕</button>
            </div>
            <label class="block text-sm font-medium">Kode Sandi<input type="text" name="kode" required maxlength="10" placeholder="Contoh: A05" class="mt-1.5 w-full rounded-xl border border-[#dce4dc] px-3 py-2.5"></label>
            <label class="block text-sm font-medium">Jenis Sampah<input type="text" name="jenis" required maxlength="50" placeholder="Contoh: Plastik Bening" class="mt-1.5 w-full rounded-xl border border-[#dce4dc] px-3 py-2.5"></label>
            <label class="block text-sm font-medium">Kategori
                <select name="kategori" required class="mt-1.5 w-full rounded-xl border border-[#dce4dc] bg-white px-3 py-2.5">
                    @foreach (['Kertas', 'Plastik', 'Logam', 'Kaca', 'Lainnya'] as $kat)<option value="{{ $kat }}">{{ $kat }}</option>@endforeach
                </select>
            </label>
            <label class="block text-sm font-medium">Harga Acuan (Rp/kg)<input type="number" name="harga_acuan" required min="1" step="1" class="mt-1.5 w-full rounded-xl border border-[#dce4dc] px-3 py-2.5"></label>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="document.getElementById('modal-tambah-sandi').classList.add('hidden')" class="rounded-xl border border-[#dce4dc] px-4 py-2 text-sm">Batal</button>
                <button type="submit" class="rounded-xl bg-[#087a59] px-4 py-2 text-sm font-semibold text-white">Simpan</button>
            </div>
        </form>
    </div>

    <div id="modal-edit-sandi" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/40 p-4">
        <form id="form-edit-sandi" method="POST" class="w-full max-w-md space-y-4 rounded-2xl bg-white p-6 shadow-xl">
            @csrf
            @method('PUT')
            <div class="flex items-center justify-between">
                <h3 id="edit-sandi-title" class="text-lg font-semibold">Edit Sandi</h3>
                <button type="button" onclick="document.getElementById('modal-edit-sandi').classList.add('hidden')" class="text-sm text-[#738078]">✕</button>
            </div>
            <label class="block text-sm font-medium">Jenis Sampah<input id="edit-sandi-jenis" type="text" name="jenis" required maxlength="50" class="mt-1.5 w-full rounded-xl border border-[#dce4dc] px-3 py-2.5"></label>
            <label class="block text-sm font-medium">Kategori
                <select id="edit-sandi-kategori" name="kategori" required class="mt-1.5 w-full rounded-xl border border-[#dce4dc] bg-white px-3 py-2.5">
                    @foreach (['Kertas', 'Plastik', 'Logam', 'Kaca', 'Lainnya'] as $kat)<option value="{{ $kat }}">{{ $kat }}</option>@endforeach
                </select>
            </label>
            <label class="block text-sm font-medium">Harga Acuan (Rp/kg)<input id="edit-sandi-harga" type="number" name="harga_acuan" required min="1" step="1" class="mt-1.5 w-full rounded-xl border border-[#dce4dc] px-3 py-2.5"></label>
            <label class="block text-sm font-medium">Status
                <select id="edit-sandi-active" name="is_active" class="mt-1.5 w-full rounded-xl border border-[#dce4dc] bg-white px-3 py-2.5">
                    <option value="1">Aktif</option>
                    <option value="0">Nonaktif</option>
                </select>
            </label>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="document.getElementById('modal-edit-sandi').classList.add('hidden')" class="rounded-xl border border-[#dce4dc] px-4 py-2 text-sm">Batal</button>
                <button type="submit" class="rounded-xl bg-[#087a59] px-4 py-2 text-sm font-semibold text-white">Simpan Perubahan</button>
            </div>
        </form>
    </div>

    <script>
        function openEditSandi(id, kode, jenis, kategori, harga, active) {
            document.getElementById('form-edit-sandi').action = '{{ url("/sandi") }}/' + id;
            document.getElementById('edit-sandi-title').textContent = 'Edit Sandi ' + kode;
            document.getElementById('edit-sandi-jenis').value = jenis;
            document.getElementById('edit-sandi-kategori').value = kategori;
            document.getElementById('edit-sandi-harga').value = harga;
            document.getElementById('edit-sandi-active').value = active ? '1' : '0';
            const m = document.getElementById('modal-edit-sandi');
            m.classList.remove('hidden');
            m.classList.add('flex');
        }
    </script>
@endif
