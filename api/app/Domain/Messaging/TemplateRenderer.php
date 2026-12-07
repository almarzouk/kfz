<?php

namespace App\Domain\Messaging;

final class TemplateRenderer
{
    /** @var list<string> */
    private const ALLOWED_PLACEHOLDERS = [
        'customer.name',
        'vehicle.plate',
        'vehicle.model',
        'due_date',
        'booking_link',
        'workshop.name',
        'workshop.phone',
        'workshop.hours',
        'invoice.number',
        'invoice.due_date',
        'invoice.total',
    ];

    /**
     * @param  array<string, string>  $context
     * @return array{subject: string, body: string}
     */
    public function render(?string $subject, string $body, array $context): array
    {
        $safeContext = $this->whitelistContext($context);

        return [
            'subject' => $this->replacePlaceholders($subject ?? '', $safeContext),
            'body' => $this->replacePlaceholders($body, $safeContext),
        ];
    }

    /** @return list<string> */
    public static function allowedPlaceholders(): array
    {
        return self::ALLOWED_PLACEHOLDERS;
    }

    /**
     * @param  array<string, string>  $context
     * @return array<string, string>
     */
    private function whitelistContext(array $context): array
    {
        $safe = [];

        foreach (self::ALLOWED_PLACEHOLDERS as $key) {
            if (array_key_exists($key, $context)) {
                $safe[$key] = $context[$key];
            }
        }

        return $safe;
    }

    /**
     * @param  array<string, string>  $context
     */
    private function replacePlaceholders(string $template, array $context): string
    {
        $replacements = [];

        foreach ($context as $key => $value) {
            $replacements['{{'.$key.'}}'] = $value;
        }

        return strtr($template, $replacements);
    }
}
