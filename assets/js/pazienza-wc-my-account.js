(function () {
    var sel  = document.getElementById('pazienza_customer_type');
    var vatR = document.querySelector('.pazienza-vat-row');
    if (!sel || !vatR) return;
    function update() {
        vatR.style.display = (sel.value === 'person') ? 'none' : '';
    }
    sel.addEventListener('change', update);
    update();
})();
