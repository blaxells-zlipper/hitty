import { createContext, useCallback, useContext, useEffect, useMemo, useRef, useState } from 'react';
import { voltRequest } from '/assets/js/volt-connection.js';

export const PanelState = createContext(null);
const groups = {
    duck: ['Duckicons', 'Exprésate con estos emoticonos de patos.'],
    duck2: ['Duckicons 2', 'Exprésate con estos emoticonos de patos.'],
    frank: ['Frankicons', 'Descubre las expresiones de Frank.'],
    toast: ['Toasticons', 'Exprésate con estos emoticonos de tostadas.'],
    zombie: ['Zombieicons', 'Descubre las expresiones más monstruosas.']
};

function price(row) {
    return { priceCredits: row.cost_credits, priceActivityPoints: row.cost_points, activityPointType: row.points_type };
}

function collectionState(snapshot) {
    const rewards = new Set(snapshot.sets.map(set => set.reward_id));
    const entries = snapshot.icons.map(row => ({
        id: row.id, name: row.name, collectionId: row.collection_id, owned: row.state === 2 || row.state === 3,
        favorite: row.state === 3, claimable: row.state === 1, purchasable: row.state === 0,
        isReward: rewards.has(row.id), blocked: row.state === 4, ...price(row)
    }));
    const sets = snapshot.sets.map(set => {
        const members = entries.filter(entry => entry.collectionId === set.id && !entry.isReward);
        const reward = entries.find(entry => entry.id === set.reward_id);
        const missing = members.filter(entry => !entry.owned);
        const [title, description] = groups[set.name] ?? [set.name, ''];
        return {
            id: String(set.id), collectionId: set.id, title, description, entries: members, reward,
            total: members.length, completed: members.length - missing.length,
            canBuy: missing.length > 0 && missing.every(entry => !entry.blocked) && set.cost_credits + set.cost_points > 0,
            ...price(set)
        };
    });
    return {
        entries, sets, ownedEntries: entries.filter(entry => entry.owned),
        ownedSets: sets.map(set => ({ ...set, entries: [...set.entries, set.reward].filter(entry => entry?.owned) }))
    };
}

function normalizeTrack(raw) {
    const tasks = raw.tasks.map(task => {
        const levels = task.levels.filter(level => raw.premium || !Number(level.premium))
            .map(level => ({ requiredCount: level.required_count, pointsReward: level.points_reward }));
        const current = levels.findIndex(level => task.progress < level.requiredCount);
        const activeLevelIndex = current < 0 ? levels.length - 1 : current;
        return {
            id: task.id, actionType: task.action_type, levels, progressCount: task.progress, activeLevelIndex,
            activeLevel: levels[activeLevelIndex], hasProgress: task.progress > 0, isComplete: levels.length > 0 && current < 0,
            progressRatioFor: level => level?.requiredCount > 0 ? Math.min(1, task.progress / level.requiredCount) : 0
        };
    }).filter(task => task.levels.length > 0);
    const prizes = raw.prizes.map(prize => ({
        id: prize.id, premium: Boolean(Number(prize.premium)), claimed: prize.claimed, requiredPoints: prize.required_points,
        rewardAmount: prize.reward_amount, rewardTypeId: prize.reward_type,
        productItemTypeId: prize.product_item_type_id, extraParams: prize.extra_params,
        isPremiumLocked: track => Boolean(Number(prize.premium)) && !track.premium,
        hasEnoughPoints: track => track.points >= prize.required_points,
        isClaimable: track => !prize.claimed && track.points >= prize.required_points && (track.premium || !Number(prize.premium))
    }));
    return {
        id: raw.id, theme: raw.theme, points: raw.points, premium: raw.premium,
        costCredits: raw.premium_cost_credits, costDiamonds: raw.premium_cost_diamonds,
        instantPoints: raw.premium_instant_points, taskPointsBoost: raw.premium_task_points_boost,
        hasPremiumConfig: Boolean(raw.has_premium), hasPremiumPrizes: prizes.some(prize => prize.premium),
        hasPremiumTasks: raw.tasks.some(task => Boolean(Number(task.premium))),
        hasPremiumLevels: raw.tasks.some(task => task.levels.some(level => Boolean(Number(level.premium)))),
        totalTaskCount: tasks.length, completedTaskCount: tasks.filter(task => task.isComplete).length,
        totalPrizeCount: prizes.length, claimedPrizeCount: prizes.filter(prize => prize.claimed).length,
        tasks, prizes
    };
}

const emptyIcons = { icons: [], sets: [], recent: [] };

export function PanelServices({ kind, initialSnapshot, onIconUpdate, onClose, children }) {
    const [snapshot, setSnapshot] = useState(initialSnapshot);
    const [purchase, setPurchase] = useState(null);
    const [pending, setPending] = useState(null);
    const [error, setError] = useState('');
    const [claimNotice, setClaimNotice] = useState(null);
    const inFlight = useRef(0);
    const mutating = useRef(false);
    const alive = useRef(true);
    const book = kind === 'icons';

    const refresh = useCallback(async (action = book ? 'icons' : 'tracks', key = '', mutation = false) => {
        if (mutation ? mutating.current : inFlight.current > 0) return false;
        inFlight.current++;
        if (mutation) {
            mutating.current = true;
            setPending(action === 'buy_premium' ? 'introduction' : action);
        }
        try {
            const next = await voltRequest(action, key);
            if (!alive.current) return false;
            setSnapshot(next);
            setError('');
            if (book) onIconUpdate?.(next);
            if (action === 'claim_prize') {
                const prize = next.prizes.find(row => String(row.id) === String(key) && row.claimed);
                if (prize) setClaimNotice({ premium: Boolean(Number(prize.premium)) });
            }
            return true;
        } catch (failure) {
            if (alive.current) setError(failure.message || 'No se pudo cargar esta ventana.');
            return false;
        } finally {
            inFlight.current--;
            if (mutation) {
                mutating.current = false;
                if (alive.current) setPending(null);
            }
        }
    }, [book, onIconUpdate]);

    useEffect(() => {
        if (!claimNotice) return;
        const timer = window.setTimeout(() => setClaimNotice(null), 4500);
        return () => window.clearTimeout(timer);
    }, [claimNotice]);

    useEffect(() => {
        alive.current = true;
        if (!book) refresh('tracks');
        const interval = book ? null : window.setInterval(() => refresh('tracks'), 6000);
        return () => {
            alive.current = false;
            if (interval) window.clearInterval(interval);
        };
    }, [book, refresh]);

    const icons = useMemo(() => collectionState(book && snapshot ? snapshot : emptyIcons), [book, snapshot]);
    const tracks = useMemo(() => !book && snapshot ? [normalizeTrack(snapshot)] : [], [book, snapshot]);
    const value = {
        wallet: book ? snapshot?.wallet : null, error,
        tracks: {
            tracks, pendingPurchase: pending,
            claimPrize: (_trackId, id) => refresh('claim_prize', id, true),
            purchasePremium: () => refresh('buy_premium', '', true)
        },
        icons: {
            ...icons, error, purchase, pending, setPurchase, enabled: true, bookVisible: true, loaded: Boolean(snapshot),
            setBookVisible: visible => { if (!visible) onClose(); },
            refresh: () => refresh('icons'),
            retry: () => refresh('icons'),
            clearUnseen: () => refresh('clear_unseen'),
            getInfo: () => {},
            claim: id => refresh('claim_icon', id, true),
            toggleFavorite: id => refresh(icons.entries.find(entry => entry.id === id)?.favorite ? 'unfavorite' : 'favorite', id, true),
            buy: async () => {
                if (purchase && await refresh(purchase.collection ? 'buy_set' : 'buy', purchase.id, true)) setPurchase(null);
            }
        }
    };
    return <PanelState.Provider value={value}>
        {children}
        {!book && error && <p className="hitty-volt-status" role="alert">{error}</p>}
        {claimNotice && <aside className="hitty-volt-claim-notice" role="status">
            <img alt="" src={'/assets/volt-panels/media/images/reward-track/air/' + (claimNotice.premium ? 'premium-track' : 'free-track') + '.png'} />
            <strong>¡Recompensa recogida!</strong>
        </aside>}
    </PanelState.Provider>;
}

export const useHabbiconCatalog = () => useContext(PanelState).icons;
export const useRewardTracks = () => useContext(PanelState).tracks;
export const useNotification = () => ({});
export const useHasPermission = () => false;
export function usePurse() {
    const wallet = useContext(PanelState).wallet;
    return { getCurrencyAmount: type => wallet?.[type] ?? 0 };
}
