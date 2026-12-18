import {
    Bar,
    BarChart,
    CartesianGrid,
    ReferenceLine,
    ResponsiveContainer,
    Tooltip,
    XAxis,
    YAxis,
} from 'recharts';
export type CandidateResult = {
    id: number;
    name: string;
    average: number | null;
    total: number;
    positive: number;
    neutral: number;
    negative: number;
};

const affinityFormatter = new Intl.NumberFormat('fr-FR', {
    maximumFractionDigits: 1,
    signDisplay: 'exceptZero',
});

const percentageFormatter = new Intl.NumberFormat('fr-FR', {
    style: 'percent',
    maximumFractionDigits: 1,
});

export default function CandidateCharts({
    candidate,
}: {
    candidate: CandidateResult;
}) {
    const chartData = [
        {
            name: candidate.name,
            affinity: candidate.average,
            positive: candidate.total
                ? candidate.positive / candidate.total
                : 0,
            neutral: candidate.total ? candidate.neutral / candidate.total : 0,
            negative: candidate.total
                ? candidate.negative / candidate.total
                : 0,
        },
    ];

    const affinityColor =
        candidate.average === null || candidate.average === 0
            ? '#9ca3af'
            : candidate.average > 0
              ? '#059669'
              : '#e11d48';

    return (
        <li className="min-w-0 rounded-xl border border-stone-200 bg-white p-4 sm:p-5">
            <h3 className="text-lg font-semibold break-words text-stone-900">
                {candidate.name}
            </h3>

            <div className="mt-4 grid min-w-0 gap-5 md:grid-cols-2">
                <figure className="min-w-0">
                    <figcaption className="text-sm font-medium text-stone-800">
                        Affinité · −3 à +3
                    </figcaption>
                    <p className="mt-1 text-sm text-stone-600">
                        {candidate.average === null
                            ? 'Aucune proposition évaluée'
                            : `${affinityFormatter.format(candidate.average)} · ${candidate.total} proposition(s)`}
                    </p>
                    <div
                        className="mt-2 h-24 w-full min-w-0"
                        role="img"
                        aria-label={
                            candidate.average === null
                                ? `${candidate.name} : aucune proposition évaluée`
                                : `${candidate.name} : affinité ${affinityFormatter.format(candidate.average)} sur 3, basée sur ${candidate.total} propositions`
                        }
                    >
                        <ResponsiveContainer width="100%" height="100%">
                            <BarChart
                                data={chartData}
                                layout="vertical"
                                accessibilityLayer
                                margin={{
                                    top: 4,
                                    right: 8,
                                    bottom: 4,
                                    left: 8,
                                }}
                            >
                                <CartesianGrid
                                    strokeDasharray="3 3"
                                    horizontal={false}
                                />
                                <XAxis
                                    type="number"
                                    domain={[-3, 3]}
                                    ticks={[-3, 0, 3]}
                                    tickFormatter={(value) =>
                                        value > 0 ? `+${value}` : String(value)
                                    }
                                    tick={{ fontSize: 12 }}
                                />
                                <YAxis type="category" dataKey="name" hide />
                                <ReferenceLine x={0} stroke="#57534e" />
                                <Tooltip
                                    formatter={(value) => [
                                        candidate.average === null
                                            ? 'Aucune proposition évaluée'
                                            : affinityFormatter.format(
                                                  Number(value),
                                              ),
                                        'Affinité moyenne',
                                    ]}
                                />
                                <Bar
                                    dataKey="affinity"
                                    name="Affinité moyenne"
                                    fill={affinityColor}
                                    isAnimationActive={false}
                                    barSize={20}
                                />
                            </BarChart>
                        </ResponsiveContainer>
                    </div>
                </figure>

                <figure className="min-w-0">
                    <figcaption className="text-sm font-medium text-stone-800">
                        Répartition des réponses
                    </figcaption>
                    {candidate.total === 0 ? (
                        <p className="mt-1 text-sm text-stone-600">
                            Aucune proposition évaluée
                        </p>
                    ) : (
                        <>
                            <p className="mt-1 text-sm text-stone-600">
                                Accord{' '}
                                {percentageFormatter.format(
                                    chartData[0].positive,
                                )}{' '}
                                ({candidate.positive}) · Neutre{' '}
                                {percentageFormatter.format(
                                    chartData[0].neutral,
                                )}{' '}
                                ({candidate.neutral}) · Désaccord{' '}
                                {percentageFormatter.format(
                                    chartData[0].negative,
                                )}{' '}
                                ({candidate.negative})
                            </p>
                            <div
                                className="mt-2 h-24 w-full min-w-0"
                                role="img"
                                aria-label={`${candidate.name} : ${candidate.positive} accords, ${candidate.neutral} réponses neutres, ${candidate.negative} désaccords sur ${candidate.total} propositions`}
                            >
                                <ResponsiveContainer width="100%" height="100%">
                                    <BarChart
                                        data={chartData}
                                        layout="vertical"
                                        accessibilityLayer
                                        margin={{
                                            top: 4,
                                            right: 8,
                                            bottom: 4,
                                            left: 8,
                                        }}
                                    >
                                        <CartesianGrid
                                            strokeDasharray="3 3"
                                            horizontal={false}
                                        />
                                        <XAxis
                                            type="number"
                                            domain={[0, 1]}
                                            ticks={[0, 0.5, 1]}
                                            tickFormatter={(value) =>
                                                percentageFormatter.format(
                                                    value,
                                                )
                                            }
                                            tick={{ fontSize: 12 }}
                                        />
                                        <YAxis
                                            type="category"
                                            dataKey="name"
                                            hide
                                        />
                                        <Tooltip
                                            formatter={(value, name) => [
                                                `${percentageFormatter.format(Number(value))} · ${
                                                    name === 'Accord'
                                                        ? candidate.positive
                                                        : name === 'Neutre'
                                                          ? candidate.neutral
                                                          : candidate.negative
                                                }/${candidate.total}`,
                                                String(name),
                                            ]}
                                        />
                                        <Bar
                                            dataKey="positive"
                                            name="Accord"
                                            stackId="responses"
                                            fill="#059669"
                                            isAnimationActive={false}
                                        />
                                        <Bar
                                            dataKey="neutral"
                                            name="Neutre"
                                            stackId="responses"
                                            fill="#a8a29e"
                                            isAnimationActive={false}
                                        />
                                        <Bar
                                            dataKey="negative"
                                            name="Désaccord"
                                            stackId="responses"
                                            fill="#e11d48"
                                            isAnimationActive={false}
                                        />
                                    </BarChart>
                                </ResponsiveContainer>
                            </div>
                        </>
                    )}
                </figure>
            </div>
        </li>
    );
}
