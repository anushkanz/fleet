<?php

namespace App\Modules\Lists\Http;

use App\Modules\Access\Enums\StaffPermission;
use App\Modules\Lists\Actions\CreateListItem;
use App\Modules\Lists\Actions\SwitchListItem;
use App\Modules\Lists\Actions\UpdateListItem;
use App\Modules\Lists\Enums\ListName;
use App\Modules\Lists\Models\ListItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ListItemController
{
    public function index(Request $request, ListName $list): JsonResponse
    {
        abort_unless($this->canRead($request, $list), 403);

        $items = ListItem::query()->where('list', $list)->orderBy('name')->get();

        return response()->json([
            'items' => $items->map(fn (ListItem $item): array => $this->payload($item))->values(),
        ]);
    }

    public function store(Request $request, ListName $list, CreateListItem $action): JsonResponse
    {
        abort_unless($request->user()?->can(StaffPermission::ListsManage->value), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('list_items', 'name')->where('list', $list->value)],
        ]);

        return response()->json(['item' => $this->payload($action->handle($list, $validated['name']))], 201);
    }

    public function update(Request $request, ListName $list, ListItem $item, UpdateListItem $action): JsonResponse
    {
        abort_unless($request->user()?->can(StaffPermission::ListsManage->value), 403);
        $this->assertList($list, $item);

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('list_items', 'name')->where('list', $item->list->value)->ignore($item->id),
            ],
        ]);

        return response()->json(['item' => $this->payload($action->handle($item, $validated['name']))]);
    }

    public function switchOff(Request $request, ListName $list, ListItem $item, SwitchListItem $action): JsonResponse
    {
        abort_unless($request->user()?->can(StaffPermission::ListsManage->value), 403);
        $this->assertList($list, $item);

        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        return response()->json(['item' => $this->payload($action->handle($item, false, $validated['reason'] ?? null))]);
    }

    public function switchOn(Request $request, ListName $list, ListItem $item, SwitchListItem $action): JsonResponse
    {
        abort_unless($request->user()?->can(StaffPermission::ListsManage->value), 403);
        $this->assertList($list, $item);

        return response()->json(['item' => $this->payload($action->handle($item, true))]);
    }

    private function canRead(Request $request, ListName $list): bool
    {
        $user = $request->user();
        if ($user?->can(StaffPermission::ListsManage->value)) {
            return true;
        }

        if (
            $user?->can(StaffPermission::VehiclesManage->value)
            && in_array($list, [ListName::VehicleTypes, ListName::VehicleGroups, ListName::FuelTypes], true)
        ) {
            return true;
        }

        if (
            (
                $user?->can(StaffPermission::ServicesManage->value)
                || $user?->can(StaffPermission::ServicesEnter->value)
            ) && $list === ListName::VehicleTypes
        ) {
            return true;
        }

        if (
            (
                $user?->can(StaffPermission::ExpensesManage->value)
                || $user?->can(StaffPermission::ExpensesEnter->value)
                || $user?->can(StaffPermission::InvoicesEnter->value)
            ) && in_array($list, [ListName::ExpenseCategories, ListName::Suppliers], true)
        ) {
            return true;
        }

        return (
            $user?->can(StaffPermission::RepairsManage->value)
            || $user?->can(StaffPermission::RepairsEnter->value)
        ) && $list === ListName::Garages;
    }

    private function assertList(ListName $list, ListItem $item): void
    {
        abort_unless($item->list === $list, 404);
    }

    /** @return array<string, mixed> */
    private function payload(ListItem $item): array
    {
        return [
            'id' => $item->ulid,
            'list' => $item->list->value,
            'name' => $item->name,
            'active' => $item->active,
        ];
    }
}
