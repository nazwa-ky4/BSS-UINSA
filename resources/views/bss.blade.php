@php($path = trim(request()->path(), '/'))
@if ($path !== '')
    @include('bss-prototype')
@else
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f7f8f3">
    <title>BSS UINSA — Bank Sampah Syariah</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#f7f8f3] font-sans text-[#173c32] antialiased">
    <header class="border-b border-[#e6e9e1] bg-[#f7f8f3]/95">
        <nav class="mx-auto flex max-w-7xl items-center justify-between px-5 py-5 sm:px-8 lg:px-12" aria-label="Navigasi utama">
            <a href="/" class="flex items-center gap-3" aria-label="BSS UINSA - Beranda">
                <span class="flex size-12 items-center justify-center rounded-2xl bg-[#087a59] text-white shadow-sm">
                    <svg class="size-7" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <path d="M7.2 7.3 9 4.2l2.2 3.7H8.9m8.1.3h3.5l-2.2 3.8-1.1-1.9m-6.1 6.7-1.8 3.1h4.4l-1.1-1.9" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                        <path d="M9 4.2a8.7 8.7 0 0 1 9.2 3.7m2.3 4a8.7 8.7 0 0 1-7.4 8.8m-4.8-.2a8.7 8.7 0 0 1-6.3-8.4c0-1.6.4-3.1 1.2-4.4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                    </svg>
                </span>
                <span class="text-xl font-bold tracking-tight sm:text-2xl">BSS UINSA</span>
            </a>

            <div class="hidden items-center gap-8 text-sm font-medium text-[#52645c] md:flex">
                <a class="transition hover:text-[#087a59]" href="#tentang">Tentang BSS</a>
                <a class="transition hover:text-[#087a59]" href="#cara-kerja">Cara Kerja</a>
                <a class="transition hover:text-[#087a59]" href="#layanan">Layanan</a>
            </div>

            <div class="hidden items-center gap-3 md:flex">
                <a href="/masuk" class="rounded-full px-5 py-3 text-sm font-semibold text-[#17664e] transition hover:bg-[#e9f1eb]">Masuk</a>
                <a href="/daftar" class="rounded-full bg-[#087a59] px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-[#066849]">Daftar Nasabah</a>
            </div>

            <details class="relative md:hidden">
                <summary class="flex size-12 cursor-pointer list-none items-center justify-center rounded-2xl border border-[#dfe5dc] text-[#17664e]" aria-label="Buka menu">
                    <svg class="size-6" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <path d="M4 7h16M4 12h16M4 17h16" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                    </svg>
                </summary>
                <div class="absolute right-0 top-14 z-20 flex w-56 flex-col gap-1 rounded-2xl border border-[#e2e8df] bg-white p-3 shadow-xl">
                    <a class="rounded-xl px-3 py-2.5 text-sm hover:bg-[#f1f5ef]" href="#tentang">Tentang BSS</a>
                    <a class="rounded-xl px-3 py-2.5 text-sm hover:bg-[#f1f5ef]" href="#cara-kerja">Cara Kerja</a>
                    <a class="rounded-xl px-3 py-2.5 text-sm hover:bg-[#f1f5ef]" href="#layanan">Layanan</a>
                    <a class="rounded-xl px-3 py-2.5 text-sm font-semibold text-[#087a59] hover:bg-[#f1f5ef]" href="/masuk">Masuk</a>
                    <a class="mt-1 rounded-xl bg-[#087a59] px-3 py-2.5 text-center text-sm font-semibold text-white" href="/daftar">Daftar Nasabah</a>
                </div>
            </details>
        </nav>
    </header>

    <main>
        <section class="relative isolate overflow-hidden">
            <div class="pointer-events-none absolute -right-36 -top-32 -z-10 size-[30rem] rounded-full bg-[#e6f0e5] blur-3xl"></div>
            <div class="mx-auto grid max-w-7xl items-center gap-12 px-5 py-16 sm:px-8 sm:py-20 lg:grid-cols-2 lg:gap-16 lg:px-12 lg:py-24">
                <div class="max-w-2xl">
                    <p class="mb-6 inline-flex items-center gap-2 rounded-full border border-[#d9e9dc] bg-white/80 px-4 py-2 text-sm font-semibold text-[#087a59]">
                        <span class="size-2 rounded-full bg-[#f2a94a]"></span>
                        Bank Sampah Syariah UINSA
                    </p>
                    <h1 class="text-4xl font-semibold leading-[1.12] tracking-tight text-[#173c32] sm:text-5xl lg:text-6xl">
                        Langkah kecil untuk lingkungan <span class="text-[#087a59]">lebih baik.</span>
                    </h1>
                    <p class="mt-6 max-w-xl text-base leading-7 text-[#65736c] sm:text-lg sm:leading-8">
                        Pilah sampah dari rumah, setorkan ke BSS UINSA, dan ikut membangun budaya kampus yang lebih peduli lingkungan.
                    </p>
                    <div class="mt-9 flex flex-col gap-3 sm:flex-row">
                        <a href="/daftar" class="inline-flex items-center justify-center gap-2 rounded-full bg-[#087a59] px-6 py-3.5 text-sm font-semibold text-white shadow-lg shadow-[#087a59]/15 transition hover:-translate-y-0.5 hover:bg-[#066849]">
                            Daftar Nasabah
                            <svg class="size-4" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <path d="M5 12h14m-6-6 6 6-6 6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        </a>
                        <a href="/cara-daftar" class="inline-flex items-center justify-center rounded-full border border-[#d6e0d7] bg-white/70 px-6 py-3.5 text-sm font-semibold text-[#27634f] transition hover:bg-white">Lihat Cara Daftar</a>
                    </div>
                    <div class="mt-10 flex items-center gap-4 border-t border-[#e2e8df] pt-6">
                        <div class="flex -space-x-2" aria-hidden="true">
                            <span class="flex size-9 items-center justify-center rounded-full border-2 border-[#f7f8f3] bg-[#e8bd8f] text-xs font-bold text-[#694b35]">B</span>
                            <span class="flex size-9 items-center justify-center rounded-full border-2 border-[#f7f8f3] bg-[#a7c7a6] text-xs font-bold text-[#28533d]">S</span>
                            <span class="flex size-9 items-center justify-center rounded-full border-2 border-[#f7f8f3] bg-[#e6d29c] text-xs font-bold text-[#675729]">U</span>
                        </div>
                        <p class="text-sm leading-5 text-[#65736c]"><span class="font-semibold text-[#284b3e]">Mulai dari kampus</span><br>Bergerak bersama untuk bumi yang lebih bersih</p>
                    </div>
                </div>

                <div class="relative mx-auto w-full max-w-xl lg:max-w-none">
                    <div class="absolute -left-5 top-12 hidden size-24 rounded-full border border-[#b8d5be] sm:block"></div>
                    <div class="absolute -bottom-5 -right-4 hidden size-28 rounded-full bg-[#f4dcae] sm:block"></div>
                    <div class="relative overflow-hidden rounded-[2rem] bg-[#dce9d9] p-3 shadow-2xl shadow-[#244c38]/10 sm:p-4">
                        <img
                            class="h-[340px] w-full rounded-[1.5rem] object-cover sm:h-[440px]"
                            src="https://images.unsplash.com/photo-1532996122724-e3c354a0b15b?auto=format&fit=crop&w=1200&q=85"
                            alt="Mahasiswa memilah sampah daur ulang di lingkungan kampus"
                            loading="lazy"
                        >
                        <div class="absolute bottom-7 left-7 right-7 flex items-center gap-4 rounded-2xl border border-white/60 bg-white/90 p-4 shadow-lg backdrop-blur sm:bottom-9 sm:left-9 sm:right-9 sm:p-5">
                            <span class="flex size-12 shrink-0 items-center justify-center rounded-xl bg-[#e5f1e7] text-[#087a59]">
                                <svg class="size-6" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                    <path d="M12 3v3m0 12v3M4.6 6.6l2.1 2.1m10.6 6.6 2.1 2.1M3 12h3m12 0h3M4.6 17.4l2.1-2.1m10.6-6.6 2.1-2.1" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/>
                                    <circle cx="12" cy="12" r="4" stroke="currentColor" stroke-width="1.7"/>
                                </svg>
                            </span>
                            <span>
                                <span class="block text-xs font-medium text-[#78867e]">Mulai dari kampus</span>
                                <strong class="mt-1 block text-sm text-[#244b3b] sm:text-base">Pilah, setor, dan jaga lingkungan</strong>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section id="tentang" class="bg-white py-16 sm:py-20 lg:py-24">
            <div class="mx-auto max-w-7xl px-5 sm:px-8 lg:px-12">
                <div class="mx-auto max-w-2xl text-center">
                    <p class="text-sm font-bold uppercase tracking-[0.16em] text-[#168262]">Mengenal BSS UINSA</p>
                    <h2 class="mt-3 text-3xl font-semibold tracking-tight text-[#173c32] sm:text-4xl">Layanan bank sampah yang mudah diikuti</h2>
                    <p class="mt-4 leading-7 text-[#6b7971]">Dirancang untuk membantu warga kampus mengelola sampah terpilah secara tertib.</p>
                </div>
                <div id="layanan" class="mt-12 grid gap-5 sm:grid-cols-2 lg:mt-16 lg:grid-cols-4">
                    <article class="rounded-3xl border border-[#e7ece5] bg-[#fbfcf9] p-6 transition hover:-translate-y-1 hover:shadow-lg hover:shadow-[#244c38]/5">
                        <span class="flex size-12 items-center justify-center rounded-2xl bg-[#e5f1e7] text-[#087a59]">
                            <svg class="size-6" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <path d="M5 4.5h10l4 4v11H5v-15Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/>
                                <path d="M14 4.5v5h5M8 13h8M8 16.5h8" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/>
                            </svg>
                        </span>
                        <h3 class="mt-5 text-lg font-semibold text-[#244b3b]">Pencatatan terpusat</h3>
                        <p class="mt-2 text-sm leading-6 text-[#748078]">Riwayat setoran tersimpan rapi dan dapat dilihat kembali.</p>
                    </article>
                    <article class="rounded-3xl border border-[#e7ece5] bg-[#fbfcf9] p-6 transition hover:-translate-y-1 hover:shadow-lg hover:shadow-[#244c38]/5">
                        <span class="flex size-12 items-center justify-center rounded-2xl bg-[#fff1d9] text-[#c07a20]">
                            <svg class="size-6" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <path d="M12 3.5 19 6v5.3c0 4.4-2.8 7.6-7 9.2-4.2-1.6-7-4.8-7-9.2V6l7-2.5Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/>
                                <path d="m9 12 2 2 4-4" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        </span>
                        <h3 class="mt-5 text-lg font-semibold text-[#244b3b]">Proses transparan</h3>
                        <p class="mt-2 text-sm leading-6 text-[#748078]">Berat, estimasi, dan status nilai disampaikan dengan jelas.</p>
                    </article>
                    <article class="rounded-3xl border border-[#e7ece5] bg-[#fbfcf9] p-6 transition hover:-translate-y-1 hover:shadow-lg hover:shadow-[#244c38]/5">
                        <span class="flex size-12 items-center justify-center rounded-2xl bg-[#e8edfb] text-[#596eae]">
                            <svg class="size-6" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <rect x="4" y="6" width="16" height="13" rx="2" stroke="currentColor" stroke-width="1.7"/>
                                <path d="M8 10h8m-8 4h4M8 3.5v5M16 3.5v5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/>
                            </svg>
                        </span>
                        <h3 class="mt-5 text-lg font-semibold text-[#244b3b]">Tabungan digital</h3>
                        <p class="mt-2 text-sm leading-6 text-[#748078]">Pantau saldo dan pengajuan pencairan melalui portal nasabah.</p>
                    </article>
                    <article class="rounded-3xl border border-[#e7ece5] bg-[#fbfcf9] p-6 transition hover:-translate-y-1 hover:shadow-lg hover:shadow-[#244c38]/5">
                        <span class="flex size-12 items-center justify-center rounded-2xl bg-[#f9e8e3] text-[#bf6a4b]">
                            <svg class="size-6" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <circle cx="12" cy="8" r="3" stroke="currentColor" stroke-width="1.7"/>
                                <path d="M5.5 20a6.5 6.5 0 0 1 13 0M19 5v4m-2-2h4" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/>
                            </svg>
                        </span>
                        <h3 class="mt-5 text-lg font-semibold text-[#244b3b]">Dikelola amanah</h3>
                        <p class="mt-2 text-sm leading-6 text-[#748078]">Setiap proses penting memiliki status dan penanggung jawab.</p>
                    </article>
                </div>
            </div>
        </section>

        <section id="cara-kerja" class="py-16 sm:py-20 lg:py-24">
            <div class="mx-auto max-w-7xl px-5 sm:px-8 lg:px-12">
                <div class="flex flex-col justify-between gap-5 sm:flex-row sm:items-end">
                    <div class="max-w-xl">
                        <p class="text-sm font-bold uppercase tracking-[0.16em] text-[#168262]">Cara sederhana untuk mulai</p>
                        <h2 class="mt-3 text-3xl font-semibold tracking-tight text-[#173c32] sm:text-4xl">Tiga langkah menjadi bagian dari BSS</h2>
                    </div>
                    <a href="/cara-daftar" class="inline-flex items-center gap-2 text-sm font-semibold text-[#087a59] hover:text-[#065a42]">
                        Pelajari selengkapnya
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path d="M5 12h14m-6-6 6 6-6 6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </a>
                </div>
                <div class="mt-10 grid gap-5 md:grid-cols-3">
                    <article class="relative rounded-3xl border border-[#e1e9df] bg-white p-7 sm:p-8">
                        <span class="text-sm font-bold tracking-[0.18em] text-[#f0a346]">01</span>
                        <h3 class="mt-5 text-xl font-semibold text-[#244b3b]">Daftar</h3>
                        <p class="mt-2 leading-7 text-[#748078]">Lengkapi pendaftaran dan tunggu verifikasi Bendahara.</p>
                    </article>
                    <article class="relative rounded-3xl border border-[#e1e9df] bg-white p-7 sm:p-8">
                        <span class="text-sm font-bold tracking-[0.18em] text-[#f0a346]">02</span>
                        <h3 class="mt-5 text-xl font-semibold text-[#244b3b]">Pilah &amp; setor</h3>
                        <p class="mt-2 leading-7 text-[#748078]">Bawa sampah terpilah ke titik layanan BSS UINSA.</p>
                    </article>
                    <article class="relative rounded-3xl border border-[#e1e9df] bg-white p-7 sm:p-8">
                        <span class="text-sm font-bold tracking-[0.18em] text-[#f0a346]">03</span>
                        <h3 class="mt-5 text-xl font-semibold text-[#244b3b]">Pantau portal</h3>
                        <p class="mt-2 leading-7 text-[#748078]">Lihat catatan setoran dan informasi saldo secara digital.</p>
                    </article>
                </div>
            </div>
        </section>

        <section class="px-5 pb-16 sm:px-8 sm:pb-20 lg:px-12 lg:pb-24">
            <div class="relative mx-auto max-w-7xl overflow-hidden rounded-[2rem] bg-[#0b684e] px-6 py-12 text-center text-white sm:px-12 sm:py-16">
                <div class="pointer-events-none absolute -left-20 -top-32 size-80 rounded-full border border-white/10"></div>
                <div class="pointer-events-none absolute -bottom-48 -right-24 size-96 rounded-full border border-white/10"></div>
                <div class="relative mx-auto max-w-2xl">
                    <p class="text-sm font-semibold uppercase tracking-[0.18em] text-[#b8e3c9]">Siap ikut berkontribusi?</p>
                    <h2 class="mt-4 text-3xl font-semibold tracking-tight sm:text-4xl">Mulai pilah sampah dan daftarkan diri Anda.</h2>
                    <p class="mt-4 leading-7 text-white/75">Biaya pendaftaran nasabah sebesar Rp10.000.</p>
                    <a href="/daftar" class="mt-8 inline-flex items-center justify-center gap-2 rounded-full bg-white px-6 py-3.5 text-sm font-semibold text-[#08654b] transition hover:bg-[#eaf4ed]">
                        Mulai Pendaftaran
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path d="M5 12h14m-6-6 6 6-6 6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </a>
                </div>
            </div>
        </section>
    </main>

    <footer class="border-t border-[#e3e9e1] bg-white">
        <div class="mx-auto grid max-w-7xl gap-10 px-5 py-12 sm:px-8 md:grid-cols-2 lg:grid-cols-4 lg:px-12 lg:py-16">
            <div class="lg:col-span-1">
                <a href="/" class="inline-flex items-center gap-3" aria-label="BSS UINSA - Beranda">
                    <span class="flex size-10 items-center justify-center rounded-xl bg-[#087a59] text-white">
                        <svg class="size-6" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path d="M7.2 7.3 9 4.2l2.2 3.7H8.9m8.1.3h3.5l-2.2 3.8-1.1-1.9m-6.1 6.7-1.8 3.1h4.4l-1.1-1.9" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                            <path d="M9 4.2a8.7 8.7 0 0 1 9.2 3.7m2.3 4a8.7 8.7 0 0 1-7.4 8.8m-4.8-.2a8.7 8.7 0 0 1-6.3-8.4c0-1.6.4-3.1 1.2-4.4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                        </svg>
                    </span>
                    <strong class="text-lg tracking-tight text-[#173c32]">BSS UINSA</strong>
                </a>
                <p class="mt-4 max-w-xs text-sm leading-6 text-[#748078]">Sistem informasi Bank Sampah Syariah UIN Sunan Ampel Surabaya.</p>
            </div>
            <div>
                <h3 class="font-semibold text-[#244b3b]">Informasi</h3>
                <ul class="mt-4 space-y-3 text-sm text-[#748078]">
                    <li><a class="transition hover:text-[#087a59]" href="/profil">Tentang BSS</a></li>
                    <li><a class="transition hover:text-[#087a59]" href="/cara-daftar">Cara Daftar</a></li>
                    <li><a class="transition hover:text-[#087a59]" href="/harga-acuan">Harga Acuan</a></li>
                </ul>
            </div>
            <div>
                <h3 class="font-semibold text-[#244b3b]">Layanan</h3>
                <ul class="mt-4 space-y-3 text-sm text-[#748078]">
                    <li><a class="transition hover:text-[#087a59]" href="/daftar">Daftar Nasabah</a></li>
                    <li><a class="transition hover:text-[#087a59]" href="/masuk">Portal Pengguna</a></li>
                </ul>
            </div>
            <div>
                <h3 class="font-semibold text-[#244b3b]">Lokasi</h3>
                <address class="mt-4 space-y-1 text-sm not-italic leading-6 text-[#748078]">
                    <p>UIN Sunan Ampel Surabaya</p>
                    <p>Jl. Ahmad Yani No. 117</p>
                    <p>Surabaya, Jawa Timur</p>
                </address>
            </div>
        </div>
        <div class="border-t border-[#edf0eb]">
            <div class="mx-auto flex max-w-7xl flex-col gap-2 px-5 py-5 text-xs text-[#87938c] sm:flex-row sm:items-center sm:justify-between sm:px-8 lg:px-12">
                <p>© {{ date('Y') }} BSS UINSA</p>
                <p>Dikelola dengan amanah untuk lingkungan</p>
            </div>
        </div>
    </footer>
</body>
</html>
@endif
