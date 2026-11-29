import { useSyncExternalStore } from 'react';
import { currentTheme, subscribeTheme } from '@/lib/motion';

export const useTheme = () => useSyncExternalStore(subscribeTheme, currentTheme, () => 'white' as const);
