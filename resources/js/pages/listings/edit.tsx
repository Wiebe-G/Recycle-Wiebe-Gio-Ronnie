import { Form, Head } from '@inertiajs/react';
import ListingController from '@/actions/App/Http/Controllers/ListingController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { greenButton } from '@/lib/utils';
import { index } from '@/routes/listings';

type Listing = {
	id: number;
	name: string;
	description: string;
	price: number;
	photo: string | null;
};

export default function EditListing({ listing }: { listing: Listing }) {
	return (
		<>
			<Head title="Artikel aanpassen" />

			<div className="max-w-xl space-y-6 p-4">
				<Heading
					title="Artikel aanpassen"
					description="Pas aan wat je wilt en klik op opslaan."
				/>

				<Form
					{...ListingController.update.form(listing.id)}
					encType="multipart/form-data"
					className="space-y-6"
				>
					{({ processing, errors }) => (
						<>
							<div className="grid gap-2">
								<Label htmlFor="name">Titel</Label>
								<Input
									id="name"
									name="name"
									defaultValue={listing.name}
									required
								/>
								<InputError message={errors.name} />
							</div>

							<div className="grid gap-2">
								<Label htmlFor="description">
									Omschrijving
								</Label>
								<textarea
									id="description"
									name="description"
									defaultValue={listing.description}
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
									defaultValue={listing.price}
									required
								/>
								<InputError message={errors.price} />
							</div>

							<div className="grid gap-2">
								{listing.photo && (
									<img
										src={listing.photo}
										alt={listing.name}
										className="size-32 rounded-lg border object-cover"
									/>
								)}
								<Label htmlFor="photo">
									Nieuwe foto (niet verplicht, jpg, png of
									webp, max 2 MB)
								</Label>
								<Input
									id="photo"
									name="photo"
									type="file"
									accept=".jpg,.jpeg,.png,.webp"
								/>
								<InputError message={errors.photo} />
							</div>

							<Button
								className={greenButton}
								disabled={processing}
							>
								Opslaan
							</Button>
						</>
					)}
				</Form>
			</div>
		</>
	);
}

EditListing.layout = {
	breadcrumbs: [{ title: 'Ruilplaats', href: index() }],
};
