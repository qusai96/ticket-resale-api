<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Resale\CreateResaleListingRequest;
use App\Http\Requests\Resale\ListResaleListingsRequest;
use App\Http\Resources\ResaleListingResource;
use App\Models\ResaleListing;
use App\Services\ResaleListingService;
use App\Support\ResaleListingsCache;
use Illuminate\Support\Facades\Cache;

class ResaleListingController extends Controller
{
    public function __construct(
        private readonly ResaleListingService $resaleListingService
    ) {}

    public function index(ListResaleListingsRequest $request)
    {
        $filters = $request->validated();
        $filters['page'] = (int) $request->input('page', 1);
        $cacheVersion = ResaleListingsCache::version();
        ksort($filters);

        $cacheKey = 'resale_listings:v'.$cacheVersion.':'.md5(http_build_query($filters));

        $payload = Cache::remember($cacheKey, now()->addMinutes(2), function () use ($request) {
            $query = ResaleListing::query()
                ->with(['ticket'])
                ->where('status', 'active');

            if ($request->filled('event_name')) {
                $eventName = $request->string('event_name')->toString();
                $query->whereHas('ticket', function ($ticketQuery) use ($eventName): void {
                    $ticketQuery->where('event_name', 'like', "%{$eventName}%");
                });
            }

            if ($request->filled('min_price')) {
                $query->where('final_price', '>=', (float) $request->input('min_price'));
            }

            if ($request->filled('max_price')) {
                $query->where('final_price', '<=', (float) $request->input('max_price'));
            }

            $listings = $query->latest()->paginate(15);

            return ResaleListingResource::collection($listings)->response()->getData(true);
        });

        return response()->json($payload);
    }

    public function store(CreateResaleListingRequest $request)
    {
        $listing = $this->resaleListingService->create(
            seller: $request->user(),
            ticketId: (int) $request->input('ticket_id'),
            pricingMode: $request->string('pricing_mode')->toString(),
            sellerPrice: (float) $request->input('seller_price')
        )->load(['ticket', 'seller']);

        ResaleListingsCache::flush();

        return (new ResaleListingResource($listing))
            ->response()
            ->setStatusCode(201);
    }
}
