@if (session('success'))
    <div class="rounded-xl border border-[#cce5d0] bg-[#eaf4ed] px-4 py-3 text-sm font-medium text-[#087a59]">{{ session('success') }}</div>
@endif
@if (session('error'))
    <div class="rounded-xl border border-[#f2c6c6] bg-[#fdf2f2] px-4 py-3 text-sm font-medium text-[#b42318]">{{ session('error') }}</div>
@endif
@if ($errors->any())
    <div class="rounded-xl border border-[#f2c6c6] bg-[#fdf2f2] px-4 py-3 text-sm text-[#b42318]">
        @foreach ($errors->all() as $err)<p>{{ $err }}</p>@endforeach
    </div>
@endif
