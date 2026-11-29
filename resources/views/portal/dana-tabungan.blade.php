<section class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
    <div>
        <p class="text-sm font-semibold text-[#168262]">{{ $role['label'] }}</p>
        <h1 class="mt-1 text-3xl font-semibold tracking-tight">{{ $roleKey === 'admin' ? 'Kelola Buku Tabungan Nasabah' : 'Dana Tabungan Nasabah' }}</h1>
        <p class="mt-2 max-w-3xl text-sm leading-6 text-[#738078]">
            {{ $roleKey === 'admin' ? 'Pantau saldo tabungan dan lakukan koreksi beraudit jika terdapat kesalahan pencatatan.' : 'Pemantauan total Dana Tabungan Nasabah dan rincian saldo tiap nasabah secara terpisah dari Kas BSS.' }}
        </p>
    </div>
    @if ($roleKey === 'admin')
        <button type="button" onclick="document.getElementById('koreksi-modal').classList.remove('hidden'); document.getElementById('koreksi-modal').classList.add('flex');"
                class="rounded-xl bg-[#087a59] px-4 py-3 text-sm font-semibold text-white hover:bg-[#066348]">
            + Koreksi Buku Tabungan
        </button>
    @endif
</section>

@include('portal.partials.flash')

@php
    $dtSum = $danaTabunganSummary ?? [];
    $nasabahRows = $nasabahTabunganList ?? collect();
    $mutasiRows = $mutasiDanaList ?? collect();
@endphp

<section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <article class="rounded-2xl border border-[#e3e9e2] bg-white p-5 shadow-sm">
        <span class="text-sm text-[#718078]">Total Dana Tabungan</span>
        <strong class="mt-3 block text-2xl text-[#087a59]">Rp {{ number_format((float) ($dtSum['total_dana'] ?? 0), 2, ',', '.') }}</strong>
        <span class="mt-1 block text-xs text-[#89948d]">Terpisah dari Kas BSS</span>
    </article>
    <article class="rounded-2xl border border-[#e3e9e2] bg-white p-5 shadow-sm">
        <span class="text-sm text-[#718078]">Total Saldo Tersedia</span>
        <strong class="mt-3 block text-2xl">Rp {{ number_format((float) ($dtSum['total_saldo_tersedia'] ?? 0), 2, ',', '.') }}</strong>
        <span class="mt-1 block text-xs text-[#89948d]">Dapat dicairkan nasabah</span>
    </article>
    <article class="rounded-2xl border border-[#e3e9e2] bg-white p-5 shadow-sm">
        <span class="text-sm text-[#718078]">Saldo Tertahan Pencairan</span>
        <strong class="mt-3 block text-2xl text-amber-700">Rp {{ number_format((float) ($dtSum['total_saldo_tertahan'] ?? 0), 2, ',', '.') }}</strong>
        <span class="mt-1 block text-xs text-[#89948d]">Menunggu verifikasi/serah terima</span>
    </article>
    <article class="rounded-2xl border border-[#e3e9e2] bg-white p-5 shadow-sm">
        <span class="text-sm text-[#718078]">Jumlah Buku Tabungan</span>
        <strong class="mt-3 block text-2xl">{{ $dtSum['jumlah_nasabah'] ?? 0 }}</strong>
        <span class="mt-1 block text-xs {{ ($dtSum['is_invariant_valid'] ?? true) ? 'text-[#087a59]' : 'text-[#b42318]' }}">
            {{ ($dtSum['is_invariant_valid'] ?? true) ? 'Konsisten dengan akumulasi Saldo Fix' : 'Perlu pemeriksaan saldo' }}
        </span>
    </article>
</section>

<section class="overflow-hidden rounded-2xl border border-[#e3e9e2] bg-white shadow-sm">
    <div class="flex flex-col gap-3 border-b border-[#edf0eb] p-4 sm:flex-row sm:items-center sm:justify-between">
        <h2 class="text-base font-semibold text-[#1d2d25]">Rincian Saldo Nasabah</h2>
        <form method="GET" action="{{ url('/portal/' . $roleKey . '/buku-tabungan') }}" class="flex items-center gap-2">
            <input name="q" value="{{ request()->query('q', '') }}" placeholder="Cari nama / no. rekening..."
                   class="w-64 rounded-xl border border-[#dce4dc] px-3 py-2 text-sm">
            <button type="submit" class="rounded-xl bg-[#087a59] px-4 py-2 text-sm font-semibold text-white">Cari</button>
        </form>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full min-w-[760px] text-left text-sm">
            <thead class="bg-[#f7f9f6] text-xs uppercase tracking-wide text-[#78857d]">
                <tr>
                    <th class="px-4 py-3 font-semibold">No. Rekening</th>
                    <th class="px-4 py-3 font-semibold">Nama Nasabah</th>
                    <th class="px-4 py-3 font-semibold">Saldo Fix</th>
                    <th class="px-4 py-3 font-semibold">Tertahan</th>
                    <th class="px-4 py-3 font-semibold">Saldo Tersedia</th>
                    <th class="px-4 py-3 font-semibold">Status</th>
                    <th class="px-4 py-3 font-semibold">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#edf0eb]">
                @forelse ($nasabahRows as $n)
                    @php
                        $buku = $n->bukuTabungan;
                        $fix = (float) ($buku?->saldo_fix_total ?? 0);
                        $tertahan = (float) ($buku?->saldo_tertahan_pencairan ?? 0);
                        $tersedia = (float) ($buku?->saldo_tersedia ?? 0);
                        $detailData = [
                            ['label' => 'No. Rekening', 'value' => $n->no_rekening],
                            ['label' => 'Nama Nasabah', 'value' => $n->user?->nama_lengkap ?? '-'],
                            ['label' => 'Email', 'value' => $n->user?->email ?? '-'],
                            ['label' => 'Saldo Fix', 'value' => 'Rp ' . number_format($fix, 2, ',', '.')],
                            ['label' => 'Tertahan Pencairan', 'value' => 'Rp ' . number_format($tertahan, 2, ',', '.')],
                            ['label' => 'Saldo Tersedia', 'value' => 'Rp ' . number_format($tersedia, 2, ',', '.')],
                            ['label' => 'Status Akun', 'value' => $n->user?->status_akun ?? '-'],
                        ];
                    @endphp
                    <tr class="text-[#40554b] hover:bg-[#fbfcfa]">
                        <td class="px-4 py-3 font-medium">{{ $n->no_rekening }}</td>
                        <td class="px-4 py-3">{{ $n->user?->nama_lengkap ?? '-' }}</td>
                        <td class="px-4 py-3 font-medium">Rp {{ number_format($fix, 2, ',', '.') }}</td>
                        <td class="px-4 py-3 text-amber-700">Rp {{ number_format($tertahan, 2, ',', '.') }}</td>
                        <td class="px-4 py-3 font-semibold text-[#087a59]">Rp {{ number_format($tersedia, 2, ',', '.') }}</td>
                        <td class="px-4 py-3">
                            <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ ($n->user?->status_akun ?? '') === 'Aktif' ? 'bg-[#eaf4ed] text-[#087a59]' : 'bg-gray-100 text-gray-600' }}">
                                {{ $n->user?->status_akun ?? '-' }}
                            </span>
                        </td>
                        <td class="px-4 py-3 space-x-2 whitespace-nowrap">
                            <button type="button" class="lihat-detail-btn text-xs font-semibold text-[#087a59] hover:underline"
                                    data-title="Buku Tabungan: {{ $n->user?->nama_lengkap ?? $n->no_rekening }}"
                                    data-detail='@json($detailData)'>Lihat detail</button>
                            @if ($roleKey === 'admin')
                                <button type="button"
                                        onclick="openKoreksiFor({{ $n->id }}, '{{ addslashes($n->no_rekening . ' - ' . ($n->user?->nama_lengkap ?? '')) }}')"
                                        class="rounded-lg bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-800 hover:bg-amber-100">
                                    Koreksi
                                </button>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-4 py-8 text-center text-sm text-[#738078]">Data buku tabungan belum tersedia.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if (method_exists($nasabahRows, 'links'))
        <div class="border-t border-[#edf0eb] px-4 py-3">{{ $nasabahRows->links() }}</div>
    @endif
</section>

<section class="overflow-hidden rounded-2xl border border-[#e3e9e2] bg-white shadow-sm">
    <div class="border-b border-[#edf0eb] px-5 py-4">
        <h2 class="text-base font-semibold text-[#1d2d25]">Riwayat Mutasi Dana Tabungan Nasabah</h2>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full min-w-[760px] text-left text-sm">
            <thead class="bg-[#f7f9f6] text-xs uppercase tracking-wide text-[#78857d]">
                <tr>
                    <th class="px-4 py-3 font-semibold">Waktu</th>
                    <th class="px-4 py-3 font-semibold">Nasabah</th>
                    <th class="px-4 py-3 font-semibold">Jenis Mutasi</th>
                    <th class="px-4 py-3 font-semibold">Nominal</th>
                    <th class="px-4 py-3 font-semibold">Total Dana Sesudah</th>
                    <th class="px-4 py-3 font-semibold">Keterangan</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#edf0eb]">
                @forelse ($mutasiRows as $m)
                    <tr class="text-[#40554b] hover:bg-[#fbfcfa]">
                        <td class="px-4 py-3 text-xs">{{ $m->created_at?->format('d M Y H:i') ?? '-' }}</td>
                        <td class="px-4 py-3 font-medium">{{ $m->nasabah?->user?->nama_lengkap ?? '-' }}</td>
                        <td class="px-4 py-3">{{ $m->jenis }}</td>
                        <td class="px-4 py-3 font-semibold {{ in_array($m->jenis, ['Pencairan', 'Koreksi Kurang'], true) ? 'text-[#9a483e]' : 'text-[#087a59]' }}">
                            Rp {{ number_format((float) $m->nominal, 2, ',', '.') }}
                        </td>
                        <td class="px-4 py-3">Rp {{ number_format((float) $m->saldo_dana_sesudah, 2, ',', '.') }}</td>
                        <td class="px-4 py-3 text-xs">{{ $m->keterangan ?? '-' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-8 text-center text-sm text-[#738078]">Belum ada mutasi dana tabungan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

@if ($roleKey === 'admin')
    <div id="koreksi-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/40 p-4">
        <div class="w-full max-w-lg rounded-2xl border border-[#e3e9e2] bg-white p-6 shadow-xl">
            <div class="flex items-start justify-between border-b border-[#edf0eb] pb-3">
                <div>
                    <p class="text-xs font-semibold text-[#168262]">Koreksi Beraudit</p>
                    <h3 class="mt-0.5 text-lg font-semibold text-[#1d2d25]">Koreksi Buku Tabungan</h3>
                </div>
                <button type="button" onclick="document.getElementById('koreksi-modal').classList.add('hidden'); document.getElementById('koreksi-modal').classList.remove('flex');"
                        class="rounded-lg p-1 text-sm text-[#738078] hover:bg-[#f4f7f3]">✕</button>
            </div>
            <form method="POST" action="{{ url('/koreksi-tabungan') }}" enctype="multipart/form-data" class="mt-4 space-y-4">
                @csrf
                <div>
                    <label class="block text-sm font-medium text-[#1d2d25]">Nasabah</label>
                    <select id="koreksi-nasabah-id" name="nasabah_id" required class="mt-1 w-full rounded-xl border border-[#dce4dc] bg-white px-3 py-2 text-sm">
                        <option value="">Pilih Nasabah...</option>
                        @foreach ($nasabahRows as $n)
                            <option value="{{ $n->id }}">{{ $n->no_rekening }} — {{ $n->user?->nama_lengkap }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="block text-sm font-medium text-[#1d2d25]">Jenis Koreksi</label>
                        <select name="jenis_koreksi" required class="mt-1 w-full rounded-xl border border-[#dce4dc] bg-white px-3 py-2 text-sm">
                            <option value="Tambah">Tambah</option>
                            <option value="Kurang">Kurang</option>
                            <option value="Penyesuaian Final">Penyesuaian Final</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-[#1d2d25]">Nominal Selisih (Rp)</label>
                        <input type="number" step="0.01" min="0.01" name="nominal_selisih" required class="mt-1 w-full rounded-xl border border-[#dce4dc] px-3 py-2 text-sm">
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-[#1d2d25]">Periode Final Asal (Wajib untuk Penyesuaian Final)</label>
                    <select name="periode_asal_id" class="mt-1 w-full rounded-xl border border-[#dce4dc] bg-white px-3 py-2 text-sm">
                        <option value="">-- Opsional --</option>
                        @foreach (($periodeFinalList ?? collect()) as $pf)
                            <option value="{{ $pf->id }}">{{ $pf->kode_periode }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-[#1d2d25]">Alasan Koreksi (min. 5 karakter)</label>
                    <textarea name="alasan" rows="2" required minlength="5" class="mt-1 w-full rounded-xl border border-[#dce4dc] px-3 py-2 text-sm"></textarea>
                </div>
                <div>
                    <label class="block text-sm font-medium text-[#1d2d25]">Bukti Pendukung (JPG/PNG/PDF, wajib untuk Penyesuaian Final)</label>
                    <input type="file" name="bukti_pendukung" accept=".jpg,.jpeg,.png,.pdf" class="mt-1 w-full text-sm">
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" onclick="document.getElementById('koreksi-modal').classList.add('hidden'); document.getElementById('koreksi-modal').classList.remove('flex');"
                            class="rounded-xl border border-[#dce4dc] px-4 py-2 text-sm font-semibold">Batal</button>
                    <button type="submit" class="rounded-xl bg-[#087a59] px-4 py-2 text-sm font-semibold text-white hover:bg-[#066348]">Simpan Koreksi</button>
                </div>
            </form>
        </div>
    </div>
    <script>
        function openKoreksiFor(nasabahId, label) {
            const sel = document.getElementById('koreksi-nasabah-id');
            if (sel) sel.value = String(nasabahId);
            const modal = document.getElementById('koreksi-modal');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }
    </script>
@endif
