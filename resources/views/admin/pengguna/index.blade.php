@extends('layouts.admin')

@section('title', 'Manajemen Pengguna — Admin Konsulaw')

@section('content')
<div class="mx-auto max-w-6xl space-y-6 pb-8">
    {{-- Header --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <span class="inline-flex items-center rounded-full bg-dark px-3 py-1 text-[11px] font-bold text-white">
                Pengguna &amp; Status Akun
            </span>
            <h1 class="mt-2 font-display text-2xl sm:text-3xl font-bold text-ink">
                Manajemen <span class="em">Pengguna</span>
            </h1>
            <p class="mt-1 text-sm text-ink-soft">
                Kelola status aktif atau nonaktif akun masyarakat dan advokat. Akun nonaktif tidak dapat masuk dan advokat nonaktif disembunyikan dari direktori.
            </p>
        </div>

        <a
            href="{{ route('admin.laporan.index') }}"
            class="inline-flex min-h-[44px] self-start items-center gap-1.5 rounded-full border border-line bg-paper px-4 py-2 text-xs font-semibold text-ink transition hover:border-accent hover:text-accent"
        >
            Buka Laporan &amp; Moderasi
        </a>
    </div>

    {{-- Alert Flash --}}
    @if (session('success'))
        <div class="flex items-start gap-3 rounded-[14px] border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-success" role="status" aria-live="polite">
            <svg class="mt-0.5 h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
            </svg>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if (session('error'))
        <div class="flex items-start gap-3 rounded-[14px] border border-danger/30 bg-red-50 px-4 py-3 text-sm font-medium text-danger" role="alert" aria-live="assertive">
            <svg class="mt-0.5 h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
            </svg>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    {{-- Ringkasan Statistik --}}
    <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
        <div class="rounded-[20px] border border-line bg-paper p-4 shadow-card">
            <p class="text-[11px] font-semibold uppercase tracking-wide text-ink-soft">Total Akun</p>
            <p class="mt-1.5 font-display text-3xl font-bold text-ink">{{ $totalUser }}</p>
        </div>
        <div class="rounded-[20px] border border-line bg-paper p-4 shadow-card">
            <p class="text-[11px] font-semibold uppercase tracking-wide text-ink-soft">Akun Aktif</p>
            <p class="mt-1.5 font-display text-3xl font-bold text-success">{{ $totalAktif }}</p>
        </div>
        <div class="rounded-[20px] border border-line bg-paper p-4 shadow-card">
            <p class="text-[11px] font-semibold uppercase tracking-wide text-ink-soft">Akun Nonaktif</p>
            <p class="mt-1.5 font-display text-3xl font-bold text-danger">{{ $totalNonaktif }}</p>
        </div>
        <div class="rounded-[20px] border border-line bg-paper p-4 shadow-card">
            <p class="text-[11px] font-semibold uppercase tracking-wide text-ink-soft">Advokat / Warga</p>
            <p class="mt-1.5 font-display text-2xl font-bold text-ink">{{ $totalAdvokat }} <span class="text-sm font-sans font-normal text-ink-soft">/ {{ $totalMasyarakat }}</span></p>
        </div>
    </div>

    {{-- Filter & Daftar Pengguna --}}
    <section class="rounded-[20px] border border-line bg-paper p-5 sm:p-6 shadow-card space-y-5">
        <form method="GET" action="{{ route('admin.pengguna.index') }}" class="flex flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-center">
            <div class="flex-1 min-w-[200px]">
                <label for="pengguna-q" class="sr-only">Cari nama, email, atau nomor HP</label>
                <input
                    id="pengguna-q"
                    type="search"
                    name="q"
                    value="{{ $kataKunci }}"
                    placeholder="Cari nama, email, atau no. HP..."
                    class="w-full min-h-[44px] rounded-[14px] border border-line bg-ivory px-3.5 text-xs text-ink placeholder:text-ink-soft/70 focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent-soft"
                >
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <label for="pengguna-role" class="sr-only">Filter peran</label>
                <select
                    id="pengguna-role"
                    name="role"
                    onchange="this.form.submit()"
                    class="min-h-[44px] rounded-[14px] border border-line bg-ivory px-3 text-xs font-medium text-ink focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent-soft"
                >
                    <option value="semua" @selected($filterRole === 'semua')>Semua Peran</option>
                    <option value="masyarakat" @selected($filterRole === 'masyarakat')>Masyarakat</option>
                    <option value="advokat" @selected($filterRole === 'advokat')>Advokat</option>
                    <option value="admin" @selected($filterRole === 'admin')>Admin</option>
                </select>

                <label for="pengguna-status" class="sr-only">Filter status akun</label>
                <select
                    id="pengguna-status"
                    name="status"
                    onchange="this.form.submit()"
                    class="min-h-[44px] rounded-[14px] border border-line bg-ivory px-3 text-xs font-medium text-ink focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent-soft"
                >
                    <option value="semua" @selected($filterStatus === 'semua')>Semua Status</option>
                    <option value="aktif" @selected($filterStatus === 'aktif')>Aktif</option>
                    <option value="nonaktif" @selected($filterStatus === 'nonaktif')>Nonaktif</option>
                </select>

                <button
                    type="submit"
                    class="min-h-[44px] rounded-full bg-accent px-5 text-xs font-bold text-white shadow-btn transition hover:bg-accent-dark cursor-pointer"
                >
                    Cari
                </button>

                @if ($kataKunci !== '' || $filterRole !== 'semua' || $filterStatus !== 'semua')
                    <a
                        href="{{ route('admin.pengguna.index') }}"
                        class="inline-flex min-h-[44px] items-center rounded-full border border-line bg-ivory px-3.5 text-xs font-semibold text-ink-soft hover:text-accent transition"
                    >
                        Reset
                    </a>
                @endif
            </div>
        </form>

        @if ($daftarPengguna->isEmpty())
            <div class="rounded-[16px] border border-line bg-ivory/60 py-10 px-4 text-center">
                <p class="font-display text-base font-semibold text-ink">Tidak ada akun pengguna yang cocok</p>
                <p class="mt-1 text-xs text-ink-soft">Ubah kata kunci pencarian atau reset filter untuk melihat seluruh akun.</p>
                <a href="{{ route('admin.pengguna.index') }}" class="mt-4 inline-flex min-h-[44px] items-center rounded-full border border-line bg-paper px-5 text-xs font-semibold text-ink hover:border-accent">
                    Reset filter
                </a>
            </div>
        @else
            {{-- Desktop Table --}}
            <div class="hidden md:block overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="border-b border-line bg-ivory/80 text-ink-soft">
                        <tr>
                            <th class="py-3 px-3 font-semibold">Pengguna</th>
                            <th class="py-3 px-3 font-semibold">Peran</th>
                            <th class="py-3 px-3 font-semibold">Kontak &amp; Domisili</th>
                            <th class="py-3 px-3 font-semibold">Status Akun</th>
                            <th class="py-3 px-3 text-right font-semibold">Tindakan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($daftarPengguna as $p)
                            @php
                                $isAktif = ($p->status_akun ?? 'aktif') === 'aktif';
                                $isDiriSendiri = auth()->id() === $p->id;
                                $berlangsungCount = (int) ($p->konsultasi_warga_berlangsung_count ?? 0) + (int) ($p->konsultasi_advokat_berlangsung_count ?? 0);
                            @endphp
                            <tr class="hover:bg-ivory/40">
                                <td class="py-3 px-3">
                                    <p class="font-bold text-ink">{{ $p->nama ?? $p->name }}</p>
                                    <p class="text-[11px] text-ink-soft">{{ $p->email }}</p>
                                    @if (! $isAktif && $berlangsungCount > 0)
                                        <span class="mt-1 inline-flex items-center gap-1 rounded-full bg-amber-50 border border-warning/30 px-2 py-0.5 text-[10px] font-bold text-warning">
                                            {{ $berlangsungCount }} konsultasi berlangsung (penanganan manual)
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3 px-3">
                                    @if ($p->role === 'admin')
                                        <span class="rounded-full bg-dark px-2.5 py-0.5 font-bold text-[10px] text-white">Admin</span>
                                    @elseif ($p->role === 'advokat')
                                        <span class="rounded-full bg-navy/10 text-navy px-2.5 py-0.5 font-bold text-[10px]">Advokat</span>
                                    @else
                                        <span class="rounded-full bg-ivory border border-line text-ink px-2.5 py-0.5 font-bold text-[10px]">Masyarakat</span>
                                    @endif
                                </td>
                                <td class="py-3 px-3 text-ink-soft">
                                    <p>{{ $p->no_hp ?? '—' }}</p>
                                    <p class="text-[11px]">{{ $p->wilayah?->nama ?? '—' }}</p>
                                </td>
                                <td class="py-3 px-3">
                                    <span class="inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-[10px] font-bold border {{ $isAktif ? 'bg-emerald-50 text-success border-emerald-200' : 'bg-red-50 text-danger border-danger/30' }}">
                                        @if ($isAktif)
                                            <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" /></svg>
                                            Aktif
                                        @else
                                            <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" /></svg>
                                            Nonaktif
                                        @endif
                                    </span>
                                </td>
                                <td class="py-3 px-3 text-right">
                                    @if ($isDiriSendiri)
                                        <span class="inline-flex items-center rounded-full bg-ivory border border-line px-3 py-1 text-[11px] font-semibold text-ink-soft">
                                            Akun Anda
                                        </span>
                                    @elseif ($isAktif)
                                        <button
                                            type="button"
                                            onclick="bukaModalStatusPengguna({{ $p->id }}, @js($p->nama ?? $p->email), 'nonaktif')"
                                            class="inline-flex min-h-[38px] items-center gap-1.5 rounded-full border border-danger px-3.5 py-1.5 text-xs font-bold text-danger transition hover:bg-red-50 cursor-pointer"
                                        >
                                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 0 0 5.636 5.636m12.728 12.728A9 9 0 0 1 5.636 5.636m12.728 12.728L5.636 5.636" /></svg>
                                            Nonaktifkan
                                        </button>
                                    @else
                                        <form method="POST" action="{{ route('admin.pengguna.status', $p->id) }}" class="inline">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status_akun" value="aktif">
                                            <button
                                                type="submit"
                                                class="inline-flex min-h-[38px] items-center gap-1.5 rounded-full border border-success/40 bg-emerald-50 px-3.5 py-1.5 text-xs font-bold text-success transition hover:bg-emerald-100 cursor-pointer"
                                            >
                                                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" /></svg>
                                                Aktifkan
                                            </button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Mobile Cards (sesuai baselineui.md: tabel admin di mobile menjadi kartu) --}}
            <div class="md:hidden space-y-3">
                @foreach ($daftarPengguna as $p)
                    @php
                        $isAktif = ($p->status_akun ?? 'aktif') === 'aktif';
                        $isDiriSendiri = auth()->id() === $p->id;
                        $berlangsungCount = (int) ($p->konsultasi_warga_berlangsung_count ?? 0) + (int) ($p->konsultasi_advokat_berlangsung_count ?? 0);
                    @endphp
                    <article class="rounded-[16px] border border-line bg-ivory p-4 space-y-3 text-xs">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="font-display font-bold text-sm text-ink truncate">{{ $p->nama ?? $p->name }}</p>
                                <p class="text-[11px] text-ink-soft break-all">{{ $p->email }}</p>
                            </div>
                            <span class="shrink-0 inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-[10px] font-bold border {{ $isAktif ? 'bg-emerald-50 text-success border-emerald-200' : 'bg-red-50 text-danger border-danger/30' }}">
                                {{ $isAktif ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            @if ($p->role === 'admin')
                                <span class="rounded-full bg-dark px-2.5 py-0.5 font-bold text-[10px] text-white">Admin</span>
                            @elseif ($p->role === 'advokat')
                                <span class="rounded-full bg-navy/10 text-navy px-2.5 py-0.5 font-bold text-[10px]">Advokat</span>
                            @else
                                <span class="rounded-full bg-paper border border-line text-ink px-2.5 py-0.5 font-bold text-[10px]">Masyarakat</span>
                            @endif
                            <span class="text-[11px] text-ink-soft">{{ $p->no_hp ?? 'Tanpa no. HP' }}</span>
                            @if ($p->wilayah?->nama)
                                <span class="text-[11px] text-ink-soft">&bull; {{ $p->wilayah->nama }}</span>
                            @endif
                        </div>

                        @if (! $isAktif && $berlangsungCount > 0)
                            <p class="rounded-[10px] border border-warning/30 bg-amber-50 px-3 py-1.5 text-[11px] font-semibold text-warning">
                                {{ $berlangsungCount }} konsultasi berlangsung perlu penanganan manual.
                            </p>
                        @endif

                        <div class="pt-1 border-t border-line/70 flex justify-end">
                            @if ($isDiriSendiri)
                                <span class="text-[11px] font-semibold text-ink-soft">Akun Anda (tidak dapat dinonaktifkan)</span>
                            @elseif ($isAktif)
                                <button
                                    type="button"
                                    onclick="bukaModalStatusPengguna({{ $p->id }}, @js($p->nama ?? $p->email), 'nonaktif')"
                                    class="inline-flex min-h-[44px] w-full items-center justify-center gap-1.5 rounded-full border border-danger bg-paper px-4 text-xs font-bold text-danger hover:bg-red-50 cursor-pointer"
                                >
                                    Nonaktifkan Akun
                                </button>
                            @else
                                <form method="POST" action="{{ route('admin.pengguna.status', $p->id) }}" class="w-full">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status_akun" value="aktif">
                                    <button
                                        type="submit"
                                        class="inline-flex min-h-[44px] w-full items-center justify-center gap-1.5 rounded-full border border-success/40 bg-emerald-50 px-4 text-xs font-bold text-success hover:bg-emerald-100 cursor-pointer"
                                    >
                                        Aktifkan Kembali
                                    </button>
                                </form>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>

            <div class="pt-2">
                {{ $daftarPengguna->links() }}
            </div>
        @endif
    </section>
</div>

{{-- Modal Konfirmasi Nonaktifkan Akun (baselineui.md §7) --}}
<div id="modal-status-pengguna" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-dark/65 p-4" role="dialog" aria-modal="true" aria-labelledby="modal-status-judul">
    <div class="w-full max-w-md rounded-[20px] border border-line bg-paper p-6 shadow-2xl space-y-4">
        <div class="flex items-start gap-3">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-red-50 text-danger">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z" />
                </svg>
            </span>
            <div>
                <h2 id="modal-status-judul" class="font-display text-lg font-bold text-ink">Nonaktifkan Akun Pengguna?</h2>
                <p id="modal-status-deskripsi" class="mt-1 text-xs text-ink-soft leading-relaxed">
                    Akun yang dinonaktifkan tidak dapat masuk ke Konsulaw, sesi aktif akan dikeluarkan, dan profil advokat akan disembunyikan dari direktori.
                </p>
            </div>
        </div>

        <form id="form-modal-status-pengguna" method="POST" action="">
            @csrf
            @method('PATCH')
            <input type="hidden" name="status_akun" id="input-modal-status-akun" value="nonaktif">

            <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end pt-2">
                <button
                    type="button"
                    onclick="tutupModalStatusPengguna()"
                    class="min-h-[44px] rounded-full border border-line bg-paper px-5 text-xs font-semibold text-ink hover:bg-ivory cursor-pointer"
                >
                    Batal
                </button>
                <button
                    type="submit"
                    class="min-h-[44px] rounded-full bg-danger px-5 text-xs font-bold text-white hover:opacity-90 cursor-pointer"
                >
                    Ya, Nonaktifkan Akun
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function bukaModalStatusPengguna(userId, namaPengguna, statusTujuan) {
        const modal = document.getElementById('modal-status-pengguna');
        const form = document.getElementById('form-modal-status-pengguna');
        const desc = document.getElementById('modal-status-deskripsi');
        const input = document.getElementById('input-modal-status-akun');
        if (!modal || !form || !desc || !input) return;

        form.action = @json(url('/admin/pengguna')) + '/' + encodeURIComponent(userId) + '/status';
        input.value = statusTujuan;
        desc.textContent = 'Akun "' + namaPengguna + '" akan dinonaktifkan. Pengguna tidak dapat login, sesi aktif akan dikeluarkan, dan jika akun adalah advokat maka profilnya disembunyikan dari direktori.';
        modal.classList.remove('hidden');
    }

    function tutupModalStatusPengguna() {
        const modal = document.getElementById('modal-status-pengguna');
        if (modal) modal.classList.add('hidden');
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') tutupModalStatusPengguna();
    });
</script>
@endsection
