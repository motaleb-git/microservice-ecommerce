<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\NotificationTemplate;

final class TemplateRenderer
{
    /**
     * @param  array<string, mixed>  $variables
     * @return array{subject: string|null, body: string}
     */
    public function render(NotificationTemplate $template, array $variables): array
    {
        return [
            'subject' => $template->subject !== null
                ? $this->interpolate($template->subject, $variables)
                : null,
            'body' => $this->interpolate($template->body, $variables),
        ];
    }

    /**
     * @param  array<string, mixed>  $variables
     */
    private function interpolate(string $content, array $variables): string
    {
        $replacements = [];

        foreach ($variables as $key => $value) {
            if (is_scalar($value) || $value === null) {
                $replacements['{{'.$key.'}}'] = (string) $value;
            }
        }

        return strtr($content, $replacements);
    }
}
