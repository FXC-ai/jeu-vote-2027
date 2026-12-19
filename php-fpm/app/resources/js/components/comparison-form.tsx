import { Form } from '@inertiajs/react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    global as globalComparison,
    theme as themeComparison,
} from '@/routes/comparisons';
import { comparison } from '@/routes/questionnaires';
import { comparison as sampleComparison } from '@/routes/samples';

export type Questionnaire = { id: number; name: string };

type ComparisonOption =
    | (Questionnaire & { transversal: boolean })
    | { generalThemeId: number | null; name: string };

export function aggregateOption(
    generalThemeId: number | null,
    themeName: string | null,
) {
    return {
        generalThemeId,
        name: themeName ? `Grand thème · ${themeName}` : 'Comparaison globale',
    };
}

function comparisonForm(option: ComparisonOption) {
    if ('generalThemeId' in option) {
        return option.generalThemeId === null
            ? globalComparison.form()
            : themeComparison.form(option.generalThemeId);
    }
    return option.transversal
        ? sampleComparison.form(option.id)
        : comparison.form(option.id);
}

export default function ComparisonForm({
    options,
    shared = false,
    login = '',
}: {
    options: ComparisonOption[];
    shared?: boolean;
    login?: string;
}) {
    const [index, setIndex] = useState(0);
    const selected = options[index];
    if (!selected) return null;
    return (
        <Form
            id="compare"
            {...comparisonForm(selected)}
            className="my-6 grid max-w-lg gap-3 rounded-xl border border-stone-200 bg-white p-5"
        >
            {({ errors, processing }) => (
                <>
                    <h2 className="text-xl font-bold">
                        Comparer avec un autre profil
                    </h2>
                    {shared && <input type="hidden" name="shared" value="1" />}
                    {options.length > 1 && (
                        <>
                            <Label htmlFor="comparison-scope">
                                Périmètre de comparaison
                            </Label>
                            <select
                                id="comparison-scope"
                                className="w-full min-w-0 rounded-md border p-2"
                                value={index}
                                onChange={(event) =>
                                    setIndex(Number(event.target.value))
                                }
                            >
                                {options.map((option, i) => (
                                    <option value={i} key={i}>
                                        {'transversal' in option &&
                                        option.transversal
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
