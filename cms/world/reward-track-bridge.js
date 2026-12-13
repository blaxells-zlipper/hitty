const config = window.HittyWorldMapConfig;
const game = document.querySelector('iframe[title="Cliente original de Hitty"]');
let dialog;

window.addEventListener('message', event => {
    if (!game || event.source !== game.contentWindow || event.origin !== config.nitroOrigin ||
        event.data?.type !== 'hitty:reward-track') return;
    if (!dialog) {
        dialog = document.createElement('dialog');
        dialog.setAttribute('aria-label', 'Ruta de recompensas');
        dialog.style.cssText = 'width:min(900px,96vw);height:min(660px,94dvh);padding:0;border:2px solid #827958;background:#ece7d8';
        const frame = document.createElement('iframe');
        frame.title = 'Ruta de recompensas';
        frame.style.cssText = 'width:100%;height:100%;border:none';
        dialog.append(frame);
        document.body.append(dialog);
        window.addEventListener('message', message => {
            if (message.origin === location.origin && message.source === frame.contentWindow &&
                message.data?.type === 'hitty:close-reward-track') dialog.close();
        });
    }
    dialog.querySelector('iframe').src = '/reward-track.php';
    if (!dialog.open) dialog.showModal();
});
