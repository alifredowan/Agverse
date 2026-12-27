<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditRequest;
use App\Support\LeadNotifier;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Validator;

class AuditRequestController extends Controller
{
    /** Stages that free a booked call slot again. */
    private const RELEASED_STAGES = ['declined'];

    public function index(): JsonResponse
    {
        $audits = AuditRequest::latest()->get();

        return response()->json([
            'success' => true,
            'count' => $audits->count(),
            'data' => $audits,
        ]);
    }

    /** Call slots already taken in the next three weeks, so the booking calendar can disable them. */
    public function slots(): JsonResponse
    {
        $today = CarbonImmutable::now(config('cms.booking_timezone'))->startOfDay();

        $taken = AuditRequest::whereNotNull('preferred_date')
            ->whereBetween('preferred_date', [$today->toDateString(), $today->addWeeks(3)->toDateString()])
            ->whereNotIn('status', self::RELEASED_STAGES)
            ->get(['preferred_date', 'preferred_time'])
            ->map(fn (AuditRequest $a) => CarbonImmutable::parse($a->preferred_date)->toDateString().' '.$a->preferred_time)
            ->values();

        return response()->json(['taken' => $taken])->header('Cache-Control', 'no-store');
    }

    public function store(Request $request): JsonResponse
    {
        if ($request->filled('bot_check')) {
            return response()->json([
                'success' => true,
                'message' => 'Farm technology audit request submitted successfully.',
                'referenceId' => 'AGV-'.random_int(100000, 999999),
            ], 201);
        }

        $validator = Validator::make($request->all(), [
            'fullName' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:100'],
            'farmName' => ['required', 'string', 'max:255'],
            'location' => ['nullable', 'string', 'max:255'],
            'farmSize' => ['nullable', 'string', 'max:100'],
            'interest' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'preferredDate' => ['nullable', 'date_format:Y-m-d', 'required_with:preferredTime'],
            'preferredTime' => ['nullable', 'regex:/^(0[1-9]|1[0-2]):[0-5]\d (AM|PM)$/', 'required_with:preferredDate'],
        ]);

        if ($validator->fails()) {
            $errors = $validator->errors();
            $message = match (true) {
                $errors->has('email') => 'Please provide a valid email address.',
                $errors->hasAny(['preferredDate', 'preferredTime']) => 'Please choose a valid date and time for your call.',
                default => 'Please provide all required fields: fullName, email, phone, and farmName.',
            };

            return response()->json([
                'success' => false,
                'message' => $message,
            ], 400);
        }

        $date = $request->input('preferredDate');
        $time = $request->input('preferredTime');
        if ($date) {
            $day = CarbonImmutable::createFromFormat('Y-m-d', $date, config('cms.booking_timezone'))->startOfDay();
            $today = CarbonImmutable::now(config('cms.booking_timezone'))->startOfDay();
            if ($day->lte($today) || $day->gt($today->addWeeks(3)) || $day->isWeekend()) {
                return response()->json(['success' => false, 'message' => 'Please choose a working day within the next three weeks.'], 400);
            }
            // Held until this request ends, so two people cannot take the same slot at the same moment.
            $lock = Cache::lock('audit-slot:'.$date.' '.$time, 10);
            $taken = ! $lock->get() || AuditRequest::whereDate('preferred_date', $date)->where('preferred_time', $time)
                ->whereNotIn('status', self::RELEASED_STAGES)->exists();
            if ($taken) {
                $lock->release();

                return response()->json(['success' => false, 'message' => 'That time was just booked by someone else. Please pick another slot.'], 409);
            }
        }

        $referenceId = LeadNotifier::reference(AuditRequest::class, 'reference_id', fn () => 'AGV-'.random_int(100000, 999999));

        $audit = AuditRequest::create([
            'reference_id' => $referenceId,
            'full_name' => trim((string) $request->input('fullName')),
            'email' => trim((string) $request->input('email')),
            'phone' => trim((string) $request->input('phone')),
            'farm_name' => trim((string) $request->input('farmName')),
            'location' => trim((string) ($request->input('location') ?: 'Dubai, UAE')),
            'farm_size' => $request->input('farmSize') ?: 'Not specified',
            'interest' => $request->input('interest') ?: 'Autonomous Robotics',
            'notes' => trim((string) $request->input('notes', '')),
            'preferred_date' => $date,
            'preferred_time' => $time,
            'status' => 'pending',
        ]);
        if ($date) {
            $lock->release();
        }

        LeadNotifier::notify($audit, 'audit');

        return response()->json([
            'success' => true,
            'message' => 'Farm technology audit request submitted successfully.',
            'referenceId' => $referenceId,
        ], 201);
    }

    public function show(string $ref): JsonResponse
    {
        $audit = AuditRequest::whereRaw('LOWER(reference_id) = ?', [strtolower($ref)])
            ->first();

        if (! $audit) {
            return response()->json([
                'success' => false,
                'message' => 'Audit request not found.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $audit,
        ]);
    }
}
