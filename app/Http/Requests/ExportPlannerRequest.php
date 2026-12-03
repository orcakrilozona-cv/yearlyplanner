<?php

declare(strict_types=1);

namespace App\Http\Requests;

use DateTimeImmutable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;
use JsonException;

class ExportPlannerRequest extends FormRequest
{
    /**
     * @var list<string>
     */
    private array $invalidJsonFields = [];

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $categories = $this->input('categories', []);
        $categoryIds = is_array($categories)
            ? array_values(array_filter(array_map(
                static fn (mixed $category): ?string => is_array($category) && is_string($category['id'] ?? null)
                    ? $category['id']
                    : null,
                $categories,
            )))
            : [];

        return [
            'year' => ['required', 'integer', 'between:1900,2200'],
            'language' => ['nullable', Rule::in(['en', 'my'])],
            'week_start' => ['required', Rule::in(['monday', 'sunday'])],
            'title' => ['nullable', 'string', 'max:120'],
            'subtitle' => ['nullable', 'string', 'max:180'],
            'owner' => ['nullable', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:1200'],
            'vision' => ['nullable', 'string', 'max:1200'],
            'notes' => ['nullable', 'string', 'max:4000'],
            'milestones' => ['nullable', 'string', 'max:4000'],
            'monthly_notes' => ['nullable', 'array', 'max:12'],
            'monthly_notes.*' => ['array:focus,goals,notes'],
            'monthly_notes.*.focus' => ['nullable', 'string', 'max:240'],
            'monthly_notes.*.goals' => ['nullable', 'string', 'max:1200'],
            'monthly_notes.*.notes' => ['nullable', 'string', 'max:2000'],
            'quarterly_notes' => ['nullable', 'array', 'max:4'],
            'quarterly_notes.*' => ['array:focus,notes'],
            'quarterly_notes.*.focus' => ['nullable', 'string', 'max:240'],
            'quarterly_notes.*.notes' => ['nullable', 'string', 'max:1200'],
            'theme' => [
                'required',
                'string',
                'max:80',
                'regex:/^[a-z0-9-]+$/',
                Rule::exists('planner_themes', 'slug')->where(fn ($query) => $query->where('is_active', true)),
            ],
            'theme_variables' => ['nullable', 'array:canvas,paper,ink,muted,accent,accentSoft,grid,header,displayFont', 'max:30'],
            'theme_variables.*' => ['string', 'max:30', 'regex:/^(#[0-9a-fA-F]{6}|[a-zA-Z0-9 .(),%_-]+)$/'],
            'layout' => ['required', Rule::in(['matrix', 'quarterly', 'monthly'])],
            'paper_size' => ['required', Rule::in(['A4', 'A3', 'Letter'])],
            'orientation' => ['required', Rule::in(['portrait', 'landscape'])],
            'holiday_preset' => [
                'nullable',
                'string',
                'max:16',
                'regex:/^[a-z0-9_-]+$/',
                Rule::exists('holiday_presets', 'code')->where(fn ($query) => $query->where('is_active', true)),
            ],
            'categories' => ['nullable', 'array', 'max:20'],
            'categories.*' => ['array:id,name,color'],
            'categories.*.id' => ['required', 'string', 'max:40', 'regex:/^[a-zA-Z0-9_-]+$/', 'distinct:strict'],
            'categories.*.name' => ['required', 'string', 'max:40'],
            'categories.*.color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'events' => ['nullable', 'array', 'max:1000'],
            'events.*' => ['array:id,date,endDate,title,details,categoryId'],
            'events.*.id' => ['required', 'string', 'max:40', 'regex:/^[a-zA-Z0-9_-]+$/', 'distinct:strict'],
            'events.*.date' => ['required', 'date_format:Y-m-d'],
            'events.*.endDate' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:events.*.date'],
            'events.*.title' => ['required', 'string', 'max:160'],
            'events.*.details' => ['nullable', 'string', 'max:800'],
            'events.*.categoryId' => ['nullable', 'string', 'max:40', Rule::in($categoryIds)],
            'holidays' => ['nullable', 'array', 'max:500'],
            'holidays.*' => ['array:date,title,color'],
            'holidays.*.date' => ['required', 'date_format:Y-m-d'],
            'holidays.*.title' => ['required', 'string', 'max:160'],
            'holidays.*.color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ];
    }

    /**
     * Never redirect/flash a rejected planner body into the session.
     */
    protected function failedValidation(Validator $validator): never
    {
        throw new HttpResponseException(response()->json([
            'message' => 'The planner payload is invalid.',
            'errors' => $validator->errors(),
        ], 422));
    }

    protected function prepareForValidation(): void
    {
        if (! $this->has('holiday_preset') && $this->has('holidayPreset')) {
            $this->merge(['holiday_preset' => $this->input('holidayPreset')]);
            $this->request->remove('holidayPreset');
        }

        $decoded = [];
        foreach (['theme_variables', 'categories', 'events', 'holidays', 'monthly_notes', 'quarterly_notes'] as $field) {
            $value = $this->input($field);
            if (is_string($value)) {
                try {
                    $parsed = json_decode($value, true, 512, JSON_THROW_ON_ERROR);
                    if (! is_array($parsed)) {
                        throw new JsonException;
                    }
                    $value = $parsed;
                } catch (JsonException) {
                    $this->invalidJsonFields[] = $field;
                    $value = [];
                }
            }
            $decoded[$field] = is_array($value) ? $value : [];
        }

        $this->merge($decoded);
    }

    protected function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $allowedKeys = [
                '_token', 'year', 'language', 'week_start', 'title', 'subtitle', 'owner', 'description', 'vision', 'notes',
                'milestones', 'monthly_notes', 'quarterly_notes', 'theme', 'theme_variables', 'layout', 'paper_size',
                'orientation', 'holiday_preset', 'categories', 'events', 'holidays',
            ];
            $unknownKeys = array_diff(array_keys($this->all()), $allowedKeys);

            foreach ($unknownKeys as $key) {
                $validator->errors()->add($key, 'This field is not supported.');
            }

            foreach (array_unique($this->invalidJsonFields) as $field) {
                $validator->errors()->add($field, 'This field must contain valid JSON array data.');
            }

            $year = $this->integer('year');
            if ($year < 1900 || $year > 2200) {
                return;
            }

            $yearStart = sprintf('%04d-01-01', $year);
            $yearEnd = sprintf('%04d-12-31', $year);

            foreach ($this->input('events', []) as $index => $event) {
                if (! is_array($event)) {
                    continue;
                }

                $start = $event['date'] ?? null;
                $end = $event['endDate'] ?? $start;
                if (! $this->isRealDate($start)) {
                    $validator->errors()->add("events.{$index}.date", 'The event date must be a real calendar date.');

                    continue;
                }
                if ($end !== null && ! $this->isRealDate($end)) {
                    $validator->errors()->add("events.{$index}.endDate", 'The event end date must be a real calendar date.');

                    continue;
                }
                if ($end < $start) {
                    $validator->errors()->add("events.{$index}.endDate", 'The event end date must not precede its start date.');

                    continue;
                }
                if ($end < $yearStart || $start > $yearEnd) {
                    $validator->errors()->add("events.{$index}.date", 'The event range must overlap the selected planner year.');
                }
            }

            foreach ($this->input('holidays', []) as $index => $holiday) {
                if (! is_array($holiday)) {
                    continue;
                }

                $date = $holiday['date'] ?? null;
                if (! $this->isRealDate($date)) {
                    $validator->errors()->add("holidays.{$index}.date", 'The holiday date must be a real calendar date.');

                    continue;
                }
                if (! str_starts_with($date, $year.'-')) {
                    $validator->errors()->add("holidays.{$index}.date", 'The holiday date must belong to the selected planner year.');
                }
            }
        });
    }

    private function isRealDate(mixed $value): bool
    {
        if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return false;
        }

        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        $errors = DateTimeImmutable::getLastErrors();

        return $date !== false
            && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))
            && $date->format('Y-m-d') === $value;
    }
}
