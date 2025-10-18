// Controle de modal
document.addEventListener('DOMContentLoaded', () => {
    const modal = document.getElementById('filtersModal');
    const openBtn = document.querySelector('.filters-button');
    const closeBtn = document.querySelector('.close-modal');

    const toggleModal = (show) => {
        modal.style.display = show ? 'flex' : 'none';
        document.body.style.overflow = show ? 'hidden' : '';
    };

    openBtn.addEventListener('click', () => toggleModal(true));
    closeBtn.addEventListener('click', () => toggleModal(false));
    modal.addEventListener('click', (e) => e.target === modal && toggleModal(false));

    // Inicialização do mapa
    const initMap = () => {
        if (typeof L === 'undefined') return;
        
        const map = L.map('map').setView(window.colaboracoesData.center, 12);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png').addTo(map);
        
        const markers = L.markerClusterGroup();
        
        window.colaboracoesData.markers.forEach(colab => {
            const [lat, lng] = colab.coordenadas.split(',').map(Number);
            if (isNaN(lat) || isNaN(lng)) return;
            
            const marker = L.marker([lat, lng])
                .bindPopup(`<b>ID:</b> ${colab.id}<br>
                           <b>Status:</b> ${colab.status}<br>
                           <a href="detalhes.php?id=${colab.id}">Mais detalhes</a>`);
            markers.addLayer(marker);
        });
        
        map.addLayer(markers);
    };

    // Carregar mapa quando os recursos estiverem prontos
    let mapLoaded = false;
    const loadMap = () => {
        if (mapLoaded || typeof L === 'undefined') return;
        mapLoaded = true;
        initMap();
    };

    window.addEventListener('load', loadMap);
    document.addEventListener('leafletLoaded', loadMap);
});