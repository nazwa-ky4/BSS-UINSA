<section class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
    <div>
        <p class="text-sm font-semibold text-[#168262]">Bendahara</p>
        <h1 class="mt-1 text-3xl font-semibold tracking-tight">Pendaftaran Nasabah</h1>
        <p class="mt-2 max-w-3xl text-sm leading-6 text-[#738078]">Verifikasi atau tolak calon nasabah. Verifikasi otomatis membuat akun User, Nasabah, dan Buku Tabungan.</p>
    </div>
</section>

@include('portal.partials.flash')

<section class="overflow-hidden rounded-2xl border border-[#e3e9e2] bg-white shadow-sm">
    <div class="overflow-x-auto">
        <table class="w-full min-w-[800px] text-left text-sm">
            <thead class="bg-[#f7f9f6] text-xs uppercase tracking-wide text-[#78857d]">
                <tr>
                    <th class="px-4 py-4 font-semibold">Nama</th>
                    <th class="px-4 py-4 font-semibold">Email</th>
                    <th class="px-4 py-4 font-semibold">Kategori</th>
                    <th class="px-4 py-4 font-semibold">Metode Bayar</th>
                    <th class="px-4 py-4 font-semibold">Bukti</th>
                    <th class="px-4 py-4 font-semibold">Status</th>
                    <th class="px-4 py-4 font-semibold">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#edf0eb]">
                @forelse ($pendaftaranList ?? [] as $reg)
                    @php
                        $badge = match($reg->status_pendaftaran) {
                            'Menunggu Verifikasi' => 'bg-[#fef6e7] text-[#9a6700]',
                            'Diverifikasi' => 'bg-[#e7f2e9] text-[#28704f]',
                            'Ditolak' => 'bg-[#fdf2f2] text-[#b42318]',
                            default => 'bg-[#f4f4f5] text-[#71717a]',
                        };
                    @endphp
                    <tr class="text-[#40554b] hover:bg-[#fbfcfa]">
                        <td class="px-4 py-4 font-medium">{{ $reg->nama_lengkap }}</td>
                        <td class="px-4 py-4">{{ $reg->email }}</td>
                        <td class="px-4 py-4">{{ $reg->kategori ?? '-' }}</td>
                        <td class="px-4 py-4">{{ $reg->metode_pembayaran ?? '-' }}</td>
                        <td class="px-4 py-4">
                            @if ($reg->bukti_bayar_path)
                                <a href="{{ url('/pendaftaran/' . $reg->id . '/bukti-bayar') }}" target="_blank" class="text-xs font-semibold text-[#1d4ed8] hover:underline">Lihat</a>
                            @else
                                <span class="text-xs text-[#738078]">-</span>
                            @endif
                        </td>
                        <td class="px-4 py-4"><span class="rounded-full px-3 py-1 text-xs font-semibold {{ $badge }}">{{ $reg->status_pendaftaran }}</span></td>
                        <td class="whitespace-nowrap px-4 py-4">
                            @if ($reg->status_pendaftaran === 'Menunggu Verifikasi')
                                <div class="flex items-center gap-2">
                                    <button type="button" onclick="openDetailPendaftaran({{ $reg->id }})" class="rounded-lg bg-[#e8f3e9] px-3 py-1.5 text-xs font-semibold text-[#087a59] hover:bg-[#d4ecd6]">Verifikasi</button>
                                    <button type="button" onclick="openTolakPendaftaran({{ $reg->id }}, '{{ addslashes($reg->nama_lengkap) }}')" class="rounded-lg bg-[#fdf2f2] px-3 py-1.5 text-xs font-semibold text-[#b42318] hover:bg-[#fce4e4]">Tolak</button>
                                </div>
                            @else
                                <button type="button" onclick="openDetailPendaftaran({{ $reg->id }})" class="text-xs font-semibold text-[#087a59] hover:underline">Lihat Detail</button>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-8 text-center text-sm text-[#738078]">Belum ada pendaftaran.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if (method_exists($pendaftaranList ?? collect(), 'links'))
        <div class="border-t border-[#edf0eb] px-4 py-3">{{ $pendaftaranList->links() }}</div>
    @endif
</section>

<div id="modal-detail-reg" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/40 p-4">
    <div class="w-full max-w-lg space-y-4 rounded-2xl bg-white p-6 shadow-xl">
        <div class="flex items-center justify-between border-b border-[#edf0eb] pb-3">
            <div>
                <p class="text-xs font-semibold text-[#168262]">Pemeriksaan Pendaftaran (UC-01)</p>
                <h3 id="det-reg-nama" class="text-lg font-semibold">Detail Calon Nasabah</h3>
            </div>
            <button type="button" onclick="document.getElementById('modal-detail-reg').classList.add('hidden')" class="text-sm text-[#738078]">✕</button>
        </div>
        <dl class="grid grid-cols-2 gap-3 text-xs">
            <div class="rounded-xl bg-[#f7f9f6] p-3"><dt class="text-[#738078]">Email</dt><dd id="det-reg-email" class="mt-0.5 font-semibold">-</dd></div>
            <div class="rounded-xl bg-[#f7f9f6] p-3"><dt class="text-[#738078]">No. HP</dt><dd id="det-reg-hp" class="mt-0.5 font-semibold">-</dd></div>
            <div class="rounded-xl bg-[#f7f9f6] p-3"><dt class="text-[#738078]">NIM / NIP / Identitas</dt><dd id="det-reg-nim" class="mt-0.5 font-semibold">-</dd></div>
            <div class="rounded-xl bg-[#f7f9f6] p-3"><dt class="text-[#738078]">Kategori & Metode</dt><dd id="det-reg-kat" class="mt-0.5 font-semibold">-</dd></div>
            <div class="col-span-2 rounded-xl bg-[#f7f9f6] p-3"><dt class="text-[#738078]">Alamat</dt><dd id="det-reg-alamat" class="mt-0.5 font-semibold">-</dd></div>
            <div class="col-span-2 rounded-xl bg-[#f7f9f6] p-3"><dt class="text-[#738078]">Bukti Pembayaran</dt><dd id="det-reg-bukti" class="mt-1">-</dd></div>
        </dl>
        <div id="det-reg-actions" class="flex justify-end gap-2 pt-2">
            <button type="button" id="det-btn-tolak" class="rounded-xl border border-[#f2c6c2] px-4 py-2 text-xs font-semibold text-[#b42318] hover:bg-red-50">Tolak</button>
            <form id="det-form-verify" method="POST" action="">
                @csrf
                <button type="submit" class="rounded-xl bg-[#087a59] px-4 py-2 text-xs font-semibold text-white hover:bg-[#066849]">Verifikasi &amp; Aktifkan Akun</button>
            </form>
        </div>
    </div>
</div>

<div id="modal-tolak-reg" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/40 p-4">
    <form id="form-tolak-reg" method="POST" class="w-full max-w-md space-y-4 rounded-2xl bg-white p-6 shadow-xl">
        @csrf
        <h3 id="tolak-reg-title" class="text-lg font-semibold">Tolak Pendaftaran</h3>
        <label class="block text-sm font-medium">Alasan penolakan (wajib)
            <textarea name="alasan" required minlength="5" rows="3" class="mt-1.5 w-full rounded-xl border border-[#dce4dc] px-3 py-2.5" placeholder="Contoh: Bukti pembayaran tidak valid..."></textarea>
        </label>
        <div class="flex justify-end gap-2">
            <button type="button" onclick="document.getElementById('modal-tolak-reg').classList.add('hidden')" class="rounded-xl border border-[#dce4dc] px-4 py-2 text-sm">Batal</button>
            <button type="submit" class="rounded-xl bg-[#b42318] px-4 py-2 text-sm font-semibold text-white">Tolak</button>
        </div>
    </form>
</div>
@php
$pendaftaranMap = collect($pendaftaranList?->items() ?? [])->mapWithKeys(function ($r) {
    return [
        $r->id => [
            'id' => $r->id,
            'nama' => $r->nama_lengkap,
            'email' => $r->email,
            'hp' => $r->no_hp,
            'nim' => $r->nim_nip_identitas ?? '-',
            'kat' => ($r->kategori ?? '-') . ' · ' . ($r->metode_pembayaran ?? '-'),
            'alamat' => $r->alamat ?? '-',
            'bukti' => $r->bukti_bayar_path ? url('/pendaftaran/' . $r->id . '/bukti-bayar') : null,
            'status' => $r->status_pendaftaran,
        ],
    ];
});
@endphp
<script>
const pendaftaranMap = @json($pendaftaranMap);
function openDetailPendaftaran(id) {
    const r = pendaftaranMap[id];
    if (!r) return;
    document.getElementById('det-reg-nama').textContent = r.nama;
    document.getElementById('det-reg-email').textContent = r.email;
    document.getElementById('det-reg-hp').textContent = r.hp;
    document.getElementById('det-reg-nim').textContent = r.nim;
    document.getElementById('det-reg-kat').textContent = r.kat;
    document.getElementById('det-reg-alamat').textContent = r.alamat;
    const buktiEl = document.getElementById('det-reg-bukti');
    buktiEl.innerHTML = r.bukti ? '<a href="' + r.bukti + '" target="_blank" class="font-semibold text-[#087a59] underline">Buka Berkas Bukti Pembayaran ↗</a>' : '<span class="text-[#738078]">Tidak ada berkas</span>';
    const actionsEl = document.getElementById('det-reg-actions');
    if (r.status === 'Menunggu Verifikasi') {
        actionsEl.classList.remove('hidden');
        document.getElementById('det-form-verify').action = '{{ url("/pendaftaran") }}/' + r.id + '/verifikasi';
        document.getElementById('det-btn-tolak').onclick = function () {
            document.getElementById('modal-detail-reg').classList.add('hidden');
            openTolakPendaftaran(r.id, r.nama);
        };
    } else {
        actionsEl.classList.add('hidden');
    }
    const m = document.getElementById('modal-detail-reg');
    m.classList.remove('hidden'); m.classList.add('flex');
}
function openTolakPendaftaran(id, nama) {
    document.getElementById('form-tolak-reg').action = '{{ url("/pendaftaran") }}/' + id + '/tolak';
    document.getElementById('tolak-reg-title').textContent = 'Tolak — ' + nama;
    const m = document.getElementById('modal-tolak-reg');
    m.classList.remove('hidden'); m.classList.add('flex');
}
</script>
