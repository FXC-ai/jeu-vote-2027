import { Head, Link } from '@inertiajs/react';
import CandidateCharts, {
    type CandidateResult,
} from '@/components/candidate-charts';
import { dashboard } from '@/routes';
import { index } from '@/routes/questionnaires';

type Props = {
    themeName: string | null;
    candidates: CandidateResult[];
    coverage: { locked: number; total: number; ratio: number | null } | null;
    podiums: { name: string; names: string[] }[];
};

export default function AggregateResults({
    themeName,
    coverage,
    candidates,
    podiums,
}: Props) {
    const title = themeName ? `Résultats · ${themeName}` : 'Résultats globaux';
    return (
        <>
            <Head title={title} />
            <Link
                className="text-emerald-800 underline"
                href={themeName ? index() : dashboard()}
            >
                {themeName ? 'Questionnaires par thème' : 'Mon profil'}
            </Link>
            <h1 className="mt-4 text-3xl font-bold">{title}</h1>
            {coverage && (
                <section className="mt-6 rounded-xl bg-emerald-50 p-5">
                    <h2 className="text-xl font-bold">
                        Fiabilité des résultats globaux
                    </h2>
                    {coverage.ratio !== null ? (
                        <p>
                            Part des propositions actives évaluées
                            définitivement ·{' '}
                            {new Intl.NumberFormat('fr-FR', {
                                style: 'percent',
                                maximumFractionDigits: 1,
                            }).format(coverage.ratio)}{' '}
                            ({coverage.locked} notes verrouillées sur{' '}
                            {coverage.total} propositions actives). Ce taux
                            mesure la couverture du catalogue. Certains thèmes
                            ou candidats peuvent être sous-représentés.
                        </p>
                    ) : (
                        <p>Aucune proposition active.</p>
                    )}
                    {coverage.total > 0 && coverage.locked === 0 && (
                        <p>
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
