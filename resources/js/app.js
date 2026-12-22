import './bootstrap';

import Alpine from 'alpinejs';
import Chart from 'chart.js/auto';
import {
    createIcons, LayoutDashboard, Users, Settings, ShoppingBasket, Truck,
    Wallet, TrendingUp, CircleDollarSign, Package, HandCoins, ReceiptText, Leaf,
    Apple, Citrus, Grape, Banana, Scale, Layers, Printer, ArrowRight, LogIn,
    Banknote, Smartphone, Recycle, BarChart3, ShieldCheck, Mail, Lock, Eye, EyeOff,
} from 'lucide';

window.Alpine = Alpine;
window.Chart = Chart;

Alpine.start();
createIcons({
    icons: {
        LayoutDashboard, Users, Settings, ShoppingBasket, Truck, Wallet,
        TrendingUp, CircleDollarSign, Package, HandCoins, ReceiptText, Leaf,
        Apple, Citrus, Grape, Banana, Scale, Layers, Printer, ArrowRight, LogIn,
        Banknote, Smartphone, Recycle, BarChart3, ShieldCheck, Mail, Lock, Eye, EyeOff,
    },
});
