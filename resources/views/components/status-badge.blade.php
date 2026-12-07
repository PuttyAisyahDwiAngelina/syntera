@props(['status'])

@php
    // $status: salah satu enum (RabStatus, ReimbursementStatus, InvoiceStatus, KegiatanStatus) dengan label() dan warna().
    $kelas = match ($status->warna()) {
        'biru' => 'bg-navy-50 text-navy-700 ring-navy-200',
        'emas' => 'bg-gold-100 text-gold-700 ring-gold-300',
        'hijau' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
        'merah' => 'bg-red-50 text-red-700 ring-red-200',
        default => 'bg-slate-100 text-slate-600 ring-slate-200',
    };
@endphp

<span {{ $attributes->merge(['class' => "badge {$kelas}"]) }}>{{ $status->label() }}</span>
