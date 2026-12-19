import { Pie, PieChart, ResponsiveContainer, Tooltip } from "recharts";

export type CandidateResult = {
    id: number;
    name: string;
    average: number | null;
    total: number;
    positive: number;
    neutral: number;
    negative: number;
};

const affinityFormatter = new Intl.NumberFormat("fr-FR", {
    maximumFractionDigits: 1,
    signDisplay: "exceptZero",
});

const percentageFormatter = new Intl.NumberFormat("fr-FR", {
    style: "percent",
    maximumFractionDigits: 1,
});

export default function CandidateCharts({ candidate }: { candidate: CandidateResult }) {
    const affinityColor =
        candidate.average != null && candidate.average > 0 ? "#059669" : "#e11d48";

    const responseDistribution = [
        {
            name: "Accord",
            value: candidate.positive,
            fill: "#059669",
        },
        {
            name: "Neutre",
            value: candidate.neutral,
            fill: "#a8a29e",
        },
        {
            name: "Désaccord",
            value: candidate.negative,
            fill: "#e11d48",
        },
    ];

    return (
        <li className="min-w-0 rounded-xl border border-stone-200 bg-white p-4 sm:p-5">
            <h3 className="text-lg font-semibold break-words text-stone-900">{candidate.name}</h3>

            <div className="mt-4 grid min-w-0 gap-5 md:grid-cols-2">
                <figure className="flex min-w-0 flex-col items-center gap-3">
                    <figcaption className="text-center text-sm font-medium text-stone-800">
                        Affinité · −3 à +3
                    </figcaption>
                    {candidate.average === null ? (
                        <p className="text-sm text-stone-600">Aucune proposition évaluée</p>
                    ) : (
                        <>
                            <div
                                className="flex aspect-square w-48 max-w-full items-center justify-center rounded-full border text-5xl font-extrabold tabular-nums"
                                style={{
                                    color: affinityColor,
                                    backgroundColor: `${affinityColor}15`,
                                    borderColor: `${affinityColor}40`,
                                }}
                            >
                                {affinityFormatter.format(candidate.average)}
                            </div>
                            <p className="text-sm text-stone-600">
                                {candidate.total} proposition(s)
                            </p>
                        </>
                    )}
                </figure>

                <figure className="flex min-w-0 flex-col items-center gap-3">
                    <figcaption className="text-center text-sm font-medium text-stone-800">
                        Répartition des réponses
                    </figcaption>
                    {candidate.total === 0 ? (
                        <p className="text-sm text-stone-600">Aucune proposition évaluée</p>
                    ) : (
                        <>
                            <div
                                className="aspect-square w-48 max-w-full"
                                role="img"
                                aria-label={`Répartition des réponses de ${candidate.name}`}
                            >
                                <ResponsiveContainer width="100%" height="100%">
                                    <PieChart
                                        accessibilityLayer
                                        margin={{ top: 0, right: 0, bottom: 0, left: 0 }}
                                    >
                                        <Pie
                                            data={responseDistribution}
                                            dataKey="value"
                                            nameKey="name"
                                            outerRadius="100%"
                                            innerRadius="50%"
                                            isAnimationActive={false}
                                        />
                                        <Tooltip
                                            formatter={(value, name) => [
                                                `${percentageFormatter.format(
                                                    Number(value) / candidate.total,
                                                )} · ${value}/${candidate.total}`,
                                                String(name),
                                            ]}
                                        />
                                    </PieChart>
                                </ResponsiveContainer>
                            </div>
                            <ul className="grid w-full max-w-64 gap-2 text-sm text-stone-800">
                                {responseDistribution.map((response) => (
                                    <li
                                        key={response.name}
                                        className="flex flex-wrap items-center gap-x-2"
                                    >
                                        <span className="flex items-center gap-2 font-medium">
                                            <span
                                                aria-hidden="true"
                                                className="size-3 rounded-full"
                                                style={{ backgroundColor: response.fill }}
                                            />
                                            {response.name}
                                        </span>
                                        <span className="ml-auto whitespace-nowrap tabular-nums">
                                            {percentageFormatter.format(
                                                response.value / candidate.total,
                                            )}{" "}
                                            ({response.value})
                                        </span>
                                    </li>
                                ))}
                            </ul>
                        </>
                    )}
                </figure>
            </div>
        </li>
    );
}
