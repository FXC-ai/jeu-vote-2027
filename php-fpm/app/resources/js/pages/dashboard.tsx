import ProfileRatings from '@/components/profile-ratings';
import type { ProfileRating } from '@/components/profile-ratings';
import { Head, Link, usePage } from '@inertiajs/react';
import { dashboard } from '@/routes';
import { global as globalResults } from '@/routes/results';
import { edit } from '@/routes/profile';
import { index as questionnaires } from '@/routes/questionnaires';
import type { Auth } from '@/types';

export default function Dashboard({ ratings }: { ratings: ProfileRating[] }) {
    const { auth } = usePage<{ auth: Auth }>().props;

    return (
        <section className="space-y-4 p-6">
            <Head title="Mon profil" />
            <h1 className="text-2xl font-semibold">
                {auth.user.login ?? 'Mon profil'}
            </h1>
            <p>Accès en lecture et écriture</p>
            <ul className="space-y-2">
                <li>
                    <Link href={globalResults()} className="underline">
                        Résultats globaux
                    </Link>
                </li>
                <li>
                    <Link href={edit()} className="underline">
                        Paramètres du profil
                    </Link>
                </li>
                <li>
                    <Link href={questionnaires()} className="underline">
                        Voir les questionnaires
                    </Link>
                </li>
            </ul>
            <ProfileRatings ratings={ratings} />
        </section>
    );
}

Dashboard.layout = {
    breadcrumbs: [
        {
            title: 'Mon profil',
            href: dashboard(),
        },
    ],
};
