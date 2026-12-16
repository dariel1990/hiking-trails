<?php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Models\Town;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class BusinessPublicController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $types = Business::getBusinessTypes();

        $query = Business::active()->with(['media' => fn ($q) => $q->where(function ($q2) {
            $q2->where('is_primary', true)->orWhere('media_type', 'photo');
        })]);

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('tagline', 'like', "%{$search}%");
            });
        }

        if ($type = $request->input('type')) {
            $query->where('business_type', $type);
        }

        if ($town = $request->input('town')) {
            $query->inTown($town);
        }

        $query->orderByDesc('is_featured')->orderBy('name');

        // AJAX load-more request
        if ($request->ajax()) {
            $typeKey = $request->input('ajax_type');
            $page = (int) $request->input('page', 1);

            $ajaxQuery = $typeKey ? (clone $query)->where('business_type', $typeKey) : clone $query;
            $paginated = $ajaxQuery->paginate(setting('businesses_per_page'), ['*'], 'page');

            $html = '';
            foreach ($paginated as $business) {
                $html .= view('businesses._card', compact('business'))->render();
            }

            return response()->json([
                'html' => $html,
                'has_more' => $paginated->hasMorePages(),
                'next_page' => $paginated->currentPage() + 1,
            ]);
        }

        // Normal page load — paginate per type group
        $paginatedGroups = [];
        foreach ($types as $typeKey => $typeLabel) {
            $paginatedGroups[$typeKey] = (clone $query)->where('business_type', $typeKey)->paginate(setting('businesses_per_page'));
        }

        // For filtered/flat view
        $businesses = $query->paginate(setting('businesses_per_page_all'));
        $grouped = collect($paginatedGroups);

        $towns = Town::active()->ordered()->get();

        return view('businesses.index', compact('grouped', 'types', 'businesses', 'paginatedGroups', 'towns'));
    }

    public function show(Business $business): View|Response
    {
        if (! $business->is_active) {
            return $this->inactiveBusinessResponse($business);
        }

        $business->load(['media' => fn ($q) => $q->orderBy('sort_order')->orderBy('created_at')]);

        // Related businesses (same type, not this one)
        $related = Business::active()
            ->where('business_type', $business->business_type)
            ->where('id', '!=', $business->id)
            ->with(['media' => fn ($q) => $q->where('is_primary', true)])
            ->limit(3)
            ->get();

        $mapboxToken = config('services.mapbox.access_token');

        return view('businesses.show', compact('business', 'related', 'mapboxToken'));
    }

    /**
     * A deactivated business answers 410 Gone and suggests similar listings.
     */
    private function inactiveBusinessResponse(Business $business): Response
    {
        $suggestions = Business::active()
            ->where('business_type', $business->business_type)
            ->where('id', '!=', $business->id)
            ->orderBy('name')
            ->limit(3)
            ->get(['name', 'slug'])
            ->map(fn (Business $suggestion) => ['name' => $suggestion->name, 'url' => route('businesses.public.show', $suggestion->slug)])
            ->all();

        return response()->view('errors.gone', [
            'heading' => $business->name.' is no longer listed',
            'message' => 'This business has been removed from our directory.',
            'suggestionsLabel' => 'Similar businesses',
            'suggestions' => $suggestions,
            'browseUrl' => route('businesses.public.index'),
            'browseLabel' => 'Browse Businesses',
        ], 410);
    }
}
