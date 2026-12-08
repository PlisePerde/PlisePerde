<?php

declare(strict_types=1);

namespace App\Filament\Resources\Coupons\Pages;

use App\Actions\Promotions\GenerateCouponBatch;
use App\Filament\Resources\Coupons\CouponResource;
use App\Filament\Resources\Coupons\PromotionFormData;
use App\Filament\Resources\Coupons\PromotionPageSaving;
use App\Filament\Resources\Coupons\PromotionResultActions;
use App\Models\Promotion;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Promotions\CouponCodeExport;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Auth;

final class EditCoupon extends EditRecord
{
    use PromotionPageSaving;

    #[\Override]
    protected static string $resource = CouponResource::class;

    /**
     * @return list<Action>
     */
    protected function getHeaderActions(): array
    {
        return [$this->generateCodesAction(), $this->exportCodesAction(), PromotionResultActions::uses()];
    }

    private function generateCodesAction(): Action
    {
        return Action::make('generateCodes')
            ->label(__('admin.coupons.generate_codes'))
            ->icon(Heroicon::OutlinedSparkles)
            ->visible(fn (): bool => $this->canChange())
            ->schema([
                TextInput::make('prefix')->label(__('admin.coupons.prefix'))->helperText(__('admin.coupons.prefix_help'))->required()->maxLength(32)->regex(config()->string('coupons.batch.prefix_pattern').'i'),
                TextInput::make('quantity')->label(__('admin.coupons.quantity'))->required()->integer()->minValue(1)->maxValue(config()->integer('coupons.batch.max_quantity'))->default(10),
                Toggle::make('single_use')->label(__('admin.coupons.single_use'))->helperText(__('admin.coupons.single_use_help'))->default(true),
            ])
            ->action(function (array $data): void {
                abort_unless($this->canChange(), 403);

                try {
                    $codes = app(GenerateCouponBatch::class)->handle($this->promotion(), (string) $data['prefix'], (int) $data['quantity'], (bool) $data['single_use'], Auth::user());
                } catch (UniqueConstraintViolationException) {
                    Notification::make()->danger()->title(__('admin.coupons.codes_conflict'))->send();

                    return;
                }

                Notification::make()->success()->title(__('admin.coupons.codes_generated', ['count' => count($codes)]))->send();
            });
    }

    private function exportCodesAction(): Action
    {
        return Action::make('exportCodes')
            ->label(__('admin.coupons.export_codes'))
            ->icon(Heroicon::OutlinedArrowDownTray)
            ->visible(fn (): bool => $this->canExport())
            ->schema([
                Select::make('batch')->label(__('order_ops.campaign.batch'))->placeholder(__('order_ops.campaign.all_codes'))->options(fn (): array => app(CouponCodeExport::class)->batches($this->promotion()->id)),
            ])
            ->action(function (array $data): mixed {
                abort_unless($this->canExport(), 403);
                $promotion = $this->promotion();
                $batch = filled($data['batch'] ?? null) ? (string) $data['batch'] : null;
                // SEC-70: an export is written to the activity log.
                app(AuditLogger::class)->record('export', 'coupon_codes_exported', 'Coupon codes exported', ['promotion' => $promotion->public_id], $promotion, Auth::user());

                return response()->streamDownload(static function () use ($promotion, $batch): void {
                    $out = fopen('php://output', 'wb');

                    if ($out !== false) {
                        app(CouponCodeExport::class)->write($out, $promotion->id, $batch);
                        fclose($out);
                    }
                }, 'coupon-'.$promotion->public_id.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
            });
    }

    private function promotion(): Promotion
    {
        $record = $this->getRecord();
        assert($record instanceof Promotion);

        return $record;
    }

    private function canExport(): bool
    {
        return Auth::user() instanceof User && Auth::user()->can('view', $this->promotion()) && Auth::user()->can('export_data');
    }

    private function canChange(): bool
    {
        return Auth::user() instanceof User && Auth::user()->can('update', $this->promotion());
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        return array_merge($data, ['code' => PromotionFormData::firstCode($this->promotion())], PromotionFormData::fromRecord($this->promotion()));
    }
}
