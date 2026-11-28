import { Form, Head } from '@inertiajs/react';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { destroy, store } from '@/routes/shared-profile';

type Profile = {
    login: string;
    ratings: { id: number; text: string; score: number }[];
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
                    {profile.ratings.length > 0 && (
                        <ul className="space-y-3">
                            {profile.ratings.map(({ id, text, score }) => (
                                <li key={id}>
                                    <p>{text}</p>
                                    <p>Note : {score}</p>
                                </li>
                            ))}
                        </ul>
                    )}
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
