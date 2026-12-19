import { Form, Head, Link } from '@inertiajs/react';
import ComparisonForm, {
    aggregateOption,
    type Questionnaire,
} from '@/components/comparison-form';
import InputError from '@/components/input-error';
import ProfileRatings from '@/components/profile-ratings';
import type { ProfileRating } from '@/components/profile-ratings';
import PasswordInput from '@/components/password-input';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index as questionnaires } from '@/routes/questionnaires';
import { destroy, store } from '@/routes/shared-profile';

type Profile = {
    login: string;
    ratings: ProfileRating[];
    generalThemes: Questionnaire[];
    themes: Questionnaire[];
    samples: Questionnaire[];
};

export default function SharedProfile({
    profile,
}: {
    profile: Profile | null;
}) {
    return (
        <section className="max-w-lg space-y-5">
            <Head title="Profil partagé" />
            <h1 className="text-2xl font-semibold">
                {profile
                    ? `Profil de ${profile.login}`
                    : 'Ouvrir un profil partagé'}
            </h1>
            {profile ? (
                <>
                    <p>Lecture seule</p>
                    <Link
                        href={questionnaires()}
                        className="inline-block underline"
                    >
                        Voir les questionnaires
                    </Link>
                    <ComparisonForm
                        shared
                        options={[
                            aggregateOption(null, null),
                            ...profile.generalThemes.map((generalTheme) =>
                                aggregateOption(
                                    generalTheme.id,
                                    generalTheme.name,
                                ),
                            ),
                            ...profile.themes.map((theme) => ({
                                ...theme,
                                transversal: false,
                            })),
                            ...profile.samples.map((sample) => ({
                                ...sample,
                                transversal: true,
                            })),
                        ]}
                    />
                    <ProfileRatings ratings={profile.ratings} />
                    <Form {...destroy.form()}>
                        {({ processing }) => (
                            <Button disabled={processing}>
                                Fermer le profil partagé
                            </Button>
                        )}
                    </Form>
                </>
            ) : (
                <Form
                    {...store.form()}
                    resetOnError={['token']}
                    className="space-y-4"
                >
                    {({ errors, processing }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="login">Login du profil</Label>
                                <Input
                                    id="login"
                                    name="login"
                                    required
                                    maxLength={64}
                                />
                                <InputError message={errors.login} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="token">Jeton de lecture</Label>
                                <PasswordInput
                                    id="token"
                                    name="token"
                                    required
                                    autoComplete="off"
                                />
                                <InputError message={errors.token} />
                            </div>
                            <Button disabled={processing}>
                                Ouvrir en lecture seule
                            </Button>
                        </>
                    )}
                </Form>
            )}
        </section>
    );
}
