import Layout from '@/layouts/app-layout'
import { Head } from '@inertiajs/react'
import User from "@/types/Interfaces";

export default function Users(Users: User[]) {

	console.log(Users);

    return (
        <>
            <Head title="Gebruikers"/>

        </>
    )
}
