import { Head, Link, usePage } from '@inertiajs/react';

import * as themes from '@/routes/questionnaires';
import { theme as themeResults } from '@/routes/results';
import * as samples from '@/routes/samples';

type GeneralTheme = {
    id?: number;
    name: string;
    questionnaires: {
        id: number;
        name: string;
        activeProposalCount: number;
        rated: number | null;
        status: string | null;
    }[];
};

function Progress({ questionnaires }: Pick<GeneralTheme, 'questionnaires'>) {
    const active = questionnaires.filter((q) => q.activeProposalCount > 0);
    if (!questionnaires.some((q) => q.status !== null)) return null;
    return (
        <p className="text-sm text-stone-600">
            {active.filter((q) => q.status === 'Terminé').length} /{' '}
            {active.length} questionnaires validés
        </p>
    );
}

export default function Questionnaires({
    generalThemes,
    transversal,
}: {
    generalThemes: GeneralTheme[];
    transversal: boolean;
}) {
    const { show, results } = transversal ? samples : themes;
    const { flash, currentRound } = usePage<{ flash: { status: string | null } }>().props;
    return (
        <>
            <Head title="Questionnaires" />
            <header className="max-w-3xl">
                <p className="text-sm font-semibold tracking-wider text-emerald-800 uppercase">
                    Explorer les sujets
                </p>
                <h1 className="mt-2 text-3xl font-bold tracking-tight sm:text-4xl">
                    {transversal
                        ? 'Questionnaires transversaux'
                        : 'Questionnaires par thème'}
                </h1>
                <p className="mt-4 text-lg leading-8 text-stone-600">
                    {transversal
                        ? 'Chaque échantillon rassemble des propositions de plusieurs thèmes et est identique pour tous.'
                        : 'Chaque questionnaire rassemble les propositions actives d’un thème.'}
                </p>
                <Progress
                    questionnaires={generalThemes.flatMap(
                        (group) => group.questionnaires,
                    )}
                />
                {flash.status && <p role="status">{flash.status}</p>}
            </header>
            {generalThemes.length === 0 ? (
                <p className="mt-8 rounded-2xl border border-dashed border-stone-300 bg-white p-6 text-stone-600">
                    Les questionnaires seront disponibles quand les propositions
                    du catalogue auront été ajoutées.
                </p>
            ) : (
                <div className="mt-8 space-y-4">
                    {generalThemes.map((generalTheme, index) => (
                        <section
                            key={generalTheme.name}
                            aria-labelledby={`general-theme-${index}`}
                            className="rounded-2xl border border-stone-200 bg-white p-6"
                        >
                            <h2
                                id={`general-theme-${index}`}
                                className="text-xl font-bold"
                            >
                                {generalTheme.name}
                            </h2>
                            {!transversal && (
                                <Progress
                                    questionnaires={generalTheme.questionnaires}
                                />
                            )}
                            {generalTheme.id !== undefined &&
                                generalTheme.questionnaires.some(
                                    (q) => q.status === 'Terminé',
                                ) &&
                                generalTheme.questionnaires.every(
                                    (q) =>
                                        q.activeProposalCount === 0 ||
                                        q.status === 'Terminé',
                                ) && (
                                    <Link
                                        href={themeResults(generalTheme.id)}
                                        className="text-emerald-800 underline"
                                    >
                                        Résultats du grand thème
                                    </Link>
                                )}
                            <ul className="mt-4 grid gap-3 sm:grid-cols-2">
                                {generalTheme.questionnaires.map(
                                    (questionnaire) => (
                                        <li
                                            key={questionnaire.id}
                                            className="flex flex-wrap items-center justify-between gap-4 rounded-xl bg-stone-50 px-4 py-3"
                                        >
                                            <span className="font-medium">
                                                {questionnaire.status &&
                                                questionnaire.activeProposalCount >
                                                    0 ? (
                                                    <Link
                                                        className="text-emerald-800 underline"
                                                        href={show(
                                                            questionnaire.id,
                                                        )}
                                                    >
                                                        {transversal &&
                                                            questionnaire.status ===
                                                                'À faire' &&
                                                            'Démarrer · '}
                                                        {transversal &&
                                                            questionnaire.status ===
                                                                'En cours' &&
                                                            'Continuer · '}
                                                        {questionnaire.name}
                                                    </Link>
                                                ) : (
                                                    questionnaire.name
                                                )}
                                                {currentRound === 2 && questionnaire.activeProposalCount === 0 && (
                                                    <span className="mt-1 block text-sm font-normal text-stone-600">
                                                        Aucun des candidats présents au second tour ne possède de proposition dans ce questionnaire.
                                                    </span>
                                                )}
                                            </span>
                                            {questionnaire.status ===
                                                'Terminé' && (
                                                <div className="flex flex-wrap gap-3 text-emerald-800 underline">
                                                    <Link
                                                        href={results(
                                                            questionnaire.id,
                                                        )}
                                                    >
                                                        Résultats
                                                    </Link>
                                                    <Link
                                                        href={
                                                            results.url(
                                                                questionnaire.id,
                                                            ) + '#compare'
                                                        }
                                                    >
                                                        Comparer
                                                    </Link>
                                                </div>
                                            )}
                                            <span className="shrink-0 text-sm text-stone-600">
                                                {questionnaire.status && (
                                                    <>
                                                        {questionnaire.status} ·{' '}
                                                        {questionnaire.rated}{' '}
                                                        /{' '}
                                                    </>
                                                )}
                                                {
                                                    questionnaire.activeProposalCount
                                                }{' '}
                                                propositions
                                                {transversal &&
                                                    questionnaire.rated !==
                                                        null &&
                                                    questionnaire.activeProposalCount >
                                                        0 && (
                                                        <progress
                                                            className="block w-full"
                                                            aria-label={`Progression · ${questionnaire.name}`}
                                                            value={
                                                                questionnaire.rated
                                                            }
                                                            max={
                                                                questionnaire.activeProposalCount
                                                            }
                                                        />
                                                    )}
                                            </span>
                                        </li>
                                    ),
                                )}
                            </ul>
                        </section>
                    ))}
                </div>
            )}
        </>
    );
}
