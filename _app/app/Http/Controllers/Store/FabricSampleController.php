<?php

declare(strict_types=1);

namespace App\Http\Controllers\Store;

use App\Actions\Cart\AddFabricSample;
use App\Exceptions\Cart\SampleOrderException;
use App\Http\Requests\Store\AddFabricSampleRequest;
use App\Services\Cart\CurrentCart;
use App\Services\Cart\FabricSamples;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Technical JSON endpoint behind the "order a fabric sample" button (no trailing slash: not a page). The fabric comes as the
 * public value key of the fabric group, never as an internal id.
 */
final readonly class FabricSampleController
{
    public function __construct(private AddFabricSample $add, private FabricSamples $samples) {}

    public function __invoke(AddFabricSampleRequest $request, CurrentCart $carts): JsonResponse
    {
        $validated = $request->validated();
        $fabricId = $this->samples->fabricOptionId($validated['fabric']);
        $target = $carts->forWriting();

        try {
            $this->add->handle($target['cart'], $fabricId, $target['user'], $target['token']);
        } catch (SampleOrderException $exception) {
            return response()->json(['message' => $exception->getMessage(), 'reason' => $exception->reason], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        return response()->json(['added' => true]);
    }
}
