import { Breadcrumbs } from '@/components/breadcrumbs';
import { SidebarTrigger } from '@/components/ui/sidebar';
import { type BreadcrumbItem as BreadcrumbItemType } from '@/types';

export function AppSidebarHeader({ breadcrumbs = [], acciones }: { breadcrumbs?: BreadcrumbItemType[]; acciones?: React.ReactNode }) {
    return (
        <header className="flex h-14 shrink-0 items-center gap-2 border-b px-4 sm:px-6">
            <SidebarTrigger className="-ml-1 hidden lg:inline-flex" />
            <div className="min-w-0 flex-1">
                <Breadcrumbs breadcrumbs={breadcrumbs} />
            </div>
            {acciones && <div className="flex shrink-0 items-center gap-2">{acciones}</div>}
        </header>
    );
}
