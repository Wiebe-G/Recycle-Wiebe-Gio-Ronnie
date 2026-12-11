import { Link } from '@inertiajs/react';
import { Recycle } from 'lucide-react';
import { home } from '@/routes';
import type { AuthLayoutProps } from '@/types';

export default function AuthSimpleLayout({
    children,
    title,
    description,
}: AuthLayoutProps) {
    return (
        // "light" keeps these pages white, even when the rest of the app is in dark mode.
        // The variables on <main> make buttons, checkboxes and focus rings use the homepage green.
        <div className="light flex min-h-svh flex-col bg-white text-neutral-900 [color-scheme:light]">
            <header className="border-b border-neutral-100">
                <nav className="mx-auto flex max-w-6xl items-center p-4">
                    <Link
                        href={home()}
                        className="flex items-center gap-2 text-xl font-bold text-[#2E7D32]"
                    >
                        <Recycle className="size-7" />
                        Recycle
                    </Link>
                </nav>
            </header>

            <main className="flex flex-1 items-center justify-center p-6 [--primary:#2E7D32] [--primary-foreground:#ffffff] [--ring:#2E7D32] md:p-10">
                <div className="w-full max-w-sm space-y-8">
                    <div className="space-y-2 text-center">
                        <h1 className="text-3xl font-bold">{title}</h1>
                        <p className="text-neutral-600">{description}</p>
                    </div>
                    {children}
                </div>
            </main>
        </div>
    );
}
