<?php

namespace App\Services;

use App\Models\ActionItem;
use App\Models\Event;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class ActionItemService
{
    /**
     * Get all action items for an event
     */
    public function getActionItemsByEvent($eventId, Request $request = null)
    {
        $query = ActionItem::where('event_id', $eventId)
            ->with(['assignedUser:id,name,email', 'event:id,name'])
            ->orderBy('created_at', 'desc');

        if ($request && $request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request && $request->filled('is_lead')) {
            $query->where('is_lead', $request->boolean('is_lead'));
        }

        return $query->get();
    }

    /**
     * Action items of every event that matches the events list filters
     */
    public function getActionItemsForEvents(Request $request)
    {
        return ActionItem::whereHas('event', fn ($query) => $query->applyFilter($request))
            ->with(['assignedUser:id,name,email', 'event:id,name'])
            ->orderByDesc('event_id')
            ->orderByDesc('id')
            ->paginate(max(1, min(500, $request->integer('per_page', 10))));
    }

    /**
     * Store a new action item
     */
    public function store(array $data)
    {
        try {
            $actionItem = ActionItem::create([
                'event_id' => $data['event_id'],
                'action' => $data['action'],
                'description' => $data['description'] ?? null,
                'assigned_to' => $data['assigned_to'] ?? null,
                'due_date' => $data['due_date'] ?? null,
                'status' => $data['status'] ?? 'pending',
                'comment' => $data['comment'] ?? null,
            ] + $this->leadFields($data));

            return $actionItem->load('assignedUser');
        } catch (\Exception $e) {
            Log::error('Failed to create action item: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Update an action item
     */
    public function update(ActionItem $actionItem, array $data)
    {
        try {
            $actionItem->update([
                'action' => $data['action'] ?? $actionItem->action,
                'description' => $data['description'] ?? $actionItem->description,
                'assigned_to' => $data['assigned_to'] ?? $actionItem->assigned_to,
                'due_date' => $data['due_date'] ?? $actionItem->due_date,
                'status' => $data['status'] ?? $actionItem->status,
                'comment' => $data['comment'] ?? $actionItem->comment,
            ] + $this->leadFields($data));

            return $actionItem->fresh()->load('assignedUser');
        } catch (\Exception $e) {
            Log::error('Failed to update action item: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Lead fields to save. Only a lead has a description, so unmarking an item clears it.
     */
    private function leadFields(array $data): array
    {
        if (!array_key_exists('is_lead', $data)) {
            return [];
        }

        return [
            'is_lead' => (bool) $data['is_lead'],
            'lead_description' => $data['is_lead'] ? ($data['lead_description'] ?? null) : null,
        ];
    }

    /**
     * Delete an action item
     */
    public function delete(ActionItem $actionItem)
    {
        try {
            $actionItem->delete();
            return true;
        } catch (\Exception $e) {
            Log::error('Failed to delete action item: ' . $e->getMessage());
            throw $e;
        }
    }
}

