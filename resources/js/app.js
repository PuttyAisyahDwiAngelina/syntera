import './bootstrap';
import './echo';
import invoiceOcr from './invoice-ocr';

// Livewire 3 menyertakan Alpine; komponen Alpine kustom didaftarkan lewat event alpine:init.
document.addEventListener('alpine:init', () => {
    window.Alpine.data('invoiceOcr', invoiceOcr);
});
