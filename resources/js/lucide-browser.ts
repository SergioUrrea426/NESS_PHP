import {
    Activity,
    BadgeCheck,
    createIcons,
    FilePlus2,
    FileSignature,
    Flame,
    KeyRound,
    LayoutDashboard,
    Lock,
    LogOut,
    Package,
    Pencil,
    Percent,
    Plus,
    RefreshCw,
    Search,
    Scale,
    Send,
    ShieldCheck,
    ShieldOff,
    Target,
    TrendingUp,
    UserCheck,
    UserPlus,
    UserX,
    Users,
    WalletCards,
} from 'lucide';

const icons = {
    Activity,
    BadgeCheck,
    FilePlus2,
    FileSignature,
    Flame,
    KeyRound,
    LayoutDashboard,
    Lock,
    LogOut,
    Package,
    Pencil,
    Percent,
    Plus,
    RefreshCw,
    Search,
    Scale,
    Send,
    ShieldCheck,
    ShieldOff,
    Target,
    TrendingUp,
    UserCheck,
    UserPlus,
    UserX,
    Users,
    WalletCards,
};

declare global {
    interface Window {
        lucide: {
            createIcons: () => void;
        };
    }
}

window.lucide = {
    createIcons: () => createIcons({ icons }),
};

window.lucide.createIcons();
