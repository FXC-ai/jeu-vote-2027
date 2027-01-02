import { Head, Link, router, usePage } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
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
    contentChanges,
    catalogueChanged,
}: {
    questionnaire: Questionnaire;
    proposals: Proposal[];
    transversal: boolean;
    contentChanges: Record<number, string>;
    catalogueChanged: boolean;
}) {
    const { index, rate_batch, validate } = transversal ? samples : themes;
    const firstUnratedField = useRef<HTMLFieldSetElement>(null);
    const firstUnratedId = proposals.find(
        (proposal) => proposal.score === null,
    )?.id;
    useEffect(() => {
        if (!catalogueChanged) return;
        const frame = requestAnimationFrame(() => {
            firstUnratedField.current?.scrollIntoView({ block: 'center' });
            firstUnratedField.current?.focus({ preventScroll: true });
        });
        return () => cancelAnimationFrame(frame);
    }, [catalogueChanged, proposals]);

    const [answers, setAnswers] = useState<Answer[]>([]);
    const allProposals = proposals.map((proposal) => {
        const answer = answers.find((item) => item.proposal_id === proposal.id);
        if (answer && !proposal.locked) {
            return { ...proposal, score: answer.score };
        }
        return proposal;
    });
    const [saving, setSaving] = useState(false);

    const { errors, currentRound } = usePage().props;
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
        router.post(
            validate(questionnaire.id).url,
            { contentChanges, round: currentRound },
            options,
        );
    }

    function saveAnswers(batch: Answer[], validateAfterSaving: boolean, preserveScrollPosition: boolean) {
        let readyToValidate = false;
        router.put(
            rate_batch(questionnaire.id).url,
            { answers: batch, contentChanges },
            {
                preserveScroll: preserveScrollPosition,
                onStart: () => setSaving(true),
                onSuccess: (page) => {
                    setAnswers([]);
                    if (page.props.catalogueChanged || page.props.currentRound !== currentRound || !page.props.proposals) return;
                    const savedProposals = page.props.proposals as Proposal[];
                    const allSaved = batch.every((answer) =>
                        savedProposals.some(
                            (proposal) =>
                                proposal.id === answer.proposal_id &&
                                proposal.score === answer.score,
                        ),
                    );
                    if (!allSaved) {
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
                onNetworkError: () => {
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
            saveAnswers(answers, true, false);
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
                    ref={
                        proposal.id === firstUnratedId
                            ? firstUnratedField
                            : null
                    }
                    tabIndex={-1}
                    className="rounded-xl border border-stone-200 bg-white p-5"
                    disabled={saving || proposal.locked}
                >
                    <section
                        className={`mb-2 px-3 py-2 font-medium break-all ${errors.questionnaire && proposal.score === null
                            ? 'rounded-lg bg-red-100 text-red-950'
                            : ''
                            }`}
                    >
                        {errors.questionnaire && proposal.score === null && (
                            <strong className="mr-2 text-red-700" aria-label="Note manquante">
                                !
                            </strong>
                        )}
                        {proposal.text}
                    </section>
                    {catalogueChanged && proposal.id === firstUnratedId && (
                        <p role="alert" className="mb-3 text-amber-900">
                            Une ou plusieurs propositions ont été modifiées
                            depuis l’ouverture de ce questionnaire. Veuillez les
                            évaluer avant de valider vos réponses.
                        </p>
                    )}
                    <div className="mt-4 grid grid-cols-3 gap-4 md:grid-cols-4 lg:grid-cols-7">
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
                                        saveAnswers(newAnswers, false, true);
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
                <div
                    role="alert"
                    className="rounded-xl border-2 border-red-700 bg-red-50 px-5 py-4 text-base font-semibold text-red-950 shadow-sm"
                >
                    <p className="mb-1 text-sm font-bold uppercase tracking-wide text-red-800">
                        Validation impossible
                    </p>
                    <p>{errors.score || errors.questionnaire}</p>
                </div>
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
