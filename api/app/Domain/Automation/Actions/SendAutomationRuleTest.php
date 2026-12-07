<?php

namespace App\Domain\Automation\Actions;

use App\Domain\Messaging\TemplateContextFactory;
use App\Domain\Messaging\TemplateRenderer;
use App\Mail\CustomerServiceMail;
use App\Models\AutomationRule;
use App\Models\Company;
use App\Models\MessageTemplate;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

final class SendAutomationRuleTest
{
    public function __construct(
        private readonly TemplateRenderer $templateRenderer,
        private readonly TemplateContextFactory $templateContextFactory,
    ) {}

    /**
     * @param  array<string, mixed>|null  $definition
     */
    public function execute(AutomationRule $rule, User $user, ?array $definition = null, int $stepIndex = 0): void
    {
        $email = $user->email;

        if (! filled($email)) {
            throw ValidationException::withMessages([
                'email' => ['Ihr Benutzerkonto hat keine E-Mail-Adresse für Testversand.'],
            ]);
        }

        $steps = ($definition !== null && is_array($definition['steps'] ?? null))
            ? $definition['steps']
            : ($rule->steps ?? []);

        $step = $steps[$stepIndex] ?? null;

        if (! is_array($step) || ($step['action'] ?? '') !== 'message.send') {
            throw ValidationException::withMessages([
                'step_index' => ['Kein Nachrichtenschritt an diesem Index.'],
            ]);
        }

        $params = is_array($step['params'] ?? null) ? $step['params'] : [];
        $channel = (string) ($params['channel'] ?? 'email');
        $templateKey = (string) ($params['template'] ?? '');

        if ($channel !== 'email') {
            throw ValidationException::withMessages([
                'channel' => ['Testversand ist derzeit nur für E-Mail verfügbar.'],
            ]);
        }

        $template = MessageTemplate::query()
            ->where('key', $templateKey)
            ->where('channel', 'email')
            ->first();

        if ($template === null) {
            throw ValidationException::withMessages([
                'template' => ['Vorlage nicht gefunden.'],
            ]);
        }

        $company = Company::query()->find($user->company_id);
        $context = $this->templateContextFactory->build($company);
        $rendered = $this->templateRenderer->render($template->subject, $template->body, $context);

        Mail::to($email)->send(new CustomerServiceMail(
            '[Test] '.$rendered['subject'],
            $rendered['body']."\n\n— Testversand aus dem Automation Builder",
        ));
    }
}
