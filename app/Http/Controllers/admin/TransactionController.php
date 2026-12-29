<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\api\v1\BaseApiController;
use App\Models\TransactionHistory;
use App\Models\UserSubscription;
use Illuminate\Http\Request;
use Carbon\Carbon;

class TransactionController extends BaseApiController
{

    public function index()
    {
        return view('admin.transaction-history.index');
    }

    public function datatable(Request $request)
    {
        $query = UserSubscription::with('user');

        // Keyword search (Name or Email)
        if ($request->filled('keyword')) {
            $keyword = $request->keyword;
            $query->whereHas('user', function ($q) use ($keyword) {
                $q->where('first_name', 'like', "%{$keyword}%")
                  ->orWhere('last_name', 'like', "%{$keyword}%")
                  ->orWhere('email', 'like', "%{$keyword}%");
            });
        }

        // Date range filter
       if ($request->filled('start_date') && $request->filled('end_date')) {

            $startDate = Carbon::parse($request->start_date, 'Australia/Sydney')->toDateString();
            $endDate   = Carbon::parse($request->end_date, 'Australia/Sydney')->toDateString();

            $query->whereRaw("
                DATE(CONVERT_TZ(created_at, '+00:00', '+10:00'))
                BETWEEN ? AND ?
            ", [$startDate, $endDate]);
        }

        // Subscription status filter (same rule as the Status column)
        // A subscription of a deleted user is never counted as active (matches dashboard)
        if ($request->status === 'active') {
            $query->where('status', 'active')
                ->where('expires_at', '>', now())
                ->whereHas('user', fn($u) => $u->whereNull('deleted_at'));
        } elseif ($request->status === 'expired') {
            $query->where(function ($q) {
                $q->where('status', '!=', 'active')
                  ->orWhereNull('expires_at')
                  ->orWhere('expires_at', '<=', now())
                  ->orWhereDoesntHave('user', fn($u) => $u->whereNull('deleted_at'));
            });
        }

        $recordsTotal = UserSubscription::count();
        $recordsFiltered = $query->count();

        $query->orderBy('id', 'DESC');

        $start  = $request->start ?? 0;
        $length = $request->length ?? 10;

        $transactions = $query->skip($start)->take($length)->get();

        $data = [];

        foreach ($transactions as $index => $transaction) {
            $user = $transaction->user;

            $data[] = [
                'DT_RowIndex' => $start + $index + 1,
                'full_name' => $user ? ucfirst($user->first_name) . ' ' . ucfirst($user->last_name) : '-',
                'email' => $user ? $user->email : '-',

                'payment_date_time' => $transaction->created_at
                    ? $transaction->created_at
                        ->timezone('Australia/Sydney')
                        ->format('d M Y, h:i A')
                    : '-',

                'amount' => '' . number_format($transaction->amount, 2),

                'subscription_status' => $transaction->expires_at
                    ? \Carbon\Carbon::parse($transaction->expires_at)
                        ->timezone('Australia/Sydney')
                        ->format('d M Y, h:i A')
                    : '-',

                'plan_status' => ($transaction->status === 'active'
                        && $user && !$user->deleted_at
                        && $transaction->expires_at
                        && $transaction->expires_at->isFuture())
                    ? '<span class="badge bg-success">Active</span>'
                    : '<span class="badge bg-danger">Expired</span>',
            ];
        }


        return response()->json([
            'draw' => intval($request->draw),
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data' => $data,
        ]);
    }

    /**
     * View transaction details
     */
    public function view($id)
    {
        $transaction = UserSubscription::with('user')->findOrFail($id);

        return response()->json([
            'status' => true,
            'data' => [
                'id' => $transaction->id,
                'transaction_id' => $transaction->transaction_id,
                'user' => [
                    'name' => $transaction->user->first_name . ' ' . $transaction->user->last_name,
                    'email' => $transaction->user->email,
                ],
                'amount' => number_format($transaction->amount, 2),
                'payment_date' => $transaction->created_at->format('d M Y, h:i A'),
                'renew_at' => $transaction->expires_at? $transaction->expires_at->format('d M Y, h:i A') : '-',
            ]
        ]);
    }
}
