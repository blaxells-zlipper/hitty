import { createRoot } from 'react-dom/client';
import { HabbiconHubView } from 'volt:hub';
import { RewardTrackWindow } from 'volt:track';
import { PanelServices } from './services';

const assetRoot = '/assets/volt-panels/';
const version = new URL(import.meta.url).search;
const names = { icons: 'Colección de emoticonos', track: 'Ruta de recompensas' };
let fontsReady;
let current;

function loadFonts() {
    if (!fontsReady) {
        const fontLink = document.createElement('link');
        fontLink.rel = 'stylesheet';
        fontLink.href = assetRoot + 'fonts.css' + version;
        fontsReady = new Promise<void>((resolve, reject) => {
            fontLink.onload = () => resolve();
            fontLink.onerror = () => { fontsReady = null; fontLink.remove(); reject(new Error('No se pudo cargar la tipografía de Volt.')); };
        });
        document.head.append(fontLink);
    }
    return fontsReady;
}

export async function openVoltPanel(kind, options = {}) {
    if (current?.kind === kind) return;
    current?.close();
    const activeElement = document.activeElement;
    const container = document.createElement('div');
    const shadow = container.attachShadow({mode: 'open'});
    const style = shadow.appendChild(document.createElement('link'));
    style.rel = 'stylesheet';
    style.href = assetRoot + 'panels.css' + version;
    const loaded = new Promise<void>((resolve,reject) => {
        style.onload = () => resolve();
        style.onerror = () => reject(new Error('No se pudieron cargar los estilos de Volt.'));
    });
    const dialog = shadow.appendChild(document.createElement('dialog'));
    dialog.className = 'hitty-volt-dialog';
    dialog.setAttribute('aria-label',names[kind]);
    const mount = dialog.appendChild(document.createElement('div'));
    mount.className = 'hitty-volt-panels';
    const root = createRoot(mount);
    let position, grip;
    const move = (left, top) => {
        const {width,height}=dialog.getBoundingClientRect();
        position={left:Math.max(0,Math.min(innerWidth-width,left)),top:Math.max(0,Math.min(innerHeight-height,top))};
        Object.assign(dialog.style,{position:'fixed',inset:'auto',margin:'0',left:position.left+'px',top:position.top+'px'});
    };
    dialog.onpointerdown = event => {
        if (event.button!==0 || innerWidth<640 || !(event.target instanceof Element)) return;
        const header=event.target.closest('[data-volt-part="window-header"]');
        if (!header || event.target.closest('button') || header.closest('.volt-panel-overlay')) return;
        const bounds=dialog.getBoundingClientRect();
        grip={id:event.pointerId,x:event.clientX-bounds.left,y:event.clientY-bounds.top};
        dialog.setPointerCapture(event.pointerId);
        event.preventDefault();
    };
    dialog.onpointermove=event=>{if(grip?.id===event.pointerId)move(event.clientX-grip.x,event.clientY-grip.y);};
    dialog.onlostpointercapture=()=>{grip=null;};
    const layout = () => {
        const touch = innerWidth < 920;
        if (touch) container.dataset.voltTouch = 'on';
        else delete container.dataset.voltTouch;
        const baseWidth = kind === 'icons' ? 560 : 1103;
        const baseHeight = kind === 'icons' ? 570 : 722;
        const nativeSmallLayout = kind === 'track' ? touch : innerWidth <= 575 || innerHeight <= 585;
        const factor = nativeSmallLayout ? 1 :
            Math.max(.4, Math.min(1, (innerWidth - 16) / baseWidth, (innerHeight - 8) / baseHeight));
        mount.style.setProperty('--hitty-volt-panel-zoom',String(factor));
        const pixels = factor * (window.devicePixelRatio || 1);
        mount.toggleAttribute('data-resampled', pixels < 1 || Math.abs(pixels - Math.round(pixels)) > .01);
        if(position)move(position.left,position.top);
    };
    const close = () => {
        if (current?.close !== close) return;
        current = null;
        if (dialog.open) dialog.close();
        root.unmount();
        container.remove();
        window.removeEventListener('resize',layout);
        window.removeEventListener('hitty:volt-panel-close',close);
        (options.opener ?? activeElement)?.focus?.({preventScroll:true});
    };
    current = { kind, close };
    dialog.addEventListener('cancel',event => { event.preventDefault(); close(); });
    window.addEventListener('resize',layout);
    window.addEventListener('hitty:volt-panel-close',close);
    document.body.append(container);
    try {
        await Promise.all([loadFonts(), loaded]);
        if (current?.close !== close) return;
        layout();
        root.render(<PanelServices kind={kind} initialSnapshot={options.snapshot} onIconUpdate={options.onIconUpdate} onClose={close}>
            {kind === 'icons' ? <HabbiconHubView/> :
                <RewardTrackWindow trackId="introduction" onClose={close} onSelectTrack={() => {}}/>}
        </PanelServices>);
        dialog.showModal();
    } catch (error) {
        close();
        throw error;
    }
}
