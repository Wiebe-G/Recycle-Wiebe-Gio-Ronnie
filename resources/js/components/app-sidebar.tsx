import { Link, usePage } from '@inertiajs/react';
import { ArrowLeftRight, LayoutGrid, Store } from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import {
	Sidebar,
	SidebarContent,
	SidebarFooter,
	SidebarHeader,
	SidebarMenu,
	SidebarMenuButton,
	SidebarMenuItem,
} from '@/components/ui/sidebar';
import { dashboard } from '@/routes';
import { dashboard as adminDashboard } from '@/routes/admin';
import { index as listingsIndex } from '@/routes/listings';
import { dashboard as medewerkerDashboard } from '@/routes/medewerker';
import { index as transactionsIndex } from '@/routes/transactions';
import type { Auth, NavItem, Role } from '@/types';

// Per rol: het label boven de links en welke links je ziet.
const menus: Record<Role, { label: string; items: NavItem[] }> = {
	klant: {
		label: 'Klant',
		items: [
			{ title: 'Dashboard', href: dashboard(), icon: LayoutGrid },
			{ title: 'Ruilplaats', href: listingsIndex(), icon: Store },
			{
				title: 'Transacties',
				href: transactionsIndex(),
				icon: ArrowLeftRight,
			},
		],
	},
	medewerker: {
		label: 'Medewerker',
		items: [
			{
				title: 'Dashboard',
				href: medewerkerDashboard(),
				icon: LayoutGrid,
			},
		],
	},
	admin: {
		label: 'Beheerder',
		items: [
			{ title: 'Dashboard', href: adminDashboard(), icon: LayoutGrid },
		],
	},
};

export function AppSidebar() {
	const { auth } = usePage<{ auth: Auth }>().props;
	const menu = menus[auth.role ?? 'klant'];

	return (
		<Sidebar collapsible="icon" variant="inset">
			<SidebarHeader>
				<SidebarMenu>
					<SidebarMenuItem>
						<SidebarMenuButton size="lg" asChild>
							<Link href={menu.items[0].href} prefetch>
								<AppLogo />
							</Link>
						</SidebarMenuButton>
					</SidebarMenuItem>
				</SidebarMenu>
			</SidebarHeader>

			<SidebarContent>
				<NavMain label={menu.label} items={menu.items} />
			</SidebarContent>

			<SidebarFooter>
				<NavUser />
			</SidebarFooter>
		</Sidebar>
	);
}
