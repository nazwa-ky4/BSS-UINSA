<section>
    <p class="text-sm font-semibold text-[#168262]">Nasabah</p>
    <h1 class="mt-1 text-3xl font-semibold tracking-tight">Buku Tabungan Digital</h1>
    <p class="mt-2 text-sm text-[#738078]">Pantau Saldo Fix, saldo tersedia, setoran menunggu pengepulan, serta riwayat mutasi Anda.</p>
</section>

<section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <article class="rounded-2xl border border-[#e3e9e2] bg-white p-5 shadow-sm">
        <span class="text-xs text-[#738078]">No. Rekening</span>
        <strong class="mt-2 block text-xl">{{ $nasabahSummary['no_rekening'] ?? '-' }}</strong>
    </article>
    <article class="rounded-2xl border border-[#e3e9e2] bg-white p-5 shadow-sm">
        <span class="text-xs text-[#738078]">Saldo Rupiah Fix</span>
        <strong class="mt-2 block text-xl">Rp {{ number_format((float) ($nasabahSummary['saldo_fix_total'] ?? 0), 0, ',', '.') }}</strong>
    </article>
    <article class="rounded-2xl border border-[#e3e9e2] bg-white p-5 shadow-sm">
        <span class="text-xs text-[#738078]">Saldo Tersedia</span>
        <strong class="mt-2 block text-xl text-[#087a59]">Rp {{ number_format((float) ($nasabahSummary['saldo_tersedia'] ?? 0), 0, ',', '.') }}</strong>
    </article>
    <article class="rounded-2xl border border-[#e3e9e2] bg-white p-5 shadow-sm">
        <span class="text-xs text-[#738078]">Menunggu Pengepulan</span>
        <strong class="mt-2 block text-xl">{{ number_format((float) ($nasabahSummary['menunggu_pengepulan']['total_berat_kg'] ?? 0), 3, ',', '.') }} kg</strong>
        <span class="mt-1 block text-xs text-[#87938c]">Estimasi, tidak mengikat: Rp {{ number_format((float) ($nasabahSummary['menunggu_pengepulan']['total_estimasi_nilai'] ?? 0), 0, ',', '.') }}</span>
    </article>
</section>

<section class="overflow-hidden rounded-2xl border border-[#e3e9e2] bg-white shadow-sm">
    <div class="border-b border-[#edf0eb] px-5 py-4">
        <h2 class="text-base font-semibold">Setoran Menunggu Pengepulan</h2>
        <p class="mt-0.5 text-xs text-[#738078]">Estimasi nilai bersifat sementara ("Estimasi, tidak mengikat") hingga periode difinalisasi Ketua BSS.</p>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full min-w-[640px] text-left text-sm">
            <thead class="bg-[#f7f9f6] text-xs uppercase tracking-wide text-[#78857d]">
                <tr>
                    <th class="px-4 py-3 font-semibold">Kode Nota</th>
                    <th class="px-4 py-3 font-semibold">Tanggal</th>
                    <th class="px-4 py-3 font-semibold">Sandi</th>
                    <th class="px-4 py-3 font-semibold">Berat</th>
                    <th class="px-4 py-3 font-semibold">Estimasi (Tidak Mengikat)</th>
                    <th class="px-4 py-3 font-semibold">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#edf0eb]">
                @forelse ($menungguList ?? [] as $m)
                    <tr>
                        <td class="px-4 py-3 font-semibold">{{ $m->kode_nota }}</td>
                        <td class="px-4 py-3">{{ \Carbon\Carbon::parse($m->tanggal_setor)->format('d M Y') }}</td>
                        <td class="px-4 py-3">{{ $m->sandi?->kode }} — {{ $m->sandi?->jenis }}</td>
                        <td class="px-4 py-3">{{ number_format((float) $m->berat_kg, 3, ',', '.') }} kg</td>
                        <td class="px-4 py-3">Rp {{ number_format((float) $m->estimasi_nilai, 0, ',', '.') }}</td>
                        <td class="px-4 py-3"><span class="rounded-full bg-[#fef6e7] px-3 py-1 text-xs font-semibold text-[#9a6700]">{{ $m->status }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-6 text-center text-sm text-[#738078]">Tidak ada setoran yang menunggu pengepulan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

<section class="overflow-hidden rounded-2xl border border-[#e3e9e2] bg-white shadow-sm">
    <form method="GET" class="flex flex-col gap-3 border-b border-[#edf0eb] p-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="text-base font-semibold">Riwayat Mutasi Buku Tabungan</h2>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari kode nota / sandi / jenis..." class="rounded-xl border border-[#dce4dc] px-3 py-2 text-sm">
            <select name="kategori" class="rounded-xl border border-[#dce4dc] bg-white px-3 py-2 text-sm">
                <option value="">Semua kategori</option>
                @foreach (['Kertas', 'Plastik', 'Logam', 'Kaca', 'Lainnya'] as $kat)
                    <option value="{{ $kat }}" @selected(request('kategori') === $kat)>{{ $kat }}</option>
                @endforeach
            </select>
            <button type="submit" class="rounded-xl bg-[#087a59] px-4 py-2 text-sm font-semibold text-white">Cari</button>
        </div>
    </form>
    <div class="overflow-x-auto">
        @php $mutasiPaginator = $mutasiResult['paginator'] ?? collect(); @endphp
        <table class="w-full min-w-[700px] text-left text-sm">
            <thead class="bg-[#f7f9f6] text-xs uppercase tracking-wide text-[#78857d]">
                <tr>
                    <th class="px-4 py-3 font-semibold">Tanggal</th>
                    <th class="px-4 py-3 font-semibold">Sandi &amp; Berat / Keterangan</th>
                    <th class="px-4 py-3 font-semibold">Debet</th>
                    <th class="px-4 py-3 font-semibold">Kredit</th>
                    <th class="px-4 py-3 font-semibold">Saldo Berjalan</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#edf0eb]">
                @forelse ($mutasiPaginator as $row)
                    <tr>
                        <td class="px-4 py-3">{{ isset($row['tanggal_transaksi']) ? substr($row['tanggal_transaksi'], 0, 10) : ($row['tanggal'] ?? '-') }}</td>
                        <td class="px-4 py-3 font-medium">{{ $row['uraian'] ?? '-' }}</td>
                        <td class="px-4 py-3 text-[#b42318]">{{ ($row['debet'] ?? '0.00') !== '0.00' ? 'Rp ' . number_format((float) $row['debet'], 2, ',', '.') : '-' }}</td>
                        <td class="px-4 py-3 text-[#087a59]">{{ ($row['kredit'] ?? '0.00') !== '0.00' ? 'Rp ' . number_format((float) $row['kredit'], 2, ',', '.') : '-' }}</td>
                        <td class="px-4 py-3 font-semibold">Rp {{ number_format((float) ($row['saldo_berjalan'] ?? 0), 2, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-8 text-center text-sm text-[#738078]">{{ $mutasiResult['empty_reason'] ?? 'Riwayat transaksi belum tersedia.' }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
