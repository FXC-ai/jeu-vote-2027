import { Link, router, usePage } from '@inertiajs/react';
import { PropsWithChildren } from 'react';
import { about, dashboard, faq, home, login } from '@/routes';
import { update as changeRound } from '@/routes/round';
import { index as candidates } from '@/routes/candidates';
import { index as contact } from '@/routes/contact';
import { index as samples } from '@/routes/samples';
import { index as questionnaires } from '@/routes/questionnaires';
import { DropdownMenu, DropdownMenuTrigger, DropdownMenuContent, DropdownMenuItem } from '@/components/ui/dropdown-menu';
import { register } from '@/routes';
import { show as sharedProfile } from '@/routes/shared-profile';
import { edit } from '@/routes/profile';
import { edit as editAppearance } from '@/routes/appearance';
import { logout } from '@/routes';

export default function PublicLayout({ children }: PropsWithChildren) {
    const { name, launchYear, auth, currentRound, availableRound } = usePage().props;

    return (
        <div className="min-h-screen bg-stone-50 text-stone-950">
            <a
                href="#main-content"
                className="sr-only focus:not-sr-only focus:fixed focus:top-4 focus:left-4 focus:z-50 focus:rounded-md focus:bg-white focus:px-4 focus:py-3 focus:shadow-lg"
            >
                Aller au contenu principal
            </a>
            <header className={currentRound === 2 ? 'border-b border-sky-200 bg-sky-50' : 'border-b border-stone-200 bg-white'}>
                <div className="mx-auto flex max-w-6xl flex-col gap-4 px-4 py-5 sm:px-6 lg:flex-row lg:items-center lg:justify-between">


                    <Link
                        href={home()}
                        className="text-lg font-bold tracking-tight"
                    >
                        {name}
                    </Link>
                    <nav
                        aria-label="Navigation principale"
                        className="flex flex-wrap gap-x-5 gap-y-2 text-sm font-medium"
                    >

                        <Link
                            className="rounded-sm underline-offset-4 hover:underline focus-visible:outline-2 focus-visible:outline-offset-4"
                            href={home()}
                        >
                            Accueil
                        </Link>

                        <DropdownMenu>
                            <DropdownMenuTrigger>Profil</DropdownMenuTrigger>
                            <DropdownMenuContent align="start">
                                {!auth.user && <DropdownMenuItem><Link href={login()}>Se Connecter</Link></DropdownMenuItem>}
                                {!auth.user && <DropdownMenuItem><Link href={register()}>Créer un nouveau profil</Link></DropdownMenuItem>}
                                {!auth.user && <DropdownMenuItem><Link href={sharedProfile()}>Voir un profil en lecture seule</Link></DropdownMenuItem>}
                                {auth.user && <DropdownMenuItem><Link href={dashboard()}>Tableau de bord</Link></DropdownMenuItem>}
                                {auth.user && <DropdownMenuItem><Link href={edit()}>Paramètres</Link></DropdownMenuItem>}
                                {auth.user && <DropdownMenuItem><Link href={logout()}>Se déconnecter</Link></DropdownMenuItem>}
                            </DropdownMenuContent>
                        </DropdownMenu>

                        <DropdownMenu>
                            <DropdownMenuTrigger
                                className="rounded-sm underline-offset-4 hover:underline focus-visible:outline-2 focus-visible:outline-offset-4"
                            >
                                Questionnaires</DropdownMenuTrigger>
                            <DropdownMenuContent align="start">
                                <DropdownMenuItem><Link href={questionnaires()}>Par Thème</Link></DropdownMenuItem>
                                <DropdownMenuItem><Link href={samples()}>Transversaux</Link></DropdownMenuItem>
                            </DropdownMenuContent>
                        </DropdownMenu>

                        <Link
                            className="rounded-sm underline-offset-4 hover:underline focus-visible:outline-2 focus-visible:outline-offset-4"
                            href={candidates()}
                        >
                            Candidats
                        </Link>
                        <Link
                            className="rounded-sm underline-offset-4 hover:underline focus-visible:outline-2 focus-visible:outline-offset-4"
                            href={faq()}
                        >
                            FAQ
                        </Link>
                        <Link
                            className="rounded-sm underline-offset-4 hover:underline focus-visible:outline-2 focus-visible:outline-offset-4"
                            href={about()}
                        >
                            À propos
                        </Link>
                        <Link
                            className="rounded-sm underline-offset-4 hover:underline focus-visible:outline-2 focus-visible:outline-offset-4"
                            href={contact()}
                        >
                            Contact
                        </Link>

                    </nav>
                    <div role="group" aria-label="Tour de l’élection" className="flex w-fit shrink-0 rounded-lg border border-stone-300 bg-white p-1 text-sm font-medium">
                        {([1, 2] as const).map((round) => (
                            <button
                                key={round}
                                type="button"
                                aria-pressed={currentRound === round}
                                disabled={round > availableRound}
                                onClick={() => router.post(changeRound.url(), { round }, { preserveState: false })}
                                className="min-h-10 rounded-md px-3 hover:bg-stone-100 aria-pressed:bg-stone-900 aria-pressed:text-white disabled:text-stone-400"
                            >
                                {round === 1 ? 'Premier tour' : 'Second tour'}
                            </button>
                        ))}
                    </div>
                </div>
            </header>
            <main
                id="main-content"
                className="mx-auto w-full max-w-6xl px-4 py-10 sm:px-6 sm:py-14"
            >
                {children}
            </main>
            <footer className="border-t border-stone-200 bg-white">
                <div className="mx-auto flex max-w-6xl flex-col gap-1 px-4 py-6 text-sm text-stone-600 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                    <span>{name}</span>
                    <span>Mis en ligne en {launchYear}</span>
                </div>
            </footer>
        </div>
    );
}
