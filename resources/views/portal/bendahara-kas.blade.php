<section class="grid gap-4 sm:grid-cols-3">
    @foreach ([
        ['Saldo Kas BSS', 'Rp ' . number_format((float) ($kasSaldo ?? 0), 0, ',', '.')],
        ['Total Pemasukan', 'Rp ' . number_format((float) ($kasTotalMasuk ?? 0), 0, ',', '.')],
        ['Total Pengeluaran', 'Rp ' . number_format((float) ($kasTotalKeluar ?? 0), 0, ',', '.')],
    ] as $metric)
        <article class="rounded-2xl border border-[#e3e9e2] bg-white p-5">
            <span class="text-sm text-[#738078]">{{ $metric[0] }}</span>
            <strong class="mt-3 block text-2xl">{{ $metric[1] }}</strong>
        </article>
    @endforeach
</section>

@include('portal.partials.flash')

<section class="rounded-2xl border border-[#e3e9e2] bg-white p-5">
    <div class="flex items-center justify-between">
        <h2 class="font-semibold">Transaksi Kas</h2>
        @if ($roleKey === 'bendahara')
            <button type="button" onclick="document.getElementById('modal-tambah-kas').classList.remove('hidden'); document.getElementById('modal-tambah-kas').classList.add('flex');" class="rounded-xl bg-[#087a59] px-4 py-2 text-sm font-semibold text-white">+ Tambah Transaksi Kas</button>
        @endif
    </div>
    <div class="mt-4 overflow-x-auto">
        <table class="w-full min-w-[700px] text-left text-sm">
            <thead class="bg-[#f7f9f6] text-xs uppercase tracking-wide text-[#78857d]">
                <tr>
                    <th class="px-4 py-3 font-semibold">Tanggal</th>
                    <th class="px-4 py-3 font-semibold">Referensi</th>
                    <th class="px-4 py-3 font-semibold">Keterangan</th>
                    <th class="px-4 py-3 font-semibold">Jenis</th>
                    <th class="px-4 py-3 font-semibold">Nominal</th>
                    <th class="px-4 py-3 font-semibold">Saldo Berjalan</th>
                    <th class="px-4 py-3 font-semibold">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#edf0eb]">
                @forelse ($kasTransaksi ?? [] as $kas)
                    @php
                        $jenisBadge = $kas->jenis_arus === 'Pemasukan'
                            ? 'bg-[#e7f2e9] text-[#28704f]'
                            : 'bg-[#fef6e7] text-[#9a6700]';
                    @endphp
                    <tr class="text-[#40554b] hover:bg-[#fbfcfa]">
                        <td class="px-4 py-3">{{ \Carbon\Carbon::parse($kas->tanggal_transaksi)->format('d M Y') }}</td>
                        <td class="px-4 py-3 font-mono text-xs">{{ $kas->kode_referensi ?? '-' }}</td>
                        <td class="px-4 py-3">{{ $kas->keterangan }}</td>
                        <td class="px-4 py-3"><span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $jenisBadge }}">{{ $kas->jenis_arus }}</span></td>
                        <td class="px-4 py-3 font-semibold {{ $kas->jenis_arus === 'Pengeluaran' ? 'text-[#b42318]' : 'text-[#087a59]' }}">
                            {{ $kas->jenis_arus === 'Pengeluaran' ? '-' : '+' }}Rp {{ number_format((float) $kas->nominal, 0, ',', '.') }}
                        </td>
                        <td class="px-4 py-3">Rp {{ number_format((float) $kas->saldo_berjalan, 0, ',', '.') }}</td>
                        <td class="px-4 py-3"><span class="text-xs font-semibold {{ $kas->is_locked ? 'text-[#71717a]' : 'text-[#087a59]' }}">{{ $kas->is_locked ? 'Terkunci' : 'Tercatat' }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-8 text-center text-sm text-[#738078]">Belum ada transaksi kas.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if (method_exists($kasTransaksi ?? collect(), 'links'))
        <div class="mt-3 border-t border-[#edf0eb] pt-3">{{ $kasTransaksi->links() }}</div>
    @endif
</section>

@if ($roleKey === 'bendahara')
<div id="modal-tambah-kas" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/40 p-4">
    <form method="POST" action="{{ url('/kas/simpan') }}" class="w-full max-w-md space-y-4 rounded-2xl bg-white p-6 shadow-xl">
        @csrf
        <div class="flex items-center justify-between">
            <h3 class="text-lg font-semibold">Tambah Transaksi Kas</h3>
            <button type="button" onclick="document.getElementById('modal-tambah-kas').classList.add('hidden')" class="text-sm text-[#738078]">✕</button>
        </div>
        <label class="block text-sm font-medium">Tanggal<input type="date" name="tanggal" required value="{{ now()->toDateString() }}" class="mt-1.5 w-full rounded-xl border border-[#dce4dc] px-3 py-2.5"></label>
        <label class="block text-sm font-medium">Jenis
            <select name="jenis" required class="mt-1.5 w-full rounded-xl border border-[#dce4dc] bg-white px-3 py-2.5">
                <option value="Pemasukan">Pemasukan</option>
                <option value="Pengeluaran">Pengeluaran</option>
            </select>
        </label>
        <label class="block text-sm font-medium">Kategori<input type="text" name="kategori_kas" value="Operasional" maxlength="30" class="mt-1.5 w-full rounded-xl border border-[#dce4dc] px-3 py-2.5"></label>
        <label class="block text-sm font-medium">Keterangan<textarea name="keterangan" required rows="2" class="mt-1.5 w-full rounded-xl border border-[#dce4dc] px-3 py-2.5" placeholder="Keterangan transaksi..."></textarea></label>
        <label class="block text-sm font-medium">Nominal (Rp)<input type="number" name="nominal" required min="1" step="1" class="mt-1.5 w-full rounded-xl border border-[#dce4dc] px-3 py-2.5"></label>
        <div class="flex justify-end gap-2 pt-2">
            <button type="button" onclick="document.getElementById('modal-tambah-kas').classList.add('hidden')" class="rounded-xl border border-[#dce4dc] px-4 py-2 text-sm">Batal</button>
            <button type="submit" class="rounded-xl bg-[#087a59] px-4 py-2 text-sm font-semibold text-white">Simpan</button>
        </div>
    </form>
</div>
@endif
