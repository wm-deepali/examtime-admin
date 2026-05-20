<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\StudentWelcomeBonus;
use App\StudentWalletHistory;
use App\Student;

class StudentWelcomeBonusController extends Controller
{
    /**
     * List page (Config + History)
     */
  public function index(Request $request)
{
    $bonus = StudentWelcomeBonus::first();

    $query = StudentWalletHistory::with('student')
        ->where('transaction_detail', 'welcome_bonus');

    // 🔍 Search (Name / Email / Mobile / Registration No)
    if ($request->filled('search')) {
        $search = $request->search;
        $query->whereHas('student', function ($q) use ($search) {
            $q->where('name', 'like', "%{$search}%")
              ->orWhere('email', 'like', "%{$search}%")
              ->orWhere('contact', 'like', "%{$search}%")
              ->orWhere('registration_number', 'like', "%{$search}%");
        });
    }

    // 📅 Date Range Filter
    if ($request->filled('from_date')) {
        $query->whereDate('created_at', '>=', $request->from_date);
    }

    if ($request->filled('to_date')) {
        $query->whereDate('created_at', '<=', $request->to_date);
    }

    $bonusHistory = $query->orderBy('created_at', 'desc')->paginate(20);

    // Important for pagination with filters
    $bonusHistory->appends($request->all());

    // AJAX request (pagination / filter)
    if ($request->ajax()) {
        return view('admin.student-welcome-bonus.ajax.history', compact('bonusHistory'));
    }

    return view(
        'admin.student-welcome-bonus.index',
        compact('bonus', 'bonusHistory')
    );
}


    /**
     * Create / Update welcome bonus
     */
   public function update(Request $request)
{
    $request->validate([
        'amount' => 'required|numeric|min:0',
    ]);

    StudentWelcomeBonus::updateOrCreate(
        ['id' => 1],
        [
            'amount'    => $request->amount,
            'is_active' => $request->has('is_active') ? 1 : 0,
        ]
    );

    return redirect()
        ->route('admin.student-welcome-bonus.index')
        ->with('success', 'Welcome Bonus saved successfully.');
}

}
