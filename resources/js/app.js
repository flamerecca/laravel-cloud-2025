import.meta.glob(['../images/**']);

const lidar = document.querySelector('canvas[data-lidar]');

if (lidar) {
    import('./lidar/terrain.js')
        .then(({ renderTerrain }) => renderTerrain(lidar))
        .then((dispose) => dispose && lidar.classList.add('is-rendering'))
        .catch(() => undefined);
}
