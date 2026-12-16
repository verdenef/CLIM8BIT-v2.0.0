import { createContext, useContext, useState, useEffect, ReactNode } from 'react';
import { api } from '@/Utils/api';
import { useAuth } from './useAuth';

export interface FavoriteCity {
  id: string;
  name: string;
  country: string;
  nickname?: string | null;
  addedAt: number;
}

const MAX_FAVORITES = 3;

const toFavorites = (data: any): FavoriteCity[] =>
  data.favorites.map((fav: any) => ({
    id: String(fav.id),
    name: fav.city,
    country: fav.country,
    nickname: fav.nickname || null,
    addedAt: new Date(fav.created_at).getTime(),
  }));

function useFavoritesState() {
  const { user } = useAuth();
  const userId = user?.id;
  const [favorites, setFavorites] = useState<FavoriteCity[]>([]);

  useEffect(() => {
    setFavorites([]);
    if (!userId) return;

    let current = true;
    api('GET', '/api/favorites')
      .then((data) => current && setFavorites(toFavorites(data)))
      .catch(console.error);
    return () => {
      current = false;
    };
  }, [userId]);

  const find = (name: string) => favorites.find((f) => f.name.toLowerCase() === name.toLowerCase());

  // These throw on failure, so callers can tell the user.
  const addFavorite = async (name: string, country: string) => {
    setFavorites(toFavorites(await api('POST', '/api/favorites', { city: name, country })));
  };

  const removeFavorite = async (id: string) => {
    setFavorites(toFavorites(await api('DELETE', `/api/favorites/${id}`)));
  };

  const removeFavoriteByName = async (name: string) => {
    const favorite = find(name);
    if (favorite) await removeFavorite(favorite.id);
  };

  const updateNickname = async (id: string, nickname: string | null) => {
    try {
      setFavorites(toFavorites(await api('PUT', `/api/favorites/${id}`, { nickname: nickname || null })));
      return true;
    } catch (e) {
      console.error('Update nickname error:', e);
      return false;
    }
  };

  return {
    favorites,
    addFavorite,
    removeFavorite,
    removeFavoriteByName,
    updateNickname,
    isFavorite: (name: string) => find(name) !== undefined,
    canAddMore: () => favorites.length < MAX_FAVORITES,
    maxFavorites: MAX_FAVORITES,
  };
}

const FavoritesContext = createContext<ReturnType<typeof useFavoritesState> | undefined>(undefined);

/** Holds one shared list, so the search bar and the watchlist always agree. */
export function FavoritesProvider({ children }: { children: ReactNode }) {
  return <FavoritesContext.Provider value={useFavoritesState()}>{children}</FavoritesContext.Provider>;
}

export function useFavorites() {
  const context = useContext(FavoritesContext);
  if (context === undefined) {
    throw new Error('useFavorites must be used within a FavoritesProvider');
  }
  return context;
}
