<?php

declare(strict_types=1);

namespace App\Filament\Support;

use Filament\Actions\View\ActionsIconAlias;
use Filament\Forms\View\FormsIconAlias;
use Filament\QueryBuilder\View\QueryBuilderIconAlias;
use Filament\Support\Facades\FilamentIcon;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\View\TablesIconAlias;
use Filament\View\PanelsIconAlias;
use Filament\Widgets\View\WidgetsIconAlias;

/**
 * The panels draw every icon in the outline Heroicons style, like the storefront and the project's own panel screens (user decision
 * 15.12.2026). Filament's own buttons, menus and fields default to solid icons; each of those aliases is pointed here at the outline
 * icon of the same name. Generated from the aliases Filament 5.12.3 resolves with a solid default.
 */
final class OutlineIcons
{
    public static function register(): void
    {
        FilamentIcon::register([
            ActionsIconAlias::ACTION_GROUP => Heroicon::OutlinedEllipsisVertical,
            ActionsIconAlias::CREATE_ACTION_GROUPED => Heroicon::OutlinedPlus,
            ActionsIconAlias::DELETE_ACTION => Heroicon::OutlinedTrash,
            ActionsIconAlias::DELETE_ACTION_GROUPED => Heroicon::OutlinedTrash,
            ActionsIconAlias::DETACH_ACTION => Heroicon::OutlinedXMark,
            ActionsIconAlias::DISSOCIATE_ACTION => Heroicon::OutlinedXMark,
            ActionsIconAlias::EDIT_ACTION => Heroicon::OutlinedPencilSquare,
            ActionsIconAlias::EDIT_ACTION_GROUPED => Heroicon::OutlinedPencilSquare,
            ActionsIconAlias::EXPORT_ACTION_GROUPED => Heroicon::OutlinedArrowDownTray,
            ActionsIconAlias::FORCE_DELETE_ACTION => Heroicon::OutlinedTrash,
            ActionsIconAlias::FORCE_DELETE_ACTION_GROUPED => Heroicon::OutlinedTrash,
            ActionsIconAlias::IMPORT_ACTION_GROUPED => Heroicon::OutlinedArrowUpTray,
            ActionsIconAlias::REPLICATE_ACTION => Heroicon::OutlinedSquare2Stack,
            ActionsIconAlias::REPLICATE_ACTION_GROUPED => Heroicon::OutlinedSquare2Stack,
            ActionsIconAlias::RESTORE_ACTION => Heroicon::OutlinedArrowUturnLeft,
            ActionsIconAlias::RESTORE_ACTION_GROUPED => Heroicon::OutlinedArrowUturnLeft,
            ActionsIconAlias::VIEW_ACTION => Heroicon::OutlinedEye,
            ActionsIconAlias::VIEW_ACTION_GROUPED => Heroicon::OutlinedEye,
            FormsIconAlias::COMPONENTS_BUILDER_ACTIONS_CLONE => Heroicon::OutlinedSquare2Stack,
            FormsIconAlias::COMPONENTS_BUILDER_ACTIONS_COLLAPSE => Heroicon::OutlinedChevronUp,
            FormsIconAlias::COMPONENTS_BUILDER_ACTIONS_DELETE => Heroicon::OutlinedTrash,
            FormsIconAlias::COMPONENTS_BUILDER_ACTIONS_EDIT => Heroicon::OutlinedCog6Tooth,
            FormsIconAlias::COMPONENTS_BUILDER_ACTIONS_EXPAND => Heroicon::OutlinedChevronDown,
            FormsIconAlias::COMPONENTS_BUILDER_ACTIONS_MOVE_DOWN => Heroicon::OutlinedArrowDown,
            FormsIconAlias::COMPONENTS_BUILDER_ACTIONS_MOVE_UP => Heroicon::OutlinedArrowUp,
            FormsIconAlias::COMPONENTS_BUILDER_ACTIONS_REORDER => Heroicon::OutlinedArrowsUpDown,
            FormsIconAlias::COMPONENTS_KEY_VALUE_ACTIONS_DELETE => Heroicon::OutlinedTrash,
            FormsIconAlias::COMPONENTS_KEY_VALUE_ACTIONS_REORDER => Heroicon::OutlinedArrowsUpDown,
            FormsIconAlias::COMPONENTS_MODAL_TABLE_SELECT_ACTIONS_SELECT => Heroicon::OutlinedPencilSquare,
            FormsIconAlias::COMPONENTS_REPEATER_ACTIONS_CLONE => Heroicon::OutlinedSquare2Stack,
            FormsIconAlias::COMPONENTS_REPEATER_ACTIONS_COLLAPSE => Heroicon::OutlinedChevronUp,
            FormsIconAlias::COMPONENTS_REPEATER_ACTIONS_DELETE => Heroicon::OutlinedTrash,
            FormsIconAlias::COMPONENTS_REPEATER_ACTIONS_EXPAND => Heroicon::OutlinedChevronDown,
            FormsIconAlias::COMPONENTS_REPEATER_ACTIONS_MOVE_DOWN => Heroicon::OutlinedArrowDown,
            FormsIconAlias::COMPONENTS_REPEATER_ACTIONS_MOVE_UP => Heroicon::OutlinedArrowUp,
            FormsIconAlias::COMPONENTS_REPEATER_ACTIONS_REORDER => Heroicon::OutlinedArrowsUpDown,
            FormsIconAlias::COMPONENTS_SELECT_ACTIONS_CREATE_OPTION => Heroicon::OutlinedPlus,
            FormsIconAlias::COMPONENTS_SELECT_ACTIONS_EDIT_OPTION => Heroicon::OutlinedPencilSquare,
            FormsIconAlias::COMPONENTS_TEXT_INPUT_ACTIONS_COPY => Heroicon::OutlinedClipboardDocumentList,
            FormsIconAlias::COMPONENTS_TEXT_INPUT_ACTIONS_HIDE_PASSWORD => Heroicon::OutlinedEyeSlash,
            FormsIconAlias::COMPONENTS_TEXT_INPUT_ACTIONS_SHOW_PASSWORD => Heroicon::OutlinedEye,
            FormsIconAlias::COMPONENTS_TOGGLE_BUTTONS_BOOLEAN_FALSE => Heroicon::OutlinedXMark,
            FormsIconAlias::COMPONENTS_TOGGLE_BUTTONS_BOOLEAN_TRUE => Heroicon::OutlinedCheck,
            PanelsIconAlias::AUTH_MULTI_FACTOR_APP_ACTIONS_DISABLE => Heroicon::OutlinedLockOpen,
            PanelsIconAlias::AUTH_MULTI_FACTOR_APP_ACTIONS_REGENERATE_RECOVERY_CODES => Heroicon::OutlinedArrowPath,
            PanelsIconAlias::AUTH_MULTI_FACTOR_APP_ACTIONS_SET_UP => Heroicon::OutlinedLockClosed,
            PanelsIconAlias::AUTH_MULTI_FACTOR_EMAIL_ACTIONS_DISABLE => Heroicon::OutlinedLockOpen,
            PanelsIconAlias::AUTH_MULTI_FACTOR_EMAIL_ACTIONS_SET_UP => Heroicon::OutlinedLockClosed,
            PanelsIconAlias::AUTH_PASSWORD_RESET_REQUEST_ACTIONS_LOGIN => Heroicon::OutlinedArrowLeft,
            PanelsIconAlias::AUTH_PASSWORD_RESET_REQUEST_ACTIONS_LOGIN_RTL => Heroicon::OutlinedArrowRight,
            PanelsIconAlias::PAGES_DASHBOARD_ACTIONS_FILTER => Heroicon::OutlinedFunnel,
            PanelsIconAlias::TENANT_MENU_BILLING_BUTTON => Heroicon::OutlinedCreditCard,
            PanelsIconAlias::TENANT_MENU_PROFILE_BUTTON => Heroicon::OutlinedCog6Tooth,
            PanelsIconAlias::TENANT_MENU_REGISTRATION_BUTTON => Heroicon::OutlinedPlus,
            PanelsIconAlias::USER_MENU_LOGOUT_BUTTON => Heroicon::OutlinedArrowLeftEndOnRectangle,
            PanelsIconAlias::USER_MENU_PROFILE_ITEM => Heroicon::OutlinedUserCircle,
            QueryBuilderIconAlias::ADD_RULE_ACTION => Heroicon::OutlinedPlus,
            QueryBuilderIconAlias::CONSTRAINTS_BOOLEAN => Heroicon::OutlinedCheckCircle,
            QueryBuilderIconAlias::CONSTRAINTS_DATE => Heroicon::OutlinedCalendar,
            QueryBuilderIconAlias::CONSTRAINTS_NUMBER => Heroicon::OutlinedVariable,
            QueryBuilderIconAlias::CONSTRAINTS_RELATIONSHIP => Heroicon::OutlinedArrowsPointingOut,
            QueryBuilderIconAlias::CONSTRAINTS_SELECT => Heroicon::OutlinedChevronUpDown,
            QueryBuilderIconAlias::CONSTRAINTS_TEXT => Heroicon::OutlinedLanguage,
            QueryBuilderIconAlias::OR_GROUP_ADD_GROUP_ACTION => Heroicon::OutlinedPlus,
            QueryBuilderIconAlias::OR_GROUP_BLOCK => Heroicon::OutlinedSlash,
            TablesIconAlias::ACTIONS_COLUMN_MANAGER => Heroicon::OutlinedViewColumns,
            TablesIconAlias::ACTIONS_DISABLE_REORDERING => Heroicon::OutlinedCheck,
            TablesIconAlias::ACTIONS_ENABLE_REORDERING => Heroicon::OutlinedArrowsUpDown,
            TablesIconAlias::ACTIONS_FILTER => Heroicon::OutlinedFunnel,
            TablesIconAlias::ACTIONS_GROUP => Heroicon::OutlinedRectangleStack,
            TablesIconAlias::ACTIONS_OPEN_BULK_ACTIONS => Heroicon::OutlinedEllipsisVertical,
            TablesIconAlias::FILTERS_REMOVE_ALL_BUTTON => Heroicon::OutlinedXMark,
            WidgetsIconAlias::CHART_WIDGET_FILTER => Heroicon::OutlinedFunnel,
        ]);
    }
}
