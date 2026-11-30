import { defineStore } from 'pinia';
import request from '../utils/request';

export const useCategoryStore = defineStore('categories', {
    state: () => ({
        categories: [],
        loading: false,
        error: null,
        // Timestamp of last successful fetch. Used to auto-invalidate stale
        // cache so changes made in the admin panel eventually show up on the
        // front-end without requiring a hard refresh.
        lastFetchedAt: 0,
    }),

    // Cache TTL in ms (5 min). After this, fetchCategories re-queries.
    // Can be bypassed with forceFetch().
    _cacheTtl: 5 * 60 * 1000,

    getters: {
        /** All sites flattened from the categories tree in one pass, so
         *  consumers (e.g. search suggestions) don't rebuild it per keystroke. */
        flatSites(state) {
            const sites = [];
            const walk = (cats) => {
                for (const cat of cats) {
                    if (cat.sites) sites.push(...cat.sites);
                    if (cat.children) walk(cat.children);
                }
            };
            walk(state.categories);
            return sites;
        },

        sidebarItems(state) {
            // Keep the full depth returned by the API — the sidebar renders
            // children recursively instead of dropping everything below level 2.
            const mapNode = (cat, isRoot) => ({
                id: cat.id,
                name: isRoot ? cat.name.replace(/[🔥💻🎮📌]/g, '') : cat.name,
                icon: isRoot ? (cat.icon || 'io-fuwutuijian') : (cat.icon || ''),
                children: (cat.children || []).map(child => mapNode(child, false)),
            });
            return state.categories.map(cat => mapNode(cat, true));
        },
    },

    actions: {
        async fetchCategories(force = false) {
            // Skip if we have fresh data and the caller didn't force a refresh.
            if (!force && this.categories.length > 0 && Date.now() - this.lastFetchedAt < 5 * 60 * 1000) {
                return;
            }
            this.loading = true;
            this.error = null;
            try {
                const { data } = await request.get('/api/categories');
                this.categories = data;
                this.lastFetchedAt = Date.now();
            } catch (e) {
                this.error = e.message;
            } finally {
                this.loading = false;
            }
        },

        /** Force-refresh categories, ignoring the cache TTL. Call this after
         *  admin operations that change category data. */
        invalidate() {
            this.lastFetchedAt = 0;
        },
    },
});
