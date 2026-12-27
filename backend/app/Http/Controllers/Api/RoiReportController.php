<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Mail\RoiReportMail;
use App\Models\CmsEntry;
use App\Models\ContactSubmission;
use App\Support\LeadNotifier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/** Emails a visitor their ROI calculator figures and records them as a lead. */
class RoiReportController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        if ($request->filled('bot_check')) {
            return response()->json(['success' => true]);
        }

        $validator = Validator::make($request->all(), [
            'fullName' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'hectares' => ['required', 'integer', 'between:1,100000'],
            'waterCost' => ['required', 'integer', 'between:0,1000000000'],
            'cropId' => ['required', 'string', 'max:50'],
        ]);
        // The figures are recalculated from the published calculator settings, never taken from the browser.
        $home = CmsEntry::where(['kind' => 'page', 'slug' => 'home'])->first()?->published;
        $crop = collect($home['content']['en']['roi']['cropOptions'] ?? [])->firstWhere('id', $request->input('cropId'));
        if ($validator->fails() || ! $crop) {
            return response()->json(['success' => false, 'message' => 'Please enter your name and a valid email address.'], 400);
        }

        $data = $validator->validated();
        $report = [
            'hectares' => (int) $data['hectares'],
            'crop' => $crop['label'],
            'waterCost' => (int) $data['waterCost'],
            'waterSaved' => (int) round($data['waterCost'] * $crop['waterSavingPct']),
            'laborHours' => (int) round($data['hectares'] * $crop['laborHoursPerHa']),
            'yieldGain' => $crop['yieldGain'],
            'paybackMonths' => $crop['paybackMonths'],
        ];

        $lead = ContactSubmission::create([
            'submission_id' => LeadNotifier::reference(ContactSubmission::class, 'submission_id', fn () => 'AGV-ROI-'.random_int(100000, 999999)),
            'full_name' => trim($data['fullName']),
            'email' => trim($data['email']),
            'interest' => 'ROI report',
            'message' => sprintf('ROI calculator: %d ha, %s, water bill AED %s. Estimated savings AED %s per year.',
                $report['hectares'], $report['crop'], number_format($report['waterCost']), number_format($report['waterSaved'])),
            'ip' => $request->ip(),
            'user_agent' => (string) $request->userAgent(),
            'status' => 'new',
        ]);
        LeadNotifier::notify($lead, 'message', new RoiReportMail($lead->full_name, $report));

        return response()->json(['success' => true]);
    }
}
