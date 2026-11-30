<?php

namespace App\Http\Controllers;

use App\Models\Feedback;
use App\Support\CustomerContact;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class FeedbackController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:'.CustomerContact::PHONE_PATTERN],
            'city' => ['nullable', 'string', 'max:120'],
            'content' => ['required', 'string', 'min:10', 'max:3000'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'category' => ['nullable', Rule::in(CustomerContact::CATEGORY_SLUGS)],
        ], trans('storefront.validation'), trans('storefront.attributes'));

        Feedback::create([
            'customer_name' => $validated['customer_name'],
            'phone' => isset($validated['phone']) ? CustomerContact::normalizePhone($validated['phone']) : null,
            'city' => $validated['city'] ?? null,
            'content' => $validated['content'],
            'rating' => $validated['rating'],
            'category_slug' => $validated['category'] ?? null,
            'is_approved' => false,
            'is_featured' => false,
            'published_at' => null,
        ]);

        return response()->json([
            'message' => trans('storefront.feedback_received'),
            'status' => 'pending',
        ], 201);
    }
}
