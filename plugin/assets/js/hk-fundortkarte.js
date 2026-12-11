document.addEventListener('DOMContentLoaded', () => {

    const container = document.getElementById('hk-fundortkarte');

    if (!container) {
        return;
    }

    const fundorte = JSON.parse(container.dataset.fundorte);
    const mapsettings = JSON.parse(container.dataset.mapsettings);

    console.log(fundorte);
    console.log(mapsettings);

});