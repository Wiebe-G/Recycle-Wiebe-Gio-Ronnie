import { Link, usePage } from "@inertiajs/react";
import { LayoutGrid, Store, Wallet } from "lucide-react";
import AppLogo from "@/components/app-logo";
import { NavMain } from "@/components/nav-main";
import { NavUser } from "@/components/nav-user";
import {
	Sidebar,
	SidebarContent,
	SidebarFooter,
	SidebarHeader,
	SidebarMenu,
	SidebarMenuButton,
	SidebarMenuItem,
} from "@/components/ui/sidebar";
import { dashboard } from "@/routes";
import { dashboard as adminDashboard } from "@/routes/admin";
import { index as listingsIndex } from "@/routes/listings";
import {
	balances as medewerkerBalances,
	dashboard as medewerkerDashboard,
} from "@/routes/medewerker";
import type { Auth, NavItem, Role } from "@/types";

// Per rol: het label boven de links en welke links je ziet.
const menus: Record<Role, { label: string; items: NavItem[] }> = {
	klant: {
		label: "Klant",
		items: [
			{ title: "Dashboard", href: dashboard(), icon: LayoutGrid },
			{ title: "Ruilplaats", href: listingsIndex(), icon: Store },
		],
	},
	medewerker: {
		label: "Medewerker",
		items: [
			{
				title: "Dashboard",
				href: medewerkerDashboard(),
				icon: LayoutGrid,
			},
			{ title: "Klantbalans", href: medewerkerBalances(), icon: Wallet },
		],
	},
	admin: {
		label: "Beheerder",
		items: [
			{ title: "Dashboard", href: adminDashboard(), icon: LayoutGrid },
			{ title: "Gebruikers", href: "/admin/users", icon: LayoutGrid }
		],
	},
};

export function AppSidebar() {
	const { auth } = usePage<{ auth: Auth }>().props;
	const menu = menus[auth.role ?? "klant"];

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
