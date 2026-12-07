<?php

namespace App\Support\Observability;

use Sentry\Event;
use Sentry\EventHint;

final class ScrubSentryEvent
{
    /** @var list<string> */
    private const DENYLIST = [
        'password',
        'token',
        'secret',
        'api_key',
        'dsn',
        'iban',
        'bic',
        'vin',
        'email',
        'phone',
        'first_name',
        'last_name',
        'street',
        'address',
    ];

    /** @var list<string> */
    private const STRIP_HEADERS = [
        'authorization',
        'cookie',
        'set-cookie',
        'x-xsrf-token',
    ];

    /** @var list<string> */
    private const PRESERVED_TAGS = [
        'company_id',
        'route',
        'http.method',
        'job',
        'command',
    ];

    public static function handle(Event $event, ?EventHint $hint = null): Event
    {
        return (new self)($event, $hint);
    }

    public function __invoke(Event $event, ?EventHint $hint = null): Event
    {
        $request = $event->getRequest();
        unset($request['data']);

        if (isset($request['headers']) && is_array($request['headers'])) {
            $request['headers'] = $this->stripHeaders($request['headers']);
        }

        $event->setRequest($request);
        $event->setExtra($this->scrubArray($event->getExtra()));

        $user = $event->getUser();
        if ($user !== null) {
            $id = $user->getId();
            foreach (array_keys($user->getMetadata()) as $name) {
                $user->removeMetadata((string) $name);
            }
            $user->setEmail(null);
            $user->setUsername(null);
            $user->setIpAddress(null);
            if ($id !== null) {
                $user->setId($id);
            }
            $event->setUser($user);
        }

        foreach ($event->getTags() as $key => $value) {
            if (! in_array($key, self::PRESERVED_TAGS, true) && $this->isDeniedKey((string) $key)) {
                $event->removeTag((string) $key);
            }
        }

        return $event;
    }

    /**
     * @param  array<string, mixed>  $headers
     * @return array<string, mixed>
     */
    private function stripHeaders(array $headers): array
    {
        foreach (array_keys($headers) as $name) {
            if (in_array(strtolower((string) $name), self::STRIP_HEADERS, true)) {
                unset($headers[$name]);
            }
        }

        return $headers;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function scrubArray(array $payload): array
    {
        $clean = [];

        foreach ($payload as $key => $value) {
            if ($this->isDeniedKey((string) $key)) {
                continue;
            }

            $clean[$key] = is_array($value) ? $this->scrubArray($value) : $value;
        }

        return $clean;
    }

    private function isDeniedKey(string $key): bool
    {
        $normalized = strtolower($key);

        foreach (self::DENYLIST as $denied) {
            if ($normalized === $denied || str_contains($normalized, $denied)) {
                return true;
            }
        }

        return false;
    }
}
