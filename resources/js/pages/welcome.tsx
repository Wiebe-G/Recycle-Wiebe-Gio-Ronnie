import { Head, Link, usePage } from '@inertiajs/react';
import { Recycle } from 'lucide-react';
import { dashboard, login, register } from '@/routes';

type Listing = {
    id: number;
    name: string;
    price: number;
    owner: string;
    photo: string | null;
};

const steps = [
    {
        title: '1. Maak een account',
        text: 'Gratis en snel. Je hebt alleen een naam, e-mail en wachtwoord nodig.',
    },
    {
        title: '2. Bied je spullen aan',
        text: 'Zet een foto, omschrijving en prijs online. Andere mensen kunnen erop bieden.',
    },
    {
        title: "3. Ruil met Recy's",
        text: "Verkoop je iets, dan krijg je Recy's. Daarmee koop je weer iets van een ander.",
    },
];

export default function Welcome({ listings }: { listings: Listing[] }) {
    const { auth } = usePage().props;

    return (
        <>
            <Head title="Welkom" />

            <div className="min-h-screen bg-[#F5F5F5] text-neutral-900">
                <header className="bg-white shadow-sm">
                    <nav className="mx-auto flex max-w-6xl items-center justify-between p-4">
                        <Link
                            href="/"
                            className="flex items-center gap-2 text-xl font-bold text-[#2E7D32]"
                        >
                            <Recycle className="size-7" />
                            Recycle
                        </Link>

                        <div className="flex items-center gap-3">
                            {auth.user ? (
                                <Link
                                    href={dashboard()}
                                    className="rounded-lg bg-[#2E7D32] px-4 py-2 font-medium text-white hover:bg-[#256628]"
                                >
                                    Naar mijn dashboard
                                </Link>
                            ) : (
                                <>
                                    <Link
                                        href={login()}
                                        className="rounded-lg px-4 py-2 font-medium hover:bg-neutral-100"
                                    >
                                        Inloggen
                                    </Link>
                                    <Link
                                        href={register()}
                                        className="rounded-lg bg-[#2E7D32] px-4 py-2 font-medium text-white hover:bg-[#256628]"
                                    >
                                        Registreren
                                    </Link>
                                </>
                            )}
                        </div>
                    </nav>
                </header>

                <main className="mx-auto max-w-6xl space-y-12 p-4 py-12">
                    <section className="space-y-4 text-center">
                        <h1 className="text-4xl font-bold">
                            Geef je spullen een tweede leven
                        </h1>
                        <p className="mx-auto max-w-2xl text-lg text-neutral-600">
                            Recycle is een ruilplaats. Je verkoopt spullen die
                            je niet meer gebruikt en koopt iets van een ander.
                            Je betaalt niet met geld, maar met Recy's.
                        </p>
                        {!auth.user && (
                            <Link
                                href={register()}
                                className="inline-block rounded-lg bg-[#2E7D32] px-6 py-3 font-medium text-white hover:bg-[#256628]"
                            >
                                Gratis account maken
                            </Link>
                        )}
                    </section>

                    <section className="grid gap-4 md:grid-cols-3">
                        {steps.map((step) => (
                            <div
                                key={step.title}
                                className="rounded-lg bg-white p-6 shadow-sm"
                            >
                                <h2 className="mb-2 font-semibold text-[#2E7D32]">
                                    {step.title}
                                </h2>
                                <p className="text-neutral-600">{step.text}</p>
                            </div>
                        ))}
                    </section>

                    <section className="space-y-4">
                        <h2 className="text-2xl font-bold">Nieuwste artikelen</h2>

                        {listings.length === 0 ? (
                            <p className="text-neutral-600">
                                Er zijn nog geen artikelen. Wees de eerste!
                            </p>
                        ) : (
                            <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                                {listings.map((listing) => (
                                    <div
                                        key={listing.id}
                                        className="overflow-hidden rounded-lg bg-white shadow-sm"
                                    >
                                        {listing.photo && (
                                            <img
                                                src={listing.photo}
                                                alt={listing.name}
                                                className="aspect-square w-full object-cover"
                                            />
                                        )}
                                        <div className="space-y-1 p-4">
                                            <h3 className="font-semibold">
                                                {listing.name}
                                            </h3>
                                            <p className="text-sm text-neutral-600">
                                                Door {listing.owner}
                                            </p>
                                            <p className="font-medium text-[#2E7D32]">
                                                {Number(listing.price).toFixed(2)}{' '}
                                                Recy's
                                            </p>
                                        </div>
                                    </div>
                                ))}
                            </div>
                        )}
                    </section>
                </main>
            </div>
        </>
    );
}
