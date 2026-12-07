export default {
    errorLoading: () => 'Hasil gagal dimuat',
    inputTooLong: ({ input, maximum }) => 'Hapus ' + (input.length - maximum) + ' karakter',
    inputTooShort: ({ minimum }) => 'Ketik minimal ' + minimum + ' karakter',
    loadingMore: () => 'Memuat hasil lainnya…',
    maximumSelected: ({ maximum }) => 'Pilih maksimal ' + maximum + ' opsi',
    noResults: () => 'Tidak ada hasil',
    searching: () => 'Mencari…',
    removeAllItems: () => 'Hapus semua pilihan',
    removeItem: () => 'Hapus pilihan',
    search: () => 'Cari',
};
