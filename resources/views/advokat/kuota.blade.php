@extends('layouts.advokat')

@section('title', 'Kuota Pro Bono — Konsulaw')

@section('content')
<div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6">
    <div>
        <h1 class="font-display text-2xl sm:text-3xl font-bold text-ink">Kuota Pro Bono</h1>
        <p class="text-xs sm:text-sm text-ink-soft mt-1">
            Atur batas bulanan layanan konsultasi cuma-cuma (pro bono). Kuota terpakai direset otomatis setiap tanggal 1.
        </p>
    </div>

    @if (session('success'))
        <div class="rounded-[16px] bg-emerald-50 border border-emerald-200 p-4 text-xs sm:text-sm text-success font-semibold">
            {{ session('success') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="rounded-[16px] bg-red-50 border border-red-200 p-4 text-xs sm:text-sm text-danger">
            <ul class="list-disc list-inside space-y-1">
                @foreach ($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="rounded-[20px] border border-line bg-paper p-5 shadow-card">
            <span class="text-xs font-semibold text-ink-soft">Total Kuota</span>
            <p class="mt-1 font-display text-4xl font-bold text-navy">{{ $profil->kuota_probono }}</p>
        </div>
        <div class="rounded-[20px] border border-line bg-paper p-5 shadow-card">
            <span class="text-xs font-semibold text-ink-soft">Terpakai Bulan Ini</span>
            <p class="mt-1 font-display text-4xl font-bold text-ink">{{ $profil->kuota_terpakai }}</p>
        </div>
        <div class="rounded-[20px] border border-line bg-paper p-5 shadow-card">
            <span class="text-xs font-semibold text-ink-soft">Sisa Kuota</span>
            <p class="mt-1 font-display text-4xl font-bold text-success">{{ $profil->sisaKuotaProBono() }}</p>
        </div>
    </div>

    <div class="rounded-[20px] border border-line bg-paper p-6 shadow-card">
        <h2 class="font-display text-lg font-bold text-ink">Ubah Total Kuota Bulanan</h2>
        <form action="{{ route('advokat.kuota.update') }}" method="POST" class="mt-4 space-y-4 max-w-sm">
            @csrf
            @method('PUT')
            <div>
                <label for="kuota_probono" class="block text-xs sm:text-sm font-bold text-ink">
                    Total Kuota Pro Bono
                </label>
                <input
                    type="number"
                    id="kuota_probono"
                    name="kuota_probono"
                    min="{{ $profil->kuota_terpakai }}"
                    max="100"
                    value="{{ old('kuota_probono', $profil->kuota_probono) }}"
                    required
                    class="mt-1.5 w-full min-h-[48px] rounded-[14px] border border-line bg-ivory px-4 text-sm text-ink focus:border-navy focus:outline-none focus:ring-3 focus:ring-accent-soft"
                >
                <p class="mt-1 text-xs text-ink-soft">
                    Minimal {{ $profil->kuota_terpakai }} (sesuai kuota yang sudah terpakai bulan ini).
                </p>
            </div>
            <button type="submit" class="min-h-[48px] rounded-full bg-accent hover:bg-accent-dark px-6 text-xs sm:text-sm font-bold text-white shadow-btn transition cursor-pointer">
                Simpan Kuota
            </button>
        </form>
    </div>
</div>
@endsection
