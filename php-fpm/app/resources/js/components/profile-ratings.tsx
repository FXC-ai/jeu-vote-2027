export type ProfileRating = { id: number; text: string; score: number };

export default function ProfileRatings({
    ratings,
}: {
    ratings: ProfileRating[];
}) {
    return (
        <section className="space-y-3">
            <h2 className="text-lg font-semibold">Réponses enregistrées</h2>
            {ratings.length === 0 ? (
                <p>Aucune réponse enregistrée.</p>
            ) : (
                <ul className="space-y-3">
                    {ratings.map(({ id, text, score }) => (
                        <li key={id}>
                            <p>{text}</p>
                            <p>Note {score}</p>
                        </li>
                    ))}
                </ul>
            )}
        </section>
    );
}
