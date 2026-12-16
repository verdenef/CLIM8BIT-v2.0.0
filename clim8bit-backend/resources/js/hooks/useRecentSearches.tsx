import { createContext, useContext, useState, useEffect, ReactNode } from 'react';
import { api } from '@/Utils/api';
import { useAuth } from './useAuth';

export interface RecentSearch {
  id: string;
  name: string;
  country: string;
}

const MAX_RECENT = 10;

const toSearch = (item: any): RecentSearch => ({ id: String(item.id), name: item.city, country: item.country });

function useRecentSearchesState() {
  const { user } = useAuth();
  const userId = user?.id;
  const [recentSearches, setRecentSearches] = useState<RecentSearch[]>([]);

  useEffect(() => {
    setRecentSearches([]);
    if (!userId) return;

    let current = true;
    api('GET', '/api/recent-searches')
      .then((data) => current && setRecentSearches(data.recent_searches.map(toSearch)))
      .catch(console.error);
    return () => {
      current = false;
    };
  }, [userId]);

  const addRecentSearch = async (name: string, country: string) => {
    if (!userId) return;

    const { recent_search } = await api('POST', '/api/recent-searches', { city: name, country });
    setRecentSearches((previous) =>
      [toSearch(recent_search), ...previous.filter((s) => s.name !== name || s.country !== country)].slice(0, MAX_RECENT)
    );
  };

  const clearRecentSearches = async () => {
    await api('DELETE', '/api/recent-searches');
    setRecentSearches([]);
  };

  return { recentSearches, addRecentSearch, clearRecentSearches };
}

const RecentSearchesContext = createContext<ReturnType<typeof useRecentSearchesState> | undefined>(undefined);

export function RecentSearchesProvider({ children }: { children: ReactNode }) {
  return <RecentSearchesContext.Provider value={useRecentSearchesState()}>{children}</RecentSearchesContext.Provider>;
}

export function useRecentSearches() {
  const context = useContext(RecentSearchesContext);
  if (context === undefined) {
    throw new Error('useRecentSearches must be used within a RecentSearchesProvider');
  }
  return context;
}
