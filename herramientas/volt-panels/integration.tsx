import { N as Nitro } from '/assets/nitro-renderer.edf40803.js';
import { useSyncExternalStore } from 'react';
export { getRewardTrackPrizeState, getRewardTrackPrizeTooltip, getRewardTrackTaskHintLink,
    getRewardTrackTaskText, getRewardTrackText, filterRewardTrackTasks, layoutRewardTrackPrizes,
    getPremiumBoostPercent, REWARD_TRACK_THEMES, resolveRewardTrackTheme } from 'volt:quest-utils';
export { useHabbiconCatalog } from './services';

export { Nitro };
export const GetSessionDataManager = () => Nitro.instance?.sessionDataManager ?? {};
export const useThemeLookActive = () => false;
export const Permission = { RewardTrackManage: 'reward-track' };
export const NotificationAlertType = { DEFAULT: 'default' };
export const RewardTrackAdminView = () => null;
export const GetConfigurationValue = (_key, fallback) => fallback;
export const LocalizeText = key => key;
export const FriendlyTime = { format: seconds => String(seconds) };

const links = {
    'catalog/open': 'catalog/toggle',
    'navigator/tab/popular': 'navigator/search/hotel_view',
    'navigator/tab/me': 'navigator/search/myworld_view',
    'friendbar/findfriends': 'friends/toggle',
    'inventory/open/furni': 'inventory/toggle',
    'inventory/open/badges': 'inventory/toggle'
};
export function CreateLinkEvent(link) {
    window.dispatchEvent(new Event('hitty:volt-panel-close'));
    Nitro.instance?.createLinkEvent(links[link] ?? link);
}

function subscribe(callback) {
    window.addEventListener('resize', callback);
    return () => window.removeEventListener('resize', callback);
}
export const useVoltLayout = () => useSyncExternalStore(subscribe, () =>
    window.innerWidth < 640 ? 'phone' : window.innerWidth < 920 ? 'touch' : 'desktop');
export const IsPhoneLayout = layout => layout === 'phone';
export const IsTouchLayout = layout => layout !== 'desktop';

const texts = {
    'habbicon_book.title': 'Colección de emoticonos',
    'habbicons.hud.title': 'Emoticonos',
    'habbicon_book.subtitle': 'Completa colecciones y desbloquea emoticonos animados para usar en salas.',
    'habbicons.owned.description': 'Obtenidos',
    'habbicon_book.sets_completed': 'Sets completos',
    'habbicon_book.tab.all_sets': 'Colecciones',
    'habbicon_book.tab.owned': 'Obtenidos',
    'habbicon_book.tab.favourited': 'Favoritos',
    'habbicon_book.tray.summary': 'Tus emoticonos por colección.',
    'habbicons.favourites.title': 'Favoritos',
    'habbicons.no_habbicons': 'No hay emoticonos aquí.',
    'habbicon_book.reward.title': 'Recompensa',
    'habbicon_book.reward.claimed': 'Recompensa recogida.',
    'habbicon_book.reward.claimable': 'Ya puedes recogerla.',
    'habbicon_book.reward.locked': 'Completa la colección para desbloquearla.',
    'habbicon_reward.claim': 'Recoger',
    'habbicon_reward.claimed': 'Recogida',
    'habbicon_book.buy_set': 'Comprar colección',
    'habbicon_purchase.confirm.title': 'Confirmar compra',
    'habbicon_purchase.confirm.set.preview': 'Colección',
    'habbicon_purchase.confirm.set.desc': '¿Quieres comprar la colección %set_name%?',
    'habbicon_purchase.confirm.habbicon.desc': '¿Quieres comprar este emoticono?',
    'habbicon_purchase.confirm.set.receive': 'Recibirás %count% emoticonos.',
    'habbicon_purchase.confirm.habbicon.progress': 'Progreso después de la compra: %progress% / %total%',
    'catalog.purchase.confirmation.dialog.normal_price': 'Precio normal',
    'catalog.purchase.confirmation.dialog.discount': 'Descuento',
    'catalog.purchase.confirmation.dialog.cost': 'Costo',
    'generic.buy': 'Comprar',
    'generic.cancel': 'Cancelar',
    'generic.retry': 'Reintentar',
    'generic.loading': 'Cargando…',
    'reward_track.title': 'Ruta de recompensas',
    'reward_track.introduction.name': 'Ruta de introducción',
    'reward_track.introduction.desc': 'Conoce Hitty.',
    'reward_track.introduction.info': 'Completa tareas para conseguir puntos y desbloquear premios.',
    'reward_track.rewards.free': 'Ruta gratuita',
    'reward_track.rewards.premium': 'Prémium',
    'reward_track.rewards.premium.info': 'Premios extra',
    'reward_track.profile.points_collected': 'Puntos conseguidos',
    'reward_track.tasks': 'Tareas de la ruta',
    'reward_track.tasks.tab.all_tasks': 'Todas',
    'reward_track.tasks.tab.in_progress': 'En progreso',
    'reward_track.tasks.tab.completed': 'Completadas',
    'reward_track.tasks.tip_upgrade': 'Consigue más premios y avanza más rápido con prémium.',
    'reward_track.tasks.tip': 'Completa tareas para conseguir puntos y desbloquear premios.',
    'reward_track.tasks.tip_upgrade.button': 'Desbloquear prémium',
    'reward_track.levels.title': 'Niveles',
    'reward_track.levels.tip': 'Consejo',
    'reward_track.premium.confirm.title': 'Desbloquear prémium',
    'reward_track.premium.confirm.buy': 'Comprar',
    'reward_track.premium.confirm.cancel': 'Cancelar'
};
const translatedFallback = {
    'Add to favourites': 'Añadir a favoritos',
    'Add to favorites': 'Añadir a favoritos',
    'Remove from favourites': 'Quitar de favoritos',
    'Remove from favorites': 'Quitar de favoritos',
    'Not owned': 'Sin obtener',
    'Find Rooms': 'Buscar salas',
    'Open Navigator': 'Abrir navegador',
    'Open Catalog': 'Abrir tienda',
    'Open Inventory': 'Abrir inventario',
    'Open Camera': 'Abrir cámara',
    'Find Friends': 'Buscar amigos',
    'Open Clothes Editor': 'Abrir vestuario',
    'You already claimed this reward': 'Ya recogiste esta recompensa',
    'Upgrade to premium to claim this reward': 'Desbloquea prémium para recoger esta recompensa',
    'You do not have enough points to claim this reward': 'Faltan puntos para recoger esta recompensa',
    'Click to claim this reward': 'Recoger recompensa'
};
const taskText = {
    buy_catalog_furni:['Compra en el catálogo','Compra muebles desde la tienda.'],
    change_motto:['Cambia tu lema','Escribe un lema nuevo en tu perfil.'],
    change_outfit:['Cambia de atuendo','Guarda un aspecto nuevo para tu avatar.'],
    chat_with_users:['Chatea con otros jugadores','Escribe en una sala con otros jugadores.','Entra en una sala concurrida y habla con los demás.'],
    close_love_lock:['Cierra un candado','Completa un candado de amistad con otra persona.'],
    create_room:['Crea una sala','Crea tu propia sala desde el navegador.'],
    dance_in_room:['Baila en una sala','Selecciona un baile para tu avatar.'],
    feed_pet:['Alimenta a una mascota','Da comida a una mascota.'],
    follow_friend:['Sigue a un amigo','Usa Seguir para entrar en su sala.'],
    give_respect:['Da respeto','Da respeto a otro jugador.'],
    go_swimming:['Nada en una sala','Métete en el agua de una sala.'],
    grab_drink:['Encuentra una bebida','Usa un mueble para conseguir una bebida.'],
    level_pet:['Sube de nivel a una mascota','Ayuda a una mascota a subir de nivel.'],
    make_friends:['Haz amigos','Envía una solicitud de amistad.'],
    move_furniture:['Mueve muebles','Mueve un mueble en una sala.'],
    pet_a_pet:['Acaricia una mascota','Da respeto a una mascota.'],
    place_furniture:['Coloca muebles','Coloca un mueble de tu inventario en una sala.'],
    publish_picture:['Publica una foto','Publica una foto tomada en el hotel.'],
    replenish_respect:['Recupera respeto','Recupera puntos de respeto.'],
    rotate_furniture:['Gira muebles','Gira un mueble en una sala.'],
    send_messenger_invite:['Invita a un amigo','Envía una invitación desde el mensajero.'],
    send_messenger_message:['Envía un mensaje privado','Saluda a un amigo desde el mensajero.'],
    set_relationship_status:['Define una relación','Selecciona una relación para un amigo.'],
    use_furniture:['Usa un mueble','Interactúa con un mueble de una sala.'],
    use_habbicon:['Usa un emoticono','Envía un emoticono desde el botón del chat.'],
    use_teleport:['Usa un teletransportador','Entra por un teletransportador en una sala.'],
    visit_rooms:['Visita salas','Explora salas creadas por otros jugadores.','Abre el navegador y visita salas para ver qué construyen los demás.'],
    wave_at_user:['Saluda en una sala','Haz que tu avatar salude a los demás.'],
    wear_badge:['Ponte una placa','Activa una placa desde el inventario.']
};

export function localizeWithFallback(key, fallback, tokens = [], values = []) {
    const match = /^reward_track\.introduction\.task\.([^.]+)\.(.+)$/.exec(key);
    const task = match && taskText[match[1]];
    const taskIndex = match ? { name:0, desc:1, description:1, 'hint.desc':2, 'hint.text':2 }[match[2]] : undefined;
    let result = texts[key] ?? translatedFallback[fallback] ?? (task && task[taskIndex]) ?? fallback ?? key;
    if (key === 'reward_track.profile.rewards_collected') result = String(fallback).replace('rewards collected','recompensas recogidas');
    if (key === 'reward_track.tasks.progress') result = String(fallback).replace('completed','completadas');
    if (key === 'reward_track.levels.level') result = String(fallback).replace('Level','Nivel');
    for (let index=0; index<tokens.length; index++) result = result.replaceAll(`%${tokens[index]}%`, String(values[index]));
    return result;
}

export function localizeHabbiconName(entry) {
    return entry.name.replaceAll('_', ' ').replace(/^\p{L}/u, letter => letter.toLocaleUpperCase('es'));
}
