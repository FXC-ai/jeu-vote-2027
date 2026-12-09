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
    LabelList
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
const affinityFormater = new Intl.NumberFormat('fr-FR', {
    maximumFractionDigits: 1,
    signDisplay: 'exceptZero',
});
const percent = new Intl.NumberFormat('fr-FR', {
    style: 'percent',
    maximumFractionDigits: 1,
});
const CustomCategoryLabel = (props: any) => {
    const { x, y, value } = props;
    return (
        <text
            x={x}
            y={y - 8}
            fill="#374151"
            fontSize={18}
            fontWeight={500}
            textAnchor="middle"
        >
            {value}
        </text>
    );
};

const CustomCategoryLabelBH = (props: any) => {
    const { x, y, value } = props;
    return (
        <text
            x={x}
            y={y - 8}
            fill="#374151"
            fontSize={18}
            fontWeight={500}
            textAnchor="start"
        >
            {value}
        </text>
    );
};

export default function QuestionnaireResults({
    theme,
    answers,
    candidates,
    podium,
}: Props) {
    console.log("candidates", candidates)

    const chartCandidates = candidates.map(
        (candidate) => (
            {
                id: candidate.id,
                name: candidate.name,
                fill: candidate.average === null || candidate.average === 0
                    ? '#9ca3af'
                    : candidate.average > 0
                        ? '#059669'
                        : '#e11d48',
                average:
                    candidate.average === 0 || candidate.average === undefined
                        ? 0.01
                        : candidate.average,
                total: candidate.total,
            }
        )
    )
    console.log("chartCandidates", chartCandidates)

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
                                data={chartCandidates}
                                layout="vertical"
                                accessibilityLayer
                                margin={{ left: 8, right: 8 }}
                                barCategoryGap="25%"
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
                                    hide
                                />
                                <ReferenceLine x={0} stroke="#78716c" />
                                <Tooltip
                                    formatter={(value, _name, item) => [
                                        value == null
                                            ? 'Aucune proposition évaluée'
                                            : `${affinityFormater.format(Number(value))} · ${item.payload.total} proposition(s)`,
                                        'Affinité',
                                    ]}
                                />
                                <Bar
                                    dataKey="average"
                                    name="Affinité moyenne"
                                    isAnimationActive={true}
                                >
                                    <LabelList dataKey="name" content={<CustomCategoryLabel />} />
                                </Bar>
                            </BarChart>
                        </ResponsiveContainer>
                    </div>
                    <ul className="sr-only">
                        {chartCandidates.map((row) => (
                            <li key={row.id}>
                                {row.name} :{' '}
                                {row.average === null
                                    ? 'aucune proposition évaluée'
                                    : `${affinityFormater.format(row.average)} sur ${row.total}`}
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
                                margin={{ left: 8, right: 8 }}
                                barCategoryGap="25%"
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
                                    hide
                                />
                                <Tooltip
                                    formatter={(valueCorrespondantALaDatakeyDeLaBareSurvolleeDansData, nameDeLaBarSurvollee, item) => {
                                        const candidate = item.payload
                                        let nb_answers = 0
                                        if (nameDeLaBarSurvollee == "Accord") {
                                            nb_answers = candidate.positive
                                        }
                                        else if (nameDeLaBarSurvollee == "Neutre") {
                                            nb_answers = candidate.neutral
                                        }
                                        else if (nameDeLaBarSurvollee == "Désaccord") {
                                            nb_answers = candidate.negative
                                        }
                                        return [
                                            `${nb_answers}/${candidate.total} ${percent.format(Number(valueCorrespondantALaDatakeyDeLaBareSurvolleeDansData))}`,
                                            String(nameDeLaBarSurvollee),
                                        ]
                                    }}
                                />
                                <Bar
                                    dataKey="positiveShare"
                                    name="Accord"
                                    stackId="a"
                                    fill="#059669"
                                    isAnimationActive={false}
                                >
                                    <LabelList dataKey="name" content={<CustomCategoryLabelBH />} />
                                </Bar>
                                <Bar
                                    dataKey="neutralShare"
                                    name="Neutre"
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
