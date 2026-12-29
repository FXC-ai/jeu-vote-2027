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
    transversal: boolean;
};
const percent = new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 1 });
const signed = new Intl.NumberFormat('fr-FR', { signDisplay: 'exceptZero' });

function getAffinityFeedback(affinityScore: number): {
    message: string;
    accentClassName: string;
    scoreClassName: string;
} {
    if (affinityScore < 10) {
        return {
            message: 'Vos notes sont presque aux antipodes. Votre némésis politique ? À vérifier en regardant les sujets qui vous séparent.',
            accentClassName: 'border-l-rose-800',
            scoreClassName: 'text-rose-800',
        };
    }

    if (affinityScore < 20) {
        return {
            message: 'Vos réponses sont très éloignées. C’est une belle occasion de comprendre ce qui guide l’autre profil.',
            accentClassName: 'border-l-rose-700',
            scoreClassName: 'text-rose-700',
        };
    }

    if (affinityScore < 30) {
        return {
            message: 'L’écart reste marqué. Regardez les propositions qui pèsent le plus dans cette distance.',
            accentClassName: 'border-l-amber-700',
            scoreClassName: 'text-amber-700',
        };
    }

    if (affinityScore < 40) {
        return {
            message: 'Vos notes divergent encore nettement. Le détail par thème peut révéler des points de rapprochement.',
            accentClassName: 'border-l-amber-600',
            scoreClassName: 'text-amber-700',
        };
    }

    if (affinityScore < 50) {
        return {
            message: 'Vous êtes au milieu de l’échelle. Certains sujets vous éloignent; d’autres peuvent vous rapprocher.',
            accentClassName: 'border-l-stone-500',
            scoreClassName: 'text-stone-700',
        };
    }

    if (affinityScore < 60) {
        return {
            message: 'Vos notes se rapprochent déjà. Il reste assez de différences pour nourrir une bonne discussion.',
            accentClassName: 'border-l-stone-500',
            scoreClassName: 'text-stone-700',
        };
    }

    if (affinityScore < 70) {
        return {
            message: 'Une proximité nette se dessine, avec quelques sujets qui vous distinguent encore.',
            accentClassName: 'border-l-emerald-700',
            scoreClassName: 'text-emerald-800',
        };
    }

    if (affinityScore < 80) {
        return {
            message: 'Vous partagez beaucoup de points de vue. Les nuances peuvent faire la différence.',
            accentClassName: 'border-l-emerald-700',
            scoreClassName: 'text-emerald-800',
        };
    }

    if (affinityScore < 90) {
        return {
            message: 'Vos profils se ressemblent beaucoup sur les sujets comparés. Les derniers désaccords méritent un coup d’œil.',
            accentClassName: 'border-l-emerald-800',
            scoreClassName: 'text-emerald-900',
        };
    }

    return {
        message: 'Sur ce périmètre, vos notes sont presque identiques — voire parfaitement alignées.',
        accentClassName: 'border-l-emerald-900',
        scoreClassName: 'text-emerald-950',
    };
}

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
    const affinityFeedback = getAffinityFeedback(comparison.affinity);
    const metrics = [
        {
            label: 'Concordance',
            value: comparison.concordance,
            description: 'Vos notes sont positives, négatives ou neutres toutes les deux.',
        },
        {
            label: 'Opposition',
            value: comparison.opposition,
            description: 'L’une de vos notes est positive, l’autre négative.',
        },
        {
            label: 'Neutralité divergente',
            value: comparison.divergentNeutrality,
            description: 'Une note est neutre, l’autre positive ou négative.',
        },
    ];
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
            <section
                className={`rounded-xl border border-stone-200 border-l-4 bg-white p-5 sm:p-6 ${affinityFeedback.accentClassName}`}
            >
                <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between sm:gap-8">
                    <div className="max-w-2xl">
                        <h2 className="text-sm font-semibold text-stone-700">
                            Score d’affinité
                        </h2>
                        <p className="mt-2 text-sm leading-6 text-stone-700 sm:text-base">
                            {affinityFeedback.message}
                        </p>
                    </div>
                    <p
                        className={`shrink-0 text-4xl font-bold tabular-nums ${affinityFeedback.scoreClassName}`}
                    >
                        {percent.format(comparison.affinity)} %
                    </p>
                </div>
            </section>
            <dl className="grid gap-3 sm:grid-cols-3">
                {metrics.map(({ label, value, description }) => (
                    <div
                        className="rounded-xl border border-stone-200 bg-white p-5"
                        key={label}
                    >
                        <dt className="text-sm font-semibold text-stone-700">
                            {label}
                        </dt>
                        <dd className="mt-2">
                            <p className="text-2xl font-bold tabular-nums text-stone-950">
                                {percent.format(value)} %
                            </p>
                            <p className="mt-1 text-sm leading-6 text-stone-600">
                                {description}
                            </p>
                        </dd>
                    </div>
                ))}
            </dl>
            {Object.entries(highlights).map(([title, highlightsForMetric]) => (
                <section key={title}>
                    <h2 className="text-xl font-bold">{title}</h2>
                    <ul className="mt-3 grid gap-3">
                        {highlightsForMetric.map((highlight, index) => {
                            const answer =
                                typeof highlight === 'number'
                                    ? comparison.answers?.find(
                                        (answer) => answer.id === highlight,
                                    )
                                    : highlight;
                            if (!answer) return null;
                            return (
                                <li
                                    key={index}
                                    className="rounded-xl border border-stone-200 bg-white px-4 py-4 sm:px-5"
                                >
                                    <p className="text-sm leading-6 text-stone-800 sm:text-base">
                                        {typeof highlight === 'number' ? (
                                            <a
                                                className="font-medium text-emerald-800 underline decoration-emerald-300 underline-offset-4 hover:text-emerald-950"
                                                href={`#answer-${highlight}`}
                                            >
                                                {answer.text}
                                            </a>
                                        ) : (
                                            answer.text
                                        )}
                                    </p>
                                    <p className="mt-2 text-sm text-stone-600">
                                        Écart :{' '}
                                        <span className="font-semibold tabular-nums text-stone-800">
                                            {answer.distance} sur 6
                                        </span>
                                    </p>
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
                href={back}
            >
                Mes résultats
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
            <ComparisonForm login={login} options={[option]} />
        </div>
    );
}
