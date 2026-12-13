import { cpSync, existsSync, mkdirSync, readFileSync, readdirSync, writeFileSync } from 'node:fs';
import { basename, dirname, relative, resolve } from 'node:path';
import { createRequire } from 'node:module';
import { fileURLToPath } from 'node:url';

const workspace = resolve(dirname(fileURLToPath(import.meta.url)), '..');
const source = resolve(workspace, '.local-hotel/volt-source/src');
const dependencies = resolve(workspace, '.local-hotel/build/volt-panels');
const tools = resolve(workspace, 'tools/volt-panels');
const output = resolve(workspace, 'Pack Habboworld/nitro.habboworld.be/assets/volt-panels');
const base = '/assets/volt-panels/';
const require = createRequire(resolve(dependencies, 'package.json'));
const { build } = require('esbuild');
const bundled = new Map();

function asset(path) {
    if (!bundled.has(path)) {
        const name = relative(resolve(source, 'assets'), path).replaceAll('\\', '/');
        if (name.startsWith('..') || !existsSync(path)) throw new Error(`Recurso Volt ausente: ${path}`);
        const destination = resolve(output, 'media', name);
        mkdirSync(dirname(destination), { recursive: true });
        cpSync(path, destination);
        bundled.set(path, base + 'media/' + name);
    }
    return bundled.get(path);
}

const integration = resolve(tools, 'integration.tsx');
const component = resolve(tools, 'primitives.tsx');
const storage = resolve(tools, 'services.tsx');
const questUtility = resolve(source, 'api/quests/QuestUtilities.ts');
const icons = 'components/room/widgets/chat-input/';

const aliases = new Map([
    ['volt:hub', resolve(source, icons, 'HabbiconHubView.tsx')],
    ['volt:track', resolve(source, 'components/quests/RewardTrackWindow.tsx')],
    ['volt:quest-utils', questUtility],
    ['@volt/renderer', integration],
    ['react-icons/fa', component]
]);

const upstreamAdaptation = {
    name: 'hitty-volt-panels',
    setup(builder) {
        builder.onResolve({ filter: /.*/ }, args => {
            const path = args.path;
            if (path === 'volt:favorite-art') {
                return { path: resolve(source, 'assets/images/habbicons/2422_icon_habbicon_fav_png.png'), namespace: 'volt-media' };
            }
            if (aliases.has(path)) return { path: aliases.get(path) };
            if (path.startsWith('/assets/')) return { path, external: true };
            if (!args.importer.startsWith(source)) return;
            if (path.endsWith('.png')) return { path: resolve(args.resolveDir, path), namespace: 'volt-media' };
            if (path.endsWith('/api') || path === '../utils' || path === '../volt') return { path: integration };
            if (path.endsWith('/common') || path.endsWith('/layout') || path.endsWith('/ProductIconView')) return { path: component };
            if (path.endsWith('/hooks') || path.endsWith('/usePurse')) return { path: storage };
            if (path.endsWith('/permissions') || path.endsWith('/useThemeLookActive') || path.endsWith('/RewardTrackAdminView')) return { path: integration };
            if (path.endsWith('/assets/images/habbicons')) return { path: resolve(tools, 'album-images.ts') };
        });
        builder.onLoad({ filter: /.*/, namespace: 'volt-media' }, args => ({
            contents: 'export default ' + JSON.stringify(asset(args.path))
        }));
        builder.onLoad({ filter: /\.(ts|tsx)$/ }, args => {
            if (!args.path.startsWith(source)) return;
            let contents = readFileSync(args.path, 'utf8');
            contents = contents.replaceAll(/new URL\('([^']+)', import\.meta\.url\)\.href/g, (_, resource) =>
                JSON.stringify(asset(resolve(dirname(args.path), resource))));
            if (basename(args.path) === 'RewardTrackWindow.tsx') {
                const directory = resolve(source, 'assets/images/reward-track/air');
                const entries = readdirSync(directory).filter(name => /^task-.*\.png$/.test(name));
                contents = contents.replace(/import\.meta\.glob\([^;]+?\) as Record<string, string>/,
                    JSON.stringify(Object.fromEntries(entries.map(name =>
                        ['../../assets/images/reward-track/air/' + name, asset(resolve(directory, name))]))));
            }
            if (basename(args.path) === 'HabbiconHubView.tsx') {
                contents = contents.replace('!popupRef.current?.contains(event.target as Node)',
                    '!event.composedPath().includes(popupRef.current)');
            }
            return { contents, loader: args.path.endsWith('.tsx') ? 'tsx' : 'ts', resolveDir: dirname(args.path) };
        });
    }
};

mkdirSync(output, { recursive: true });
for (const file of [
    'wired/wired_bg_left.png', 'wired/wired_bg_right.png', 'wired/illumina_light_button_frame_menu.png',
    'friends/swf/illumina_light_border_frame.png', 'friends/swf/illumina_light_button_frame_close.png',
    'friends/swf/friends-blue-frame-tinted.png', 'friends/swf/friends-blue-frame-shine.png',
    'friends/swf/friends-blue-header.png', 'friends/swf/friends-blue-close-default.png',
    'friends/swf/header_friends.png', 'friends/swf/header_friend_requests.png', 'friends/swf/header_search.png', 'friends/swf/arrow_down_black.png',
    'friends/swf/arrow_right_white.png', 'friends/swf/room_invite.png', 'friends/swf/open_homepage.png',
    'friends/swf/search.png', 'friends/swf/remove_friend_bin.png', 'friends/swf/start_chat.png', 'friends/swf/follow_friend.png',
    'friends/swf/illumina_light_button_frame_minimize.png', 'friends/swf/messenger_visit_icon.png',
    'friends/swf/messenger_profile_icon.png', 'friends/friends-spritesheet.png', 'habbicons/1905_habbicons_dm_png.png',
    'friends/swf/illumina_light_button_plain_default.png', 'friends/swf/illumina_light_button_plain_hover.png',
    'friends/swf/illumina_light_button_plain_pressed.png', 'friends/swf/illumina_light_balloon.png',
    'friends/swf/illumina_light_input_fill.png', 'friends/swf/illumina_light_border_raised_edge.png',
    'friends/swf/friends-blue-close-hover.png', 'friends/swf/friends-blue-close-pressed.png', 'friends/native-list-atlas.png',
    'chat-input-swf/chat_style_block.png', 'chat-input-swf/chat_style_arrow.png', 'chat-input-swf/chat_styles.png',
    'chat-input-swf/sticky_note.png', 'chat-input-swf/sticky_note2.png', 'chat-input-swf/clip.png',
    'habbo-skin/slices/border-ubuntu-8.png', 'habbo-skin/slices/close-black.png', 'habbo-skin/slices/border-colorless-3d3d3d.png',
    'icons/camera-small.png', 'user-profile/rooms.png', 'user-profile/level.png',
    'wired/native/slider_track.png', 'wired/native/slider_obj.png', 'wired/native/delay_standard.png', 'wired/native/delay_precise.png',
    'wired/native/arrow-left.png', 'wired/native/arrow-right.png', 'wired/native/neighborhood/add.png',
    'wired/native/neighborhood/remove.png', 'wired/native/neighborhood/reference.png',
    'wired/native/neighborhood/enlarge.png', 'wired/native/neighborhood/reduce.png',
    'floorplan-editor/air/tile-base.png', 'floorplan-editor/air/tile-entry.png',
    'toolbar/air/navigator.png', 'toolbar/air/shop.png', 'toolbar/air/all-friends.png', 'toolbar/air/progression.png', 'toolbar/icons/me-menu/cog.png',
    'user-profile/swf/ext_profile_grouppic.png', 'leaderboard_badge/badge_emblem_default.png', 'infostand/furni-shop.png',
    'infostand/panel-bg.png', 'infostand/avatar-well.png', 'infostand/pet/icon_pet_happiness.png',
    'infostand/pet/icon_pet_experience.png', 'infostand/pet/icon_pet_energy.png', 'infostand/pet/icon_pet_wellbeing.png'
]) asset(resolve(source, 'assets/images', file));
for (const file of ['free-track.png','premium-track.png']) asset(resolve(source, 'assets/images/reward-track/air', file));
for (const file of ['Volter.ttf','Volter-b.ttf']) asset(resolve(source, 'assets/webfonts', file));
await build({
    entryPoints: [resolve(tools, 'panels.tsx')],
    outfile: resolve(output, 'panels.js'),
    bundle: true,
    format: 'esm',
    target: 'es2022',
    jsx: 'automatic',
    minify: true,
    legalComments: 'eof',
    nodePaths: [resolve(dependencies, 'node_modules')],
    define: {'process.env.NODE_ENV': '"production"'},
    banner: { js: '/*! Volt presentation modules, GPL-3.0. See SOURCE.txt and LICENSE. */' },
    plugins: [upstreamAdaptation]
});

const sheets = [
    'habbo/ThemeImages.css', 'habbo/HabboSkin.css', 'habbo/AirBitmapSurface.css', 'common/ClassicScrollbar.css', 'voltcard/VoltCardView.css',
    'chat/ChatInputHabbiconSelectorView.css', 'quests/RewardTrackView.css', 'touch/TouchQuests.css'
];
const css = sheets.map(name => {
    const path = resolve(source, 'css', name);
    return readFileSync(path, 'utf8').replaceAll(/url\(\s*['"]?([^)'"]+)['"]?\s*\)/g, (full, value) => {
        if (!value.startsWith('.')) return full;
        return `url("${asset(resolve(dirname(path), value))}")`;
    }).replaceAll(/(^|\n):root\s*\{/g, '$1:host {')
        .replaceAll(/html\[data-volt-touch=(['"])on\1\]/g, ':host([data-volt-touch="on"])');
}).join('\n');
writeFileSync(resolve(output, 'panels.css'), css + '\n' + readFileSync(resolve(tools, 'panels.css'), 'utf8'));
const fonts = ['Ubuntu.ttf', 'Ubuntu-b.ttf', 'Ubuntu-C.ttf'];
writeFileSync(resolve(output, 'fonts.css'), fonts.map((name, index) =>
    `@font-face { font-family: ${index === 2 ? 'UbuntuCondensed' : 'HabboAirUbuntu'}; src: url("${asset(resolve(source,'assets/webfonts',name))}") format("truetype"); font-weight: ${index === 1 ? 700 : 400}; font-display: swap; }`).join('\n'));
for (const name of ['ACH_RewardTracksCompleted1', 'ACH_RewardTracksCompleted2']) {
    cpSync(resolve(workspace, 'plusemu-local/hotel-files/c_images/album1584', name + '.gif'), resolve(output, name + '.gif'));
}
cpSync(resolve(source, '../LICENSE'), resolve(output, 'LICENSE'));
writeFileSync(resolve(output, 'SOURCE.txt'),
    'Volt React panels and styles, GPL-3.0. Upstream https://github.com/plus-emulator/Volt/tree/2921a3a\n' +
    'Room reaction timing adapted from Volt Renderer, GPL-3.0. Upstream https://github.com/plus-emulator/Volt-Renderer/tree/a841ad5\n' +
    'Hitty build sources and integration: tools/build-volt-panels.mjs and tools/volt-panels/.\n');
