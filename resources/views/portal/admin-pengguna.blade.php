<section class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
    <div>
        <p class="text-sm font-semibold text-[#168262]">Admin</p>
        <h1 class="mt-1 text-3xl font-semibold tracking-tight">Pengguna & Peran</h1>
        <p class="mt-2 max-w-3xl text-sm leading-6 text-[#738078]">Kelola akun pengguna, peran, status aktivasi, dan reset kata sandi cadangan.</p>
    </div>
    <button type="button" onclick="document.getElementById('modal-tambah-user').classList.remove('hidden'); document.getElementById('modal-tambah-user').classList.add('flex');" class="rounded-xl bg-[#087a59] px-4 py-3 text-sm font-semibold text-white">+ Tambah Pengguna</button>
</section>

@include('portal.partials.flash')

<section class="overflow-hidden rounded-2xl border border-[#e3e9e2] bg-white shadow-sm">
    <div class="overflow-x-auto">
        <table class="w-full min-w-[700px] text-left text-sm">
            <thead class="bg-[#f7f9f6] text-xs uppercase tracking-wide text-[#78857d]">
                <tr>
                    <th class="px-4 py-4 font-semibold">Nama</th>
                    <th class="px-4 py-4 font-semibold">Email</th>
                    <th class="px-4 py-4 font-semibold">Role</th>
                    <th class="px-4 py-4 font-semibold">Status</th>
                    <th class="px-4 py-4 font-semibold">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#edf0eb]">
                @forelse ($penggunaList ?? [] as $u)
                    @php
                        $statusBadge = $u->status_akun === 'Aktif'
                            ? 'bg-[#e7f2e9] text-[#28704f]'
                            : 'bg-[#fdf2f2] text-[#b42318]';
                    @endphp
                    <tr class="text-[#40554b] hover:bg-[#fbfcfa]">
                        <td class="px-4 py-4 font-medium">{{ $u->nama_lengkap }}</td>
                        <td class="px-4 py-4">{{ $u->email }}</td>
                        <td class="px-4 py-4">
                            <span class="rounded-full bg-[#f4f4f5] px-2.5 py-1 text-xs font-semibold text-[#52645c]">{{ ucfirst(str_replace('_', ' ', $u->role)) }}</span>
                        </td>
                        <td class="px-4 py-4"><span class="rounded-full px-3 py-1 text-xs font-semibold {{ $statusBadge }}">{{ $u->status_akun }}</span></td>
                        <td class="whitespace-nowrap px-4 py-4">
                            <div class="flex items-center gap-3">
                                <button type="button" onclick="openEditUser({{ $u->id }}, '{{ addslashes($u->nama_lengkap) }}', '{{ $u->role }}')" class="text-xs font-semibold text-[#087a59] hover:underline">Edit</button>
                                @if ($u->status_akun === 'Aktif' && $u->id !== auth()->id())
                                    <form method="POST" action="{{ url('/pengguna/' . $u->id . '/nonaktifkan') }}" onsubmit="return confirm('Nonaktifkan akun {{ addslashes($u->nama_lengkap) }}?')">
                                        @csrf
                                        <button type="submit" class="text-xs font-semibold text-[#b42318] hover:underline">Nonaktifkan</button>
                                    </form>
                                @endif
                                <form method="POST" action="{{ url('/pengguna/' . $u->id . '/reset-password') }}" onsubmit="return confirm('Reset password {{ addslashes($u->nama_lengkap) }}?')">
                                    @csrf
                                    <button type="submit" class="text-xs font-semibold text-[#1d4ed8] hover:underline">Reset Password</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-8 text-center text-sm text-[#738078]">Belum ada pengguna.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if (method_exists($penggunaList ?? collect(), 'links'))
        <div class="border-t border-[#edf0eb] px-4 py-3">{{ $penggunaList->links() }}</div>
    @endif
</section>

<div id="modal-tambah-user" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/40 p-4">
    <form method="POST" action="{{ url('/pengguna/simpan') }}" class="w-full max-w-md space-y-4 rounded-2xl bg-white p-6 shadow-xl">
        @csrf
        <div class="flex items-center justify-between"><h3 class="text-lg font-semibold">Tambah Pengguna</h3><button type="button" onclick="document.getElementById('modal-tambah-user').classList.add('hidden')" class="text-sm text-[#738078]">✕</button></div>
        <label class="block text-sm font-medium">Nama Lengkap<input type="text" name="nama_lengkap" required maxlength="120" class="mt-1.5 w-full rounded-xl border border-[#dce4dc] px-3 py-2.5"></label>
        <label class="block text-sm font-medium">Email<input type="email" name="email" required maxlength="120" class="mt-1.5 w-full rounded-xl border border-[#dce4dc] px-3 py-2.5"></label>
        <label class="block text-sm font-medium">Role
            <select name="role" required class="mt-1.5 w-full rounded-xl border border-[#dce4dc] bg-white px-3 py-2.5">
                @foreach (['nasabah', 'petugas_piket', 'bendahara', 'ketua', 'admin'] as $r)
                    <option value="{{ $r }}">{{ ucfirst(str_replace('_', ' ', $r)) }}</option>
                @endforeach
            </select>
        </label>
        <label class="block text-sm font-medium">Kategori (nasabah)
            <select name="kategori" class="mt-1.5 w-full rounded-xl border border-[#dce4dc] bg-white px-3 py-2.5">
                <option value="">— Opsional —</option>
                @foreach (['Mahasiswa', 'Dosen', 'Tenaga Kependidikan'] as $kat)<option>{{ $kat }}</option>@endforeach
            </select>
        </label>
        <label class="block text-sm font-medium">Password
            <div class="relative mt-1.5">
                <input type="password" name="password" required minlength="8" class="w-full rounded-xl border border-[#dce4dc] px-3 py-2.5 pr-10">
                <button type="button" data-toggle-password class="absolute inset-y-0 right-0 flex items-center px-3 text-[#6b7971] hover:text-[#087a59]" aria-label="Lihat kata sandi" aria-pressed="false">
                    <svg data-eye-open class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                    <svg data-eye-closed class="hidden size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/><path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c6.5 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/><path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3.5 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/><line x1="2" x2="22" y1="2" y2="22"/></svg>
                </button>
            </div>
        </label>
        <div class="flex justify-end gap-2 pt-2">
            <button type="button" onclick="document.getElementById('modal-tambah-user').classList.add('hidden')" class="rounded-xl border border-[#dce4dc] px-4 py-2 text-sm">Batal</button>
            <button type="submit" class="rounded-xl bg-[#087a59] px-4 py-2 text-sm font-semibold text-white">Simpan</button>
        </div>
    </form>
</div>

<div id="modal-edit-user" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/40 p-4">
    <form id="form-edit-user" method="POST" class="w-full max-w-md space-y-4 rounded-2xl bg-white p-6 shadow-xl">
        @csrf
        @method('PUT')
        <div class="flex items-center justify-between"><h3 class="text-lg font-semibold">Edit Pengguna &amp; Peran</h3><button type="button" onclick="document.getElementById('modal-edit-user').classList.add('hidden')" class="text-sm text-[#738078]">✕</button></div>
        <label class="block text-sm font-medium">Nama Lengkap<input id="edit-user-nama" type="text" name="nama_lengkap" required maxlength="120" class="mt-1.5 w-full rounded-xl border border-[#dce4dc] px-3 py-2.5"></label>
        <label class="block text-sm font-medium">Role
            <select id="edit-user-role" name="role" required class="mt-1.5 w-full rounded-xl border border-[#dce4dc] bg-white px-3 py-2.5">
                @foreach (['nasabah', 'petugas_piket', 'bendahara', 'ketua', 'admin'] as $r)
                    <option value="{{ $r }}">{{ ucfirst(str_replace('_', ' ', $r)) }}</option>
                @endforeach
            </select>
        </label>
        <div class="flex justify-end gap-2 pt-2">
            <button type="button" onclick="document.getElementById('modal-edit-user').classList.add('hidden')" class="rounded-xl border border-[#dce4dc] px-4 py-2 text-sm">Batal</button>
            <button type="submit" class="rounded-xl bg-[#087a59] px-4 py-2 text-sm font-semibold text-white">Simpan Perubahan</button>
        </div>
    </form>
</div>
<script>
function openEditUser(id, nama, role) {
    document.getElementById('form-edit-user').action = '{{ url("/pengguna") }}/' + id;
    document.getElementById('edit-user-nama').value = nama;
    document.getElementById('edit-user-role').value = role;
    const m = document.getElementById('modal-edit-user');
    m.classList.remove('hidden'); m.classList.add('flex');
}
</script>
