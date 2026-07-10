import { Head } from '@inertiajs/react';
import DeleteUser from '@/components/delete-user';
import { deleteAccount } from '@/routes/app/settings/profile';

export default function DeleteAccount() {
    return (
        <>
            <Head title="Delete account" />
            <DeleteUser />
        </>
    );
}

DeleteAccount.layout = {
    breadcrumbs: [
        {
            title: 'Delete account',
            href: deleteAccount(),
        },
    ],
};
