import { Form, Head } from '@inertiajs/react';
import ListingController from '@/actions/App/Http/Controllers/ListingController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { create } from '@/routes/listings';

export default function CreateListing() {
    return (
        <>
            <Head title="Artikel aanbieden" />

            <div className="max-w-xl space-y-6 p-4">
                <Heading
                    title="Artikel aanbieden"
                    description="Vul alle velden in. Let op: zet geen personen op de foto."
                />

                <Form
                    {...ListingController.store.form()}
                    encType="multipart/form-data"
                    className="space-y-6"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="name">Titel</Label>
                                <Input id="name" name="name" required />
                                <InputError message={errors.name} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="description">Omschrijving</Label>
                                <textarea
                                    id="description"
                                    name="description"
                                    required
                                    rows={4}
                                    className="rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs"
                                />
                                <InputError message={errors.description} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="price">Prijs (Recy's)</Label>
                                <Input
                                    id="price"
                                    name="price"
                                    type="number"
                                    step="0.01"
                                    min="0.01"
                                    required
                                />
                                <InputError message={errors.price} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="photo">Foto (jpg, png of webp, max 2 MB)</Label>
                                <Input
                                    id="photo"
                                    name="photo"
                                    type="file"
                                    accept=".jpg,.jpeg,.png,.webp"
                                    required
                                />
                                <InputError message={errors.photo} />
                            </div>

                            <Button disabled={processing}>Artikel plaatsen</Button>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

CreateListing.layout = {
    breadcrumbs: [{ title: 'Artikel aanbieden', href: create() }],
};
