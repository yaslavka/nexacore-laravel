<?php

namespace App\Support\Questionnaires;

use App\Models\Service;

/**
 * Registry of per-service configuration questionnaires.
 *
 * Definitions live in resources/questionnaires/catalog-part*.json (plain
 * data, one entry per catalog service id). Every paid service receives
 * its questionnaire as a PDF inside the ZIP archive attached to the
 * receipt e-mail, so the client can describe exactly what must be
 * configured for the service they paid for.
 */
class Catalog
{
    /** @var array<string, array{sections: array<int, array{title: string, questions: array<int|string, string>}>}>|null */
    private ?array $services = null;

    /** All service ids that have a questionnaire definition. */
    public function ids(): array
    {
        return array_keys($this->all());
    }

    /** @return array<string, array{sections: array<int, array{title: string, questions: array<int|string, string>}>}> */
    public function all(): array
    {
        if ($this->services === null) {
            $this->services = [];

            foreach (glob(resource_path('questionnaires/catalog-part*.json')) ?: [] as $file) {
                $data = json_decode((string) file_get_contents((string) $file), true);

                foreach ((array) ($data['services'] ?? []) as $serviceId => $definition) {
                    $this->services[$serviceId] = $definition;
                }
            }
        }

        return $this->services;
    }

    /**
     * Sections for a service. Falls back to a generic questionnaire when
     * the catalog has no dedicated definition for the service id.
     *
     * @return array<int, array{title: string, questions: array<int|string, string>}>
     */
    public function for(Service $service): array
    {
        $definition = $this->all()[$service->id] ?? null;

        if ($definition !== null && ! empty($definition['sections'])) {
            return $definition['sections'];
        }

        return $this->generic();
    }

    /** Generic sections used when a service has no dedicated questionnaire. */
    private function generic(): array
    {
        return [
            ['title' => 'Your request', 'questions' => [
                'Describe the task or result you expect from this service.',
                'What is the current situation (what exists today, what is missing)?',
                'What deadline or important dates apply?',
            ]],
            ['title' => 'Scope & priorities', 'questions' => [
                'List the requirements in priority order (must-have first).',
                'What constraints apply (budget, time, technology, regulation)?',
                'Which materials or data can you provide to speed up the work?',
            ]],
            ['title' => 'Acceptance', 'questions' => [
                'Who on your side makes decisions and accepts the result?',
                'How will you measure that the service delivered the expected value?',
            ]],
        ];
    }
}
