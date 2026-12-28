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

const boids = document.querySelector('canvas[data-boids]');

if (boids) {
    import('./boids/game.js')
        .then(({ startBoids }) => startBoids(boids))
        .catch(() => {
            boids.hidden = true;
            document.querySelector('[data-boids-controls]')?.setAttribute('hidden', '');
            document.querySelector('[data-boids-fallback]')?.removeAttribute('hidden');
        });
}

const donut = document.querySelector('pre[data-donut]');

if (donut) {
    import('./donut/game.js')
        .then(({ startDonut }) => startDonut(donut))
        .catch(() => {
            donut.hidden = true;
            document.querySelector('[data-donut-controls]')?.setAttribute('hidden', '');
            document.querySelector('[data-donut-fallback]')?.removeAttribute('hidden');
        });
}
