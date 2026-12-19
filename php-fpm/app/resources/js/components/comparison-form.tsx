import { Form } from '@inertiajs/react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { comparison } from '@/routes/questionnaires';
import { comparison as sampleComparison } from '@/routes/samples';

export type Questionnaire = { id: number; name: string };

export default function ComparisonForm({
    options,
    shared = false,
    login = '',
}: {
    options: (Questionnaire & { transversal: boolean })[];
    shared?: boolean;
    login?: string;
}) {
    const [index, setIndex] = useState(0);
    const selected = options[index];
    if (!selected) return null;
    const route = selected.transversal ? sampleComparison : comparison;
    return (
        <Form
            id="compare"
            {...route.form(selected.id)}
            className="my-6 grid max-w-lg gap-3 rounded-xl border border-stone-200 bg-white p-5"
        >
            {({ errors, processing }) => (
                <>
                    <h2 className="text-xl font-bold">
                        Comparer avec un autre profil
                    </h2>
                    {shared && <input type="hidden" name="shared" value="1" />}
                    {shared && (
                        <>
                            <Label htmlFor="questionnaire">
                                Questionnaire validé
                            </Label>
                            <select
                                id="questionnaire"
                                className="w-full rounded-md border p-2"
                                value={index}
                                onChange={(event) =>
                                    setIndex(Number(event.target.value))
                                }
                            >
                                {options.map((option, i) => (
                                    <option value={i} key={i}>
                                        {option.transversal
                                            ? 'Transversal · '
                                            : ''}
                                        {option.name}
                                    </option>
                                ))}
                            </select>
                        </>
                    )}
                    <Label htmlFor="comparison-login">
                        Login du profil recherché
                    </Label>
                    <Input
                        id="comparison-login"
                        name="login"
                        defaultValue={login}
                        required
                        maxLength={64}
                        pattern="[a-zA-Z0-9_\-]+"
                    />
                    <InputError message={errors.login} />
                    <Button disabled={processing}>Comparer les réponses</Button>
                </>
            )}
        </Form>
    );
}
