<div class="relative" x-data="{ buka: false }" @click.outside="buka = false" @keydown.escape.window="buka = false">
    <button type="button" @click="buka = !buka" class="relative rounded-lg p-2 text-navy-100 hover:bg-navy-800 hover:text-white" aria-label="Notifikasi{{ $jumlah ? ', '.$jumlah.' perlu perhatian' : '' }}" :aria-expanded="buka">
        <x-ikon nama="lonceng" />
        @if ($jumlah > 0)
            <span class="absolute -right-0.5 -top-0.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-red-600 px-1 text-[10px] font-bold text-white">{{ $jumlah > 9 ? '9+' : $jumlah }}</span>
        @endif
    </button>

    <div x-cloak x-show="buka" x-transition.opacity class="absolute right-0 z-50 mt-2 w-80 max-w-[calc(100vw-1.5rem)] overflow-hidden rounded-xl border border-navy-100 bg-white text-ink shadow-kartu">
        <p class="border-b border-navy-100 px-4 py-3 text-sm font-semibold">Notifikasi</p>
        <ul class="max-h-80 divide-y divide-navy-100 overflow-y-auto">
            @forelse ($item as $n)
                <li>
                    <a href="{{ $n['url'] }}" wire:navigate class="flex items-start gap-3 px-4 py-3 text-sm hover:bg-paper-soft">
                        <span @class([
                            'mt-1.5 h-2 w-2 shrink-0 rounded-full',
                            'bg-gold-500' => $n['nada'] === 'emas',
                            'bg-red-600' => $n['nada'] === 'merah',
                            'bg-emerald-600' => $n['nada'] === 'hijau',
                            'bg-navy-700' => $n['nada'] === 'biru',
                        ])></span>
                        <span>
                            {{ $n['judul'] }}
                            @if ($n['waktu'])
                                <span class="block text-xs text-navy-500">{{ $n['waktu']->diffForHumans() }}</span>
                            @endif
                        </span>
                    </a>
                </li>
            @empty
                <li class="px-4 py-6 text-center text-sm text-navy-500">Tidak ada notifikasi baru.</li>
            @endforelse
        </ul>
    </div>
</div>
