import { Head, Link, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { toast } from 'sonner';
import { index, rate, validate } from '@/routes/questionnaires';

type Proposal = {
    id: number;
    text: string;
    score: number | null;
    locked: boolean;
};
type Theme = { id: number; name: string };

export default function Evaluation({
    theme,
    proposals,
}: {
    theme: Theme;
    proposals: Proposal[];
}) {
    const [saving, setSaving] = useState(false);
    const { errors } = usePage().props;
    const rated = proposals.filter(
        (proposal) => proposal.score !== null,
    ).length;
    const finished =
        proposals.length > 0 && proposals.every((proposal) => proposal.locked);
    const options = {
        preserveScroll: true,
        onStart: () => setSaving(true),
        onFinish: () => setSaving(false),
    };

    return (
        <section className="mx-auto max-w-3xl space-y-6">
            <Head title={theme.name} />
            <Link href={index()} className="text-emerald-800 underline">
                Tous les questionnaires
            </Link>
            <h1 className="text-3xl font-bold">{theme.name}</h1>
            <p aria-live="polite">
                {finished
                    ? 'Questionnaire terminé'
                    : `${rated} / ${proposals.length} propositions notées`}
            </p>
            {proposals.map((proposal) => (
                <fieldset
                    key={proposal.id}
                    className="rounded-xl border border-stone-200 bg-white p-5"
                    disabled={saving || proposal.locked}
                >
                    <legend className="px-1 font-medium">
                        {errors.questionnaire && proposal.score === null && (
                            <strong aria-label="Note manquante">! </strong>
                        )}
                        {proposal.text}
                    </legend>
                    <div className="flex flex-wrap gap-2">
                        {[-3, -2, -1, 0, 1, 2, 3].map((score) => (
                            <button
                                key={score}
                                type="button"
                                aria-pressed={proposal.score === score}
                                className="min-w-10 rounded-lg border px-2 py-2 aria-pressed:bg-emerald-800 aria-pressed:text-white"
                                onClick={() =>
                                    router.put(
                                        rate([theme.id, proposal.id]).url,
                                        { score },
                                        {
                                            ...options,
                                            onSuccess: () => {
                                                toast.success(
                                                    'Note enregistrée',
                                                );
                                            },
                                            onNetworkError: () => {
                                                toast.error(
                                                    'Échec de la sauvegarde. Sélectionnez à nouveau votre note.',
                                                );
                                            },
                                        },
                                    )
                                }
                            >
                                {score > 0 ? '+' : ''}
                                {score}
                            </button>
                        ))}
                    </div>
                    {proposal.locked && (
                        <p className="mt-2 text-sm">Note verrouillée</p>
                    )}
                </fieldset>
            ))}
            {(errors.score || errors.questionnaire) && (
                <p role="alert">{errors.score || errors.questionnaire}</p>
            )}
            {proposals.length === 0 ? (
                <p>Aucune proposition active.</p>
            ) : (
                !finished && (
                    <>
                        <p>
                            La validation rend vos notes définitives dans tous
                            les questionnaires contenant ces propositions.
                        </p>
                        <button
                            type="button"
                            disabled={saving}
                            className="rounded-lg bg-emerald-800 px-4 py-2 text-white disabled:opacity-50"
                            onClick={() =>
                                router.post(validate(theme.id).url, {}, options)
                            }
                        >
                            Valider le questionnaire
                        </button>
                    </>
                )
            )}
        </section>
    );
}
