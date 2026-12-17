<?php

declare(strict_types=1);

namespace App\Filament\Schemas;

use App\Enums\ChecklistAnswer;
use App\Enums\ChecklistStage;
use App\Models\Appointment;
use App\Services\Identity\OtpService;
use App\Services\Identity\PhoneNormalizer;
use App\Services\Services\ChecklistAnswers;
use App\Services\Services\CompletionRules;
use App\Services\Services\InstallationChecklist;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Utilities\Get;

/**
 * The window in which the crew finishes a visit (HZM-39, HZM-40, AO-03): the checklist grouped by stage, each item answered done,
 * not done or not applicable with a reason; the written result when the kind asks for one; and the customer's confirmation when
 * the kind asks for it.
 */
final class VisitCompletionFields
{
    /**
     * @return list<Component>
     */
    public static function for(Appointment $appointment): array
    {
        $rules = CompletionRules::of($appointment);
        $items = app(InstallationChecklist::class)->for($appointment, app()->getLocale());
        $fields = [];

        foreach (ChecklistStage::cases() as $stage) {
            $inStage = array_values(array_filter($items, static fn (array $item): bool => $item['stage'] === $stage->value));

            if ($inStage !== []) {
                $fields[] = Fieldset::make($stage->label())->contained(false)->columns(1)->schema(array_merge(...array_map(self::item(...), $inStage)));
            }
        }

        $fields[] = Textarea::make('result_note')->label(__('visit_checklist.result_note'))->helperText(__('visit_checklist.result_note_help'))
            ->required($rules->resultNote)->visible($rules->resultNote)->rows(3)->maxLength(config()->integer('appointments.max_note_length'));

        return $rules->customerConfirmation ? [...$fields, ...self::confirmation($appointment)] : $fields;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{done: list<int>, not_applicable: array<int, string>}
     */
    public static function answersFrom(array $data): array
    {
        $done = [];
        $notApplicable = [];

        foreach ((array) ($data['checklist'] ?? []) as $id => $row) {
            $answer = ChecklistAnswer::tryFrom((string) (((array) $row)['answer'] ?? ''));

            if ($answer === ChecklistAnswer::Done) {
                $done[] = (int) $id;
            } elseif ($answer === ChecklistAnswer::NotApplicable) {
                $notApplicable[(int) $id] = (string) (((array) $row)['reason'] ?? '');
            }
        }

        return ['done' => $done, 'not_applicable' => $notApplicable];
    }

    /**
     * @param  array{id: int, label: string, mandatory: bool, help: string|null}  $item
     * @return array{0: Radio, 1: TextInput}
     */
    private static function item(array $item): array
    {
        $answer = 'checklist.'.$item['id'].'.answer';

        return [
            Radio::make($answer)->label($item['label'].($item['mandatory'] ? ' *' : ''))->helperText($item['help'])
                ->options(ChecklistAnswer::options())->default(ChecklistAnswer::NotDone->value)->inline()->required()->live(),
            TextInput::make('checklist.'.$item['id'].'.reason')->label(__('visit_checklist.reason'))->maxLength(ChecklistAnswers::REASON_MAX_LENGTH)->required()
                ->visible(static fn (Get $get): bool => $get($answer) === ChecklistAnswer::NotApplicable->value),
        ];
    }

    /**
     * @return list<Component>
     */
    private static function confirmation(Appointment $appointment): array
    {
        $textable = app(PhoneNormalizer::class)->canReceiveSms($appointment->contact_phone);

        return [
            // A landline gets no text message: the signature on screen is the way (MUS-38).
            Radio::make('method')->label(__('admin.task.method'))->required()->live()->options(['sms_code' => __('admin.task.method_code'), 'on_screen_signature' => __('admin.task.method_signature')])
                ->disableOptionWhen(static fn (string $value): bool => $value === 'sms_code' && ! $textable)
                ->default($textable ? 'sms_code' : 'on_screen_signature'),
            TextInput::make('proof')->label(__('admin.task.proof'))->helperText(__('admin.task.proof_hint', ['digits' => OtpService::CODE_LENGTH]))->required()->maxLength(200),
            SignaturePad::make('signature')->label(__('admin.task.signature'))->visible(static fn (Get $get): bool => $get('method') === 'on_screen_signature'),
        ];
    }
}
