import { Form, Head, usePage } from '@inertiajs/react';
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import DeleteUser from '@/components/delete-user';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { edit } from '@/routes/profile';
import { update as updateComparison } from '@/routes/profile/comparison';
import {
    destroy as revokeToken,
    store as generateToken,
} from '@/routes/profile/token';
import type { Auth } from '@/types';

import Security from '@/pages/settings/security';

type PageProps = {
    auth: Auth;
};



export default function Profile({ readToken, passwordRules }: { readToken: string | null; passwordRules: string }) {
    const { auth } = usePage<PageProps>().props;

    return (
        <>
            <Head title="Profile settings" />

            <h1 className="sr-only">Profile settings</h1>

            <div className="space-y-6">
                <Heading
                    variant="small"
                    title="Profile"
                    description="Modifiez le login public de votre profil."
                />

                <Form
                    {...ProfileController.update.form()}
                    options={{
                        preserveScroll: true,
                    }}
                    className="space-y-6"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="login">Login</Label>
                                <Input
                                    id="login"
                                    name="login"
                                    autoComplete="username"
                                    defaultValue={auth.user.login ?? ''}
                                    required
                                    maxLength={64}
                                />
                                <InputError message={errors.login} />
                            </div>

                            <div className="flex items-center gap-4">
                                <Button
                                    disabled={processing}
                                    data-test="update-profile-button"
                                >
                                    Save
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </div>

            <section className="space-y-4">
                <Heading variant="small" title="Accès en lecture seule" />
                <p className="text-sm text-muted-foreground">
                    Toute personne disposant de votre login et de ce jeton peut
                    consulter votre profil partagé.
                </p>
                {readToken && (
                    <div className="grid gap-2">
                        <Label htmlFor="read-token">Jeton à partager</Label>
                        <Input
                            id="read-token"
                            value={readToken}
                            readOnly
                            autoComplete="off"
                        />
                    </div>
                )}
                {auth.user.login && (
                    <Form
                        {...(readToken
                            ? revokeToken.form()
                            : generateToken.form())}
                    >
                        {({ processing }) => (
                            <Button variant="outline" disabled={processing}>
                                {readToken
                                    ? 'Révoquer le jeton'
                                    : 'Générer un jeton'}
                            </Button>
                        )}
                    </Form>
                )}
            </section>

            <Form
                {...updateComparison.form()}
                transform={({ allow }) => ({
                    allows_comparison: allow === 'on' ? 1 : 0,
                })}
                className="space-y-4"
            >
                {({ processing, errors }) => (
                    <>
                        <Label>
                            <input
                                type="checkbox"
                                name="allow"
                                defaultChecked={auth.user.allows_comparison}
                            />
                            Autoriser les comparaisons avec les personnes qui
                            connaissent mon login
                        </Label>
                        <InputError message={errors.allows_comparison} />
                        <Button disabled={processing}>
                            Enregistrer cette préférence
                        </Button>
                    </>
                )}
            </Form>
            <Security passwordRules={passwordRules} />
            <DeleteUser />
        </>
    );
}

Profile.layout = {
    breadcrumbs: [
        {
            title: 'Profile settings',
            href: edit(),
        },
    ],
};
