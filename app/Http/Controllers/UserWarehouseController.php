<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class UserWarehouseController extends Controller
{
    /**
     * Display a listing of users with their assigned warehouses.
     */
    public function index()
    {
        $query = User::with('warehouses');

        /** @var \App\Models\User $user */
        $user = auth()->user();
        if (!$user->hasPermission('منظومة')) {
            $query->whereDoesntHave('permissions', function ($q) {
                $q->where('name', 'منظومة');
            });
        }

        $users = $query->get();

        return view('user_warehouses.index', compact('users'));
    }


    /**
     * Show the form for editing the warehouses assigned to a user.
     */
    public function edit($id)
    {
        $user = User::findOrFail($id);
        $warehouses = Warehouse::all();
        return view('user_warehouses.edit', compact('user', 'warehouses'));
    }

    /**
     * Update the warehouses assigned to a user.
     */
    public function update(Request $request, $id)
    {
        $request->validate([
            'warehouse_ids' => 'array',
            'warehouse_ids.*' => 'exists:warehouses,id',
        ]);

        try {
            DB::beginTransaction();

            $user = User::findOrFail($id);
            $user->warehouses()->sync($request->input('warehouse_ids', []));

            DB::commit();
            return redirect()->route('user_warehouses.index')->with('success', 'تم تحديث المخازن المعينة للمستخدم بنجاح!');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => 'حدث خطأ أثناء تحديث المخازن: ' . $e->getMessage()]);
        }
    }
}
