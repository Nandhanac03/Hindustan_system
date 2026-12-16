<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\LockInPeriod;
use App\Models\LockInUnlockRequest;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class LockInPeriodController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        if (!$user || !$user->hasRole('Super Admin')) {
            abort(403, 'Only Super Admin can access Lock In Period.');
        }
        $isSuperAdmin = true;

        $activeLock = LockInPeriod::currentActive();

        $pendingRequests = LockInUnlockRequest::with(['lockInPeriod', 'requester'])
            ->where('status', 'pending')
            ->latest('id')
            ->get();

        $history = LockInPeriod::with(['lockedByUser', 'unlockedByUser'])
            ->latest('id')
            ->take(20)
            ->get();

        $unlockHistory = LockInUnlockRequest::with(['lockInPeriod', 'requester', 'reviewer'])
            ->latest('id')
            ->take(25)
            ->get();

        return view('settings.lock-in-period', [
            'activeLock'       => $activeLock,
            'pendingRequests'  => $pendingRequests,
            'history'          => $history,
            'unlockHistory'    => $unlockHistory,
            'isSuperAdmin'     => $isSuperAdmin,
            'canConfigureLock' => $isSuperAdmin,
        ]);
    }

    public function enable(Request $request): RedirectResponse
    {
        $user = $request->user();
        if (!$user || !$user->hasRole('Super Admin')) {
            abort(403, 'Only Super Admin can enable or modify the Lock In Period.');
        }

        $validated = $request->validate([
            'lock_type'      => ['required', 'in:financial,all'],
            'lock_from_date' => ['required', 'date'],
            'reason'         => ['nullable', 'string', 'max:500'],
        ]);

        $lockPeriod = DB::transaction(function () use ($validated, $user) {
            $existingActive = LockInPeriod::where('is_active', true)->lockForUpdate()->get();

            foreach ($existingActive as $oldLock) {
                $oldLock->update([
                    'is_active'     => false,
                    'unlocked_by'   => $user->id,
                    'unlocked_at'   => now(),
                    'unlock_reason' => 'Superseded by updated Lock In Period configuration.',
                ]);

                LockInUnlockRequest::where('lock_in_period_id', $oldLock->id)
                    ->where('status', 'pending')
                    ->update([
                        'status'         => 'rejected',
                        'reviewed_by'    => $user->id,
                        'reviewed_at'    => now(),
                        'review_remarks' => 'Closed due to superseded Lock In Period.',
                    ]);
            }

            return LockInPeriod::create([
                'lock_type'      => $validated['lock_type'],
                'lock_from_date' => $validated['lock_from_date'],
                'reason'         => $validated['reason'] ?? null,
                'is_active'      => true,
                'locked_by'      => $user->id,
                'locked_at'      => now(),
            ]);
        });

        $dateLabel = Carbon::parse($lockPeriod->lock_from_date)->format('d-m-Y');
        $typeLabel = $lockPeriod->lock_type === 'all' ? 'All Transactions Lock' : 'Financial Lock';

        ActivityLog::record(
            'Enabled Lock In Period',
            "Enabled {$typeLabel} from {$dateLabel}" . ($lockPeriod->reason ? " ({$lockPeriod->reason})" : ''),
            $lockPeriod,
            ['module' => 'Administration']
        );

        return redirect()
            ->route('admin.lock-in-period.index')
            ->with('success', "{$typeLabel} enabled for records on or before {$dateLabel}. All users (including Super Admin) are locked from modifying records up to this date until Super Admin approves an unlock.");
    }

    public function requestUnlock(Request $request): RedirectResponse
    {
        $user = $request->user();
        if (!$user || !$user->hasRole('Super Admin')) {
            abort(403, 'Only Super Admin can access Lock In Period.');
        }

        $validated = $request->validate([
            'request_reason' => ['required', 'string', 'min:3', 'max:500'],
        ]);

        $activeLock = LockInPeriod::currentActive();
        if (!$activeLock) {
            return redirect()
                ->route('admin.lock-in-period.index')
                ->with('error', 'No active Lock In Period was found.');
        }

        $alreadyPending = LockInUnlockRequest::where('lock_in_period_id', $activeLock->id)
            ->where('requested_by', $user->id)
            ->where('status', 'pending')
            ->exists();

        if ($alreadyPending) {
            return redirect()
                ->route('admin.lock-in-period.index')
                ->with('error', 'You already have a pending unlock request awaiting Super Admin approval.');
        }

        $unlockRequest = LockInUnlockRequest::create([
            'lock_in_period_id' => $activeLock->id,
            'requested_by'      => $user->id,
            'request_reason'    => $validated['request_reason'],
            'status'            => 'pending',
        ]);

        ActivityLog::record(
            'Requested Lock In Unlock',
            "Submitted unlock request for Lock In Period #{$activeLock->id}: {$validated['request_reason']}",
            $unlockRequest,
            ['module' => 'Administration']
        );

        return redirect()
            ->route('admin.lock-in-period.index')
            ->with('success', 'Unlock request submitted. Super Admin approval is required before the lock is disabled.');
    }

    public function approveUnlock(Request $request, LockInUnlockRequest $unlockRequest): RedirectResponse
    {
        $user = $request->user();
        if (!$user || !$user->hasRole('Super Admin')) {
            abort(403, 'Only Super Admin can approve Lock In Period unlock requests.');
        }

        if ($unlockRequest->status !== 'pending') {
            return redirect()
                ->route('admin.lock-in-period.index')
                ->with('error', 'This unlock request has already been reviewed.');
        }

        $validated = $request->validate([
            'review_remarks' => ['nullable', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($unlockRequest, $validated, $user): void {
            $remarks = trim((string) ($validated['review_remarks'] ?? ''));
            $finalRemarks = $remarks !== '' ? $remarks : 'Approved by Super Admin';

            $unlockRequest->update([
                'status'         => 'approved',
                'reviewed_by'    => $user->id,
                'reviewed_at'    => now(),
                'review_remarks' => $finalRemarks,
            ]);

            $lock = $unlockRequest->lockInPeriod()->lockForUpdate()->first();
            if ($lock && $lock->is_active) {
                $lock->update([
                    'is_active'     => false,
                    'unlocked_by'   => $user->id,
                    'unlocked_at'   => now(),
                    'unlock_reason' => $remarks !== '' ? $remarks : $unlockRequest->request_reason,
                ]);
            }

            if ($lock) {
                LockInUnlockRequest::where('lock_in_period_id', $lock->id)
                    ->where('id', '!=', $unlockRequest->id)
                    ->where('status', 'pending')
                    ->update([
                        'status'         => 'rejected',
                        'reviewed_by'    => $user->id,
                        'reviewed_at'    => now(),
                        'review_remarks' => 'Closed automatically after unlock approval.',
                    ]);
            }
        });

        ActivityLog::record(
            'Approved Lock In Unlock',
            "Super Admin approved unlock request #{$unlockRequest->id} and disabled Lock In Period #{$unlockRequest->lock_in_period_id}.",
            $unlockRequest,
            ['module' => 'Administration']
        );

        return redirect()
            ->route('admin.lock-in-period.index')
            ->with('success', 'Unlock request approved by Super Admin. Lock In Period has been disabled.');
    }

    public function rejectUnlock(Request $request, LockInUnlockRequest $unlockRequest): RedirectResponse
    {
        $user = $request->user();
        if (!$user || !$user->hasRole('Super Admin')) {
            abort(403, 'Only Super Admin can reject Lock In Period unlock requests.');
        }

        if ($unlockRequest->status !== 'pending') {
            return redirect()
                ->route('admin.lock-in-period.index')
                ->with('error', 'This unlock request has already been reviewed.');
        }

        $validated = $request->validate([
            'review_remarks' => ['required', 'string', 'min:3', 'max:500'],
        ]);

        $unlockRequest->update([
            'status'         => 'rejected',
            'reviewed_by'    => $user->id,
            'reviewed_at'    => now(),
            'review_remarks' => $validated['review_remarks'],
        ]);

        ActivityLog::record(
            'Rejected Lock In Unlock',
            "Super Admin rejected unlock request #{$unlockRequest->id}: {$validated['review_remarks']}",
            $unlockRequest,
            ['module' => 'Administration']
        );

        return redirect()
            ->route('admin.lock-in-period.index')
            ->with('success', 'Unlock request rejected. Lock In Period remains active.');
    }

    public function disableWithApproval(Request $request): RedirectResponse
    {
        $user = $request->user();
        if (!$user || !$user->hasRole('Super Admin')) {
            abort(403, 'Only Super Admin approval can disable an active Lock In Period.');
        }

        $validated = $request->validate([
            'unlock_reason' => ['required', 'string', 'min:3', 'max:500'],
        ]);

        $activeLock = LockInPeriod::currentActive();
        if (!$activeLock) {
            return redirect()
                ->route('admin.lock-in-period.index')
                ->with('error', 'No active Lock In Period found.');
        }

        DB::transaction(function () use ($activeLock, $validated, $user): void {
            LockInUnlockRequest::create([
                'lock_in_period_id' => $activeLock->id,
                'requested_by'      => $user->id,
                'request_reason'    => $validated['unlock_reason'],
                'status'            => 'approved',
                'reviewed_by'       => $user->id,
                'reviewed_at'       => now(),
                'review_remarks'    => 'Approved & unlocked directly by Super Admin.',
            ]);

            $activeLock->update([
                'is_active'     => false,
                'unlocked_by'   => $user->id,
                'unlocked_at'   => now(),
                'unlock_reason' => $validated['unlock_reason'],
            ]);

            LockInUnlockRequest::where('lock_in_period_id', $activeLock->id)
                ->where('status', 'pending')
                ->update([
                    'status'         => 'rejected',
                    'reviewed_by'    => $user->id,
                    'reviewed_at'    => now(),
                    'review_remarks' => 'Closed automatically after Super Admin unlock approval.',
                ]);
        });

        ActivityLog::record(
            'Unlocked Lock In Period',
            "Super Admin approved unlock and disabled Lock In Period #{$activeLock->id}: {$validated['unlock_reason']}",
            $activeLock,
            ['module' => 'Administration']
        );

        return redirect()
            ->route('admin.lock-in-period.index')
            ->with('success', 'Lock In Period disabled with Super Admin approval.');
    }
}
