<?php

namespace App\Services\SuperAdmin;

use App\Models\CoworkingSpace;
use App\Models\BookingRequest;
use App\Models\Status;
use Illuminate\Support\Facades\DB;

class CoworkingSpaceService
{
    public function getAll($request)
    {
        $records = $request->per_page ?? 10;
        $sortBy = $request->sort_by ?? 'id';
        $sortOrder = strtolower((string) $request->sort_order) === 'asc' ? 'asc' : 'desc';

        $coWorkingSpaces = CoworkingSpace::applyFilter($request)->orderBy($sortBy, $sortOrder)->paginate($records);

        return $coWorkingSpaces;
    }

    public function store(array $data)
    {
        do {
            $spaceId = str_pad(random_int(10000000, 99999999), 8, '0', STR_PAD_LEFT);
        } while (CoworkingSpace::where('space_id', $spaceId)->exists());
        $data['space_id'] = $spaceId;
        $space = CoworkingSpace::create($data);
        $this->savePictures($space, $data['images'] ?? []);

        return $space;
    }

    public function update(CoworkingSpace $space, array $data): void
    {
        $space->update($data);
        $space->images()->whereIn('id', $data['remove_images'] ?? [])->delete();
        $this->savePictures($space, $data['images'] ?? []);
    }

    // upload_image() keeps one picture per type, so several are saved here
    private function savePictures(CoworkingSpace $space, array $files): void
    {
        foreach ($files as $file) {
            $path = $file->storeAs('coworking-spaces', safe_upload_name($file), 'public');
            $space->images()->create(['type' => 'picture', 'path' => $path]);
        }
    }

    /** Contact details of each facility, taken from its newest space, to suggest in the form. */
    public function facilities()
    {
        return CoworkingSpace::whereNotNull('facility_name')->latest('id')->get(['facility_name', 'phone', 'email', 'location'])
            ->unique('facility_name')->sortBy('facility_name')->values();
    }

    public function getSpacesRequest($request)
    {
        $records = $request->per_page ?? 10;
        $sortBy = $request->sort_by ?? 'id';
        $sortOrder = strtolower((string) $request->sort_order) === 'asc' ? 'asc' : 'desc';

        $requests = BookingRequest::with('coworkingSpace', 'status')->applyFilter($request)->orderBy($sortBy, $sortOrder)->paginate($records);

        return $requests;
    }

    public function getSpaceRequestById($id)
    {
        $requests = BookingRequest::where('id',$id)->with('coworkingSpace', 'status')->orderBy('id', 'desc')->firstOrFail();

        return $requests;
    }

    /** False when the room is already taken for that time. */
    public function acceptEnquiry($id): bool
    {
        return DB::transaction(function () use ($id) {
            $booking = BookingRequest::findOrFail($id);
            // One approval at a time for each space, so that two overlapping bookings cannot both pass
            $space = CoworkingSpace::withTrashed()->lockForUpdate()->find($booking->coworking_space_id);

            if ($space->isExclusive() && $booking->approvedOverlaps()->isNotEmpty()) {
                return false;
            }

            return $booking->update(['status_id' => Status::getStatusIdBySlug(Status::APPROVED)]);
        });
    }

    public function rejectEnquiry($id)
    {
        BookingRequest::findOrFail($id)->update(['status_id' => Status::getStatusIdBySlug(Status::REJECTED)]);
    }

    public function inReviewEnquiry($id)
    {
        BookingRequest::findOrFail($id)->update(['status_id' => Status::getStatusIdBySlug(Status::IN_REVIEW)]);
    }

    public function getRequestsBySpace($spaceId, $request)
    {
        $records = $request->per_page ?? 10;
        $sortBy = $request->sort_by ?? 'id';
        $sortOrder = strtolower((string) $request->sort_order) === 'asc' ? 'asc' : 'desc';

        $requests = BookingRequest::where('coworking_space_id', $spaceId)
            ->with('coworkingSpace', 'status', 'user')
            ->applyFilter($request)
            ->orderBy($sortBy, $sortOrder)
            ->paginate($records);

        return $requests;
    }
}