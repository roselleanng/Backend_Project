<?php

namespace App\Http\Controllers;

use App\Models\ViewerAccessRequest;
use Illuminate\Http\Request;
use Carbon\Carbon;

class ViewerAccessRequestController extends Controller
{
    public function store(Request $request)
    {
        $request->validate([
            'viewer_account_id' => 'required|integer',
            'section' => 'required|in:mtes,mtss,mlss',
            'requested_data' => 'nullable|in:new,permit',
            'application_type' => 'required|string|max:255',
            'applicant_name' => 'required|string|max:255',
            'reason' => 'nullable|string',
        ]);
        \Log::info('STORE PAYLOAD', $request->all());
        $row = ViewerAccessRequest::create([
            'viewer_account_id' => $request->viewer_account_id,
            'section' => strtolower(trim($request->section)),
            'requested_data' => $request->requested_data,
            'application_type' => $request->application_type,
            'applicant_name' => $request->applicant_name,
            'reason' => $request->reason,
            'status' => 'pending',
        ]);

        return response()->json([
            'message' => 'Access request submitted successfully.',
            'data' => $row
        ], 201);
    }

    public function myRequests($viewerId)
    {
        $rows = ViewerAccessRequest::where('viewer_account_id', $viewerId)
            ->orderByDesc('created_at')
            ->get();

        $now = Carbon::now();

        foreach ($rows as $row) {
            if ($row->status === 'approved' && $row->expires_at && Carbon::parse($row->expires_at)->lte($now)) {
                $row->status = 'expired';
                $row->save();
            }
        }

        return response()->json(
            ViewerAccessRequest::where('viewer_account_id', $viewerId)
                ->orderByDesc('created_at')
                ->get()
        );
    }

    public function activeAccess($viewerId)
    {
        $now = Carbon::now();

        $rows = ViewerAccessRequest::where('viewer_account_id', $viewerId)
            ->where('status', 'approved')
            ->whereNotNull('expires_at')
            ->get()
            ->filter(function ($row) use ($now) {
                return Carbon::parse($row->expires_at)->gt($now);
            })
            ->values();

        return response()->json($rows);
    }

    public function sectionPending($section)
    {
        $section = strtolower(trim($section));

        return response()->json(
            ViewerAccessRequest::where('section', $section)
                ->where('status', 'pending')
                ->orderByDesc('created_at')
                ->get()
        );
    }

    public function approve(Request $request, $id)
    {
        $request->validate([
            'approver_id' => 'required|integer',
            'approver_section' => 'required|string',
        ]);

        $row = ViewerAccessRequest::findOrFail($id);

        $approverSection = strtolower(trim($request->approver_section));

        if ($approverSection !== strtolower(trim($row->section)) && $approverSection !== 'mmd') {
            return response()->json([
                'message' => 'You are not allowed to approve this request.'
            ], 403);
        }

        $row->status = 'approved';
        $row->approved_by = $request->approver_id;
        $row->approved_by_section = $approverSection;
        $row->approved_at = now();
        $row->expires_at = now()->addDay();
        $row->save();

        return response()->json([
            'message' => 'Request approved successfully.',
            'data' => $row
        ]);
    }

    public function deny(Request $request, $id)
    {
        $request->validate([
            'approver_id' => 'required|integer',
            'approver_section' => 'required|string',
        ]);

        $row = ViewerAccessRequest::findOrFail($id);

        $approverSection = strtolower(trim($request->approver_section));

        if ($approverSection !== strtolower(trim($row->section)) && $approverSection !== 'mmd') {
            return response()->json([
                'message' => 'You are not allowed to deny this request.'
            ], 403);
        }

        $row->status = 'denied';
        $row->approved_by = $request->approver_id;
        $row->approved_by_section = $approverSection;
        $row->approved_at = now();
        $row->expires_at = null;
        $row->save();

        return response()->json([
            'message' => 'Request denied successfully.',
            'data' => $row
        ]);
    }

    public function viewerHasAccess(Request $request)
    {
        $request->validate([
            'viewer_account_id' => 'required|integer',
            'section' => 'required|string',
            'application_type' => 'required|string', // ✅ ADD THIS
            'applicant_name' => 'required|string', // ✅ ADD THIS
        ]);

        $section = strtolower(trim($request->section));
        $applicationType = $request->application_type;
        
        $row = ViewerAccessRequest::where('viewer_account_id', $request->viewer_account_id)
            ->where('section', $section)
            ->whereRaw('LOWER(application_type) = ?', [strtolower($request->application_type)])
            ->whereRaw('LOWER(applicant_name) = ?', [strtolower($request->applicant_name)])
            ->where('status', 'approved')
            ->whereNotNull('expires_at')
            ->orderByDesc('expires_at')
            ->first();

        if (!$row) {
            return response()->json(['has_access' => false]);
        }

        if (Carbon::parse($row->expires_at)->lte(now())) {
            $row->status = 'expired';
            $row->save();

            return response()->json(['has_access' => false]);
        }

        return response()->json([
            'has_access' => true,
            'expires_at' => $row->expires_at,
            'application_type' => $row->application_type,
            'applicant_name' => $row->applicant_name,
        ]);
    }

    public function sectionHistory($section)
    {
        $section = strtolower(trim($section));

        return response()->json(
            ViewerAccessRequest::where('section', $section)
                ->whereIn('status', ['approved', 'denied', 'expired'])
                ->orderByDesc('updated_at')
                ->get()
        );
    }
}