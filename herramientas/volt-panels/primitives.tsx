import { useEffect, useState } from 'react';
import { Nitro } from './integration';

const media = '/assets/volt-panels/';
const habbicons = '/assets/images/volt-port/habbicons/';
const rewardMedia = media + 'media/images/reward-track/air/';
export const DraggableWindowPosition = { CENTER: 'center' };
export const FaCog = () => null;

export function VoltCardView({ classNames = [], ...props }) {
    return <Card className={classNames.join(' ')} {...props}/>;
}

function Card({ className = '', uniqueKey, children, style, ...rest }) {
    const extra = uniqueKey === 'reward-track-premium' || uniqueKey === 'habbicon-purchase';
    return <div className={'draggable-window' + (extra ? ' volt-panel-overlay' : '')} data-volt-window-mode={extra?'sheet':'dock'}>
        <section className={`volt-card-shell volt-card-frame-3 ${className}`}
            data-volt-window={uniqueKey} data-theme={rest['data-theme']} style={style}>
            {children}
        </section>
    </div>;
}

export function VoltCardHeaderView({ headerText, onCloseClick }) {
    const label = headerText === 'Colección de emoticonos' ? 'Cerrar colección' :
        headerText === 'Ruta de recompensas' ? 'Cerrar ruta de recompensas' : 'Cerrar';
    return <header className="volt-card-header-shell" data-volt-part="window-header">
        <span className="volt-card-title" data-volt-part="window-title">{headerText}</span>
        <button type="button" className="volt-card-close-button" aria-label={label}
            data-volt-part="window-close" onClick={onCloseClick}/>
    </header>;
}
function Content({ className, children }) {
    return <div className={`volt-card-content-shell ${className ?? ''}`}>{children}</div>;
}
export const VoltCard = Object.assign(Card, { Header: VoltCardHeaderView, Content });

function loadImage(src) {
    return new Promise<HTMLImageElement>((resolve, reject) => {
        const image = new Image();
        image.onload = () => resolve(image);
        image.onerror = () => reject(new Error('No se pudo cargar la imagen de emoticonos.'));
        image.src = src;
    });
}

let atlas;
function getAtlas() {
    atlas ??= Promise.all([
        fetch(habbicons+'habbicons.json').then(response => {
            if (!response.ok) throw new Error('No se pudo cargar la colección.');
            return response.json();
        }),
        loadImage(habbicons+'habbicons_spritesheet.png'),
        loadImage(habbicons+'collection_icons_spritesheet.png')
    ]).catch(error => { atlas = null; throw error; });
    return atlas;
}
const previews = new Map();
async function iconImage(id, collection) {
    const key = `${id}/${Boolean(collection)}`;
    if (previews.has(key)) return previews.get(key);
    const [data, icons, groups] = await getAtlas();
    const row = (collection ? data.collectionIcons : data.habbicons).find(entry => entry.id === id);
    if (!row) return '';
    const atlasImage = collection ? groups : icons;
    const defaultSize = collection ? 18 : 42;
    const width = row.width || defaultSize;
    const height = row.height || defaultSize;
    const bottomOrigin = atlasImage.naturalHeight - row.y - height;
    const y = bottomOrigin >= 0 ? bottomOrigin : row.y;
    const canvas = document.createElement('canvas');
    canvas.width = width;
    canvas.height = height;
    canvas.getContext('2d').drawImage(atlasImage, row.x, y, width, height, 0, 0, width, height);
    const url = canvas.toDataURL();
    previews.set(key, url);
    return url;
}

export function LayoutHabbiconImageView({ id, collection = false, size = 42, className }) {
    const [src, setSrc] = useState('');
    useEffect(() => {
        let active = true;
        setSrc('');
        iconImage(id, collection).then(value => { if (active) setSrc(value); }).catch(() => {});
        return () => { active = false; };
    }, [id, collection]);
    return src ? <img alt="" className={className} src={src} width={size} height={size}
        style={{objectFit:'scale-down'}} draggable={false}/> : null;
}

export function LayoutCurrencyIcon({ type }) {
    const src = type === -1 ? '/assets/images/volt-ui/credits.png?v=purse' :
        type === 5 ? '/assets/images/volt-ui/diamond.png?v=purse' : rewardMedia+'point-small.png';
    return <img className="hitty-volt-currency" alt="" src={src} draggable={false}/>;
}

export function ProductIconView({ productTypeId, itemTypeId, extraParams }) {
    if (productTypeId === 4 && /^ACH_RewardTracksCompleted[12]$/.test(itemTypeId)) {
        return <img src={media+itemTypeId+'.gif'} alt="" width="40" height="40" className="hitty-volt-product"/>;
    }
    if (productTypeId === 8) return <LayoutCurrencyIcon type={Number(itemTypeId)} />;
    if (productTypeId === 12) return <LayoutHabbiconImageView id={Number(itemTypeId)} />;
    if (productTypeId === 6 && extraParams) return <LayoutAvatarImageView figure={extraParams} direction={3} />;
    if (productTypeId === 4 && /^[A-Za-z0-9_]+$/.test(itemTypeId)) {
        const origin = new URL(location.href);
        if (origin.port === '8081') origin.port = '8082';
        return <img src={new URL('/c_images/album1584/'+itemTypeId+'.gif', origin).href} alt="" width="40" height="40" className="hitty-volt-product"/>;
    }
    return null;
}

export function LayoutAvatarImageView({ figure, direction = 2 }) {
    const [src, setSrc] = useState('');
    useEffect(() => {
        let active = true;
        const manager = Nitro.instance?.avatar;
        if (!manager || !figure) return;
        const listener = { disposed:false, resetFigure: () => { if (active) paint(); }, dispose() {} };
        function paint() {
            const avatar = manager.createAvatarImage(figure, 'h', null, listener);
            if (!avatar) return;
            try {
                if (avatar.isPlaceholder()) return;
                avatar.setDirection('full', direction);
                const image = avatar.getCroppedImage('full');
                if (active && image?.src) setSrc(image.src);
            } finally { avatar.dispose(); }
        }
        paint();
        return () => { active = false; listener.disposed = true; };
    }, [figure, direction]);
    return src ? <img src={src} alt="" className="hitty-volt-avatar" draggable={false}/> : null;
}
