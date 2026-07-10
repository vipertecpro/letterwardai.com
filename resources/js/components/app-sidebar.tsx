import { Link, usePage } from '@inertiajs/react';
import {
    BarChart3,
    Building2,
    Cable,
    CreditCard,
    DollarSign,
    FileText,
    Globe2,
    LayoutGrid,
    Settings,
    Settings2,
    SlidersHorizontal,
    Sparkles,
    Tags,
    Users,
} from 'lucide-react';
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
import { index as projectsIndex } from '@/routes/app/projects';
import { edit as companyEdit } from '@/routes/app/settings/company';
import { dashboard as superAdminDashboard } from '@/routes/super-admin';
import { index as superAdminUsageLogsIndex } from '@/routes/super-admin/ai-usage-logs';
import { edit as superAdminBillingSettingsEdit } from '@/routes/super-admin/billing-settings';
import { index as superAdminChannelsIndex } from '@/routes/super-admin/channels';
import { index as superAdminCompaniesIndex } from '@/routes/super-admin/companies';
import { index as superAdminCountriesIndex } from '@/routes/super-admin/countries';
import { index as superAdminPaymentsIndex } from '@/routes/super-admin/payments';
import { index as superAdminPlanPricesIndex } from '@/routes/super-admin/plan-prices';
import { index as superAdminPlansIndex } from '@/routes/super-admin/plans';
import { edit as superAdminAiSettingsEdit } from '@/routes/super-admin/settings/ai';
import { edit as superAdminStripeSettingsEdit } from '@/routes/super-admin/settings/stripe';
import { index as superAdminSubscriptionsIndex } from '@/routes/super-admin/subscriptions';
import { index as superAdminUsersIndex } from '@/routes/super-admin/users';
import type { NavItem } from '@/types';

type SharedProps = {
    auth: {
        user?: {
            role?: string;
            is_super_admin?: boolean;
        } | null;
    };
};

export function AppSidebar() {
    const { auth } = usePage<SharedProps>().props;
    const isSuperAdmin =
        auth.user?.is_super_admin === true || auth.user?.role === 'super_admin';
    const dashboardHref = isSuperAdmin
        ? superAdminDashboard()
        : projectsIndex();
    const mainNavItems: NavItem[] = isSuperAdmin
        ? [
              {
                  title: 'Platform Dashboard',
                  href: superAdminDashboard(),
                  icon: LayoutGrid,
              },
              {
                  title: 'Companies',
                  href: superAdminCompaniesIndex(),
                  icon: Building2,
              },
              {
                  title: 'Users',
                  href: superAdminUsersIndex(),
                  icon: Users,
              },
              {
                  title: 'Channels',
                  href: superAdminChannelsIndex(),
                  icon: Cable,
              },
              {
                  title: 'Generation Logs',
                  href: superAdminUsageLogsIndex(),
                  icon: BarChart3,
              },
              {
                  title: 'Plans',
                  href: superAdminPlansIndex(),
                  icon: CreditCard,
              },
              {
                  title: 'Plan Prices',
                  href: superAdminPlanPricesIndex(),
                  icon: Tags,
              },
              {
                  title: 'Countries',
                  href: superAdminCountriesIndex(),
                  icon: Globe2,
              },
              {
                  title: 'Subscriptions',
                  href: superAdminSubscriptionsIndex(),
                  icon: FileText,
              },
              {
                  title: 'Payments',
                  href: superAdminPaymentsIndex(),
                  icon: DollarSign,
              },
              {
                  title: 'Billing Settings',
                  href: superAdminBillingSettingsEdit(),
                  icon: Settings2,
              },
              {
                  title: 'AI Settings',
                  href: superAdminAiSettingsEdit(),
                  icon: SlidersHorizontal,
              },
              {
                  title: 'Stripe Settings',
                  href: superAdminStripeSettingsEdit(),
                  icon: Settings2,
              },
          ]
        : [
              {
                  title: 'Projects',
                  href: projectsIndex(),
                  icon: Sparkles,
              },
              {
                  title: 'Settings',
                  href: companyEdit(),
                  icon: Settings,
              },
          ];

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader className="p-3 pb-2">
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton
                            size="lg"
                            className="rounded-lg px-2.5"
                            asChild
                        >
                            <Link href={dashboardHref} prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                <NavMain items={mainNavItems} />
            </SidebarContent>

            <SidebarFooter className="p-3 pt-2">
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
