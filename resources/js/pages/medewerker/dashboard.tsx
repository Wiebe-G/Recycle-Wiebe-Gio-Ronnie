import { Head } from '@inertiajs/react';
import { dashboard } from '@/routes/medewerker';

export default function MedewerkerDashboard() {
    return (
        <>
            <Head title="Medewerker" />

            <div className="p-4">
                <h1 className="text-2xl font-bold">Medewerker</h1>
                <p className="mt-1 text-muted-foreground">
                    Hier komen de meldingen, controles en support voor de medewerker.
                </p>
            </div>
        </>
    );
}

MedewerkerDashboard.layout = {
    breadcrumbs: [{ title: 'Medewerker', href: dashboard() }],
};
