import { Head, Link } from '@inertiajs/react';
import ComparisonForm from '@/components/comparison-form';
import CandidateCharts, {
    type CandidateResult,
} from '@/components/candidate-charts';
import { index } from '@/routes/questionnaires';
import { index as samples } from '@/routes/samples';

type Answer = {
    id: number;
    text: string;
    score: number;
    candidate: string;
    party: string;
    sourceTitle: string;
    sourceUrl: string;
};

type Props = {
    questionnaire: { id: number; name: string };
    transversal: boolean;
    answers: Answer[];
    candidates: CandidateResult[];
    podium: string[];
};

export default function QuestionnaireResults({
    questionnaire,
    transversal,
    answers,
    candidates,
    podium,
}: Props) {
    const alphabetizedCandidates = [...candidates].sort((first, second) =>
        first.name.localeCompare(second.name, 'fr'),
    );

    return (
        <>
            <Head title={`Résultats · ${questionnaire.name}`} />
            <Link
                href={transversal ? samples() : index()}
                className="text-emerald-800 underline"
            >
                Questionnaires
            </Link>
            <h1 className="mt-4 text-3xl font-bold">
                Résultats · {questionnaire.name}
            </h1>
            <ComparisonForm options={[{ ...questionnaire, transversal }]} />

            <section className="mt-8 rounded-xl border border-stone-200 bg-white p-6">
                <h2 className="text-xl font-semibold tracking-tight text-stone-900">
                    Vos deux plus fortes affinités
                </h2>

                {podium.length === 0 ? (
                    <p className="mt-4 text-stone-600">Aucune affinité calculable.</p>
                ) : (
                    <ol className="mt-5 grid gap-3 sm:grid-cols-2">
                        {podium.map((name, index) => (
                            <li
                                key={name}
                                className="flex items-center gap-4 rounded-lg bg-stone-50 px-4 py-4"
                            >
                                <span className="text-sm font-semibold tabular-nums text-emerald-800">
                                    0{index + 1}
                                </span>
                                <span className="text-lg font-medium text-stone-900">
                                    {name}
                                </span>
                            </li>
                        ))}
                    </ol>
                )}
            </section>

            <section
                className="mt-6"
                aria-labelledby="candidate-results-heading"
            >
                <h2 id="candidate-results-heading" className="sr-only">
                    Résultats par candidat
                </h2>
                <ul className="grid min-w-0 gap-4">
                    {alphabetizedCandidates.map((candidate) => (
                        <CandidateCharts
                            key={candidate.id}
                            candidate={candidate}
                        />
                    ))}
                </ul>
            </section>

            <section className="mt-8">
                <h2 className="text-xl font-bold">Détail des réponses</h2>
                <ul className="mt-4 grid gap-4">
                    {answers.map((answer) => (
                        <li
                            key={answer.id}
                            className="rounded-xl border border-stone-200 bg-white p-5"
                        >
                            <p className="font-semibold">
                                {answer.candidate} · {answer.party}
                            </p>
                            <p className="my-2 break-all">{answer.text}</p>
                            <p>Note attribuée · {answer.score}</p>
                            <a
                                className="text-emerald-800 underline"
                                href={answer.sourceUrl}
                            >
                                {answer.sourceTitle || 'Consulter la source'}
                            </a>
                        </li>
                    ))}
                </ul>
            </section>
        </>
    );
}
