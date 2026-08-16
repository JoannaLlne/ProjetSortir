/*document.addEventListener('DOMContentLoaded', function () {
    const select = document.querySelector('select[id$="_lieu"]');
    if (!select) return;

    function chargerInfosLieu(lieuId) {
        if (!lieuId) return;
        fetch(`/lieu/${lieuId}/infos`)
            .then(response => response.json())
            .then(data => {
                document.getElementById('lieu-rue').value = data.rue ?? '';
                document.getElementById('lieu-cp').value = data.codePostal ?? '';
                document.getElementById('lieu-latitude').value = data.latitude ?? '';
                document.getElementById('lieu-longitude').value = data.longitude ?? '';
            })
            .catch(error => console.error('Erreur:', error));
    }

    chargerInfosLieu(select.value);
    select.addEventListener('change', function () {
        chargerInfosLieu(this.value);
    });
});
*/
