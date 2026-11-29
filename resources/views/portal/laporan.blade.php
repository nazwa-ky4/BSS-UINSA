<section class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
    <div>
        <p class="text-sm font-semibold text-[#168262]">{{ $role['label'] }}</p>
        <h1 class="mt-1 text-3xl font-semibold tracking-tight">Rekap &amp; Laporan Keuangan</h1>
        <p class="mt-2 max-w-3xl text-sm leading-6 text-[#738078]">Rekapitulasi transaksi periode pengepulan serta pemisahan Dana Tabungan Nasabah dan Kas BSS.</p>
    </div>
</section>

@include('portal.partials.flash')

@php
    $selectedPeriodeId = request()->query('periode_id', '');
    $ringkasan = $laporanData['ringkasan_keuangan'] ?? [];
    $tabSum = $ringkasan['sumber_dana_tabungan_nasabah'] ?? [];
    $kasSum = $ringkasan['sumber_dana_kas_bss'] ?? [];
    $rekapItems = $laporanData['items'] ?? [];
    $saldoRows = $saldoTabunganReport ?? [];
@endphp

<section class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-[#e3e9e2] bg-white p-4 shadow-sm">
    <form method="GET" action="{{ url('/portal/' . $roleKey . '/laporan') }}" class="flex flex-wrap items-center gap-3">
        <label class="text-sm font-medium text-[#1d2d25]">
            Periode laporan
            <select name="periode_id" onchange="this.form.submit()" class="ml-2 rounded-xl border border-[#dce4dc] bg-white px-3 py-2 text-sm">
                <option value="">Semua Periode Final</option>
                @foreach (($periodeListAll ?? collect()) as $per)
                    <option value="{{ $per->id }}" @selected((string) $selectedPeriodeId === (string) $per->id)>
                        {{ $per->kode_periode }} ({{ $per->status }})
                    </option>
                @endforeach
            </select>
        </label>
    </form>
    <div class="flex flex-wrap items-center gap-2">
        <a href="{{ url('/laporan/ekspor?format=xlsx&type=rekap' . ($selectedPeriodeId !== '' ? '&periode_id=' . urlencode($selectedPeriodeId) : '')) }}"
           class="rounded-xl bg-[#087a59] px-4 py-2 text-sm font-semibold text-white hover:bg-[#066348]">
            Ekspor Rekap Excel
        </a>
        <a href="{{ url('/laporan/ekspor?format=pdf&type=rekap' . ($selectedPeriodeId !== '' ? '&periode_id=' . urlencode($selectedPeriodeId) : '')) }}"
           class="rounded-xl border border-[#dce4dc] px-4 py-2 text-sm font-semibold text-[#37614e] hover:bg-[#f4f7f3]">
            Ekspor Rekap PDF
        </a>
        <a href="{{ url('/laporan/ekspor?format=xlsx&type=saldo_tabungan' . ($selectedPeriodeId !== '' ? '&periode_id=' . urlencode($selectedPeriodeId) : '')) }}"
           class="rounded-xl border border-[#dce4dc] px-4 py-2 text-sm font-semibold text-[#37614e] hover:bg-[#f4f7f3]">
            Ekspor Saldo Excel
        </a>
        <a href="{{ url('/laporan/ekspor?format=pdf&type=saldo_tabungan' . ($selectedPeriodeId !== '' ? '&periode_id=' . urlencode($selectedPeriodeId) : '')) }}"
           class="rounded-xl border border-[#dce4dc] px-4 py-2 text-sm font-semibold text-[#37614e] hover:bg-[#f4f7f3]">
            Ekspor Saldo PDF
        </a>
    </div>
</section>

<section class="grid gap-4 lg:grid-cols-2">
    <article class="rounded-2xl border border-[#e3e9e2] bg-white p-5 shadow-sm">
        <div class="flex items-center justify-between">
            <h2 class="text-base font-semibold text-[#1d2d25]">Dana Tabungan Nasabah</h2>
            <span class="rounded-full bg-[#eaf4ed] px-2.5 py-1 text-xs font-semibold text-[#087a59]">Terpisah dari Kas BSS</span>
        </div>
        <div class="mt-4 grid gap-3 sm:grid-cols-2">
            <div class="rounded-xl bg-[#f7f9f6] p-3">
                <span class="text-xs text-[#738078]">Saldo Dana Tabungan</span>
                <strong class="mt-1 block text-lg text-[#087a59]">Rp {{ number_format((float) ($tabSum['saldo_dana_tabungan_nasabah'] ?? 0), 2, ',', '.') }}</strong>
            </div>
            <div class="rounded-xl bg-[#f7f9f6] p-3">
                <span class="text-xs text-[#738078]">Total Hak Nasabah (Periode)</span>
                <strong class="mt-1 block text-lg">Rp {{ number_format((float) ($tabSum['total_hak_nasabah'] ?? 0), 2, ',', '.') }}</strong>
            </div>
            <div class="rounded-xl bg-[#f7f9f6] p-3">
                <span class="text-xs text-[#738078]">Total Berat Terkumpul</span>
                <strong class="mt-1 block text-sm">{{ number_format((float) ($tabSum['total_berat_kg'] ?? 0), 3, ',', '.') }} kg</strong>
            </div>
            <div class="rounded-xl bg-[#f7f9f6] p-3">
                <span class="text-xs text-[#738078]">Total Nilai Kotor</span>
                <strong class="mt-1 block text-sm">Rp {{ number_format((float) ($tabSum['total_nilai_kotor'] ?? 0), 2, ',', '.') }}</strong>
            </div>
        </div>
    </article>

    <article class="rounded-2xl border border-[#e3e9e2] bg-white p-5 shadow-sm">
        <div class="flex items-center justify-between">
            <h2 class="text-base font-semibold text-[#1d2d25]">Kas BSS (Organisasi)</h2>
            <span class="rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-800">Margin, Donasi &amp; Operasional</span>
        </div>
        <div class="mt-4 grid gap-3 sm:grid-cols-2">
            <div class="rounded-xl bg-[#f7f9f6] p-3">
                <span class="text-xs text-[#738078]">Saldo Kas BSS</span>
                <strong class="mt-1 block text-lg text-[#087a59]">Rp {{ number_format((float) ($kasSum['saldo_kas_bss'] ?? 0), 2, ',', '.') }}</strong>
            </div>
            <div class="rounded-xl bg-[#f7f9f6] p-3">
                <span class="text-xs text-[#738078]">Total Margin BSS (Periode)</span>
                <strong class="mt-1 block text-lg">Rp {{ number_format((float) ($kasSum['total_margin_bss'] ?? 0), 2, ',', '.') }}</strong>
            </div>
            <div class="rounded-xl bg-[#f7f9f6] p-3">
                <span class="text-xs text-[#738078]">Total Kas Masuk</span>
                <strong class="mt-1 block text-sm text-[#087a59]">Rp {{ number_format((float) ($kasSum['total_kas_masuk'] ?? 0), 2, ',', '.') }}</strong>
            </div>
            <div class="rounded-xl bg-[#f7f9f6] p-3">
                <span class="text-xs text-[#738078]">Total Kas Keluar</span>
                <strong class="mt-1 block text-sm text-[#9a483e]">Rp {{ number_format((float) ($kasSum['total_kas_keluar'] ?? 0), 2, ',', '.') }}</strong>
            </div>
        </div>
    </article>
</section>

<section class="overflow-hidden rounded-2xl border border-[#e3e9e2] bg-white shadow-sm">
    <div class="border-b border-[#edf0eb] px-5 py-4">
        <h2 class="text-base font-semibold text-[#1d2d25]">Rekapitulasi Per Sandi &amp; Kategori</h2>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full min-w-[820px] text-left text-sm">
            <thead class="bg-[#f7f9f6] text-xs uppercase tracking-wide text-[#78857d]">
                <tr>
                    <th class="px-4 py-3 font-semibold">Kode</th>
                    <th class="px-4 py-3 font-semibold">Jenis Sampah</th>
                    <th class="px-4 py-3 font-semibold">Kategori</th>
                    <th class="px-4 py-3 font-semibold">Harga Acuan</th>
                    <th class="px-4 py-3 font-semibold">Tarif Margin</th>
                    <th class="px-4 py-3 font-semibold">Harga Fix</th>
                    <th class="px-4 py-3 font-semibold">Berat (kg)</th>
                    <th class="px-4 py-3 font-semibold">Hak Nasabah</th>
                    <th class="px-4 py-3 font-semibold">Margin BSS</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#edf0eb]">
                @forelse ($rekapItems as $item)
                    <tr class="text-[#40554b] hover:bg-[#fbfcfa]">
                        <td class="px-4 py-3 font-semibold">{{ $item['kode'] }}</td>
                        <td class="px-4 py-3">{{ $item['jenis'] }}</td>
                        <td class="px-4 py-3">{{ $item['kategori'] }}</td>
                        <td class="px-4 py-3">Rp {{ number_format((float) $item['harga_acuan'], 2, ',', '.') }}</td>
                        <td class="px-4 py-3">Rp {{ number_format((float) $item['tarif_margin'], 2, ',', '.') }}</td>
                        <td class="px-4 py-3 font-medium">Rp {{ number_format((float) $item['harga_fix'], 2, ',', '.') }}</td>
                        <td class="px-4 py-3">{{ number_format((float) $item['total_berat_kg'], 3, ',', '.') }}</td>
                        <td class="px-4 py-3 font-medium text-[#087a59]">Rp {{ number_format((float) $item['hak_nasabah'], 2, ',', '.') }}</td>
                        <td class="px-4 py-3 font-medium">Rp {{ number_format((float) $item['margin_bss'], 2, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="px-4 py-8 text-center text-sm text-[#738078]">Data laporan belum tersedia.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

<section class="overflow-hidden rounded-2xl border border-[#e3e9e2] bg-white shadow-sm">
    <div class="border-b border-[#edf0eb] px-5 py-4">
        <h2 class="text-base font-semibold text-[#1d2d25]">Laporan Saldo Tabungan Nasabah (Mutasi)</h2>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full min-w-[760px] text-left text-sm">
            <thead class="bg-[#f7f9f6] text-xs uppercase tracking-wide text-[#78857d]">
                <tr>
                    <th class="px-4 py-3 font-semibold">No</th>
                    <th class="px-4 py-3 font-semibold">Nama Nasabah</th>
                    <th class="px-4 py-3 font-semibold">Tanggal</th>
                    <th class="px-4 py-3 font-semibold">Sandi &amp; Berat / Keterangan</th>
                    <th class="px-4 py-3 font-semibold">Debet</th>
                    <th class="px-4 py-3 font-semibold">Kredit</th>
                    <th class="px-4 py-3 font-semibold">Saldo Berjalan</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#edf0eb]">
                @forelse ($saldoRows as $r)
                    <tr class="text-[#40554b] hover:bg-[#fbfcfa]">
                        <td class="px-4 py-3">{{ $r['no'] }}</td>
                        <td class="px-4 py-3 font-medium">{{ $r['nama_nasabah'] }}</td>
                        <td class="px-4 py-3">{{ $r['tanggal_transaksi'] }}</td>
                        <td class="px-4 py-3">{{ $r['keterangan'] }}</td>
                        <td class="px-4 py-3 text-[#9a483e]">{{ (float) $r['debet'] > 0 ? 'Rp ' . number_format((float) $r['debet'], 2, ',', '.') : '-' }}</td>
                        <td class="px-4 py-3 text-[#087a59]">{{ (float) $r['kredit'] > 0 ? 'Rp ' . number_format((float) $r['kredit'], 2, ',', '.') : '-' }}</td>
                        <td class="px-4 py-3 font-semibold">Rp {{ number_format((float) $r['saldo_berjalan'], 2, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-4 py-8 text-center text-sm text-[#738078]">Data laporan saldo tabungan belum tersedia.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
