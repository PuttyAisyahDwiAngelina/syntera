import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

// KB-02: notifikasi real-time (Laravel Reverb). Bila server Reverb tidak berjalan, halaman tetap berfungsi
// dan komponen Livewire hanya tidak menerima dorongan otomatis.
window.Pusher = Pusher;

const kunci = import.meta.env.VITE_REVERB_APP_KEY;

if (kunci) {
    const skema = import.meta.env.VITE_REVERB_SCHEME ?? 'http';

    window.Echo = new Echo({
        broadcaster: 'reverb',
        key: kunci,
        wsHost: import.meta.env.VITE_REVERB_HOST,
        wsPort: import.meta.env.VITE_REVERB_PORT ?? 8080,
        wssPort: import.meta.env.VITE_REVERB_PORT ?? 443,
        forceTLS: skema === 'https',
        enabledTransports: ['ws', 'wss'],
    });
}
