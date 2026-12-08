<section>
    <p class="text-sm font-semibold text-[#168262]">Nasabah</p>
    <h1 class="mt-1 text-3xl font-semibold">Profil Saya</h1>
    <p class="mt-2 text-sm text-[#738078]">Informasi akun dan keanggotaan Bank Sampah Syariah Anda.</p>
</section>
<section class="grid gap-4 rounded-2xl border border-[#e3e9e2] bg-white p-5 sm:grid-cols-2 sm:p-7">
    @php $u = $profilUser ?? auth()->user(); @endphp
    @foreach ([
        ['Nama lengkap', $u->nama_lengkap ?? '-'],
        ['Email', $u->email ?? '-'],
        ['Nomor HP', $u->nasabah?->no_hp ?? $u->no_hp ?? '-'],
        ['NIM / NIP / Identitas', $u->nasabah?->nim_nip_identitas ?? '-'],
        ['Kategori', $u->nasabah?->kategori ?? '-'],
        ['Nomor rekening', $u->nasabah?->no_rekening ?? '-'],
        ['Alamat', $u->nasabah?->alamat ?? '-'],
        ['Status akun', $u->status_akun ?? '-'],
    ] as $field)
        <div class="rounded-xl bg-[#f7f9f6] p-4">
            <span class="block text-xs text-[#738078]">{{ $field[0] }}</span>
            <strong class="mt-1 block text-sm font-semibold">{{ $field[1] }}</strong>
        </div>
    @endforeach
</section>
