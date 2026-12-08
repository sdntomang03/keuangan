import './bootstrap';

import Alpine from 'alpinejs';
import collapse from '@alpinejs/collapse'

Alpine.plugin(collapse)
window.Alpine = Alpine;

window.bkuDescriptions = {
    dibayar({ uraian, sekolah, rekanan }) {
        return `Dibayar ${uraian || ''} dari ${sekolah || ''} kepada ${rekanan || 'Pihak Ketiga'}`;
    },
    diterima({ pajak, uraian, sekolah, rekanan }) {
        return `Diterima ${pajak || 'Pajak'} ${uraian || ''} dari ${sekolah || ''} kepada ${rekanan || 'Pihak Ketiga'}`;
    },
    disetor({ pajak, uraian }) {
        return `Disetor ${pajak || 'Pajak'} atas SPJ Belanja ${uraian || ''}`;
    },
};

Alpine.start();
