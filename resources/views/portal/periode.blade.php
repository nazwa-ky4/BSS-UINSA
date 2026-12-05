<section class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
    <div>
        <p class="text-sm font-semibold text-[#168262]">{{ $role['label'] ?? 'Bendahara' }}</p>
        <h1 class="mt-1 text-3xl font-semibold tracking-tight">Periode Pengepulan</h1>
        <p class="mt-2 max-w-3xl text-sm leading-6 text-[#738078]">
            @if ($roleKey === 'ketua')
                Tinjau, sahkan tarif margin, dan finalisasi periode pengepulan yang diajukan Bendahara.
            @else
                Kelola cut-off otomatis, input nota penjualan, dan ajukan periode ke Ketua BSS.
            @endif
        </p>
    </div>
</section>

@include('portal.partials.flash')

@php $akum = $akumulasiBerjalan ?? ['total_berat_kg' => '0.000', 'total_setoran' => 0]; @endphp
<section class="rounded-2xl border border-[#e3e9e2] bg-white p-5">
    <div class="grid gap-2 sm:grid-cols-3 lg:grid-cols-6">
        @foreach (['Akumulasi Berat', 'Target 1.000 kg', 'Jumlah Setoran', 'Periode Otomatis', 'Input Nota', 'Finalisasi'] as $i => $step)
            <div class="rounded-xl {{ $i === 0 ? 'bg-[#eaf4ed] text-[#087a59]' : 'bg-[#f7f9f6] text-[#758279]' }} p-3 text-center text-xs font-semibold">
                <span class="mx-auto mb-2 flex size-7 items-center justify-center rounded-full bg-white">{{ $i + 1 }}</span>{{ $step }}
            </div>
        @endforeach
    </div>
    <p class="mt-4 rounded-xl bg-[#f5f8f4] p-4 text-sm leading-6 text-[#637168]">
        Akumulasi berat saat ini: <strong>{{ number_format((float) ($akum['total_berat_kg'] ?? 0), 2, ',', '.') }} kg</strong> dari {{ $akum['jumlah_setoran'] ?? ($akum['total_setoran'] ?? 0) }} setoran.
        Periode terbentuk otomatis saat berat mencapai 1.000 kg.
    </p>
</section>

<section class="rounded-2xl border border-[#e3e9e2] bg-white p-5">
    <h2 class="mb-4 font-semibold">Daftar Periode</h2>
    <div class="space-y-3">
        @forelse ($periodeList ?? [] as $p)
            @php
                $badge = match($p->status) {
                    'Terbentuk' => 'bg-[#fef6e7] text-[#9a6700]',
                    'Diajukan' => 'bg-[#e0e7ff] text-[#4338ca]',
                    'Final' => 'bg-[#e7f2e9] text-[#28704f]',
                    default => 'bg-[#f4f4f5] text-[#71717a]',
                };
            @endphp
            <div class="rounded-xl border border-[#edf0eb] bg-[#f8faf7] p-4">
                <div class="grid items-center gap-2 text-sm sm:grid-cols-6">
                    <strong>{{ $p->kode_periode }}</strong>
                    <span>{{ number_format((float) $p->total_berat_kg, 2, ',', '.') }} kg</span>
                    <span>{{ $p->total_setoran ?? 0 }} setoran</span>
                    <span>Nota: {{ $p->total_nilai_kotor ? 'Rp ' . number_format((float) $p->total_nilai_kotor, 0, ',', '.') : '—' }}</span>
                    <span class="rounded-full px-3 py-1 text-center text-xs font-semibold {{ $badge }}">{{ $p->status }}</span>
                    <span class="flex items-center justify-end gap-2">
                        @if ($roleKey === 'bendahara' && $p->status === 'Terbentuk')
                            <button type="button" onclick="openNotaModal({{ $p->id }}, '{{ addslashes($p->kode_periode) }}')" class="rounded-lg bg-[#e8f3e9] px-3 py-1.5 text-xs font-semibold text-[#087a59]">Input Nota</button>
                        @endif
                        @if ($roleKey === 'ketua' && in_array($p->status, ['Terbentuk', 'Diajukan']))
                            <button type="button" onclick="openTarifModal({{ $p->id }})" class="rounded-lg border border-[#087a59] px-3 py-1.5 text-xs font-semibold text-[#087a59] hover:bg-[#eaf4ed]">Isi Tarif Margin</button>
                            <form method="POST" action="{{ url('/periode/' . $p->id . '/finalisasi') }}" onsubmit="return confirm('Finalisasi {{ $p->kode_periode }}? Saldo Fix nasabah, Dana Tabungan, dan Kas BSS akan diperbarui.')">
                                @csrf
                                <button type="submit" class="rounded-lg bg-[#087a59] px-3 py-1.5 text-xs font-semibold text-white">Finalisasi</button>
                            </form>
                        @endif
                    </span>
                </div>
                @if ($p->tarifSandis && $p->tarifSandis->count() > 0)
                    <div class="mt-3 border-t border-[#e3e9e2] pt-3">
                        <p class="mb-2 text-xs font-semibold text-[#738078]">Rincian Tarif Margin per Sandi:</p>
                        <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                            @foreach ($p->tarifSandis as $ts)
                                <div class="rounded-lg bg-white px-3 py-2 text-xs border border-[#edf0eb]">
                                    <div class="flex justify-between font-semibold">
                                        <span>{{ $ts->sandi?->kode }} — {{ $ts->sandi?->jenis }}</span>
                                        <span>{{ number_format((float) $ts->total_berat_sandi_kg, 2, ',', '.') }} kg</span>
                                    </div>
                                    <div class="mt-1 flex justify-between text-[#738078]">
                                        <span>Acuan: Rp {{ number_format((float) $ts->harga_acuan_periode, 0, ',', '.') }}</span>
                                        <span>Margin: {{ $ts->tarif_margin_per_kg !== null ? 'Rp ' . number_format((float) $ts->tarif_margin_per_kg, 0, ',', '.') : 'Belum diisi' }}</span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        @empty
            <p class="text-center text-sm text-[#738078]">Belum ada periode pengepulan.</p>
        @endforelse
    </div>
    @if (method_exists($periodeList ?? collect(), 'links'))
        <div class="mt-3">{{ $periodeList->links() }}</div>
    @endif
</section>

@if ($roleKey === 'ketua')
<div id="modal-tarif" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/40 p-4">
    <form id="form-tarif" method="POST" class="w-full max-w-lg space-y-4 rounded-2xl bg-white p-6 shadow-xl">
        @csrf
        <div class="flex items-center justify-between border-b border-[#edf0eb] pb-3">
            <div>
                <p class="text-xs font-semibold text-[#168262]">Ketua BSS</p>
                <h3 id="tarif-modal-title" class="text-lg font-semibold">Isi Tarif Margin per Sandi</h3>
            </div>
            <button type="button" onclick="document.getElementById('modal-tarif').classList.add('hidden')" class="text-sm text-[#738078]">✕</button>
        </div>
        <div id="tarif-modal-rows" class="max-h-80 space-y-3 overflow-y-auto"></div>
        <div class="flex justify-end gap-2 pt-2">
            <button type="button" onclick="document.getElementById('modal-tarif').classList.add('hidden')" class="rounded-xl border border-[#dce4dc] px-4 py-2 text-sm">Batal</button>
            <button type="submit" class="rounded-xl bg-[#087a59] px-4 py-2 text-sm font-semibold text-white">Simpan Tarif Margin</button>
        </div>
    </form>
</div>
@php
$periodeTarifMap = collect($periodeList?->items() ?? [])->mapWithKeys(function ($p) {
    return [
        $p->id => [
            'kode' => $p->kode_periode,
            'tarifs' => $p->tarifSandis->map(function ($ts) {
                return [
                    'id' => $ts->id,
                    'kode' => $ts->sandi?->kode,
                    'jenis' => $ts->sandi?->jenis,
                    'acuan' => (float) $ts->harga_acuan_periode,
                    'nilai' => $ts->tarif_margin_per_kg,
                ];
            })->values(),
        ],
    ];
});
@endphp
<script>
const periodeTarifMap = @json($periodeTarifMap);
function openTarifModal(id) {
    const info = periodeTarifMap[id];
    if (!info) return;
    document.getElementById('form-tarif').action = '{{ url("/periode") }}/' + id + '/tarif';
    document.getElementById('tarif-modal-title').textContent = 'Tarif Margin — ' + info.kode;
    const container = document.getElementById('tarif-modal-rows');
    container.innerHTML = '';
    info.tarifs.forEach(function (t, idx) {
        const div = document.createElement('div');
        div.className = 'rounded-xl border border-[#edf0eb] bg-[#f8faf7] p-3';
        div.innerHTML = '<div class="flex justify-between text-xs font-semibold mb-1.5"><span>' + t.kode + ' — ' + t.jenis + '</span><span>Acuan: Rp ' + Math.round(t.acuan).toLocaleString('id-ID') + '/kg</span></div>'
            + '<input type="hidden" name="tarifs[' + idx + '][tarif_id]" value="' + t.id + '">'
            + '<input type="number" name="tarifs[' + idx + '][nilai]" min="0" max="' + t.acuan + '" step="1" required value="' + (t.nilai !== null ? t.nilai : '') + '" placeholder="Tarif margin (Rp/kg)" class="w-full rounded-lg border border-[#dce4dc] bg-white px-3 py-2 text-sm">';
        container.appendChild(div);
    });
    const m = document.getElementById('modal-tarif');
    m.classList.remove('hidden'); m.classList.add('flex');
}
</script>
@endif

@if ($roleKey === 'bendahara')
<div id="modal-nota" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/40 p-4">
    <form id="form-nota" method="POST" class="w-full max-w-md space-y-4 rounded-2xl bg-white p-6 shadow-xl">
        @csrf
        <h3 id="nota-modal-title" class="text-lg font-semibold">Input Nota Penjualan</h3>
        <label class="block text-sm font-medium">Total Nilai Kotor dari Pengepul (Rp)
            <input type="number" name="total_nilai_kotor" required min="0" step="1" class="mt-1.5 w-full rounded-xl border border-[#dce4dc] px-3 py-2.5">
        </label>
        <div class="flex justify-end gap-2">
            <button type="button" onclick="document.getElementById('modal-nota').classList.add('hidden')" class="rounded-xl border border-[#dce4dc] px-4 py-2 text-sm">Batal</button>
            <button type="submit" class="rounded-xl bg-[#087a59] px-4 py-2 text-sm font-semibold text-white">Simpan & Ajukan</button>
        </div>
    </form>
</div>
<script>
function openNotaModal(id, kode) {
    document.getElementById('form-nota').action = '{{ url("/periode") }}/' + id + '/nota';
    document.getElementById('nota-modal-title').textContent = 'Input Nota — ' + kode;
    const m = document.getElementById('modal-nota');
    m.classList.remove('hidden'); m.classList.add('flex');
}
</script>
@endif
