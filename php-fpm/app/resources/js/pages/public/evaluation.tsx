import { Head, Link, router, usePage } from '@inertiajs/react';
import { useEffect, useEffectEvent, useState } from 'react';
import { toast } from 'sonner';
import * as themes from '@/routes/questionnaires';
import * as samples from '@/routes/samples';

type Proposal = {
    id: number;
    text: string;
    score: number | null;
    locked: boolean;
};
type Questionnaire = { id: number; name: string };
type Answer = {
    proposal_id: number;
    score: number;
};

export default function Evaluation({
    questionnaire,
    proposals,
    transversal,
}: {
    questionnaire: Questionnaire;
    proposals: Proposal[];
    transversal: boolean;
}) {
    const { index, rate_batch, validate } = transversal ? samples : themes;
    const [answers, setAnswers] = useState<Answer[]>([]);
    const allProposals = proposals.map((proposal) => {
        const answer = answers.find((item) => item.proposal_id === proposal.id);
        if (answer && !proposal.locked) {
            return { ...proposal, score: answer.score };
        }
        return proposal;
    });
    const [saving, setSaving] = useState(false);
    const [destination, setDestination] = useState<URL | null>(null);

    const saveBeforeLeaving = useEffectEvent((url: URL) => {
        if (answers.length === 0) return true;
        setDestination(url);
        if (!saving) saveAnswers(answers, false);
        return false;
    });

    useEffect(
        () =>
            router.on('before', (event) => {
                const visit = event.detail.visit;
                if (visit.method === 'get' && !visit.async && !visit.prefetch) {
                    return saveBeforeLeaving(visit.url);
                }
            }),
        [],
    );

    useEffect(() => {
        if (destination && !saving && answers.length === 0) {
            setDestination(null);
            router.visit(destination);
        }
    }, [answers.length, destination, saving]);

    const { errors } = usePage().props;
    const rated = allProposals.filter(
        (proposal) => proposal.score !== null,
    ).length;

    const finished =
        proposals.length > 0 && proposals.every((proposal) => proposal.locked);
    const options = {
        preserveScroll: true,
        onStart: () => setSaving(true),
        onFinish: () => setSaving(false),
    };

    function validateQuestionnaire() {
        router.post(validate(questionnaire.id).url, {}, options);
    }

    function saveAnswers(batch: Answer[], validateAfterSaving: boolean) {
        let readyToValidate = false;
        router.put(
            rate_batch(questionnaire.id).url,
            { answers: batch },
            {
                preserveScroll: true,
                onStart: () => setSaving(true),
                onSuccess: (page) => {
                    const savedProposals = page.props.proposals as Proposal[];
                    const allSaved = batch.every((answer) =>
                        savedProposals.some(
                            (proposal) =>
                                proposal.id === answer.proposal_id &&
                                proposal.score === answer.score,
                        ),
                    );
                    setAnswers([]);
                    if (!allSaved) {
                        setDestination(null);
                        const flash = page.props.flash as { status?: string };
                        toast.error(
                            flash.status ??
                                'Certaines notes n’ont pas été enregistrées.',
                        );
                    } else {
                        toast.success(
                            'Vos modifications ont été enregistrées.',
                        );
                    }
                    readyToValidate = validateAfterSaving && allSaved;
                },
                onError: () => setDestination(null),
                onNetworkError: () => {
                    setDestination(null);
                    toast.error('Échec de la sauvegarde.');
                },
                onFinish: () => {
                    setSaving(false);
                    if (readyToValidate) {
                        validateQuestionnaire();
                    }
                },
            },
        );
    }

    function handleValidationClick() {
        if (answers.length === 0) {
            validateQuestionnaire();
        } else {
            saveAnswers(answers, true);
        }
    }

    return (
        <section className="mx-auto max-w-3xl space-y-6">
            <Head title={questionnaire.name} />
            <Link href={index()} className="text-emerald-800 underline">
                Tous les questionnaires
            </Link>
            <h1 className="text-3xl font-bold">{questionnaire.name}</h1>
            <p aria-live="polite">
                {finished
                    ? 'Questionnaire terminé'
                    : `${rated} / ${proposals.length} propositions notées`}
            </p>
            {allProposals.map((proposal) => (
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
                                onClick={() => {
                                    const newAnswers: Answer[] = [];

                                    for (const reponse of answers) {
                                        if (
                                            reponse.proposal_id !== proposal.id
                                        ) {
                                            newAnswers.push(reponse);
                                        }
                                    }

                                    const newAnswer: Answer = {
                                        proposal_id: proposal.id,
                                        score: score,
                                    };

                                    newAnswers.push(newAnswer);

                                    setAnswers(newAnswers);
                                    if (newAnswers.length >= 5) {
                                        saveAnswers(newAnswers, false);
                                    }
                                }}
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
                        <button
                            type="button"
                            disabled={saving || answers.length === 0}
                            className="rounded-lg border px-4 py-2 disabled:opacity-50"
                            onClick={() => saveAnswers(answers, false)}
                        >
                            Enregistrer mes notes
                        </button>
                        <p>
                            La validation rend vos notes définitives dans tous
                            les questionnaires contenant ces propositions.
                        </p>
                        <button
                            type="button"
                            disabled={saving}
                            className="rounded-lg bg-emerald-800 px-4 py-2 text-white disabled:opacity-50"
                            onClick={handleValidationClick}
                        >
                            Valider le questionnaire
                        </button>
                    </>
                )
            )}
        </section>
    );
}
