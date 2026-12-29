import { Link, router, usePage } from '@inertiajs/react';
import { ChevronDown, Menu, X } from 'lucide-react';
import { useRef, useState, type PropsWithChildren } from 'react';
import { Button } from '@/components/ui/button';
import { about, faq, home, login, logout, register } from '@/routes';
import { index as candidates } from '@/routes/candidates';
import { index as contact } from '@/routes/contact';
import { edit } from '@/routes/profile';
import { index as questionnaires } from '@/routes/questionnaires';
import { update as changeRound } from '@/routes/round';
import { index as samples } from '@/routes/samples';
import { DropdownMenu, DropdownMenuTrigger, DropdownMenuContent, DropdownMenuItem } from '@radix-ui/react-dropdown-menu';
import { global as globalResults } from '@/routes/results';


export default function PublicLayout({ children }: PropsWithChildren) {
    const { name, launchYear, auth, currentRound, availableRound } = usePage().props;

    const menuButton = useRef<HTMLButtonElement>(null);
    const [isNavOpen, setIsNavOpen] = useState(false);
    const [openSection, setOpenSection] = useState<'profile' | 'questionnaires' | null>(null);
    const [openSectionLarge, setOpenSectionLarge] = useState<'profile' | 'questionnaires' | null>(null);

    function closeMenu() {
        setIsNavOpen(false);
        setOpenSection(null);
    }

    const menuSections = [
        {
            id: 'profile',
            label: 'Profil',
            links: auth.user
                ? [
                    { label: 'Tableau de bord', href: globalResults() },
                    { label: 'Paramètres', href: edit() },
                    { label: 'Se déconnecter', href: logout() },
                ]
                : [
                    { label: 'Se connecter', href: login() },
                    { label: 'Créer un nouveau profil', href: register() },
                ],
        },
        {
            id: 'questionnaires',
            label: 'Questionnaires',
            links: [
                { label: 'Par thème', href: questionnaires() },
                { label: 'Transversaux', href: samples() },
            ],
        },
    ] as const;

    const menuLinks = [
        { label: 'Candidats', href: candidates() },
        { label: 'FAQ', href: faq() },
        { label: 'À propos', href: about() },
        { label: 'Contact', href: contact() },
    ];

    const menuRow = 'flex min-h-12 w-full items-center justify-between rounded-lg px-3 text-left font-medium hover:bg-stone-100 focus-visible:outline-2 focus-visible:outline-sky-700';

    return (
        <div className="min-h-screen bg-stone-50 text-stone-950">
            <a
                href="#main-content"
                className="sr-only focus:not-sr-only focus:fixed focus:top-4 focus:left-4 focus:z-50 focus:rounded-md focus:bg-white focus:px-4 focus:py-3 focus:shadow-lg"
            >
                Aller au contenu principal
            </a>
            <header
                className={currentRound === 2 ? 'border-b border-sky-200 bg-sky-50' : 'border-b border-stone-200 bg-white'}
                onKeyDown={(event) => {
                    if (isNavOpen && event.key === 'Escape') {
                        closeMenu();
                        menuButton.current?.focus();
                    }
                }}
            >
                <div className="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-4 sm:px-6">
                    <Link href={home()} onClick={closeMenu} className="text-lg font-bold tracking-tight">
                        {name}
                    </Link>
                    <Button
                        ref={menuButton}
                        type="button"
                        aria-controls="mobile-navigation"
                        aria-expanded={isNavOpen}
                        className="md:hidden h-11 shrink-0"
                        onClick={() => (isNavOpen ? closeMenu() : setIsNavOpen(true))}
                    >
                        {isNavOpen ? <X aria-hidden="true" /> : <Menu aria-hidden="true" />}
                        {isNavOpen ? 'Fermer' : 'Menu'}
                    </Button>
                </div>



                <div>
                    <nav
                        id="mobile-navigation"
                        aria-label="Navigation principale"
                        // className="hidden flex-wrap gap-x-5 gap-y-2 text-sm font-medium lg:flex"
                        hidden={!isNavOpen}
                        className="border-t border-stone-200 bg-white"
                    >
                        <div className="mx-auto max-w-6xl px-4 py-3 sm:px-6">
                            <div className="flex flex-col">
                                <Link className={menuRow} onClick={closeMenu} href={home()}>
                                    Accueil
                                </Link>
                                {menuSections.map((section) => (
                                    <div key={section.id}>
                                        <button
                                            type="button"
                                            className={`${menuRow} group aria-expanded:bg-stone-100`}
                                            aria-expanded={openSection === section.id}
                                            aria-controls={`mobile-${section.id}`}
                                            onClick={() => setOpenSection(openSection === section.id ? null : section.id)}
                                        >
                                            {section.label}
                                            <ChevronDown
                                                aria-hidden="true"
                                                className="size-5 text-stone-600 group-aria-expanded:rotate-180 motion-safe:transition-transform"
                                            />
                                        </button>
                                        <ul
                                            id={`mobile-${section.id}`}
                                            hidden={openSection !== section.id}
                                            className="my-1 ml-3 border-l-2 border-stone-200 pl-2"
                                        >
                                            {section.links.map((link) => (
                                                <li key={link.label}>
                                                    <Link
                                                        className="flex min-h-11 w-full items-center rounded-md px-3 py-2 text-left text-sm text-stone-700 hover:bg-stone-100 focus-visible:outline-2 focus-visible:outline-sky-700"
                                                        href={link.href}
                                                        onClick={closeMenu}
                                                    >
                                                        {link.label}
                                                    </Link>
                                                </li>
                                            ))}
                                        </ul>
                                    </div>
                                ))}
                                {menuLinks.map((link) => (
                                    <Link key={link.label} className={menuRow} onClick={closeMenu} href={link.href}>
                                        {link.label}
                                    </Link>
                                ))}
                                <div
                                    role="group"
                                    aria-label="Tour de l’élection"
                                    className="mt-3 grid grid-cols-2 rounded-lg border border-stone-200 bg-stone-50 p-1 text-sm font-medium"
                                >
                                    {([1, 2] as const).map((round) => (
                                        <button
                                            key={round}
                                            type="button"
                                            aria-pressed={currentRound === round}
                                            disabled={round > availableRound}
                                            onClick={() => router.post(changeRound.url(), { round }, { preserveState: false })}
                                            className="min-h-11 rounded-md px-1 hover:bg-stone-100 aria-pressed:bg-stone-900 aria-pressed:text-white disabled:text-stone-400"
                                        >
                                            {round === 1 ? 'Premier tour' : 'Second tour'}
                                        </button>
                                    ))}
                                </div>
                            </div>

                        </div>

                    </nav>




                    <nav className="mx-auto hidden max-w-6xl items-center justify-center gap-1 border-t border-stone-100 px-4 text-sm font-medium sm:px-6 md:flex">
                        <Link
                            className="rounded-lg px-3 py-3 text-stone-700 transition-colors hover:bg-stone-100 hover:text-stone-950 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sky-700"
                            href={home()}
                        >
                            Accueil
                        </Link>
                        <DropdownMenu

                            open={openSectionLarge === 'profile'}
                            onOpenChange={(isOpen) =>
                                setOpenSectionLarge(isOpen ? 'profile' : null)
                            }
                        >
                            <DropdownMenuTrigger
                                className="rounded-lg px-3 py-3 text-stone-700 transition-colors hover:bg-stone-100 hover:text-stone-950 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sky-700 data-[state=open]:bg-stone-100 data-[state=open]:text-stone-950"
                            >
                                Profil
                            </DropdownMenuTrigger>
                            <DropdownMenuContent className={`${openSectionLarge != "profile" ? "hidden" : ""} z-50 min-w-56 rounded-xl border border-stone-200 bg-white p-1.5 text-stone-800 shadow-lg`} align="start">
                                {!auth.user && (
                                    <DropdownMenuItem asChild>
                                        <Link
                                            className="block rounded-lg px-3 py-3 text-base focus:bg-stone-100"
                                            onClick={() => setOpenSectionLarge(null)}
                                            href={login()}
                                        >
                                            Se connecter
                                        </Link>
                                    </DropdownMenuItem>
                                )}
                                {!auth.user && (
                                    <DropdownMenuItem asChild>
                                        <Link
                                            className="block rounded-lg px-3 py-3 text-base focus:bg-stone-100"
                                            onClick={() => setOpenSectionLarge(null)}
                                            href={register()}
                                        >
                                            Créer un nouveau profil
                                        </Link>
                                    </DropdownMenuItem>
                                )}
                                {auth.user && (
                                    <DropdownMenuItem asChild>
                                        <Link
                                            className="block rounded-lg px-3 py-3 text-base focus:bg-stone-100"
                                            onClick={() => setOpenSectionLarge(null)}
                                            href={globalResults()}
                                        >
                                            Tableau de bord
                                        </Link>
                                    </DropdownMenuItem>
                                )}
                                {auth.user && (
                                    <DropdownMenuItem asChild>
                                        <Link
                                            className="block rounded-lg px-3 py-3 text-base focus:bg-stone-100"
                                            onClick={() => setOpenSectionLarge(null)}
                                            href={edit()}
                                        >
                                            Paramètres
                                        </Link>
                                    </DropdownMenuItem>
                                )}
                                {auth.user && (
                                    <DropdownMenuItem asChild>
                                        <Link
                                            className="block rounded-lg px-3 py-3 text-base focus:bg-stone-100"
                                            onClick={() => setOpenSectionLarge(null)}
                                            href={logout()}
                                        >
                                            Se déconnecter
                                        </Link>
                                    </DropdownMenuItem>
                                )}
                            </DropdownMenuContent>
                        </DropdownMenu>
                        <DropdownMenu

                            open={openSectionLarge === 'questionnaires'}
                            onOpenChange={(isOpen) =>
                                setOpenSectionLarge(isOpen ? 'questionnaires' : null)
                            }
                        >
                            <DropdownMenuTrigger
                                className="rounded-lg px-3 py-3 text-stone-700 transition-colors hover:bg-stone-100 hover:text-stone-950 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sky-700"
                            >
                                Questionnaires</DropdownMenuTrigger>
                            <DropdownMenuContent className="z-50 min-w-48 rounded-xl border border-stone-200 bg-white p-1.5 text-stone-800 shadow-lg" align="start">
                                <DropdownMenuItem asChild>
                                    <Link
                                        className="block rounded-lg px-3 py-3 text-base focus:bg-stone-100"
                                        onClick={() => setOpenSectionLarge(null)}
                                        href={questionnaires()}
                                    >
                                        Par thème
                                    </Link>
                                </DropdownMenuItem>
                                <DropdownMenuItem asChild>
                                    <Link
                                        className="block rounded-lg px-3 py-3 text-base focus:bg-stone-100"
                                        onClick={() => setOpenSectionLarge(null)}
                                        href={samples()}
                                    >
                                        Transversaux
                                    </Link>
                                </DropdownMenuItem>
                            </DropdownMenuContent>
                        </DropdownMenu>
                        <Link
                            className="rounded-lg px-3 py-3 text-stone-700 transition-colors hover:bg-stone-100 hover:text-stone-950 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sky-700"
                            href={candidates()}
                        >
                            Candidats
                        </Link>
                        <Link
                            className="rounded-lg px-3 py-3 text-stone-700 transition-colors hover:bg-stone-100 hover:text-stone-950 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sky-700"
                            href={faq()}
                        >
                            FAQ
                        </Link>
                        <Link
                            className="rounded-lg px-3 py-3 text-stone-700 transition-colors hover:bg-stone-100 hover:text-stone-950 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sky-700"
                            href={about()}
                        >
                            À propos
                        </Link>
                        <Link
                            className="rounded-lg px-3 py-3 text-stone-700 transition-colors hover:bg-stone-100 hover:text-stone-950 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sky-700"
                            href={contact()}
                        >
                            Contact
                        </Link>
                        <DropdownMenu>
                            <DropdownMenuTrigger
                                className="ml-auto inline-flex min-h-10 shrink-0 items-center gap-2 rounded-lg border border-stone-300 bg-white px-3 text-sm font-medium text-stone-800 transition-colors hover:bg-stone-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sky-700"
                                aria-label={`Tour de l’élection : ${currentRound === 1 ? 'premier tour' : 'second tour'}`}
                            >
                                {currentRound === 1 ? 'Premier tour' : 'Second tour'}
                                <ChevronDown aria-hidden="true" className="size-4 text-stone-500" />
                            </DropdownMenuTrigger>
                            <DropdownMenuContent
                                className="z-50 min-w-44 rounded-lg border border-stone-200 bg-white p-1 text-stone-800 shadow-lg"
                                align="end"
                            >
                                {([1, 2] as const).map((round) => (
                                    <DropdownMenuItem
                                        key={round}
                                        disabled={round > availableRound}
                                        className="flex cursor-pointer items-center justify-between gap-4 rounded-md px-3 py-2.5 text-sm focus:bg-stone-100 data-[disabled]:cursor-not-allowed data-[disabled]:text-stone-400"
                                        onSelect={() => {
                                            if (round !== currentRound) {
                                                router.post(
                                                    changeRound.url(),
                                                    { round },
                                                    { preserveState: false },
                                                );
                                            }
                                        }}
                                    >
                                        <span>
                                            {round === 1 ? 'Premier tour' : 'Second tour'}
                                        </span>
                                        {currentRound === round && (
                                            <span className="text-xs text-stone-500">
                                                Actuel
                                            </span>
                                        )}
                                    </DropdownMenuItem>
                                ))}
                            </DropdownMenuContent>
                        </DropdownMenu>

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
