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
                        <>
                            <div className="flex items-center gap-5">
                                <h2
                                    id={`general-theme-${index}`}
                                    className="shrink-0 text-2xl font-semibold tracking-tight text-stone-900"
                                >
                                    {generalTheme.name}
                                </h2>
                                <div aria-hidden="true" className="h-px flex-1 bg-stone-200" />
                            </div>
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
                                        className="inline-flex items-center rounded-lg bg-emerald-800 px-4 py-2 text-sm font-semibold text-white transition hover:bg-emerald-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-700"

                                    >
                                        Résultats du grand thème
                                    </Link>

                                )}
                            <ul className="mt-4 grid gap-3 sm:grid-cols-2">
                                {generalTheme.questionnaires.map(
                                    (questionnaire) => (
                                        <li
                                            key={questionnaire.id}
                                            className="group rounded-2xl border border-stone-200 bg-white p-5 shadow-sm transition hover:border-emerald-300 hover:shadow-md"
                                        >
                                            <div className="flex items-start justify-between gap-4">
                                                <h3 className="text-lg font-semibold leading-snug text-stone-900">
                                                    {questionnaire.activeProposalCount > 0 && questionnaire.status ? (
                                                        <Link
                                                            className="rounded-sm decoration-emerald-700 decoration-2 underline-offset-4 hover:text-emerald-800 hover:underline focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-emerald-700"
                                                            href={show(questionnaire.id)}
                                                        >
                                                            {transversal && questionnaire.status === 'À faire' && 'Démarrer · '}
                                                            {transversal && questionnaire.status === 'En cours' && 'Continuer · '}
                                                            {questionnaire.name}
                                                        </Link>
                                                    ) : (
                                                        questionnaire.name
                                                    )}
                                                </h3>
                                                {questionnaire.status && questionnaire.activeProposalCount > 0 && (
                                                    <span
                                                        className={`shrink-0 rounded-full px-2.5 py-1 text-xs font-semibold ${questionnaire.status === 'Terminé'
                                                            ? 'bg-emerald-100 text-emerald-800'
                                                            : questionnaire.status === 'En cours'
                                                                ? 'bg-amber-100 text-amber-800'
                                                                : 'bg-stone-100 text-stone-700'
                                                            }`}
                                                    >
                                                        {questionnaire.status}
                                                    </span>
                                                )}
                                            </div>

                                            {questionnaire.activeProposalCount > 0 && questionnaire.status ? (
                                                <div className="mt-2 text-sm text-stone-600">
                                                    <p>
                                                        {questionnaire.rated ?? 0} / {questionnaire.activeProposalCount} réponses données
                                                    </p>
                                                    {questionnaire.rated !== null && (
                                                        <progress
                                                            className="mt-2 block h-2 w-full overflow-hidden rounded-full accent-emerald-700"
                                                            aria-label={`Progression · ${questionnaire.name}`}
                                                            value={questionnaire.rated}
                                                            max={questionnaire.activeProposalCount}
                                                        />
                                                    )}
                                                </div>
                                            ) : (
                                                <p className="mt-2 text-sm text-stone-600">
                                                    {currentRound === 2
                                                        ? 'Aucun des candidats présents au second tour ne possède de proposition dans ce questionnaire.'
                                                        : 'Aucune proposition à évaluer pour le moment.'}
                                                </p>
                                            )}

                                            {questionnaire.status === 'Terminé' && (
                                                <div className="mt-4 flex flex-wrap gap-3">
                                                    <Link
                                                        href={results(questionnaire.id)}
                                                        className="inline-flex items-center rounded-lg bg-emerald-800 px-4 py-2 text-sm font-semibold text-white transition hover:bg-emerald-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-700"
                                                    >
                                                        Voir les résultats
                                                    </Link>
                                                </div>
                                            )}
                                        </li>
                                    ),
                                )}
                            </ul>
                        </>
                    ))}
                </div>
            )}
        </>
    );
}
