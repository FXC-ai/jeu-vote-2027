import { Head, Link } from '@inertiajs/react';
import ComparisonForm, { aggregateOption } from '@/components/comparison-form';
import CandidateCharts, {
    type CandidateResult,
} from '@/components/candidate-charts';
import { dashboard } from '@/routes';
import { index } from '@/routes/questionnaires';

type Representation = { represented: number; total: number };

type Props = {
    generalThemeId: number | null;
    themeName: string | null;
    candidates: CandidateResult[];
    coverage: {
        locked: number;
        total: number;
        ratio: number | null;
        candidates: Representation;
        generalThemes: Representation;
    } | null;
    podiums: { name: string; names: string[] }[];
};

export default function AggregateResults({
    generalThemeId,
    themeName,
    coverage,
    candidates,
    podiums,
}: Props) {
    const title = themeName ? `Résultats · ${themeName}` : 'Résultats globaux';
    return (
        <>
            <Head title={title} />
            {themeName ? <Link
                className="text-emerald-800 underline"
                href={index()}
            >
                'Questionnaires par thème'
            </Link> : ""}
            <h1 className="mt-4 text-3xl font-bold">{title}</h1>
            <ComparisonForm
                options={[aggregateOption(generalThemeId, themeName)]}
            />
            {coverage && (
                <section className="mt-6 rounded-xl border border-stone-200 bg-white p-5">
                    <h2 className="text-xl font-bold text-stone-950">
                        Fiabilité des résultats globaux
                    </h2>
                    {coverage.ratio !== null ? (
                        <div className="mt-5 space-y-5">
                            <div>
                                <div className="mb-2 flex items-baseline justify-between gap-4 text-sm">
                                    <span className="font-medium text-stone-800">
                                        Propositions notées
                                    </span>
                                    <span className="shrink-0 tabular-nums text-stone-600">
                                        {coverage.locked} sur {coverage.total} ·{' '}
                                        {new Intl.NumberFormat('fr-FR', {
                                            style: 'percent',
                                            maximumFractionDigits: 1,
                                        }).format(coverage.ratio)}
                                    </span>
                                </div>
                                <progress
                                    className="block h-2 w-full accent-emerald-800"
                                    aria-label="Propositions notées"
                                    value={coverage.locked}
                                    max={Math.max(coverage.total, 1)}
                                />
                            </div>

                            <div>
                                <div className="mb-2 flex items-baseline justify-between gap-4 text-sm">
                                    <span className="font-medium text-stone-800">
                                        Candidats représentés
                                    </span>
                                    <span className="shrink-0 tabular-nums text-stone-600">
                                        {coverage.candidates.represented} sur {coverage.candidates.total}
                                    </span>
                                </div>
                                <progress
                                    className="block h-2 w-full accent-emerald-800"
                                    aria-label="Candidats représentés"
                                    value={coverage.candidates.represented}
                                    max={Math.max(coverage.candidates.total, 1)}
                                />
                            </div>

                            <div>
                                <div className="mb-2 flex items-baseline justify-between gap-4 text-sm">
                                    <span className="font-medium text-stone-800">
                                        Grands thèmes représentés
                                    </span>
                                    <span className="shrink-0 tabular-nums text-stone-600">
                                        {coverage.generalThemes.represented} sur {coverage.generalThemes.total}
                                    </span>
                                </div>
                                <progress
                                    className="block h-2 w-full accent-emerald-800"
                                    aria-label="Grands thèmes représentés"
                                    value={coverage.generalThemes.represented}
                                    max={Math.max(coverage.generalThemes.total, 1)}
                                />
                            </div>
                        </div>
                    ) : (
                        <p className="mt-2 text-sm text-stone-600">
                            Aucune proposition active.
                        </p>
                    )}
                    {coverage.total > 0 && coverage.locked === 0 && (
                        <p className="mt-4 text-sm text-stone-600">
                            Les premières affinités apparaîtront après la
                            validation d’un questionnaire.
                        </p>
                    )}
                </section>
            )}
            <section className="mt-8">
                <h2 className="mb-4 text-xl font-bold">
                    Résultats par candidat
                </h2>
                <ul className="grid gap-4">
                    {candidates.map((candidate) => (
                        <CandidateCharts
                            key={candidate.id}
                            candidate={candidate}
                        />
                    ))}
                </ul>
            </section>
            {podiums.length > 0 && (
                <section className="mt-8">
                    <h2 className="text-xl font-bold">
                        Podiums par{' '}
                        {themeName ? 'questionnaire' : 'grand thème'}
                    </h2>
                    <div className="mt-4 grid gap-4 sm:grid-cols-2">
                        {podiums.map(({ name, names }, index) => (
                            <div
                                key={index}
                                className="rounded-xl border border-stone-200 bg-white p-4"
                            >
                                <h3 className="font-semibold">{name}</h3>
                                {names.length ? (
                                    <ol className="list-inside list-decimal">
                                        {names.map((name, rank) => (
                                            <li key={rank}>{name}</li>
                                        ))}
                                    </ol>
                                ) : (
                                    <p>Aucune proposition verrouillée.</p>
                                )}
                            </div>
                        ))}
                    </div>
                </section>
            )}
        </>
    );
}
