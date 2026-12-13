(() => {
    const check = () => {
        fetch('/receivables/check', { cache: 'no-store' }).catch(() => {});
    };
    setInterval(check, 60000);
    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible') check();
    });
})();
