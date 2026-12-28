import { useState } from "react";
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
import NavMenu from '@/components/nav-menu';
import { Button } from "@/components/ui/button";

export default function PublicLayout({ children }: PropsWithChildren) {
    const { name, launchYear, auth, currentRound, availableRound } = usePage().props;

    const [isNavOpen, setIsNavOpen] = useState(false); // initiate isNavOpen state with false
    const [isDropProfilOpen, setDropProfilOpen] = useState(false);
    const [isDropQuestionOpen, setDropQuestionOpen] = useState(false);

    return (
        <div className="min-h-screen bg-stone-50 text-stone-950">
            <a
                href="#main-content"
                className="sr-only focus:not-sr-only focus:fixed focus:top-4 focus:left-4 focus:z-50 focus:rounded-md focus:bg-white focus:px-4 focus:py-3 focus:shadow-lg"
            >
                Aller au contenu principal
            </a>
            <header className={currentRound === 2 ? 'border-b border-sky-200 bg-sky-50' : 'border-b border-stone-200 bg-white'}>
                <div className="mx-auto flex max-w-6xl flex gap-4 px-4 py-5 sm:px-6 lg:flex-row lg:items-center lg:justify-between">
                    <Link
                        href={home()}
                        className="flex text-lg font-bold tracking-tight"
                    >
                        {name}
                    </Link>

                    <Button
                        className="flex w-fit justify-right"
                        onClick={() => setIsNavOpen((prev) => !prev)}
                    >
                        Menu
                    </Button>
                </div>
                <div>
                    <nav
                        aria-label="Navigation principale"
                        // className="hidden flex-wrap gap-x-5 gap-y-2 text-sm font-medium lg:flex"
                        className={`${isNavOpen ? "" : "hidden"} border-b bg-white`}
                    >
                        <div className="mx-auto flex max-w-5xl items-center justify-between px-4 py-3">
                            <div id="menuPanel" className="w-full flex-col gap-2 md:flex md:w-auto md:flex-row md:items-center">
                                <div className="relative">
                                    <Link
                                        className="rounded-sm underline-offset-4 hover:underline focus-visible:outline-2 focus-visible:outline-offset-4"
                                        onClick={() => setIsNavOpen(false)}
                                        href={home()}
                                    >
                                        Accueil
                                    </Link>
                                </div>
                                <div className="relative">
                                    <Button onClick={() => setDropProfilOpen((prev) => !prev)} data-dd="dd1" className="flex w-full justify-between py-1">Profil ▾</Button>
                                    <ul id="dd1" className={` ${isDropProfilOpen ? "" : "hidden"} flex-col pl-4 md:absolute md:left-0 md:top-full md:w-44 md:border md:bg-white md:p-2 md:pl-2`}>
                                        <li>{!auth.user && <Link href={login()} onClick={() => setIsNavOpen(false)} >Se Connecter</Link>} </li>
                                        <li>{!auth.user && <Link href={register()} onClick={() => setIsNavOpen(false)}>Créer un nouveau profil</Link>}</li>
                                        <li>{!auth.user && <Link href={sharedProfile()} onClick={() => setIsNavOpen(false)}>Voir un profil en lecture seule</Link>}</li>
                                        <li>{auth.user && <Link href={dashboard()} onClick={() => setIsNavOpen(false)}>Tableau de bord</Link>}</li>
                                        <li>{auth.user && <Link href={edit()} onClick={() => setIsNavOpen(false)}>Paramètres</Link>}</li>
                                        <li>{auth.user && <Link href={logout()} onClick={() => setIsNavOpen(false)}>Se déconnecter</Link>}</li>
                                    </ul>
                                </div>
                                <div className="relative">
                                    <Button onClick={() => setDropQuestionOpen((prev) => !prev)} data-dd="dd1" className="flex w-full justify-between py-1">Questionnaires ▾</Button>
                                    <ul id="dd1" className={`${isDropQuestionOpen ? "" : "hidden"} flex-col pl-4 md:absolute md:left-0 md:top-full md:w-44 md:border md:bg-white md:p-2 md:pl-2`}>
                                        <li><Link href={questionnaires()} onClick={() => setIsNavOpen(false)}>Par thème</Link></li>
                                        <li><Link href={samples()} onClick={() => setIsNavOpen(false)}>Transversaux</Link></li>
                                    </ul>
                                </div>
                                <div className="relative">

                                    <Link
                                        className="rounded-sm underline-offset-4 hover:underline focus-visible:outline-2 focus-visible:outline-offset-4"
                                        onClick={() => setIsNavOpen(false)}
                                        href={candidates()}
                                    >
                                        Candidats
                                    </Link>
                                </div>
                                <div className="relative">

                                    <Link
                                        className="rounded-sm underline-offset-4 hover:underline focus-visible:outline-2 focus-visible:outline-offset-4"
                                        onClick={() => setIsNavOpen(false)}
                                        href={faq()}
                                    >
                                        FAQ
                                    </Link>
                                </div>
                                <Link
                                    className="rounded-sm underline-offset-4 hover:underline focus-visible:outline-2 focus-visible:outline-offset-4"
                                    onClick={() => setIsNavOpen(false)}
                                    href={about()}
                                >
                                    À propos
                                </Link>
                                <div className="relative">

                                    <Link
                                        className="rounded-sm underline-offset-4 hover:underline focus-visible:outline-2 focus-visible:outline-offset-4"
                                        onClick={() => setIsNavOpen(false)}
                                        href={contact()}
                                    >
                                        Contact
                                    </Link>
                                </div>
                                <div
                                    role="group"
                                    aria-label="Tour de l’élection"
                                    className="relative flex w-fit shrink-0 rounded-lg border border-stone-300 bg-white p-1 text-sm font-medium"
                                >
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
                            {/*                             <DropdownMenu>
                                <DropdownMenuTrigger>Profil</DropdownMenuTrigger>
                                <DropdownMenuContent align="start">
                                    {!auth.user && <DropdownMenuItem><Link href={login()}>Se Connecter</Link></DropdownMenuItem>}
                                    {!auth.user && <DropdownMenuItem><Link href={register()}>Créer un nouveau profil</Link></DropdownMenuItem>}
                                    {!auth.user && <DropdownMenuItem><Link href={sharedProfile()}>Voir un profil en lecture seule</Link></DropdownMenuItem>}
                                    {auth.user && <DropdownMenuItem><Link href={dashboard()}>Tableau de bord</Link></DropdownMenuItem>}
                                    {auth.user && <DropdownMenuItem><Link href={edit()}>Paramètres</Link></DropdownMenuItem>}
                                    {auth.user && <DropdownMenuItem><Link href={logout()}>Se déconnecter</Link></DropdownMenuItem>}
                                </DropdownMenuContent>
                            </DropdownMenu> */}

                            {/*                             <DropdownMenu>
                                <DropdownMenuTrigger
                                    className="rounded-sm underline-offset-4 hover:underline focus-visible:outline-2 focus-visible:outline-offset-4"
                                >
                                    Questionnaires</DropdownMenuTrigger>
                                <DropdownMenuContent align="start">
                                    <DropdownMenuItem><Link href={questionnaires()}>Par Thème</Link></DropdownMenuItem>
                                    <DropdownMenuItem><Link href={samples()}>Transversaux</Link></DropdownMenuItem>
                                </DropdownMenuContent>
                            </DropdownMenu> */}

                            {/*                             <Link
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
                            </Link> */}
                        </div>

                    </nav>

                </div>
            </header >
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
        </div >
    );
}
