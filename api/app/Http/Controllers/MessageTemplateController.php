<?php

namespace App\Http\Controllers;

use App\Domain\Messaging\TemplateRenderer;
use App\Models\MessageTemplate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MessageTemplateController extends Controller
{
    public function index(): JsonResponse
    {
        $this->authorize('automation.view');

        $templates = MessageTemplate::query()
            ->orderBy('key')
            ->get()
            ->map(fn (MessageTemplate $template): array => $this->templatePayload($template))
            ->values();

        return response()->json(['data' => $templates]);
    }

    public function update(Request $request, MessageTemplate $messageTemplate): JsonResponse
    {
        $this->authorize('automation.manage');

        $validated = $request->validate([
            'subject' => ['nullable', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:10000'],
        ]);

        $messageTemplate->update([
            'subject' => $validated['subject'] ?? null,
            'body' => $validated['body'],
            'updated_by' => $request->user()?->id,
        ]);

        return response()->json([
            'data' => $this->templatePayload($messageTemplate->fresh()),
        ]);
    }

    /** @return array<string, mixed> */
    private function templatePayload(?MessageTemplate $template): array
    {
        abort_if($template === null, 404);

        return [
            'id' => $template->id,
            'key' => $template->key,
            'channel' => $template->channel,
            'subject' => $template->subject,
            'body' => $template->body,
            'is_recipe_default' => $template->is_recipe_default,
            'allowed_placeholders' => TemplateRenderer::allowedPlaceholders(),
        ];
    }
}
