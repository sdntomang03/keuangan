import './bootstrap';

import Alpine from 'alpinejs';
import collapse from '@alpinejs/collapse'

Alpine.plugin(collapse)
window.Alpine = Alpine;

const periodeBku = (tw, tahun) => `TW ${tw || ''} tahun ${tahun || ''}`;

window.bkuDescriptions = {
    dibayar({ uraian, tw, tahun, sekolah, rekanan }) {
        return `Dibayar ${uraian || ''} ${periodeBku(tw, tahun)} dari ${sekolah || ''} kepada ${rekanan || 'Pihak Ketiga'}`;
    },
    diterima({ pajak, uraian, tw, tahun, sekolah, rekanan }) {
        return `Diterima ${pajak || 'Pajak'} ${uraian || ''} ${periodeBku(tw, tahun)} dari ${sekolah || ''} kepada ${rekanan || 'Pihak Ketiga'}`;
    },
    disetor({ pajak, uraian, tw, tahun }) {
        return `Disetor ${pajak || 'Pajak'} atas SPJ Belanja ${uraian || ''} ${periodeBku(tw, tahun)}`;
    },
};

Alpine.start();
