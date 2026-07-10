import { Head, Link } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { PlanForm } from './_plan-form';

export default function PlansCreate() {
    return (
        <>
            <Head title="Create plan" />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <div className="flex flex-col justify-between gap-3 md:flex-row md:items-center">
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight">
                            Create plan
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Add a new plan, then configure feature lines and
                            country-specific pricing.
                        </p>
                    </div>
                    <Button variant="outline" asChild>
                        <Link href="/super-admin/plans">Back to plans</Link>
                    </Button>
                </div>
                <PlanForm />
            </div>
        </>
    );
}
