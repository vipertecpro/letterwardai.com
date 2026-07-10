import { Head, useForm } from '@inertiajs/react';
import {
    CheckCircle2,
    CircleAlert,
    PlayCircle,
    Save,
    ShieldCheck,
    Timer,
} from 'lucide-react';
import InputError from '@/components/input-error';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { store as testAiProvider } from '@/routes/super-admin/ai-tester';
import { update as updateAiSettings } from '@/routes/super-admin/settings/ai';

type AiSettings = {
    ai_provider: 'openai';
    openai_api_key_configured: boolean;
    openai_base_url: string;
    ai_text_model: string;
    ai_chat_model: string;
    ai_image_model: string;
    ai_video_model: string;
    ai_temperature: number;
};

type OpenAiTextModel = {
    id: string;
    label: string;
};

type OpenAiTextModels = {
    status: 'loaded' | 'missing_key' | 'error';
    models: OpenAiTextModel[];
    error?: string | null;
    fetched_at?: string | null;
};

type AiProviderTestResult = {
    status: 'success' | 'failed';
    answer?: string | null;
    error?: string | null;
    error_type?: string | null;
    http_status?: number | null;
    model: string;
    response_time_ms: number;
    tested_at: string;
};

export default function SuperAdminAiSettings({
    aiSettings,
    openAiChatModels,
    testResult,
}: {
    aiSettings: AiSettings;
    openAiChatModels: OpenAiTextModels;
    testResult?: AiProviderTestResult | null;
}) {
    const form = useForm({
        ai_provider: aiSettings.ai_provider,
        openai_api_key: '',
        openai_base_url: aiSettings.openai_base_url,
        ai_text_model: aiSettings.ai_text_model ?? aiSettings.ai_chat_model,
        ai_image_model: aiSettings.ai_image_model,
        ai_video_model: aiSettings.ai_video_model,
        ai_temperature: aiSettings.ai_temperature,
    });
    const testForm = useForm({
        prompt: 'Reply with a one-sentence confirmation that the Letterward AI provider is working.',
    });
    const textModelOptions = openAiChatModels.models.some(
        (model) => model.id === form.data.ai_text_model,
    )
        ? openAiChatModels.models
        : [
              {
                  id: form.data.ai_text_model,
                  label: `${form.data.ai_text_model} (current)`,
              },
              ...openAiChatModels.models,
          ];
    const hasDynamicModels = textModelOptions.length > 0;
    const canTest =
        aiSettings.openai_api_key_configured &&
        testForm.data.prompt.trim().length >= 3 &&
        !testForm.processing;

    function submit(event: React.FormEvent) {
        event.preventDefault();

        form.patch(updateAiSettings.url(), {
            preserveScroll: true,
            onSuccess: () => form.reset('openai_api_key'),
        });
    }

    function testProvider(event: React.FormEvent) {
        event.preventDefault();

        testForm.post(testAiProvider.url(), {
            preserveScroll: true,
        });
    }

    return (
        <>
            <Head title="AI Settings" />

            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <div className="flex flex-col justify-between gap-4 lg:flex-row lg:items-end">
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight">
                            AI Settings
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Configure OpenAI access, generation models, and the
                            provider test panel.
                        </p>
                    </div>
                </div>

                <Card className="rounded-lg">
                    <CardContent className="flex gap-3 p-5 text-sm text-muted-foreground">
                        <ShieldCheck className="mt-0.5 size-5 shrink-0" />
                        <p>
                            OpenAI is controlled from this platform panel. API
                            keys are stored encrypted and are never shown back
                            after saving.
                        </p>
                    </CardContent>
                </Card>

                <Card className="rounded-lg">
                    <CardHeader>
                        <CardTitle>Platform AI configuration</CardTitle>
                        <CardDescription>
                            These defaults apply to post, image, and video
                            generation workflows.
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={submit} className="grid gap-5">
                            <div className="grid gap-4 md:grid-cols-2">
                                <div className="grid gap-2">
                                    <Label htmlFor="ai_provider">
                                        Provider
                                    </Label>
                                    <Select
                                        value={form.data.ai_provider}
                                        onValueChange={(value) =>
                                            form.setData(
                                                'ai_provider',
                                                value as 'openai',
                                            )
                                        }
                                    >
                                        <SelectTrigger id="ai_provider">
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="openai">
                                                OpenAI
                                            </SelectItem>
                                        </SelectContent>
                                    </Select>
                                    <InputError
                                        message={form.errors.ai_provider}
                                    />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="openai_base_url">
                                        OpenAI base URL
                                    </Label>
                                    <Input
                                        id="openai_base_url"
                                        value={form.data.openai_base_url}
                                        onChange={(event) =>
                                            form.setData(
                                                'openai_base_url',
                                                event.target.value,
                                            )
                                        }
                                    />
                                    <InputError
                                        message={form.errors.openai_base_url}
                                    />
                                </div>

                                <div className="grid gap-2 md:col-span-2">
                                    <Label htmlFor="openai_api_key">
                                        OpenAI API key
                                    </Label>
                                    <Input
                                        id="openai_api_key"
                                        type="password"
                                        value={form.data.openai_api_key}
                                        onChange={(event) =>
                                            form.setData(
                                                'openai_api_key',
                                                event.target.value,
                                            )
                                        }
                                        placeholder={
                                            aiSettings.openai_api_key_configured
                                                ? 'Key configured. Leave blank to keep current key.'
                                                : 'Enter OpenAI API key'
                                        }
                                        autoComplete="new-password"
                                    />
                                    <InputError
                                        message={form.errors.openai_api_key}
                                    />
                                    <p className="text-xs text-muted-foreground">
                                        Status:{' '}
                                        {aiSettings.openai_api_key_configured
                                            ? 'configured'
                                            : 'not configured'}
                                    </p>
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="ai_text_model">
                                        Text model
                                    </Label>
                                    {hasDynamicModels ? (
                                        <Select
                                            value={form.data.ai_text_model}
                                            onValueChange={(value) =>
                                                form.setData(
                                                    'ai_text_model',
                                                    value,
                                                )
                                            }
                                        >
                                            <SelectTrigger
                                                id="ai_text_model"
                                                className="w-full"
                                            >
                                                <SelectValue />
                                            </SelectTrigger>
                                            <SelectContent>
                                                {textModelOptions.map(
                                                    (model) => (
                                                        <SelectItem
                                                            key={model.id}
                                                            value={model.id}
                                                        >
                                                            {model.label}
                                                        </SelectItem>
                                                    ),
                                                )}
                                            </SelectContent>
                                        </Select>
                                    ) : (
                                        <Input
                                            id="ai_text_model"
                                            value={form.data.ai_text_model}
                                            onChange={(event) =>
                                                form.setData(
                                                    'ai_text_model',
                                                    event.target.value,
                                                )
                                            }
                                        />
                                    )}
                                    <InputError
                                        message={form.errors.ai_text_model}
                                    />
                                    <p className="text-xs leading-5 text-muted-foreground">
                                        {openAiChatModels.status === 'loaded'
                                            ? `Loaded ${openAiChatModels.models.length} text model${openAiChatModels.models.length === 1 ? '' : 's'} from OpenAI.`
                                            : openAiChatModels.error}
                                    </p>
                                </div>

                                <ModelInput
                                    id="ai_image_model"
                                    label="Image model"
                                    value={form.data.ai_image_model}
                                    error={form.errors.ai_image_model}
                                    onChange={(value) =>
                                        form.setData('ai_image_model', value)
                                    }
                                />

                                <ModelInput
                                    id="ai_video_model"
                                    label="Video model"
                                    value={form.data.ai_video_model}
                                    error={form.errors.ai_video_model}
                                    onChange={(value) =>
                                        form.setData('ai_video_model', value)
                                    }
                                />

                                <div className="grid gap-2">
                                    <Label htmlFor="ai_temperature">
                                        Temperature
                                    </Label>
                                    <Input
                                        id="ai_temperature"
                                        type="number"
                                        min={0}
                                        max={1}
                                        step={0.05}
                                        value={form.data.ai_temperature}
                                        onChange={(event) =>
                                            form.setData(
                                                'ai_temperature',
                                                Number(event.target.value),
                                            )
                                        }
                                    />
                                    <InputError
                                        message={form.errors.ai_temperature}
                                    />
                                </div>
                            </div>

                            <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                                {Object.keys(form.errors).length > 0 && (
                                    <p className="text-sm text-red-600 dark:text-red-400">
                                        Review the highlighted settings before
                                        saving.
                                    </p>
                                )}
                                <Button
                                    type="submit"
                                    disabled={form.processing}
                                    className="sm:ml-auto"
                                >
                                    <Save data-icon="inline-start" />
                                    Save settings
                                </Button>
                            </div>
                        </form>
                    </CardContent>
                </Card>

                <Card className="rounded-lg">
                    <CardHeader>
                        <CardTitle>Test generation</CardTitle>
                        <CardDescription>
                            Send a short prompt through the configured text
                            model to confirm provider access.
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="grid gap-4">
                        <form onSubmit={testProvider} className="grid gap-3">
                            <Label htmlFor="test_prompt">Prompt</Label>
                            <Input
                                id="test_prompt"
                                value={testForm.data.prompt}
                                onChange={(event) =>
                                    testForm.setData(
                                        'prompt',
                                        event.target.value,
                                    )
                                }
                            />
                            <InputError message={testForm.errors.prompt} />
                            <Button type="submit" disabled={!canTest}>
                                <PlayCircle data-icon="inline-start" />
                                Test generation
                            </Button>
                        </form>

                        {!aiSettings.openai_api_key_configured && (
                            <Alert>
                                <CircleAlert className="size-4" />
                                <AlertTitle>API key required</AlertTitle>
                                <AlertDescription>
                                    Save an OpenAI API key before running a
                                    test.
                                </AlertDescription>
                            </Alert>
                        )}

                        {testResult && (
                            <Alert
                                className={
                                    testResult.status === 'success'
                                        ? 'border-green-600/30'
                                        : 'border-red-600/30'
                                }
                            >
                                {testResult.status === 'success' ? (
                                    <CheckCircle2 className="size-4" />
                                ) : (
                                    <CircleAlert className="size-4" />
                                )}
                                <AlertTitle>
                                    {testResult.status === 'success'
                                        ? 'Provider responded'
                                        : 'Provider test failed'}
                                </AlertTitle>
                                <AlertDescription className="grid gap-3">
                                    <div className="flex flex-wrap gap-2">
                                        <Badge variant="outline">
                                            {testResult.model}
                                        </Badge>
                                        <Badge variant="outline">
                                            <Timer data-icon="inline-start" />
                                            {testResult.response_time_ms}ms
                                        </Badge>
                                    </div>
                                    {testResult.answer && (
                                        <p>{testResult.answer}</p>
                                    )}
                                    {testResult.error && (
                                        <p>{testResult.error}</p>
                                    )}
                                </AlertDescription>
                            </Alert>
                        )}
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

function ModelInput({
    id,
    label,
    value,
    error,
    onChange,
}: {
    id: 'ai_image_model' | 'ai_video_model';
    label: string;
    value: string;
    error?: string;
    onChange: (value: string) => void;
}) {
    return (
        <div className="grid gap-2">
            <Label htmlFor={id}>{label}</Label>
            <Input
                id={id}
                value={value}
                onChange={(event) => onChange(event.target.value)}
            />
            <InputError message={error} />
        </div>
    );
}
