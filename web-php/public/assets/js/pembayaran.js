// Tampilkan instruksi pembayaran sesuai metode yang dipilih.
(function () {
    const radios = document.querySelectorAll('input[name="metode"]');
    const blocks = document.querySelectorAll('.instruksi');

    function update() {
        const selected = document.querySelector('input[name="metode"]:checked');
        blocks.forEach(function (b) {
            b.hidden = !selected || b.dataset.metode !== selected.value;
        });
    }

    radios.forEach(function (r) {
        r.addEventListener('change', update);
    });
    update();
})();
