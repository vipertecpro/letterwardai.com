import { Form, Head } from '@inertiajs/react';
import CompanySettingsController from '@/actions/App/Http/Controllers/Settings/CompanySettingsController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { edit } from '@/routes/app/settings/company';
import type { WorkspaceSettings } from '@/types/letterward';

type Props = {
    workspace: WorkspaceSettings;
    countries: {
        name: string;
        iso2: string;
        currency_code: string;
    }[];
    canManageCompanySettings?: boolean;
};

export default function CompanySettings({
    workspace,
    countries,
    canManageCompanySettings = true,
}: Props) {
    const billingCountry = countries.find(
        (country) => country.iso2 === workspace.billing_country_code,
    );
    const companyCountry = countries.find(
        (country) => country.iso2 === workspace.country_code,
    );

    return (
        <>
            <Head title="Company settings" />

            <div className="space-y-6">
                <Heading
                    variant="small"
                    title="Company"
                    description="Keep the workspace identity clear before campaigns, posts, images, and assets move through production."
                />

                <div className="grid gap-4 lg:grid-cols-3">
                    <WorkspaceSignal
                        label="Workspace"
                        value={workspace.name}
                        detail={titleCase(workspace.status)}
                    />
                    <WorkspaceSignal
                        label="Company region"
                        value={companyCountry?.name ?? 'Not set'}
                        detail={workspace.currency_code ?? 'Currency pending'}
                    />
                    <WorkspaceSignal
                        label="Billing region"
                        value={billingCountry?.name ?? 'Not set'}
                        detail={
                            workspace.billing_currency_code ??
                            'Billing currency pending'
                        }
                    />
                </div>

                <Card className="rounded-lg">
                    <CardHeader>
                        <div className="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                            <div>
                                <CardTitle>Workspace profile</CardTitle>
                                <CardDescription>
                                    These details keep company records, billing,
                                    and asset delivery tied to the right
                                    workspace.
                                </CardDescription>
                            </div>
                            <Badge variant="outline">
                                {canManageCompanySettings
                                    ? 'Editable'
                                    : 'View only'}
                            </Badge>
                        </div>
                    </CardHeader>
                    <CardContent>
                        <Form
                            {...CompanySettingsController.update.form()}
                            options={{ preserveScroll: true }}
                            className="grid gap-5"
                        >
                            {({ processing, errors }) => (
                                <>
                                    <div className="grid gap-4 md:grid-cols-2">
                                        <div className="grid gap-2">
                                            <Label htmlFor="name">
                                                Company name
                                            </Label>
                                            <Input
                                                id="name"
                                                name="name"
                                                defaultValue={workspace.name}
                                                required
                                                autoComplete="organization"
                                            />
                                            <InputError message={errors.name} />
                                        </div>

                                        <div className="grid gap-2">
                                            <Label htmlFor="company_email">
                                                Company email
                                            </Label>
                                            <Input
                                                id="company_email"
                                                name="company_email"
                                                type="email"
                                                defaultValue={
                                                    workspace.company_email ??
                                                    ''
                                                }
                                                placeholder="hello@company.com"
                                            />
                                            <InputError
                                                message={errors.company_email}
                                            />
                                        </div>
                                    </div>

                                    <div className="grid gap-4 md:grid-cols-2">
                                        <div className="grid gap-2">
                                            <Label htmlFor="company_phone">
                                                Phone
                                            </Label>
                                            <Input
                                                id="company_phone"
                                                name="company_phone"
                                                defaultValue={
                                                    workspace.company_phone ??
                                                    ''
                                                }
                                                placeholder="Optional, e.g. +91 98765 43210"
                                            />
                                            <InputError
                                                message={errors.company_phone}
                                            />
                                        </div>

                                        <div className="grid gap-2">
                                            <Label htmlFor="company_website">
                                                Website
                                            </Label>
                                            <Input
                                                id="company_website"
                                                name="company_website"
                                                type="url"
                                                defaultValue={
                                                    workspace.company_website ??
                                                    ''
                                                }
                                                placeholder="https://company.com"
                                            />
                                            <InputError
                                                message={errors.company_website}
                                            />
                                        </div>
                                    </div>

                                    {canManageCompanySettings && (
                                        <div className="grid gap-4 rounded-lg border bg-muted/20 p-4 md:grid-cols-2 dark:bg-white/[0.03]">
                                            <div className="grid gap-2">
                                                <Label>Company country</Label>
                                                <Select
                                                    name="country_code"
                                                    defaultValue={
                                                        workspace.country_code ??
                                                        ''
                                                    }
                                                >
                                                    <SelectTrigger className="w-full">
                                                        <SelectValue placeholder="Select country" />
                                                    </SelectTrigger>
                                                    <SelectContent>
                                                        {countries.map(
                                                            (country) => (
                                                                <SelectItem
                                                                    key={
                                                                        country.iso2
                                                                    }
                                                                    value={
                                                                        country.iso2
                                                                    }
                                                                >
                                                                    {
                                                                        country.name
                                                                    }
                                                                </SelectItem>
                                                            ),
                                                        )}
                                                    </SelectContent>
                                                </Select>
                                                <InputError
                                                    message={
                                                        errors.country_code
                                                    }
                                                />
                                            </div>

                                            <div className="grid gap-2">
                                                <Label>Billing country</Label>
                                                <Select
                                                    name="billing_country_code"
                                                    defaultValue={
                                                        workspace.billing_country_code ??
                                                        workspace.country_code ??
                                                        ''
                                                    }
                                                >
                                                    <SelectTrigger className="w-full">
                                                        <SelectValue placeholder="Select billing country" />
                                                    </SelectTrigger>
                                                    <SelectContent>
                                                        {countries.map(
                                                            (country) => (
                                                                <SelectItem
                                                                    key={
                                                                        country.iso2
                                                                    }
                                                                    value={
                                                                        country.iso2
                                                                    }
                                                                >
                                                                    {
                                                                        country.name
                                                                    }{' '}
                                                                    -{' '}
                                                                    {
                                                                        country.currency_code
                                                                    }
                                                                </SelectItem>
                                                            ),
                                                        )}
                                                    </SelectContent>
                                                </Select>
                                                <InputError
                                                    message={
                                                        errors.billing_country_code
                                                    }
                                                />
                                            </div>
                                        </div>
                                    )}

                                    <div className="flex justify-end">
                                        <Button disabled={processing}>
                                            Save company settings
                                        </Button>
                                    </div>
                                </>
                            )}
                        </Form>
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

function WorkspaceSignal({
    detail,
    label,
    value,
}: {
    detail: string;
    label: string;
    value: string;
}) {
    return (
        <Card className="rounded-lg">
            <CardContent className="p-4">
                <p className="text-xs font-medium text-muted-foreground uppercase">
                    {label}
                </p>
                <p className="mt-3 truncate text-lg font-semibold">{value}</p>
                <p className="mt-1 text-sm text-muted-foreground">{detail}</p>
            </CardContent>
        </Card>
    );
}

function titleCase(value: string): string {
    return value
        .replaceAll('_', ' ')
        .split(' ')
        .filter(Boolean)
        .map((word) => word.charAt(0).toUpperCase() + word.slice(1))
        .join(' ');
}

CompanySettings.layout = {
    breadcrumbs: [
        {
            title: 'Company settings',
            href: edit(),
        },
    ],
};
