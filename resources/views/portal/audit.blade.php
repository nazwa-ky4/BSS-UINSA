<section>
    <p class="text-sm font-semibold text-[#168262]">{{ $role['label'] ?? 'Admin' }}</p>
    <h1 class="mt-1 text-3xl font-semibold tracking-tight">Log Aktivitas (Audit Trail)</h1>
    <p class="mt-2 text-sm text-[#738078]">Jejak setiap perubahan data di sistem. Log ini tidak dapat diubah atau dihapus.</p>
</section>

<section class="overflow-hidden rounded-2xl border border-[#e3e9e2] bg-white shadow-sm">
    <div class="overflow-x-auto">
        <table class="w-full min-w-[700px] text-left text-sm">
            <thead class="bg-[#f7f9f6] text-xs uppercase tracking-wide text-[#78857d]">
                <tr>
                    <th class="px-4 py-4 font-semibold">Waktu</th>
                    <th class="px-4 py-4 font-semibold">Pengguna</th>
                    <th class="px-4 py-4 font-semibold">Aksi</th>
                    <th class="px-4 py-4 font-semibold">Tabel</th>
                    <th class="px-4 py-4 font-semibold">ID Referensi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#edf0eb]">
                @forelse ($auditList ?? [] as $log)
                    <tr class="text-[#40554b] hover:bg-[#fbfcfa]">
                        <td class="whitespace-nowrap px-4 py-4 text-xs">{{ $log->created_at?->format('d M Y H:i:s') }}</td>
                        <td class="px-4 py-4">{{ $log->user?->nama_lengkap ?? 'Sistem' }}</td>
                        <td class="px-4 py-4 font-medium">{{ $log->aksi }}</td>
                        <td class="px-4 py-4 font-mono text-xs">{{ $log->nama_tabel }}</td>
                        <td class="px-4 py-4">{{ $log->referensi_id ?? '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-8 text-center text-sm text-[#738078]">Belum ada log aktivitas.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if (method_exists($auditList ?? collect(), 'links'))
        <div class="border-t border-[#edf0eb] px-4 py-3">{{ $auditList->links() }}</div>
    @endif
</section>
