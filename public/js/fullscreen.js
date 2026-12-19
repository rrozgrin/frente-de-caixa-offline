(() => {
    const button = document.querySelector('[data-fullscreen-toggle]');
    if (!button || !document.fullscreenEnabled) return;

    const updateButton = () => {
        const active = Boolean(document.fullscreenElement);
        button.textContent = active ? 'Sair da tela cheia' : 'Tela cheia';
        button.setAttribute('aria-pressed', String(active));
    };

    button.hidden = false;
    button.addEventListener('click', async () => {
        try {
            if (document.fullscreenElement) {
                await document.exitFullscreen();
            } else {
                await document.documentElement.requestFullscreen();
            }
        } catch {
            button.textContent = 'Use F11 para tela cheia';
        }
    });
    document.addEventListener('fullscreenchange', updateButton);
    updateButton();
})();
