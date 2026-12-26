<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Admin;

use App\DTOs\Admin\AdminFamilyData;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Admin\ListAdminFamiliesRequest;
use App\Http\Requests\Api\V1\Admin\UpdateAdminFamilyRequest;
use App\Http\Resources\AdminFamilyResource;
use App\Models\User;
use App\Services\Admin\AdminFamilyService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AdminFamilyController extends Controller
{
    public function __construct(private readonly AdminFamilyService $families) {}

    public function index(ListAdminFamiliesRequest $request): AnonymousResourceCollection
    {
        return AdminFamilyResource::collection($this->families->listing(
            $request->string('search')->toString(),
            $request->validated('status'),
        ));
    }

    public function update(UpdateAdminFamilyRequest $request, int $family): AdminFamilyResource
    {
        /** @var User $actor */
        $actor = $request->user();

        return new AdminFamilyResource($this->families->update($family, AdminFamilyData::from($request->validated()), $actor));
    }
}
