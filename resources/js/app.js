import.meta.glob(['../images/**']);

const lidar = document.querySelector('canvas[data-lidar]');

if (lidar) {
    import('./lidar/terrain.js')
        .then(({ renderTerrain }) => renderTerrain(lidar))
        .then((dispose) => dispose && lidar.classList.add('is-rendering'))
        .catch(() => undefined);
}

const simon = document.querySelector('canvas[data-simon]');

if (simon) {
    import('./simon/game.js')
        .then(({ startSimon }) => startSimon(simon))
        .catch(() => {
            simon.hidden = true;
            document.querySelector('[data-simon-sound-controls]')?.setAttribute('hidden', '');
            document.querySelector('[data-simon-fallback]')?.removeAttribute('hidden');
        });
}
