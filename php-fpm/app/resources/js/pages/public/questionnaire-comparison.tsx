import { Head, Link, router, usePage } from '@inertiajs/react';
import { useEffect } from 'react';
import CandidateCharts, {
    type CandidateResult,
} from '@/components/candidate-charts';
import ComparisonForm, {
    aggregateOption,
    type Questionnaire,
} from '@/components/comparison-form';
import { results } from '@/routes/questionnaires';
import {
    global as globalResults,
    theme as themeResults,
} from '@/routes/results';
import { results as sampleResults } from '@/routes/samples';
import { show } from '@/routes/shared-profile';

type Answer = {
    id: number;
    text: string;
    scores: [number, number];
    distance: number;
};
type Highlight = Pick<Answer, 'text' | 'distance'>;
type Comparison = {
    total: number;
    activeTotal: number;
    podiums?: [string[], string[]];
    affinity: number;
    concordance: number;
    opposition: number;
    divergentNeutrality: number;
    candidates: [CandidateResult, CandidateResult][];
    answers?: Answer[];
    agreements: number[] | Highlight[];
    disagreements: number[] | Highlight[];
};
type Props = {
    origin: string;
    login: string;
    comparison: Comparison | null;
    message: string | null;
    questionnaire: Questionnaire | null;
    generalTheme: Questionnaire | null;
    shared: boolean;
    transversal: boolean;
};
const percent = new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 1 });
const signed = new Intl.NumberFormat('fr-FR', { signDisplay: 'exceptZero' });

function AnswerScale({
    answer,
    profiles,
}: {
    answer: Answer;
    profiles: string[];
}) {
    return (
        <li
            id={`answer-${answer.id}`}
            className="scroll-mt-20 rounded-xl border border-stone-200 bg-white p-5"
        >
            <p className="font-medium">{answer.text}</p>
            <p className="mt-2 text-sm font-semibold text-blue-700">
                A · {profiles[0]} · {signed.format(answer.scores[0])}
            </p>
            <div
                aria-hidden="true"
                className="relative mx-3 my-6 flex justify-between border-t-2 border-stone-400"
            >
                {[-3, -2, -1, 0, 1, 2, 3].map((value) => (
                    <span key={value} className="w-0 pt-1 text-sm">
                        <span className="inline-block -translate-x-1/2 whitespace-nowrap">
                            {signed.format(value)}
                        </span>
                    </span>
                ))}
                {answer.scores.map((score, index) => (
                    <span
                        key={index}
                        style={{ left: `${((score + 3) * 100) / 6}%` }}
                        className={`absolute size-3 -translate-x-1/2 rounded-full ${index === 0 ? '-top-4 bg-blue-700' : 'top-6 bg-violet-700'}`}
                    />
                ))}
            </div>
            <p className="text-sm font-semibold text-violet-700">
                B · {profiles[1]} · {signed.format(answer.scores[1])}
            </p>
        </li>
    );
}

function Results({
    comparison,
    profiles,
}: {
    comparison: Comparison;
    profiles: string[];
}) {
    const candidates = [...comparison.candidates].sort(([first], [second]) =>
        first.name.localeCompare(second.name, 'fr'),
    );
    const metrics = {
        Affinité: comparison.affinity,
        Concordance: comparison.concordance,
        Opposition: comparison.opposition,
        'Neutralité divergente': comparison.divergentNeutrality,
    };
    const highlights = {
        'Plus forts accords': comparison.agreements,
        'Plus forts désaccords': comparison.disagreements,
    };
    const commonCoverage = (100 * comparison.total) / comparison.activeTotal;

    return (
        <div className="mt-6 grid min-w-0 gap-8">
            {!comparison.answers && !comparison.podiums && (
                <p className="rounded-xl bg-stone-100 p-4">
                    Couverture des réponses communes ·{' '}
                    {percent.format(commonCoverage)} %
                    <span className="block text-sm">
                        Les deux profils ont verrouillé leurs notes sur{' '}
                        {comparison.total} des {comparison.activeTotal}{' '}
                        propositions actives.
                    </span>
                </p>
            )}
            {comparison.podiums?.map((podium, profileIndex) => (
                <section key={profiles[profileIndex]}>
                    <h2 className="text-xl font-bold">
                        Podium {profileIndex === 0 ? 'A' : 'B'} ·{' '}
                        {profiles[profileIndex]}
                    </h2>
                    <ol className="mt-2 list-inside list-decimal">
                        {podium.map((name, rank) => (
                            <li key={rank}>{name}</li>
                        ))}
                    </ol>
                </section>
            ))}
            <dl className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                {Object.entries(metrics).map(([label, value]) => (
                    <div className="rounded-xl bg-emerald-50 p-4" key={label}>
                        <dt>{label}</dt>
                        <dd className="text-2xl font-bold text-emerald-900">
                            {percent.format(value)} %
                        </dd>
                    </div>
                ))}
            </dl>
            {Object.entries(highlights).map(([title, highlightsForMetric]) => (
                <section key={title}>
                    <h2 className="text-xl font-bold">{title}</h2>
                    <ul className="mt-3 grid gap-2">
                        {highlightsForMetric.map((highlight, index) => {
                            const answer =
                                typeof highlight === 'number'
                                    ? comparison.answers?.find(
                                          (answer) => answer.id === highlight,
                                      )
                                    : highlight;
                            if (!answer) return null;
                            return (
                                <li key={index}>
                                    {typeof highlight === 'number' ? (
                                        <a
                                            className="text-emerald-800 underline"
                                            href={`#answer-${highlight}`}
                                        >
                                            {answer.text}
                                        </a>
                                    ) : (
                                        answer.text
                                    )}{' '}
                                    · Écart de {answer.distance} sur 6
                                </li>
                            );
                        })}
                    </ul>
                </section>
            ))}
            <section className="min-w-0">
                <h2 className="text-xl font-bold">Affinités par candidat</h2>
                {candidates.map((pair) => (
                    <ul className="mt-5 grid min-w-0 gap-1" key={pair[0].id}>
                        <h3 className="text-xl font-bold">{pair[0].name}</h3>
                        {pair.map((candidate, index) => (
                            <CandidateCharts
                                key={index}
                                candidate={{
                                    ...candidate,
                                    name:
                                        (index === 0 ? 'A' : 'B') +
                                        ' · ' +
                                        profiles[index],
                                }}
                            />
                        ))}
                    </ul>
                ))}
            </section>
            {comparison.answers && (
                <section>
                    <h2 className="text-xl font-bold">
                        Détail des réponses ({comparison.answers.length})
                    </h2>
                    <ul className="mt-4 grid gap-4">
                        {comparison.answers.map((answer) => (
                            <AnswerScale
                                key={answer.id}
                                answer={answer}
                                profiles={profiles}
                            />
                        ))}
                    </ul>
                </section>
            )}
        </div>
    );
}

function comparisonScope(
    questionnaire: Questionnaire | null,
    generalTheme: Questionnaire | null,
    transversal: boolean,
) {
    if (questionnaire) {
        const backToResults = transversal ? sampleResults : results;
        return {
            back: backToResults(questionnaire.id),
            option: { ...questionnaire, transversal },
            title: `Comparaison · ${questionnaire.name}`,
        };
    }

    if (generalTheme) {
        return {
            back: themeResults(generalTheme.id),
            option: aggregateOption(generalTheme.id, generalTheme.name),
            title: `Comparaison · ${generalTheme.name}`,
        };
    }

    return {
        back: globalResults(),
        option: aggregateOption(null, null),
        title: 'Comparaison globale',
    };
}

export default function QuestionnaireComparison({
    origin,
    login,
    comparison,
    message,
    questionnaire,
    generalTheme,
    shared,
    transversal,
}: Props) {
    // Inertia omits flash data when restoring a page from history.
    const checked = usePage().flash.comparisonChecked === true;
    useEffect(() => {
        if (!checked) {
            router.reload();
        }
        const restore = (event: PageTransitionEvent) => {
            if (event.persisted) window.location.reload();
        };
        window.addEventListener('pageshow', restore);
        return () => window.removeEventListener('pageshow', restore);
    }, [checked]);

    if (!checked) return <p role="status">Vérification des accès…</p>;

    const { back, option, title } = comparisonScope(
        questionnaire,
        generalTheme,
        transversal,
    );
    return (
        <div className="min-w-0 wrap-anywhere">
            <Head title={title} />
            <Link
                className="text-emerald-800 underline"
                href={shared ? show() : back}
            >
                {shared ? 'Profil partagé' : 'Mes résultats'}
            </Link>
            <h1 className="my-4 text-3xl font-bold">{title}</h1>
            <p className="font-semibold text-blue-700">A · {origin}</p>
            {comparison && (
                <p className="font-semibold text-violet-700">B · {login}</p>
            )}
            {message && (
                <p className="mt-4" role="alert">
                    {message}
                </p>
            )}
            {comparison && (
                <Results comparison={comparison} profiles={[origin, login]} />
            )}
            <ComparisonForm shared={shared} login={login} options={[option]} />
        </div>
    );
}
