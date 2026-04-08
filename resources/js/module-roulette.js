function mountModuleRoulette() {
    document.querySelectorAll('[data-kiber-roulette]').forEach((track) => {
        let isDown = false;
        let startX = 0;
        let scrollLeft = 0;

        track.addEventListener('mousedown', (event) => {
            isDown = true;
            startX = event.pageX - track.offsetLeft;
            scrollLeft = track.scrollLeft;
            track.classList.add('is-dragging');
        });

        track.addEventListener('mouseleave', () => {
            isDown = false;
            track.classList.remove('is-dragging');
        });

        track.addEventListener('mouseup', () => {
            isDown = false;
            track.classList.remove('is-dragging');
        });

        track.addEventListener('mousemove', (event) => {
            if (!isDown) {
                return;
            }
            event.preventDefault();
            const x = event.pageX - track.offsetLeft;
            const walk = (x - startX) * 1.4;
            track.scrollLeft = scrollLeft - walk;
        });
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', mountModuleRoulette);
} else {
    mountModuleRoulette();
}
