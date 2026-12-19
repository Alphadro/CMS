<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Admin;

use App\Models\ApplicationReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\Rule;

final class ApplicationReportController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'status' => ['sometimes', Rule::in(['pending', 'resolved', 'dismissed'])],
            'type' => ['sometimes', Rule::in(['error', 'suggestion'])],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $reports = ApplicationReport::query()
            ->with(['application.content.translations'])
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['type'] ?? null, fn ($query, $type) => $query->where('type', $type))
            ->latest()
            ->paginate($filters['per_page'] ?? 20);

        return response()->json([
            'data' => $reports->getCollection()->map(fn (ApplicationReport $report) => $this->reportData($report))->values(),
            'meta' => [
                'current_page' => $reports->currentPage(),
                'last_page' => $reports->lastPage(),
                'per_page' => $reports->perPage(),
                'total' => $reports->total(),
            ],
        ]);
    }

    public function show(int $id): JsonResponse
    {
        $report = ApplicationReport::query()
            ->with(['application.content.translations'])
            ->findOrFail($id);

        return response()->json(['data' => $this->reportData($report)]);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['pending', 'resolved', 'dismissed'])],
            'admin_note' => ['sometimes', 'nullable', 'string', 'max:5000'],
        ]);

        $report = ApplicationReport::query()->findOrFail($id);
        $report->fill([
            'status' => $data['status'],
            'admin_note' => array_key_exists('admin_note', $data) ? $data['admin_note'] : $report->admin_note,
            'reviewed_by' => $data['status'] === 'pending' ? null : $request->user()->getKey(),
            'reviewed_at' => $data['status'] === 'pending' ? null : now(),
        ])->save();

        return response()->json(['data' => $this->reportData($report->fresh()->load('application.content.translations'))]);
    }

    private function reportData(ApplicationReport $report): array
    {
        $translations = $report->application?->content?->translations;
        $translation = $translations?->firstWhere('locale', $report->locale) ?? $translations?->first();

        return [
            'id' => $report->getKey(),
            'application_id' => $report->application_id,
            'locale' => $report->locale,
            'application_title' => $translation?->title,
            'application_slug' => $translation?->slug,
            'type' => $report->type,
            'name' => $report->name,
            'email' => $report->email,
            'message' => $report->message,
            'status' => $report->status,
            'admin_note' => $report->admin_note,
            'reviewed_at' => $report->reviewed_at?->toISOString(),
            'created_at' => $report->created_at?->toISOString(),
        ];
    }
}
