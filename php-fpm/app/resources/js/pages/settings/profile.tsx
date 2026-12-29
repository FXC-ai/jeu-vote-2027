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
            <Head title="Paramètres de profil" />

            <div className="max-w-3xl space-y-6">
                <header className="pb-2">
                    <p className="text-sm font-semibold tracking-wider text-emerald-800 uppercase">
                        Modifiez vos informations
                    </p>
                    <h1 className="mt-2 text-3xl font-bold tracking-tight text-stone-950 sm:text-4xl">
                        Paramètres du profil
                    </h1>
                </header>

                <section className="rounded-2xl border border-stone-200 bg-white p-6 sm:p-8">
                    <div className="space-y-6">
                        <Heading
                            variant="small"
                            title="Login"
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
                </section>

                <section className="space-y-4 rounded-2xl border border-stone-200 bg-white p-6 sm:p-8">
                    <Heading variant="small" title="Jeton de sécurité" />
                    <p className="text-sm leading-6 text-stone-600">
                        Fonctionnalité en cours de modification... ne pas utiliser pour le moment.
                    </p>
                    {readToken && (
                        <div className="grid gap-2">
                            <Label htmlFor="read-token">Jeton à conserver</Label>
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

                <section className="rounded-2xl border border-stone-200 bg-white p-6 sm:p-8">
                    <Heading variant="small" title="Comparaisons" />
                    <Form
                        {...updateComparison.form()}
                        transform={({ allow }) => ({
                            allows_comparison: allow === 'on' ? 1 : 0,
                        })}
                        className="mt-4 space-y-4"
                    >
                        {({ processing, errors }) => (
                            <>
                                <Label className="flex items-start gap-3 text-sm leading-6 text-stone-700">
                                    <input
                                        type="checkbox"
                                        name="allow"
                                        className="mt-1 size-4 shrink-0 accent-emerald-800"
                                        defaultChecked={auth.user.allows_comparison}
                                    />
                                    Autoriser les comparaisons avec les personnes
                                    qui connaissent mon login
                                </Label>
                                <InputError message={errors.allows_comparison} />
                                <Button disabled={processing}>
                                    Enregistrer cette préférence
                                </Button>
                            </>
                        )}
                    </Form>
                </section>

                <section className="rounded-2xl border border-stone-200 bg-white p-6 sm:p-8">
                    <Security passwordRules={passwordRules} />
                </section>
                <DeleteUser />
            </div>
        </>
    );
}
