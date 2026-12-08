<section>
    <p class="text-sm font-semibold text-[#168262]">Petugas Piket</p>
    <h1 class="mt-1 text-3xl font-semibold tracking-tight">Riwayat Setoran</h1>
    <p class="mt-2 text-sm text-[#738078]">Setoran yang Anda catat. Transaksi yang belum terkunci dapat di-void dengan alasan jelas.</p>
</section>

@include('portal.partials.flash')

<section class="overflow-hidden rounded-2xl border border-[#e3e9e2] bg-white shadow-sm">
    <div class="overflow-x-auto">
        <table class="w-full min-w-[760px] text-left text-sm">
            <thead class="bg-[#f7f9f6] text-xs uppercase tracking-wide text-[#78857d]">
                <tr>
                    <th class="px-4 py-4 font-semibold">Kode Nota</th>
                    <th class="px-4 py-4 font-semibold">Tanggal</th>
                    <th class="px-4 py-4 font-semibold">Nasabah</th>
                    <th class="px-4 py-4 font-semibold">Petugas Piket</th>
                    <th class="px-4 py-4 font-semibold">Sandi</th>
                    <th class="px-4 py-4 font-semibold">Berat</th>
                    <th class="px-4 py-4 font-semibold">Estimasi (Tidak Mengikat)</th>
                    <th class="px-4 py-4 font-semibold">Status</th>
                    <th class="px-4 py-4 font-semibold">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#edf0eb]">
                @forelse ($riwayatSetoran ?? [] as $s)
                    @php
                        $badge = match($s->status) {
                            'Tercatat' => 'bg-[#fef6e7] text-[#9a6700]',
                            'Terkunci', 'Final' => 'bg-[#e7f2e9] text-[#28704f]',
                            'Void' => 'bg-[#fdf2f2] text-[#b42318]',
                            default => 'bg-[#f4f4f5] text-[#71717a]',
                        };
                    @endphp
                    <tr class="text-[#40554b] hover:bg-[#fbfcfa]">
                        <td class="px-4 py-4 font-semibold">{{ $s->kode_nota }}</td>
                        <td class="px-4 py-4">{{ \Carbon\Carbon::parse($s->tanggal_setor)->format('d M Y') }}</td>
                        <td class="px-4 py-4">{{ $s->nasabah?->user?->nama_lengkap ?? '-' }}</td>
                        <td class="px-4 py-4">{{ $s->petugas?->nama_lengkap ?? '-' }}</td>
                        <td class="px-4 py-4">{{ $s->sandi?->kode }} — {{ $s->sandi?->jenis }}</td>
                        <td class="px-4 py-4">{{ number_format((float) $s->berat_kg, 3, ',', '.') }} kg</td>
                        <td class="px-4 py-4">Rp {{ number_format((float) $s->estimasi_nilai, 0, ',', '.') }}</td>
                        <td class="px-4 py-4"><span class="rounded-full px-3 py-1 text-xs font-semibold {{ $badge }}">{{ $s->status }}</span></td>
                        <td class="whitespace-nowrap px-4 py-4">
                            @php
                                $setoranDetail = [
                                    ['label' => 'Kode Nota', 'value' => $s->kode_nota],
                                    ['label' => 'Nasabah', 'value' => $s->nasabah?->user?->nama_lengkap ?? '-'],
                                    ['label' => 'Petugas Piket', 'value' => $s->petugas?->nama_lengkap ?? '-'],
                                    ['label' => 'Sandi', 'value' => ($s->sandi?->kode ?? '-') . ' — ' . ($s->sandi?->jenis ?? '-')],
                                    ['label' => 'Berat', 'value' => number_format((float) $s->berat_kg, 3, ',', '.') . ' kg'],
                                    ['label' => 'Estimasi', 'value' => 'Rp ' . number_format((float) $s->estimasi_nilai, 0, ',', '.')],
                                    ['label' => 'Status', 'value' => $s->status],
                                    ['label' => 'Alasan Void', 'value' => $s->alasan_void ?: '-'],
                                ];
                            @endphp
                            <div class="flex items-center gap-3">
                                <button type="button" class="lihat-detail-btn text-xs font-semibold text-[#087a59] hover:underline"
                                    data-title="Setoran {{ $s->kode_nota }}"
                                    data-detail='@json($setoranDetail)'>Lihat detail</button>
                                @if ($s->status === 'Tercatat' && $s->periode_id === null && $s->petugas_id === auth()->id())
                                    <button type="button" onclick="openVoidModal({{ $s->id }}, '{{ $s->kode_nota }}')" class="text-xs font-semibold text-[#b42318] hover:underline">Void</button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="px-4 py-8 text-center text-sm text-[#738078]">Belum ada setoran yang dicatat.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

<div id="modal-void-setoran" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/40 p-4">
    <form id="form-void-setoran" method="POST" class="w-full max-w-md space-y-4 rounded-2xl bg-white p-6 shadow-xl">
        @csrf
        <div class="flex items-center justify-between">
            <h3 id="void-modal-title" class="text-lg font-semibold">Void Transaksi</h3>
            <button type="button" onclick="document.getElementById('modal-void-setoran').classList.add('hidden')" class="text-sm text-[#738078]">✕</button>
        </div>
        <p class="text-xs text-[#738078]">Status akan berubah menjadi Void dan jejak aktivitas tetap tersimpan tanpa menghapus catatan.</p>
        <label class="block text-sm font-medium">Alasan pembatalan (wajib, min. 5 karakter)
            <textarea name="alasan" required minlength="5" rows="3" class="mt-1.5 w-full rounded-xl border border-[#dce4dc] px-3 py-2.5" placeholder="Contoh: Salah input berat timbangan..."></textarea>
        </label>
        <div class="flex justify-end gap-2">
            <button type="button" onclick="document.getElementById('modal-void-setoran').classList.add('hidden')" class="rounded-xl border border-[#dce4dc] px-4 py-2 text-sm">Batal</button>
            <button type="submit" class="rounded-xl bg-[#b42318] px-4 py-2 text-sm font-semibold text-white">Void Transaksi</button>
        </div>
    </form>
</div>
<script>
    function openVoidModal(id, kode) {
        document.getElementById('form-void-setoran').action = '{{ url("/setoran") }}/' + id + '/void';
        document.getElementById('void-modal-title').textContent = 'Void ' + kode;
        const m = document.getElementById('modal-void-setoran');
        m.classList.remove('hidden');
        m.classList.add('flex');
    }
</script>
