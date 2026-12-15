import type { InertiaLinkProps } from '@inertiajs/react';
import { clsx } from 'clsx';
import type { ClassValue } from 'clsx';
import { twMerge } from 'tailwind-merge';

export function cn(...inputs: ClassValue[]) {
	return twMerge(clsx(inputs));
}

export function toUrl(url: NonNullable<InertiaLinkProps['href']>): string {
	return typeof url === 'string' ? url : url.url;
}

export function formatDate(date: string) {
	return new Date(date).toLocaleString('nl-NL', {
		dateStyle: 'short',
		timeStyle: 'short',
		timeZone: 'Europe/Amsterdam',
	});
}

// Prijs op de Nederlandse manier, bijvoorbeeld 1.250,50
export function formatPrice(price: number) {
	return Number(price).toLocaleString('nl-NL', {
		minimumFractionDigits: 2,
		maximumFractionDigits: 2,
	});
}

// Groene knop uit het ontwerp, ook in de donkere modus.
export const greenButton = 'bg-[#2E7D32] text-white hover:bg-[#256628]';
