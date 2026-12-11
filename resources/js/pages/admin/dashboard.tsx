import { Head } from '@inertiajs/react';
import { dashboard } from '@/routes/admin';

export default function AdminDashboard() {
    return (
        <>
            <Head title="Beheerder" />

            <div className="p-4">
                <h1 className="text-2xl font-bold">Beheerder</h1>
                <p className="mt-1 text-muted-foreground">
                    Hier komt het beheer van gebruikers, credits en instellingen.
                </p>
            </div>
        </>
    );
}

AdminDashboard.layout = {
    breadcrumbs: [{ title: 'Beheerder', href: dashboard() }],
};
