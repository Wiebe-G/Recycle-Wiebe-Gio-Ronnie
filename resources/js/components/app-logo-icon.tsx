import { Recycle } from 'lucide-react';
import type { LucideProps } from 'lucide-react';
import { cn } from '@/lib/utils';

export default function AppLogoIcon({ className, ...props }: LucideProps) {
    // Het lucide-icoon gebruikt lijnen, dus 'fill' moet uit staan.
    return <Recycle className={cn(className, 'fill-none')} {...props} />;
}
