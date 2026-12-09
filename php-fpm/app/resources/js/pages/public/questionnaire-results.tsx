import { Head, Link } from '@inertiajs/react';
import {
    Bar,
    BarChart,
    CartesianGrid,
    Cell,
    ReferenceLine,
    ResponsiveContainer,
    Tooltip,
    XAxis,
    YAxis,
} from 'recharts';
import { index } from '@/routes/questionnaires';

type CandidateResult = {
    id: number;
    name: string;
    average: number | null;
    total: number;
    positive: number;
    neutral: number;
    negative: number;
};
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
    theme: { name: string };
    answers: Answer[];
    candidates: CandidateResult[];
    podium: string[];
};
const number = new Intl.NumberFormat('fr-FR', {
    maximumFractionDigits: 2,
    signDisplay: 'exceptZero',
});
const percent = new Intl.NumberFormat('fr-FR', {
    style: 'percent',
    maximumFractionDigits: 1,
});

export default function QuestionnaireResults({
    theme,
    answers,
    candidates,
    podium,
}: Props) {
    return (
        <>
            <Head title={`Résultats · ${theme.name}`} />
            <Link href={index()} className="text-emerald-800 underline">
                Questionnaires
            </Link>
            <h1 className="mt-4 text-3xl font-bold">
                Résultats · {theme.name}
            </h1>
            <section className="mt-8 rounded-xl bg-emerald-50 p-5">
                <h2 className="text-xl font-bold">
                    Vos deux plus fortes affinités
                </h2>
                <ol className="mt-3 list-inside list-decimal">
                    {podium.map((name) => (
                        <li key={name}>{name}</li>
                    ))}
                </ol>
            </section>
            <div className="mt-6 grid min-w-0 gap-5 lg:grid-cols-2">
                <figure className="min-w-0 rounded-xl border bg-white p-5">
                    <figcaption className="font-semibold">
                        Affinité moyenne par candidat · échelle de −3 à +3
                    </figcaption>
                    <p className="text-sm text-stone-600">
                        Nombre de propositions évaluées indiqué après chaque
                        candidat.
                    </p>
                    <div className="mt-4 h-80 w-full min-w-0">
                        <ResponsiveContainer width="100%" height="100%">
                            <BarChart
                                data={candidates}
                                layout="vertical"
                                accessibilityLayer
                                margin={{ left: 8, right: 12 }}
                            >
                                <CartesianGrid
                                    strokeDasharray="3 3"
                                    horizontal={false}
                                />
                                <XAxis type="number" domain={[-3, 3]} />
                                <YAxis
                                    type="category"
                                    dataKey="name"
                                    width={110}
                                    tick={{ fontSize: 12 }}
                                />
                                <ReferenceLine x={0} stroke="#78716c" />
                                <Tooltip
                                    formatter={(value, _name, item) => [
                                        value == null
                                            ? 'Aucune proposition évaluée'
                                            : `${number.format(Number(value))} · ${item.payload.total} proposition(s)`,
                                        'Affinité',
                                    ]}
                                />
                                <Bar
                                    dataKey="average"
                                    name="Affinité moyenne"
                                    isAnimationActive={false}
                                >
                                    {candidates.map((row) => (
                                        <Cell
                                            key={row.id}
                                            fill={
                                                (row.average ?? 0) < 0
                                                    ? '#e11d48'
                                                    : '#059669'
                                            }
                                        />
                                    ))}
                                </Bar>
                            </BarChart>
                        </ResponsiveContainer>
                    </div>
                    <ul className="sr-only">
                        {candidates.map((row) => (
                            <li key={row.id}>
                                {row.name} :{' '}
                                {row.average === null
                                    ? 'aucune proposition évaluée'
                                    : `${number.format(row.average)} sur ${row.total}`}
                            </li>
                        ))}
                    </ul>
                </figure>
                <figure className="min-w-0 rounded-xl border bg-white p-5">
                    <figcaption className="font-semibold">
                        Répartition des réponses par candidat
                    </figcaption>
                    <p className="text-sm text-stone-600">
                        La barre montre les proportions. Les effectifs restent
                        indiqués dans le tableau.
                    </p>
                    <div className="mt-4 h-80 w-full min-w-0">
                        <ResponsiveContainer width="100%" height="100%">
                            <BarChart
                                data={candidates.map((row) => ({
                                    ...row,
                                    positiveShare: row.total
                                        ? row.positive / row.total
                                        : 0,
                                    neutralShare: row.total
                                        ? row.neutral / row.total
                                        : 0,
                                    negativeShare: row.total
                                        ? row.negative / row.total
                                        : 0,
                                }))}
                                layout="vertical"
                                accessibilityLayer
                                margin={{ left: 8, right: 12 }}
                            >
                                <CartesianGrid
                                    strokeDasharray="3 3"
                                    horizontal={false}
                                />
                                <XAxis
                                    type="number"
                                    domain={[0, 1]}
                                    tickFormatter={(value) =>
                                        percent.format(value)
                                    }
                                />
                                <YAxis
                                    type="category"
                                    dataKey="name"
                                    width={110}
                                    tick={{ fontSize: 12 }}
                                />
                                <Tooltip
                                    formatter={(value, name) => [
                                        `${percent.format(Number(value))}`,
                                        String(name),
                                    ]}
                                />
                                <Bar
                                    dataKey="positiveShare"
                                    name="Accord"
                                    stackId="a"
                                    fill="#059669"
                                    isAnimationActive={false}
                                />
                                <Bar
                                    dataKey="neutralShare"
                                    name="Neutre / indécis"
                                    stackId="a"
                                    fill="#a8a29e"
                                    isAnimationActive={false}
                                />
                                <Bar
                                    dataKey="negativeShare"
                                    name="Désaccord"
                                    stackId="a"
                                    fill="#e11d48"
                                    isAnimationActive={false}
                                />
                            </BarChart>
                        </ResponsiveContainer>
                    </div>
                    <table className="w-full text-left text-sm">
                        <caption className="sr-only">
                            Effectifs favorables, neutres et défavorables par
                            candidat
                        </caption>
                        <thead>
                            <tr>
                                <th>Candidat</th>
                                <th>Accord</th>
                                <th>Neutre</th>
                                <th>Désaccord</th>
                            </tr>
                        </thead>
                        <tbody>
                            {candidates.map((row) => (
                                <tr key={row.id}>
                                    <th scope="row">{row.name}</th>
                                    <td>{row.positive}</td>
                                    <td>{row.neutral}</td>
                                    <td>{row.negative}</td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </figure>
            </div>
            <section className="mt-8">
                <h2 className="text-xl font-bold">Détail des réponses</h2>
                <ul className="mt-4 grid gap-4">
                    {answers.map((answer) => (
                        <li
                            key={answer.id}
                            className="rounded-xl border bg-white p-5"
                        >
                            <p className="font-semibold">
                                {answer.candidate} · {answer.party}
                            </p>
                            <p className="my-2">{answer.text}</p>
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
